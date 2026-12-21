<?php

declare(strict_types=1);

namespace App\Core\Auth\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePlatformIdentityProviderSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route applies platform.auth and platform.permission middleware.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array:google_web_client_id,google_android_client_id,google_ios_client_id,google_ios_reversed_client_id,microsoft_client_id,microsoft_tenant_id,microsoft_web_redirect_uri,microsoft_android_redirect_uri,microsoft_android_signature_hash,microsoft_ios_redirect_uri'],
            'settings.google_web_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_android_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_ios_client_id' => ['nullable', 'string', 'max:255'],
            'settings.google_ios_reversed_client_id' => ['nullable', 'string', 'max:255'],
            'settings.microsoft_client_id' => ['nullable', 'string', 'max:255'],
            'settings.microsoft_tenant_id' => ['nullable', 'uuid'],
            'settings.microsoft_web_redirect_uri' => ['nullable', 'string', 'max:500'],
            'settings.microsoft_android_redirect_uri' => ['nullable', 'string', 'max:500'],
            'settings.microsoft_android_signature_hash' => ['nullable', 'string', 'max:128'],
            'settings.microsoft_ios_redirect_uri' => ['nullable', 'string', 'max:500'],
        ];
    }
}
