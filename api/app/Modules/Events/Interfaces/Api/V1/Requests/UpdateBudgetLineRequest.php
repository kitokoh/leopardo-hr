<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de mise a jour d'une ligne de budget (#10289).
 */
final class UpdateBudgetLineRequest extends FormRequest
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
            'label' => ['sometimes', 'string', 'max:190'],
            'category' => ['sometimes', Rule::enum(BudgetCategory::class)],
            'planned_minor' => ['sometimes', 'integer', 'min:0', 'max:100000000000'],
            'actual_minor' => ['sometimes', 'integer', 'min:0', 'max:100000000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'vendor_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
