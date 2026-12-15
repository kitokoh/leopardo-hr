<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests;

use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class TriagePlatformVerinoxSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(VerinoxSupportTicket::STATUSES)],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ];
    }
}
