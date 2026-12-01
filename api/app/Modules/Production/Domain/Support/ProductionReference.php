<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Support;

use Illuminate\Support\Str;

/**
 * Generateur de references lisibles (BC-42).
 *
 * Une reference de production est lue a voix haute dans un atelier
 * (« passe-moi la OF-2026-000412 ») et ecrite sur un bon papier. Elle doit
 * donc etre courte, triable et sans caracteres ambigus.
 *
 * Format : `{prefixe}-{annee}-{6 caracteres}`.
 *
 * ## Pourquoi pas un simple auto-increment
 *
 * L'id est deja la cle technique. La reference sert aux humains : elle
 * porte l'annee (on archive par annee) et un suffixe aleatoire pour qu'un
 * client ne puisse pas deduire le volume de production du tenant en lisant
 * deux references successives.
 *
 * ## Pourquoi `Str::upper(Str::random())` et pas un compteur
 *
 * Un compteur par tenant exige un verrou ou une sequence, et se casse des
 * qu'on restaure une sauvegarde. Un suffixe aleatoire de 6 caracteres
 * (36^6 ≈ 2,2 milliards) rend la collision negligeable ; l'unicite reelle
 * est de toute facon garantie par l'index `(company_id, reference)`.
 */
final class ProductionReference
{
    public const PREFIX_ORDER_REQUEST = 'DR';

    public const PREFIX_WORK_ORDER = 'OF';

    public const PREFIX_MATERIAL_ORDER = 'BM';

    public static function make(string $prefix): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            now()->format('Y'),
            Str::upper(Str::random(6)),
        );
    }
}
