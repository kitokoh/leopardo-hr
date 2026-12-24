<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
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
