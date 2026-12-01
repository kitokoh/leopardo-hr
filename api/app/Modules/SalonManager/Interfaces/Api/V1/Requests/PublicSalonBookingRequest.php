<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Réservation en ligne (public, sans compte) — SALON-001.
 *
 * Un contact est exigé (téléphone ou e-mail) : c'est le seul moyen pour le
 * salon de confirmer ou de prévenir d'un imprévu. `starts_at` est revalidé
 * contre les disponibilités réelles côté service — la validation de forme ne
 * garantit rien.
 */
class PublicSalonBookingRequest extends FormRequest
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
            'staff_id' => ['nullable', 'integer'],
            'starts_at' => ['required', 'date', 'after:now'],
            'full_name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:191', 'required_without:phone'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
