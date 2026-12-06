<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'une ligne de budget (#10289).
 *
 * Les montants sont des entiers de centimes, `min:0` : un budget negatif
 * n'a pas de sens et fausserait tous les totaux.
 */
final class StoreBudgetLineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageBudget (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:190'],
            'category' => ['nullable', Rule::enum(BudgetCategory::class)],
            'planned_minor' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'actual_minor' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'vendor_id' => ['nullable', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
