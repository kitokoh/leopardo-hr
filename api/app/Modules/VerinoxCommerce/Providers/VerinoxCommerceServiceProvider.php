<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Providers;

use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxWorkspaceSource;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceSection;
use App\Modules\VerinoxCommerce\Infrastructure\Workspace\VerinoxCustomerWorkspaceAssembler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;
use UnexpectedValueException;

final class VerinoxCommerceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(VerinoxCustomerWorkspaceReader::class, static function (Application $app): VerinoxCustomerWorkspaceReader {
            // Resolve only after the controller has checked the active owner.
            return new VerinoxCustomerWorkspaceAssembler(
                static function (VerinoxWorkspaceSection $section) use ($app): ?VerinoxWorkspaceSource {
                    $key = $section->sourceKey();
                    if (! $app->bound($key)) {
                        return null;
                    }

                    $source = $app->make($key);
                    if (! $source instanceof VerinoxWorkspaceSource) {
                        throw new UnexpectedValueException('Invalid workspace source binding.');
                    }

                    return $source;
                },
                $app->make(LoggerInterface::class),
            );
        });
    }

    public function boot(): void {}
}
