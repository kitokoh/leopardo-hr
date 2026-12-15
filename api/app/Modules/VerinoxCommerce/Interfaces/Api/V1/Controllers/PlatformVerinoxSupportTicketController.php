<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Http\Idempotency\IdempotencyStore;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportMessage;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListPlatformVerinoxSupportTicketsRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ReplyPlatformVerinoxSupportTicketRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\TriagePlatformVerinoxSupportTicketRequest;
use App\Shared\Contracts\Notification\PublicClientNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Permission-gated operator queue for account-scoped customer support. */
final class PlatformVerinoxSupportTicketController extends Controller
{
    public function index(ListPlatformVerinoxSupportTicketsRequest $request): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        /** @var array{status?: string, per_page?: int} $filters */
        $filters = $request->validated();
        $tickets = VerinoxSupportTicket::query()->with('account:id,display_name')->withCount('messages')
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'pending' THEN 1 WHEN 'resolved' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderByDesc('last_message_at');
        if (isset($filters['status'])) {
            $tickets->where('status', $filters['status']);
        }
        $page = $tickets->paginate((int) ($filters['per_page'] ?? 25));
        $this->auditRead($request, $actor, 'verinox.support_queue.view', ['result_count' => $page->count(), 'page' => $page->currentPage(), 'status_filter' => $filters['status'] ?? null]);

        return new JsonResponse([
            'data' => $page->getCollection()->map(static fn (VerinoxSupportTicket $ticket): array => [
                'id' => $ticket->getKey(), 'customer_account_id' => $ticket->customer_account_id,
                'account_name' => $ticket->account?->display_name, 'subject' => $ticket->subject,
                'category' => $ticket->category, 'status' => $ticket->status, 'priority' => $ticket->priority,
                'messages_count' => (int) $ticket->messages_count,
                'last_message_at' => $ticket->last_message_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, string $ticket): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        $record = VerinoxSupportTicket::query()->with(['account:id,display_name', 'messages'])->whereKey($ticket)->firstOrFail();
        $this->auditRead($request, $actor, 'verinox.support_ticket.view', ['ticket_id' => $record->getKey(), 'customer_account_id' => $record->customer_account_id]);

        return new JsonResponse(['data' => $this->detail($record)]);
    }

    public function reply(ReplyPlatformVerinoxSupportTicketRequest $request, string $ticket, IdempotencyStore $idempotency, PublicClientNotifier $notifier): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        /** @var array{message: string} $input */
        $input = $request->validated();
        $body = trim($input['message']);
        abort_if(mb_strlen($body) < 2, 422);
        $reservation = $this->reserve($request, $idempotency, $actor, $ticket, 'reply', ['message' => $body]);
        if ($reservation instanceof JsonResponse) {
            return $reservation;
        }

        try {
            [$payload, $notification] = DB::transaction(function () use ($request, $actor, $ticket, $body): array {
                $record = VerinoxSupportTicket::query()->whereKey($ticket)->lockForUpdate()->firstOrFail();
                if ($record->status === 'closed') {
                    abort(409, 'Ticket closed.');
                }
                $message = $record->messages()->create(['sender_type' => 'platform', 'sender_id' => (string) $actor->getKey(), 'body' => $body, 'created_at' => now()]);
                $record->forceFill(['status' => 'pending', 'resolved_at' => null, 'last_message_at' => now()])->save();
                $this->audit($request, $actor, $record, 'verinox.support_ticket.platform_replied', ['status' => 'pending']);

                return [
                    ['data' => ['id' => $record->getKey(), 'status' => $record->status]],
                    ['client_id' => (int) $record->created_by_user_id, 'account_id' => (string) $record->customer_account_id, 'ticket_id' => (string) $record->getKey(), 'message_id' => (int) $message->getKey()],
                ];
            }, 3);
            $notifier->notifyVerinoxSupportReply($notification['client_id'], $notification['account_id'], $notification['ticket_id'], $notification['message_id']);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        }
    }

    public function triage(TriagePlatformVerinoxSupportTicketRequest $request, string $ticket, IdempotencyStore $idempotency): JsonResponse
    {
        /** @var SuperAdmin $actor */
        $actor = $request->user('super_admin_api');
        /** @var array{status: string, priority: string, reason: string} $input */
        $input = $request->validated();
        $input['reason'] = trim($input['reason']);
        abort_if(mb_strlen($input['reason']) < 8, 422);
        $reservation = $this->reserve($request, $idempotency, $actor, $ticket, 'triage', $input);
        if ($reservation instanceof JsonResponse) {
            return $reservation;
        }

        try {
            $payload = DB::transaction(function () use ($request, $actor, $ticket, $input): array {
                $record = VerinoxSupportTicket::query()->whereKey($ticket)->lockForUpdate()->firstOrFail();
                $old = ['status' => $record->status, 'priority' => $record->priority];
                $record->forceFill([
                    'status' => $input['status'], 'priority' => $input['priority'],
                    'resolved_at' => in_array($input['status'], ['resolved', 'closed'], true) ? ($record->resolved_at ?? now()) : null,
                ])->save();
                $this->audit($request, $actor, $record, 'verinox.support_ticket.triaged', [
                    'old' => $old, 'new' => ['status' => $record->status, 'priority' => $record->priority], 'reason' => $input['reason'],
                ]);

                return ['data' => ['id' => $record->getKey(), 'status' => $record->status]];
            }, 3);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\Throwable $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        }
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>|JsonResponse */
    private function reserve(Request $request, IdempotencyStore $store, SuperAdmin $actor, string $ticket, string $operation, array $input): array|JsonResponse
    {
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'A valid Idempotency-Key header is required.'], 400);
        }
        $result = $store->begin('verinox.support.operator:'.$operation.':'.$actor->getKey().':'.$ticket, $key, hash('sha256', json_encode($input, JSON_THROW_ON_ERROR)));
        if ($result['state'] === 'replay') {
            return new JsonResponse($result['body'], $result['status']);
        }
        if ($result['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'This support action is still processing. Retry with the same key.'], 202, ['Retry-After' => '2']);
        }
        if ($result['state'] === 'conflict') {
            return new JsonResponse(['error' => 'This Idempotency-Key was used with different data.'], 409);
        }

        return $result;
    }

