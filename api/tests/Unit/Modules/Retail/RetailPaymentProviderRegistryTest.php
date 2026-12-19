<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Retail;

use App\Modules\Retail\Domain\Exceptions\RetailPaymentProviderException;
use App\Modules\Retail\Infrastructure\Payments\MockProvider;
use App\Modules\Retail\Infrastructure\Payments\RetailPaymentProviderRegistry;
use Tests\TestCase;

final class RetailPaymentProviderRegistryTest extends TestCase
{
    public function test_mock_provider_cannot_be_resolved_in_production(): void
    {
        $this->app['env'] = 'production';

        $registry = new RetailPaymentProviderRegistry;
        $registry->register(new MockProvider);

        self::assertFalse($registry->has('mock'));

        $this->expectException(RetailPaymentProviderException::class);
        $registry->resolve('mock');
    }
}
