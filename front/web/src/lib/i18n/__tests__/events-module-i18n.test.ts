import fr from '../locales/fr.json';
import en from '../locales/en.json';
import ar from '../locales/ar.json';
import tr from '../locales/tr.json';

/**
 * EVT-07 (#10290) — parite des cles `eventsModule` dans les 4 langues.
 *
 * Un ecran qui appelle `t(locale, 'eventsModule.tabs.checkin')` affiche la cle
 * brute si la traduction manque dans UNE langue : l'utilisateur arabophone ou
 * turcophone voit alors `eventsModule.tabs.checkin` au milieu de l'interface.
 * Ce test verrouille la parite structurelle — meme arborescence, memes
 * feuilles, aucune valeur vide.
 */

type Tree = Record<string, unknown>;

const CATALOGS: Record<string, Tree> = { fr, en, ar, tr };

function flatten(node: unknown, prefix = ''): string[] {
  if (node === null || typeof node !== 'object' || Array.isArray(node)) {
    return [prefix];
  }
  return Object.entries(node as Tree).flatMap(([key, value]) =>
    flatten(value, prefix === '' ? key : `${prefix}.${key}`),
  );
}

function leafValue(node: unknown, path: string): unknown {
  return path.split('.').reduce<unknown>((acc, segment) => {
    if (acc && typeof acc === 'object') return (acc as Tree)[segment];
    return undefined;
  }, node);
}

describe('eventsModule i18n parity (#10290)', () => {
  const reference = flatten(CATALOGS.fr.eventsModule).sort();

  it('le catalogue francais declare les sections attendues', () => {
    expect(reference.length).toBeGreaterThan(50);
    expect(reference).toContain('title');
    expect(reference).toContain('tabs.checkin');
    expect(reference).toContain('filter.upcoming');
  });

  it.each(['en', 'ar', 'tr'])('%s a exactement les memes cles que le francais', (locale) => {
    const keys = flatten(CATALOGS[locale].eventsModule).sort();
    expect(keys).toEqual(reference);
  });

  it.each(['fr', 'en', 'ar', 'tr'])('%s ne contient aucune valeur vide', (locale) => {
    for (const path of reference) {
      const value = leafValue(CATALOGS[locale].eventsModule, path);
      expect(typeof value).toBe('string');
      expect((value as string).trim()).not.toBe('');
    }
  });

  it('les traductions ne sont pas des copies du francais', () => {
    const frTitle = leafValue(CATALOGS.fr.eventsModule, 'title');
    expect(leafValue(CATALOGS.en.eventsModule, 'title')).not.toBe(frTitle);
    expect(leafValue(CATALOGS.ar.eventsModule, 'title')).not.toBe(frTitle);
    expect(leafValue(CATALOGS.tr.eventsModule, 'title')).not.toBe(frTitle);
  });
});
