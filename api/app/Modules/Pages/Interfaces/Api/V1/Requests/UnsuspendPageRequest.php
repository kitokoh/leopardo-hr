<?php

declare(strict_types=1);

namespace App\Modules\Pages\Interfaces\Api\V1\Requests;

use App\Modules\Pages\Domain\Models\PageVerificationRequest;
use Illuminate\Foundation\Http\FormRequest;

final class UnsuspendPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'in:'.implode(',', PageVerificationRequest::DECISION_REASONS)],
        ];
    }
}
