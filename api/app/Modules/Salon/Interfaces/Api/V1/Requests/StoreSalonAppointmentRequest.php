<?php

declare(strict_types=1);

namespace App\Modules\Salon\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Creation d'un rendez-vous depuis le tableau de bord (SALON-001).
 */
class StoreSalonAppointmentRequest extends FormRequest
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
            'service_id' => ['required', 'integer'],
            'staff_id' => ['required', 'integer'],
            'start_at' => ['required', 'date'],
            'client_name' => ['required', 'string', 'max:160'],
            'client_phone' => ['nullable', 'string', 'max:40'],
            'client_email' => ['nullable', 'email', 'max:160'],
            'client_user_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
