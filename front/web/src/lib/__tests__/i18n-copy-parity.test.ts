import fs from 'node:fs';
import path from 'node:path';

import { copy } from '@/lib/i18n-copy';
import { getCopy } from '@/lib/i18n';
import { SUPPORTED_LOCALES } from '@/lib/locale-core';

/**
 * #10347 — garde de la scission `i18n.ts` -> `i18n-copy.ts`.
 *
 * L'extraction a déplacé ~3 600 lignes de traductions hors de `i18n.ts` sans
 * toucher au contenu. Ces tests verrouillent les deux propriétés qui rendent
 * l'opération sûre :
 *
 *  1. **Aucune clé perdue** — l'ensemble des chemins de clés résolus par
 *     `getCopy(locale)` est identique à celui de l'arbre `copy` d'origine, et
 *     les quatre locales exposent exactement la même forme.
 *  2. **`i18n.ts` reste de la logique** — le fichier ne doit plus contenir de
 *     littéral de traduction, et sa taille est plafonnée. Le plafond ne peut
 *     que décroître : c'est ce qui empêche le retour progressif du contenu.
 */

const I18N_PATH = path.join(process.cwd(), 'src', 'lib', 'i18n.ts');

/** Plafond de lignes de `i18n.ts`. Ne peut que décroître (cf. #10347). */
const I18N_LINE_CEILING = 200;

/** Aplatit un arbre de libellés en chemins pointés (`login.title`). */
function flatten(value: unknown, prefix = ''): string[] {
  if (value === null || typeof value !== 'object') {
    return [prefix];
  }

  return Object.entries(value as Record<string, unknown>).flatMap(([key, child]) =>
    flatten(child, prefix ? `${prefix}.${key}` : key),
  );
}

describe('i18n — extraction du catalogue (#10347)', () => {
  it('expose les quatre locales supportées', () => {
    expect(Object.keys(copy).sort()).toEqual([...SUPPORTED_LOCALES].sort());
  });

  it('getCopy() renvoie l’arbre de la locale demandée', () => {
    for (const locale of SUPPORTED_LOCALES) {
      expect(getCopy(locale)).toBe(copy[locale]);
    }
  });

  it('les quatre locales ont exactement la même forme de clés', () => {
    const reference = flatten(copy.fr).sort();

    for (const locale of SUPPORTED_LOCALES) {
      if (locale === 'fr') continue;

      const keys = flatten(copy[locale]).sort();
      const missing = reference.filter((key) => !keys.includes(key));
      const extra = keys.filter((key) => !reference.includes(key));

      expect({ locale, missing, extra }).toEqual({ locale, missing: [], extra: [] });
    }
  });

  it('aucune valeur de libellé n’est vide', () => {
    const empty: string[] = [];

    for (const locale of SUPPORTED_LOCALES) {
      const walk = (value: unknown, prefix: string): void => {
        if (value === null || typeof value !== 'object') {
          if (typeof value !== 'string' || value.trim() === '') {
            empty.push(`${locale}:${prefix}`);
          }
          return;
        }
        for (const [key, child] of Object.entries(value as Record<string, unknown>)) {
          walk(child, prefix ? `${prefix}.${key}` : key);
        }
      };
      walk(copy[locale], '');
    }

    expect(empty).toEqual([]);
  });

  it('i18n.ts ne dépasse pas le plafond de lignes', () => {
    const lines = fs.readFileSync(I18N_PATH, 'utf8').split('\n').length;

    expect(lines).toBeLessThanOrEqual(I18N_LINE_CEILING);
  });

  it('i18n.ts ne contient plus de littéral de traduction', () => {
    const source = fs.readFileSync(I18N_PATH, 'utf8');

    // Un littéral de traduction est une chaîne d'au moins 12 caractères
    // contenant une espace — un libellé, pas un identifiant technique
    // (`'./locale-core'`, `'fr'`, `'rtl'`…). Les commentaires sont retirés
    // pour ne pas compter la prose.
    //
    // Le motif capture une chaîne ENTIÈRE (guillemets appariés, échappements
    // gérés) : un motif plus permissif enjamberait deux littéraux voisins
    // (`=== 'string' && x !== ''`) et signalerait du code comme du contenu.
    const withoutComments = source
      .replace(/\/\*[\s\S]*?\*\//g, '')
      .replace(/^\s*\/\/.*$/gm, '');

    const literals = [...withoutComments.matchAll(/'((?:[^'\\\n]|\\.)*)'/g)]
      .map((match) => match[1])
      .filter((literal) => literal.length >= 12 && /\s/.test(literal));

    expect(literals).toEqual([]);
  });
});
