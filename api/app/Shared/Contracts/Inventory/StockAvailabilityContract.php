<?php

declare(strict_types=1);

namespace App\Shared\Contracts\Inventory;

/**
 * Contrat partage de lecture du stock produit fini (BC-17 RETAIL).
 *
 * ## Pourquoi ce contrat existe
 *
 * Le module Production (BC-42) doit savoir « combien en avons-nous ? » pour
 * decider entre servir depuis le stock et fabriquer. Importer directement
 * `Modules/Retail` depuis `Modules/Production` violerait la regle
 * d'isolation des modules (#5584) — la garde CI le refuse, et elle a
 * raison : deux modules qui s'importent deviennent un seul module mal
 * decoupe.
 *
 * Le pattern est celui deja en place pour le catalogue
 * (`Shared\Contracts\Catalog\PublishedProductsProvider`) : le consommateur
 * depend du CONTRAT, l'implementation vit dans le module proprietaire et y
 * est liee par son provider.
 *
 * ## La forme est volontairement minimale
 *
 * Une seule methode, une quantite. Aucun identifiant interne, aucun cout,
 * aucun emplacement : Production n'a pas a savoir OU est la marchandise,
 * seulement COMBIEN il y en a. Un contrat large ferait rentrer Retail dans
 * Production par la porte de derriere.
 */
interface StockAvailabilityContract
{
    /**
     * Quantite disponible d'un produit fini, tous emplacements confondus.
     *
     * Retourne 0.0 si le produit n'a aucune ligne de stock — jamais null :
     * « pas de ligne » et « zero » sont la meme reponse a la question
     * « peut-on servir depuis le stock ? ».
     */
    public function availableQuantityForProduct(int $productId): float;
}
