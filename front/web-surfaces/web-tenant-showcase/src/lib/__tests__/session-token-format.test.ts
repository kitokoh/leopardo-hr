/**
 * @jest-environment node
 */
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Issue #6679 (P0) — le proxy de garde du dashboard (ex-`middleware`) doit accepter le
 * format de token Sanctum posé dans le cookie de session :
 * `id|secret` (ex. `1001|HVs0OH…`) et sa forme URL-encodée `%7C`.
 *
 * La garde est cosmétique (#3522 — la vraie auth est serveur), mais un
 * faux négatif ici boucle l'utilisateur vers /auth/login après un login
 * réussi.
 */
describe('session token format vs proxy guard (#6679, ex-middleware #7305)', () => {
  it('le proxy accepte le format Sanctum id|secret et sa forme encodée %7C', async () => {
    // Test comportemental (pattern proxy-session-token.test.ts #6726) :
    // on exécute le middleware avec le cookie au format réel posé par
    // login/route.ts, au lieu d'introspecter le source (fragile).
    //
    // ADR-0039 §3 étape 1 (#10311) — le gate de session local a été remplacé
    // par une redirection inconditionnelle vers `front/web-surfaces/web-tenant-dashboard` : le format
    // du cookie n'est plus évalué ici. Ce qui reste vérifiable, c'est que le
    // proxy ne REJETTE plus un token Sanctum (plus de 307 vers /auth/login) et
    // qu'il transmet la requête à l'application cible.
    const { NextRequest } = await import('next/server');
    const { proxy } = await import('@/proxy');

    for (const token of ['1001|HVs0OHabcdefghijklmnopqrstuvwxyz', '1001%7CHVs0OHabcdefghijklmnopqrstuvwxyz', 'abcdefghijklmnopqrstuvwxyz0123456789.-_']) {
      const req = new NextRequest('https://app.example.com/dashboard');
      req.cookies.set('leopardo_token', token);
      const res = proxy(req);
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe('https://app.leopardo-rh.com/dashboard');
    }
  });

  it('le login pose le token BACKEND BRUT (id|secret) dans le cookie, sans transformation', () => {
    const loginSrc = readFileSync(
      join(__dirname, '../../app/api/v1/auth/login/route.ts'),
      'utf8'
    );
    // Le cookie reçoit directement la valeur `token` de la réponse backend
    // (pas un hash dérivé) — c'est ce qui impose l'acceptation du `|`.
    const cookieSet = loginSrc.match(/cookieStore\.set\([\s\S]*?token[\s\S]*?\)/);
    expect(cookieSet).not.toBeNull();
  });
});
