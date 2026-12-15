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
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportMessage;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListVerinoxCustomerSupportTicketsRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ReplyVerinoxCustomerSupportTicketRequest;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\StoreVerinoxCustomerSupportTicketRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Support conversations authenticated and isolated by active Verinox membership. */
final class VerinoxCustomerSupportTicketController extends Controller
{
    public function index(ListVerinoxCustomerSupportTicketsRequest $request, string $account): JsonResponse
    {
        $user = $request->user('user_api');
        abort_unless($user instanceof User && $this->hasActiveMembership($user, $account), 404);
        /** @var array{per_page?: int} $filters */
        $filters = $request->validated();
        $tickets = VerinoxSupportTicket::query()
            ->where('customer_account_id', $account)
            ->whereHas('account', static fn (Builder $query): Builder => $query->where('status', 'active'))
            ->withCount('messages')
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->paginate(isset($filters['per_page']) ? (int) $filters['per_page'] : 20);

        $this->auditRead($request, $user, $account, 'verinox.support_tickets.view', ['result_count' => $tickets->count(), 'page' => $tickets->currentPage()]);

        return new JsonResponse([
            'data' => $tickets->getCollection()->map(static fn (VerinoxSupportTicket $ticket): array => [
                'id' => $ticket->getKey(), 'subject' => $ticket->subject, 'category' => $ticket->category,
                'status' => $ticket->status, 'priority' => $ticket->priority,
                'messages_count' => (int) $ticket->messages_count,
                'last_message_at' => $ticket->last_message_at?->toIso8601String(),
                'created_at' => $ticket->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['current_page' => $tickets->currentPage(), 'last_page' => $tickets->lastPage(), 'total' => $tickets->total()],
        ]);
    }

    public function store(StoreVerinoxCustomerSupportTicketRequest $request, string $account, IdempotencyStore $idempotency): JsonResponse
    {
        $user = $request->user('user_api');
        abort_unless($user instanceof User && $this->hasActiveMembership($user, $account), 404);
        /** @var array{subject: string, category: string, message: string} $input */
        $input = $request->validated();
        $input = array_map(static fn (string $value): string => trim($value), $input);
        abort_if(mb_strlen($input['subject']) < 3 || mb_strlen($input['message']) < 10, 422);
        $reservation = $this->reserve($request, $idempotency, 'create:'.$user->getKey().':'.$account, $input);
        if ($reservation instanceof JsonResponse) {
            return $reservation;
        }

        try {
            $payload = DB::transaction(function () use ($request, $user, $account, $input): array {
                $this->lockActiveMembership($user, $account);
                $ticket = VerinoxSupportTicket::query()->create([
                    'customer_account_id' => $account, 'created_by_user_id' => $user->getKey(),
                    'subject' => $input['subject'], 'category' => $input['category'], 'status' => 'open',
                    'priority' => 'normal', 'last_message_at' => now(),
                ]);
                $ticket->messages()->create(['sender_type' => 'customer', 'sender_id' => (string) $user->getKey(), 'body' => $input['message'], 'created_at' => now()]);
                $this->audit($request, $user, $ticket, 'verinox.support_ticket.created');

                return ['data' => ['id' => $ticket->getKey(), 'status' => $ticket->status]];
            }, 3);
            $idempotency->complete($reservation['id'], 201, $payload);

            return new JsonResponse($payload, 201);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable) {
            $idempotency->release($reservation['id']);

            return new JsonResponse(['error' => 'Le ticket n’a pas pu être créé. Réessayez plus tard.'], 503);
        }
    }

    public function show(Request $request, string $account, string $ticket): JsonResponse
    {
        $user = $request->user('user_api');
        abort_unless($user instanceof User && $this->hasActiveMembership($user, $account), 404);
        $record = $this->ticketQuery($account)->whereKey($ticket)->with('messages')->firstOrFail();
        $this->auditRead($request, $user, $account, 'verinox.support_ticket.view', ['ticket_id' => $record->getKey()]);

        return new JsonResponse(['data' => $this->detail($record)]);
    }

    public function reply(ReplyVerinoxCustomerSupportTicketRequest $request, string $account, string $ticket, IdempotencyStore $idempotency): JsonResponse
    {
        $user = $request->user('user_api');
        abort_unless($user instanceof User && $this->hasActiveMembership($user, $account), 404);
        /** @var array{message: string} $input */
        $input = $request->validated();
        $input['message'] = trim($input['message']);
        abort_if(mb_strlen($input['message']) < 2, 422);
        $record = $this->ticketQuery($account)->whereKey($ticket)->firstOrFail();
        $reservation = $this->reserve($request, $idempotency, 'reply:'.$user->getKey().':'.$account.':'.$ticket, $input);
        if ($reservation instanceof JsonResponse) {
            return $reservation;
        }

        try {
            $payload = DB::transaction(function () use ($request, $user, $account, $ticket, $input): array {
                $this->lockActiveMembership($user, $account);
                $locked = $this->ticketQuery($account)->whereKey($ticket)->lockForUpdate()->firstOrFail();
                if ($locked->status === 'closed') {
                    throw new \DomainException('Ticket closed.');
                }
                $locked->messages()->create(['sender_type' => 'customer', 'sender_id' => (string) $user->getKey(), 'body' => $input['message'], 'created_at' => now()]);
                $locked->forceFill(['status' => 'open', 'resolved_at' => null, 'last_message_at' => now()])->save();
                $this->audit($request, $user, $locked, 'verinox.support_ticket.customer_replied');

                return ['data' => ['id' => $locked->getKey(), 'status' => $locked->status]];
            }, 3);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\DomainException) {
            $idempotency->release($reservation['id']);

            return new JsonResponse(['error' => 'Ticket kapatılmış; yanıt verilemez.'], 409);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable) {
            $idempotency->release($reservation['id']);

            return new JsonResponse(['error' => 'Yanıt gönderilemedi. Daha sonra tekrar deneyin.'], 503);
        }
    }

    public function close(Request $request, string $account, string $ticket, IdempotencyStore $idempotency): JsonResponse
    {
        $user = $request->user('user_api');
        abort_unless($user instanceof User && $this->hasActiveMembership($user, $account), 404);
        $record = $this->ticketQuery($account)->whereKey($ticket)->firstOrFail();
        $reservation = $this->reserve($request, $idempotency, 'close:'.$user->getKey().':'.$account.':'.$ticket, ['close' => true]);
        if ($reservation instanceof JsonResponse) {
            return $reservation;
        }

        try {
            $payload = DB::transaction(function () use ($request, $user, $account, $ticket): array {
                $this->lockActiveMembership($user, $account);
                $locked = $this->ticketQuery($account)->whereKey($ticket)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'closed') {
                    $locked->forceFill(['status' => 'closed', 'resolved_at' => now()])->save();
                    $this->audit($request, $user, $locked, 'verinox.support_ticket.customer_closed');
                }

                return ['data' => ['id' => $locked->getKey(), 'status' => $locked->status]];
            }, 3);
            $idempotency->complete($reservation['id'], 200, $payload);

            return new JsonResponse($payload);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            $idempotency->release($reservation['id']);
            throw $exception;
        } catch (\Throwable) {
            $idempotency->release($reservation['id']);

            return new JsonResponse(['error' => 'Ticket kapatılamadı. Daha sonra tekrar deneyin.'], 503);
        }
    }

    private function hasActiveMembership(User $user, string $account): bool
    {
        return VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)
            ->where('user_id', $user->getKey())->where('status', 'active')->where('role', VerinoxCustomerAccountRole::Owner->value)
            ->whereHas('account', static fn (Builder $query): Builder => $query->where('status', 'active'))->exists();
    }

