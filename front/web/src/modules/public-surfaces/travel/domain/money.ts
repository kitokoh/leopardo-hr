/**
 * Contrat d'affichage monétaire de Travel.
 *
 * Les montants des API Travel sont des unités mineures. On ne déduit pas une
 * échelle par défaut pour une devise historique ou absente. L'allowlist API
 * vient de `App\\Support\\SupportedCurrencies` (dérivé de
 * `CountryDefaults`) et les exposants de `App\\Support\\Money::exponentFor`.
 * Réviser cette table si l'un de ces deux contrats change.
 */

const TRAVEL_CURRENCY_EXPONENTS: Readonly<Record<string, number>> = {
  AED: 2,
  CAD: 2,
  DZD: 2,
  EUR: 2,
  GBP: 2,
  GHS: 2,
  KES: 2,
  MAD: 2,
  NGN: 2,
  SAR: 2,
  TND: 3,
  TRY: 2,
  USD: 2,
  XAF: 0,
  XOF: 0,
};

const LOCALE_TAGS: Readonly<Record<string, string>> = {
  ar: 'ar',
  en: 'en-GB',
  fr: 'fr-FR',
  tr: 'tr-TR',
};

function currencyExponent(currency: string): number | null {
  return TRAVEL_CURRENCY_EXPONENTS[currency] ?? null;
}

function normalizeCurrency(currency: string | null | undefined): string | null {
  const normalized = currency?.trim().toUpperCase() ?? '';

  return /^[A-Z]{3}$/.test(normalized) ? normalized : null;
}

function localeTag(locale: string): string {
  const key = locale.toLowerCase().split('-')[0];

  return LOCALE_TAGS[key] ?? LOCALE_TAGS.fr;
}

/** Convertit un montant mineur en montant majeur pour un code connu. */
export function travelMajorAmount(
  amountMinor: number | null | undefined,
  currency: string | null | undefined,
): number | null {
  const normalized = normalizeCurrency(currency);
  if (
    !Number.isSafeInteger(amountMinor) ||
    normalized === null ||
    amountMinor === null ||
    amountMinor === undefined
  ) {
    return null;
  }

  const exponent = currencyExponent(normalized);
  return exponent === null ? null : amountMinor / 10 ** exponent;
}

/**
 * Formate les unités mineures en respectant le code devise et la locale.
 * `0` est un montant valide ; devise inconnue ou absente = `null`.
 */
export function formatTravelMoney(
  amountMinor: number | null | undefined,
  currency: string | null | undefined,
  locale = 'fr',
): string | null {
  const normalized = normalizeCurrency(currency);
  if (
    !Number.isSafeInteger(amountMinor) ||
    normalized === null ||
    amountMinor === null ||
    amountMinor === undefined
  ) {
    return null;
  }

  const exponent = currencyExponent(normalized);
  if (exponent === null) return null;

  const amount = amountMinor / 10 ** exponent;
  try {
    const formatted = new Intl.NumberFormat(localeTag(locale), {
      minimumFractionDigits: exponent,
      maximumFractionDigits: exponent,
    }).format(amount);

    return `${formatted} ${normalized}`;
  } catch {
    return `${amount.toFixed(exponent)} ${normalized}`;
  }
}
