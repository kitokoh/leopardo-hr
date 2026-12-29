<?php

declare(strict_types=1);

namespace Tests\Feature\VerinoxCommerce;

use App\Core\Auth\Domain\Models\User;
use App\Core\Auth\Infrastructure\Mail\VerinoxUserPasswordResetMail;
use App\Core\Tenant\Domain\Enums\PlatformRole;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use App\Modules\Platform\Infrastructure\Jobs\SendVerinoxSupportReplyViaPlatformSmtpJob;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccount;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

final class VerinoxLocalJourneyTest extends TestCase
{
    use RefreshTenantDatabase;

    private const ROOT = '/api/v1/verinox/customer-accounts';

    private const OPS = '/api/v1/platform/verinox/support-tickets';

    private const INBOX = '/api/v1/user/notifications';

    /** @return array{0: User, 1: VerinoxCustomerAccount} */
    private function customer(string $suffix): array
    {
        $u = User::factory()->create(['email' => 'verinox-qa-'.$suffix.'@example.test', 'email_verified_at' => now(), 'status' => 'active']);
        $a = VerinoxCustomerAccount::query()->create(['display_name' => 'Verinox QA '.$suffix, 'status' => 'active']);
        VerinoxCustomerAccountMember::query()->create([
            'customer_account_id' => $a->getKey(), 'user_id' => $u->getKey(), 'role' => 'owner', 'status' => 'active', 'joined_at' => now(),
        ]);

        return [$u, $a];
    }

    private function mailSetup(): void
    {
        config(['services.verinox.mail_from_address' => 'no-reply@example.test', 'services.verinox.console_url' => 'http://127.0.0.1:43421']);
        Mail::fake();
    }

    private function ticket(User $user, VerinoxCustomerAccount $account, string $suffix): string
    {
        Sanctum::actingAs($user, [], 'user_api');
        $res = $this->postJson(self::ROOT.'/'.$account->id.'/support-tickets', [
            'category' => 'technical', 'subject' => 'Synthetic VDS case '.$suffix, 'message' => 'Fictitious support request '.$suffix,
        ], ['Idempotency-Key' => 'verinox-qa-ticket-'.$suffix])->assertCreated();

        $ticketId = $res->json('data.id');
        self::assertIsString($ticketId);

        return $ticketId;
    }

    public function test_support_reply_is_scoped_and_email_preference_preserves_inbox(): void
    {
        $this->mailSetup();
        Bus::fake([SendVerinoxSupportReplyViaPlatformSmtpJob::class]);
        [$a, $accountA] = $this->customer('a');
        [$b, $accountB] = $this->customer('b');
        $ticketA = $this->ticket($a, $accountA, 'a');
        Sanctum::actingAs($a, [], 'user_api');
        $this->patchJson('/api/v1/verinox/notification-preferences', ['support_email_enabled' => false])->assertOk();
        $this->getJson('/api/v1/verinox/notification-preferences')->assertJsonPath('data.support_email_enabled', false);
        $ticketB = $this->ticket($b, $accountB, 'b');
        $this->getJson(self::ROOT.'/'.$accountA->id.'/support-tickets/'.$ticketA)->assertNotFound();
        $this->getJson(self::ROOT.'/'.$accountB->id.'/support-tickets/'.$ticketA)->assertNotFound();

        config(['platform.mfa_required' => true]);
        $operator = new SuperAdmin(['name' => 'Verinox QA support', 'email' => 'qa-support@example.test']);
        $operator->forceFill(['password_hash' => Hash::make('Fictitious.Qa.Password#83'), 'platform_role' => PlatformRole::Support->value])->save();
        Sanctum::actingAs($operator, ['*'], 'super_admin_api');
        $this->getJson(self::OPS)->assertForbidden();
        $operator->forceFill(['two_fa_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        Sanctum::actingAs($operator, ['*'], 'super_admin_api');
        $this->getJson(self::OPS.'/'.$ticketA)->assertOk()->assertJsonPath('data.id', $ticketA);
        $this->getJson('/api/v1/platform/verinox/customer-accounts')->assertForbidden();
        $reply = ['message' => 'Fictitious operator reply for isolated testing'];
        foreach ([$ticketA, $ticketA, $ticketB] as $id) {
            $this->postJson(self::OPS.'/'.$id.'/reply', $reply, ['Idempotency-Key' => 'verinox-qa-reply-'.$id])
                ->assertOk()->assertJsonPath('data.status', 'pending');
        }

        foreach ([[$a, $accountA, $ticketA], [$b, $accountB, $ticketB]] as [$user, $account, $ticket]) {
            Sanctum::actingAs($user, [], 'user_api');
            $notice = $this->getJson(self::INBOX)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.data.ticket_id', $ticket)->json('data.0.id');
            $this->getJson(self::ROOT.'/'.$account->id.'/support-tickets/'.$ticket)->assertOk()->assertJsonCount(2, 'data.messages');
            self::assertTrue(is_int($notice) || is_string($notice));
            $this->postJson(self::INBOX.'/'.$notice.'/read')->assertOk()->assertJsonPath('data.unread', 0);
        }
        Bus::assertDispatchedTimes(SendVerinoxSupportReplyViaPlatformSmtpJob::class, 1);
        Bus::assertDispatched(SendVerinoxSupportReplyViaPlatformSmtpJob::class, fn (SendVerinoxSupportReplyViaPlatformSmtpJob $job): bool => $job->recipient === $b->email
            && $job->clientId === $b->id);
        Mail::assertNothingOutgoing();
    }

    public function test_password_recovery_keeps_the_same_identity_account_and_existing_case(): void
    {
        $this->mailSetup();
        [$a, $accountA] = $this->customer('returning');
        [, $accountB] = $this->customer('other');
        $case = $this->ticket($a, $accountA, 'returning');
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/user/password/forgot', ['email' => $a->email])->assertAccepted();
        Mail::assertQueuedCount(1);
        $mail = Mail::queued(VerinoxUserPasswordResetMail::class)->first();
        self::assertInstanceOf(VerinoxUserPasswordResetMail::class, $mail);
        self::assertTrue($mail->hasTo($a->email));
        self::assertSame('http://127.0.0.1:43421/sifre-sifirla', $mail->resetUrl);
        $new = 'Fictitious.Qa.NewPassword#5028';
        $body = ['email' => $a->email, 'token' => $mail->token, 'password' => $new, 'password_confirmation' => $new];
        $this->postJson('/api/v1/user/password/reset', $body)->assertOk();
        $this->postJson('/api/v1/user/password/reset', $body)->assertUnprocessable();
        $this->app['auth']->forgetGuards();
        $signedIn = $this->postJson('/api/v1/user/login', ['email' => $a->email, 'password' => $new])->assertOk();
        $signedInId = $signedIn->json('data.id');
        self::assertTrue(is_int($signedInId) || is_string($signedInId));
        self::assertSame((string) $a->id, (string) $signedInId);
        $token = $signedIn->json('token');
        self::assertIsString($token);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson(self::ROOT)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $accountA->id);
        $this->getJson(self::ROOT.'/'.$accountA->id.'/support-tickets/'.$case)->assertOk()->assertJsonPath('data.id', $case);
        $this->getJson(self::ROOT.'/'.$accountB->id)->assertNotFound();
    }
}
