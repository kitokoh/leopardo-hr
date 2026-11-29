<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Disponibilite d'une ligne de commande au moment ou elle arrive (BC-42,
 * issue #10052).
 *
 * C'est LE verdict qui branche le parcours : sans lui, on ne peut pas
 * repondre a la question « faut-il fabriquer ? » et toute commande ouvre un
 * ordre de production inutile. Le verdict voyage avec son MOTIF (quelle
 * matiere manque, en quelle quantite) — un « indisponible » muet oblige
 * l'atelier a rouvrir trois ecrans pour comprendre.
 */
enum ProductionAvailability: string
{
    /** Le produit fini est en stock : aucun ordre de production a creer. */
    case AVAILABLE = 'available';

    /** Pas de produit fini, matiere suffisante : fabrication immediate. */
    case MAKE_TO_ORDER = 'make_to_order';

    /** Pas de produit fini, matiere insuffisante : fabrication + fournisseur. */
    case MAKE_TO_ORDER_AWAITING_MATERIALS = 'make_to_order_awaiting_materials';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Disponible en stock',
            self::MAKE_TO_ORDER => 'A fabriquer',
            self::MAKE_TO_ORDER_AWAITING_MATERIALS => 'A fabriquer — matiere a commander',
        };
    }

    /** Faut-il creer un ordre de production ? */
    public function requiresWorkOrder(): bool
    {
        return $this !== self::AVAILABLE;
    }

    /** Faut-il solliciter un fournisseur avant de demarrer ? */
    public function requiresPurchasing(): bool
    {
        return $this === self::MAKE_TO_ORDER_AWAITING_MATERIALS;
    }
}
