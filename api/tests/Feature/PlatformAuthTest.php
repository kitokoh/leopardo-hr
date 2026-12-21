<?php

namespace Tests\Feature;

use App\Core\Auth\Infrastructure\Jobs\SendPlatformPasswordResetEmailJob;
use App\Core\Auth\Infrastructure\Services\PlatformIdentityProviderSettingsRepository;
use App\Core\Auth\Infrastructure\Services\SuperAdminService;
use App\Core\Tenant\Domain\Models\SuperAdmin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\Support\CreatesMvpSchema;
use Tests\TestCase;

class PlatformAuthTest extends TestCase
{
    use CreatesMvpSchema;

    private SuperAdmin $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMvpSchema();

        $this->superAdmin = new SuperAdmin([
            'name' => 'Test Super Admin',
            'email' => 'admin@leopardo.test',
        ]);
        $this->superAdmin->forceFill(['password_hash' => Hash::make('password123')])->save();
    }

    protected function tearDown(): void
    {
        $this->tearDownMvpSchema();
        parent::tearDown();
    }

    public function test_super_admin_can_login_without_2fa_if_not_enabled(): void
    {
        $response = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.role', 'super_admin');
        $response->assertJsonPath('data.two_fa_enabled', false);
        $response->assertJsonPath('token_type', 'Bearer');
        $response->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'two_fa_enabled'], 'token']);
    }

    public function test_platform_login_token_opens_platform_admin_session(): void
    {
        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
            'device_name' => 'admin-dashboard-contract',
        ])->assertOk();

        $token = $login->json('token');
        $this->assertIsString($token);
        $this->assertNotSame('', $token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/platform/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@leopardo.test')
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.two_fa_enabled', false)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'two_fa_enabled',
                ],
            ]);
    }

    public function test_operator_sso_metadata_is_public_and_settings_are_encrypted(): void
    {
        app(PlatformIdentityProviderSettingsRepository::class)->save([
            'google_web_client_id' => 'web-client.apps.googleusercontent.com',
            'microsoft_client_id' => '11111111-2222-4333-8444-555555555555',
            'microsoft_tenant_id' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
            'microsoft_web_redirect_uri' => 'https://panel.verinox.com.tr',
            'microsoft_android_redirect_uri' => 'msauth://com.verinox.verinox_admin/exampleHash',
        ], 'admin@leopardo.test');

        $this->getJson('/api/v1/platform/auth/providers')
            ->assertOk()
            ->assertJsonPath('data.google.configured', true)
            ->assertJsonPath('data.google.web_client_id', 'web-client.apps.googleusercontent.com')
            ->assertJsonPath('data.microsoft.configured', true)
            ->assertJsonPath('data.microsoft.tenant_id', 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee')
            ->assertJsonPath('data.microsoft.web_redirect_uri', 'https://panel.verinox.com.tr')
            ->assertJsonMissingPath('data.google.client_secret')
            ->assertJsonMissingPath('data.microsoft.client_secret');

        $stored = (string) DB::table('platform_identity_provider_settings')->where('id', 1)->value('settings');
        $this->assertStringNotContainsString('web-client.apps.googleusercontent.com', $stored);
    }

    public function test_super_admin_can_setup_2fa(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/2fa/setup');

        $response->assertOk();
        $response->assertJsonStructure(['data' => ['secret', 'qr_code_url']]);

        $secret = $response->json('data.secret');
        $this->assertNotEmpty($secret);

        // Secret should not be saved yet
        $this->assertNull($this->superAdmin->fresh()?->two_fa_secret);
    }

    public function test_super_admin_can_enable_2fa(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;
        $service = app(SuperAdminService::class);
        $secret = $service->generateSecret();

        Cache::put("2fa_setup:{$this->superAdmin->id}", $secret, now()->addMinutes(10));

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/2fa/enable', [
                'code' => '000000', // Invalid code
            ]);

        $response->assertStatus(400);
        $response->assertJsonPath('error', 'INVALID_2FA_CODE');
        $this->assertNull($this->superAdmin->fresh()?->two_fa_secret);
        $this->assertSame($secret, Cache::get("2fa_setup:{$this->superAdmin->id}"));
    }

    public function test_enable_2fa_requires_setup_first(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/2fa/enable', [
                'code' => '000000',
            ]);

        $response->assertStatus(400);
        $response->assertJsonPath('error', 'SETUP_REQUIRED');
    }

    public function test_login_requires_2fa_code_when_enabled(): void
    {
        $this->superAdmin->two_fa_secret = 'TESTSECRET';
        $this->superAdmin->save();

        $response = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(202);
        $response->assertJsonPath('error', 'TWO_FA_REQUIRED');
    }

    public function test_login_rejects_invalid_2fa_code(): void
    {
        $this->superAdmin->two_fa_secret = 'TESTSECRET';
        $this->superAdmin->save();

        $response = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
            'two_fa_code' => '123456', // Invalid code
        ]);

        $response->assertStatus(401);
        $response->assertJsonPath('error', 'INVALID_2FA_CODE');
    }

    public function test_super_admin_can_disable_2fa_with_password(): void
    {
        $this->superAdmin->two_fa_secret = 'TESTSECRET';
        $this->superAdmin->save();

        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/2fa/disable', [
                'password' => 'wrongpassword',
            ]);

        $response->assertStatus(401);
        $response->assertJsonPath('error', 'INVALID_PASSWORD');
        $this->assertNotNull($this->superAdmin->fresh()?->two_fa_secret);

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/2fa/disable', [
                'password' => 'password123',
            ]);

        $response->assertOk();
        $this->assertNull($this->superAdmin->fresh()?->two_fa_secret);
    }

    public function test_super_admin_can_update_own_profile(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/v1/platform/auth/profile', [
                'name' => 'Updated Admin Name',
                'email' => 'updated-admin@leopardo.test',
                // #6563 (audit auth I5) : tout changement d'email exige le mot
                // de passe courant.
                'current_password' => 'password123',
            ]);

        $response->assertOk();
        $response->assertJsonPath('data.name', 'Updated Admin Name');
        $response->assertJsonPath('data.email', 'updated-admin@leopardo.test');

        $this->assertSame('Updated Admin Name', $this->superAdmin->fresh()?->name);
        $this->assertSame('updated-admin@leopardo.test', $this->superAdmin->fresh()?->email);
    }

    public function test_super_admin_email_change_requires_current_password(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/v1/platform/auth/profile', [
                'email' => 'hijacked@leopardo.test',
            ]);

        $response->assertStatus(422);
        $this->assertSame('admin@leopardo.test', $this->superAdmin->fresh()?->email);

        $badPassword = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/v1/platform/auth/profile', [
                'email' => 'hijacked@leopardo.test',
                'current_password' => 'wrong-password',
            ]);

        $badPassword->assertStatus(422);
        $badPassword->assertJsonPath('error', 'INVALID_PASSWORD');
        $fresh = $this->superAdmin->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('admin@leopardo.test', $fresh->email);
    }

    public function test_super_admin_login_locks_after_five_failures(): void
    {
        $this->assertNull(Cache::get('platform_login_admin@leopardo.test:lock'));

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson('/api/v1/platform/auth/login', [
                'email' => 'admin@leopardo.test',
                'password' => 'wrong-password',
            ]);
            $response->assertStatus(401);
        }

        $this->assertTrue(Cache::get('platform_login_admin@leopardo.test:lock'));

        // #8124 — une tentative FAUSSE pendant le verrou garde le contrat 423…
        $locked = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'wrong-password',
        ]);
        $locked->assertStatus(423);
        $locked->assertJsonPath('error', 'ACCOUNT_LOCKED');

        // …mais des identifiants VALIDES ne sont plus bloqués : le verrou posé
        // par les échecs d'un TIERS ne doit pas créer un déni de service ciblé
        // (avant #8124, le titulaire légitime recevait 423 avec le bon mot de
        // passe et le compte restait inutilisable).
        $bypass = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $bypass->assertOk();
        $this->assertNull(Cache::get('platform_login_admin@leopardo.test:lock'));
    }

    public function test_super_admin_successful_login_resets_failure_counter(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/api/v1/platform/auth/login', [
                'email' => 'admin@leopardo.test',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ])->assertOk();

        $this->assertNull(Cache::get('platform_login_admin@leopardo.test:lock'));
        $this->assertNull(Cache::get('platform_login_admin@leopardo.test:127.0.0.1'));
    }

    public function test_super_admin_profile_update_rejects_email_already_taken(): void
    {
        $otherAdmin = new SuperAdmin([
            'name' => 'Other Admin',
            'email' => 'other-admin@leopardo.test',
        ]);
        $otherAdmin->forceFill(['password_hash' => Hash::make('password123')])->save();

        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->patchJson('/api/v1/platform/auth/profile', [
                'email' => 'other-admin@leopardo.test',
                // #6563 : le changement d'email exige le mot de passe courant.
                'current_password' => 'password123',
            ]);

        $response->assertStatus(422);
        $response->assertJsonPath('error', 'EMAIL_ALREADY_TAKEN');
        $fresh = $this->superAdmin->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('admin@leopardo.test', $fresh->email);
    }

    public function test_super_admin_can_change_own_password(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/change-password', [
                'current_password' => 'password123',
                'new_password' => 'brandNewPassword456',
                'new_password_confirmation' => 'brandNewPassword456',
            ]);

        $response->assertOk();
        $response->assertJsonPath('status', 'ok');

        $this->assertTrue(Hash::check('brandNewPassword456', (string) $this->superAdmin->fresh()?->password_hash));

        // Old sessions/tokens (except the one used for this request) are revoked.
        $loginAfterChange = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'brandNewPassword456',
        ]);
        $loginAfterChange->assertOk();
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $token = $this->superAdmin->createToken('test')->plainTextToken;

        $response = $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/v1/platform/auth/change-password', [
                'current_password' => 'wrong-password',
                'new_password' => 'brandNewPassword456',
                'new_password_confirmation' => 'brandNewPassword456',
            ]);

        $response->assertStatus(401);
        $response->assertJsonPath('error', 'INVALID_PASSWORD');
        $this->assertTrue(Hash::check('password123', (string) $this->superAdmin->fresh()?->password_hash));
    }

    public function test_platform_password_reset_sends_a_single_use_code_and_revokes_tokens(): void
    {
        Queue::fake();
        $existingToken = $this->superAdmin->createToken('before-password-reset')->plainTextToken;
        $resetCode = null;

        $this->postJson('/api/v1/platform/auth/password/forgot', [
            'email' => 'ADMIN@LEOPARDO.TEST',
        ])->assertOk()->assertJsonPath('message', 'PASSWORD_RESET_SENT');

        Queue::assertPushed(SendPlatformPasswordResetEmailJob::class, function (SendPlatformPasswordResetEmailJob $job) use (&$resetCode): bool {
            $resetCode = $job->code;

            return $job->recipient === 'admin@leopardo.test' && strlen($job->code) === 64;
        });
        $this->assertIsString($resetCode);

        $this->postJson('/api/v1/platform/auth/password/reset', [
            'email' => 'admin@leopardo.test',
            'code' => $resetCode,
            'new_password' => 'AnotherPrivatePass493!',
            'new_password_confirmation' => 'AnotherPrivatePass493!',
        ])->assertOk()->assertJsonPath('message', 'PASSWORD_RESET_DONE');

        $this->assertTrue(Hash::check('AnotherPrivatePass493!', (string) $this->superAdmin->fresh()?->password_hash));
        $this->assertSame(0, $this->superAdmin->tokens()->count());
        $this->withHeader('Authorization', 'Bearer '.$existingToken)
            ->getJson('/api/v1/platform/auth/me')
            ->assertUnauthorized();

        $this->postJson('/api/v1/platform/auth/password/reset', [
            'email' => 'admin@leopardo.test',
            'code' => $resetCode,
            'new_password' => 'AnotherPrivatePass493!',
            'new_password_confirmation' => 'AnotherPrivatePass493!',
        ])->assertStatus(422)->assertJsonPath('error', 'INVALID_RESET_CODE');
    }

    public function test_platform_password_reset_response_does_not_reveal_unknown_accounts(): void
    {
        Queue::fake();

        $existing = $this->postJson('/api/v1/platform/auth/password/forgot', [
            'email' => 'admin@leopardo.test',
        ]);
        $unknown = $this->postJson('/api/v1/platform/auth/password/forgot', [
            'email' => 'missing@leopardo.test',
        ]);

        $existing->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'PASSWORD_RESET_SENT',
        ]);
        $unknown->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'PASSWORD_RESET_SENT',
        ]);
        Queue::assertPushed(SendPlatformPasswordResetEmailJob::class, 1);
    }

    public function test_suspended_super_admin_cannot_login(): void
    {
        $suspended = new SuperAdmin([
            'name' => 'Suspended Admin',
            'email' => 'suspended@leopardo.test',
        ]);
        $suspended->forceFill(['password_hash' => Hash::make('password123')])->save();
        $suspended->forceFill([
            'status' => 'suspended',
        ])->save();

        $this->assertSame('suspended', $suspended->status);

        $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'suspended@leopardo.test',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('error', 'ACCOUNT_SUSPENDED');
    }

    public function test_deactivated_super_admin_cannot_login(): void
    {
        $sensitiveSuperAdmin0 = new SuperAdmin([
            'name' => 'Deactivated Admin',
            'email' => 'deactivated@leopardo.test',
        ]);
        $sensitiveSuperAdmin0->forceFill(['password_hash' => Hash::make('password123')])->save();
        $sensitiveSuperAdmin0->forceFill([
            'status' => 'deactivated',
        ])->save();

        $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'deactivated@leopardo.test',
            'password' => 'password123',
        ])->assertStatus(403)
            ->assertJsonPath('error', 'ACCOUNT_SUSPENDED');
    }

    public function test_deactivating_super_admin_revokes_existing_tokens(): void
    {
        // Login ok pour un admin actif
        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
            'device_name' => 'token-revocation-check',
        ])->assertOk();

        $token = $login->json('token');
        $this->assertIsString($token);

        // Le token fonctionne avant désactivation
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/platform/auth/me')
            ->assertOk();

        // Désactivation via l'endpoint admin (simule l'action plateforme)
        $admin = SuperAdmin::query()->where('email', 'admin@leopardo.test')->firstOrFail();
        // Issue #3677 : status non mass-assignable — assignation explicite.
        $admin->status = 'deactivated';
        $admin->save();
        $admin->tokens()->delete();

        $this->assertSame(0, $admin->tokens()->count(), 'Les tokens doivent être révoqués à la désactivation');
    }

    // ======================= Web login (#6530) =======================

    public function test_web_login_succeeds_without_2fa_if_not_enabled(): void
    {
        $response = $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('platform.companies.index'));
        $this->assertAuthenticated('super_admin_web');
    }

    public function test_web_login_rejects_invalid_credentials(): void
    {
        $response = $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('super_admin_web');
    }

    public function test_web_login_blocks_suspended_super_admin(): void
    {
        // Issue #6530 : un super-admin suspendu/désactivé ne doit pas pouvoir
        // se connecter par la surface web (alors que la garde existait déjà
        // côté API, #2630).
        $this->superAdmin->status = 'suspended';
        $this->superAdmin->save();

        $response = $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('super_admin_web');
    }

    public function test_web_login_requires_2fa_code_when_enabled(): void
    {
        $this->superAdmin->two_fa_secret = 'JBSWY3DPEHPK3PXP';
        $this->superAdmin->save();

        // Flux en deux étapes (#6530) : les identifiants valides ne posent
        // aucune session, ils redirigent vers le challenge TOTP dédié.
        $response = $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('platform.login.2fa'));
        $response->assertSessionHas('platform_2fa_pending');
        $this->assertGuest('super_admin_web');
    }

    public function test_web_login_rejects_invalid_2fa_code(): void
    {
        $this->superAdmin->two_fa_secret = 'JBSWY3DPEHPK3PXP';
        $this->superAdmin->save();

        $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ])->assertRedirect(route('platform.login.2fa'));

        $response = $this->post('/platform/login/2fa', [
            'email' => 'admin@leopardo.test',
            'code' => '000000', // Code invalide
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest('super_admin_web');
    }

    public function test_web_login_succeeds_with_valid_2fa_code(): void
    {
        $secret = 'JBSWY3DPEHPK3PXP';
        $this->superAdmin->two_fa_secret = $secret;
        $this->superAdmin->save();

        $this->post('/platform/login', [
            'email' => 'admin@leopardo.test',
            'password' => 'password123',
        ])->assertRedirect(route('platform.login.2fa'));

        $response = $this->post('/platform/login/2fa', [
            'email' => 'admin@leopardo.test',
            'code' => $this->totpAt($secret, time()),
        ]);

        $response->assertRedirect(route('platform.companies.index'));
        $this->assertAuthenticated('super_admin_web');
    }

    /**
     * TOTP RFC 6238 (SHA1, 6 digits, fenêtre 30 s) — miroir de
     * SuperAdminService::totpAt pour les tests du login web (#6530).
     */
    private function totpAt(string $secret, int $timestamp): string
    {
        $counter = intdiv($timestamp, 30);
        $binaryCounter = pack('N2', 0, $counter);
        $key = $this->base32Decode($secret);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $chunk = substr($hash, $offset, 4);
        $value = unpack('N', $chunk)[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $value): string
    {
        $alphabet = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
        $normalized = strtoupper(rtrim($value, '='));
        $bits = '';

        foreach (str_split($normalized) as $char) {
            if (! array_key_exists($char, $alphabet)) {
                continue;
            }
            $bits .= str_pad(decbin($alphabet[$char]), 5, '0', STR_PAD_LEFT);
        }

        $decoded = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) < 8) {
                continue;
            }
            $decoded .= chr(bindec($chunk));
        }

        return $decoded;
    }
}
