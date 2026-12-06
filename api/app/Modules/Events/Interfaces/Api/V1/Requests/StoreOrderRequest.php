<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'une commande de billets (#10285).
 *
 * `idempotency_key` est optionnel mais recommande : le client web l'envoie
 * pour qu'un double clic ne cree pas deux commandes.
 */
final class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@manageTickets (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_type_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'buyer_name' => ['required', 'string', 'max:190'],
            'buyer_email' => ['nullable', 'email', 'max:190'],
            'buyer_phone' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['nullable', 'string', 'in:free,manual,online'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Payload valide, type pour `TicketIssuingService::placeOrder()`.
     *
     * @return array{ticket_type_id: int, quantity: int, buyer_name: string, buyer_email?: string|null, buyer_phone?: string|null, payment_method?: string, idempotency_key?: string|null, notes?: string|null}
     */
    public function payload(): array
    {
        /** @var array{ticket_type_id: int, quantity: int, buyer_name: string, buyer_email?: string|null, buyer_phone?: string|null, payment_method?: string, idempotency_key?: string|null, notes?: string|null} $payload */
        $payload = $this->validated();

        return $payload;
    }
}
