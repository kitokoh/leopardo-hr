<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Actions;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\CompanyRequest;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Psr\Log\LoggerInterface;

/**
 * #7962 — cas d'usage « choisir son mot de passe d'essai » extrait du
 * `SelfServiceTrialController` (859 lignes, le seul controller qui GROSSISSAIT
 * depuis l'audit structurel : +163 lignes).
 *
 * Le controller ne fait plus que du HTTP : lire l'en-tête, valider la forme du
 * mot de passe, appeler cette Action, sérialiser le résultat. Toutes les
 * règles métier vivent ici, et sont donc exerçables par un test qui ne passe
 * PAS par le controller — c'est la condition posée par la règle D4 du
 * registre (« pas d'extraction sans test ») : un test qui passe par le
 * controller ne survit pas à la prochaine refactorisation du controller.
 *
 * ## Pourquoi ce parcours existe
 *
 * Le guided trial créait le manager avec un mot de passe aléatoire jamais
 * communiqué et un `login_url` pointant sur une page à mot de passe ; l'email
 * d'accès étant best-effort, un client pouvait se retrouver provisionné sans
 * aucun moyen d'entrer (mailer non configuré en dev comme en prod).
 *
 * Le prospect détient déjà un secret : le `provisioning_token` renvoyé par
 * `/trial/signup` et pollé via `/trial/status`. Il lui suffit de choisir son
 * mot de passe avec ce token — l'email redevient un simple bonus.
 *
 * ## Garanties
 *
 * 1. **Token à usage unique.** Un second appel répond 409 : un token égaré ne
 *    peut pas réécrire un mot de passe déjà choisi.
 * 2. **Expiration 72 h** (#7490). Le lien magique de l'email de bienvenue
 *    porte ce token ; passé le délai, l'utilisateur passe par « Recevoir un
 *    code de connexion » puis définit son mot de passe depuis l'espace.
 * 3. **Révocation du magic link.** Le hash du token d'accès est retiré de
 *    `extra_data` : un email égaré ne peut plus ouvrir de session.
 * 4. **Aucune PII en clair dans les logs** (BOS-002 / #8144) : seul
 *    `company_id` est journalisé.
 */
final class SetTrialPassword
{
    /** Durée de vie du lien de définition de mot de passe (#7490). */
    public const LINK_TTL_HOURS = 72;

