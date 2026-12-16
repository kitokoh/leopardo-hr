<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxAccountMemberController;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/** @see VerinoxAccountMemberController */
final class VerinoxAccountMemberRevocationTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_owner_can_revoke_an_accepted_member_and_the_action_is_audited(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox team', 'status' => 'active']);
        $ownerMembership = $this->membership($account, $owner, 'owner');
        $memberMembership = $this->membership($account, $member, 'member');
        Sanctum::actingAs($owner, [], 'user_api');

        $path = '/api/v1/verinox/customer-accounts/'.$account->id.'/members/'.$memberMembership->id;
        $body = [
            'reason' => 'The customer requested access removal.',
        ];
        $headers = ['Idempotency-Key' => 'verinox-member-remove-001'];

        $this->deleteJson($path, $body, $headers)
            ->assertOk()
            ->assertJsonPath('data.id', $memberMembership->id)
            ->assertJsonPath('data.status', 'revoked');
        $this->deleteJson($path, $body, $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'revoked');

        self::assertDatabaseHas('verinox_customer_account_members', ['id' => $memberMembership->id, 'status' => 'revoked']);
        self::assertDatabaseHas('verinox_customer_account_members', ['id' => $ownerMembership->id, 'status' => 'active']);
        $audit = AuditLog::query()->where('action', 'verinox.customer_account.member_removed')->first();
        self::assertNotNull($audit);
        self::assertNull($audit->auditable_id);
        self::assertSame($account->id, $audit->metadata['customer_account_id']);

        Sanctum::actingAs($member, [], 'user_api');
        $this->getJson('/api/v1/verinox/customer-accounts')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_owner_cannot_remove_the_owner_membership(): void
    {
        $owner = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox owner', 'status' => 'active']);
        $ownerMembership = $this->membership($account, $owner, 'owner');
        Sanctum::actingAs($owner, [], 'user_api');

        $this->deleteJson('/api/v1/verinox/customer-accounts/'.$account->id.'/members/'.$ownerMembership->id, [
            'reason' => 'Owner transfer is not available.',
        ], ['Idempotency-Key' => 'verinox-owner-remove-0001'])
            ->assertConflict();

        self::assertDatabaseHas('verinox_customer_account_members', ['id' => $ownerMembership->id, 'status' => 'active']);
        self::assertDatabaseMissing('audit_logs', ['action' => 'verinox.customer_account.member_removed']);
    }

    public function test_member_and_owner_of_another_account_cannot_remove_the_membership(): void
    {
        $owner = User::factory()->create();
        $otherOwner = User::factory()->create();
        $member = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create(['display_name' => 'First account', 'status' => 'active']);
        $otherAccount = VerinoxCustomerAccount::query()->create(['display_name' => 'Other account', 'status' => 'active']);
        $this->membership($account, $owner, 'owner');
        $memberMembership = $this->membership($account, $member, 'member');
        $this->membership($otherAccount, $otherOwner, 'owner');

        Sanctum::actingAs($otherOwner, [], 'user_api');
        $this->deleteJson('/api/v1/verinox/customer-accounts/'.$account->id.'/members/'.$memberMembership->id, [
            'reason' => 'Owner of another account.',
        ], ['Idempotency-Key' => 'verinox-cross-account-0001'])->assertNotFound();

        Sanctum::actingAs($member, [], 'user_api');
        $this->deleteJson('/api/v1/verinox/customer-accounts/'.$account->id.'/members/'.$memberMembership->id, [
            'reason' => 'A member cannot remove self.',
        ], ['Idempotency-Key' => 'verinox-member-self-0001'])->assertNotFound();

        self::assertDatabaseHas('verinox_customer_account_members', ['id' => $memberMembership->id, 'status' => 'active']);
        self::assertDatabaseMissing('audit_logs', ['action' => 'verinox.customer_account.member_removed']);
    }

    private function membership(VerinoxCustomerAccount $account, User $user, string $role): VerinoxCustomerAccountMember
    {
        return VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
            'joined_at' => now(),
        ]);
    }
}
