<?php

declare(strict_types=1);

namespace Tests\Feature\LeopardoPublic;

use App\Core\Auth\Domain\Contracts\SmsCodeSenderContract;
use App\Core\Auth\Domain\Models\AuditLog;
use App\Core\Auth\Domain\Models\Employee;
use App\Core\Auth\Domain\Models\User;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Connectors\Domain\Models\PlatformConnectorConnection;
use App\Modules\Notification\Application\Services\PublicConversationService;
use App\Modules\Notification\Domain\Models\ConversationThread;
use App\Modules\Platform\Application\Services\PublicNotificationService;
use App\Modules\Platform\Domain\Models\PublicNotification;
use App\Modules\Platform\Infrastructure\Jobs\SendVerinoxSupportReplyViaPlatformSmtpJob;
use App\Modules\Platform\Infrastructure\Jobs\SendVerinoxSupportReplyWhatsAppJob;
use App\Modules\Platform\Infrastructure\Mail\VerinoxSupportReplyMail;
use App\Modules\RestaurantManager\Application\Actions\TransitionOrderAction;
use App\Modules\RestaurantManager\Domain\Enums\OrderStatus;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderItem;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTaxRate;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxNotificationPreferenceController;
use App\Shared\Contracts\Notification\PublicClientNotifier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * COULOIR 16 — M3-bis (#9142) · Première habitude quotidienne.
 *
 * Couvre les critères d'acceptation de l'issue :
 *
 *   - une réponse de manager crée une notification in-app pour le client ;
 *   - un changement de statut d'activité crée une notification in-app ;
 *   - le client ne lit QUE ses notifications (vrai token + `Auth::forgetGuards()`) ;
 *   - une notification manquée ne fait jamais échouer l'écriture métier ;
 *   - aucune donnée personnelle dans le corps ;
 *   - le contrat partagé `PublicClientNotifier` est bien lié (pas d'import croisé).
 *
 * ⚠️ Ces tests s'exécutent sur les VRAIES migrations (`RefreshTenantDatabase`),
 * pas sur une fixture partielle : la table `public_notifications` et sa
 * contrainte d'unicité `(user_id, dedupe_key)` sont donc réellement vérifiées.
 */
class PublicNotificationTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private User $client;

    private User $otherClient;

    private Employee $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create([
            'country' => 'DZ',
            'currency' => 'DZD',
            'slug' => 'resto-notifs',
            'name' => 'Restaurant Notifications',
        ]);

        $this->client = User::factory()->create([
            'email' => 'client-notifs@example.test',
        ]);

        $this->otherClient = User::factory()->create([
            'email' => 'autre-notifs@example.test',
        ]);

        $this->manager = $this->createManager();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Autorisation : vrai token, guards oubliés
    // ─────────────────────────────────────────────────────────────────────────

    public function test_verinox_notification_preference_routes_use_the_expected_controller(): void
    {
        $actions = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_contains($route->uri(), 'verinox/notification-preferences')) {
                $actions[] = $route->getActionName();
            }
        }

        $this->assertContains(VerinoxNotificationPreferenceController::class.'@show', $actions);
        $this->assertContains(VerinoxNotificationPreferenceController::class.'@update', $actions);
    }

    public function test_notifications_require_a_real_user_api_token(): void
    {
        $this->getJson('/api/v1/user/notifications')->assertStatus(401);
        $this->postJson('/api/v1/user/notifications/1/read')->assertStatus(401);
        $this->postJson('/api/v1/user/notifications/read-all')->assertStatus(401);
    }

    public function test_the_inbox_is_empty_for_a_fresh_client(): void
    {
        $this->actingAsClient($this->client);

        $this->getJson('/api/v1/user/notifications')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.unread', 0);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Le client ne lit QUE ses notifications
    // ─────────────────────────────────────────────────────────────────────────

    public function test_a_client_never_sees_another_clients_notifications(): void
    {
        $this->notify($this->otherClient, 'thread:1:reply');

        $this->actingAsClient($this->client);

        $this->getJson('/api/v1/user/notifications')
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.unread', 0);
    }

    public function test_marking_another_clients_notification_returns_404_not_403(): void
    {
        $foreign = $this->notify($this->otherClient, 'thread:2:reply');

        $this->actingAsClient($this->client);

        // 404 et non 403 : un 403 confirmerait l'existence d'une notification
        // qui ne me concerne pas, et permettrait d'énumérer les identifiants.
        $this->postJson('/api/v1/user/notifications/'.$foreign->id.'/read')
            ->assertStatus(404);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Réponse d'un commerçant
    // ─────────────────────────────────────────────────────────────────────────

    public function test_a_merchant_reply_notifies_the_public_client(): void
    {
        $thread = $this->createPublicThread($this->client);

        $this->postManagerReply($thread, $this->manager, 'Bonjour, votre table est prête.');

        $this->assertDatabaseHas('public_notifications', [
            'user_id' => $this->client->id,
            'type' => PublicNotification::TYPE_MERCHANT_REPLY,
        ]);

        $this->actingAsClient($this->client);

        $this->getJson('/api/v1/user/notifications')
            ->assertOk()
            ->assertJsonPath('meta.unread', 1)
            ->assertJsonPath('data.0.type', PublicNotification::TYPE_MERCHANT_REPLY);
    }

    public function test_replaying_the_same_reply_does_not_duplicate_the_notification(): void
    {
        $thread = $this->createPublicThread($this->client);

        $this->postManagerReply($thread, $this->manager, 'Première réponse.');
        $this->postManagerReply($thread, $this->manager, 'Deuxième réponse.');

        // La clé de dédoublonnage est `thread:<id>:reply` : deux réponses sur le
        // même fil ne créent qu'UNE notification tant qu'elle n'est pas lue.
        $this->assertSame(
            1,
            PublicNotification::query()
                ->where('user_id', $this->client->id)
                ->where('type', PublicNotification::TYPE_MERCHANT_REPLY)
                ->count(),
        );
    }

    public function test_a_verified_verinox_customer_gets_one_generic_email_for_a_support_reply(): void
    {
        Mail::fake();
        config([
            'services.verinox.mail_from_address' => 'support@verinox.test',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);

        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);
        $accountId = 'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4';
        $ticketId = 'f55320c3-0ca6-412b-9eaf-4a4d11772e19';

        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, $accountId, $ticketId, 8801));
        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, $accountId, $ticketId, 8801));

        Mail::assertQueuedCount(1);
        Mail::assertQueued(VerinoxSupportReplyMail::class, function (VerinoxSupportReplyMail $mail) use ($accountId): bool {
            $this->assertSame('https://panel.verinox.test/hesap/'.$accountId, $mail->portalUrl);
            $this->assertStringContainsString('réponse', mb_strtolower($mail->title));
            $this->assertStringNotContainsString('@', $mail->body);
            $this->assertStringNotContainsString('f55320c3', $mail->portalUrl);

            return true;
        });
    }

    public function test_queued_verinox_mail_checks_consent_and_verified_recipient_at_delivery(): void
    {
        Mail::fake();
        config([
            'services.verinox.mail_from_address' => 'support@verinox.test',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);
        $this->client->forceFill(['status' => 'active', 'email_verified_at' => now()])->save();
        $original = $this->client->email;
        $service = $this->app->make(PublicNotificationService::class);
        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, 'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4', 'f55320c3-0ca6-412b-9eaf-4a4d11772e19', 8861));
        $mail = Mail::queued(VerinoxSupportReplyMail::class)->sole();
        $this->assertInstanceOf(VerinoxSupportReplyMail::class, $mail);
        $this->assertSame((int) $this->client->id, $mail->clientId);
        $this->assertSame($original, $mail->recipientAtEnqueue);

        // Unchanged positive control reaches the actual send boundary.
        /** @var \Illuminate\Contracts\Mail\Mailer&\Mockery\MockInterface $mailer */
        $mailer = \Mockery::mock(\Illuminate\Contracts\Mail\Mailer::class);
        $mailer->shouldReceive('send')->once()->andReturnNull();
        $mail->send($mailer);

        /** @var \Illuminate\Contracts\Mail\Mailer&\Mockery\MockInterface $blockedMailer */
        $blockedMailer = \Mockery::mock(\Illuminate\Contracts\Mail\Mailer::class);
        $blockedMailer->shouldNotReceive('send');

        DB::table('verinox_notification_preferences')->updateOrInsert(
            ['user_id' => $this->client->id],
            ['support_email_enabled' => false, 'created_at' => now(), 'updated_at' => now()],
        );
        $this->assertNull($mail->send($blockedMailer));
        DB::table('verinox_notification_preferences')->where('user_id', $this->client->id)->update(['support_email_enabled' => true]);

        $this->client->forceFill(['email' => 'replacement-notifs@example.test', 'email_verified_at' => now()])->save();
        $this->assertNull($mail->send($blockedMailer));
        $this->client->forceFill(['email' => $original, 'email_verified_at' => null])->save();
        $this->assertNull($mail->send($blockedMailer));

        $this->client->forceFill(['email_verified_at' => now()])->save();
        $legacy = (new VerinoxSupportReplyMail('Legacy', 'Generic', 'https://panel.verinox.test'))->to($original);
        $this->assertNull($legacy->send($blockedMailer));
        $this->assertSame(1, PublicNotification::query()->where('user_id', $this->client->id)
            ->where('type', PublicNotification::TYPE_VERINOX_SUPPORT_REPLY)->count());
    }

    public function test_platform_support_email_revocation_precedes_transport_resolution(): void
    {
        Mail::fake();
        Bus::fake();
        config([
            'services.verinox.mail_from_address' => 'support@verinox.test',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);
        $this->client->forceFill(['status' => 'active', 'email_verified_at' => now()])->save();
        PlatformConnectorConnection::query()->create([
            'catalog_key' => 'smtp_transactional',
            'label' => 'SMTP plateforme',
            'status' => 'active',
            'config' => [
                'host' => 'smtp.example.com', 'port' => '587', 'encryption' => 'starttls',
                'from_address' => 'support@verinox.test', 'from_name' => 'Verinox Support',
            ],
            'secrets' => ['username' => 'smtp-user', 'password' => 'smtp-secret'],
            'is_default' => true,
        ]);
        $service = $this->app->make(PublicNotificationService::class);
        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, 'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4', 'f55320c3-0ca6-412b-9eaf-4a4d11772e19', 8862));
        $job = Bus::dispatched(SendVerinoxSupportReplyViaPlatformSmtpJob::class)->sole();
        $this->assertInstanceOf(SendVerinoxSupportReplyViaPlatformSmtpJob::class, $job);
        $this->assertSame((int) $this->client->id, $job->clientId);

        // An opted-out job must not even resolve the active SMTP connector.
        /** @var \App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider&\Mockery\MockInterface $provider */
        $provider = \Mockery::mock(\App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider::class);
        $provider->shouldNotReceive('current');
        /** @var \App\Shared\Services\OutboundSmtpTransportFactory&\Mockery\MockInterface $factory */
        $factory = \Mockery::mock(\App\Shared\Services\OutboundSmtpTransportFactory::class);
        $factory->shouldNotReceive('make');
        /** @var \App\Core\Auth\Domain\Contracts\VerinoxMailSettings&\Mockery\MockInterface $settings */
        $settings = \Mockery::mock(\App\Core\Auth\Domain\Contracts\VerinoxMailSettings::class);
        $settings->shouldNotReceive('ready');
        DB::table('verinox_notification_preferences')->updateOrInsert(
            ['user_id' => $this->client->id],
            ['support_email_enabled' => false, 'created_at' => now(), 'updated_at' => now()],
        );
        $job->handle($provider, $factory, $settings);
        $legacy = new SendVerinoxSupportReplyViaPlatformSmtpJob($this->client->email, 'fr', 'Legacy', 'Generic', 'https://panel.verinox.test');
        $legacy->handle($provider, $factory, $settings);
        Mail::assertNothingOutgoing();
        $this->assertSame(1, PublicNotification::query()->where('user_id', $this->client->id)
            ->where('type', PublicNotification::TYPE_VERINOX_SUPPORT_REPLY)->count());
    }

    public function test_platform_smtp_connector_can_send_support_replies_without_environment_mail_credentials(): void
    {
        Mail::fake();
        Bus::fake();
        config([
            'services.verinox.mail_from_address' => '',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);

        PlatformConnectorConnection::query()->create([
            'catalog_key' => 'smtp_transactional',
            'label' => 'SMTP plateforme',
            'status' => 'active',
            'config' => [
                'host' => 'smtp.example.com',
                'port' => '587',
                'encryption' => 'starttls',
                'from_address' => 'support@verinox.test',
                'from_name' => 'Verinox Support',
            ],
            'secrets' => ['username' => 'smtp-user', 'password' => 'smtp-secret'],
            'is_default' => true,
        ]);

        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);
        $accountId = 'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4';

        $this->assertTrue($service->notifyVerinoxSupportReply(
            (int) $this->client->id,
            $accountId,
            'f55320c3-0ca6-412b-9eaf-4a4d11772e19',
            8803,
        ));

        Bus::assertDispatched(SendVerinoxSupportReplyViaPlatformSmtpJob::class, fn (SendVerinoxSupportReplyViaPlatformSmtpJob $job): bool => $job->recipient === $this->client->email
            && $job->portalUrl === 'https://panel.verinox.test/hesap/'.$accountId);
        Mail::assertNothingQueued();
    }

    public function test_verinox_support_email_is_not_queued_for_an_unverified_address(): void
    {
        Mail::fake();
        $this->client->forceFill(['email_verified_at' => null])->save();
        config([
            'services.verinox.mail_from_address' => 'support@verinox.test',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);

        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);

        $this->assertTrue($service->notifyVerinoxSupportReply(
            (int) $this->client->id,
            'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4',
            'f55320c3-0ca6-412b-9eaf-4a4d11772e19',
            8802,
        ));

        Mail::assertNothingOutgoing();
        $this->assertDatabaseHas('public_notifications', [
            'user_id' => $this->client->id,
            'type' => PublicNotification::TYPE_VERINOX_SUPPORT_REPLY,
        ]);
    }

    public function test_a_verinox_customer_can_update_their_support_email_preference(): void
    {
        $this->actingAsClient($this->client);

        $this->getJson('/api/v1/verinox/notification-preferences')
            ->assertOk()
            ->assertJsonPath('data.support_email_enabled', true)
            ->assertJsonPath('data.support_whatsapp_enabled', false)
            ->assertJsonPath('data.whatsapp_available', false);

        $this->patchJson('/api/v1/verinox/notification-preferences', ['support_email_enabled' => false])
            ->assertOk()
            ->assertJsonPath('data.support_email_enabled', false);

        $this->assertDatabaseHas('verinox_notification_preferences', [
            'user_id' => $this->client->id,
            'support_email_enabled' => false,
        ]);
        $audit = AuditLog::query()
            ->where('action', 'verinox.notification_preferences.updated')
            ->where('user_id', $this->client->id)
            ->firstOrFail();
        $this->assertSame(['support_email_enabled' => true], $audit->old_values);
        $this->assertSame(['support_email_enabled' => false], $audit->new_values);
    }

    public function test_verinox_support_whatsapp_requires_a_verified_phone_and_platform_connection(): void
    {
        $this->actingAsClient($this->client);

        $this->patchJson('/api/v1/verinox/notification-preferences', ['support_whatsapp_enabled' => true])
            ->assertStatus(422);

        $this->client->forceFill([
            'phone_e164' => '+15555550123',
            'phone_verified_at' => now(),
        ])->save();
        PlatformConnectorConnection::query()->create([
            'catalog_key' => 'whatsapp_business',
            'label' => 'WhatsApp plateforme',
            'status' => 'active',
            'config' => [
                'phone_number_id' => '12345678901',
                'template_name' => 'verinox_support_notice',
                'language_code' => 'en_US',
            ],
            'secrets' => ['access_token' => 'test-access-token'],
            'is_default' => true,
        ]);

        // A new HTTP request creates a fresh auth guard in production; reset
        // Laravel's cached test guard after changing the persisted phone.
        Auth::forgetGuards();

        $this->getJson('/api/v1/verinox/notification-preferences')
            ->assertOk()
            ->assertJsonPath('data.whatsapp_available', true)
            ->assertJsonPath('data.whatsapp_phone_verified', true);

        $this->patchJson('/api/v1/verinox/notification-preferences', ['support_whatsapp_enabled' => true])
            ->assertOk()
            ->assertJsonPath('data.support_whatsapp_enabled', true);

        $audit = AuditLog::query()
            ->where('action', 'verinox.notification_preferences.updated')
            ->where('user_id', $this->client->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['support_whatsapp_enabled' => false], $audit->old_values);
        $this->assertSame(['support_whatsapp_enabled' => true], $audit->new_values);
    }

    public function test_an_opted_in_customer_gets_only_one_queued_whatsapp_support_notice(): void
    {
        Bus::fake();
        $this->client->forceFill([
            'phone_e164' => '+15555550123',
            'phone_verified_at' => now(),
        ])->save();
        PlatformConnectorConnection::query()->create([
            'catalog_key' => 'whatsapp_business',
            'label' => 'WhatsApp plateforme',
            'status' => 'active',
            'config' => [
                'phone_number_id' => '12345678901',
                'template_name' => 'verinox_support_notice',
                'language_code' => 'en_US',
            ],
            'secrets' => ['access_token' => 'test-access-token'],
            'is_default' => true,
        ]);
        DB::table('verinox_notification_preferences')->insert([
            'user_id' => $this->client->id,
            'support_email_enabled' => false,
            'support_whatsapp_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);
        $accountId = 'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4';
        $ticketId = 'f55320c3-0ca6-412b-9eaf-4a4d11772e19';
        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, $accountId, $ticketId, 8899));
        $this->assertTrue($service->notifyVerinoxSupportReply((int) $this->client->id, $accountId, $ticketId, 8899));

        Bus::assertDispatchedTimes(SendVerinoxSupportReplyWhatsAppJob::class, 1);
        Bus::assertDispatched(SendVerinoxSupportReplyWhatsAppJob::class, fn (SendVerinoxSupportReplyWhatsAppJob $job): bool => $job->clientId === (int) $this->client->id);
    }

    public function test_a_customer_can_attach_a_phone_only_after_sms_verification_and_password_reauthentication(): void
    {
        $this->client->forceFill([
            'phone' => '+15555550122',
            'phone_e164' => '+15555550122',
            'phone_verified_at' => now(),
        ])->save();
        DB::table('verinox_notification_preferences')->insert([
            'user_id' => $this->client->id,
            'support_email_enabled' => true,
            'support_whatsapp_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sentCode = null;
        $sms = \Mockery::mock(SmsCodeSenderContract::class);
        $sms->shouldReceive('isConfigured')->once()->andReturn(true);
        $sms->shouldReceive('send')->once()
            ->with('+15555550123', \Mockery::type('string'), 'fr')
            ->andReturnUsing(function (string $phone, string $code, string $locale) use (&$sentCode): string {
                $sentCode = $code;

                return 'trace-phone-verification';
            });
        $this->app->instance(SmsCodeSenderContract::class, $sms);
        $this->actingAsClient($this->client);

        $this->postJson('/api/v1/user/phone/verification/request', [
            'phone_e164' => '+15555550123',
            'current_password' => 'incorrect',
        ])->assertStatus(422);

        $this->postJson('/api/v1/user/phone/verification/request', [
            'phone_e164' => '+15555550123',
            'current_password' => 'password',
        ])->assertStatus(202)->assertJsonPath('data.code_sent', true);

        $this->assertIsString($sentCode);
        $this->postJson('/api/v1/user/phone/verification/verify', [
            'phone_e164' => '+15555550123',
            'current_password' => 'password',
            'code' => $sentCode,
        ])->assertOk()->assertJsonPath('data.phone_e164', '+15555550123');

        $this->assertDatabaseHas('users', [
            'id' => $this->client->id,
            'phone_e164' => '+15555550123',
        ]);
        $audit = AuditLog::query()->where('action', 'auth.public_phone.verified')->where('auditable_id', $this->client->id)->firstOrFail();
        $this->assertSame([], $audit->old_values);
        $this->assertSame([], $audit->new_values);
        $this->assertSame(['phone', 'phone_e164', 'phone_verified_at'], $audit->metadata['changed_fields']);
        $this->assertDatabaseHas('verinox_notification_preferences', [
            'user_id' => $this->client->id,
            'support_whatsapp_enabled' => false,
        ]);
    }

    public function test_changing_the_legacy_profile_phone_revokes_its_verified_phone_status(): void
    {
        $this->client->forceFill([
            'phone' => '+15555550123',
            'phone_e164' => '+15555550123',
            'phone_verified_at' => now(),
        ])->save();
        DB::table('verinox_notification_preferences')->insert([
            'user_id' => $this->client->id,
            'support_email_enabled' => true,
            'support_whatsapp_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAsClient($this->client);

        $this->patchJson('/api/v1/user/profile', ['phone' => '+15555550124'])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $this->client->id,
            'phone' => '+15555550124',
            'phone_e164' => null,
            'phone_verified_at' => null,
        ]);
        $this->assertDatabaseHas('verinox_notification_preferences', [
            'user_id' => $this->client->id,
            'support_whatsapp_enabled' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->client->id,
            'action' => 'verinox.notification_preferences.whatsapp_revoked_after_phone_change',
        ]);
    }

    public function test_customer_email_opt_out_keeps_the_in_app_support_notification(): void
    {
        Mail::fake();
        DB::table('verinox_notification_preferences')->insert([
            'user_id' => $this->client->id,
            'support_email_enabled' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        config([
            'services.verinox.mail_from_address' => 'support@verinox.test',
            'services.verinox.console_url' => 'https://panel.verinox.test',
        ]);

        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);
        $this->assertTrue($service->notifyVerinoxSupportReply(
            (int) $this->client->id,
            'cb368a45-d47a-4d8e-98ab-cfe9dfc774b4',
            'f55320c3-0ca6-412b-9eaf-4a4d11772e19',
            8803,
        ));

        Mail::assertNothingOutgoing();
        $this->assertDatabaseHas('public_notifications', [
            'user_id' => $this->client->id,
            'type' => PublicNotification::TYPE_VERINOX_SUPPORT_REPLY,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Suivi de commande
    // ─────────────────────────────────────────────────────────────────────────

    public function test_an_order_status_change_notifies_the_public_client(): void
    {
        $order = $this->createOrder($this->client, 'RST-SUIVI');

        $this->transition($order, OrderStatus::IN_PREPARATION);

        $this->assertDatabaseHas('public_notifications', [
            'user_id' => $this->client->id,
            'type' => PublicNotification::TYPE_ACTIVITY_STATUS,
        ]);

        $this->actingAsClient($this->client);

        $this->getJson('/api/v1/user/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.data.external_ref', 'RST-SUIVI')
            ->assertJsonPath('data.0.data.status', 'in_preparation');
    }

    public function test_an_order_without_a_public_client_notifies_nobody(): void
    {
        $order = $this->createOrder(null, 'RST-COMPTOIR');

        $this->transition($order, OrderStatus::IN_PREPARATION);

        // Une commande passée au comptoir n'a pas de destinataire : c'est le
        // cas majoritaire, et il ne doit produire aucune ligne.
        $this->assertSame(0, PublicNotification::query()->count());
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Marquage comme lu
    // ─────────────────────────────────────────────────────────────────────────

    public function test_marking_a_notification_as_read_decrements_the_badge(): void
    {
        $notification = $this->notify($this->client, 'thread:3:reply');

        $this->actingAsClient($this->client);

        $this->postJson('/api/v1/user/notifications/'.$notification->id.'/read')
            ->assertOk()
            ->assertJsonPath('data.unread', 0);

        $this->assertNotNull($notification->fresh()?->read_at);
    }

    public function test_marking_all_as_read_clears_the_badge(): void
    {
        $this->notify($this->client, 'thread:4:reply');
        $this->notify($this->client, 'activity:restaurant:RST-A:ready');

        $this->actingAsClient($this->client);

        $this->postJson('/api/v1/user/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.updated', 2)
            ->assertJsonPath('data.unread', 0);
    }

    public function test_reading_twice_keeps_the_first_read_date(): void
    {
        $notification = $this->notify($this->client, 'thread:5:reply');

        $this->actingAsClient($this->client);

        $this->postJson('/api/v1/user/notifications/'.$notification->id.'/read')->assertOk();
        $firstRead = $notification->fresh()?->read_at;

        $this->postJson('/api/v1/user/notifications/'.$notification->id.'/read')->assertOk();

        // C'est la date de PREMIÈRE lecture qui mesure l'habitude (retour J7) :
        // relire ne doit pas la déplacer.
        $this->assertEquals($firstRead, $notification->fresh()?->read_at);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Aucune donnée personnelle
    // ─────────────────────────────────────────────────────────────────────────

    public function test_the_notification_body_carries_no_personal_data(): void
    {
        $order = $this->createOrder($this->client, 'RST-PII');

        $this->transition($order, OrderStatus::IN_PREPARATION);

        $notification = PublicNotification::query()
            ->where('user_id', $this->client->id)
            ->firstOrFail();

        $haystack = $notification->title.' '.$notification->body.' '.json_encode($notification->data);

        // Ni e-mail, ni téléphone, ni prix : le corps ne porte que le nom
        // commercial, la référence publique et le statut traduit.
        $this->assertStringNotContainsString('@', $haystack);
        $this->assertStringNotContainsString('1200', $haystack);
        $this->assertStringNotContainsString('DZD', $haystack);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Le contrat partagé est bien lié
    // ─────────────────────────────────────────────────────────────────────────

    public function test_the_shared_contract_resolves_to_the_platform_service(): void
    {
        // Une verticale (BC-25) ne dépend que de l'interface : si le binding
        // disparaissait, la notification de suivi de commande cesserait
        // silencieusement de fonctionner (best-effort) — d'où ce test.
        $this->assertInstanceOf(
            PublicNotificationService::class,
            $this->app->make(PublicClientNotifier::class),
        );
    }

    public function test_the_contract_returns_false_for_an_unknown_client(): void
    {
        /** @var PublicClientNotifier $notifier */
        $notifier = $this->app->make(PublicClientNotifier::class);

        $this->assertFalse($notifier->notifyActivityStatus(
            clientId: 999999999,
            merchantName: 'Restaurant Notifications',
            vertical: 'restaurant',
            activityType: 'order',
            externalRef: 'RST-INCONNU',
            status: 'ready',
        ));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Authentifie le client avec un VRAI token Sanctum sur le guard `user_api`.
     *
     * `Auth::forgetGuards()` est indispensable : sans lui, un guard résolu lors
     * d'un test précédent resterait en cache et le test suivant s'exécuterait
     * avec l'identité du précédent — c'est exactement le faux positif que le
     * critère d'acceptation vise.
     */
    private function actingAsClient(User $client): void
    {
        Auth::forgetGuards();

        $token = $client->createToken('m3-bis-test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token);

        Auth::forgetGuards();
    }

    /**
     * Écrit une notification directement via le service (sans passer par un
     * fil ni une commande) — utile pour les tests d'autorisation.
     */
    private function notify(User $client, string $dedupeKey): PublicNotification
    {
        /** @var PublicNotificationService $service */
        $service = $this->app->make(PublicNotificationService::class);

        $notification = $service->notifyMerchantReply(
            client: $client,
            merchantName: 'Restaurant Notifications',
            threadId: (int) preg_replace('/\D/', '', $dedupeKey),
            companyId: (string) $this->company->id,
        );

        $this->assertInstanceOf(PublicNotification::class, $notification);

        return $notification;
    }

    /**
     * Poste une réponse de manager sur un fil public, DANS le contexte tenant.
     *
     * `postFromManager()` écrit dans les tables du tenant (`conversation_threads`,
     * `conversation_messages`) : sans `withinTenant`, la requête partirait sur le
     * `search_path` courant et échouerait.
     */
    private function postManagerReply(ConversationThread $thread, Employee $manager, string $body): void
    {
        /** @var TenantManager $tenants */
        $tenants = $this->app->make(TenantManager::class);

        $tenants->withinTenant($this->company, function () use ($thread, $manager, $body): void {
            /** @var PublicConversationService $conversations */
            $conversations = $this->app->make(PublicConversationService::class);

            $conversations->postFromManager($thread, $manager, $body);
        });
    }

    /**
     * Crée un fil public rattaché au client donné, dans le schéma du tenant.
     */
    private function createPublicThread(User $client): ConversationThread
    {
        /** @var TenantManager $tenants */
        $tenants = $this->app->make(TenantManager::class);

        return $tenants->withinTenant($this->company, function () use ($client): ConversationThread {
            /** @var ConversationThread $thread */
            $thread = ConversationThread::query()->create([
                'company_id' => $this->company->id,
                // Aucun employé propriétaire : le fil appartient au tenant, pas
                // à une personne (`employee_id` nullable depuis #8760).
                'employee_id' => null,
                'manager_id' => null,
                'kind' => ConversationThread::KIND_PUBLIC,
                'title' => 'Conversation avec Restaurant Notifications',
                'status' => 'open',
                'public_client_id' => $client->id,
                'public_target_slug' => 'resto-notifs',
            ]);

            return $thread;
        });
    }

    /**
     * Crée un employé manager dans le tenant (l'auteur de la réponse).
     */
    private function createManager(): Employee
    {
        /** @var TenantManager $tenants */
        $tenants = $this->app->make(TenantManager::class);

        return $tenants->withinTenant($this->company, function (): Employee {
            /** @var Employee $employee */
            $employee = Employee::factory()->create([
                'company_id' => $this->company->id,
                // `hasParticipant()` exige `isManager()` sur un fil public :
                // un simple employé du même tenant n'y répond pas (#8760).
                'role' => 'manager',
                'manager_role' => 'principal',
            ]);

            return $employee;
        });
    }

    /**
     * Crée une commande restaurant réelle dans le schéma du tenant.
     *
     * `$owner` à `null` simule une commande passée au comptoir (aucun client
     * public rattaché).
     */
    private function createOrder(?User $owner, string $reference): RestaurantOrder
    {
        /** @var TenantManager $tenants */
        $tenants = $this->app->make(TenantManager::class);

        return $tenants->withinTenant($this->company, function () use ($owner, $reference): RestaurantOrder {
            // Une commande réelle exige une branche, un taux de taxe et au moins
            // une ligne active : `TransitionOrderAction` décrémente le stock à
            // la confirmation et refuse une commande sans ligne active.
            $branch = RestaurantBranch::factory()->create();
            $taxRate = RestaurantTaxRate::factory()->create(['rate_bps' => 0]);
            $product = RestaurantProduct::factory()->create([
                'branch_id' => $branch->id,
                'price_minor' => 1200,
                'currency' => $branch->currency,
                'tax_rate_id' => $taxRate->id,
                'is_available' => true,
            ]);

            /** @var RestaurantOrder $order */
            $order = RestaurantOrder::factory()->create([
                'branch_id' => $branch->id,
                'reference' => $reference,
                'status' => 'open',
                'currency' => $branch->currency,
                'public_client_id' => $owner?->id,
            ]);

            RestaurantOrderItem::query()->create([
                'company_id' => $this->company->id,
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price_minor' => 1200,
                'line_total_minor' => 1200,
                'tax_minor' => 0,
                'status' => 'active',
                'line_index' => 1,
            ]);

            return $order;
        });
    }

    /**
     * Exécute une transition d'état sur la commande, dans le tenant.
     */
    private function transition(RestaurantOrder $order, OrderStatus $target): void
    {
        /** @var TenantManager $tenants */
        $tenants = $this->app->make(TenantManager::class);

        $tenants->withinTenant($this->company, function () use ($order, $target): void {
            /** @var TransitionOrderAction $action */
            $action = $this->app->make(TransitionOrderAction::class);

            $action->execute($this->manager, $order, $target);
        });
    }
}
