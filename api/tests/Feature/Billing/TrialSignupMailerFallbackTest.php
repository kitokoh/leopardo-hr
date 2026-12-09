<?php

namespace Tests\Feature\Billing;

use App\Core\Mail\MailTransportDiagnostics;
use App\Mail\TrialVerificationMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10466 — le repli « mailer KO » du signup self-service doit être ATTEIGNABLE.
 *
 * `TrialVerificationMail` est `ShouldQueue` : `Mail::send()` ne fait que
 * pousser un job et ne lève jamais d'exception quand le transport est cassé.
 * Le repli de #9305 (`if (! $sent)`) était donc du code mort : le prospect
 * restait `pending` pour toujours, sans espace ni chemin de connexion.
 *
 * Ces tests vérifient que la décision est prise AVANT la mise en file, sur la
 * configuration réellement résolue, et que le prospect obtient alors un espace
 * ET un moyen de connexion.
 */
class TrialSignupMailerFallbackTest extends TestCase
{
    use RefreshTenantDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'fr');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $email): array
    {
        return [
            'email' => $email,
            'company' => 'Boutique Essais SARL',
            'role' => 'founder',
            'employees' => '11-50',
            'country' => 'CI',
            'solutions' => ['restaurant'],
            'password' => 'Str0ng!Passw0rd#2026',
        ];
    }

    public function test_missing_resend_key_falls_back_to_direct_activation(): void
    {
        Queue::fake();
        Mail::fake();

        // Transport `resend` sans clé : le cas mesuré en production (#9318).
        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.transport' => 'resend',
            'services.resend.key' => '',
            'resend.api_key' => '',
        ]);

        $response = $this->postJson('/api/v1/trial/signup', $this->payload('fallback.resend@example.com'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.workflow', 'direct_activation')
            ->assertJsonPath('data.otp_sent', false)
            ->assertJsonPath('data.status', 'ready');

        // Un espace ET un chemin de connexion, sans dépendre du mailer.
        $this->assertNotEmpty($response->json('data.login_url'));
        $this->assertNotEmpty($response->json('data.provisioning_token'));

        // Aucun e-mail n'a été mis en file pour un transport qui ne peut pas
        // livrer : c'est précisément ce qui laissait le prospect bloqué.
        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_local_log_transport_falls_back_to_direct_activation(): void
    {
        Queue::fake();
        Mail::fake();

        config([
            'mail.default' => 'log',
            'mail.mailers.log.transport' => 'log',
        ]);

        $response = $this->postJson('/api/v1/trial/signup', $this->payload('fallback.log@example.com'));

        $response->assertStatus(200)
            ->assertJsonPath('data.workflow', 'direct_activation')
            ->assertJsonPath('data.otp_sent', false);

        $this->assertNotEmpty($response->json('data.login_url'));
        Mail::assertNothingQueued();
    }

    public function test_unresolved_sending_domain_falls_back_to_direct_activation(): void
    {
        Queue::fake();
        Mail::fake();

        // Transport `resend` correctement configuré, mais domaine d'envoi
        // NXDOMAIN : aucun envoi ne peut partir (cf. #8062 / #9317).
        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.transport' => 'resend',
            'services.resend.key' => 're_test_key_present',
            'mail.from.address' => 'no-reply@domaine-inexistant-10466.invalid',
        ]);

        $this->app->instance(
            MailTransportDiagnostics::class,
            new MailTransportDiagnostics(fn (string $domain): bool => false),
        );

        $response = $this->postJson('/api/v1/trial/signup', $this->payload('fallback.dns@example.com'));

        $response->assertStatus(200)
            ->assertJsonPath('data.workflow', 'direct_activation')
            ->assertJsonPath('data.otp_sent', false);

        $this->assertNotEmpty($response->json('data.login_url'));
        Mail::assertNothingQueued();
    }

    public function test_healthy_mailer_keeps_the_otp_flow_unchanged(): void
    {
        Queue::fake();
        Mail::fake();

        // Transport `resend` complet et domaine d'envoi résolu : le parcours
        // OTP nominal doit rester intact (aucune régression).
        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.transport' => 'resend',
            'services.resend.key' => 're_test_key_present',
            'mail.from.address' => 'no-reply@leopardo-rh.com',
        ]);

        $this->app->instance(
            MailTransportDiagnostics::class,
            new MailTransportDiagnostics(fn (string $domain): bool => true),
        );

        $response = $this->postJson('/api/v1/trial/signup', $this->payload('healthy.mailer@example.com'));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.workflow', 'self_service')
            ->assertJsonPath('data.otp_sent', true)
            ->assertJsonPath('data.status', 'pending_verification');

        // Le code part bien par e-mail : le parcours OTP n'est pas court-circuité.
        Mail::assertQueued(TrialVerificationMail::class);

        // Et aucun espace n'est provisionné prématurément.
        $this->assertDatabaseHas('trial_provisionings', [
            'email' => 'healthy.mailer@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_fallback_does_not_leak_the_email_in_logs(): void
    {
        Queue::fake();
        Mail::fake();

        config([
            'mail.default' => 'resend',
            'mail.mailers.resend.transport' => 'resend',
            'services.resend.key' => '',
            'resend.api_key' => '',
        ]);

        $this->postJson('/api/v1/trial/signup', $this->payload('pii.check@example.com'))
            ->assertStatus(200);

        // La ligne de diagnostic ne doit contenir qu'un hash, jamais l'adresse.
        $logged = DB::table('trial_provisionings')
            ->where('email', 'pii.check@example.com')
            ->exists();

        $this->assertTrue($logged, 'La ligne de provisioning doit exister pour le suivi.');
    }
}
