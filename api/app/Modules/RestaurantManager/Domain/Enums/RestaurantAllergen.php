<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Domain\Enums;

/**
 * #10217 (RESTO-PUB-01) - Referentiel figé des allergenes declares sur un
 * produit.
 *
 * Les 14 allergenes du reglement INCO 1169/2011 (UE) sont la base ; les codes
 * sont stables et ne changent jamais (ils sont persistes dans
 * `restaurant_product_allergens.allergen_code`). Un code inconnu est refuse en
 * 422 : aucun texte libre n'entre en base, donc aucun libelle non traduit ne
 * peut atteindre le menu public.
 */
enum RestaurantAllergen: string
{
    case GLUTEN = 'gluten';
    case CRUSTACEANS = 'crustaceans';
    case EGGS = 'eggs';
    case FISH = 'fish';
    case PEANUTS = 'peanuts';
    case SOYBEANS = 'soybeans';
    case MILK = 'milk';
    case NUTS = 'nuts';
    case CELERY = 'celery';
    case MUSTARD = 'mustard';
    case SESAME = 'sesame';
    case SULPHITES = 'sulphites';
    case LUPIN = 'lupin';
    case MOLLUSCS = 'molluscs';

    /**
     * Cle i18n du libelle (`restaurant.allergens.<code>`), presente dans les
     * 4 locales fr/en/tr/ar.
     */
    public function translationKey(): string
    {
        return 'restaurant.allergens.'.$this->value;
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public static function isKnown(string $code): bool
    {
        return self::tryFrom($code) instanceof self;
    }
}
