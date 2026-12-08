/**
 * #10204 — Audience commerciale déclarée à l'inscription (B2C / B2B).
 *
 * Miroir EXACT de l'allowlist serveur (`App\Core\Tenant\Domain\Models\Company`
 * → `AUDIENCES`). Le test de parité échoue si les deux divergent.
 *
 * - `b2c` : l'entreprise vend à des particuliers (clients, patients, élèves…).
 * - `b2b` : l'entreprise vend à des entreprises (sociétés, grossistes,
 *           revendeurs…).
 *
 * Règle fail-closed : toute valeur inconnue (ou absente) retombe sur
 * `AUDIENCE_DEFAULT` — on ne bloque JAMAIS l'inscription pour ce champ.
 */

export const AUDIENCE_B2C = 'b2c' as const;
export const AUDIENCE_B2B = 'b2b' as const;

export type Audience = typeof AUDIENCE_B2C | typeof AUDIENCE_B2B;

/** Allowlist de référence — doit rester identique à `Company::AUDIENCES`. */
export const AUDIENCES: readonly Audience[] = [AUDIENCE_B2C, AUDIENCE_B2B];

/** Audience par défaut quand aucune n'est déclarée (comportement historique). */
export const AUDIENCE_DEFAULT: Audience = AUDIENCE_B2C;

/**
 * Normalise une audience déclarée : toute valeur inconnue (ou absente)
 * retombe sur `AUDIENCE_DEFAULT`. Fail-closed, jamais d'exception.
 */
export function normalizeAudience(value: unknown): Audience {
  if (typeof value !== 'string') {
    return AUDIENCE_DEFAULT;
  }

  const normalized = value.trim().toLowerCase();

  return (AUDIENCES as readonly string[]).includes(normalized)
    ? (normalized as Audience)
    : AUDIENCE_DEFAULT;
}

/** L'audience est-elle connue de l'allowlist ? (garde de parité / tests) */
export function isKnownAudience(value: unknown): value is Audience {
  return typeof value === 'string' && (AUDIENCES as readonly string[]).includes(value.trim().toLowerCase());
}
