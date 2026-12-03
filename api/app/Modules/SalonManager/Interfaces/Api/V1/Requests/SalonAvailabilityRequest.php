<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Créneaux réservables d'une journée pour une prestation (SALON-001, #10125).
 *
 * Décision du dépôt (#9699 / #9706) : `FormRequest` partout, jamais
 * `$request->validate([...])` en ligne dans un contrôleur — la garde
 * `check-form-request-guard.py`, qui alimente `Module Structure Validator`
 * (check requis), refuse toute nouvelle validation en ligne.
 *
 * Le même jeu de règles sert à l'agenda interne
 * (`SalonAppointmentController::availability`) et à la réservation publique
 * (`SalonPublicController::availability`) : une seule classe pour les deux
 * évite que les deux surfaces divergent.
 */
final class SalonAvailabilityRequest extends FormRequest
{
    /**
     * Aucune permission propre : l'autorisation reste portée par la policy du
     * contrôleur (agenda interne) ou par la vitrine publique opt-in (aucun
     * compte requis). On ne duplique donc pas `authorize()` ici.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'staff_id' => ['nullable', 'integer'],
        ];
    }
}
