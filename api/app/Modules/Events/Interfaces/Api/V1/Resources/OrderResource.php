<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventTicketOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'une commande (#10285).
 *
 * @mixin EventTicketOrder
 */
final class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventTicketOrder $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'buyer_name' => $order->buyer_name,
            'buyer_email' => $order->buyer_email,
            'buyer_phone' => $order->buyer_phone,
            'total_minor' => $order->total_minor,
            'total' => $order->total_minor / 100,
            'currency' => $order->currency,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_method' => $order->payment_method,
            'notes' => $order->notes,
            'paid_at' => $order->paid_at?->toIso8601String(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'tickets' => TicketResource::collection($this->whenLoaded('tickets')),
            'tickets_count' => $this->whenCounted('tickets'),
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }
}
