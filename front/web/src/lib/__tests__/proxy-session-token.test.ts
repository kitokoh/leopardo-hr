/**
 * @jest-environment node
 */
import { NextRequest } from 'next/server';

import { proxy } from '@/proxy';

/**
 * Issue #6726 — le gate cosmétique du proxy (ex-`middleware`) doit accepter le cookie de
 * session Sanctum `{id}|{plaintext}` posé par `app/api/v1/auth/login/route.ts`.
 * Avant le fix, le regex excluait le séparateur `|` → toute la zone dashboard
 * redirigeait en boucle vers /auth/login en production.
 */
describe('proxy — gate de session zone dashboard (#6726, migré de middleware #7305)', () => {
  const base = 'https://app.example.com';

  function request(path: string, token?: string) {
    const req = new NextRequest(`${base}${path}`);
    if (token) req.cookies.set('leopardo_token', token);
    return req;
  }

  function isRedirectedToDashboardApp(response: Response): boolean {
    // ADR-0039 §3 étape 1 (#10311) — le gate de session local a été remplacé
    // par une redirection inconditionnelle vers l'application dashboard.
    return (
      response.status === 307 &&
      (response.headers.get('location') ?? '').startsWith('https://app.leopardo-rh.com/')
    );
  }

  it('redirige un token Sanctum id|secret vers l’application dashboard', () => {
    const res = proxy(request('/dashboard', '990|1FVyYnVzSbMu8F1OCOtk'));
    expect(res.status).toBe(307);
    expect(isRedirectedToDashboardApp(res)).toBe(true);
  });

  it('redirige chaque préfixe protégé vers l’application dashboard', () => {
    const token = '1234|abcdefghijklmnopqrstuvwxyz';
    for (const prefix of ['/dashboard', '/absences', '/payroll', '/settings', '/social-marketing']) {
      const res = proxy(request(`${prefix}/some/page`, token));
      expect(res.status).toBe(307);
      expect(res.headers.get('location')).toBe(`https://app.leopardo-rh.com${prefix}/some/page`);
    }
  });

  it('redirige un token opaque historique (sans pipe) vers l’application dashboard', () => {
    const res = proxy(request('/dashboard', 'opaque-token-abcdefghijklmnopqrstuvwxyz'));
    expect(res.status).toBe(307);
    expect(isRedirectedToDashboardApp(res)).toBe(true);
  });

  it('redirige vers l’application dashboard sans cookie', () => {
    const res = proxy(request('/dashboard'));
    expect(isRedirectedToDashboardApp(res)).toBe(true);
  });

  it('redirige vers l’application dashboard pour un token au format invalide', () => {
    for (const bad of ['1234|bad token!', 'hello world 12345678901234567890', 'short', 'a|b', '']) {
      const res = proxy(request('/dashboard', bad));
      expect(isRedirectedToDashboardApp(res)).toBe(true);
    }
  });

  it('ne bloque pas la vitrine hors zone dashboard — sauf /business avec session (#7492)', () => {
    // Pages vitrine hors accueil : servies normalement avec une session.
    const res = proxy(request('/pricing', '990|1FVyYnVzSbMu8F1OCOtk'));
    expect(res.status).toBe(200);
    expect(res.headers.get('x-vitrine-lang')).toBeTruthy();

    // #7492 — demande propriétaire : une session active qui arrive sur `/`
    // est renvoyée vers son espace (comportement voulu, verrouillé aussi dans
    // proxy-responsibilities.test.ts).
    const home = proxy(request('/business', '990|1FVyYnVzSbMu8F1OCOtk'));
    expect(home.status).toBe(307);
    expect(home.headers.get('location')).toContain('/dashboard');
  });
});
