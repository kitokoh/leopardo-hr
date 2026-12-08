<?php

declare(strict_types=1);

namespace App\Modules\Branding\Domain\Surface\Profiles;

use App\Modules\Branding\Domain\Enums\BrandVertical;
use App\Modules\Branding\Domain\Surface\SurfaceCapability;
use App\Modules\Branding\Domain\Surface\SurfaceProfile;
use App\Modules\Branding\Domain\Surface\SurfaceProfileProvider;

/**
 * Profil de surface de la verticale Emploi / recrutement (BC-41, #10275).
 *
 * ## Le defaut que ce profil ferme
 *
 * La verticale `careers` avait une vitrine web grand public
 * (`front/web-surfaces/web-tenant-showcase/src/modules/public-surfaces/careers`, `emploi.leopardo.app`) et
 * une app mobile dediee, mais **aucun profil de surface cote API** : une Brand
 * de cette verticale retombait silencieusement sur le profil `generic` — hero,
 * atouts, contact — sans jamais exposer le parcours de candidature. Le repli
 * n'etait pas signale, il etait simplement rendu.
 *
 * ## Ce qui rend cette surface « specialisee »
 *
 * Un candidat ne cherche pas une fiche d'etablissement : il cherche les offres
 * d'une entreprise qui recrute, et il veut postuler. Le profil declare donc la
 * lecture des offres (`contact` vers l'entreprise) et la candidature.
 *
 * ## Pourquoi `contact` porte le CTA primaire
 *
 * Il n'existe pas de capacite dediee « postuler » dans `SurfaceCapability` :
 * ajouter une case au registre ferme sans que le front la connaisse produirait
 * un bouton mort. La candidature est un parcours du module Recruitment, pas une
 * capacite de surface generique ; le CTA primaire reste donc l'entree vers
 * l'entreprise qui recrute.
 */
final class CareersSurfaceProfile implements SurfaceProfileProvider
{
    public function vertical(): string
    {
        return BrandVertical::Careers->value;
    }

    public function profile(): SurfaceProfile
    {
        return new SurfaceProfile(
            vertical: $this->vertical(),
            label: 'Emploi',
            capabilities: [
                SurfaceCapability::Contact->value,
                SurfaceCapability::Directions->value,
                SurfaceCapability::Hours->value,
            ],
            blockTypes: [
                'core.hero',
                'careers.openings',
                'careers.company',
                'core.features',
                'core.contact',
                'core.footer',
            ],
            theme: [
                'density' => 'comfortable',
                'radius' => '0.5rem',
                'font_family' => 'system-ui, sans-serif',
                'image_ratio' => '16:9',
            ],
            primaryCta: SurfaceCapability::Contact->value,
        );
    }
}
