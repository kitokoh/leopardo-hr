<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use App\Modules\Events\Domain\Enums\BudgetCategory;
use App\Modules\Events\Domain\Enums\VendorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un prestataire (#10289).
 */
final class StoreVendorRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:190'],
            'category' => ['nullable', Rule::enum(BudgetCategory::class)],
            'contact_name' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'amount_minor' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', Rule::enum(VendorStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
