<?php

declare(strict_types=1);

namespace App\Modules\Production\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Demande de commande deposee depuis l'espace grand public (BC-42, #10053).
 *
 * ## Pourquoi `customer_name` est obligatoire ici et pas cote collaborateur
 *
 * Un collaborateur qui prend une commande au comptoir connait le client ;
 * l'espace public, lui, doit pouvoir rappeler la personne qui a commande.
 * Sans nom, la demande est inexploitable.
 *
 * ## `delivery_type`
 *
 * C'est ce qui distingue une livraison de nourriture d'un colis B2B ou d'une
 * commande B2C. La liste est fermee : un type inconnu ne saurait pas etre
 * livre (aucune specificite de manutention).
 */
class PublicOrderRequestRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:190'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'delivery_address' => ['nullable', 'string', 'max:2000'],
            'delivery_city' => ['nullable', 'string', 'max:120'],
            'delivery_type' => ['nullable', 'string', 'in:parcel,order,food,grocery,medication,document'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Honeypot : doit rester ACCEPTE par la validation, sinon un robot
            // qui le remplit recevrait 422 et apprendrait la regle. Le
            // controleur repond 201 sans rien creer.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }
}
