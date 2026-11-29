<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Declaration d'un collaborateur comme producteur (BC-42, #10057).
 *
 * `workshop_id` est optionnel : un collaborateur peut se declarer producteur
 * sans atelier (il produira alors hors atelier, ou l'atelier sera rattache
 * plus tard). L'exiger obligerait a creer un atelier bidon.
 */
class DeclareProducerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'workshop_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
