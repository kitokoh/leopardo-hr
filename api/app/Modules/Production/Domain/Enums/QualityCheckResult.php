<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Enums;

/**
 * Resultat d'un controle qualite (BC-42, issue #10056).
 *
 * Trois valeurs, pas deux : `pending` existe parce qu'un controle peut etre
 * ouvert (echantillon preleve, essai en cours) sans verdict. Le confondre
 * avec `failed` ferait repartir une production qui n'a rien de casse.
 */
enum QualityCheckResult: string
{
    case PENDING = 'pending';
    case PASSED = 'passed';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PASSED => 'Conforme',
            self::FAILED => 'Non conforme',
        };
    }

    /** Ce resultat autorise-t-il la sortie de production ? */
    public function allowsRelease(): bool
    {
        return $this === self::PASSED;
    }
}
