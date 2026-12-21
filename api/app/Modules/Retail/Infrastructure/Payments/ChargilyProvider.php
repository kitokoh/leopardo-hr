<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Payments;

use App\Modules\Retail\Domain\Contracts\RetailPaymentProviderInterface;
use App\Modules\Retail\Domain\Enums\RetailPaymentIntentStatus;
use App\Modules\Retail\Domain\Exceptions\RetailPaymentProviderException;
use App\Modules\Retail\Domain\Models\RetailOnlinePaymentIntent;
use App\Modules\Retail\Domain\Payments\RetailPaymentIntentResult;
use App\Modules\Retail\Domain\Payments\RetailPaymentRefundResult;
use App\Modules\Retail\Domain\Payments\RetailPaymentWebhookEvent;
use App\Shared\Contracts\Payments\TenantPaymentProfileResolverInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Provider Chargily Pay v2 du paiement marketplace Retail (BC-17 RETAIL,
 * #7812) — mobile money (EDAHABIA) et carte (CIB) en Algerie.
 *
 * Meme integration que la passerelle Accounting #5272 (dev.chargily.com) :
 * POST /api/v2/checkouts (auth Bearer, montant en minor units DZD), webhook
 * signe HMAC-SHA256 du corps BRUT dans l'en-tete `signature`. La reference
 * LOCALE de l'intent voyage dans `metadata.intent_reference` : le webhook
 * et la reconciliation se rapprochent sans etat cote PSP.
 *
 * Credentials du profil Chargily actif du tenant (`tenant_payment_profiles`)
 * — le compte du vendeur reçoit directement son paiement. Signature
 * fail-closed (#2615) : profil ou secret absent = rejet. Les clés de
 * plateforme ne sont jamais utilisées pour une commande publique vendeur.
 */
final class ChargilyProvider implements RetailPaymentProviderInterface
{
    private const BASE_URL = 'https://pay.chargily.net';

    public function __construct(
        private readonly TenantPaymentProfileResolverInterface $profiles,
    ) {}

    public function providerCode(): string
    {
        return 'chargily';
    }

    public function createIntent(RetailOnlinePaymentIntent $intent): RetailPaymentIntentResult
    {
        $credentials = $this->profiles->chargilyCredentialsForCompany((string) $intent->company_id);

        if ($credentials === null) {
            throw new RetailPaymentProviderException('Tenant Chargily profile is not active or is incomplete.');
        }

        // Persist the profile reference before opening the checkout. A fast
        // PSP webhook can then be verified even before createIntent returns.
        $intent->forceFill([
            'provider_payload' => [
                'tenant_payment_profile_id' => $credentials['profile_id'],
                'tenant_payment_mode' => $credentials['mode'],
            ],
        ])->save();

        $returnUrl = (string) config('retail.payments.return_url');
        $successUrl = $returnUrl.(str_contains($returnUrl, '?') ? '&' : '?')
            .'reference='.rawurlencode($this->orderReference($intent));

        $response = Http::withToken($credentials['secret_key'], 'Bearer')
            ->acceptJson()
            ->post($this->endpoint('checkouts', $credentials['mode']), [
                'amount' => $intent->amount_minor,
                'currency' => strtolower($intent->currency),
                'success_url' => $successUrl,
                'failure_url' => $successUrl,
                'webhook_endpoint' => $this->webhookUrl(),
                // Rapprochement sans etat : le webhook renvoie ces metadata,
                // `intent_reference` resout l'intent (et donc le tenant).
                'metadata' => [
                    'intent_reference' => $intent->intent_reference,
                    'order_reference' => $this->orderReference($intent),
                ],
                'locale' => 'fr',
            ]);

        if (! $response->successful()) {
            Log::error('Retail/Chargily: failed to create checkout', [
                'status' => $response->status(),
                'intent_reference' => $intent->intent_reference,
            ]);

            throw new RetailPaymentProviderException('Chargily checkout creation failed.');
        }

        $id = $response->json('id');
        $url = $response->json('checkout_url');

        if (! is_string($id) || ! is_string($url) || $id === '' || $url === '') {
            Log::error('Retail/Chargily: malformed checkout response', [
                'intent_reference' => $intent->intent_reference,
            ]);

            throw new RetailPaymentProviderException('Chargily checkout response is malformed.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        return new RetailPaymentIntentResult(
            checkoutUrl: $url,
            providerReference: $id,
            payload: [
                'checkout' => $body,
                'tenant_payment_profile_id' => $credentials['profile_id'],
                'tenant_payment_mode' => $credentials['mode'],
            ],
        );
    }

    public function verifyWebhookSignature(
        string $payload,
        string $signatureHeader,
        ?string $companyId = null,
        ?int $paymentProfileId = null,
    ): bool {
        if ($companyId === null || $paymentProfileId === null) {
            return false;
        }

        $credentials = $this->profiles->chargilyCredentialsForProfile($companyId, $paymentProfileId);
        // Chargily Pay V2 signe le webhook avec la même clé secrète API.
        $secret = $credentials['secret_key'] ?? '';

        if ($secret === '') {
            // #2615 fail-closed : secret absent = webhook non verifiable =
            // rejet (jamais de fail-open sur une signature).
            Log::error('Retail/Chargily: webhook secret not configured — webhook rejected (fail-closed).');

            return false;
        }

        $provided = str_starts_with($signatureHeader, 'sha256=')
            ? substr($signatureHeader, 7)
            : $signatureHeader;

        if ($provided === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $payload, $secret), $provided);
    }

    public function parseWebhookEvent(string $payload): ?RetailPaymentWebhookEvent
    {
        $data = json_decode($payload, true);

        if (! is_array($data)) {
            return null;
        }

        /** @var array<string, mixed> $data */
        $type = is_string($data['type'] ?? null) ? $data['type'] : '';
        $checkout = is_array($data['data'] ?? null) ? $data['data'] : [];
        $metadata = is_array($checkout['metadata'] ?? null) ? $checkout['metadata'] : [];

        $status = match ($type) {
            'checkout.paid' => RetailPaymentIntentStatus::Succeeded,
            'checkout.failed', 'checkout.canceled' => RetailPaymentIntentStatus::Failed,
            'checkout.expired' => RetailPaymentIntentStatus::Expired,
            default => null,
        };

        $reference = $metadata['intent_reference'] ?? null;

        return new RetailPaymentWebhookEvent(
            intentReference: is_string($reference) && $reference !== '' ? $reference : null,
            status: $status,
            amountMinor: is_numeric($checkout['amount'] ?? null) ? (int) $checkout['amount'] : null,
            currency: is_string($checkout['currency'] ?? null) ? strtoupper($checkout['currency']) : null,
            raw: $data,
        );
    }

    public function verifyIntent(RetailOnlinePaymentIntent $intent): ?RetailPaymentIntentStatus
    {
        $credentials = $this->credentialsForIntent($intent);

        $payload = is_array($intent->provider_payload) ? $intent->provider_payload : [];
        $checkout = is_array($payload['checkout'] ?? null) ? $payload['checkout'] : [];
        $checkoutId = is_string($checkout['id'] ?? null) ? $checkout['id'] : '';

        if ($credentials === null || $checkoutId === '') {
            return null;
        }

        $response = Http::withToken($credentials['secret_key'], 'Bearer')
            ->acceptJson()
            ->get($this->endpoint('checkouts/'.$checkoutId, $credentials['mode']));

        if (! $response->successful()) {
            Log::warning('Retail/Chargily: reconcile lookup failed', [
                'status' => $response->status(),
                'intent_reference' => $intent->intent_reference,
            ]);

            return null;
        }

        $status = $response->json('status');

        return match (is_string($status) ? $status : '') {
            'paid' => RetailPaymentIntentStatus::Succeeded,
            'failed', 'canceled' => RetailPaymentIntentStatus::Failed,
            'expired' => RetailPaymentIntentStatus::Expired,
            default => null,
        };
    }

    public function refund(RetailOnlinePaymentIntent $intent): RetailPaymentRefundResult
    {
        throw new RetailPaymentProviderException(
            'Chargily Pay does not expose a refund API; refund this payment in the Chargily dashboard.',
        );
    }

    public function supportsRefunds(): bool
    {
        return false;
    }

    /** @return array{profile_id:int,secret_key:string,mode:'test'|'live'}|null */
    private function credentialsForIntent(RetailOnlinePaymentIntent $intent): ?array
    {
        $payload = is_array($intent->provider_payload) ? $intent->provider_payload : [];
        $profileId = $payload['tenant_payment_profile_id'] ?? null;

        if (! is_numeric($profileId) || (int) $profileId <= 0) {
            return null;
        }

        $credentials = $this->profiles->chargilyCredentialsForProfile(
            (string) $intent->company_id,
            (int) $profileId,
        );

        $mode = $payload['tenant_payment_mode'] ?? null;
        if ($credentials === null || ! in_array($mode, ['test', 'live'], true)) {
            return null;
        }

        // An intent stays in the environment where its checkout was created,
        // even if the seller changes the active profile mode afterward.
        $credentials['mode'] = $mode;

        return $credentials;
    }

    private function endpoint(string $resource, string $mode): string
    {
        $base = $mode === 'test'
            ? self::BASE_URL.'/test'
            : self::BASE_URL;

        return $base.'/api/v2/'.$resource;
    }

    private function webhookUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/api/v1/public/market/payments/webhook/chargily';
    }

    private function orderReference(RetailOnlinePaymentIntent $intent): string
    {
        $order = $intent->order;

        return $order !== null ? $order->reference : $intent->intent_reference;
    }
}
