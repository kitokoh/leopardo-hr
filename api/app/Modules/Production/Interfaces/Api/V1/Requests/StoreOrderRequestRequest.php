<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisie d'une demande de commande par un collaborateur (BC-42, #10053).
 *
 * ## Les bornes de quantite
 *
 * `max:100000` n'est pas une regle metier, c'est un garde-fou anti-abus :
 * une quantite absurde (10^9) ferait exploser le calcul de besoins matiere
 * et le stock. La vraie limite metier est celle de l'atelier, qui refusera
 * de decouper ; on ne la code pas ici parce qu'elle change par produit.
 *
 * ## `product_label` obligatoire, `product_id` optionnel
 *
 * Un atelier peut fabriquer un bien qui n'est pas encore au catalogue
 * (prototype, commande speciale). Exiger `product_id` obligerait a creer
 * une fiche produit bidon pour chaque prototype — et polluerait le
 * catalogue. Le libelle suffit a decouper ; l'identifiant sert au lien
 * stock quand il existe.
 */
class StoreOrderRequestRequest extends FormRequest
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
            'product_id' => ['nullable', 'integer', 'min:1'],
            'product_label' => ['required', 'string', 'max:190'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'customer_name' => ['nullable', 'string', 'max:190'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'delivery_address' => ['nullable', 'string', 'max:2000'],
            'delivery_city' => ['nullable', 'string', 'max:120'],
            'delivery_type' => ['nullable', 'string', 'in:parcel,order,food,grocery,medication,document'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
