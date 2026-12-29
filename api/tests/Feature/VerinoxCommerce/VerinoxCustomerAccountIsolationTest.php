<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxWorkspaceSource;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxCustomerWorkspaceSnapshot;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceCollection;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceResult;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceSection;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxSupportTicket;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerWorkspaceController;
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
            $expectedIds[] = $account->id;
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

        $response = $this->getJson('/api/v1/verinox/customer-accounts/'.$account->id.'/invitations')->assertOk();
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
            $expectedAccountIds[] = $account->id;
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
            ])->id;
        }

        sort($expectedAccountIds, SORT_STRING);
        sort($expectedTicketIds, SORT_STRING);
        Sanctum::actingAs($user, [], 'user_api');

        $response = $this->postJson('/api/v1/verinox/my-data-export', ['current_password' => 'password'])->assertOk();
        $data = $response->json('data');

        self::assertIsArray($data);
        self::assertIsArray($data['customer_accounts']);
        self::assertIsArray($data['account_invitations']);
        self::assertIsArray($data['support_tickets']);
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
        $key = config()->string('app.key');

        return str_starts_with($key, 'base64:')
            ? (base64_decode(substr($key, 7), true) ?: '')
            : $key;
    }

    public function test_customer_workspace_reads_only_an_active_member_account_through_the_provider_contract(): void
    {
        self::assertInstanceOf(
            VerinoxCustomerWorkspaceController::class,
            $this->app->make(VerinoxCustomerWorkspaceController::class),
        );

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Visible account', 'status' => 'active']);
        $otherAccount = VerinoxCustomerAccount::query()->create(['display_name' => 'Private account', 'status' => 'active']);
        $memberAccount = VerinoxCustomerAccount::query()->create(['display_name' => 'Member account', 'status' => 'active']);
        $inactiveMembershipAccount = VerinoxCustomerAccount::query()->create(['display_name' => 'Inactive owner', 'status' => 'active']);
        $suspendedAccount = VerinoxCustomerAccount::query()->create(['display_name' => 'Suspended account', 'status' => 'suspended']);
        $this->membership($account, $user, 'owner', 'active');
        $this->membership($otherAccount, $otherUser, 'owner', 'active');
        $this->membership($memberAccount, $user, 'member', 'active');
        $this->membership($inactiveMembershipAccount, $user, 'owner', 'inactive');
        $this->membership($suspendedAccount, $user, 'owner', 'active');

        $snapshot = new VerinoxCustomerWorkspaceSnapshot(
            VerinoxWorkspaceCollection::services([
                ['id' => 'service-account-a', 'name' => 'Web hosting', 'status' => 'active'],
            ]),
            VerinoxWorkspaceCollection::mailboxes([
                ['address' => 'owner@example.test', 'status' => 'active', 'quota_bytes' => 1048576, 'used_bytes' => 1024],
            ]),
            VerinoxWorkspaceCollection::invoices([
                ['id' => 'invoice-account-a', 'number' => 'VX-TEST-001', 'status' => 'open', 'currency' => 'TRY', 'total_minor' => 12500],
            ]),
        );
        $reader = new class($account->id, $snapshot) implements VerinoxCustomerWorkspaceReader
        {
            /** @var list<string> */
            public array $requestedAccounts = [];

            public function __construct(
                private readonly string $visibleAccountId,
                private readonly VerinoxCustomerWorkspaceSnapshot $snapshot,
            ) {}

            public function read(string $customerAccountId): VerinoxCustomerWorkspaceSnapshot
            {
                $this->requestedAccounts[] = $customerAccountId;
                if ($customerAccountId !== $this->visibleAccountId) {
                    throw new \RuntimeException('The provider must not receive an inaccessible account.');
                }

                return $this->snapshot;
            }
        };
        $this->app->instance(VerinoxCustomerWorkspaceReader::class, $reader);
        Sanctum::actingAs($user, [], 'user_api');

        $this->getJson('/api/v1/verinox/customer-accounts/'.$account->id.'/workspace')
            ->assertOk()
            ->assertJsonPath('data.services.status', 'available')
            ->assertJsonPath('data.services.items.0.id', 'service-account-a')
            ->assertJsonPath('data.mailboxes.items.0.address', 'owner@example.test')
            ->assertJsonPath('data.invoices.items.0.total_minor', 12500)
            ->assertJsonMissingPath('data.mailboxes.items.0.password');

        $denied = $this->getJson('/api/v1/verinox/customer-accounts/'.$otherAccount->id.'/workspace')
            ->assertNotFound();
        $memberDenied = $this->getJson('/api/v1/verinox/customer-accounts/'.$memberAccount->id.'/workspace')
            ->assertNotFound();
        $inactiveMembershipDenied = $this->getJson('/api/v1/verinox/customer-accounts/'.$inactiveMembershipAccount->id.'/workspace')
            ->assertNotFound();
        $suspendedAccountDenied = $this->getJson('/api/v1/verinox/customer-accounts/'.$suspendedAccount->id.'/workspace')
            ->assertNotFound();
        $unknown = $this->getJson('/api/v1/verinox/customer-accounts/00000000-0000-4000-8000-000000000000/workspace')
            ->assertNotFound();

        self::assertSame($unknown->json(), $denied->json());
        self::assertSame($unknown->json(), $memberDenied->json());
        self::assertSame($unknown->json(), $inactiveMembershipDenied->json());
        self::assertSame($unknown->json(), $suspendedAccountDenied->json());
        self::assertSame([$account->id], $reader->requestedAccounts);
    }

    public function test_only_the_owner_resolves_sources_and_one_failed_section_does_not_hide_invoices(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Workspace', 'status' => 'active']);
        $this->membership($account, $owner, 'owner', 'active');
        $this->membership($account, $member, 'member', 'active');
        $path = '/api/v1/verinox/customer-accounts/'.$account->id.'/workspace';
        $source = $this->createMock(VerinoxWorkspaceSource::class);
        $source->expects($this->once())->method('read')->with($account->id)->willReturn(
            new VerinoxWorkspaceResult($account->id, VerinoxWorkspaceSection::Invoices, [
                ['id' => 'i1', 'number' => 'VX-1', 'status' => 'open', 'currency' => 'TRY', 'total_minor' => 12345],
            ]),
        );
        $this->app->instance(VerinoxWorkspaceSection::Invoices->sourceKey(), $source);
        $attempts = 0;
        $this->app->bind(VerinoxWorkspaceSection::Mailboxes->sourceKey(), static function () use (&$attempts): never {
            $attempts++;
            throw new \RuntimeException('private provider error');
        });

        Sanctum::actingAs($member, [], 'user_api');
        $this->getJson($path)->assertNotFound();
        self::assertSame(0, $attempts);
        Sanctum::actingAs($owner, [], 'user_api');
        $this->getJson($path)->assertOk()
            ->assertJsonPath('data.services.reason_code', 'provider_not_configured')
            ->assertJsonPath('data.mailboxes.reason_code', 'source_unavailable')
            ->assertJsonPath('data.mailboxes.items', [])
            ->assertJsonPath('data.invoices.items.0.total_minor', 12345)
            ->assertDontSee('private provider error');
        self::assertSame(1, $attempts);
    }

    public function test_unconfigured_workspace_sections_are_explicitly_unavailable_and_empty(): void
    {
        $snapshot = $this->app->make(VerinoxCustomerWorkspaceReader::class)->read('account-id-not-used');

        self::assertSame('unavailable', $snapshot->services->jsonSerialize()['status']);
        self::assertSame('provider_not_configured', $snapshot->services->jsonSerialize()['reason_code'] ?? null);
        self::assertSame([], $snapshot->services->jsonSerialize()['items']);
        self::assertSame('provider_not_configured', $snapshot->mailboxes->jsonSerialize()['reason_code'] ?? null);
        self::assertSame('billing_not_configured', $snapshot->invoices->jsonSerialize()['reason_code'] ?? null);
    }

    public function test_provider_failure_returns_a_generic_service_error_without_provider_details(): void
    {
        $user = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Owned account', 'status' => 'active']);
        $this->membership($account, $user, 'owner', 'active');
        $this->app->instance(VerinoxCustomerWorkspaceReader::class, new class implements VerinoxCustomerWorkspaceReader
        {
            public function read(string $customerAccountId): VerinoxCustomerWorkspaceSnapshot
            {
                throw new \RuntimeException('provider credential must not reach the response');
            }
        });
        Sanctum::actingAs($user, [], 'user_api');

        $this->getJson('/api/v1/verinox/customer-accounts/'.$account->id.'/workspace')
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'VERINOX_WORKSPACE_UNAVAILABLE')
            ->assertDontSee('provider credential');
    }

    public function test_workspace_provider_cannot_add_fields_outside_the_customer_safe_contract(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        VerinoxWorkspaceCollection::mailboxes([
            ['address' => 'owner@example.test', 'status' => 'active', 'password' => 'must-not-escape'],
        ]);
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
