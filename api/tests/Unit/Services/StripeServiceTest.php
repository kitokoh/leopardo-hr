<?php

namespace Tests\Unit\Services;

use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Billing\Infrastructure\Services\StripeService;
use App\Shared\Contracts\Payments\PaymentGatewayConfigProviderInterface;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Audit expert 2026-08-15 (issue #2614) : fail-closed — sans secret
 * configuré, un webhook Stripe ne doit JAMAIS être accepté.
 */
class StripeServiceTest extends TestCase
{
    public function test_verify_webhook_signature_fails_closed_without_secret(): void
    {
        config()->set('services.stripe.webhook_secret', '');

        $service = new StripeService;

        $this->assertNull($service->verifyWebhookSignature(
            '{"type":"checkout.session.completed","data":{}}',
            't=123,v1=abc',
        ));
    }

    public function test_verify_webhook_signature_accepts_valid_signature(): void
    {
        $secret = 'whsec_test_secret';
        config()->set('services.stripe.webhook_secret', $secret);

        $service = new StripeService;

        $payload = '{"type":"checkout.session.completed","data":{"id":"cs_test"}}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        $result = $service->verifyWebhookSignature(
            $payload,
            't='.$timestamp.',v1='.$signature,
        );

        $this->assertIsArray($result);
        $this->assertSame('checkout.session.completed', $result['type']);
    }

    public function test_verify_webhook_signature_rejects_malformed_signature_header(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_test_secret');

        $service = new StripeService;

        $this->assertNull($service->verifyWebhookSignature(
            '{"type":"checkout.session.completed"}',
            'malformed-header',
        ));
    }

    public function test_verify_webhook_signature_rejects_invalid_signature(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_test_secret');

        $service = new StripeService;

        $this->assertNull($service->verifyWebhookSignature(
            '{"type":"checkout.session.completed"}',
            't='.time().',v1=forged-signature',
        ));
    }

    public function test_checkout_uses_the_price_for_the_selected_billing_period(): void
    {
        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_interval',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_interval',
            ]),
        ]);

        $config = $this->createMock(PaymentGatewayConfigProviderInterface::class);
        $config->method('resolve')->with('stripe')->willReturn([
            'secret_key' => 'sk_test_checkout',
            'price_pilot_monthly' => 'price_pilot_month',
            'price_pilot_annual' => 'price_pilot_year',
        ]);

        $company = new Company;
        $company->forceFill(['id' => 42, 'email' => 'billing@example.test', 'name' => 'Example']);

        $service = new StripeService($config);
        $session = $service->createCheckoutSession(
            $company,
            'pilot',
            'https://example.test/success?lang=fr&plan=pilot&billing=annual',
            'https://example.test/cancel',
            'annual',
        );

        $this->assertSame('cs_test_interval', $session['session_id']);
        Http::assertSent(fn ($request): bool => $request['line_items[0][price]'] === 'price_pilot_year'
            && $request['metadata[billing_period]'] === 'annual'
            && $request['subscription_data[metadata][billing_period]'] === 'annual'
            && $request['success_url'] === 'https://example.test/success?lang=fr&plan=pilot&billing=annual&session_id={CHECKOUT_SESSION_ID}'
        );
    }

    public function test_checkout_rejects_annual_billing_when_no_annual_price_is_configured(): void
    {
        $config = $this->createMock(PaymentGatewayConfigProviderInterface::class);
        $config->method('resolve')->with('stripe')->willReturn([
            'secret_key' => 'sk_test_checkout',
            'price_pilot_monthly' => 'price_pilot_month',
            'price_pilot_annual' => '',
        ]);

        $company = new Company;
        $company->forceFill(['id' => 42, 'email' => 'billing@example.test', 'name' => 'Example']);

        $this->expectException(InvalidArgumentException::class);
        (new StripeService($config))->createCheckoutSession(
            $company,
            'pilot',
            'https://example.test/success',
            'https://example.test/cancel',
            'annual',
        );
    }
}
