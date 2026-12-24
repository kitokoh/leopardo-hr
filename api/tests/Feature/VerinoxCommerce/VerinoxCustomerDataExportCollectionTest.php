<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

final class VerinoxCustomerDataExportCollectionTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_personal_export_keeps_complete_collections_in_stable_order(): void
    {
        $user = User::factory()->create();
        $createdAt = now()->startOfSecond();
        $expectedAccountIds = [];
        $expectedInvitationIds = [];
        $expectedTicketIds = [];

        for ($index = 0; $index < 64; $index++) {
            $account = VerinoxCustomerAccount::query()->create([
                'display_name' => sprintf('Export account %03d', $index),
                'status' => 'active',
            ]);
            VerinoxCustomerAccountMember::query()->create([
                'customer_account_id' => $account->getKey(),
                'user_id' => $user->getKey(),
                'role' => 'owner',
                'status' => 'active',
                'joined_at' => $createdAt,
            ]);
            $expectedAccountIds[] = (string) $account->getKey();
            $expectedInvitationIds[] = VerinoxCustomerAccountInvitation::query()->create([
                'customer_account_id' => $account->getKey(),
                'invited_by_user_id' => $user->getKey(),
                'email_hash' => hash_hmac('sha256', mb_strtolower(trim((string) $user->email)), $this->applicationKey()),
                'recipient_email' => $user->email,
                'code_hash' => str_repeat('b', 64),
                'role' => 'member',
                'expires_at' => now()->addDay(),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->getKey();
            $expectedTicketIds[] = VerinoxSupportTicket::query()->create([
                'customer_account_id' => $account->getKey(),
                'created_by_user_id' => $user->getKey(),
                'subject' => sprintf('Support request %03d', $index),
                'category' => 'general',
                'status' => 'open',
                'priority' => 'normal',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->getKey();
        }

        sort($expectedAccountIds, SORT_STRING);
        sort($expectedTicketIds, SORT_STRING);
        Sanctum::actingAs($user, [], 'user_api');

        $response = $this->postJson('/api/v1/verinox/my-data-export', ['current_password' => 'password'])->assertOk();
        $data = $response->json('data');

        self::assertIsArray($data);
        self::assertCount(64, $data['customer_accounts']);
        self::assertCount(64, $data['account_invitations']);
        self::assertCount(64, $data['support_tickets']);
        self::assertSame($expectedAccountIds, array_column($data['customer_accounts'], 'account_id'));
        self::assertSame($expectedInvitationIds, array_column($data['account_invitations'], 'invitation_id'));
        self::assertSame($expectedTicketIds, array_column($data['support_tickets'], 'ticket_id'));
    }

    private function applicationKey(): string
    {
        $key = (string) config('app.key');

        return str_starts_with($key, 'base64:')
            ? (base64_decode(substr($key, 7), true) ?: '')
            : $key;
    }
}
