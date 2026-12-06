<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'un billet emis (#10285).
 *
 * `qr_payload` est la charge a encoder dans le QR (`code.signature`). Elle
 * n'est servie qu'a l'organisateur : c'est elle qui permet d'imprimer ou de
 * renvoyer le billet.
 *
 * @mixin EventTicket
 */
final class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventTicket $ticket */
        $ticket = $this->resource;

        return [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'qr_payload' => $ticket->qrPayload(),
            'holder_name' => $ticket->holder_name,
            'status' => $ticket->status,
            'ticket_type_id' => $ticket->ticket_type_id,
            'order_id' => $ticket->order_id,
            'checked_in_at' => $ticket->checked_in_at?->toIso8601String(),
        ];
    }
}
