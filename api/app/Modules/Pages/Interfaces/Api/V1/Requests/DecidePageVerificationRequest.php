<?php

declare(strict_types=1);

namespace App\Modules\Pages\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class DecidePageVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approve,reject,dispute,revoke'],
            'reason' => ['required', 'string', 'max:80'],
        ];
    }
}