    /**
     * Dependances injectees plutot que resolues par facade : la garde de
     * purete de couches (#6568) reserve les facades Laravel a
     * Interfaces/Infrastructure. `ConnectionInterface`, `Hasher` et
     * `LoggerInterface` sont les contrats equivalents — meme comportement,
     * mais la dependance est visible dans la signature et substituable en test.
     */
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly Hasher $hasher,
        private readonly LoggerInterface $logger,
        private readonly ActivateTrialDirectly $activateTrialDirectly,
    ) {}

    /**
     * @return array{success: true, message: string, data: array{login_url: string}}
     *                                                                               |array{success: false, error: string, message: string, status: int}
     */
    public function execute(string $token, string $password): array
    {
        if ($token === '' || strlen($token) !== 64) {
            return $this->failure('PROVISIONING_TOKEN_INVALID', 'billing.trial_status_token_invalid', 404);
        }

        /** @var object{id: int|string, email: string, provisioning_token: string, status: string, company_id: string|null, login_url: string|null, password_set_at: string|null, provisioned_at: string|null, company_name?: string|null, country?: string|null}|null $row */
        $row = $this->db->table('trial_provisionings')
            ->where('provisioning_token', $token)
            ->first();

        if ($row === null) {
            return $this->failure('PROVISIONING_NOT_READY', 'billing.trial_password_not_ready', 409);
        }

        // #10468 — un essai self-service reste `pending` tant que l'OTP n'a pas
        // ete verifie. Quand le mailer est muet (transport `log`, credentials
        // absents, domaine d'envoi non resolu), le code ne part JAMAIS : le
        // prospect detient un `provisioning_token` valide mais n'a aucun moyen
        // d'aller plus loin — `set-password` repondait 409 PROVISIONING_NOT_READY
        // et `/auth/login` 401. C'etait une impasse totale, mesuree en direct
        // sur la stack dev.
        //
        // Le token est deja un secret a usage unique : il autorise donc le
        // provisioning SYNCHRONE de l'espace (meme code que l'activation
        // directe #9323, donc aucune divergence de comportement), puis la
        // definition du mot de passe. L'e-mail redevient un simple bonus.
        if ($row->status === 'pending') {
            $row = $this->provisionPendingRow($row);

            if ($row === null) {
                return $this->failure('TRIAL_ACTIVATION_UNAVAILABLE', 'errors.TRIAL_SIGNUP_UNAVAILABLE', 503);
            }
        }

        if ($row->status !== 'ready' || $row->company_id === null) {
            return $this->failure('PROVISIONING_NOT_READY', 'billing.trial_password_not_ready', 409);
        }

        if (is_scalar($row->password_set_at) && (string) $row->password_set_at !== '') {
            return $this->failure('TRIAL_PASSWORD_ALREADY_SET', 'billing.trial_password_already_set', 409);
        }

        $provisionedAtRaw = $row->provisioned_at ?? null;
        if (is_scalar($provisionedAtRaw) && (string) $provisionedAtRaw !== ''
            && Carbon::parse((string) $provisionedAtRaw)->addHours(self::LINK_TTL_HOURS)->isPast()) {
            return $this->failure('TRIAL_PASSWORD_LINK_EXPIRED', 'billing.trial_password_link_expired', 410);
        }

        $manager = $this->findTrialManager((string) $row->email, (string) $row->company_id);

        if ($manager === null) {
            $this->logger->error('trial.set_password_manager_not_found', [
                'company_id' => $row->company_id,
            ]);

            return $this->failure('TRIAL_MANAGER_NOT_FOUND', 'billing.trial_password_manager_missing', 404);
        }

        $manager->forceFill(['password_hash' => $this->hasher->make($password)])->save();

        // Le magic link d'accès n'a plus lieu d'être : on révoque son hash pour
        // qu'un email égaré ne puisse plus ouvrir de session.
        $extraData = $manager->extra_data;
        unset($extraData['demo_access_token_hash'], $extraData['demo_access_token_expires_at']);
        $manager->forceFill(['extra_data' => $extraData])->save();

        $this->db->table('trial_provisionings')
            ->where('id', $row->id)
            ->update(['password_set_at' => now(), 'updated_at' => now()]);

        $this->logger->info('trial.set_password_success', ['company_id' => $row->company_id]);

        return [
            'success' => true,
            'message' => __('billing.trial_password_set'),
            'data' => [
                'login_url' => is_string($row->login_url) && $row->login_url !== ''
                    ? $row->login_url
                    : '/auth/login',
            ],
        ];
    }

    /**
     * #10468 — provisionne SYNCHRONEMENT un essai reste `pending`.
     *
     * Le token de provisioning est deja un secret a usage unique detenu par le
     * prospect : il suffit a prouver l'intention. On rejoue donc le meme
     * provisioning que l'activation directe (#9323) — `ProvisionGuidedTrial`,
     * donc aucune divergence avec le chemin file — puis on relit la ligne, qui
     * est desormais `ready` avec son `company_id`.
     *
     * Le mot de passe n'est PAS applique ici : l'appelant le pose juste apres,
     * en un seul endroit, pour que la regle « usage unique » reste lisible.
     *
     * @param  object{id: int|string, email: string, provisioning_token: string, company_name?: string|null, country?: string|null}  $row
     * @return object{id: int|string, email: string, provisioning_token: string, status: string, company_id: string|null, login_url: string|null, password_set_at: string|null, provisioned_at: string|null}|null
     */
    private function provisionPendingRow(object $row): ?object
    {
        $email = (string) $row->email;
        $companyName = (string) ($row->company_name ?? '');
        $country = (string) ($row->country ?? '');

        // Le payload d'inscription porte les verticales et les outils choisis :
        // sans lui, l'espace naitrait sans sa configuration (BOS-009 / #8227).
        $payload = [];
        $request = CompanyRequest::query()
            ->where('email', $email)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if ($request !== null) {
            $stored = $request->signup_payload;
            $payload = is_array($stored) ? $stored : [];
            if ($companyName === '') {
                $companyName = (string) $request->company_name;
            }
            if ($country === '') {
                $country = (string) $request->country;
            }
        }

        if ($companyName === '' || $country === '') {
            $this->logger->error('trial.set_password_pending_row_incomplete', [
                'provisioning_id' => $row->id,
            ]);

            return null;
        }

        try {
            $this->activateTrialDirectly->execute(
                $email,
                $companyName,
                $country,
                (string) $row->provisioning_token,
                $this->listOfStrings($payload['solutions'] ?? null),
                isset($payload['company_type']) && is_string($payload['company_type']) ? $payload['company_type'] : null,
                $this->listOfStrings($payload['modules'] ?? null),
                isset($payload['locale']) && is_string($payload['locale']) ? $payload['locale'] : null,
                isset($payload['market_type']) && is_string($payload['market_type']) ? $payload['market_type'] : null,
                isset($payload['trade_profile']) && is_string($payload['trade_profile']) ? $payload['trade_profile'] : null,
                // Le mot de passe est pose par l'appelant, apres la relecture.
                null,
            );
        } catch (\Throwable $e) {
            // Aucun faux succes : l'espace n'existe pas, on le dit (lecon #9308).
            $this->logger->error('trial.set_password_pending_provisioning_failed', [
                'provisioning_id' => $row->id,
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

        $this->logger->info('trial.set_password_pending_provisioned', [
            'provisioning_id' => $row->id,
        ]);

        /** @var object{id: int|string, email: string, provisioning_token: string, status: string, company_id: string|null, login_url: string|null, password_set_at: string|null, provisioned_at: string|null}|null $reloaded */
        $reloaded = $this->db->table('trial_provisionings')
            ->where('id', $row->id)
            ->first();

        return $reloaded;
    }

    /**
     * Normalise une valeur de payload en `list<string>` (PHPStan niveau 8 :
     * `array<mixed>` n'est pas une liste de chaines).
     *
     * @return list<string>
     */
    private function listOfStrings(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $out = [];
        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $out[] = $item;
            }
        }

        return $out;
    }

    /**
     * @return array{success: false, error: string, message: string, status: int}
     */
    private function failure(string $error, string $translationKey, int $status): array
    {
        return [
            'success' => false,
            'error' => $error,
            'message' => __($translationKey),
            'status' => $status,
        ];
    }

    /**
     * Retrouve le manager du sandbox d'essai.
     *
     * Requête non authentifiée, exactement comme `DemoLoginController` (le
     * magic link) : les sandbox vivent dans le schéma `shared_tenants`, inclus
     * dans le search_path par défaut du service.
     */
    private function findTrialManager(string $email, string $companyId): ?Employee
    {
        /** @var Employee|null $manager */
        $manager = Employee::query()
            ->where('email', $email)
            ->where('company_id', $companyId)
            ->where('role', 'manager')
            ->orderBy('id')
            ->first();

        return $manager;
    }
}
