import { NextResponse, type NextRequest } from 'next/server';
import { buildCspDirectives, cspHeaderName, generateCspNonce } from '@/lib/csp';
import { isSupportedLocale, resolveSsrVitrineLang } from '@/lib/i18n';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import {
  evaluateSurfaceHostRequest,
  normalizeHost,
  resolveVerticalByHost,
} from '@/modules/public-surfaces/kernel';
import { surfaceRegistry } from '@/modules/public-surfaces/registry';

/**
 * Proxy (ex-`middleware`) : protection serveur de la zone dashboard (QA wave
 * 2026-08-14, T012, issue #2236) + normalisation `?lang=` vitrine (#4004)
 * + émission de la Content-Security-Policy ENFORCE avec nonce par requête
 * (#7650 — source unique des directives : `src/lib/csp.ts`).
 *
 * #7305 — Next 16 a renommé la convention `middleware` en `proxy` (l'ancien nom
 * émet un avertissement de dépréciation à chaque build/dev). Migration
 * sémantiquement NEUTRE : même signature, même `config.matcher`, mêmes règles ;
 * seule la convention change (`src/proxy.ts`, export nommé `proxy`).
 *
 * #7305 — Next 16 déprécie la convention de fichier `middleware` :
 *   ⚠ The "middleware" file convention is deprecated. Please use "proxy" instead.
 * Le fichier est donc `src/proxy.ts` et la fonction exportée `proxy` (exigence
 * de la convention : `proxy` ou un export par défaut — cf.
 * `next/dist/build/templates/middleware.js`). La migration est SANS effet de
 * bord : `config.matcher`, `NextResponse.redirect/next()` et les en-têtes sont
 * identiques. En revanche, un proxy s'exécute TOUJOURS sur le runtime Node.js
 * (plus de segment `runtime` possible) — ce fichier n'en déclarait aucun.
 *
 * Les 3 responsabilités ci-dessous sont verrouillées par
 * `src/lib/__tests__/proxy-responsibilities.test.ts` (#7305) :
 * 1. Zone dashboard : toute requête sans cookie de session `leopardo_token`
 *    est redirigée vers `/auth/login` avant même le rendu (gate cosmétique,
 *    la vraie auth reste serveur — issue #3522).
 * 2. `/signup` est accessible SANS offre préalable (#7488 — fin du choix de
 *    plan à l'inscription, décision #7487) ; un visiteur DÉJÀ connecté y est
 *    renvoyé vers `/dashboard` (jamais de second espace).
 * 3. Vitrine `(landing)` : la locale SSR est propagée dans l'en-tête
 *    `x-vitrine-lang` pour les layouts. Next ne passe PAS `searchParams`
 *    aux `generateMetadata` des LAYOUTS (pages seulement) → les layouts
 *    landing lisent `headers()`. `?lang=` (liens hreflang, #4173) prime ;
 *    sinon Accept-Language est normalisé (#4393) — sans cela les metadata
 *    (title/description) restaient FR en dur pour les visiteurs en/tr/ar
 *    alors que le contenu et `<html lang>` étaient déjà localisés.
 */

const SESSION_COOKIE_NAME = 'leopardo_token';

/**
 * ADR-0039 §3 étape 1 (#10311) — origine de l'application dashboard dédiée.
 * Surchargeable par environnement pour les déploiements de préproduction.
 */
const DASHBOARD_APP_ORIGIN =
  process.env.NEXT_PUBLIC_DASHBOARD_APP_URL ?? 'https://app.leopardo-rh.com';

