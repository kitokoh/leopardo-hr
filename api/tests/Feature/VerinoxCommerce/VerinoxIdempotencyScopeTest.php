<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

final class VerinoxIdempotencyScopeTest extends TestCase
{
    use RefreshTenantDatabase;

    public function test_customer_support_reply_persists_a_uuid_scope_longer_than_sixty_characters(): void
    {
        $owner = User::factory()->create();
        $account = VerinoxCustomerAccount::query()->create([
            'display_name' => 'Verinox support scope test',
            'status' => 'active',
        ]);
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $account->getKey(),
            'user_id' => $owner->getKey(),
            'role' => 'owner',
            'status' => 'active',
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($owner, [], 'user_api');

        $basePath = '/api/v1/verinox/customer-accounts/'.$account->getKey().'/support-tickets';
        $created = $this->postJson($basePath, [
            'subject' => 'Support scope length',
            'category' => 'technical',
            'message' => 'Please help with a long idempotency scope.',
        ], ['Idempotency-Key' => 'verinox-ticket-create-10663'])
            ->assertCreated();

        $ticket = (string) $created->json('data.id');
        $scope = 'verinox.support.reply:'.$owner->getKey().':'.$account->getKey().':'.$ticket;
        self::assertGreaterThan(60, strlen($scope));

        $this->postJson($basePath.'/'.$ticket.'/reply', [
            'message' => 'The support reply should persist safely.',
        ], ['Idempotency-Key' => 'verinox-ticket-reply-10663'])
            ->assertOk();

        $stored = DB::table('public.idempotency_keys')
            ->where('scope', $scope)
            ->where('idempotency_key', 'verinox-ticket-reply-10663')
            ->first();

        self::assertNotNull($stored);
        self::assertSame('completed', $stored->status);
    }
}
