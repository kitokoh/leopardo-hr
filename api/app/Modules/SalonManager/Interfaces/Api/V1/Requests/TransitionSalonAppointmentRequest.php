<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Transition de statut d'un rendez-vous — SALON-001.
 *
 * La liste des statuts est validée ici ; la LÉGALITÉ de la transition
 * (machine à états) est vérifiée par `SalonAppointmentService` → 422
 * SALON_INVALID_TRANSITION.
 */
class TransitionSalonAppointmentRequest extends FormRequest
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
            'status' => ['required', Rule::in(SalonAppointment::STATUSES)],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
