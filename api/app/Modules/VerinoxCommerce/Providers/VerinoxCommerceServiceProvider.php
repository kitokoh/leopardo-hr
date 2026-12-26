<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Providers;

use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Infrastructure\Workspace\UnavailableVerinoxCustomerWorkspaceReader;
use Illuminate\Support\ServiceProvider;

final class VerinoxCommerceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VerinoxCustomerWorkspaceReader::class, UnavailableVerinoxCustomerWorkspaceReader::class);
    }

    public function boot(): void {}
}
