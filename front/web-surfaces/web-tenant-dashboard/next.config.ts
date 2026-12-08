import type { NextConfig } from "next";

/**
 * ── #7305 — racine du workspace explicite (Turbopack) ─────────────────────
 * Le dépôt contient DEUX lockfiles : `/package-lock.json` (stub du monorepo,
 * « no npm workspaces, each sub-project manages its own lockfile ») et
 * `/front/web-surfaces/web-tenant-dashboard/package-lock.json` (le vrai, celui de cette app). Next en
 * déduisait la racine du workspace au niveau du monorepo et le build
 * affichait :
 *   ⚠ Warning: Next.js inferred your workspace root, but it may not be correct.
 *     We detected multiple lockfiles and selected the directory of
 *     /…/package-lock.json as the root directory.
 *   ⚠ Detected additional lockfiles: /…/front/web-surfaces/web-tenant-dashboard/package-lock.json
 *
 * `turbopack.root` fixé sur le répertoire de CE fichier (= `front/web-surfaces/web-tenant-dashboard`) rend la
 * racine déterministe et supprime l'inférence : `front/web-surfaces/web-tenant-dashboard` est autonome et
 * n'importe aucun fichier hors de son répertoire (le catalogue i18n partagé y
 * est **recopié** par `shared/i18n/sync/sync-web.js`, il n'est pas résolu à
 * l'exécution).
 *
 * ⚠ Ne PAS pointer cette racine vers le monorepo : Next propage la valeur à
 * `outputFileTracingRoot` (cf. `server/config.js`), qui vaut aujourd'hui
 * `front/web-surfaces/web-tenant-dashboard` — c'est le défaut (`config.outputFileTracingRoot || dir`). Élargir
 * la trace au monorepo a déjà cassé le déploiement Vercel de la vitrine
 * (entrée CHANGELOG « déploiement Vercel de la vitrine en échec depuis le
 * 2026-07-19 » → retrait de `outputFileTracingRoot` + `turbopack.root`). Ici la
 * trace ne bouge pas : seul l'avertissement d'inférence disparaît.
 * ───────────────────────────────────────────────────────────────────────────
 */
/**
 * Content-Security-Policy — DÉPLACÉE dans le proxy (issue #7650).
 *
 * Historique : née Report-Only (#1300), maintenue Report-Only par la décision
 * datée du 2026-08-09 (#1607, checklist de bascule jamais cochée, `CSP_ENFORCE`
 * jamais activé) — une CSP report-only ne bloque rien. L'audit #7650 acte la
 * bascule en ENFORCE, ce qui exige un nonce PAR REQUÊTE : impossible ici (les
 * headers de `next.config.ts` sont statiques). La politique vit désormais dans
 * `src/lib/csp.ts` (source unique des directives, `connect-src` par
 * environnement via `NEXT_PUBLIC_API_URL`) et est émise par `src/proxy.ts`
 * avec `'nonce-…' 'strict-dynamic'` et SANS `'unsafe-inline'` dans
 * script-src. Ne PAS réintroduire de CSP ici : deux polices enforce
 * s'intersectent et la copie statique (sans nonce) bloquerait tout.
 * Rollback opérationnel : `CSP_REPORT_ONLY=true` (cf. `src/lib/csp.ts`).
 */
