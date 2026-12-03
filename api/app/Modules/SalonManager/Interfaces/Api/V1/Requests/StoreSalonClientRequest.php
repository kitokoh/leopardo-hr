<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Interfaces\Api\V1\Requests;

use App\Modules\SalonManager\Domain\Models\SalonClient;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'une fiche client — SALON-001.
 *
 * Un contact (téléphone OU e-mail) est exigé : sans moyen de joindre le
 * client, un rendez-vous manqué ne peut pas être rattrapé. `preferred_staff_id`
 * doit appartenir au tenant.
 */
class StoreSalonClientRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50', 'required_without:email'],
            'email' => ['nullable', 'email', 'max:191', 'required_without:phone'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'preferred_staff_id' => [
                'nullable', 'integer',
                Rule::exists('salon_staff', 'id')->where(
                    fn (Builder $query): Builder => $query->where('company_id', $companyId)
                ),
            ],
            'status' => ['nullable', Rule::in(SalonClient::STATUSES)],
        ];
    }
}
