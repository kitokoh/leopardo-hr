<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Inventory;

/**
 * Contrat partage d'ECRITURE du stock, et de lecture consolidee multi-activites.
 *
 * ## Le probleme que ce contrat resout
 *
 * L'audit a releve cinq stocks qui s'ignorent : Retail, RestaurantManager,
 * Pharmacy, FarmOs et FuelStation ont chacun leurs tables, leurs services et
 * leurs ecrans. Il n'existait qu'un contrat de LECTURE
 * (`StockAvailabilityContract`, pour Production) et aucune vue d'ensemble.
 * Un tenant qui exploite une boutique et un restaurant tient deux inventaires
 * separes, sans total d'entreprise.
 *
 * ## Ce que ce contrat ajoute
 *
 * 1. **Une ecriture normalisee** (`recordMovement`) : un appelant peut
 *    enregistrer une entree ou une sortie sans connaitre la verticale. Chaque
 *    module implemente le contrat en traduisant vers SON service metier — le
 *    contrat ne remplace pas `RetailStockService` ni `PharmacyStockService`,
 *    il les expose derriere un vocabulaire commun.
 * 2. **Une lecture consolidee** (`consolidatedSnapshot`) : le total par
 *    verticale, pour un tenant, sans que l'appelant importe les cinq modules.
 *
 * ## Ce que ce contrat ne fait PAS
 *
 * Il ne fusionne pas les stocks. Chaque verticale garde ses tables, ses
 * invariants et son service : une pharmacie a des lots et des peremptions
 * qu'un rayon de supermarche n'a pas, et les confondre detruirait la
 * tracabilite. Le contrat est une FACADE de lecture/ecriture, pas une
 * migration de donnees.
 *
 * ## Isolation
 *
 * Toute implementation DOIT rester dans le tenant courant : le scope
 * `BelongsToCompany` des modeles s'en charge, et aucune methode ne prend de
 * `companyId` en parametre — un identifiant de tenant passe a la main est
 * exactement la faille que le scope global evite.
 */
interface StockMovementContract
{
    /**
     * Identifiant de la verticale qui implemente ce contrat.
     *
     * Valeurs attendues : `retail`, `restaurant`, `pharmacy`, `farm`,
     * `fuel`. Sert a etiqueter les lignes de la vue consolidee.
     */
    public function vertical(): string;

    /**
     * Enregistre un mouvement de stock normalise.
     *
     * @param  int  $itemId  Identifiant de l'article DANS la verticale
     *                       (produit Retail, ingredient Restaurant, produit
     *                       Pharmacy, intrant Farm, produit Fuel).
     * @param  float  $quantity  Quantite POSITIVE ; le sens vient de
     *                           `$direction`, jamais du signe.
     * @param  int|null  $locationId  Emplacement/branche/station, quand la
     *                                verticale en a un.
     * @param  int|null  $unitCostMinor  Cout unitaire en minor units, sur une
     *                                   entree uniquement.
     * @param  string|null  $idempotencyKey  Cle de deduplication : un rejeu
     *                                       avec la meme cle ne reapplique rien.
     * @param  string|null  $referenceType  Type de la piece d'origine
     *                                      (commande, reception, vente...).
     * @param  int|null  $referenceId  Identifiant de cette piece.
     * @param  string|null  $note  Note libre, journalisee.
     * @param  array<string, mixed>  $metadata  Donnees propres a la verticale
     *                                          que le contrat ne peut pas
     *                                          normaliser : `batch_number` et
     *                                          `expiry_date` (pharmacie),
     *                                          `lot_number` (FarmOs). Une
     *                                          verticale qui exige une donnee
     *                                          absente leve une
     *                                          `InvalidArgumentException`
     *                                          explicite plutot que d'inventer
     *                                          une valeur.
     *
     * @return int Identifiant du mouvement cree dans la verticale.
     *
     * @throws \InvalidArgumentException si la quantite n'est pas strictement
     *                                   positive, ou si la verticale n'a pas
     *                                   d'emplacement et qu'un est fourni.
     */
    public function recordMovement(
        int $itemId,
        float $quantity,
        StockMovementDirection $direction,
        ?int $locationId = null,
        ?int $unitCostMinor = null,
        ?string $idempotencyKey = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null,
        array $metadata = [],
    ): int;

    /**
     * Instantane du stock de cette verticale pour le tenant courant.
     *
     * @return array{
     *     vertical: string,
     *     lines: int,
     *     total_quantity: float,
     *     total_value_minor: int|null,
     *     below_threshold: int
     * }
     *
     * `total_value_minor` vaut `null` quand la verticale ne porte pas de cout
     * (Fuel exprime ses volumes en litres, pas en valeur de stock).
     */
    public function consolidatedSnapshot(): array;
}
