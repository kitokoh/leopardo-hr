<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Read-only, permission-gated operator view of Verinox customer accounts. */
final class PlatformVerinoxCustomerAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', 'in:active,suspended'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return DB::transaction(function () use ($request, $actor, $filters): JsonResponse {
            $query = VerinoxCustomerAccount::query()
                ->withCount(['members as active_members_count' => static fn (Builder $members): Builder => $members->where('status', 'active')])
                ->orderBy('display_name')
                ->orderBy('id');

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (isset($filters['search']) && $filters['search'] !== '') {
                $search = addcslashes($filters['search'], '%_\\');
                $query->where(static function (Builder $accounts) use ($search): void {
                    $accounts->where('display_name', 'ilike', "%{$search}%")
                        ->orWhere('legal_name', 'ilike', "%{$search}%");
                });
            }

            $accounts = $query->paginate($filters['per_page'] ?? 25);

            // The shared audit table records platform actors with company_id/user_id
            // null. Do not store the search string: it can contain personal data.
            AuditLog::query()->create([
                'company_id' => null,
                'user_id' => null,
                'action' => 'verinox.customer_accounts.view',
                'module' => 'verinox',
                'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                'auditable_type' => VerinoxCustomerAccount::class,
                'auditable_id' => null,
                'old_values' => [],
                'new_values' => [],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                'metadata' => [
                    'platform_super_admin_id' => $actor->getKey(),
                    'result_count' => $accounts->count(),
                    'page' => $accounts->currentPage(),
                    'status_filter' => $filters['status'] ?? null,
                    'search_applied' => isset($filters['search']) && $filters['search'] !== '',
                ],
                'created_at' => now(),
            ]);

            return new JsonResponse([
                'data' => $accounts->getCollection()->map(static fn (VerinoxCustomerAccount $account): array => [
                    'id' => $account->id,
                    'display_name' => $account->display_name,
                    'legal_name' => $account->legal_name,
                    'status' => $account->status,
                    'currency' => $account->default_currency,
                    'active_members_count' => $account->active_members_count,
                ])->values(),
                'meta' => [
                    'current_page' => $accounts->currentPage(),
                    'last_page' => $accounts->lastPage(),
                    'per_page' => $accounts->perPage(),
                    'total' => $accounts->total(),
                ],
            ]);
        }, 1);
    }
}
