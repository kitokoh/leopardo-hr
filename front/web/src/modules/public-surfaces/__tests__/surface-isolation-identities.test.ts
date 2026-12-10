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
  surfaceIconAssets,
  surfaceRegistry,
} from '../index';
import { SURFACE_COPY_LOCALES } from '../copy/surfaces-copy';
import { buildSurfaceManifest } from '../portal/data/surface-manifest';
import { buildSurfaceLayoutMetadata, buildSurfacePageMetadata } from '../portal/data/surface-metadata';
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
    // #10496 — le cas se juge depuis un hôte qui N'EST PAS l'application
    // dashboard : `front/web` y redirige en 307. Le cas « hôte = application
    // dashboard » ne redirige plus (garde anti-boucle) et ne prouverait donc
    // plus rien sur l'en-tête falsifié.
    const req = new NextRequest('https://gestionemployer-backend.vercel.app/dashboard', {
      headers: {
        host: 'gestionemployer-backend.vercel.app',
        'x-surface-vertical': 'restaurant',
      },
    });
    const res = proxy(req);
    // ADR-0039 §3 étape 1 (#10311) — l'espace authentifié a été extrait dans
    // `front/dashboard` : l'hôte standard redirige vers l'application dédiée,
    // quel que soit le cookie. L'en-tête falsifié ne doit pas transformer cette
    // redirection en 404 de vitrine.
    expect(res.status).toBe(307);
    expect(res.headers.get('location')).toBe('https://app.leopardo-rh.com/dashboard');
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

  it('installe chaque vitrine avec SES icônes, jamais celles du produit RH (#10268)', () => {
    // Avant #10268, `apple-touch-icon` et les PNG du manifeste pointaient vers
    // la racine partagée : une vitrine installée depuis son domaine dédié
    // portait l'icône du produit RH. C'était le dernier résidu du modèle
    // « un seul site avec des routes ».
    const installed = new Set<string>();

    for (const vertical of SURFACE_VERTICALS) {
      const id = requireSurface(surfaceRegistry, vertical);
      const assets = surfaceIconAssets(id);

      // Les cinq fichiers d'installation vivent dans le dossier de l'icône de
      // la verticale — pas à la racine partagée.
      for (const path of [
        assets.png192,
        assets.png512,
        assets.maskable192,
        assets.maskable512,
        assets.appleTouch,
      ]) {
        expect(path.startsWith('/surfaces/')).toBe(true);
        expect(path).not.toBe('/apple-touch-icon.png');
        expect(path).not.toBe('/icon-192.png');
        expect(path).not.toBe('/icon-512.png');
        expect(existsSync(join(PUBLIC_ROOT, path.replace(/^\//, '')))).toBe(true);
        installed.add(path);
      }

      // Le manifeste PWA sert les PNG de la verticale, plus ceux du produit RH.
      const manifest = buildSurfaceManifest(id, 'fr', true);
      const sources = manifest.icons.map((icon) => icon.src);
      expect(sources).toContain(assets.png192);
      expect(sources).toContain(assets.png512);
      expect(sources).not.toContain('/icon-192.png');
      expect(sources).not.toContain('/icon-512.png');

      // Les métadonnées de layout (iOS) pointent vers l'icône de la verticale.
      const layout = buildSurfaceLayoutMetadata(id, 'fr');
      const icons = layout.icons as { apple?: { url: string }[] } | undefined;
      expect(icons?.apple?.[0]?.url).toBe(assets.appleTouch);
    }

    // 8 verticales × 5 fichiers, tous distincts : aucune ne peut installer
    // l'identité d'une autre.
    expect(installed.size).toBe(40);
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
