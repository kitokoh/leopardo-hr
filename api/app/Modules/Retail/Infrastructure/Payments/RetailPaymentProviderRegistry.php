<?php

declare(strict_types=1);

namespace App\Modules\Retail\Infrastructure\Payments;

use App\Modules\Retail\Domain\Contracts\RetailPaymentProviderInterface;
use App\Modules\Retail\Domain\Exceptions\RetailPaymentProviderException;

/**
 * Registre des providers de paiement du module Retail (BC-17 RETAIL,
 * #7812 — pattern PaymentGatewayRegistry RestaurantManager RESTO-406).
 *
 * Resolution par code (`chargily|mock`), fail-closed sur un code inconnu.
 * `default()` lit `config('retail.payments.provider')` pour choisir le type
 * d'adaptateur; les credentials Chargily, eux, sont toujours résolus dans le
 * profil actif du vendeur par intent.
 */
final class RetailPaymentProviderRegistry
{
    /** @var array<string, RetailPaymentProviderInterface> */
    private array $providers = [];

    public function register(RetailPaymentProviderInterface $provider): void
    {
        $this->providers[$provider->providerCode()] = $provider;
    }

    public function has(string $providerCode): bool
    {
        return $this->isAvailable($providerCode);
    }

    public function resolve(string $providerCode): RetailPaymentProviderInterface
    {
        if (! $this->isAvailable($providerCode)) {
            throw new RetailPaymentProviderException(
                sprintf('Unsupported retail payment provider "%s".', $providerCode),
            );
        }

        return $this->providers[$providerCode];
    }

    /** Provider choisi pour les vitrines Retail (les clés restent tenant-scoped). */
    public function default(): RetailPaymentProviderInterface
    {
        $providerCode = (string) config('retail.payments.provider');

        return $this->resolve($providerCode);
    }

    private function isAvailable(string $providerCode): bool
    {
        if (! isset($this->providers[$providerCode])) {
            return false;
        }

        return $providerCode !== 'mock' || ! app()->environment('production');
    }
}
