<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Support;

/**
 * Cles de feature flag de la verticale PRODUCTION (BC-42).
 *
 * Une constante, pas une chaine litterale dispersee : le flag est lu par le
 * middleware de gate, ecrit par l'admin plateforme, et projete par
 * `ModuleRegistry`. Trois endroits qui doivent dire exactement la meme
 * chose — une faute de frappe dans l'un d'eux produit un module
 * silencieusement inactivable, l'incident que le depot a vecu cinq fois.
 */
final class ProductionFeatures
{
    public const PRODUCTION = 'production';
}
