<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventTicketType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'un type de billet (#10285).
 *
 * @mixin EventTicketType
 */
final class TicketTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventTicketType $type */
        $type = $this->resource;

        return [
            'id' => $type->id,
            'name' => $type->name,
            'description' => $type->description,
            'price_minor' => $type->price_minor,
            'price' => $type->price_minor / 100,
            'currency' => $type->currency,
            'quota' => $type->quota,
            'sold_count' => $type->sold_count,
            'remaining' => $type->remaining(),
            'min_per_order' => $type->min_per_order,
            'max_per_order' => $type->max_per_order,
            'sales_start_at' => $type->sales_start_at?->toIso8601String(),
            'sales_end_at' => $type->sales_end_at?->toIso8601String(),
            'is_active' => (bool) $type->is_active,
            'is_on_sale' => $type->isOnSale(),
            'is_free' => $type->isFree(),
            'position' => $type->position,
        ];
    }
}