const nextConfig: NextConfig = {
  /**
   * Next bloque les ressources de développement (`/_next/*`) quand l'en-tête
   * `Origin` ne correspond pas à l'hôte du serveur : ouvrir
   * `http://127.0.0.1:3000` (ou l'IP LAN depuis un téléphone) donne une **page
   * affichée mais non interactive** — les chunks JS sont refusés, React ne
   * s'hydrate jamais, et aucun clic ne répond (constaté le 2026-09-14 sur le
   * tunnel d'inscription). `localhost` passe nativement ; on autorise donc
   * explicitement l'hôte de boucle numérique. Développement uniquement.
   */
  allowedDevOrigins: ['127.0.0.1'],

  // #7305 — racine du workspace explicite.
  //
  // Le dépôt est un monorepo à DEUX lockfiles (`/package-lock.json` et
  // `/front/web-surfaces/web-tenant-dashboard/package-lock.json`) : Next devait « deviner » la racine et
  // choisissait le dossier PARENT à chaque build, en émettant
  // `⚠ Next.js inferred your workspace root, but it may not be correct.`
  // La racine est donc déclarée : le build (Turbopack) et la trace des fichiers
  // serveur ne dépendent plus d'une heuristique — un build reproductible, et
  // pas de fichiers du monorepo embarqués par erreur dans le bundle.
  turbopack: {
    root: __dirname,
  },
  outputFileTracingRoot: __dirname,

  // Image optimization
  images: {
    formats: ["image/avif", "image/webp"],
    deviceSizes: [640, 750, 828, 1080, 1200, 1920, 2048, 3840],
    imageSizes: [16, 32, 48, 64, 96, 128, 256, 384],
    minimumCacheTTL: 60 * 60 * 24 * 365, // 1 year
    // SVG distant : désactivé par défaut pour éviter les documents SVG actifs.
    // Réactivation uniquement après revue des sources et de la CSP.
    dangerouslyAllowSVG: process.env.NEXT_IMAGE_ALLOW_SVG === "true",
    contentSecurityPolicy: "default-src 'self'; script-src 'none'; sandbox;",
  },

  // Compression
  compress: true,

  // Headers for caching and security
  headers: async () => [
    {
      source: "/images/:path*",
      headers: [
        {
          key: "Cache-Control",
          value: "public, max-age=31536000, immutable",
        },
      ],
    },
    {
      source: "/fonts/:path*",
      headers: [
        {
          key: "Cache-Control",
          value: "public, max-age=31536000, immutable",
        },
      ],
    },
    {
      source: "/:path*",
      headers: [
        {
          key: "X-Content-Type-Options",
          value: "nosniff",
        },
        {
          key: "X-Frame-Options",
          value: "DENY",
        },
        {
          key: "X-XSS-Protection",
          value: "1; mode=block",
        },
        {
          key: "Strict-Transport-Security",
          value: "max-age=31536000; includeSubDomains",
        },
        {
          key: "Referrer-Policy",
          value: "strict-origin-when-cross-origin",
        },
        {
          key: "Permissions-Policy",
          // #8762 — `geolocation=(self)` et non `()` : la passerelle publique
          // `/decouvrir` propose « Autour de moi » (`navigator.geolocation`).
          // Avec `geolocation=()`, Chromium refusait l'API au niveau du
          // document (`Permissions policy violation`, code 1) AVANT même la
          // demande d'autorisation utilisateur : le bouton ne pouvait donc
          // jamais fonctionner en production. L'ouverture reste strictement
          // limitée à NOTRE origine (aucun iframe tiers ne peut demander la
          // position), et microphone/caméra restent totalement interdits.
          value: "geolocation=(self), microphone=(), camera=()",
        },
        // #7650 — plus de CSP ici : elle est émise par le proxy en mode
        // enforce avec un nonce par requête (cf. bloc de décision ci-dessus).
      ],
    },
    {
      // #5429 — portail client : les URL tokenisées /documents/shared/*
      // ne doivent JAMAIS fuiter le token via l'en-tête Referer (polices,
      // analytics, images tiers). no-referrer strict, défini APRÈS la règle
      // globale (les règles postérieures écrasent pour la même clé).
      source: "/documents/shared/:path*",
      headers: [
        {
          key: "Referrer-Policy",
          value: "no-referrer",
        },
        {
          key: "X-Content-Type-Options",
          value: "nosniff",
        },
      ],
    },
    {
      source: "/sitemap.xml",
      headers: [
        {
          key: "Content-Type",
          value: "application/xml; charset=utf-8",
        },
        {
          key: "Cache-Control",
          value: "public, s-maxage=3600, stale-while-revalidate=86400",
        },
      ],
    },
    {
      source: "/robots.txt",
      headers: [
        {
          key: "Content-Type",
          value: "text/plain; charset=utf-8",
        },
        {
          key: "Cache-Control",
          value: "public, s-maxage=3600, stale-while-revalidate=86400",
        },
      ],
    },
  ],

  // Redirects for old image paths and SEO
  redirects: async () => [
    // #7259 : le lien d'activation envoyé par e-mail est construit côté API
    // (`UserInvitationService` → `{FRONTEND_URL}/activate/{token}`) alors que la
    // page réellement servie est `/auth/activate/{token}` : le lien répondait
    // 404 (vérifié en dev et en prod). On redirige ici pour réparer **aussi les
    // e-mails déjà envoyés**, sans dépendre d'un redéploiement de l'API.
    // `permanent: false` (307) volontairement : c'est une compatibilité, pas
    // une règle définitive — un 301 resterait mémorisé par le navigateur si
    // l'emplacement canonique évoluait encore.
    {
      source: "/activate/:token",
      destination: "/auth/activate/:token",
      permanent: false,
    },
    // #7662 : URLs « devinables » tapées/partagées par les prospects — vérifiées
    // 404 en prod le 2026-09-19. Les alias d'auth/inscription sont en 307
    // (compatibilité, l'emplacement canonique peut encore bouger — précédent
    // #7259) ; les slugs FR des pages canoniques EN sont en 301 (règle SEO
    // définitive, précédent #7101). La query (`?lang=`, `?source=`) est
    // transférée automatiquement par Next.
    {
      source: "/login",
      destination: "/auth/login",
      permanent: false,
    },
    {
      source: "/connexion",
      destination: "/auth/login",
      permanent: true,
    },
    {
      source: "/register",
      destination: "/business/signup",
      permanent: false,
    },
    {
      source: "/inscription",
      destination: "/business/signup",
      permanent: true,
    },
    // L'onboarding self-service commence sur /signup (aucune page /onboarding
    // n'existe — seule l'API d'activation par invitation vit sous ce nom).
    {
      source: "/onboarding",
      destination: "/business/signup",
      permanent: false,
    },
    {
      source: "/tarifs",
      destination: "/business/pricing",
      permanent: true,
    },
    {
      source: "/a-propos",
      destination: "/business/about",
      permanent: true,
    },
    // #7101 : l'i18n vitrine passe par `?lang=` (issue #4004/#4173) — aucune route
    // préfixée n'existe. Les chemins /fr /en /ar /tr (et sous-chemins) répondaient
    // 404 ; on les redirige en 301 vers la forme canonique `?lang=` pour ne jamais
    // servir de 404 sur ces chemins réservés (SEO + liens partagés).
    {
      source: "/:locale(fr|en|tr|ar)/:path*",
      destination: "/:path*?lang=:locale",
      permanent: true,
    },
    // ADR-0016 Phase 5 (#5356) + rename UI (#5440) : /smart-attendance → /attendance/geo
    {
      source: "/smart-attendance/:path*",
      destination: "/attendance/geo/:path*",
      permanent: true,
    },
    {
      source: "/smart-attendance",
      destination: "/attendance/geo",
      permanent: true,
    },
    {
      source: "/images/old/:path*",
      destination: "/images/:path*",
      permanent: true,
    },
    // #9358 — la vitrine commerciale est passée de la racine à `/business`.
    // Ces 301 préservent le SEO et les liens déjà partagés/indexés : sans eux,
    // les 36 pages historiques (dont /pricing et /demo, très liées) tomberaient
    // en 404. `permanent: true` est ici une règle DÉFINITIVE (contrairement aux
    // alias d'auth en 307) : l'emplacement canonique ne bougera plus.
    // ⚠️ `/documents` est redirigé en EXACT seulement : `/documents/shared/*`
    // (portail de partage public, #5233) reste servi à la racine.
    { source: "/about", destination: "/business/about", permanent: true },
    { source: "/about/:path*", destination: "/business/about/:path*", permanent: true },
    { source: "/alternatives", destination: "/business/alternatives", permanent: true },
    { source: "/alternatives/:path*", destination: "/business/alternatives/:path*", permanent: true },
    { source: "/blog", destination: "/business/blog", permanent: true },
    { source: "/blog/:path*", destination: "/business/blog/:path*", permanent: true },
    { source: "/branding", destination: "/business/branding", permanent: true },
    { source: "/branding/:path*", destination: "/business/branding/:path*", permanent: true },
    { source: "/careers", destination: "/business/careers", permanent: true },
    { source: "/careers/:path*", destination: "/business/careers/:path*", permanent: true },
    { source: "/case-studies", destination: "/business/case-studies", permanent: true },
    { source: "/case-studies/:path*", destination: "/business/case-studies/:path*", permanent: true },
    { source: "/changelog", destination: "/business/changelog", permanent: true },
    { source: "/changelog/:path*", destination: "/business/changelog/:path*", permanent: true },
    { source: "/checkout", destination: "/business/checkout", permanent: true },
    { source: "/checkout/:path*", destination: "/business/checkout/:path*", permanent: true },
    { source: "/comptabilite", destination: "/business/comptabilite", permanent: true },
    { source: "/comptabilite/:path*", destination: "/business/comptabilite/:path*", permanent: true },
    { source: "/contact", destination: "/business/contact", permanent: true },
    { source: "/contact/:path*", destination: "/business/contact/:path*", permanent: true },
    { source: "/demo", destination: "/business/demo", permanent: true },
    { source: "/demo/:path*", destination: "/business/demo/:path*", permanent: true },
    { source: "/docs", destination: "/business/docs", permanent: true },
    { source: "/docs/:path*", destination: "/business/docs/:path*", permanent: true },
    { source: "/documents", destination: "/business/documents", permanent: true },
    { source: "/documents/:path*", destination: "/business/documents/:path*", permanent: true },
    { source: "/download", destination: "/business/download", permanent: true },
    { source: "/download/:path*", destination: "/business/download/:path*", permanent: true },
    { source: "/employes", destination: "/business/employes", permanent: true },
    { source: "/employes/:path*", destination: "/business/employes/:path*", permanent: true },
    { source: "/faq", destination: "/business/faq", permanent: true },
    { source: "/faq/:path*", destination: "/business/faq/:path*", permanent: true },
    { source: "/guides", destination: "/business/guides", permanent: true },
    { source: "/guides/:path*", destination: "/business/guides/:path*", permanent: true },
    { source: "/integrations", destination: "/business/integrations", permanent: true },
    { source: "/integrations/:path*", destination: "/business/integrations/:path*", permanent: true },
    { source: "/investir", destination: "/business/investir", permanent: true },
    { source: "/investir/:path*", destination: "/business/investir/:path*", permanent: true },
    { source: "/marketing", destination: "/business/marketing", permanent: true },
    { source: "/marketing/:path*", destination: "/business/marketing/:path*", permanent: true },
    { source: "/mobile", destination: "/business/mobile", permanent: true },
    { source: "/mobile/:path*", destination: "/business/mobile/:path*", permanent: true },
    { source: "/packs", destination: "/business/packs", permanent: true },
    { source: "/packs/:path*", destination: "/business/packs/:path*", permanent: true },
    { source: "/pricing", destination: "/business/pricing", permanent: true },
    { source: "/pricing/:path*", destination: "/business/pricing/:path*", permanent: true },
    { source: "/restaurateur", destination: "/business/restaurateur", permanent: true },
    { source: "/restaurateur/:path*", destination: "/business/restaurateur/:path*", permanent: true },
    { source: "/signup", destination: "/business/signup", permanent: true },
    { source: "/signup/:path*", destination: "/business/signup/:path*", permanent: true },
    { source: "/testimonials", destination: "/business/testimonials", permanent: true },
    { source: "/testimonials/:path*", destination: "/business/testimonials/:path*", permanent: true },
    { source: "/trade", destination: "/business/trade", permanent: true },
    { source: "/trade/:path*", destination: "/business/trade/:path*", permanent: true },
    { source: "/videos", destination: "/business/videos", permanent: true },
    { source: "/videos/:path*", destination: "/business/videos/:path*", permanent: true },
    // Redirect old blog URLs if they exist
    {
      source: "/blog/old/:slug",
      destination: "/business/blog/:slug",
      permanent: true,
    },
  ],

  // ISR configuration
  onDemandEntries: {
    maxInactiveAge: 60 * 60 * 1000, // 1 hour
    pagesBufferLength: 5,
  },

  // Security: remove X-Powered-By header
  poweredByHeader: false,

  // Experimental features for performance
  experimental: {
    // BOS-B-02 — active `forbidden()` / `unauthorized()` (App Router). Sans ce
    // drapeau, `forbidden()` lève une erreur générique au lieu de rendre
    // `app/forbidden.tsx` : un rôle insuffisant tombait sur la frontière
    // d'erreur 500 au lieu d'une page 403 explicite.
    authInterrupts: true,
    optimizePackageImports: ["lucide-react"],
    // #7531 — `optimizeCss` retiré : l'option exige `critters`, qui n'est
    // déclaré NI dans `package.json` NI dans `package-lock.json` (donc absent
    // d'un install propre → panne au build). Elle n'a par ailleurs aucun effet
    // sous App Router (le portail web est entièrement en `app/`), et son
    // `require('critters')` différé masquait l'erreur réelle derrière un 500.
    scrollRestoration: true,
    // #OOM — le build de production dépassait la mémoire par défaut de Node
    // (≈2 Go) : la phase TypeScript de `next build` était tuée (OOM) alors que
    // `tsc --noEmit` passait seul. Ces deux réglages réduisent le pic mémoire
    // du build sans changer le bundle produit.
    webpackMemoryOptimizations: true,
    // ADR-0039 étape 1 (#10311) — le build de cette app tourne aussi sur des
    // runners à 1 vCPU / 2 Go. Next dimensionne par défaut la collecte des
    // données de page sur le nombre de cœurs DÉTECTÉS (47 workers observés en
    // sandbox), ce qui fait tuer le processus par l'OOM killer. Le plafond est
    // donc explicite : le build reste reproductible et ne dépend plus de la
    // machine qui l'exécute.
    cpus: Number(process.env.NEXT_BUILD_CPUS ?? 2),
  },
};

export default nextConfig;
