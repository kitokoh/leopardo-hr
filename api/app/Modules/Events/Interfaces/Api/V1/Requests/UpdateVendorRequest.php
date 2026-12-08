<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use App\Modules\Events\Domain\Enums\VendorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation de mise a jour d'un prestataire (#10289).
 */
final class UpdateVendorRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:190'],
            'category' => ['sometimes', Rule::enum(BudgetCategory::class)],
            'contact_name' => ['sometimes', 'nullable', 'string', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'amount_minor' => ['sometimes', 'integer', 'min:0', 'max:100000000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'status' => ['sometimes', Rule::enum(VendorStatus::class)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