    /** @param array<string, mixed> $extra */
    private function audit(Request $request, SuperAdmin $actor, VerinoxSupportTicket $ticket, string $action, array $extra): void
    {
        AuditLog::query()->create([
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            // The shared audit table uses a BIGINT morph ID; Verinox ticket IDs are UUIDs.
            'auditable_type' => null, 'auditable_id' => null,
            'old_values' => [], 'new_values' => ['status' => $ticket->status],
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['platform_super_admin_id' => $actor->getKey(), 'customer_account_id' => $ticket->customer_account_id, 'ticket_id' => $ticket->getKey()] + $extra,
            'created_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $details */
    private function auditRead(Request $request, SuperAdmin $actor, string $action, array $details): void
    {
        AuditLog::query()->create([
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            // Keep UUID subject IDs in metadata instead of the shared BIGINT morph column.
            'auditable_type' => null, 'auditable_id' => null,
            'old_values' => [], 'new_values' => [], 'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['platform_super_admin_id' => $actor->getKey()] + $details,
            'created_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    private function detail(VerinoxSupportTicket $ticket): array
    {
        return [
            'id' => $ticket->getKey(), 'customer_account_id' => $ticket->customer_account_id,
            'account_name' => $ticket->account?->display_name, 'subject' => $ticket->subject,
            'category' => $ticket->category, 'status' => $ticket->status, 'priority' => $ticket->priority,
            'created_at' => $ticket->created_at?->toIso8601String(), 'last_message_at' => $ticket->last_message_at?->toIso8601String(),
            'messages' => $ticket->messages->map(static fn (VerinoxSupportMessage $message): array => [
                'id' => $message->getKey(), 'sender_type' => $message->sender_type,
                'body' => $message->body, 'created_at' => $message->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
