<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * Issue #10156 — la piste d'audit est immuable au niveau moteur.
 *
 * Ce que ce test prouve, et pourquoi chaque cas existe :
 *
 *  - un `UPDATE` applicatif est refuse : c'est le scenario du RSSI (« qui a
 *    modifie ce bulletin ») — sans ce refus, le journal ne prouve rien ;
 *  - un `DELETE` applicatif est refuse : effacer une ligne d'audit est la
 *    facon la plus simple de masquer une action ;
 *  - un `TRUNCATE` est refuse : vider la table en une instruction contourne
 *    un garde ligne a ligne (meme trou que #2024 sur tax_rate_change_log) ;
 *  - la purge RGPD reste possible : la retention legale est une obligation,
 *    pas un contournement — un garde qui la casse serait un bug de conformite.
 *
 * Le dernier cas est le plus important : il verifie que l'exception est
 * *ciblee* (drapeau de session) et pas une faille ouverte.
 */
class AuditLogImmutabilityTest extends TestCase
{
    use RefreshTenantDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // `AuditLog::record()` resout `company_id` via `currentCompany()`
        // quand aucun acteur n'est fourni : sans ce binding, le conteneur
        // leve `BindingResolutionException` (Target class [current_company]
        // does not exist). On lie donc une entreprise, comme le fait
        // `AccountingAuditRetentionTest` pour le meme modele.
        /** @var Company $company */
        $company = Company::factory()->create();

        app()->instance('current_company', $company);
    }

    private function insertLog(string $action = 'test.immutability'): int
    {
        return (int) DB::table('audit_logs')->insertGetId([
            'action' => $action,
            'created_at' => now(),
        ]);
    }

    public function test_update_is_refused_by_the_database(): void
    {
        $id = $this->insertLog();

        $this->expectException(QueryException::class);

        DB::table('audit_logs')->where('id', $id)->update(['action' => 'tampered']);
    }

    public function test_delete_is_refused_by_the_database(): void
    {
        $id = $this->insertLog();

        $this->expectException(QueryException::class);

        DB::table('audit_logs')->where('id', $id)->delete();
    }

    public function test_truncate_is_refused_by_the_database(): void
    {
        $this->insertLog();

        $this->expectException(QueryException::class);

        // TRUNCATE est transactionnel en PostgreSQL : le savepoint isole
        // l'echec sans laisser la transaction de test en etat avorte.
        DB::transaction(static function (): void {
            DB::table('audit_logs')->truncate();
        });
    }

    public function test_retention_override_allows_the_legal_purge(): void
    {
        $id = $this->insertLog('test.purgeable');

        $deleted = auditLogRetentionOverride(
            static fn (): int => (int) DB::table('audit_logs')->where('id', $id)->delete(),
        );

        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('audit_logs', ['id' => $id]);
    }

    public function test_override_does_not_leak_to_the_next_statement(): void
    {
        $id = $this->insertLog('test.no-leak');

        auditLogRetentionOverride(static fn (): int => 0);

        // Apres le helper, le drapeau est retombe : un UPDATE redevient refuse.
        $this->expectException(QueryException::class);

        DB::table('audit_logs')->where('id', $id)->update(['action' => 'tampered']);
    }

    public function test_audit_log_record_still_writes(): void
    {
        // Le garde ne doit pas casser l'ecriture normale : c'est le cas
        // d'usage de 90 writers applicatifs.
        $log = AuditLog::record('security', 'test.immutability.write');

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'action' => 'test.immutability.write']);
    }
}
