<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonAppointment;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'un rendez-vous au comptoir — SALON-001.
 *
 * `client_id`, `staff_id` et `service_id` doivent appartenir au tenant de
 * l'acteur (exists scopé `company_id` → 422, aucune fuite cross-tenant).
 * `ends_at` est CALCULÉ par le serveur à partir de la durée de la prestation :
 * le laisser au client permettrait de créer un rendez-vous de 3 minutes sur
 * une coloration de 2 heures.
 */
class StoreSalonAppointmentRequest extends FormRequest
{
    /**
     * L'autorisation passe AVANT la validation.
     *
     * Un collaborateur qui n'a pas le droit de créer un rendez-vous doit
     * recevoir 403, pas 422 : sinon un corps vide lui renvoie les règles de
     * validation d'une action qu'il n'a pas le droit d'exercer, et le refus
     * RBAC devient invisible côté client.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SalonAppointment::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->getAttribute('company_id');

        $scoped = static fn (string $table) => Rule::exists($table, 'id')->where(
            fn (Builder $query): Builder => $query->where('company_id', $companyId)
        );

        return [
            'client_id' => ['required', 'integer', $scoped('salon_clients')],
            'staff_id' => ['required', 'integer', $scoped('salon_staff')],
            'service_id' => ['required', 'integer', $scoped('salon_services')],
            'starts_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
