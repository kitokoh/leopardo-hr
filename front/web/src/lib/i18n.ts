import { type AppLocale, isSupportedLocale, normalizeLocale, PREFERRED_LOCALE_KEY } from './locale-core';
import { getStoredUser as _getStoredUser } from './auth-session';




// Ré-exports de compatibilité (#8000) — les définitions vivent dans
// ./locale-core (primitives locale) et ./auth-session (session) ; aucun
// import existant depuis '@/lib/i18n' ne casse.
export { type AppLocale, SUPPORTED_LOCALES, isSupportedLocale, normalizeLocale, PREFERRED_LOCALE_KEY, storePreferredLocale } from './locale-core';
export { AUTH_TOKEN_KEY, AUTH_USER_KEY, storeAuthSession, clearAuthSession, getStoredUser, getDisplayName } from './auth-session';
export type { StoredAuthUser } from './auth-session';


// #10347 — l'arbre `copy` et son type `CopyTree` vivent désormais dans
// ./i18n-copy (contenu pur). `i18n.ts` ne garde que la logique : locale,
// direction, erreur API, re-exports. Ré-exportés ici pour que les ~25
// fichiers qui importent `getCopy`/`CopyTree` depuis '@/lib/i18n'
// continuent de fonctionner sans modification.
export { copy, type CopyTree } from './i18n-copy';
import { copy } from './i18n-copy';



/**
 * Locale SSR de la vitrine (issue #4393) : `?lang=` (liens hreflang, #4173)
 * prime sur Accept-Language ; sinon le header est normalisé comme le root
 * layout (#2657). Source unique pour le middleware → les ~20 layouts landing
 * servent enfin des metadata (title/description) dans la langue réelle du
 * visiteur au lieu de retomber sur le FR codé en dur.
 */
export function resolveSsrVitrineLang(
  urlLang: string | null | undefined,
  acceptLanguage: string | null | undefined,
): AppLocale {
  if (urlLang && isSupportedLocale(urlLang)) {
    return urlLang;
  }
  return normalizeLocale(acceptLanguage);
}

export function getLocaleDirection(locale: AppLocale, isRtl?: boolean): 'ltr' | 'rtl' {
  return isRtl === true || locale === 'ar' ? 'rtl' : 'ltr';
}

const INTL_LOCALE_MAP: Record<AppLocale, string> = {
  fr: 'fr-FR',
  // S-5 (#1665) : ar-SA force le calendrier HIJRI et les chiffres
  // arabes orientaux pour les dates — en pratique les clients attendent
  // le calendrier grégorien (ar-EG, défaut grégorien).
  ar: 'ar-EG',
  tr: 'tr-TR',
  en: 'en-US',
};

/**
 * Resout un code de locale applicatif (fr/ar/tr/en) vers un tag BCP-47
 * pret pour `Intl.NumberFormat`/`Intl.DateTimeFormat` (ex: 'fr' -> 'fr-FR').
 * Utiliser cette fonction plutot que de coder 'fr-FR' en dur dans les pages.
 */
export function toIntlLocale(locale: AppLocale): string {
  return INTL_LOCALE_MAP[locale] ?? INTL_LOCALE_MAP.fr;
}

export function getCopy(locale: AppLocale) {
  return copy[locale];
}


export function getPreferredLocale(): AppLocale {
  if (typeof window === 'undefined') return 'fr';

  const storedUser = _getStoredUser();
  if (storedUser?.language) {
    return normalizeLocale(storedUser.language);
  }

  const raw = window.localStorage.getItem(PREFERRED_LOCALE_KEY);
  if (raw) {
    return normalizeLocale(raw);
  }

  return normalizeLocale(window.navigator.language);
}




export function applyDocumentLocale(locale: AppLocale, isRtl?: boolean): void {
  if (typeof document === 'undefined') return;
  document.documentElement.lang = locale;
  document.documentElement.dir = getLocaleDirection(locale, isRtl);
}


export function getApiErrorMessage(payload: unknown, fallback: string): string {
  if (!payload || typeof payload !== 'object') {
    return fallback;
  }

  const data = payload as Record<string, unknown>;

  if (typeof data.localized_message === 'string' && data.localized_message.trim() !== '') {
    return data.localized_message;
  }

  if (typeof data.message === 'string' && data.message.trim() !== '') {
    return data.message;
  }

  if (typeof data.error === 'string' && data.error.trim() !== '') {
    return data.error;
  }

  return fallback;
}
