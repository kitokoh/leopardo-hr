<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;
use UnexpectedValueException;

/** Validated input for the platform-owned Verinox SaaS offer settings. */
final class UpdatePlatformVerinoxCommercialSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route applies platform.permission:settings.manage.
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'seller_legal_name' => ['nullable', 'string', 'min:2', 'max:200'],
            'seller_country_code' => ['nullable', 'string', 'size:2', 'regex:/^[A-Z]{2}$/'],
            // TRY prices are entered as kuruş. Checkout remains hard-disabled.
            'annual_price_minor' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'tax_policy_confirmed' => ['required', 'boolean'],
        ];
    }

    /**
     * Return the validated payload with concrete scalar types for the domain repository.
     *
     * @return array{seller_legal_name: string|null, seller_country_code: string|null, annual_price_minor: int|null, tax_policy_confirmed: bool}
     */
    public function settingsData(): array
    {
        $validated = $this->validated();

        return [
            'seller_legal_name' => $this->nullableString($validated['seller_legal_name'] ?? null, 'seller_legal_name'),
            'seller_country_code' => $this->nullableString($validated['seller_country_code'] ?? null, 'seller_country_code'),
            'annual_price_minor' => $this->nullableInteger($validated['annual_price_minor'] ?? null, 'annual_price_minor'),
            'tax_policy_confirmed' => filter_var($validated['tax_policy_confirmed'], FILTER_VALIDATE_BOOL),
        ];
    }

    private function nullableString(mixed $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException("Validated {$field} must be a string or null.");
        }

        return $value;
    }

    private function nullableInteger(mixed $value, string $field): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return (int) $value;
        }

        throw new UnexpectedValueException("Validated {$field} must be an integer or null.");
    }
}
