<?php

declare(strict_types=1);

namespace Tests\Feature\Paiements;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Paiements\Domain\Enums\PaymentTransactionStatus;
use App\Modules\Paiements\Domain\Models\PaymentProviderInstance;
use App\Modules\Paiements\Domain\Models\PaymentTransaction;
use App\Modules\Paiements\Infrastructure\Services\PaymentService;
use App\Modules\Paiements\Infrastructure\Services\Rails\SimulatorRail;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\RefreshTenantDatabase;
use Tests\Support\Fixtures\CountingCashInSimulator;
use Tests\TestCase;

final class PaymentIdempotencyConcurrencyTest extends TestCase
{
    use RefreshTenantDatabase;

    protected function beginDatabaseTransaction(): void
    {
        // The child connection must be able to read the committed fixtures.
    }

    public function test_concurrent_cash_in_replays_return_one_transaction_and_one_ledger_pair(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('This test observes PostgreSQL lock contention.');
        }

        $company = Company::factory()->create(['country' => 'DZ', 'currency' => 'DZD']);
        $companyId = (string) $company->getKey();
        $key = 'cash-in-race-'.$companyId;
        $session = 'payment-race-'.$companyId;
        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        $railCalls = tempnam(sys_get_temp_dir(), 'payment-rail-');
        $this->assertIsString($railCalls);
        $worker = new Process(
            [PHP_BINARY, base_path('tests/Support/payment_cash_in_race_worker.php'), $companyId, $key, $session, $database, $railCalls],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'APP_KEY' => (string) config('app.key'),
                'DB_CONNECTION' => $connection->getName(),
                'DB_URL' => '',
                'DB_HOST' => (string) $connection->getConfig('host'),
                'DB_PORT' => (string) $connection->getConfig('port'),
                'DB_DATABASE' => $database,
                'DB_USERNAME' => (string) $connection->getConfig('username'),
                'DB_PASSWORD' => (string) $connection->getConfig('password'),
                'DB_SEARCH_PATH' => 'shared_tenants,public',
                'CACHE_STORE' => 'array',
                'QUEUE_CONNECTION' => 'sync',
                'DB_SSLMODE' => (string) ($connection->getConfig('sslmode') ?? 'prefer'),
            ],
            timeout: 45,
        );
        $manager = app(TenantManager::class);

        try {
            app()->instance(SimulatorRail::class, new CountingCashInSimulator($railCalls));
            $manager->withinTenant($company, function () use ($companyId, $key, $session, $worker, $railCalls): void {
                PaymentProviderInstance::query()->create([
                    'company_id' => $companyId,
                    'type_code' => SimulatorRail::CODE,
                    'display_name' => 'Simulateur (course de rejeu)',
                    'countries' => [],
                    'currencies' => [],
                    'status' => 'active',
                    'config' => ['success_rate' => 100],
                    'priority' => 10,
                ]);

                $first = DB::transaction(function () use ($companyId, $key, $session, $worker): PaymentTransaction {
                    $first = app(PaymentService::class)->cashIn($companyId, 9_000, 'DZD', $key);
                    $worker->start();

                    // Hold the winner open until PostgreSQL observes the other backend waiting for it.
                    $this->assertWorkerIsBlockedByCurrentTransaction($worker, $session);

                    return $first;
                });

                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
                $result = json_decode(trim($worker->getOutput()), true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame((int) $first->id, $result['id']);
                $this->assertSame("cash-in\n", file_get_contents($railCalls));

                $transactions = PaymentTransaction::query()->where('company_id', $companyId)->where('idempotency_key', $key);
                $this->assertSame(1, $transactions->count());
                $this->assertSame(PaymentTransactionStatus::Succeeded, $transactions->sole()->status);
                $entries = DB::table('payment_ledger_entries')->where('transaction_id', $first->id)->orderBy('direction')->get();
                $this->assertSame(['credit', 'debit'], $entries->pluck('direction')->all());
                $this->assertSame([9_000, 9_000], $entries->pluck('amount')->map(static fn ($amount): int => (int) $amount)->all());
                $this->assertSame(1, $entries->pluck('transfer_group_id')->unique()->count());
            });
        } finally {
            $worker->stop();
            app()->forgetInstance(SimulatorRail::class);
            unlink($railCalls);
            $manager->withinTenant($company, function () use ($companyId): void {
                foreach (['payment_ledger_entries', 'payment_transactions', 'payment_wallets', 'payment_provider_instances'] as $table) {
                    DB::table($table)->where('company_id', $companyId)->delete();
                }
            });
            DB::table('public.companies')->where('id', $companyId)->delete();
        }
    }

    private function assertWorkerIsBlockedByCurrentTransaction(Process $worker, string $session): void
    {
        $deadline = hrtime(true) + 15_000_000_000;
        do {
            DB::select('SELECT pg_stat_clear_snapshot()');
            $waiting = DB::selectOne(
                <<<'SQL'
                SELECT COUNT(*) AS matches
                FROM pg_stat_activity
                WHERE application_name = ?
                  AND pg_backend_pid() = ANY(pg_blocking_pids(pid))
                SQL,
                [$session],
            );
            if ((int) $waiting->matches === 1) {
                return;
            }
            usleep(25_000);
        } while ($worker->isRunning() && hrtime(true) < $deadline);

        $this->fail('PostgreSQL did not observe the replay waiting on the first transaction. '.$worker->getErrorOutput());
    }
}
