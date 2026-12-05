import {
  BRAND_LINE,
  allInOneBrand,
  assertBrandLine,
  brandLineForVertical,
  brandLineRegistry,
  createBrandLineRegistry,
  type BrandLine,
} from '../kernel/domain/brand-line';
import { SURFACE_VERTICALS } from '../kernel/domain/surface-identity';

/**
 * Tests du registre de gamme grand public (#10276).
 *
 * Ce que ces tests protègent : la gamme doit rester **mesurable**. Une marque
 * sans attribution, deux marques qui partagent une source, ou une verticale
 * sans marque rendent le marketing aveugle — et ce sont exactement les
 * régressions qu'un ajout de marque peut introduire sans bruit.
 */

function brand(overrides: Partial<BrandLine> = {}): BrandLine {
  return {
    key: 'test',
    displayName: 'Test',
    domain: 'restaurants.leopardo.app',
    role: 'specialised',
    audience: 'consumer',
    vertical: 'restaurant',
    problem: 'Un problème.',
    attribution: { source: 'test-source', medium: 'referral', campaign: 'test' },
    status: 'target',
    ...overrides,
  };
}

describe('gamme de marques grand public', () => {
  it('contient exactement une marque tout-en-un', () => {
    const allInOne = brandLineRegistry.filter((b) => b.role === 'all-in-one');
    expect(allInOne).toHaveLength(1);
    expect(allInOneBrand()?.key).toBe('hub');
  });

  it('distribue chaque verticale du registre des vitrines', () => {
    for (const vertical of SURFACE_VERTICALS) {
      const line = brandLineForVertical(vertical);
      if (!line) {
        throw new Error(`verticale ${vertical} sans marque distribuée`);
      }
      expect(line.role).toBe('specialised');
    }
  });

  it('donne à chaque marque un domaine et une attribution uniques', () => {
    const domains = brandLineRegistry.map((b) => b.domain);
    const sources = brandLineRegistry.map((b) => b.attribution.source);
    expect(new Set(domains).size).toBe(domains.length);
    expect(new Set(sources).size).toBe(sources.length);
  });

  it('refuse une marque spécialisée sans verticale', () => {
    expect(() => assertBrandLine(brand({ vertical: null }))).toThrow(/spécialisée/);
  });

  it('refuse une marque tout-en-un qui déclare une verticale', () => {
    expect(() => assertBrandLine(brand({ role: 'all-in-one', vertical: 'restaurant' }))).toThrow(
      /tout-en-un/,
    );
  });

  it('refuse un domaine avec schéma ou slash', () => {
    expect(() => assertBrandLine(brand({ domain: 'https://x.app' }))).toThrow(/domain/);
    expect(() => assertBrandLine(brand({ domain: 'x.app/path' }))).toThrow(/domain/);
  });

  it('refuse deux marques qui partagent une attribution', () => {
    const shared = { source: 'same', medium: 'referral', campaign: 'c' };
    expect(() =>
      createBrandLineRegistry([
        brand({ key: 'a', domain: 'a.app', vertical: 'restaurant', attribution: shared }),
        brand({ key: 'b', domain: 'b.app', vertical: 'retail', attribution: shared }),
      ]),
    ).toThrow(/attribution dupliquée/);
  });

  it('refuse une verticale non couverte', () => {
    expect(() =>
      createBrandLineRegistry([
        brand({ key: 'a', domain: 'a.app', vertical: 'restaurant' }),
      ]),
    ).toThrow(/sans marque distribuée|aucune marque/);
  });

  it('accepte la gamme réelle', () => {
    expect(() => createBrandLineRegistry(BRAND_LINE)).not.toThrow();
  });
});
