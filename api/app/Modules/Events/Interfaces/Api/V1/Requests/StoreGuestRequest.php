<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\GuestRsvpStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de creation d'un invite (#10290).
 *
 * `rsvp_token` et `responded_at` ne sont pas acceptes : le jeton est genere
 * par le serveur, la date de reponse est posee par la reponse elle-meme.
 */
final class StoreGuestRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'group_label' => ['nullable', 'string', 'max:120'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:50'],
            'rsvp_status' => ['nullable', Rule::enum(GuestRsvpStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
