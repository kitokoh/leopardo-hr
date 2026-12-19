<?php

declare(strict_types=1);

namespace App\Modules\Retail\Domain\Contracts;

use App\Modules\Retail\Domain\Enums\RetailPaymentIntentStatus;
use App\Modules\Retail\Domain\Models\RetailOnlinePaymentIntent;
use App\Modules\Retail\Domain\Payments\RetailPaymentIntentResult;
use App\Modules\Retail\Domain\Payments\RetailPaymentRefundResult;
use App\Modules\Retail\Domain\Payments\RetailPaymentWebhookEvent;

/**
 * Contrat de provider de paiement en ligne du module Retail
 * (BC-17 RETAIL, #7812 — pattern PaymentGatewayInterface Accounting #5272
 * et RestaurantManager RESTO-406).
 *
 * Abstraction locale au module : `config('retail.payments.provider')` choisit
 * l'adaptateur; chaque adaptateur résout ses credentials pour le vendeur de
 * l'intent. Aucun secret plateforme n'est un fallback pour le checkout public.
 *
 * Regles :
 * - montants en minor units UNIQUEMENT ;
 * - `verifyWebhookSignature` est FAIL-CLOSED : secret absent = rejet ;
 * - erreurs normalisees via RetailPaymentProviderException.
 */
interface RetailPaymentProviderInterface
{
    /**
     * Code court du provider (`chargily`, `mock`) — utilise dans l'URL de
     * webhook et la colonne `provider` des intents.
     */
    public function providerCode(): string;

    /**
     * Cree la session de paiement chez le PSP pour l'intent donne
     * (reference locale transmise en metadata pour le rapprochement
     * webhook/reconciliation).
     *
     * @throws \App\Modules\Retail\Domain\Exceptions\RetailPaymentProviderException
     */
    public function createIntent(RetailOnlinePaymentIntent $intent): RetailPaymentIntentResult;

    /**
     * Verifie la signature du webhook (HMAC sur le corps BRUT) —
     * fail-closed : secret non configuré ou signature invalide → false.
     * Les providers tenant-scoped reçoivent le contexte déduit de l'intent
     * opaque avant toute transition métier.
     */
    public function verifyWebhookSignature(
        string $payload,
        string $signatureHeader,
        ?string $companyId = null,
        ?int $paymentProfileId = null,
    ): bool;

    /**
     * Normalise le payload webhook (deja verifie) en evenement interne —
     * null si le payload est illisible.
     */
    public function parseWebhookEvent(string $payload): ?RetailPaymentWebhookEvent;

    /**
     * Re-interroge le provider sur l'etat reel d'un intent (reconciliation
     * `retail:payments:reconcile`) — null si l'etat est inconnu/inchange.
     */
    public function verifyIntent(RetailOnlinePaymentIntent $intent): ?RetailPaymentIntentStatus;

    /** Indique si le provider permet un remboursement automatisé côté PSP. */
    public function supportsRefunds(): bool;

    /**
     * Demande le remboursement TOTAL d'un intent `succeeded`.
     *
     * @throws \App\Modules\Retail\Domain\Exceptions\RetailPaymentProviderException
     */
    public function refund(RetailOnlinePaymentIntent $intent): RetailPaymentRefundResult;
}
