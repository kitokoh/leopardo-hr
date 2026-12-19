<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Mise a jour des reglages du salon (SALON-001).
 */
class UpdateSalonSettingsRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'timezone' => ['nullable', 'string', 'timezone', 'max:64'],
            'currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'cover_image_url' => ['nullable', 'url', 'max:500'],
        ];
    }
}
