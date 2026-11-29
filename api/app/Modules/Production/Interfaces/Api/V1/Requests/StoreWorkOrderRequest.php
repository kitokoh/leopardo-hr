<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Decoupage d'une demande en ordre de production (BC-42, #10054).
 *
 * ## La nomenclature est fournie, pas deduite
 *
 * `bill_of_materials` est la liste des matieres necessaires pour UNE unite.
 * Le module n'a pas de referentiel de nomenclature par produit (choix
 * assume, voir `MaterialRequirementPlanner`) : le collaborateur qui decoupe
 * declare ce qu'il faut. C'est honnete — un referentiel vide aurait affiche
 * « 0 matiere » pour tout.
 *
 * `quantity_per_unit` est par unite : le planificateur multiplie par la
 * quantite commandee. Faire saisir la quantite TOTALE ici obligerait le
 * client a refaire la multiplication, et deux clients la feraient
 * differemment.
 */
class StoreWorkOrderRequest extends FormRequest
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
            'due_at' => ['nullable', 'date'],
            'bill_of_materials' => ['nullable', 'array', 'max:100'],
            'bill_of_materials.*.label' => ['required_with:bill_of_materials', 'string', 'max:190'],
            'bill_of_materials.*.sku' => ['nullable', 'string', 'max:80'],
            'bill_of_materials.*.quantity_per_unit' => ['required_with:bill_of_materials', 'numeric', 'gt:0'],
            'bill_of_materials.*.unit' => ['nullable', 'string', 'max:20'],
            'bill_of_materials.*.available' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