const DASHBOARD_PREFIXES = [  '/dashboard',
  '/absences',
  '/attendance',
  '/billing',
  '/contracts',
  '/employees',
  '/partner',
  '/payroll',
  '/reports',
  '/training',
  '/settings',
  '/social',
  '/social-marketing',
  '/restaurant',
  '/showcase',
  // BC-40 LIBRARY (#9241) — administration de la bibliothèque du tenant.
  '/library-admin',
  // FUND-090 : gestion des cagnottes (route protégée tenant).
  '/fundraising',
  // BC-19 (#7425) — mur de caméras + détail : même gate cosmétique de session
  // que le reste de la zone dashboard (la garde réelle reste l'API).
  '/cameras',
  // #7400 — flotte & véhicules de service (module horizontal).
  '/fleet',
  // #7663 — CRM, comptabilité applicative (vitrine = /comptabilite),
  // gestion scolaire, stations-service : servis sans session jusqu'ici.
  '/crm',
  '/accounting',
  '/edu-manager',
  // BC-30 HEALTH (#7792) — verticale HealthManager (données de santé).
  '/health',
  // BC-36 TRADE (TRADE-009/#8484) — verticale International Trade OS : même
  // gate cosmétique de session que le reste de la zone dashboard (la garde
  // réelle reste l'API, gate `module.trade` fail-closed). Chemin `/trade-os` :
  // `/trade` est la page PUBLIQUE de la vitrine (#8489).
  '/trade-os',
  // BC-32 HOSPITALITY (#7943) — verticale HospitalityManager (données tenant).
  '/hospitality',
  // BC-33 PHARMACY (#9621) — visibilité publique de l'officine : coordonnées et
  // activation de l'annuaire public (données de configuration du tenant).
  '/pharmacy',
  '/fuel',
  // BC-37 FARM OS (#10256) — exploitation agricole (cheptel, parcelles,
  // finance du tenant) : même gate cosmétique de session que le reste de la
  // zone dashboard ; la garde réelle reste l'API (`module.farm_os`).
  '/farm',
  // #8447 — « Mon Logiciel » (hub des apps du tenant) : zone dashboard.
  '/mon-logiciel',
  // ATS — pipeline recruteur : dossiers de candidature (données personnelles
  // des candidats, CV, historique de statut). Même gate cosmétique de session
  // que le reste de la zone dashboard ; la garde réelle reste l'API (policy +
  // scope BelongsToCompany, 404 hors tenant).
  '/recruitment',
  // BC-17 — espace vendeur (produits, stock, caisse) : zone dashboard.
  '/commerce',
  // BC-40 LIBRARY (#9224) — back-office de la bibliothèque du tenant :
  // même gate cosmétique de session que le reste de la zone dashboard (la
  // garde réelle reste l'API : policy + scope BelongsToCompany).
  '/library-admin',

  // #7759 — tickets support côté client (zone dashboard).
  '/support',
  // BC-29 COMMUNICATION (#7691) — boîte connectée (zone dashboard).
  '/communication',
  // #7908 — page « Modules » (statut, auto-activation) : zone dashboard.
  '/modules',
  // BOS-035 (#8224) — panneau Assistant Leo IA : zone dashboard.
  '/assistant',
  // BC-35 VTC (#8349, VTC-07/#8363) — console dispatch : zone dashboard.
  '/vtc',
  // BOS-CHAT (#8751) — messagerie horizontale : zone dashboard.
  '/chat',
  // BOS-CHAT (#8760) — boîte de réception des demandes publiques : messages de
  // CLIENTS, contenu commercial et données personnelles de tiers.
  '/demandes-publiques',
  // #9333 — piste d'audit du tenant : traçabilité nominative, zone dashboard.
  '/audit-logs',
  // SALON-001 (#10244) — espace salon : même gate cosmétique de session que
  // le reste de la zone dashboard (la garde réelle reste l'API : policy +
  // scope BelongsToCompany, 403 pour un client).
  '/salon',
  // EVENTS (#10284) — espace organisateur (création, billetterie, invités,
  // budget, check-in) : zone dashboard, jamais servie sans session.
  '/evenements',
];

