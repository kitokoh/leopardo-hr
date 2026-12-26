<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\TravelAgency\Domain\Models\TravelCorporateAccount;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTravelCorporateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $account = $this->route('account');

        if ($actor instanceof Employee && $account instanceof TravelCorporateAccount && $account->company_id !== $actor->company_id) {
            return true;
        }

        return $actor instanceof Employee && $actor->hasManagerRole('principal', 'rh');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'credit_limit_minor' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
