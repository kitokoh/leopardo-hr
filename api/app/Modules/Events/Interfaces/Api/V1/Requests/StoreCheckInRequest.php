<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'un scan a l'entree (#10286).
 *
 * `code` accepte deux formes : le code seul (`BT-XXXXXXXXXX`) saisi a la
 * main, ou la charge QR complete (`BT-XXXXXXXXXX.SIGNATURE`). Le service
 * distingue les deux.
 */
final class StoreCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // RBAC : EventPolicy@checkIn (controleur)
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:80'],
        ];
    }
}