export function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;

  // #10041 — ROUTAGE PAR DOMAINE des vitrines verticales.
  //
  // ## Le défaut que ce bloc ferme
  //
  // L'architecture déclarée est « une vitrine par verticale, chacune avec son
  // propre domaine » (`docs/ops/DOMAINS.md`, `identity/*-identity.ts`). Les
  // identités, les palettes et les domaines canoniques existaient, et un
  // endpoint API `GET /public/brands/by-host` aussi — mais **rien ne reliait le
  // host de la requête à une verticale**. Les huit vitrines étaient donc
  // servies par chemin, sur un seul domaine : le modèle décrivait huit
  // vitrines, le routage en servait une.
  //
  // ## Ce que fait ce bloc, et ce qu'il ne fait pas
  //
  // Il RÉÉCRIT le chemin, il ne redirige pas. Sur
  // `restaurants.leopardo.app/chez-marcel`, le visiteur voit `/chez-marcel` et
  // l'application sert `/restaurants/chez-marcel` : le domaine EST la
  // verticale, donc le préfixe est redondant dans la barre d'adresse. Une
  // redirection 308 aurait exposé le préfixe interne et cassé les liens
  // partagés qui pointent déjà `/restaurants/x`.
  //
  // Il ne touche à RIEN quand le host n'est pas un domaine de vitrine
  // (`resolveVerticalByHost` rend `null`) : dashboard, admin, vitrine
  // commerciale et `localhost` gardent leur routage par chemin. C'est la règle
  // fail-closed du registre — jamais d'identité par défaut.
  //
  // ## Pourquoi la réécriture précède la garde de session
  //
  // Un domaine de vitrine ne sert QUE des pages publiques. Réécrire d'abord
  // garantit que la garde de session ci-dessous s'évalue sur le chemin réel
  // (`/restaurants/...`), et non sur le chemin nu du domaine — sinon
  // `restaurants.leopardo.app/dashboard` contournerait la garde en arrivant
  // comme `/dashboard` sur un host qui n'est pas censé le servir.
  const rawHost = request.headers.get('host');
  const surfaceIdentity = resolveVerticalByHost(rawHost, surfaceRegistry);

  let effectivePathname = pathname;
  let rewrittenUrl: URL | null = null;

  if (surfaceIdentity) {
    const decision = evaluateSurfaceHostRequest(
      surfaceIdentity,
      pathname,
      surfaceRegistry,
      PROTECTED_PREFIXES,
    );

    if (decision.kind === 'deny') {
      const nonce = generateCspNonce();
      const csp = buildCspDirectives({ nonce });
      const denied = new NextResponse('Not Found', { status: 404 });
      denied.headers.set(cspHeaderName(), csp);
      denied.headers.set('x-robots-tag', 'noindex, nofollow');
      denied.headers.set('x-surface-vertical', surfaceIdentity.vertical);
      return denied;
    }

    if (decision.kind === 'rewrite') {
      const url = request.nextUrl.clone();
      url.pathname = decision.pathname;
      effectivePathname = decision.pathname;
      rewrittenUrl = url;
    }
  }

  // #7488 (décision #7487) — fin du choix de plan à l'inscription : `/signup`
  // est accessible SANS `?plan=`. Le paramètre reste accepté (campagnes qui
  // ciblent une offre : le formulaire affiche alors le rappel de l'offre),
  // mais rien ne redirige plus vers `/pricing#plans` (règle #7238 abrogée).
  // #8762 — matching par SEGMENT, pas par préfixe brut.
  //
  // `pathname.startsWith('/restaurant')` capturait aussi `/restaurants` et
  // `/restaurants/{slug}` : l'annuaire public des restaurants (RESTO-903) et
  // ses fiches étaient donc redirigés vers `/auth/login` pour tout visiteur
  // anonyme — une page publique indexable qui répond 307 vers le login. Le
  // même piège guettait toute future paire de routes dont l'une est le préfixe
  // littéral de l'autre (`/trade` vs `/trade-os`, `/shop` vs `/showcase`…).
  //
  // On exige donc soit l'égalité exacte, soit un vrai sous-segment (`/x/…`).
  // C'est la règle déjà appliquée par `protected-prefixes.test.ts` : le proxy
  // et son test de garde partagent désormais la même sémantique.
  const isDashboard = DASHBOARD_PREFIXES.some(
    (prefix) => effectivePathname === prefix || effectivePathname.startsWith(`${prefix}/`),
  );

  const token = request.cookies.get(SESSION_COOKIE_NAME)?.value;

  // NOTE (issue #3522): this is a cosmetic/UX gate only, meant to avoid
  // serving dashboard HTML/JS to obviously unauthenticated visitors before
  // the client-side app mounts. It is NOT a security boundary: a valid
  // shape here does not mean a valid session. Real authentication and
  // authorization are enforced server-side by the API on every request.
  //
  // Deux formats de cookie sont acceptés (issue #6726/#6679) :
  //  - token opaque historique (>= 20 caractères alnum/._-) ;
  //  - token Sanctum `{id}|{plaintext}` (ex. « 990|1FVyYnVzSbMu8F1OCOtk… »),
  //    posé par le route handler `app/api/v1/auth/login/route.ts` — le `|`
  //    était exclu du regex d'origine, rendant le dashboard inaccessible ;
  //  - même forme avec pipe URL-encodé `%7C` (clients qui encodent le cookie).
  const isValidToken =
    !!token &&
    token.length >= 20 &&
    (/^[A-Za-z0-9._-]+$/.test(token) ||
      /^\d+\|[A-Za-z0-9._-]+$/.test(token) ||
      /^\d+%7C[A-Za-z0-9._-]+$/.test(token));

  // Sur le domaine propre d'une vitrine grand public (`surfaceIdentity !== null`),
  // on n'évalue JAMAIS la garde de session entreprise ni les redirections
  // SaaS (`/auth/login`, `/dashboard`, `/restaurateur`) : le domaine est
  // strictement cloisonné et public.
  if (!surfaceIdentity) {
    if (effectivePathname === '/restaurant' && !isValidToken) {
      const marketingUrl = new URL('/restaurateur', request.url);
      return NextResponse.redirect(marketingUrl);
    }

    // ADR-0039 §3 étape 1 (#10311) — l'espace entreprise authentifié a été
    // EXTRAIT dans `front/dashboard` (app.leopardo-rh.com). Ces chemins
    // n'existent plus dans cette application : ils ne doivent donc plus être
    // rendus ici (ni 404, ni gate de session locale). On redirige vers
    // l'application dédiée en conservant chemin et query, pour que les liens
    // déjà partagés et les favoris continuent de fonctionner.
    //
    // La redirection est INCONDITIONNELLE (avec ou sans cookie) : le cookie
    // `leopardo_token` est posé sur le domaine parent `.leopardo-rh.com`, donc
    // l'app cible le reçoit et applique sa propre garde. Décider ici, sur une
    // origine qui ne sert plus ces routes, ne ferait que dupliquer une règle
    // d'authentification dans une application qui n'en a plus la charge.
    //
    // #10496 — GARDE ANTI-BOUCLE. La redirection est inconditionnelle, donc si
    // `NEXT_PUBLIC_DASHBOARD_APP_URL` pointe sur CETTE application, le 307
    // revient sur la même route et le proxy la redirige encore : le navigateur
    // abandonne en `net::ERR_TOO_MANY_REDIRECTS`. Cas réel : le E2E de
    // `front/web` (dont le serveur est `http://localhost:3000`) reçoit la
    // surcharge `NEXT_PUBLIC_DASHBOARD_APP_URL=http://localhost:3000` — la
    // redirection doit alors revenir sur le serveur de test, pas boucler.
    // On compare donc l'origine de la requête à la cible : même origine = pas
    // de redirection, la requête continue vers le handler local (qui répondra
    // 404 si la route n'existe plus, comme avant #10311).
    if (isDashboard) {
      const dashboardOrigin = new URL(DASHBOARD_APP_ORIGIN).origin;
      if (request.nextUrl.origin !== dashboardOrigin) {
        const target = new URL(
          `${effectivePathname}${request.nextUrl.search}`,
          DASHBOARD_APP_ORIGIN,
        );
        return NextResponse.redirect(target, 307);
      }
    }

    if (effectivePathname === '/signup' && isValidToken) {
      return NextResponse.redirect(new URL('/dashboard', request.url));
    }

    if (effectivePathname === '/business' && isValidToken) {
      return NextResponse.redirect(new URL('/dashboard', request.url));
    }
  }

  // Vitrine : propager la locale SSR aux layouts via un en-tête (issues #4004,
  // #4393). `?lang=` prime sur Accept-Language (comportement #4173) ; le
  // header est TOUJOURS posé (défaut fr) pour un comportement déterministe.
  const urlLang = request.nextUrl.searchParams.get('lang');
  const lang = urlLang && isSupportedLocale(urlLang)
    ? urlLang
    : resolveSsrVitrineLang(null, request.headers.get('accept-language'));
  // #7650 — CSP enforce avec nonce par requête. Le nonce est posé sur les
  // EN-TÊTES DE LA REQUÊTE : Next le lit dans `content-security-policy`
  // (cf. `parseRequestHeaders`) et l'appose sur ses propres scripts inline
  // (bootstrap, flight data) et preloads — possible parce que TOUTES les
  // routes HTML sont rendues dynamiquement (le root layout lit `headers()`,
  // #3807). `x-nonce` sert aux composants serveur qui rendent un script
  // inline explicite (le Consent Mode par défaut de `layout.tsx`).
  const nonce = generateCspNonce();
  const csp = buildCspDirectives({ nonce });
  const requestHeaders = new Headers(request.headers);
  requestHeaders.set('x-nonce', nonce);
  requestHeaders.set('content-security-policy', csp);
  requestHeaders.set('x-vitrine-lang', lang);
  if (surfaceIdentity) {
    requestHeaders.set('x-surface-vertical', surfaceIdentity.vertical);
    requestHeaders.set('x-surface-host', normalizeHost(rawHost));
  } else {
    requestHeaders.delete('x-surface-vertical');
    requestHeaders.delete('x-surface-host');
  }

  const response = rewrittenUrl
    ? NextResponse.rewrite(rewrittenUrl, { request: { headers: requestHeaders } })
    : NextResponse.next({ request: { headers: requestHeaders } });
  // Enforce par défaut ; `CSP_REPORT_ONLY=true` = levier de rollback (#7650).
  response.headers.set(cspHeaderName(), csp);
  response.headers.set('x-vitrine-lang', lang);
  if (surfaceIdentity) {
    response.headers.set('x-surface-vertical', surfaceIdentity.vertical);
  }

  return response;
}

