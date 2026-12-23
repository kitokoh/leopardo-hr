<?php

declare(strict_types=1);

namespace Tests\Feature\Cabinet;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Cabinet\Domain\Models\CabinetDocument;
use App\Modules\Cabinet\Domain\Models\CabinetFolder;
use App\Modules\Cabinet\Domain\Models\CabinetShare;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #4798 — la route publique GET /api/v1/cabinet/shared/{token} doit résoudre
 * le partage dans le bon schéma tenant (plus de lecture cross-tenant sur
 * worker persistant) sans authentification.
 */
class CabinetShareAccessByTokenTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        /** @var Company $company */
        $company = Company::factory()->create(['status' => 'active']);
        $this->company = $company;

        /** @var Employee $employee */
        $employee = Employee::factory()->create(['company_id' => $this->company->id]);
        $this->employee = $employee;
    }

    public function test_public_token_access_downloads_document_without_auth(): void
    {
        $document = CabinetDocument::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'contrat.pdf',
            'original_name' => 'Contrat.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'disk' => 'local',
            'path' => 'cabinet/contrat.pdf',
        ]);

        Storage::disk('local')->put('cabinet/contrat.pdf', 'PDF-BYTES');

        $share = CabinetShare::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shareable_type' => CabinetDocument::class,
            'shareable_id' => $document->id,
            'share_token' => 'token-document-4798',
            'shared_via' => 'link',
            'expires_at' => Carbon::now()->addDay(),
        ]);

        $response = $this->get('/api/v1/cabinet/shared/token-document-4798');

        $response->assertOk();
        $this->assertSame('PDF-BYTES', $response->streamedContent());
        $this->assertSame('token-document-4798', $share->share_token);
    }

    public function test_unknown_token_returns_404(): void
    {
        $shareReads = [];
        DB::listen(static function (QueryExecuted $query) use (&$shareReads): void {
            if (str_contains(strtolower($query->sql), 'cabinet_shares')) {
                $shareReads[] = $query->sql;
            }
        });

        $this->get('/api/v1/cabinet/shared/unknown-token-4798')->assertNotFound();

        // Une société active, une recherche infructueuse : une lecture de
        // partages dans son schéma, sans requête cross-tenant.
        $this->assertCount(1, $shareReads);
    }

    public function test_unknown_token_checks_each_active_tenant(): void
    {
        Company::factory()->create([
            // Keep this tenant after the setUp tenant in the deterministic
            // primary-key traversal used by the public resolver.
            'id' => 'ffffffff-ffff-4fff-bfff-ffffffffffff',
            'status' => 'active',
        ]);

        $shareReads = [];
        DB::listen(static function (QueryExecuted $query) use (&$shareReads): void {
            if (str_contains(strtolower($query->sql), 'cabinet_shares')) {
                $shareReads[] = $query->sql;
            }
        });

        $this->get('/api/v1/cabinet/shared/unknown-token-multi-4798')->assertNotFound();

        // Le miss doit examiner les deux schémas, mais jamais une table
        // partagée par-dessus le contexte tenant.
        $this->assertCount(2, $shareReads);
    }

    public function test_public_token_walks_tenants_until_match_and_stops(): void
    {
        /** @var Company $otherCompany */
        $otherCompany = Company::factory()->create(['status' => 'active']);
        $targetCompany = strcmp((string) $this->company->id, (string) $otherCompany->id) < 0
            ? $otherCompany
            : $this->company;

        app(TenantManager::class)->withinTenant($targetCompany, function () use ($targetCompany): void {
            /** @var Employee $otherEmployee */
            $otherEmployee = Employee::factory()->create(['company_id' => $targetCompany->id]);

            /** @var CabinetDocument $document */
            $document = CabinetDocument::forceCreate([
                'company_id' => $targetCompany->id,
                'employee_id' => $otherEmployee->id,
                'name' => 'contrat-b.pdf',
                'original_name' => 'Contrat B.pdf',
                'mime_type' => 'application/pdf',
                'size' => 7,
                'disk' => 'local',
                'path' => 'cabinet/tenant-b.pdf',
            ]);

            CabinetShare::forceCreate([
                'company_id' => $targetCompany->id,
                'employee_id' => $otherEmployee->id,
                'shareable_type' => CabinetDocument::class,
                'shareable_id' => $document->id,
                'share_token' => 'token-only-in-tenant-b-4798',
                'shared_via' => 'link',
                'expires_at' => Carbon::now()->addDay(),
            ]);
        });

        Storage::disk('local')->put('cabinet/tenant-b.pdf', 'TENANT-B-PDF');

        $shareReads = [];
        DB::listen(static function (QueryExecuted $query) use (&$shareReads): void {
            if (str_contains(strtolower($query->sql), 'cabinet_shares')) {
                $shareReads[] = $query->sql;
            }
        });

        $response = $this->get('/api/v1/cabinet/shared/token-only-in-tenant-b-4798');

        $response->assertOk();
        $this->assertSame('TENANT-B-PDF', $response->streamedContent());
        // Deux tenants : une lookup miss dans A, puis une hit dans B. Aucun
        // troisième tenant n'est consulté après le premier résultat.
        $this->assertCount(2, $shareReads);
    }

    public function test_folder_share_uses_loaded_documents_for_its_count(): void
    {
        $folder = CabinetFolder::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'Dossier mesuré',
        ]);

        CabinetDocument::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'doc-mesure.pdf',
            'original_name' => 'Doc mesuré.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'disk' => 'local',
            'path' => 'cabinet/doc-mesure.pdf',
            'folder_id' => $folder->id,
        ]);

        CabinetShare::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shareable_type' => CabinetFolder::class,
            'shareable_id' => $folder->id,
            'share_token' => 'token-folder-query-budget-4798',
            'shared_via' => 'link',
            'expires_at' => Carbon::now()->addDay(),
        ]);

        $documentReads = [];
        DB::listen(static function (QueryExecuted $query) use (&$documentReads): void {
            if (str_contains(strtolower($query->sql), 'cabinet_documents')) {
                $documentReads[] = $query->sql;
            }
        });

        $this->getJson('/api/v1/cabinet/shared/token-folder-query-budget-4798')
            ->assertOk()
            ->assertJsonPath('data.folder.documents_count', 1)
            ->assertJsonCount(1, 'data.documents');

        // Le payload et documents_count proviennent de la même lecture.
        $this->assertCount(1, $documentReads);
    }

    public function test_expired_share_returns_410(): void
    {
        $document = CabinetDocument::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'a.pdf',
            'original_name' => 'a.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'disk' => 'local',
            'path' => 'cabinet/a.pdf',
        ]);

        CabinetShare::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shareable_type' => CabinetDocument::class,
            'shareable_id' => $document->id,
            'share_token' => 'token-expired-4798',
            'shared_via' => 'link',
            'expires_at' => Carbon::now()->subDay(),
        ]);

        $this->get('/api/v1/cabinet/shared/token-expired-4798')
            ->assertStatus(410)
            ->assertJson(['error' => 'SHARE_EXPIRED']);
    }

    public function test_folder_share_returns_documents_json(): void
    {
        $folder = CabinetFolder::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'Dossier partagé',
        ]);

        CabinetDocument::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'name' => 'doc.pdf',
            'original_name' => 'doc.pdf',
            'mime_type' => 'application/pdf',
            'size' => 10,
            'disk' => 'local',
            'path' => 'cabinet/doc.pdf',
            'folder_id' => $folder->id,
        ]);

        CabinetShare::forceCreate([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'shareable_type' => CabinetFolder::class,
            'shareable_id' => $folder->id,
            'share_token' => 'token-folder-4798',
            'shared_via' => 'link',
            'expires_at' => Carbon::now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/cabinet/shared/token-folder-4798');

        $response->assertOk()
            ->assertJsonPath('data.type', 'folder')
            ->assertJsonCount(1, 'data.documents');
    }
}
