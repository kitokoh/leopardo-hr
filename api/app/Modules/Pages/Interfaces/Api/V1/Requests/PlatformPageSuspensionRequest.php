<?php

declare(strict_types=1);

namespace App\Modules\Pages\Interfaces\Api\V1\Requests;

use App\Modules\Pages\Domain\Models\Page;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Motif de suspension validé pour la modération plateforme.
 */
final class PlatformPageSuspensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'in:'.implode(',', Page::SUSPENSION_REASONS)],
        ];
    }
}
