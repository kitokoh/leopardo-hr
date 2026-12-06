<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketingMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de creation d'un evenement (#10284).
 *
 * `status`, `slug`, `published_at` et `archived_at` ne sont PAS
 * mass-assignables : le cycle de vie passe par les routes dediees
 * (`/publish`, `/unpublish`, `/archive`), sinon un client pourrait publier
 * un evenement sans date ni billet en ecrivant `status: published`.
 */
final class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@create (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'type' => ['nullable', Rule::enum(EventType::class)],
            'ticketing_mode' => ['nullable', Rule::enum(TicketingMode::class)],
            'description' => ['nullable', 'string', 'max:20000'],
            'program' => ['nullable', 'string', 'max:20000'],
            'venue_name' => ['nullable', 'string', 'max:190'],
            'venue_address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'cover_image_path' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'rsvp_public' => ['nullable', 'boolean'],
        ];
    }
}
