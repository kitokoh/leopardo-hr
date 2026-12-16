<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Core\Http\Idempotency\IdempotencyStore;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Enums\VerinoxCustomerAccountRole;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\RemoveVerinoxAccountMemberRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class VerinoxAccountMemberController extends Controller
{
    public function removeMember(RemoveVerinoxAccountMemberRequest $request, string $account, int $memberId, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validated();
        $reason = trim($input['reason']);
        if (mb_strlen($reason) < 8) {
            return new JsonResponse(['error' => 'A removal reason is required.'], 422);
        }
        /** @var User $actor */
        $actor = $request->user('user_api');
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $scope = 'verinox.member.remove:'.substr(hash('sha256', $actor->getKey().':'.$account.':'.$memberId), 0, 32);
        $reservation = $idempotency->begin($scope, $key, hash('sha256', $reason));
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'Member removal is processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This request key was used with a different reason.'], 409);
        }

        try {
            $payload = DB::transaction(function () use ($request, $actor, $account, $memberId, $reason): array {
                $record = VerinoxCustomerAccount::query()->whereKey($account)->where('status', 'active')->lockForUpdate()->first();
                if (! $record) {
                    abort(404);
                }
                $owner = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->where('user_id', $actor->getKey())
                    ->where('role', VerinoxCustomerAccountRole::Owner->value)->where('status', 'active')->lockForUpdate()->first();
                if (! $owner) {
                    abort(404);
                }
                $member = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->whereKey($memberId)->lockForUpdate()->first();
                if (! $member) {
                    abort(404);
                }
                if ($member->role === VerinoxCustomerAccountRole::Owner->value) {
                    abort(409, 'The account owner cannot be removed.');
                }
                if ($member->status === 'active') {
                    $member->status = 'revoked';
                    $member->save();
                    $this->audit($request, $actor, $record, 'verinox.customer_account.member_removed', [
                        'member_id' => $member->getKey(), 'target_user_id' => $member->user_id, 'reason' => $reason,
                    ], ['membership_status' => 'active'], ['membership_status' => 'revoked']);
                }

                return ['data' => ['id' => $member->getKey(), 'status' => $member->status]];
            }, 3);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.account_member.remove_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'The team member could not be removed.'], 503);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    private function audit(Request $request, User $user, VerinoxCustomerAccount $account, string $action, array $metadata, array $oldValues = [], array $newValues = ['membership_status' => 'active']): void
    {
        AuditLog::query()->create([
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            // The shared audit table uses a BIGINT morph ID; Verinox account IDs are UUIDs.
            'auditable_type' => null, 'auditable_id' => null,
            'old_values' => $oldValues, 'new_values' => $newValues,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['customer_account_id' => $account->getKey(), 'customer_user_id' => $user->getKey()] + $metadata,
            'created_at' => now(),
        ]);
    }
}
