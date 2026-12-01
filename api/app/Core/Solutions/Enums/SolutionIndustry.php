<?php

declare(strict_types=1);

namespace App\Core\Solutions\Enums;

/**
 * Industrie d'une solution sectorielle — BOS-013 (#8200).
 *
 * Registre FERMÉ et VERSIONNÉ (v1) : extension par nouvelle case uniquement,
 * jamais de renommage ni de retrait — la valeur sert au référentiel de
 * solutions et à l'onboarding intelligent (Léa, Block 4), elle doit rester
 * stable dans le temps comme les codes de solution du catalogue.
 *
 * Fail-closed par construction : `SolutionIndustry::from($value)` lève
 * `ValueError` sur toute valeur inconnue, `tryFrom()` retourne null.
 *
 * Une industrie n'est PAS un code de solution : deux solutions peuvent
 * partager la même industrie (ex. `restaurant` et `restaurantmanager`,
 * deux facettes de la même verticale — voir BOS-014).
 */
enum SolutionIndustry: string
{
    case EnergyFuel = 'energy_fuel';
    case Education = 'education';
    case Health = 'health';
    case Hospitality = 'hospitality';
    case Pharmacy = 'pharmacy';
    case Restaurant = 'restaurant';
    case Travel = 'travel';
    case DeliveryLogistics = 'delivery_logistics';
    case Retail = 'retail';
    case Solidarity = 'solidarity';
    // BC-35 VTC (VTC-01/#8357) — extension par nouvelle case uniquement
    // (registre fermé, jamais de renommage) : verticale VTC/taxi et futures
    // solutions de mobilité.
    case Mobility = 'mobility';
    // BC-37 FARM OS — verticale agricole (mission Farm OS) : agriculture
    // végétale, élevage, exploitations mixtes.
    case Agriculture = 'agriculture';
    // BC-36 TRADE (TRADE-001/#8476) — extension par nouvelle case uniquement
    // (registre fermé, jamais de renommage) : verticale International Trade
    // OS — commerce international (import/export) et B2B domestique.
    case InternationalTrade = 'international_trade';
    // BC-42 PRODUCTION (#10051) — extension par nouvelle case uniquement :
    // fabrication sur commande (menuiserie, couture, agroalimentaire,
    // imprimerie, atelier de montage).
    case Manufacturing = 'manufacturing';
    // BC-38 SALON (SALON-001) — extension par nouvelle case uniquement
    // (registre fermé, jamais de renommage) : verticale coiffure, esthétique
    // et soins de beauté (salons de coiffure, instituts, barbiers).
    case Beauty = 'beauty';
}
