<?php

declare(strict_types=1);

namespace App\Modules\Trade\Interfaces\Api\V1\Requests;

use App\Modules\Trade\Domain\Enums\TradeShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Transition de statut d'une expedition — BC-36 TRADE, TRADE-004/#8479.
 *
 * Meme separation que pour les commandes : un statut INCONNU est un 422 de
 * validation, un saut INTERDIT est un 422 metier `INVALID_STATUS_TRANSITION`.
 * Les confondre rendrait l'ecran incapable de dire laquelle des deux causes
 * s'applique.
 */
final class ShipmentTransitionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(TradeShipmentStatus::values())],
        ];
    }
}
