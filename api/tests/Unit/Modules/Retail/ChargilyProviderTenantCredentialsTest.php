<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Retail;

use App\Modules\Retail\Infrastructure\Payments\ChargilyProvider;
use App\Shared\Contracts\Payments\TenantPaymentProfileResolverInterface;
use PHPUnit\Framework\TestCase;

final class ChargilyProviderTenantCredentialsTest extends TestCase
{
    public function test_webhook_signature_uses_the_matching_tenant_profile_secret(): void
    {
        $resolver = new class implements TenantPaymentProfileResolverInterface
        {
            public function activeStripeCredentials(): ?array
            {
                return null;
            }

            public function stripeWebhookSecretForCompany(string $companyId): ?string
            {
                return null;
            }

            public function stripeCredentialsForCompany(string $companyId): ?array
            {
                return null;
            }

            public function activeMobileMoneyProfileForCompany(string $companyId): ?array
            {
                return null;
            }

            public function activePaymentInstructionsForCompany(string $companyId): array
            {
                return [];
            }

            public function chargilyCredentialsForCompany(string $companyId): ?array
            {
                return null;
            }

            public function chargilyCredentialsForProfile(string $companyId, int $profileId): ?array
            {
                return match ([$companyId, $profileId]) {
                    ['seller-a', 12] => [
                        'profile_id' => 12,
                        'secret_key' => 'seller-a-api-key',
                        'mode' => 'test',
                    ],
                    ['seller-b', 13] => [
                        'profile_id' => 13,
                        'secret_key' => 'seller-b-api-key',
                        'mode' => 'test',
                    ],
                    default => null,
                };
            }
        };

        $provider = new ChargilyProvider($resolver);
        self::assertFalse($provider->supportsRefunds());
        $payload = '{"type":"checkout.paid","data":{"metadata":{"intent_reference":"opaque"}}}';
        $signature = 'sha256='.hash_hmac('sha256', $payload, 'seller-a-api-key');

        self::assertTrue($provider->verifyWebhookSignature($payload, $signature, 'seller-a', 12));
        self::assertFalse($provider->verifyWebhookSignature($payload, $signature, 'seller-b', 13));
        self::assertFalse($provider->verifyWebhookSignature($payload, 'sha256=wrong', 'seller-a', 12));
        self::assertFalse($provider->verifyWebhookSignature($payload, $signature));
    }
}
