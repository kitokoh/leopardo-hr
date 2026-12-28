<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Infrastructure\Settings\VerinoxCommercialSettingsRepository;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdatePlatformVerinoxCommercialSettingsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** MFA-protected platform setup for the Verinox hosted SaaS offer. */
final class PlatformVerinoxCommercialSettingsController extends Controller
{
    public function __construct(private readonly VerinoxCommercialSettingsRepository $settings) {}

    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->settings->show()]);
    }

    public function update(UpdatePlatformVerinoxCommercialSettingsRequest $request): JsonResponse
    {
        $validated = $request->settingsData();

        try {
            $result = $this->settings->put([
                'seller_legal_name' => $validated['seller_legal_name'] ?? null,
                'seller_country_code' => $validated['seller_country_code'] ?? null,
                'annual_price_minor' => $validated['annual_price_minor'],
                'selected_gateway' => 'iyzico',
                'tax_policy_confirmed' => $validated['tax_policy_confirmed'],
            ], $this->actorId($request));
        } catch (\RuntimeException $exception) {
            if ($exception->getMessage() === 'PLATFORM_SETTINGS_TABLE_MISSING') {
                return response()->json(['error' => 'SETTINGS_UNAVAILABLE'], 503);
            }

            throw $exception;
        }

        return response()->json(['data' => [
            'changed' => $result['changed'],
            'previous' => $result['previous'],
            'current' => $result['current'],
        ]]);
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getKey();

        return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
    }
}
