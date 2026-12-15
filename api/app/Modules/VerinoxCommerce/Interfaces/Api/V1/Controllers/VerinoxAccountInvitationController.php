<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Core\Http\Idempotency\IdempotencyStore;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Enums\VerinoxCustomerAccountRole;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Infrastructure\Mail\VerinoxAccountInvitationMail;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\AcceptVerinoxAccountInvitationRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\InviteVerinoxAccountRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\RemoveVerinoxAccountMemberRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\RevokeVerinoxAccountInvitationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class VerinoxAccountInvitationController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const MAX_SENDS_PER_HOUR = 5;

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        if ($user->email_verified_at === null) {
            return new JsonResponse(['data' => []]);
        }
        $emailHash = $this->emailHash((string) $user->email);
        $invitations = VerinoxCustomerAccountInvitation::query()->with('account:id,display_name,status')
            ->where('email_hash', $emailHash)->whereNull('accepted_at')->whereNull('revoked_at')
            ->where('expires_at', '>', now())->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->orderBy('created_at')->get();

        return new JsonResponse(['data' => $invitations->map(static fn (VerinoxCustomerAccountInvitation $invitation): array => [
            'id' => $invitation->getKey(), 'account_name' => $invitation->account?->display_name,
            'expires_at' => $invitation->expires_at->toIso8601String(), 'created_at' => $invitation->created_at?->toIso8601String(),
        ])->values()]);
    }

    public function outgoing(Request $request, string $account): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');
        abort_unless(VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->where('user_id', $user->getKey())->where('role', 'owner')->where('status', 'active')->whereHas('account', static fn ($query) => $query->where('status', 'active'))->exists(), 404);
        $invitations = VerinoxCustomerAccountInvitation::query()->where('customer_account_id', $account)
            ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->orderByDesc('created_at')->get();
        $members = VerinoxCustomerAccountMember::query()->with('user:id,email,first_name,last_name')->where('customer_account_id', $account)->where('status', 'active')->orderBy('id')->get();
        $accountRecord = VerinoxCustomerAccount::query()->whereKey($account)->firstOrFail();
        $this->audit($request, $user, $accountRecord, 'verinox.customer_account.members.view', ['member_count' => $members->count(), 'invitation_count' => $invitations->count()]);

        return new JsonResponse(['data' => $invitations->map(static fn (VerinoxCustomerAccountInvitation $invitation): array => [
            'id' => $invitation->getKey(), 'email' => $invitation->recipient_email,
            'expires_at' => $invitation->expires_at->toIso8601String(), 'created_at' => $invitation->created_at?->toIso8601String(),
        ])->values(), 'members' => $members->map(static fn (VerinoxCustomerAccountMember $member): array => [
            'user_id' => $member->user_id, 'email' => $member->user?->email,
            'name' => trim(($member->user->first_name ?? '').' '.($member->user->last_name ?? '')),
            'role' => $member->role, 'joined_at' => $member->joined_at?->toIso8601String(),
        ])->values()]);
    }

    public function invite(InviteVerinoxAccountRequest $request, string $account, IdempotencyStore $idempotency): JsonResponse
    {
        if (! (bool) config('services.verinox.account_invitations_enabled', false)) {
            return new JsonResponse(['error' => 'Invitations are temporarily unavailable.'], 503);
        }
        $fromAddress = (string) config('services.verinox.mail_from_address', '');
        $portalUrl = (string) config('services.verinox.console_url', '');
        $parsedPortal = parse_url($portalUrl);
        if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false || ! is_array($parsedPortal)
            || ! in_array($parsedPortal['scheme'] ?? '', app()->environment('production') ? ['https'] : ['http', 'https'], true)
            || ! isset($parsedPortal['host'])) {
            return new JsonResponse(['error' => 'Invitation mail is not configured.'], 503);
        }
        /** @var array{email: string} $input */
        $input = $request->validated();
        /** @var User $actor */
        $actor = $request->user('user_api');
        if ($actor->email_verified_at === null) {
            return new JsonResponse(['error' => 'A verified email identity is required.'], 403);
        }
        $email = mb_strtolower(trim($input['email']));
        $emailHash = $this->emailHash($email);
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $reservation = $idempotency->begin('verinox.account_invitation.create:'.$actor->getKey().':'.$account, $key, hash('sha256', $emailHash));
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'Invitation is processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This request key was used with a different address.'], 409);
        }
        $code = (string) random_int(10000000, 99999999);
        $mailData = null;

        try {
            DB::transaction(function () use ($request, $actor, $account, $email, $emailHash, $code, &$mailData): void {
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-invite:'.$account.':'.$emailHash]);
                }
                $customerAccount = VerinoxCustomerAccount::query()->whereKey($account)->where('status', 'active')->lockForUpdate()->first();
                if (! $customerAccount) {
                    abort(404);
                }
                $owner = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->where('user_id', $actor->getKey())
                    ->where('role', 'owner')->where('status', 'active')->lockForUpdate()->first();
                if (! $owner) {
                    abort(404);
                }
                $alreadyMember = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->where('status', 'active')
                    ->whereHas('user', static fn ($query) => $query->whereRaw('LOWER(email) = ?', [$email]))->exists();
                if ($alreadyMember) {
                    return;
                }

                $invitation = VerinoxCustomerAccountInvitation::query()->where('customer_account_id', $account)
                    ->where('email_hash', $emailHash)->whereNull('accepted_at')->whereNull('revoked_at')->lockForUpdate()->first();
                if (! $invitation) {
                    $invitation = new VerinoxCustomerAccountInvitation;
                    $invitation->customer_account_id = $account;
                    $invitation->invited_by_user_id = $actor->getKey();
                    $invitation->email_hash = $emailHash;
                    $invitation->send_count = 0;
                    $invitation->send_window_started_at = now();
                } elseif ($invitation->resend_after?->isFuture()) {
                    return;
                } elseif (! $invitation->send_window_started_at?->greaterThan(now()->subHour())) {
                    $invitation->send_count = 0;
                    $invitation->send_window_started_at = now();
                }
                if ((int) $invitation->send_count >= self::MAX_SENDS_PER_HOUR) {
                    return;
                }
                DB::table('public.verinox_account_invitation_sends')->insertOrIgnore([
                    'user_id' => $actor->getKey(), 'send_count' => 0,
                    'send_window_started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $senderLimit = DB::table('public.verinox_account_invitation_sends')->where('user_id', $actor->getKey())->lockForUpdate()->first();
                if (! $senderLimit) {
                    throw new \RuntimeException('Invitation sender limit could not be locked.');
                }
                $senderWindow = $senderLimit->send_window_started_at !== null ? Carbon::parse($senderLimit->send_window_started_at) : null;
                $senderCount = (int) $senderLimit->send_count;
                if ($senderWindow === null || ! $senderWindow->greaterThan(now()->subHour())) {
                    $senderWindow = now();
                    $senderCount = 0;
                    DB::table('public.verinox_account_invitation_sends')->where('user_id', $actor->getKey())->update([
                        'send_count' => 0, 'send_window_started_at' => $senderWindow, 'updated_at' => now(),
                    ]);
                }
                if ($senderCount >= self::MAX_SENDS_PER_HOUR) {
                    return;
                }
                $invitation->recipient_email = $email;
                $invitation->code_hash = Hash::make($code);
                $invitation->role = 'member';
                $invitation->attempts = 0;
                $invitation->send_count = (int) $invitation->send_count + 1;
                $invitation->resend_after = now()->addMinute();
                $invitation->expires_at = now()->addMinutes(20);
                $invitation->save();
                DB::table('public.verinox_account_invitation_sends')->where('user_id', $actor->getKey())->update([
                    'send_count' => $senderCount + 1, 'updated_at' => now(),
                ]);
                $this->audit($request, $actor, $customerAccount, 'verinox.customer_account.invitation_sent', ['role' => 'member']);
                $mailData = ['email' => $email, 'account_name' => $customerAccount->display_name];
            }, 3);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.account_invitation.create_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'The invitation could not be sent.'], 503);
        }

        if ($mailData !== null) {
            try {
                Mail::to($mailData['email'])->queue(new VerinoxAccountInvitationMail($code, $mailData['account_name']));
            } catch (\Throwable $exception) {
                Log::warning('verinox.account_invitation.mail_enqueue_failed', ['exception' => $exception::class]);
            }
        }
        $payload = ['status' => 'invitation_if_eligible'];
        $idempotency->complete($reservation['id'], 202, $payload);

        return new JsonResponse($payload, 202);
    }

    public function revoke(RevokeVerinoxAccountInvitationRequest $request, string $account, int $invitationId, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var array{reason: string} $input */
        $input = $request->validated();
        $reason = trim($input['reason']);
        if (mb_strlen($reason) < 8) {
            return new JsonResponse(['error' => 'A cancellation reason is required.'], 422);
        }
        /** @var User $actor */
        $actor = $request->user('user_api');
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $reservation = $idempotency->begin('verinox.account_invitation.revoke:'.$actor->getKey().':'.$account.':'.$invitationId, $key, hash('sha256', $reason));
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'Invitation cancellation is processing.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This request key was used with a different reason.'], 409);
        }
        try {
            $payload = DB::transaction(function () use ($request, $actor, $account, $invitationId, $reason): array {
                $record = VerinoxCustomerAccount::query()->whereKey($account)->where('status', 'active')->lockForUpdate()->first();
                if (! $record) {
                    abort(404);
                }
                $owner = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)->where('user_id', $actor->getKey())->where('role', 'owner')->where('status', 'active')->lockForUpdate()->first();
                if (! $owner) {
                    abort(404);
                }
                $invitation = VerinoxCustomerAccountInvitation::query()->whereKey($invitationId)->where('customer_account_id', $account)->lockForUpdate()->firstOrFail();
                if ($invitation->accepted_at) {
                    abort(409, 'Invitation already accepted.');
                }
                if (! $invitation->revoked_at) {
                    $invitation->revoked_at = now();
                    $invitation->save();
                    $this->audit($request, $actor, $record, 'verinox.customer_account.invitation_revoked', ['invitation_id' => $invitation->getKey(), 'reason' => $reason]);
                }

                return ['data' => ['id' => $invitation->getKey(), 'status' => 'revoked']];
            }, 3);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.account_invitation.revoke_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Invitation could not be revoked.'], 503);
        }
    }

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
        $reservation = $idempotency->begin('verinox.account_member.remove:'.$actor->getKey().':'.$account.':'.$memberId, $key, hash('sha256', $reason));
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
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.account_member.remove_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'The team member could not be removed.'], 503);
        }
    }

    public function accept(AcceptVerinoxAccountInvitationRequest $request, int $invitationId, IdempotencyStore $idempotency): JsonResponse
    {
        if (! (bool) config('services.verinox.account_invitations_enabled', false)) {
            return new JsonResponse(['error' => 'Invitations are temporarily unavailable.'], 503);
        }
        /** @var array{code: string} $input */
        $input = $request->validated();
        /** @var User $user */
        $user = $request->user('user_api');
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $reservation = $idempotency->begin('verinox.account_invitation.accept:'.$user->getKey().':'.$invitationId, $key, hash('sha256', $input['code']));
        if ($reservation['state'] === 'replay') {
            return new JsonResponse($reservation['body'], $reservation['status']);
        }
        if ($reservation['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'Invitation acceptance is processing.'], 202, ['Retry-After' => '2']);
        }
        if ($reservation['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This request key was used with different data.'], 409);
        }

        try {
            $result = DB::transaction(function () use ($request, $user, $invitationId, $input): array {
                $actor = User::query()->whereKey($user->getKey())->where('status', 'active')->whereNotNull('email_verified_at')->whereNull('deletion_requested_at')->lockForUpdate()->first();
                $invitation = VerinoxCustomerAccountInvitation::query()->whereKey($invitationId)->lockForUpdate()->first();
                if (! $actor || ! $invitation || $invitation->accepted_at || $invitation->revoked_at || ! $invitation->expires_at->isFuture()
                    || ! hash_equals($invitation->email_hash, $this->emailHash((string) $actor->email)) || (int) $invitation->attempts >= self::MAX_ATTEMPTS) {
                    return ['state' => 'invalid'];
                }
                if (! Hash::check($input['code'], $invitation->code_hash)) {
                    $invitation->attempts = (int) $invitation->attempts + 1;
                    $invitation->save();

                    return ['state' => 'invalid'];
                }
                if (DB::getDriverName() === 'pgsql') {
                    DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['verinox-member:'.$invitation->customer_account_id.':'.$actor->getKey()]);
                }
                $account = VerinoxCustomerAccount::query()->whereKey($invitation->customer_account_id)->where('status', 'active')->lockForUpdate()->first();
                if (! $account) {
                    return ['state' => 'invalid'];
                }
                $membership = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account->getKey())->where('user_id', $actor->getKey())->lockForUpdate()->first();
                if ($membership?->status === 'active') {
                    $invitation->accepted_at = now();
                    $invitation->save();

                    return ['state' => 'accepted', 'data' => ['account_id' => $account->getKey(), 'display_name' => $account->display_name, 'role' => $membership->role]];
                }
                if ($membership?->role === VerinoxCustomerAccountRole::Owner->value) {
                    return ['state' => 'invalid'];
                }
                VerinoxCustomerAccountMember::query()->updateOrCreate(
                    ['customer_account_id' => $account->getKey(), 'user_id' => $actor->getKey()],
                    ['role' => VerinoxCustomerAccountRole::Member->value, 'status' => 'active', 'joined_at' => now()],
                );
                $invitation->accepted_at = now();
                $invitation->save();
                $this->audit($request, $actor, $account, 'verinox.customer_account.invitation_accepted', ['role' => 'member']);

                return ['state' => 'accepted', 'data' => ['account_id' => $account->getKey(), 'display_name' => $account->display_name, 'role' => VerinoxCustomerAccountRole::Member->value]];
            }, 3);
            if ($result['state'] !== 'accepted') {
                $idempotency->release($reservation['id']);

                return new JsonResponse(['error' => 'Invitation code is invalid or expired.'], 422);
            }
            $payload = ['data' => $result['data']];
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            Log::warning('verinox.account_invitation.accept_failed', ['exception' => $exception::class]);

            return new JsonResponse(['error' => 'Invitation could not be accepted.'], 503);
        }
    }

    private function emailHash(string $email): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: '';
        }
        if ($key === '') {
            throw new \RuntimeException('Application key is unavailable.');
        }

        return hash_hmac('sha256', mb_strtolower(trim($email)), $key);
    }

    /** @param array<string, mixed> $metadata */
    private function audit(Request $request, User $user, VerinoxCustomerAccount $account, string $action, array $metadata, array $oldValues = [], array $newValues = ['membership_status' => 'active']): void
    {
        AuditLog::query()->create([
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            'auditable_type' => VerinoxCustomerAccount::class, 'auditable_id' => $account->getKey(),
            'old_values' => $oldValues, 'new_values' => $newValues,
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['customer_account_id' => $account->getKey(), 'customer_user_id' => $user->getKey()] + $metadata,
            'created_at' => now(),
        ]);
    }
}

