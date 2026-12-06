<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\Request;

/**
 * #10330 — Bornage UNIQUE de `per_page` pour toutes les listes paginées.
 *
 * Défauts mesurés sur `main` (audit API 2026-12-06) :
 *
 * 1. `->paginate((int) $request->integer('per_page', 25))` avec `per_page=0`
 *    fait calculer `ceil($total / 0)` à `LengthAwarePaginator` → PHP lève
 *    `DivisionByZeroError`, converti en 500 par le handler global. Une entrée
 *    parfaitement légitime à router produisait donc une erreur serveur.
 * 2. Aucun plafond : `per_page=100000` demandait toute la table en une
 *    requête (pression mémoire/base, vecteur de déni de service applicatif).
 * 3. `PaginationDTO::fromArray()` portait le même défaut (`min(0, 100) === 0`).
 *
 * Politique : toute valeur non numérique, `< 1` ou `> MAX` retombe dans
 * `[1, MAX]` ; le défaut de l'appelant est conservé quand le paramètre est
 * absent. Un seul endroit à corriger, un seul contrat à tester.
 */
final class Pagination
{
    /** Plafond dur : aucune liste ne sert plus de 100 lignes par page. */
    public const MAX_PER_PAGE = 100;

    /** Plancher : `per_page=0` (ou négatif) n'est jamais transmis au paginateur. */
    public const MIN_PER_PAGE = 1;

    /**
     * Borne une valeur de `per_page` dans `[MIN_PER_PAGE, MAX_PER_PAGE]`.
     *
     * @param  mixed  $value  Valeur brute (query string, tableau validé…).
     * @param  int  $default  Valeur retenue quand `$value` est absente ou non numérique.
     */
    public static function clamp(mixed $value, int $default = 25): int
    {
        $default = self::clampDefault($default);

        if ($value === null || $value === '') {
            return $default;
        }

        if (is_bool($value)) {
            return $default;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '' || ! is_numeric($value)) {
                return $default;
            }
        }

        if (! is_int($value) && ! is_float($value) && ! is_numeric($value)) {
            return $default;
        }

        $int = (int) $value;

        if ($int < self::MIN_PER_PAGE) {
            return $default;
        }

        return min($int, self::MAX_PER_PAGE);
    }

    /**
     * `per_page` d'une requête HTTP, borné.
     */
    public static function perPage(Request $request, int $default = 25): int
    {
        return self::clamp($request->input('per_page'), $default);
    }

    private static function clampDefault(int $default): int
    {
        if ($default < self::MIN_PER_PAGE) {
            return self::MIN_PER_PAGE;
        }

        return min($default, self::MAX_PER_PAGE);
    }
}
