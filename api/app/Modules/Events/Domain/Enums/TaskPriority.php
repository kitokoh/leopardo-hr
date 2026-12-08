<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Priorité d'une tâche de checklist (verticale EVENTS, #10289).
 */
enum TaskPriority: string
{
    case LOW = 'low';
    case NORMAL = 'normal';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'Basse',
            self::NORMAL => 'Normale',
            self::HIGH => 'Haute',
            self::CRITICAL => 'Critique',
        };
    }

    /** Poids de tri (plus grand = plus urgent). */
    public function weight(): int
    {
        return match ($this) {
            self::LOW => 1,
            self::NORMAL => 2,
            self::HIGH => 3,
            self::CRITICAL => 4,
        };
    }
}
