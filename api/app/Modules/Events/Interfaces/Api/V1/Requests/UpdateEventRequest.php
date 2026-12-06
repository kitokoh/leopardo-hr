<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketingMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de mise a jour d'un evenement (#10284).
 *
 * Tous les champs sont `sometimes` : un PATCH ne doit pas exiger de
 * renvoyer l'objet entier. Le statut reste hors de portee (routes dediees).
 */
final class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@update (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:190'],
            'type' => ['sometimes', Rule::enum(EventType::class)],
            'ticketing_mode' => ['sometimes', Rule::enum(TicketingMode::class)],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'program' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'venue_name' => ['sometimes', 'nullable', 'string', 'max:190'],
            'venue_address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'cover_image_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'contact_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'rsvp_public' => ['sometimes', 'boolean'],
        ];
    }
}
