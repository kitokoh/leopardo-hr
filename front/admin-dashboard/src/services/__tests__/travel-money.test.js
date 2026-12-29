import { formatMinor } from '@/services/travel'

describe('formatMinor Travel', () => {
  it('respecte les exposants zéro, deux et trois', () => {
    expect(formatMinor(12500, 'XOF', 'fr')).toBe('12 500 XOF')
    expect(formatMinor(12500, 'XAF', 'fr')).toBe('12 500 XAF')
    expect(formatMinor(12500, 'EUR', 'fr')).toBe('125,00 EUR')
    expect(formatMinor(12500, 'TND', 'fr')).toBe('12,500 TND')
  })

  it.each([
    ['XOF', 0, 12500],
    ['EUR', 2, 125],
    ['TND', 3, 12.5],
  ])('respecte les locales fr/en/tr/ar pour %s à %i décimales', (currency, exponent, major) => {
    for (const [locale, localeTag] of [
      ['fr', 'fr-FR'],
      ['en', 'en-GB'],
      ['tr', 'tr-TR'],
      ['ar', 'ar'],
    ]) {
      const expected = `${new Intl.NumberFormat(localeTag, {
        minimumFractionDigits: exponent,
        maximumFractionDigits: exponent,
      }).format(major)} ${currency}`

      expect(formatMinor(12500, currency, locale)).toBe(expected)
    }
  })

  it('affiche zéro et ne convertit pas une devise absente ou inconnue', () => {
    expect(formatMinor(0, 'EUR', 'fr')).toBe('0,00 EUR')
    expect(formatMinor(12500, 'ZZZ', 'fr')).toBeNull()
    expect(formatMinor(12500, null, 'fr')).toBeNull()
    expect(formatMinor(null, 'EUR', 'fr')).toBeNull()
    expect(formatMinor('' /* malformed amount */, 'EUR', 'fr')).toBeNull()
  })
})