// #7305 — la convention `proxy` conserve `config.matcher` tel quel (littéraux
// obligatoires : Next les analyse statiquement) ; `protected-prefixes.test.ts`
// garde l'alignement avec `PROTECTED_PREFIXES` / `VITRINE_LANG_PREFIXES`.
export const config = {
  matcher: [
    // Zone dashboard protégée (source PROTECTED_PREFIXES, garde #3377).
    '/dashboard/:path*',
    '/absences/:path*',
    '/attendance/:path*',
    '/attendance/geo/:path*', // géo pointage (source unique #3377)
    '/billing/:path*',
    '/contracts/:path*',
    '/employees/:path*',
    '/partner/:path*',
    '/payroll/:path*',
    '/reports/:path*',
    '/training/:path*',
    '/settings/:path*',
    '/social/:path*',
    '/social-marketing/:path*',
    '/restaurant/:path*', // BC-25 portail client (split /restaurant → /restaurateur)
    '/showcase/:path*', // BC-27 site vitrine tenant (management) — gate session
    '/library-admin/:path*', // BC-40 (#9241) administration bibliothèque — gate session
    '/fundraising/:path*', // FUND-090 gestion des cagnottes (espace tenant) — gate session
    '/cameras/:path*', // BC-19 mur de caméras + détail (#7425) — gate session
    '/fleet/:path*', // #7400 flotte & véhicules de service (module horizontal)
    '/crm/:path*', // #7663 CRM — gate session (source unique #3377)
    '/accounting/:path*', // #7663 comptabilité applicative (vitrine = /comptabilite)
    '/edu-manager/:path*', // #7663 gestion scolaire — gate session
    '/health/:path*', // BC-30 (#7792) HealthManager — gate session
    '/hospitality/:path*', // BC-32 (#7943) HospitalityManager — gate session
    '/fuel/:path*', // #7663 stations-service — gate session
    '/farm/:path*', // BC-37 FARM OS (#10256) exploitation agricole — gate session
    '/mon-logiciel/:path*', // #8447 Mon Logiciel (hub apps tenant) — gate session
    '/recruitment/:path*', // ATS — pipeline recruteur (données candidats) — gate session
    '/commerce/:path*', // BC-17 espace vendeur — gate session (source unique #3377)

    '/support/:path*', // #7759 tickets support côté client — gate session
    '/communication/:path*', // BC-29 (#7691) boîte connectée — gate session
    '/modules/:path*', // #7908 page Modules (statut, auto-activation) — gate session
    '/assistant/:path*', // BOS-035 (#8224) assistant Leo IA — gate session
    '/vtc/:path*', // BC-35 VTC (#8349, VTC-07/#8363) console dispatch — gate session
    '/trade-os/:path*', // BC-36 TRADE (TRADE-009/#8484) espace International Trade OS — gate session
    '/pharmacy/:path*', // BC-33 PHARMACY (#9621) visibilité publique de l'officine — gate session
    '/chat/:path*', // BOS-CHAT (#8751) messagerie horizontale — gate session
    '/demandes-publiques/:path*', // BOS-CHAT (#8760) boîte de réception publique — gate session
    '/library-admin/:path*', // BC-40 LIBRARY (#9224) back-office bibliothèque — gate session
    '/audit-logs/:path*', // #9333 piste d'audit du tenant — gate session
    '/salon/:path*', // SALON-001 (#10244) espace salon — gate session
    '/evenements/:path*', // EVENTS (#10284) espace organisateur — gate session
    // Vitrine BUSINESS — ?lang= → en-tête x-vitrine-lang (issue #4004).
    // Depuis #9358 la vitrine commerciale vit sous `/business` : une seule
    // entrée de matcher couvre ses 36 pages (l'ancienne liste énumérait
    // chaque route à la racine, ce qui n'est plus vrai).
    '/business',
    '/business/:path*',
    // Portail client des documents partagés (issue #5233) : route PUBLIQUE
    // restée à la racine (le token de partage est la credential).
    '/documents/:path*',
    // #7650 — CSP enforce + nonce : le proxy doit voir TOUTES les routes HTML
    // (auth, shop, kiosk, order, portails publics…), pas seulement la zone
    // dashboard et la vitrine. Exclusions : routes API Next (`/api/*`, pas de
    // document HTML), assets `/_next/*` et tout chemin de fichier (contient un
    // point : sw.js, sitemap.xml, robots.txt, llms.txt, images…). Les entrées
    // littérales ci-dessus restent la source lisible des zones gardées
    // (tests protected-prefixes) ; ce motif n'ajoute que les en-têtes.
    '/((?!api/|_next/|.*\\..*).*)',
  ],
};
