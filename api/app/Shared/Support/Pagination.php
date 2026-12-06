<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Http\Request;

/**
 * Bornage centralisé de la pagination exposée par l'API.
 *
 * Un `per_page` non borné est un défaut de robustesse : `per_page=0` fait
 * lever `LengthAwarePaginator` (division par zéro → 500), et une valeur
 * arbitrairement grande permet à un client de demander toute la table en une
 * requête (pression mémoire / base, vecteur de déni de service applicatif).
 *
 * Toutes les listes paginées doivent passer par ce helper plutôt que de
 * consommer directement `$request->integer('per_page')`.
 */
final class Pagination
{
    public const DEFAULT_PER_PAGE = 25;

    public const MAX_PER_PAGE = 100;

    /**
     * Borne une valeur `per_page` dans [1, MAX_PER_PAGE].
     *
     * Accepte une valeur brute (string/int/null) telle que fournie par le
     * client : tout ce qui n'est pas un entier strictement positif retombe
     * sur la valeur par défaut, et tout dépassement est plafonné.
     */
    public static function clamp(mixed $value, int $default = self::DEFAULT_PER_PAGE, int $max = self::MAX_PER_PAGE): int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return self::bound($default, $max);
        }

        $int = (int) $value;

        if ($int < 1) {
            return self::bound($default, $max);
        }

        return min($int, max(1, $max));
    }

    /**
     * Raccourci pour les contrôleurs : borne `per_page` depuis la requête.
     */
    public static function perPage(Request $request, int $default = self::DEFAULT_PER_PAGE, int $max = self::MAX_PER_PAGE): int
    {
        return self::clamp($request->input('per_page'), $default, $max);
    }

    private static function bound(int $default, int $max): int
    {
        return max(1, min($default, max(1, $max)));
    }
}
