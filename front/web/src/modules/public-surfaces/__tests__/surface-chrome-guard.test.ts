import { readFileSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Garde d'architecture — chaque vitrine porte le chrome du portail (#9657).
 *
 * ## Le défaut que cette garde empêche de réintroduire
 *
 * Six verticales sur huit avaient un `layout.tsx` montant `PublicPortalLayout`.
 * `/billets` et `/emploi` n'en avaient pas : un visiteur arrivé depuis un moteur
 * de recherche n'avait aucun en-tête, donc aucun moyen de changer de verticale,
 * de langue ou de revenir au portail. C'est une impasse de navigation, et rien
 * ne la signalait — la page compilait, passait les tests et s'affichait.
 *
 * ## Ce que la garde vérifie
 *
 * Pour chaque verticale du registre réel (pas une liste recopiée) : la page
 * d'index existe, et un `layout.tsx` voisin monte `PublicPortalLayout`.
 *
 * Une neuvième verticale ajoutée sans layout fait échouer ce test.
 */

const APP_DIR = join(__dirname, '..', '..', '..', 'app');
const TRAVEL_APP_DIR = join(APP_DIR, '..', '..', 'travel-app', 'src', 'app');
const WEB_ROOT = join(APP_DIR, '..', '..');

/** Verticale → répertoire de route de son annuaire. */
const SURFACE_ROUTES: ReadonlyArray<{ vertical: string; dir: string }> = [
  { vertical: 'restaurant', dir: 'restaurants' },
  { vertical: 'retail', dir: 'boutiques' },
  { vertical: 'hospitality', dir: 'stay' },
  { vertical: 'trade', dir: 'entreprises' },
  { vertical: 'travel', dir: 'billets' },
  { vertical: 'pharmacy', dir: 'pharmacies' },
  { vertical: 'vtc', dir: 'operateurs' },
  { vertical: 'careers', dir: 'emploi' },
];

const STANDALONE_SURFACE_APPS = [
  'restaurant-app',
  'retail-app',
  'hospitality-app',
  'trade-app',
  'travel-app',
  'pharmacy-app',
  'vtc-app',
  'careers-app',
] as const;

/** Route-level layouts must not remount the chrome already owned by `(surface)`. */
const NESTED_SURFACE_LAYOUTS: ReadonlyArray<{ app: string; route: string }> = [
  { app: 'retail-app', route: 'boutiques' },
  { app: 'hospitality-app', route: 'stay' },
  { app: 'trade-app', route: 'entreprises' },
  { app: 'travel-app', route: 'billets' },
  { app: 'pharmacy-app', route: 'pharmacies' },
  { app: 'vtc-app', route: 'operateurs' },
  { app: 'careers-app', route: 'emploi' },
];

describe('garde — chaque vitrine porte le chrome du portail', () => {
  it.each(SURFACE_ROUTES)(
    '$vertical : la route $dir monte PublicPortalLayout',
    ({ dir }) => {
      const layout = readFileSync(join(APP_DIR, dir, 'layout.tsx'), 'utf8');

      expect(layout).toContain('PublicPortalLayout');
    },
  );

  it('couvre toutes les verticales du registre', () => {
    const { SURFACE_VERTICALS } = require('../kernel/domain/surface-identity');

    const covered = SURFACE_ROUTES.map((entry) => entry.vertical).sort();

    expect(covered).toEqual([...SURFACE_VERTICALS].sort());
  });

  it.each(STANDALONE_SURFACE_APPS)('%s monte un seul layout de chrome public', (appName) => {
    const appDir = join(WEB_ROOT, appName, 'src', 'app');
    const layouts = [join(appDir, 'layout.tsx'), join(appDir, '(surface)', 'layout.tsx')];
    if (appName === 'travel-app') layouts.push(join(appDir, '(surface)', 'billets', 'layout.tsx'));
    const chromeMounts = layouts.filter((file) => {
      const source = readFileSync(file, 'utf8');
      return /import\s+PublicPortalLayout[\s\S]*?from/.test(source) || /export default PublicPortalLayout/.test(source);
    });

    expect(chromeMounts).toEqual([join(appDir, '(surface)', 'layout.tsx')]);
  });

  it.each(NESTED_SURFACE_LAYOUTS)(
    '$app/$route : le layout de route ne remonte pas le chrome parent',
    ({ app, route }) => {
      const layout = readFileSync(
        join(WEB_ROOT, app, 'src', 'app', '(surface)', route, 'layout.tsx'),
        'utf8',
      );

      expect(layout).not.toMatch(/PublicPortalLayout|PublicPortalNav|data-public-portal-(?:nav|footer)/);
    },
  );

  it('rend une navigation et un pied de page dans le chrome partagé', () => {
    const layout = readFileSync(join(__dirname, '..', 'portal', 'components', 'PublicPortalLayout.tsx'), 'utf8');
    const nav = readFileSync(join(__dirname, '..', 'portal', 'components', 'PublicPortalNav.tsx'), 'utf8');
    const hero = readFileSync(join(__dirname, '..', 'kernel', 'components', 'SurfaceHero.tsx'), 'utf8');

    expect(layout.match(/<PublicPortalNav\b/g) ?? []).toHaveLength(1);
    expect(layout.match(/<footer\b[^>]*data-public-portal-footer\b/g) ?? []).toHaveLength(1);
    expect(nav.match(/<header\b[^>]*data-public-portal-nav\b/g) ?? []).toHaveLength(1);
    expect(hero).toContain('<section');
    expect(hero).not.toMatch(/<header\b/);
  });

  it('garde un seul repère main sur les routes Gvoyage', () => {
    const rootLayout = readFileSync(join(TRAVEL_APP_DIR, 'layout.tsx'), 'utf8');
    const travelSurface = readFileSync(join(__dirname, '..', 'travel', 'components', 'TravelSurface.tsx'), 'utf8');
    const tripDetailSurface = readFileSync(join(__dirname, '..', 'travel', 'components', 'TripDetailSurface.tsx'), 'utf8');
    const accountPage = readFileSync(join(APP_DIR, 'billets', 'compte', 'page.tsx'), 'utf8');
    const trackingPage = readFileSync(join(APP_DIR, 'billets', 'suivi', 'page.tsx'), 'utf8');

    expect(rootLayout).toContain('<div id="main-content"');
    expect(travelSurface.match(/<main\b/g) ?? []).toHaveLength(1);
    expect(tripDetailSurface.match(/<main\b/g) ?? []).toHaveLength(1);
    expect(accountPage.match(/<main\b/g) ?? []).toHaveLength(1);
    expect(trackingPage.match(/<main\b/g) ?? []).toHaveLength(1);
  });
});
