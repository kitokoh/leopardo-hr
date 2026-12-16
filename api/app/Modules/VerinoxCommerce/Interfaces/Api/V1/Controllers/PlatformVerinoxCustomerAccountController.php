<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Core\Http\Idempotency\IdempotencyStore;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Enums\VerinoxCustomerAccountRole;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\CreateVerinoxCustomerAccountRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListPlatformVerinoxCustomerAccountsRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdateVerinoxCustomerAccountStatusRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** MFA- and permission-gated Verinox account directory and provisioning entry point. */
final class PlatformVerinoxCustomerAccountController extends Controller
{
    public function store(CreateVerinoxCustomerAccountRequest $request, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        /** @var array{display_name: string, legal_name?: string|null, owner_email: string, owner_email_confirmation: string} $input */
        $input = $request->validated();
        $input['display_name'] = trim($input['display_name']);
        $input['legal_name'] = isset($input['legal_name']) && trim($input['legal_name']) !== '' ? trim($input['legal_name']) : null;
        $input['owner_email'] = strtolower(trim($input['owner_email']));
        unset($input['owner_email_confirmation']);

        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }

        $scope = 'verinox.account.create:'.$actor->getKey();
        $requestHash = hash('sha256', json_encode($input, JSON_THROW_ON_ERROR));
        $reservation = $idempotency->begin($scope, $key, $requestHash);
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'The account request is still processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This Idempotency-Key was used with different account data.'], 409);
        }

        try {
            $owner = User::query()
                ->whereRaw('LOWER(email) = ?', [$input['owner_email']])
                ->where('status', 'active')
                ->whereNotNull('email_verified_at')
                ->whereNull('deletion_requested_at')
                ->first();

            if (! $owner instanceof User) {
                $idempotency->release($reservation['id']);

                return new JsonResponse(['error' => 'The account owner must have an active Verinox identity with a verified email address.'], 422);
            }

            $payload = DB::transaction(function () use ($request, $actor, $input, $owner): array {
                /** @var User|null $lockedOwner */
                $lockedOwner = User::query()
                    ->whereKey($owner->getKey())
                    ->where('status', 'active')
                    ->whereNotNull('email_verified_at')
                    ->whereNull('deletion_requested_at')
                    ->lockForUpdate()
                    ->first();

                if (! $lockedOwner instanceof User) {
                    throw new \DomainException('The selected Verinox customer identity is no longer active.');
                }

                $account = VerinoxCustomerAccount::query()->create([
                    'display_name' => $input['display_name'],
                    'legal_name' => $input['legal_name'],
                    'status' => 'active',
                    'default_currency' => 'TRY',
                ]);

                VerinoxCustomerAccountMember::query()->create([
                    'customer_account_id' => $account->getKey(),
                    'user_id' => $lockedOwner->getKey(),
                    'role' => VerinoxCustomerAccountRole::Owner->value,
                    'status' => 'active',
                    'joined_at' => now(),
                ]);

                AuditLog::query()->create([
                    'company_id' => null,
                    'user_id' => null,
                    'action' => 'verinox.customer_account.create',
                    'module' => 'verinox',
                    'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                    // The shared audit table uses a BIGINT morph ID; Verinox account IDs are UUIDs.
                    'auditable_type' => null,
                    'auditable_id' => null,
                    'old_values' => [],
                    'new_values' => [
                        'display_name' => $account->display_name,
                        'status' => $account->status,
                        'default_currency' => $account->default_currency,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                    'metadata' => [
                        'platform_super_admin_id' => $actor->getKey(),
                        'customer_account_id' => $account->getKey(),
                        'initial_owner_user_id' => $lockedOwner->getKey(),
                        'initial_owner_role' => VerinoxCustomerAccountRole::Owner->value,
                    ],
                    'created_at' => now(),
                ]);

                return [
                    'data' => [
                        'id' => $account->getKey(),
                        'display_name' => $account->display_name,
                        'legal_name' => $account->legal_name,
                        'status' => $account->status,
                        'currency' => $account->default_currency,
                        'owner_assigned' => true,
                    ],
                ];
            }, 3);

            $idempotency->complete($reservation['id'], 201, $payload);

            return new JsonResponse($payload, 201);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.customer_account.create_failed', [
                'platform_super_admin_id' => $actor->getKey(),
                'exception' => $exception::class,
            ]);

            return new JsonResponse(['error' => 'The customer account could not be created.'], 503);
        }
    }

    public function index(ListPlatformVerinoxCustomerAccountsRequest $request): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        /** @var array{search?: string, status?: string, per_page?: int} $filters */
        $filters = $request->validated();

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

    public function updateStatus(UpdateVerinoxCustomerAccountStatusRequest $request, string $account, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var array{status: string, reason: string} $input */
        $input = $request->validated();
        $input['reason'] = trim($input['reason']);
        if (mb_strlen($input['reason']) < 8) {
            return new JsonResponse(['error' => 'A reason of at least 8 characters is required.'], 422);
        }

        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }

        $scope = 'verinox.account.status:'.$actor->getKey().':'.$account;
        $reservation = $idempotency->begin($scope, $key, hash('sha256', json_encode($input, JSON_THROW_ON_ERROR)));
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'The account status request is still processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This Idempotency-Key was used with different account data.'], 409);
        }

        try {
            $payload = DB::transaction(function () use ($request, $actor, $account, $input): array {
                /** @var VerinoxCustomerAccount|null $customerAccount */
                $customerAccount = VerinoxCustomerAccount::query()->whereKey($account)->lockForUpdate()->first();
                if (! $customerAccount instanceof VerinoxCustomerAccount) {
                    throw new \App\Exceptions\DomainException('Verinox customer account not found.', 404, 'VERINOX_ACCOUNT_NOT_FOUND');
                }

                $previousStatus = $customerAccount->status;
                if ($previousStatus !== $input['status']) {
                    $customerAccount->status = $input['status'];
                    $customerAccount->save();
                    AuditLog::query()->create([
                        'company_id' => null,
                        'user_id' => null,
                        'action' => $input['status'] === 'suspended' ? 'verinox.customer_account.suspend' : 'verinox.customer_account.reactivate',
                        'module' => 'verinox',
                        'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                        // The shared audit table uses a BIGINT morph ID; Verinox account IDs are UUIDs.
                        'auditable_type' => null,
                        'auditable_id' => null,
                        'old_values' => ['status' => $previousStatus],
                        'new_values' => ['status' => $input['status']],
                        'ip_address' => $request->ip(),
                        'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                        'metadata' => [
                            'platform_super_admin_id' => $actor->getKey(),
                            'customer_account_id' => $customerAccount->getKey(),
                            'reason' => $input['reason'],
                        ],
                        'created_at' => now(),
                    ]);
                }

                return ['data' => ['id' => $customerAccount->getKey(), 'status' => $customerAccount->status]];
            }, 3);

            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload, 200);
        } catch (\App\Exceptions\DomainException $exception) {
            $idempotency->release($reservation['id']);
            if ($exception->errorCode() === 'VERINOX_ACCOUNT_NOT_FOUND') {
                return new JsonResponse(['error' => 'Customer account not found.'], 404);
            }
            Log::warning('verinox.customer_account.status_update_failed', [
                'platform_super_admin_id' => $actor->getKey(),
                'customer_account_id' => $account,
                'exception' => $exception::class,
            ]);

            return new JsonResponse(['error' => 'The customer account status could not be updated.'], 503);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.customer_account.status_update_failed', [
                'platform_super_admin_id' => $actor->getKey(),
                'customer_account_id' => $account,
                'exception' => $exception::class,
            ]);

            return new JsonResponse(['error' => 'The customer account status could not be updated.'], 503);
        }
    }
}
