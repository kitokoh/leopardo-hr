<?php

declare(strict_types=1);

namespace App\Modules\Trade\Interfaces\Api\V1\Requests;

use App\Modules\Trade\Domain\Enums\TradeTransportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation d'une expedition — BC-36 TRADE, TRADE-004/#8479.
 *
 * `mode` est valide contre l'enum : un mode invente est un 422 de validation.
 * `tracking_reference` est libre et FACULTATIF : c'est une donnee SAISIE, pas
 * une valeur deduite d'un service de suivi (aucun n'est souscrit). L'exiger
 * obligerait l'utilisateur a inventer un numero, ce qui est pire que son
 * absence.
 */
final class ShipmentStoreRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', Rule::in(TradeTransportMode::values())],
            'carrier_name' => ['nullable', 'string', 'max:200'],
            'tracking_reference' => ['nullable', 'string', 'max:120'],
            'origin' => ['nullable', 'string', 'max:200'],
            'destination' => ['nullable', 'string', 'max:200'],
            'eta' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
