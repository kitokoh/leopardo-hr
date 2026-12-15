<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreVerinoxCustomerSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'category' => ['required', 'string', Rule::in(VerinoxSupportTicket::CATEGORIES)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }
}
