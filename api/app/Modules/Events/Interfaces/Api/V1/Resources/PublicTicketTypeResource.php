<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventTicketType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DTO PUBLIC d'un type de billet (#10287).
 *
 * Pas d'`id` : le client public commande par `ticket_type_key`, un index
 * stable dans la liste servie. Exposer l'id interne permettrait de sonder
 * les types d'autres evenements du meme tenant.
 *
 * @mixin EventTicketType
 */
final class PublicTicketTypeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventTicketType $type */
        $type = $this->resource;

        return [
            'key' => $type->id,
            'name' => $type->name,
            'description' => $type->description,
            'price_minor' => $type->price_minor,
            'price' => $type->price_minor / 100,
            'currency' => $type->currency,
            'remaining' => $type->remaining(),
            'min_per_order' => $type->min_per_order,
            'max_per_order' => $type->max_per_order,
            'is_free' => $type->isFree(),
            'is_on_sale' => $type->isOnSale(),
        ];
    }
}
