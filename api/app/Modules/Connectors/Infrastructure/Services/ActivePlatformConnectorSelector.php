<?php

declare(strict_types=1);

namespace App\Modules\Connectors\Infrastructure\Services;

use App\Modules\Connectors\Domain\Models\PlatformConnectorConnection;

/** Selects one unambiguous active platform connection for an outbound channel. */
final class ActivePlatformConnectorSelector
{
    public function forCatalogKey(string $catalogKey): ?PlatformConnectorConnection
    {
        $active = PlatformConnectorConnection::query()
            ->where('catalog_key', $catalogKey)
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->limit(2)
            ->get();

        if ($active->count() === 1) {
            return $active->first();
        }

        if ($active->isEmpty()) {
            return null;
        }

        $defaults = $active->filter(static fn (PlatformConnectorConnection $connection): bool => $connection->is_default);

        return $defaults->count() === 1 ? $defaults->first() : null;
    }
}
