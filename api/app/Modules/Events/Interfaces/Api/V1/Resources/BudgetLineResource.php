<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventBudgetLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'une ligne de budget (#10289).
 *
 * @mixin EventBudgetLine
 */
final class BudgetLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventBudgetLine $line */
        $line = $this->resource;

        return [
            'id' => $line->id,
            'label' => $line->label,
            'category' => $line->category->value,
            'category_label' => $line->category->label(),
            'planned_minor' => $line->planned_minor,
            'actual_minor' => $line->actual_minor,
            'variance_minor' => $line->varianceMinor(),
            'currency' => $line->currency,
            'vendor_id' => $line->vendor_id,
            'notes' => $line->notes,
        ];
    }
}
