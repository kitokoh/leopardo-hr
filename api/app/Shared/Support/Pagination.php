<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\Request;

/**
 * Bornage centralisé de `per_page` (#10330).
 *
 * Audit API 2026-12-06 : plusieurs listes paginées consommaient directement
 * l'entrée client (`->paginate((int) $request->integer('per_page', 25))`).
 * Deux défauts en découlaient :
 *
 *  1. `per_page=0` faisait calculer `ceil($total / 0)` à
 *     `LengthAwarePaginator` → `DivisionByZeroError` → 500 INTERNAL_ERROR
 *     sur une simple query string.
 *  2. `per_page=100000` demandait toute la table en une requête : pression
 *     mémoire/base, vecteur de déni de service applicatif.
 *
 * `perPage()` borne donc dans `[1, 100]` et retombe sur le défaut fourni
 * pour toute valeur absente, non numérique ou `< 1`.
 */
final class Pagination
{
    /** Plafond dur : aucune liste ne renvoie plus de 100 lignes par page. */
    public const MAX_PER_PAGE = 100;

    /** Borne une valeur quelconque dans `[1, MAX_PER_PAGE]`. */
    public static function clamp(mixed $value, int $default = 25): int
    {
        if (! is_numeric($value)) {
            return self::clampDefault($default);
        }

        $perPage = (int) $value;

        if ($perPage < 1) {
            return self::clampDefault($default);
        }

        return min($perPage, self::MAX_PER_PAGE);
    }

    /** `per_page` de la requête, borné dans `[1, MAX_PER_PAGE]`. */
    public static function perPage(Request $request, int $default = 25): int
    {
        return self::clamp($request->input('per_page'), $default);
    }

    private static function clampDefault(int $default): int
    {
        return max(1, min($default, self::MAX_PER_PAGE));
    }
}
