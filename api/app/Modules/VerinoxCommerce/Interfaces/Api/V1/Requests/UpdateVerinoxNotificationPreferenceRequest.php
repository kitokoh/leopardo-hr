<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateVerinoxNotificationPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'support_email_enabled' => ['required_without:support_whatsapp_enabled', 'boolean'],
            'support_whatsapp_enabled' => ['required_without:support_email_enabled', 'boolean'],
        ];
    }
}
