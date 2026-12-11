<?php

declare(strict_types=1);

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Paiements\Infrastructure\Services\PaymentService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

[, $companyId, $key, $session, $database] = $argv;
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== $database) {
    throw new RuntimeException('Race worker must use the parent test database.');
}

DB::statement("SELECT set_config('application_name', ?, false)", [$session]);
DB::statement("SET lock_timeout = '20s'");

$company = Company::query()->findOrFail($companyId);
$id = app(TenantManager::class)->withinTenant(
    $company,
    fn () => app(PaymentService::class)->cashIn($companyId, 9_000, 'DZD', $key)->id,
);

echo json_encode(['id' => (int) $id], JSON_THROW_ON_ERROR).PHP_EOL;
