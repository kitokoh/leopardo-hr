<?php

declare(strict_types=1);

namespace App\Modules\Production\Application\Actions;

use App\Modules\Production\Domain\Enums\OrderRequestSource;
use App\Modules\Production\Domain\Exceptions\ProductionException;
use App\Modules\Production\Domain\Models\ProductionOrderRequest;
use App\Modules\Production\Domain\Support\ProductionReference;
use App\Modules\Production\Domain\Support\TransactionRunner;

/**
 * Enregistre une demande de commande sur mesure (BC-42, issue #10053).
 *
 * ## Les deux canaux, et pourquoi ils ne se melangent pas
 *
 * `public_space` : non authentifie. La demande est creee en `received` et
 * NE PEUT PAS ouvrir de production — sinon n'importe qui remplirait
 * l'atelier. Le decoupage reste une decision interne.
 *
 * `staff` : collaborateur authentifie et habilite. Il peut enchainer
 * directement sur le decoupage (l'appelant le fait apres cette action).
 *
 * ## Idempotence
 *
 * Un rejeu reseau (mobile en zone blanche, double clic, retry HTTP) ne doit
 * pas creer deux demandes. La cle est fournie par le client ; si elle est
 * absente, on en genere une — mais alors l'idempotence ne protege que
 * contre un rejeu qui REUTILISE la meme requete, ce qui est le cas normal
 * d'un retry HTTP.
 *
 * La contrainte d'unicite est en base (`company_id, idempotency_key`) :
 * deux requetes concurrentes ne peuvent pas passer toutes les deux, meme
 * si elles arrivent au meme instant.
 */
final class CreateOrderRequestAction
{
    public function __construct(
        private readonly TransactionRunner $transactions,
    ) {}

    /**
     * @param  array{product_id?: int|null, product_label: string, quantity: float, customer_name?: string|null, customer_phone?: string|null, customer_email?: string|null, delivery_address?: string|null, delivery_city?: string|null, delivery_type?: string|null, notes?: string|null}  $payload
     */
    public function execute(OrderRequestSource $source, array $payload, ?string $idempotencyKey = null, ?int $createdBy = null): ProductionOrderRequest
    {
        $quantity = (float) $payload['quantity'];

        if ($quantity <= 0) {
            throw ProductionException::invalidQuantity('la quantite doit etre strictement positive.');
        }

        $key = $idempotencyKey !== null && $idempotencyKey !== ''
            ? $idempotencyKey
            : 'auto-'.bin2hex(random_bytes(16));

        return $this->transactions->run(function () use ($source, $payload, $key, $createdBy, $quantity): ProductionOrderRequest {
            $existing = ProductionOrderRequest::query()
                ->where('idempotency_key', $key)
                ->first();

            if ($existing instanceof ProductionOrderRequest) {
                return $existing;
            }

            $request = new ProductionOrderRequest([
                'reference' => ProductionReference::make(ProductionReference::PREFIX_ORDER_REQUEST),
                'source' => $source,
                'product_id' => $payload['product_id'] ?? null,
                'product_label' => (string) $payload['product_label'],
                'quantity' => $quantity,
                'customer_name' => $payload['customer_name'] ?? null,
                'customer_phone' => $payload['customer_phone'] ?? null,
                'customer_email' => $payload['customer_email'] ?? null,
                'delivery_address' => $payload['delivery_address'] ?? null,
                'delivery_city' => $payload['delivery_city'] ?? null,
                'delivery_type' => $payload['delivery_type'] ?? 'order',
                'notes' => $payload['notes'] ?? null,
                'status' => ProductionOrderRequest::STATUS_RECEIVED,
                'idempotency_key' => $key,
                'created_by' => $createdBy,
            ]);

            $request->save();

            return $request;
        });
    }
}
