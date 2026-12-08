import {
  farmCopy,
  farmOperationTypeLabel,
  farmRoleLabel,
  farmToolLabel,
} from '../farm';

/**
 * FARM-UI-01..04 (#10256..#10259) — catalogue i18n ×4 de l'espace Farm OS web.
 *
 * Contrat verrouillé ici :
 *  1. les 4 locales existent et exposent EXACTEMENT les mêmes clés (aucune
 *     traduction manquante ne peut retomber silencieusement sur le FR) ;
 *  2. les fonctions paramétrées (pluriels, listes) produisent le bon texte ;
 *  3. les libellés de codes serveur (outils, rôles, types d'intervention)
 *     sont traduits et retombent proprement sur le code brut si inconnu.
 */

const LOCALES = ['fr', 'en', 'ar', 'tr'] as const;

describe('Catalogue i18n Farm OS — parité ×4 (#10256..#10259)', () => {
  it('expose les mêmes clés dans les 4 langues', () => {
    const reference = Object.keys(farmCopy('fr')).sort();
    for (const locale of LOCALES) {
      expect(Object.keys(farmCopy(locale)).sort()).toEqual(reference);
    }
  });

  it('ne laisse aucune valeur vide', () => {
    for (const locale of LOCALES) {
      const copy = farmCopy(locale) as Record<string, unknown>;
      for (const [key, value] of Object.entries(copy)) {
        if (typeof value === 'string') {
          expect(value.trim()).not.toBe('');
        } else {
          expect(typeof value).toBe('function');
        }
      }
    }
  });

  it('retombe sur le FR pour une locale inconnue', () => {
    // @ts-expect-error — locale volontairement invalide
    expect(farmCopy('xx').hubTitle).toBe(farmCopy('fr').hubTitle);
  });

  it('formate les libellés paramétrés', () => {
    expect(farmCopy('fr').batchCount(3)).toBe('3 lot(s)');
    expect(farmCopy('en').batchCount(3)).toBe('3 batch(es)');
    expect(farmCopy('fr').headPresent(12)).toBe('12 tête(s) présente(s)');
    expect(farmCopy('fr').costsMissing(2)).toBe('2 ligne(s) sans coût');
    expect(farmCopy('fr').softwareSummary(4, 2)).toContain('4 outil(s) actif(s)');
  });

  it('traduit les titres de page dans chaque langue', () => {
    expect(farmCopy('fr').hubTitle).toBe('Exploitation agricole');
    expect(farmCopy('en').hubTitle).toBe('Farm');
    expect(farmCopy('ar').hubTitle).toBe('المزرعة');
    expect(farmCopy('tr').hubTitle).toBe('Tarım işletmesi');
  });
});

describe('Libellés de codes serveur — outils, rôles, types', () => {
  it('traduit un code d’outil connu', () => {
    expect(farmToolLabel('fr', 'stocks_inputs')).toBe('Stocks & intrants');
    expect(farmToolLabel('en', 'stocks_inputs')).toBe('Stocks & inputs');
    expect(farmToolLabel('tr', 'livestock')).toBe('Hayvancılık');
  });

  it('retombe sur le code brut pour un outil inconnu', () => {
    expect(farmToolLabel('fr', 'unknown_tool')).toBe('unknown_tool');
  });

  it('traduit un rôle connu', () => {
    expect(farmRoleLabel('fr', 'farm_manager')).toBe('Chef d’exploitation');
    expect(farmRoleLabel('en', 'farm_manager')).toBe('Farm manager');
    expect(farmRoleLabel('ar', 'accountant')).toBe('محاسب');
  });

  it('retombe sur le rôle brut pour un rôle inconnu', () => {
    expect(farmRoleLabel('fr', 'unknown_role')).toBe('unknown_role');
  });

  it('traduit un type d’intervention et gère l’absence', () => {
    expect(farmOperationTypeLabel('fr', 'sowing')).toBe('Semis');
    expect(farmOperationTypeLabel('en', 'sowing')).toBe('Sowing');
    expect(farmOperationTypeLabel('fr', null)).toBe('—');
    expect(farmOperationTypeLabel('fr', 'unknown_type')).toBe('unknown_type');
  });
});
