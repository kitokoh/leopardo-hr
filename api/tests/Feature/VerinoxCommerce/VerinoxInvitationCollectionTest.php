<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountInvitation;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

final class VerinoxInvitationCollectionTest extends TestCase
{
    use RefreshTenantDatabase;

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
        $this->membership($account, $owner, 'owner');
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
            $this->membership($account, $member, 'member');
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

    private function membership(VerinoxCustomerAccount $account, User $user, string $role): void
    {
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->getKey(),
            'user_id' => $user->getKey(),
            'role' => $role,
            'status' => 'active',
            'joined_at' => now(),
        ]);
    }

    private function applicationKey(): string
    {
        $key = (string) config('app.key');

        return str_starts_with($key, 'base64:')
            ? (base64_decode(substr($key, 7), true) ?: '')
            : $key;
    }
}
