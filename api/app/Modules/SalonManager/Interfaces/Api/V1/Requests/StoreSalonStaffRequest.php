<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonStaff;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création / mise à jour d'un collaborateur — SALON-001.
 *
 * `employee_id` doit appartenir au MÊME tenant (exists scopé `company_id` →
 * 422, aucune fuite cross-tenant). Il reste facultatif : un salon peut
 * planifier un prestataire sans compte applicatif.
 */
class StoreSalonStaffRequest extends FormRequest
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
        $companyId = $this->user()?->getAttribute('company_id');

        return [
            'display_name' => ['required', 'string', 'max:191'],
            'role' => ['required', Rule::in(SalonStaff::ROLES)],
            'employee_id' => [
                'nullable', 'integer',
                Rule::exists('employees', 'id')->where(
                    fn (Builder $query): Builder => $query->where('company_id', $companyId)
                ),
            ],
            'color' => ['nullable', 'string', 'max:9'],
            'phone' => ['nullable', 'string', 'max:50'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
