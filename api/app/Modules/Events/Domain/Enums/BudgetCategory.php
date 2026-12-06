<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Enums;

/**
 * Catégorie d'une ligne de budget (verticale EVENTS, #10289).
 *
 * La liste couvre les postes qu'un organisateur engage réellement — lieu,
 * traiteur, sono, décor, photo, sécurité, transport — plus `other` pour
 * ce qui ne rentre nulle part. Une catégorie libre en texte aurait rendu
 * tout total par poste inexploitable (le même mot saisi deux fois ne se
 * regroupe pas).
 */
enum BudgetCategory: string
{
    case VENUE = 'venue';
    case CATERING = 'catering';
    case SOUND_LIGHT = 'sound_light';
    case DECORATION = 'decoration';
    case PHOTO_VIDEO = 'photo_video';
    case SECURITY = 'security';
    case TRANSPORT = 'transport';
    case STAFF = 'staff';
    case MARKETING = 'marketing';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VENUE => 'Lieu',
            self::CATERING => 'Traiteur',
            self::SOUND_LIGHT => 'Sono & lumiere',
            self::DECORATION => 'Decoration',
            self::PHOTO_VIDEO => 'Photo & video',
            self::SECURITY => 'Securite',
            self::TRANSPORT => 'Transport',
            self::STAFF => 'Personnel',
            self::MARKETING => 'Communication',
            self::OTHER => 'Autre',
        };
    }
}
