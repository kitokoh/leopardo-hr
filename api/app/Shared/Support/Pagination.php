<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\Request;

/**
 * #10330 — bornage UNIQUE de `per_page` pour les listes paginées.
 *
 * Avant ce helper, chaque contrôleur lisait l'entrée client telle quelle :
 *
 *     ->paginate((int) $request->integer('per_page', 25));
 *
 * Deux défauts mesurés sur `main` :
 *
 * 1. `per_page=0` → `LengthAwarePaginator` calcule `ceil($total / $perPage)`
 *    et PHP lève `DivisionByZeroError`, converti en **500 INTERNAL_ERROR**
 *    par le handler global — sur une entrée parfaitement valide
 *    syntaxiquement.
 * 2. `per_page=100000` demande toute la table en une requête : pression
 *    mémoire / base, vecteur de déni de service applicatif.
 *
 * `perPage()` borne donc dans `[1, 100]` et retombe sur le défaut pour toute
 * valeur non numérique ou `< 1`. Le plafond de 100 est celui déjà appliqué à
 * la main par une vingtaine de contrôleurs (`max(1, min(100, …))`) : ce helper
 * ne change pas la politique, il la rend unique et impossible à oublier.
 */
final class Pagination
{
    /** Plafond dur d'une page — au-delà, la requête est refusée par bornage. */
    public const MAX_PER_PAGE = 100;

    /** Défaut quand le client ne demande rien. */
    public const DEFAULT_PER_PAGE = 25;

    /**
     * Borne une valeur de `per_page` dans `[1, MAX_PER_PAGE]`.
     *
     * Toute valeur non numérique, nulle ou négative retombe sur `$default`
     * (lui-même borné) : une entrée invalide ne doit jamais produire un 500.
     */
    public static function clamp(mixed $value, int $default = self::DEFAULT_PER_PAGE): int
    {
        $default = max(1, min(self::MAX_PER_PAGE, $default));

        if (is_bool($value) || $value === null || $value === '') {
            return $default;
        }

        if (! is_numeric($value)) {
            return $default;
        }

        $perPage = (int) $value;

        if ($perPage < 1) {
            return $default;
        }

        return min($perPage, self::MAX_PER_PAGE);
    }

    /**
     * `per_page` borné lu depuis la requête.
     */
    public static function perPage(Request $request, int $default = self::DEFAULT_PER_PAGE): int
    {
        return self::clamp($request->input('per_page'), $default);
    }
}
