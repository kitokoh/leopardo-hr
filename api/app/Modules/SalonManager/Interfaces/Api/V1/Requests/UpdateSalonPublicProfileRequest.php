<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Publication de la vitrine — SALON-001.
 *
 * `public_slug` est l'adresse publique du salon : minuscules, chiffres et
 * tirets uniquement (même forme que les autres verticales). L'unicité est
 * GLOBALE (un slug public est une adresse, pas une clé de tenant).
 */
class UpdateSalonPublicProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'booking_enabled' => ['sometimes', 'boolean'],
            'public_slug' => [
                'sometimes', 'nullable', 'string', 'max:120',
                'regex:/^[a-z0-9][a-z0-9\-]{1,118}[a-z0-9]$/',
                'unique:salon_public_profiles,public_slug,'.($this->route('profile') ?? 'NULL').',id',
            ],
            'public_name' => ['sometimes', 'nullable', 'string', 'max:191'],
            'public_city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'public_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'public_phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'public_description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'lead_time_minutes' => ['sometimes', 'integer', 'min:0', 'max:10080'],
            'max_days_ahead' => ['sometimes', 'integer', 'min:1', 'max:365'],
        ];
    }
}
