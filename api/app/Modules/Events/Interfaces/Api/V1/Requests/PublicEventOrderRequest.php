<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Commande publique d'un billet (#10285, surface `/public/events/{slug}`).
 *
 * Le client public ne connait pas l'`id` interne du type de billet : il envoie
 * la `key` servie par la page de l'evenement, resolue dans le perimetre de
 * l'evenement par le controleur. Aucune donnee de tenant n'est acceptee ici.
 */
final class PublicEventOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // surface publique : tenant resolu par le slug (BOS-050)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_type_key' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'buyer_name' => ['required', 'string', 'max:190'],
            'buyer_email' => ['nullable', 'email', 'max:190'],
            'buyer_phone' => ['nullable', 'string', 'max:40'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ];
    }
}
