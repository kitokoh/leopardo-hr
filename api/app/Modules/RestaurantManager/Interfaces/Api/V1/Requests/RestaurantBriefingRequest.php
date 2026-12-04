<?php

declare(strict_types=1);

namespace App\Modules\RestaurantManager\Interfaces\Api\V1\Requests;

use App\Core\Auth\Domain\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;

/**
 * #10167 — filtres du briefing du jour.
 *
 * La permission `restaurant.reports` est vérifiée dans `authorize()` (décision
 * du dépôt : FormRequest partout, permission dans authorize()).
 */
class RestaurantBriefingRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Employee|null $actor */
        $actor = $this->user();

        return $actor instanceof Employee && $actor->can('restaurant.reports');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer'],
        ];
    }
}
