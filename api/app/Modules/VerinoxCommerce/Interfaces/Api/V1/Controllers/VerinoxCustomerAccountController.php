<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Core\Http\Idempotency\IdempotencyStore;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Enums\VerinoxCustomerAccountRole;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\CreateVerinoxSelfServiceAccountRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class VerinoxCustomerAccountController extends Controller
{
    public function store(CreateVerinoxSelfServiceAccountRequest $request, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user('user_api');
        $input = $request->validated();
        $input['display_name'] = trim($input['display_name']);
        $input['legal_name'] = isset($input['legal_name']) && trim((string) $input['legal_name']) !== '' ? trim((string) $input['legal_name']) : null;
        if (mb_strlen($input['display_name']) < 2) {
            return new JsonResponse(['error' => 'Account name must contain at least two characters.'], 422);
        }

        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $reservation = $idempotency->begin(
            'verinox.account.self_create:'.$actor->getKey(),
            $key,
            hash('sha256', json_encode($input, JSON_THROW_ON_ERROR)),
        );
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'Account creation is still processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This Idempotency-Key was used with different account data.'], 409);
        }

        try {
            $payload = DB::transaction(function () use ($request, $actor, $input): array {
                /** @var User|null $owner */
                $owner = User::query()->whereKey($actor->getKey())->where('status', 'active')
                    ->whereNotNull('email_verified_at')->whereNull('deletion_requested_at')
                    ->lockForUpdate()->first();
                if (! $owner instanceof User) {
                    throw new DomainException('A verified, active Verinox identity is required.', 422, 'VERINOX_OWNER_VERIFICATION_REQUIRED');
                }

                $account = VerinoxCustomerAccount::query()->create([
                    'display_name' => $input['display_name'], 'legal_name' => $input['legal_name'],
                    'status' => 'active', 'default_currency' => 'TRY',
                ]);
                VerinoxCustomerAccountMember::query()->create([
                    'customer_account_id' => $account->getKey(), 'user_id' => $owner->getKey(),
                    'role' => VerinoxCustomerAccountRole::Owner->value, 'status' => 'active', 'joined_at' => now(),
                ]);
                AuditLog::query()->create([
                    'company_id' => null, 'user_id' => null, 'action' => 'verinox.customer_account.self_created', 'module' => 'verinox',
                    'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                    // The shared audit table uses a BIGINT morph ID; Verinox account IDs are UUIDs.
                    'auditable_type' => null, 'auditable_id' => null,
                    'old_values' => [], 'new_values' => ['status' => 'active', 'currency' => 'TRY'],
                    'ip_address' => $request->ip(), 'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                    'metadata' => ['customer_account_id' => $account->getKey(), 'customer_user_id' => $owner->getKey(), 'role' => VerinoxCustomerAccountRole::Owner->value],
                    'created_at' => now(),
                ]);

                return ['data' => ['id' => $account->getKey(), 'display_name' => $account->display_name, 'status' => $account->status, 'currency' => $account->default_currency]];
            }, 3);
            $idempotency->complete($reservation['id'], 201, $payload);

            return new JsonResponse($payload, 201);
        } catch (DomainException $exception) {
            $idempotency->release($reservation['id']);
            if ($exception->errorCode() === 'VERINOX_OWNER_VERIFICATION_REQUIRED') {
                return new JsonResponse(['error' => 'A verified, active Verinox identity is required to create an account.'], 422);
            }
            Log::warning('verinox.customer_account.self_create_failed', ['user_id' => $actor->getKey(), 'exception' => $exception::class]);

            return new JsonResponse(['error' => 'The customer account could not be created.'], 503);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.customer_account.self_create_failed', ['user_id' => $actor->getKey(), 'exception' => $exception::class]);

            return new JsonResponse(['error' => 'The customer account could not be created.'], 503);
        }
    }

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');

        $memberships = VerinoxCustomerAccountMember::query()
            ->with('account:id,display_name,legal_name,status,default_currency')
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->orderBy('customer_account_id')
            ->get();

        return new JsonResponse([
            'data' => $memberships->map(static function (VerinoxCustomerAccountMember $membership): array {
                /** @var VerinoxCustomerAccount $account */
                $account = $membership->account;

                return [
                    'id' => $account->id,
                    'display_name' => $account->display_name,
                    'legal_name' => $account->legal_name,
                    'currency' => $account->default_currency,
                    'role' => $membership->role,
                ];
            })->values(),
        ]);
    }

    public function show(Request $request, string $account): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');

        $membership = VerinoxCustomerAccountMember::query()
            ->with('account:id,display_name,legal_name,status,default_currency')
            ->where('customer_account_id', $account)
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->first();

        if (! $membership instanceof VerinoxCustomerAccountMember) {
            // Inconnu, suspendu et non-membre sont indistinguables.
            return new JsonResponse(['message' => 'Not found.'], 404);
        }

        $customerAccount = $membership->account;
        if (! $customerAccount instanceof VerinoxCustomerAccount) {
            return new JsonResponse(['message' => 'Not found.'], 404);
        }

        return new JsonResponse([
            'data' => [
                'id' => $customerAccount->id,
                'display_name' => $customerAccount->display_name,
                'legal_name' => $customerAccount->legal_name,
                'currency' => $customerAccount->default_currency,
                'role' => $membership->role,
            ],
        ]);
    }
}
