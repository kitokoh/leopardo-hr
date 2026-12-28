<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Infrastructure\Settings;

use App\Core\Auth\Domain\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Platform-owned Verinox SaaS offer setup; never tenant billing settings. */
final class VerinoxCommercialSettingsRepository
{
    public const KEY = 'verinox.commercial_offer';

    /** @var array{seller_legal_name: string|null, seller_country_code: string|null, annual_price_minor: int|null, selected_gateway: string|null, tax_policy_confirmed: bool} */
    private const DEFAULT_OFFER = [
        // Current official Verinox commercial disclosure: this is the
        // published business title and country, not tax approval for SaaS.
        'seller_legal_name' => 'Atacan Cengiz - Verinox Bilişim Hizmetleri',
        'seller_country_code' => 'TR',
        'annual_price_minor' => null,
        // The current Verinox public checkout advertises iyzico. The
        // subscription adapter is not implemented, so selecting this never
        // opens checkout.
        'selected_gateway' => 'iyzico',
        'tax_policy_confirmed' => false,
    ];

    /** @return array<string, mixed> */
    public function show(): array
    {
        $available = Schema::hasTable('public.platform_settings');
        $offer = $this->readOffer();
        $missing = [];
        if ($offer['seller_legal_name'] === null) {
            $missing[] = 'seller_legal_name';
        }
        if ($offer['seller_country_code'] === null) {
            $missing[] = 'seller_country_code';
        }
        if ($offer['annual_price_minor'] === null) {
            $missing[] = 'annual_price_minor';
        }
        if (! $offer['tax_policy_confirmed']) {
            $missing[] = 'tax_policy_confirmation';
        }

        return [
            'settings_available' => $available,
            'policy' => [
                'free_months' => 12,
                'renewal_interval_months' => 12,
                'renewal_requires_customer_consent' => true,
                'automatic_charge' => false,
                'hosted_lifetime_available' => false,
                'currency' => 'TRY',
            ],
            'offer' => $offer,
            'commercial_setup_complete' => $missing === [],
            'missing_fields' => $missing,
            // This configuration page does not activate commerce. Checkout is
            // held closed until #10666 and sandbox/webhook evidence are shipped.
            'checkout_enabled' => false,
            'checkout_blocker' => 'checkout_integration_not_delivered',
        ];
    }

    /**
     * @param  array{seller_legal_name: string|null, seller_country_code: string|null, annual_price_minor: int|null, selected_gateway: string|null, tax_policy_confirmed: bool}  $input
     * @return array{changed: bool, previous: array<string, mixed>, current: array<string, mixed>}
     */
    public function put(array $input, ?int $actorId): array
    {
        $previous = $this->readOffer();
        $current = [
            'seller_legal_name' => $input['seller_legal_name'] !== null && trim($input['seller_legal_name']) !== ''
                ? trim($input['seller_legal_name']) : null,
            'seller_country_code' => $input['seller_country_code'] !== null && trim($input['seller_country_code']) !== ''
                ? strtoupper(trim($input['seller_country_code'])) : null,
            'annual_price_minor' => $input['annual_price_minor'],
            'selected_gateway' => $input['selected_gateway'],
            'tax_policy_confirmed' => $input['tax_policy_confirmed'],
        ];

        if ($current === $previous) {
            return ['changed' => false, 'previous' => $previous, 'current' => $current];
        }

        if (! Schema::hasTable('public.platform_settings')) {
            throw new \RuntimeException('PLATFORM_SETTINGS_TABLE_MISSING');
        }

        DB::table('public.platform_settings')->upsert([[
            'key' => self::KEY,
            'value' => json_encode($current, JSON_THROW_ON_ERROR),
            'description' => 'Préparation de l’offre SaaS Verinox; ne publie ni n’active le checkout.',
            'updated_by' => $actorId,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['key'], ['value', 'description', 'updated_by', 'updated_at']);

        AuditLog::query()->create([
            'company_id' => null,
            'user_id' => null,
            'action' => 'verinox.commercial_settings.updated',
            'module' => 'verinox',
            'auditable_type' => self::class,
            'auditable_id' => null,
            'old_values' => $previous,
            'new_values' => $current,
            'metadata' => ['setting_key' => self::KEY, 'actor_super_admin_id' => $actorId],
        ]);

        return ['changed' => true, 'previous' => $previous, 'current' => $current];
    }

    /** @return array{seller_legal_name: string|null, seller_country_code: string|null, annual_price_minor: int|null, selected_gateway: string|null, tax_policy_confirmed: bool} */
    private function readOffer(): array
    {
        try {
            if (! Schema::hasTable('public.platform_settings')) {
                return self::DEFAULT_OFFER;
            }
            $raw = DB::table('public.platform_settings')->where('key', self::KEY)->value('value');
            if (is_string($raw)) {
                $raw = json_decode($raw, true);
            }
            if (! is_array($raw)) {
                return self::DEFAULT_OFFER;
            }

            return [
                'seller_legal_name' => is_string($raw['seller_legal_name'] ?? null) && trim($raw['seller_legal_name']) !== '' ? trim($raw['seller_legal_name']) : null,
                'seller_country_code' => is_string($raw['seller_country_code'] ?? null) && preg_match('/^[A-Z]{2}$/', $raw['seller_country_code']) === 1 ? $raw['seller_country_code'] : null,
                'annual_price_minor' => is_int($raw['annual_price_minor'] ?? null) && $raw['annual_price_minor'] > 0 ? $raw['annual_price_minor'] : null,
                'selected_gateway' => ($raw['selected_gateway'] ?? null) === 'iyzico' ? 'iyzico' : self::DEFAULT_OFFER['selected_gateway'],
                'tax_policy_confirmed' => ($raw['tax_policy_confirmed'] ?? false) === true,
            ];
        } catch (\Throwable) {
            return self::DEFAULT_OFFER;
        }
    }
}
