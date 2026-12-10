<?php

declare(strict_types=1);

namespace Tests\Feature\Billing;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\Billing\Application\Actions\GetTrialStatus;
use App\Modules\Billing\Application\Actions\SetTrialPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * #10468 — un responsable qui s'inscrit obtient TOUJOURS un espace et un moyen
 * de connexion, quel que soit l'etat du mailer.
 *
 * ## Le trou que ce test verrouille
 *
 * Mesure en direct sur la stack dev : `POST /trial/signup` repondait 200 avec
 * `otp_sent: true` et un `provisioning_token`, mais l'OTP ne partait jamais
 * (transport `log`, credentials absents, domaine d'envoi non resolu). La ligne
 * `trial_provisionings` restait donc `pending` pour toujours :
 *
 *   - `POST /trial/set-password` -> 409 PROVISIONING_NOT_READY
 *   - `POST /auth/login`         -> 401 INVALID_CREDENTIALS
 *
 * Le prospect detenait un secret valide et n'avait AUCUNE issue. C'est une
 * impasse totale, pas une degradation : le funnel d'acquisition etait mort des
 * que le mailer l'etait.
 *
 * ## La garantie posee
 *
 * Le `provisioning_token` est deja un secret a usage unique detenu par le
 * prospect. Il suffit a prouver l'intention : `set-password` provisionne donc
 * l'espace SYNCHRONEMENT (meme code que l'activation directe #9323) avant de
 * poser le mot de passe. L'e-mail redevient un simple bonus.
 *
 * Ces tests passent par les Actions, pas par le controller : c'est la regle D4
 * du registre (« pas d'extraction sans test »).
 */
final class TrialPendingPasswordProvisioningTest extends TestCase
{
    use RefreshTenantDatabase;

    private const PASSWORD = 'correct-horse-42-battery';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'fr');
    }

    /**
     * Inscrit un essai self-service et rend la ligne `pending` telle que le
     * prospect la detient — sans jamais verifier l'OTP, exactement comme quand
     * l'e-mail ne part pas.
     *
     * @return object{id: int|string, provisioning_token: string, email: string}
     */
    private function signupWithoutVerifying(string $email = 'owner@boutique.fr'): object
    {
        $this->postJson('/api/v1/trial/signup', [
            'email' => $email,
            'company' => 'Boutique Test',
            'role' => 'founder',
            'employees' => '1-10',
            'country' => 'FR',
        ])->assertStatus(200);

        /** @var object{id: int|string, provisioning_token: string, email: string}|null $row */
        $row = DB::table('trial_provisionings')
            ->where('email', $email)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        $this->assertInstanceOf(\stdClass::class, $row, 'Le signup doit laisser une ligne pending.');

        return $row;
    }

    public function test_a_pending_trial_can_still_set_its_password_and_log_in(): void
    {
        $row = $this->signupWithoutVerifying();

        // Le coeur du correctif : plus de 409, l'espace est provisionne.
        $result = app(SetTrialPassword::class)->execute((string) $row->provisioning_token, self::PASSWORD);

        self::assertTrue($result['success'], 'Un token pending valide doit pouvoir definir son mot de passe.');

        $provisioning = DB::table('trial_provisionings')->where('id', $row->id)->first();
        self::assertNotNull($provisioning);
        self::assertSame('ready', $provisioning->status);
        self::assertNotNull($provisioning->company_id);
        self::assertNotNull($provisioning->password_set_at);

        // Et le mot de passe pose est bien celui du manager de CET espace.
        $manager = Employee::query()
            ->where('email', $row->email)
            ->where('company_id', $provisioning->company_id)
            ->where('role', 'manager')
            ->firstOrFail();

        self::assertTrue(Hash::check(self::PASSWORD, (string) $manager->password_hash));

        // Le parcours de connexion reel, pas seulement l'etat en base.
        $this->postJson('/api/v1/auth/login', [
            'email' => $row->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200)->assertJsonStructure(['token']);
    }

    public function test_the_status_endpoint_exposes_a_way_in_while_pending(): void
    {
        $row = $this->signupWithoutVerifying('owner2@boutique.fr');

        $result = app(GetTrialStatus::class)->execute((string) $row->provisioning_token);

        self::assertTrue($result['success']);
        self::assertSame('pending', $result['data']['status']);

        // Sans ce lien, l'ecran de suivi n'a rien a offrir quand l'e-mail est muet.
        self::assertArrayHasKey('activation_url', $result['data']);
        self::assertStringContainsString(
            (string) $row->provisioning_token,
            (string) $result['data']['activation_url']
        );
    }

    public function test_provisioning_a_pending_trial_is_idempotent(): void
    {
        $row = $this->signupWithoutVerifying('owner3@boutique.fr');
        $action = app(SetTrialPassword::class);

        self::assertTrue($action->execute((string) $row->provisioning_token, self::PASSWORD)['success']);

        $first = DB::table('trial_provisionings')->where('id', $row->id)->first();
        self::assertNotNull($first);

        // Second appel : le token est a usage unique, mais l'espace ne doit pas
        // etre duplique pour autant.
        $second = $action->execute((string) $row->provisioning_token, 'another-password-99');

        self::assertFalse($second['success']);
        self::assertSame('TRIAL_PASSWORD_ALREADY_SET', $second['error']);

        $companies = Employee::query()
            ->where('email', $row->email)
            ->where('role', 'manager')
            ->count();

        self::assertSame(1, $companies, 'Un double appel ne doit jamais creer un second espace.');
    }

    public function test_an_unknown_token_is_still_rejected(): void
    {
        $result = app(SetTrialPassword::class)->execute(str_repeat('a', 64), self::PASSWORD);

        self::assertFalse($result['success']);
        self::assertSame('PROVISIONING_NOT_READY', $result['error']);
        self::assertSame(409, $result['status']);
    }
}
