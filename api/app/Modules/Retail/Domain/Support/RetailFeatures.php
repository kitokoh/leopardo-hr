<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Support;

use App\Core\Tenant\Domain\Models\Company;

/**
 * Feature flags du bounded context BC-17 RETAIL (#7672, #10163).
 *
 * Le flag tenant `retail` est resolu via `Company::hasFeature()`
 * (JSON `companies.features`, mecanisme Core/Feature — pattern
 * `b2b_catalog`, BC-28 #6880). Defaut fail-closed : un tenant sans
 * le flag ne voit aucune route de gestion du module Retail.
 *
 * **#10163 — capacites separees.** Un seul flag `retail` activait d'un bloc
 * catalogue + stock + caisse + boutique en ligne. Un responsable qui veut
 * « juste un outil de stock » devait donc adopter la caisse et la vente.
 * Trois capacites sont desormais distinguables :
 *
 *   - `retail.stock`  : emplacements, niveaux, mouvements, alertes,
 *                       fournisseurs, achats/receptions, inventaires ;
 *   - `retail.pos`    : sessions de caisse, commandes POS, encaissement ;
 *   - `retail.online` : boutique en ligne, commandes web, paiements en ligne.
 *
 * Regle de resolution (compatibilite ascendante) :
 *   1. une capacite explicitement activee (`retail.stock` = true) est ouverte,
 *      meme si le flag parapluie `retail` est absent ;
 *   2. une capacite explicitement desactivee (`retail.pos` = false) est
 *      fermee, meme si `retail` est present ;
 *   3. sinon, la capacite suit le flag parapluie `retail`.
 *
 * Consequence : les tenants existants (flag `retail` seul) gardent TOUT, et
 * un nouveau tenant peut n'activer que `retail.stock`.
 */
final class RetailFeatures
{
    /** Activation du module Retail (vendeur generique) pour un tenant. */
    public const RETAIL = 'retail';

    /** Capacite gestion de stock seule (sans caisse ni boutique en ligne). */
    public const STOCK = 'retail.stock';

    /** Capacite caisse / point de vente. */
    public const POS = 'retail.pos';

    /** Capacite boutique en ligne / commandes web. */
    public const ONLINE = 'retail.online';

    /**
     * La capacite est-elle ouverte pour ce tenant ?
     *
     * @param  string  $capability  Une des constantes STOCK / POS / ONLINE.
     */
    public static function enabled(?Company $company, string $capability): bool
    {
        if ($company === null) {
            return false;
        }

        // 1. Activation explicite de la capacite : elle prime sur tout.
        if ($company->hasFeature($capability)) {
            return true;
        }

        // 2. Desactivation explicite : `hasFeature` ne distingue pas
        //    « absent » de « false », on lit donc le JSON brut.
        if (self::explicitlyDisabled($company, $capability)) {
            return false;
        }

        // 3. Repli sur le flag parapluie (comportement historique).
        return $company->hasFeature(self::RETAIL);
    }

    /**
     * Le module Retail est-il actif, sous quelque forme que ce soit ?
     *
     * Vrai des qu'une capacite est ouverte : c'est ce que teste le middleware
     * de groupe, pour qu'un tenant `retail.stock` seul ne soit pas rejete
     * avant d'atteindre ses routes.
     */
    public static function anyEnabled(?Company $company): bool
    {
        if ($company === null) {
            return false;
        }

        if ($company->hasFeature(self::RETAIL)) {
            return true;
        }

        foreach ([self::STOCK, self::POS, self::ONLINE] as $capability) {
            if ($company->hasFeature($capability)) {
                return true;
            }
        }

        return false;
    }

    /**
     * La capacite est-elle explicitement mise a `false` dans le JSON ?
     */
    private static function explicitlyDisabled(Company $company, string $capability): bool
    {
        $features = $company->features;

        if (! is_array($features)) {
            return false;
        }

        return array_key_exists($capability, $features) && $features[$capability] === false;
    }
}
