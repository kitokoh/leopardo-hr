/**
 * @jest-environment node
 */

import { existsSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { NextRequest } from 'next/server';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import { proxy } from '@/proxy';
import {
  SURFACE_VERTICALS,
  SurfaceCta,
  SurfaceDedicatedHostProvider,
  evaluateSurfaceHostRequest,
  localizeSurfaceIdentity,
  requireSurface,
  surfaceRegistry,
} from '../index';
import { SURFACE_COPY_LOCALES } from '../copy/surfaces-copy';
import { buildSurfaceManifest } from '../portal/data/surface-manifest';
import { buildSurfacePageMetadata } from '../portal/data/surface-metadata';
import { buildVerticalSitemap } from '../portal/data/surface-sitemap';

const PUBLIC_ROOT = join(process.cwd(), 'public');
const APP_ROOT = join(process.cwd(), 'src', 'app');

describe('cloisonnement strict des domaines vitrines', () => {
  it('autorise les routes propres et refuse le dashboard, le SaaS et les 7 autres verticales', () => {
    const restaurant = requireSurface(surfaceRegistry, 'restaurant');

    expect(evaluateSurfaceHostRequest(restaurant, '/', surfaceRegistry, PROTECTED_PREFIXES)).toEqual({
      kind: 'rewrite',
      pathname: '/restaurants',
    });
    expect(
      evaluateSurfaceHostRequest(restaurant, '/chez-marcel', surfaceRegistry, PROTECTED_PREFIXES),
    ).toEqual({
      kind: 'rewrite',
      pathname: '/restaurants/chez-marcel',
    });
    expect(
      evaluateSurfaceHostRequest(restaurant, '/shop/menu-midi', surfaceRegistry, PROTECTED_PREFIXES),
    ).toEqual({ kind: 'allow' });
    expect(
      evaluateSurfaceHostRequest(restaurant, '/order/123', surfaceRegistry, PROTECTED_PREFIXES),
    ).toEqual({ kind: 'allow' });

    for (const denied of [
      '/dashboard',
      '/employees',
      '/payroll',
      '/accounting',
      '/restaurateur',
      '/travel/bookings',
      '/auth/login',
      '/business',
      '/decouvrir',
      '/boutiques',
      '/panier',
      '/stay',
      '/entreprises',
      '/billets',
      '/pharmacies',
      '/operateurs',
      '/emploi',
    ]) {
      expect({
        denied,
        kind: evaluateSurfaceHostRequest(restaurant, denied, surfaceRegistry, PROTECTED_PREFIXES).kind,
      }).toEqual({ denied, kind: 'deny' });
    }

    const retail = requireSurface(surfaceRegistry, 'retail');
    expect(evaluateSurfaceHostRequest(retail, '/panier', surfaceRegistry, PROTECTED_PREFIXES)).toEqual({
      kind: 'allow',
    });

    const travel = requireSurface(surfaceRegistry, 'travel');
    expect(
      evaluateSurfaceHostRequest(travel, '/travel/contact', surfaceRegistry, PROTECTED_PREFIXES),
    ).toEqual({ kind: 'allow' });
    expect(
      evaluateSurfaceHostRequest(travel, '/travel/bookings', surfaceRegistry, PROTECTED_PREFIXES).kind,
    ).toBe('deny');
  });

  it('retourne 404 sans fuite SaaS dans proxy() sur un hôte dédié', () => {
    const reqRoot = new NextRequest('https://restaurants.leopardo.app/', {
      headers: { host: 'restaurants.leopardo.app' },
    });
    const resRoot = proxy(reqRoot);
    expect(resRoot.status).toBe(200);
    expect(resRoot.headers.get('x-middleware-rewrite')).toBe(
      'https://restaurants.leopardo.app/restaurants',
    );

    for (const path of ['/dashboard', '/employees', '/payroll', '/auth/login', '/business', '/boutiques']) {
      const req = new NextRequest(`https://restaurants.leopardo.app${path}`, {
        headers: { host: 'restaurants.leopardo.app' },
      });
      const res = proxy(req);
      expect(res.status).toBe(404);
      expect(res.headers.get('location')).toBeNull();
      expect(res.headers.get('x-robots-tag')).toBe('noindex, nofollow');
      expect(res.headers.get('x-surface-vertical')).toBe('restaurant');
    }
  });

  it('ignore un en-tête x-surface-vertical falsifié sur l’hôte standard', () => {
    const req = new NextRequest('https://app.leopardo-rh.com/dashboard', {
      headers: {
        host: 'app.leopardo-rh.com',
        'x-surface-vertical': 'restaurant',
      },
    });
    const res = proxy(req);
    expect(res.status).toBe(307);
    expect(res.headers.get('location')).toContain('/auth/login');
  });
});

describe('identités complètes des 8 vitrines grand public', () => {
  it('donne à chaque verticale un nom court, un domaine, une icône SVG, une OG PNG et un manifeste dédié', () => {
    const domains = new Set<string>();
    const shortNames = new Set<string>();
    const icons = new Set<string>();
    const ogs = new Set<string>();

    for (const vertical of SURFACE_VERTICALS) {
      const id = requireSurface(surfaceRegistry, vertical);
      domains.add(id.canonicalDomain);
      shortNames.add(id.shortName);
      icons.add(id.iconPath);
      ogs.add(id.ogImagePath);

      const iconFile = join(PUBLIC_ROOT, id.iconPath.replace(/^\//, ''));
      const ogFile = join(PUBLIC_ROOT, id.ogImagePath.replace(/^\//, ''));
      const manifestRoute = join(APP_ROOT, id.basePath.replace(/^\//, ''), 'manifest.webmanifest', 'route.ts');

      expect(existsSync(iconFile)).toBe(true);
      expect(readFileSync(iconFile, 'utf8')).toContain('<svg');
      expect(existsSync(ogFile)).toBe(true);
      expect(existsSync(manifestRoute)).toBe(true);
    }

    expect(domains.size).toBe(8);
    expect(shortNames.size).toBe(8);
    expect(icons.size).toBe(8);
    expect(ogs.size).toBe(8);
  });

  it('localise chaque identité dans les 4 locales et produit manifeste et métadonnées cohérents', () => {
    for (const vertical of SURFACE_VERTICALS) {
      const base = requireSurface(surfaceRegistry, vertical);
      for (const locale of SURFACE_COPY_LOCALES) {
        const localized = localizeSurfaceIdentity(base, locale);
        expect(localized.displayName.length).toBeGreaterThan(2);
        expect(localized.shortName.length).toBeGreaterThan(1);
        expect(localized.tagline.length).toBeGreaterThan(5);

        const manifest = buildSurfaceManifest(base, locale, true);
        expect(manifest.start_url).toBe('/');
        expect(manifest.scope).toBe('/');
        expect(manifest.theme_color).toBe(base.palette.primary);
        expect(manifest.icons[0].src).toBe(base.iconPath);

        const meta = buildSurfacePageMetadata(base, { locale });
        expect(meta.alternates?.canonical).toBe(`https://${base.canonicalDomain}`);
        expect(Array.isArray(meta.openGraph?.images)).toBe(true);
      }
    }
  });

  it('cloisonne le sitemap sur les seules URLs du domaine canonique de la verticale', () => {
    const restaurant = requireSurface(surfaceRegistry, 'restaurant');
    const entries = buildVerticalSitemap(restaurant, { restaurantSlugs: ['chez-marcel'] });
    const urls = entries.map((e) => e.url);

    expect(urls).toContain('https://restaurants.leopardo.app/');
    expect(urls).toContain('https://restaurants.leopardo.app/chez-marcel');
    expect(urls.every((u) => u.startsWith('https://restaurants.leopardo.app/'))).toBe(true);
    expect(urls.some((u) => u.includes('/business') || u.includes('/boutiques'))).toBe(false);
  });

  it('redirige les CTA /decouvrir vers #main-content sur un hôte dédié tout en les gardant sur le portail', () => {
    const restaurant = requireSurface(surfaceRegistry, 'restaurant');

    const portalHtml = renderToStaticMarkup(
      createElement(
        SurfaceDedicatedHostProvider,
        { dedicated: false },
        createElement(
          SurfaceCta,
          { identity: restaurant, href: '/decouvrir' },
          'Toutes les adresses',
        ),
      ),
    );
    expect(portalHtml).toContain('href="/decouvrir"');

    const dedicatedHtml = renderToStaticMarkup(
      createElement(
        SurfaceDedicatedHostProvider,
        { dedicated: true },
        createElement(
          SurfaceCta,
          { identity: restaurant, href: '/decouvrir' },
          'Toutes les adresses',
        ),
      ),
    );
    expect(dedicatedHtml).toContain('href="#main-content"');
    expect(dedicatedHtml).not.toContain('href="/decouvrir"');
  });
});
