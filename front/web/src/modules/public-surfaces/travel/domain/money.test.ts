import { formatTravelMoney, travelMajorAmount } from './money';

describe('contrat monétaire Travel', () => {
  it('applique les exposants XOF/XAF, EUR et TND aux unités mineures', () => {
    expect(formatTravelMoney(12500, 'XOF', 'fr')).toBe('12 500 XOF');
    expect(formatTravelMoney(12500, 'XAF', 'fr')).toBe('12 500 XAF');
    expect(formatTravelMoney(12500, 'EUR', 'fr')).toBe('125,00 EUR');
    expect(formatTravelMoney(12500, 'TND', 'fr')).toBe('12,500 TND');
    expect(travelMajorAmount(12500, 'XOF')).toBe(12500);
    expect(travelMajorAmount(12500, 'EUR')).toBe(125);
    expect(travelMajorAmount(12500, 'TND')).toBe(12.5);
  });

  it.each([
    ['XOF', 0, 12500],
    ['EUR', 2, 125],
    ['TND', 3, 12.5],
  ] as const)('respecte les locales fr/en/tr/ar pour %s à %i décimales', (currency, exponent, major) => {
    for (const [locale, localeTag] of [
      ['fr', 'fr-FR'],
      ['en', 'en-GB'],
      ['tr', 'tr-TR'],
      ['ar', 'ar'],
    ]) {
      const expected = `${new Intl.NumberFormat(localeTag, {
        minimumFractionDigits: exponent,
        maximumFractionDigits: exponent,
      }).format(major)} ${currency}`;

      expect(formatTravelMoney(12500, currency, locale)).toBe(expected);
    }
  });

  it('conserve zéro comme un montant valide et refuse une devise non qualifiée', () => {
    expect(formatTravelMoney(0, 'EUR', 'fr')).toBe('0,00 EUR');
    expect(formatTravelMoney(12500, 'ZZZ', 'fr')).toBeNull();
    expect(formatTravelMoney(12500, null, 'fr')).toBeNull();
    expect(formatTravelMoney(null, 'EUR', 'fr')).toBeNull();
    expect(travelMajorAmount(12500, 'ZZZ')).toBeNull();
  });
});
