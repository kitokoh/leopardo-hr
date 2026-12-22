<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Core\Tenant\Domain\Enums\PlatformRole;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10663 — la portée d'idempotence Verinox inclut le compte et/ou le ticket
 * (UUID de 36 caractères) : elle dépasse `varchar(60)` de
 * `public.idempotency_keys.scope` (migration #8626) et PostgreSQL refuse
 * l'insertion (`SQLSTATE 22001`), donc les endpoints répondaient 500/503 dès
 * qu'un client envoyait `Idempotency-Key`.
 */
final class VerinoxSupportTicketIdempotencyScopeTest extends TestCase
{
    use RefreshTenantDatabase;

    private const CUSTOMER_ACCOUNTS = '/api/v1/verinox/customer-accounts';

    private const OPERATOR_TICKETS = '/api/v1/platform/verinox/support-tickets';

    public function test_customer_support_ticket_flow_accepts_long_idempotency_scopes(): void
    {
        config([
            'services.verinox.mail_from_address' => 'no-reply@example.test',
            'services.verinox.console_url' => 'http://127.0.0.1:43421',
        ]);
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'verinox-scope-customer@example.test',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox Scope', 'status' => 'active']);
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->getKey(),
            'user_id' => $user->getKey(),
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($user, [], 'user_api');

        $base = self::CUSTOMER_ACCOUNTS.'/'.$account->id.'/support-tickets';
        $body = [
            'category' => 'technical',
            'subject' => 'Synthetic VDS support case',
            'message' => 'Fictitious support request for idempotency scope coverage.',
        ];

        // Première création : portée `verinox.support.create:<user>:<account>` (> 60).
        $ticketId = $this->postJson($base, $body, ['Idempotency-Key' => 'verinox-scope-ticket-001'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->json('data.id');
        self::assertIsString($ticketId);

        // Rejeu de la même clé : même ticket, aucun doublon.
        $this->postJson($base, $body, ['Idempotency-Key' => 'verinox-scope-ticket-001'])
            ->assertCreated()
            ->assertJsonPath('data.id', $ticketId);

        // Réponse client : portée `verinox.support.reply:<user>:<account>:<ticket>` (> 90).
        $this->postJson($base.'/'.$ticketId.'/reply', ['message' => 'Fictitious customer reply'], ['Idempotency-Key' => 'verinox-scope-reply-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'open');

        // Clôture client : même longueur de portée.
        $this->postJson($base.'/'.$ticketId.'/close', [], ['Idempotency-Key' => 'verinox-scope-close-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        // Le ticket est bien lisible après clôture.
        $this->getJson($base.'/'.$ticketId)
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId);
    }

    public function test_operator_support_actions_accept_long_idempotency_scopes(): void
    {
        config([
            'services.verinox.mail_from_address' => 'no-reply@example.test',
            'services.verinox.console_url' => 'http://127.0.0.1:43421',
            'platform.mfa_required' => true,
        ]);
        Mail::fake();

        $customer = User::factory()->create([
            'email' => 'verinox-scope-client@example.test',
            'email_verified_at' => now(),
            'status' => 'active',
        ]);
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox Operator Scope', 'status' => 'active']);
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->getKey(),
            'user_id' => $customer->getKey(),
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($customer, [], 'user_api');
        $ticketId = $this->postJson(self::CUSTOMER_ACCOUNTS.'/'.$account->id.'/support-tickets', [
            'category' => 'technical',
            'subject' => 'Synthetic operator scope case',
            'message' => 'Fictitious support request awaiting operator reply.',
        ], ['Idempotency-Key' => 'verinox-scope-operator-ticket-001'])->assertCreated()->json('data.id');

        $operator = new SuperAdmin(['name' => 'Verinox QA support', 'email' => 'verinox-qa-support@example.test']);
        $operator->forceFill([
            'password_hash' => Hash::make('Fictitious.Qa.Password#83'),
            'platform_role' => PlatformRole::Support->value,
        ])->save();

        Sanctum::actingAs($operator, ['*'], 'super_admin_api');
        // MFA active absente : l'accès plateforme reste refusé.
        $this->getJson(self::OPERATOR_TICKETS.'/'.$ticketId)->assertForbidden();

        $operator->forceFill(['two_fa_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        Sanctum::actingAs($operator, ['*'], 'super_admin_api');

        // Réponse opérateur : portée `verinox.support.operator:reply:<actor>:<ticket>` (> 60).
        $replyBody = ['message' => 'Fictitious operator reply for scope coverage'];
        $this->postJson(self::OPERATOR_TICKETS.'/'.$ticketId.'/reply', $replyBody, ['Idempotency-Key' => 'verinox-scope-operator-reply-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');
        // Rejeu de la même clé : même réponse, pas de second message.
        $this->postJson(self::OPERATOR_TICKETS.'/'.$ticketId.'/reply', $replyBody, ['Idempotency-Key' => 'verinox-scope-operator-reply-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        // Triage : portée `verinox.support.operator:triage:<actor>:<ticket>` (> 60).
        $this->patchJson(self::OPERATOR_TICKETS.'/'.$ticketId.'/triage', [
            'status' => 'resolved',
            'priority' => 'high',
            'reason' => 'Fictitious triage reason for scope coverage',
        ], ['Idempotency-Key' => 'verinox-scope-operator-triage-001'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');
    }
}
