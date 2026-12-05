<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\GuestRsvpStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de mise a jour d'un invite (#10290).
 */
final class UpdateGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageGuests (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:190'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'group_label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'seats' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'rsvp_status' => ['sometimes', Rule::enum(GuestRsvpStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
