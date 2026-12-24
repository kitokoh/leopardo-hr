<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

final class VerinoxCustomerAccountIsolationTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_customer_only_lists_active_accounts_where_they_have_active_membership(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $visible = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox account A', 'status' => 'active']);
        $other = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox account B', 'status' => 'active']);
        $inactiveMembership = VerinoxCustomerAccount::query()->create(['display_name' => 'Inactive membership', 'status' => 'active']);
        $suspended = VerinoxCustomerAccount::query()->create(['display_name' => 'Suspended account', 'status' => 'suspended']);

        $this->membership($visible, $user, 'owner', 'active');
        $this->membership($other, $otherUser, 'owner', 'active');
        $this->membership($inactiveMembership, $user, 'member', 'inactive');
        $this->membership($suspended, $user, 'owner', 'active');
        Sanctum::actingAs($user, [], 'user_api');

        $this->getJson('/api/v1/verinox/customer-accounts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.role', 'owner')
            ->assertJsonMissing(['display_name' => 'Verinox account B'])
            ->assertJsonMissing(['display_name' => 'Inactive membership'])
            ->assertJsonMissing(['display_name' => 'Suspended account']);

        $this->getJson('/api/v1/verinox/customer-accounts/'.$visible->id)
            ->assertOk()
            ->assertJsonPath('data.id', $visible->id)
            ->assertJsonPath('data.role', 'owner')
            ->assertJsonMissingPath('data.status');
    }

    public function test_customer_cannot_read_another_accounts_details_and_unknown_ids_are_indistinguishable(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Private account', 'status' => 'active']);
        $this->membership($account, $otherUser, 'owner', 'active');
        Sanctum::actingAs($user, [], 'user_api');

        $denied = $this->getJson('/api/v1/verinox/customer-accounts/'.$account->id)
            ->assertNotFound();
        $unknown = $this->getJson('/api/v1/verinox/customer-accounts/00000000-0000-4000-8000-000000000000')
            ->assertNotFound();

        self::assertSame($unknown->json(), $denied->json());
    }

    public function test_customer_account_collection_keeps_every_active_membership_in_stable_order(): void
    {
        $user = User::factory()->create();
        $expectedIds = [];

        for ($index = 0; $index < 64; $index++) {
            $account = VerinoxCustomerAccount::query()->create([
                'display_name' => sprintf('Customer account %03d', $index),
                'status' => 'active',
            ]);
            $this->membership($account, $user, 'owner', 'active');
            $expectedIds[] = (string) $account->getKey();
        }

        sort($expectedIds, SORT_STRING);
        Sanctum::actingAs($user, [], 'user_api');

        $response = $this->getJson('/api/v1/verinox/customer-accounts')->assertOk();
        $rows = $response->json('data');

        self::assertIsArray($rows);
        self::assertCount(64, $rows);
        self::assertSame($expectedIds, array_column($rows, 'id'));
    }

    public function test_verified_customer_receives_all_pending_invitations_in_stable_order(): void
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $inviter = User::factory()->create();
        $createdAt = now()->startOfSecond();
        $expectedIds = [];

        for ($index = 0; $index < 64; $index++) {
            $account = VerinoxCustomerAccount::query()->create([
                'display_name' => sprintf('Invited account %03d', $index),
                'status' => 'active',
            ]);
            $expectedIds[] = $this->invitation($account, $inviter, (string) $customer->email, $createdAt)->getKey();
        }

        Sanctum::actingAs($customer, [], 'user_api');

        $response = $this->getJson('/api/v1/verinox/account-invitations')->assertOk();
        $rows = $response->json('data');

        self::assertIsArray($rows);
        self::assertCount(64, $rows);
        self::assertSame($expectedIds, array_column($rows, 'id'));
    }

    public function test_account_owner_receives_all_pending_invitations_in_stable_order(): void
    {
        $owner = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create([
            'display_name' => 'Large customer account',
            'status' => 'active',
        ]);
        $this->membership($account, $owner, 'owner', 'active');
        $createdAt = now()->startOfSecond();
        $expectedInvitationIds = [];

        for ($index = 0; $index < 64; $index++) {
            $expectedInvitationIds[] = $this->invitation(
                $account,
                $owner,
                sprintf('member-%03d@example.test', $index),
                $createdAt,
            )->getKey();
        }

        for ($index = 0; $index < 64; $index++) {
            $member = User::factory()->create();
            $this->membership($account, $member, 'member', 'active');
        }

        Sanctum::actingAs($owner, [], 'user_api');

        $response = $this->getJson('/api/v1/verinox/customer-accounts/'.$account->getKey().'/invitations')->assertOk();
        $invitations = $response->json('data');
        $members = $response->json('members');

        self::assertIsArray($invitations);
        self::assertIsArray($members);
        self::assertCount(64, $invitations);
        self::assertCount(65, $members);
        self::assertSame(array_reverse($expectedInvitationIds), array_column($invitations, 'id'));
    }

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
            $expectedInvitationIds[] = $this->invitation($account, $user, (string) $user->email, $createdAt)->getKey();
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

    private function invitation(VerinoxCustomerAccount $account, User $inviter, string $email, Carbon $createdAt): VerinoxCustomerAccountInvitation
    {
        return VerinoxCustomerAccountInvitation::query()->create([
            'customer_account_id' => $account->getKey(),
            'invited_by_user_id' => $inviter->getKey(),
            'email_hash' => hash_hmac('sha256', mb_strtolower(trim($email)), $this->applicationKey()),
            'recipient_email' => $email,
            'code_hash' => str_repeat('a', 64),
            'role' => 'member',
            'expires_at' => now()->addDay(),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function applicationKey(): string
    {
        $key = (string) config('app.key');

        return str_starts_with($key, 'base64:')
            ? (base64_decode(substr($key, 7), true) ?: '')
            : $key;
    }

    private function membership(VerinoxCustomerAccount $account, User $user, string $role, string $status): void
    {
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
            'joined_at' => now(),
        ]);
    }
}
