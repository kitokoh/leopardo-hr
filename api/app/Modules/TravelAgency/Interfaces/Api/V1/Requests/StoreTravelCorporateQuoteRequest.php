<?php

declare(strict_types=1);

namespace App\Modules\TravelAgency\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;

class StoreTravelCorporateQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof Employee && $actor->hasManagerRole('principal', 'rh');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'corporate_account_id' => ['required', 'integer', 'exists:travel_corporate_accounts,id'],
            'trip_id' => ['required', 'integer', 'exists:travel_trips,id'],
            'class_id' => ['required', 'integer', 'exists:travel_classes,id'],
            'passengers_count' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