    private function lockActiveMembership(User $user, string $account): void
    {
        $activeAccount = VerinoxCustomerAccount::query()->whereKey($account)->where('status', 'active')->lockForUpdate()->first();
        if (! $activeAccount instanceof VerinoxCustomerAccount) {
            abort(404);
        }
        $membership = VerinoxCustomerAccountMember::query()->where('customer_account_id', $account)
            ->where('user_id', $user->getKey())->where('status', 'active')->where('role', VerinoxCustomerAccountRole::Owner->value)->lockForUpdate()->first();
        if (! $membership instanceof VerinoxCustomerAccountMember) {
            abort(404);
        }
    }

    /** @return Builder<VerinoxSupportTicket> */
    private function ticketQuery(string $account): Builder
    {
        return VerinoxSupportTicket::query()->where('customer_account_id', $account)
            ->whereHas('account', static fn (Builder $query): Builder => $query->where('status', 'active'));
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>|JsonResponse */
    private function reserve(Request $request, IdempotencyStore $store, string $scope, array $input): array|JsonResponse
    {
        $key = (string) $request->header('Idempotency-Key', '');
        if (preg_match('/^[A-Za-z0-9._:-]{8,255}$/', $key) !== 1) {
            return new JsonResponse(['error' => 'Clé Idempotency-Key invalide.'], 400);
        }
        $result = $store->begin('verinox.support.'.$scope, $key, hash('sha256', json_encode($input, JSON_THROW_ON_ERROR)));
        if ($result['state'] === 'replay') {
            return new JsonResponse($result['body'], $result['status']);
        }
        if ($result['state'] === 'in_progress') {
            return new JsonResponse(['error' => 'La demande est en cours. Réessayez avec la même clé.'], 202, ['Retry-After' => '2']);
        }
        if ($result['state'] === 'conflict') {
            return new JsonResponse(['error' => 'La clé a déjà servi à une autre demande.'], 409);
        }

        return $result;
    }

    private function audit(Request $request, User $user, VerinoxSupportTicket $ticket, string $action): void
    {
        AuditLog::query()->create([
            // `audit_logs.user_id` identifies an employee in the shared tenant audit model;
            // public Verinox identities stay in metadata and are never misattributed as employees.
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            'auditable_type' => VerinoxSupportTicket::class, 'auditable_id' => $ticket->getKey(),
            'old_values' => [], 'new_values' => ['status' => $ticket->status],
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['customer_account_id' => $ticket->customer_account_id, 'customer_user_id' => $user->getKey()], 'created_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $details */
    private function auditRead(Request $request, User $user, string $account, string $action, array $details): void
    {
        AuditLog::query()->create([
            'company_id' => null, 'user_id' => null, 'action' => $action, 'module' => 'verinox',
            'request_id' => function_exists('correlation_id') ? correlation_id() : null,
            'auditable_type' => VerinoxSupportTicket::class, 'auditable_id' => null,
            'old_values' => [], 'new_values' => [], 'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() !== null ? substr($request->userAgent(), 0, 500) : null,
            'metadata' => ['customer_account_id' => $account, 'customer_user_id' => $user->getKey()] + $details,
            'created_at' => now(),
        ]);
    }

    /** @return array<string, mixed> */
    private function detail(VerinoxSupportTicket $ticket): array
    {
        return [
            'id' => $ticket->getKey(), 'customer_account_id' => $ticket->customer_account_id,
            'subject' => $ticket->subject, 'category' => $ticket->category, 'status' => $ticket->status,
            'priority' => $ticket->priority, 'last_message_at' => $ticket->last_message_at?->toIso8601String(),
            'created_at' => $ticket->created_at?->toIso8601String(),
            'messages' => $ticket->messages->map(static fn (VerinoxSupportMessage $message): array => [
                'id' => $message->getKey(), 'sender_type' => $message->sender_type,
                'body' => $message->body, 'created_at' => $message->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
