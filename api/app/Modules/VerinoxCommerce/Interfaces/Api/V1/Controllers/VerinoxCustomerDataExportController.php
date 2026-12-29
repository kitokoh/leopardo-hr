<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ExportVerinoxCustomerDataRequest;
use Illuminate\Database\Connection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Verinox-owned personal-data export; excludes global identity and Leopardo data. */
final class VerinoxCustomerDataExportController extends Controller
{
    public function show(ExportVerinoxCustomerDataRequest $request): JsonResponse
    {
        /** @var array{current_password: string} $input */
        $input = $request->validated();
        /** @var User $user */
        $user = $request->user('user_api');
        if (! is_string($user->password_hash) || $user->password_hash === '' || ! Hash::check($input['current_password'], $user->password_hash)) {
            return new JsonResponse(['error' => 'Current password is invalid or unavailable.'], 422);
        }
        $payload = DB::connection()->transaction(function (Connection $connection) use ($request, $user): array {
            if ($connection->getDriverName() === 'pgsql' && $connection->transactionLevel() === 1) {
                $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            $memberships = VerinoxCustomerAccountMember::query()->with('account:id,display_name,legal_name,status,default_currency')
                ->where('user_id', $user->getKey())->orderBy('customer_account_id')->get();
            $emailHash = $this->emailHash((string) $user->email);
            $invitations = VerinoxCustomerAccountInvitation::query()->with('account:id,display_name')
                ->where(function ($query) use ($user, $emailHash): void {
                    $query->where('invited_by_user_id', $user->getKey())->orWhere('email_hash', $emailHash);
                })->orderBy('id')->get();
            $tickets = VerinoxSupportTicket::query()->with(['messages' => static fn ($query) => $query
                ->where('sender_type', 'customer')->where('sender_id', (string) $user->getKey())->orderBy('id')])
                ->where('created_by_user_id', $user->getKey())->orderBy('created_at')->orderBy('id')->get();
            $preferenceValue = DB::table('verinox_notification_preferences')
                ->where('user_id', $user->getKey())->value('support_email_enabled');
            $whatsAppPreferenceValue = DB::table('verinox_notification_preferences')
                ->where('user_id', $user->getKey())->value('support_whatsapp_enabled');

            $data = [
                'format_version' => '1.1',
                'exported_at' => now()->toIso8601String(),
                'account_identity' => [
                    'user_id' => $user->getKey(), 'email' => $user->email,
                    'first_name' => $user->first_name, 'last_name' => $user->last_name,
                    'preferred_language' => $user->preferred_language,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                    'phone_e164' => $user->phone_e164,
                    'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
                ],
                'customer_accounts' => $memberships->map(static function (VerinoxCustomerAccountMember $membership): array {
                    $account = $membership->account;

                    return [
                        'account_id' => $account?->getKey(), 'display_name' => $account?->display_name,
                        'legal_name' => $account?->legal_name, 'status' => $account?->status,
                        'currency' => $account?->default_currency, 'membership_role' => $membership->role,
                        'membership_status' => $membership->status, 'joined_at' => $membership->joined_at?->toIso8601String(),
                    ];
                })->values()->all(),
                'account_invitations' => $invitations->map(fn (VerinoxCustomerAccountInvitation $invitation): array => [
                    'invitation_id' => $invitation->getKey(), 'account_name' => $invitation->account?->display_name,
                    'recipient_email' => (int) $invitation->invited_by_user_id === (int) $user->getKey() ? $invitation->recipient_email : null,
                    'role' => $invitation->role, 'created_at' => $invitation->created_at?->toIso8601String(),
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                    'accepted_at' => $invitation->accepted_at?->toIso8601String(), 'revoked_at' => $invitation->revoked_at?->toIso8601String(),
                ])->values()->all(),
                'notification_preferences' => [
                    'support_email_enabled' => $preferenceValue === null
                        ? true
                        : filter_var($preferenceValue, FILTER_VALIDATE_BOOLEAN),
                    'support_whatsapp_enabled' => $whatsAppPreferenceValue !== null
                        && filter_var($whatsAppPreferenceValue, FILTER_VALIDATE_BOOLEAN),
                ],
                'support_tickets' => $tickets->map(static fn (VerinoxSupportTicket $ticket): array => [
                    'ticket_id' => $ticket->getKey(), 'subject' => $ticket->subject, 'category' => $ticket->category,
                    'status' => $ticket->status, 'priority' => $ticket->priority,
                    'created_at' => $ticket->created_at?->toIso8601String(), 'last_message_at' => $ticket->last_message_at?->toIso8601String(),
                    'messages_authored_by_you' => $ticket->messages->map(static fn ($message): array => [
                        'message_id' => $message->getKey(), 'body' => $message->body, 'created_at' => $message->created_at?->toIso8601String(),
                    ])->values()->all(),
                ])->values()->all(),
                'not_included' => [
                    'orders_payments_invoices_and_provisioned_services' => 'These Verinox capabilities are not implemented yet.',
                    'other_people_messages_and_personal_data' => 'Only message content authored by this identity is included.',
                    'Leopardo_employer_tenant_data' => 'This export is limited to Verinox-owned customer data.',
                ],
            ];

            AuditLog::query()->create([
                'company_id' => null, 'user_id' => null, 'action' => 'verinox.personal_data.exported', 'module' => 'verinox',
                'request_id' => function_exists('correlation_id') ? correlation_id() : null,
                'auditable_type' => User::class, 'auditable_id' => $user->getKey(),
                'old_values' => [], 'new_values' => [], 'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
                'metadata' => [
                    'customer_user_id' => $user->getKey(), 'account_count' => $memberships->count(),
                    'invitation_count' => $invitations->count(), 'ticket_count' => $tickets->count(),
                    'format_version' => '1.1',
                ],
                'created_at' => now(),
            ]);

            return $data;
        }, 3);

        return new JsonResponse(['data' => $payload], 200, [
            'Cache-Control' => 'no-store, private, max-age=0',
            'Pragma' => 'no-cache',
            'Content-Disposition' => 'attachment; filename="verinox-personal-data.json"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
}
