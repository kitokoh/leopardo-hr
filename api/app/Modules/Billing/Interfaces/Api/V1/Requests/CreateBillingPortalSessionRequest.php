<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;

final class CreateBillingPortalSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof Employee && $actor->isManager();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'return_url' => ['required', 'url', 'max:500'],
        ];
    }
}
