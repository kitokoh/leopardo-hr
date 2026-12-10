/**
 * @jest-environment node
 */
import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';

import { NextRequest } from 'next/server';

import { proxy } from '@/proxy';

/**
 * Issue #7305 — migration Next 16 `middleware` → `proxy`.
 *
 * Next 16 déprécie la convention de fichier : au build comme au démarrage on
 * lisait `⚠ The "middleware" file convention is deprecated. Please use "proxy"
 * instead.` Le fichier `front/web/src/middleware.ts` portait trois
 * responsabilités **critiques** : ce test les verrouille une par une, ainsi que
 * la convention elle-même (export `proxy`, plus aucun `middleware.ts`), pour
 * que la migration ne puisse pas « faire taire un avertissement » en cassant un
 * comportement :
 *   1. gate d'auth de la zone dashboard (`/dashboard`, `/payroll`, …) ;
 *   2. `/signup` accessible sans offre (#7488) ; visiteur déjà connecté →
 *      `/dashboard` ;
 *   3. normalisation de la locale vitrine → en-tête `x-vitrine-lang`.
 */
describe('proxy — convention Next 16 + responsabilités préservées (#7305)', () => {
  const base = 'https://app.example.com';
  const sessionCookie = '990|1FVyYnVzSbMu8F1OCOtk';

  function request(
    path: string,
    { token, acceptLanguage }: { token?: string; acceptLanguage?: string } = {},
  ): NextRequest {
    const req = new NextRequest(`${base}${path}`, {
      headers: acceptLanguage ? { 'accept-language': acceptLanguage } : undefined,
    });
    if (token) req.cookies.set('leopardo_token', token);
    return req;
  }

  describe('① convention de fichier (Next 16)', () => {
    it("exporte une fonction `proxy` et plus de fonction `middleware`", async () => {
      const mod = await import('@/proxy');
      expect(typeof mod.proxy).toBe('function');
      expect((mod as Record<string, unknown>).middleware).toBeUndefined();
    });

    it("n'expose plus `src/middleware.ts` (convention dépréciée) mais bien `src/proxy.ts`", () => {
      expect(existsSync(join(__dirname, '../../middleware.ts'))).toBe(false);
      expect(existsSync(join(__dirname, '../../proxy.ts'))).toBe(true);
    });

    it("ne déclare aucun segment `runtime` (un proxy s'exécute toujours sur Node.js)", () => {
      const src = readFileSync(join(__dirname, '../../proxy.ts'), 'utf8');
      // `export const runtime = …` est refusé par Next dans un proxy
      // (E1031 : « Route segment config is not allowed in Proxy file »).
      expect(src).not.toMatch(/export\s+const\s+runtime/);
      expect(src).toMatch(/export\s+const\s+config\s*=/);
    });
  });

  describe("② gate d'auth de la zone dashboard", () => {
    // ADR-0039 §3 étape 1 (#10311) — l'espace authentifié a été EXTRAIT dans
    // `front/dashboard` (app.leopardo-rh.com). Cette application ne sert plus
    // ces routes : elle redirige INCONDITIONNELLEMENT (307) vers l'app dédiée,
    // cookie ou pas. Le gate de session local a donc disparu d'ici ; la garde
    // réelle est appliquée par l'application cible et par l'API.
    const dashboardOrigin = 'https://app.leopardo-rh.com';

    it('redirige une requête anonyme vers l’application dashboard dédiée', () => {
      for (const path of ['/dashboard', '/payroll/2026', '/employees/42', '/settings/security/2fa']) {
        const res = proxy(request(path));
        expect(res.status).toBe(307);
        expect(res.headers.get('location')).toBe(`${dashboardOrigin}${path}`);
      }
    });

    it('redirige aussi une session valide (le cookie suit sur le domaine parent)', () => {
      const res = proxy(request('/dashboard', { token: sessionCookie }));
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe(`${dashboardOrigin}/dashboard`);
    });

    it('redirige un cookie de session au format invalide (décision déléguée)', () => {
      for (const bad of ['short', 'a|b', 'hello world 12345678901234567890']) {
        const res = proxy(request('/dashboard', { token: bad }));
        expect(res.status).toBe(307);
        expect(res.headers.get('location')).toBe(`${dashboardOrigin}/dashboard`);
      }
    });

    // #10496 — garde anti-boucle. Si la cible EST l'application courante, le
    // 307 revient sur la même route et le proxy la redirige encore : le
    // navigateur abandonne en `net::ERR_TOO_MANY_REDIRECTS`. Mesuré en CI sur
    // le E2E de `front/web` (serveur `http://localhost:3000`, surcharge
    // `NEXT_PUBLIC_DASHBOARD_APP_URL=http://localhost:3000`) : 53 occurrences.
    // Même origine = pas de redirection, on laisse le handler local répondre.
    // `DASHBOARD_APP_ORIGIN` est lu AU CHARGEMENT du module : un `import()`
    // dynamique ne le recalcule pas (cache de modules). Le cas « cible =
    // application courante » ne peut donc pas être simulé par un changement de
    // `process.env` dans un test unitaire ; il est vérifié en exécution par le
    // E2E de `front/web`, dont le serveur EST la cible. Ce test verrouille la
    // présence de la garde, pour qu'une réécriture ne la supprime pas en
    // silence et ne ramène pas la boucle `net::ERR_TOO_MANY_REDIRECTS`.
    it('porte une garde anti-boucle (#10496) comparant origine de requête et cible', () => {
      const src = readFileSync(join(__dirname, '../../proxy.ts'), 'utf-8');
      expect(src).toMatch(/request\.nextUrl\.origin\s*!==\s*dashboardOrigin/);
    });

    it('ne bloque pas la vitrine (hors zone dashboard)', () => {
      const res = proxy(request('/pricing'));
      expect(res.status).toBe(200);
    });

    /**
     * #8762 — régression : le gate comparait `pathname.startsWith(prefix)`.
     * Le préfixe protégé `/restaurant` (portail client BC-25) capturait donc
     * `/restaurants` et `/restaurants/{slug}`, c'est-à-dire l'ANNUAIRE PUBLIC
     * des restaurants (RESTO-903) et ses fiches : une page publique indexable
     * répondait 307 vers `/auth/login` pour tout visiteur anonyme.
     *
     * Le matching doit être par SEGMENT : égalité exacte ou `/préfixe/…`.
     */
    it('ne capture pas une route publique dont le nom prolonge un préfixe protégé', () => {
      for (const path of ['/restaurants', '/restaurants/chez-fatima']) {
        const res = proxy(request(path));
        expect(res.status).toBe(200);
        expect(res.headers.get('location')).toBeNull();
      }
    });

    it('protège toujours le préfixe exact et ses vrais sous-segments', () => {
      // `/restaurant` (racine du portail client BC-25) a sa propre règle : un
      // visiteur anonyme est renvoyé vers la vitrine « Je suis restaurateur »,
      // pas vers l'app dashboard. Les sous-segments, eux, passent par la
      // redirection ADR-0039 (#10311).
      const root = proxy(request('/restaurant'));
      expect(root.status).toBe(307);
      expect(root.headers.get('location')).toBe(`${base}/restaurateur`);

      for (const path of ['/restaurant/kitchen', '/restaurant/pos/42']) {
        const res = proxy(request(path));
        expect(res.status).toBe(307);
        expect(res.headers.get('location')).toBe(`https://app.leopardo-rh.com${path}`);
      }
    });
  });

  describe('③ /signup accessible sans offre (#7488)', () => {
    it.each(['/signup', '/signup?plan=pro', '/signup?plan=', '/signup?source=navbar'])(
      'sert %s directement (fin du choix de plan à l’inscription, décision #7487)',
      (path) => {
        const res = proxy(request(path));
        expect(res.status).toBe(200);
        expect(res.headers.get('location')).toBeNull();
      },
    );

    it.each(['free', 'pilot', 'operations', 'enterprise'])(
      'conserve /signup?plan=%s (le rappel d’offre reste géré par le formulaire)',
      (plan) => {
        const res = proxy(request(`/signup?plan=${plan}`));
        expect(res.status).toBe(200);
        expect(res.headers.get('location')).toBeNull();
      },
    );

    it('renvoie un visiteur DÉJÀ connecté vers /dashboard (jamais de second espace)', () => {
      const res = proxy(request('/signup', { token: sessionCookie }));
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe(`${base}/dashboard`);
    });
  });

  describe('③bis / (accueil vitrine) avec session active → /dashboard (#7492)', () => {
    it('redirige un utilisateur connecté vers son espace', () => {
      const res = proxy(request('/business', { token: sessionCookie }));
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe(`${base}/dashboard`);
    });

    it('sert l’accueil normalement à un visiteur anonyme', () => {
      const res = proxy(request('/'));
      expect(res.status).toBe(200);
      expect(res.headers.get('location')).toBeNull();
    });

    it('sert l’accueil à un cookie de forme invalide (la garde dashboard tranchera)', () => {
      const res = proxy(request('/', { token: 'trop-court' }));
      expect(res.status).toBe(200);
      expect(res.headers.get('location')).toBeNull();
    });
  });

  describe('④ normalisation de la locale vitrine (`?lang=`)', () => {
    it('propage `?lang=` dans `x-vitrine-lang`', () => {
      for (const [lang, expected] of [['en', 'en'], ['tr', 'tr'], ['ar', 'ar'], ['fr', 'fr']]) {
        const res = proxy(request(`/pricing?lang=${lang}`));
        expect(res.status).toBe(200);
        expect(res.headers.get('x-vitrine-lang')).toBe(expected);
      }
    });

    it('retombe sur Accept-Language normalisé quand `?lang=` est absent (#4393)', () => {
      expect(proxy(request('/pricing', { acceptLanguage: 'tr-TR,tr;q=0.9' })).headers.get('x-vitrine-lang')).toBe('tr');
      expect(proxy(request('/pricing', { acceptLanguage: 'de-DE,de;q=0.8' })).headers.get('x-vitrine-lang')).toBe('fr');
    });

    it('ignore un `?lang=` non supporté et suit Accept-Language', () => {
      const res = proxy(request('/pricing?lang=zz', { acceptLanguage: 'en-US,en;q=0.9' }));
      expect(res.headers.get('x-vitrine-lang')).toBe('en');
    });

    it("propage la locale même sur /signup (plus de redirection « pas d'offre » depuis #7488)", () => {
      // Avant #7488, `/signup` sans `?plan=` était renvoyé sur `/pricing#plans`
      // AVANT la pose de l'en-tête. Désormais la page est servie : l'en-tête de
      // locale doit donc être présent, comme sur toute la vitrine.
      const res = proxy(request('/signup?lang=en'));
      expect(res.status).toBe(200);
      expect(res.headers.get('x-vitrine-lang')).toBe('en');
    });
  });

  describe('responsabilité annexe préservée (split /restaurant ↔ /restaurateur)', () => {
    it('renvoie un visiteur anonyme de `/restaurant` vers la vitrine', () => {
      const res = proxy(request('/restaurant'));
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe(`${base}/restaurateur`);
    });

    it('sert `/restaurant` à une session valide et protège toujours les sous-routes', () => {
      // Session valide sur la racine : plus de renvoi vers la vitrine, la
      // redirection ADR-0039 (#10311) prend le relais vers l'app dashboard.
      const root = proxy(request('/restaurant', { token: sessionCookie }));
      expect(root.status).toBe(307);
      expect(root.headers.get('location')).toBe('https://app.leopardo-rh.com/restaurant');

      const sub = proxy(request('/restaurant/kitchen'));
      expect(sub.status).toBe(307);
      expect(sub.headers.get('location')).toBe('https://app.leopardo-rh.com/restaurant/kitchen');
    });
  });
});
