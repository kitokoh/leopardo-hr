<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Mail\CommunicationMail;
use App\Modules\Billing\Application\Actions\ProvisionGuidedTrial;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Provisioning d'un tenant d'essai (trial guidé).
 *
 * #7649 — job PLATEFORME (hors tenant), volontairement SANS
 * `TenantScopedJob`/`EnsureTenantContext` : la compagnie n'existe pas encore
 * au moment du dispatch — c'est précisément ce job qui la crée (via
 * `ProvisionGuidedTrial`, qui établit lui-même le contexte du tenant
 * nouvellement créé). Il est listé dans les exemptions du test
 * d'architecture `QueueTenantContextArchitectureTest`.
 */
class ProvisionDemoTenantJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly string $email,
        public readonly string $companyName,
        public readonly ?string $country = null,
        public readonly ?string $provisioningToken = null,
        /** @var list<string> $solutions BC-25 (#6693) : solutions sectorielles demandées à l'inscription. */
        public readonly array $solutions = [],
        /** #7235 — profil d'activité déclaré (`company` | `solo`). */
        public readonly ?string $companyType = null,
        /** @var list<string> $modules #7235 : outils horizontaux choisis à l'inscription. */
        public readonly array $modules = [],
        /**
         * Langue d'interface choisie par l'utilisateur (fr|en|ar|tr) — QA
         * onboarding 2026-09-14 : elle était perdue entre la validation et le
         * provisioning, le tenant prenait la langue du pays.
         */
        public readonly ?string $locale = null,
        /**
         * BOS-O-01 / #8625 — marché déclaré au point d'entrée « Trade »
         * (`international` | `domestic`) et profil dans ce marché. Les deux
         * sont NULL quand l'inscription vient d'un autre parcours : aucune
         * intention n'est inventée.
         */
        public readonly ?string $marketType = null,
        public readonly ?string $tradeProfile = null,
        /**
         * #10204 — audience commerciale déclarée à l'inscription
         * (`b2c` | `b2b`). NULL = non déclarée : le provisioning applique le
         * défaut `b2c` (comportement historique préservé).
         */
        public readonly ?string $audience = null,
    ) {}

    // Issue #3600 : provisioning trial = opération lourde et critique — retries
    // espacés (30s, 1min, 2min, 5min) au lieu d'une rafale par défaut, et
    // échec final visible via failed().
    public int $tries = 5;

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [30, 60, 120, 300];
    }

    public function handle(ProvisionGuidedTrial $provisioner): void
    {
        Log::info('ProvisionDemoTenantJob started', ['company_name' => $this->companyName, 'email' => $this->email, 'country' => $this->country]);

        try {
            /** @var array{company: Company, manager: Employee} $result */
            $result = $provisioner->execute($this->email, $this->companyName, $this->country, $this->solutions, $this->companyType, $this->modules, $this->locale, $this->marketType, $this->tradeProfile, $this->audience);

            // #2437 : le statut du provisioning est persisté pour que le
            // prospect puisse poller GET /trial/status (login_url = le portail
            // client ; le magic link email est un bonus, jamais le seul canal).
            if ($this->provisioningToken !== null) {
                DB::table('trial_provisionings')
                    ->where('provisioning_token', $this->provisioningToken)
                    ->update([
                        'status' => 'ready',
                        'company_id' => $result['company']->id,
                        'login_url' => '/auth/login',
                        // Issue #7218 (suite #7191) : ne JAMAIS affirmer un accès
                        // envoyé avant l'envoi réel — la colonne n'est posée par
                        // issueDemoAccess() que si l'e-mail part effectivement.
                        'access_sent_at' => null,
                        'provisioned_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            // Issue #2620 : magic link envoyé au manager après provisioning.
            // QA #3002 : un SEUL appel — un 2e appel révoquerait le hash du 1er
            // token (2 emails, 1 lien mort).
            $this->issueDemoAccess($result['manager']);

            Log::info('Sandbox provisioned successfully', ['company_id' => $result['company']->id]);

        } catch (\Throwable $e) {
            Log::error('Failed to provision sandbox', [
                'email' => $this->email,
                'error' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            // Issue #3600 : rethrow — le job doit être re-tenté par la queue
            // (tries=5, backoff 30/60/120/300) au lieu de « réussir » en
            // silence. Le statut reste `pending` pendant les retries ; la
            // méthode `failed()` le passe à `failed` après le dernier essai.
            throw $e;
        }
    }

    /**
     * Issue #3600 : épuisement des retries — alerte visible en logs
     * (les jobs « réussis » en silence étaient invisibles).
     */
    public function failed(\Throwable $e): void
    {
        Log::error('ProvisionDemoTenantJob failed permanently after retries', [
            'email' => $this->email,
            'company_name' => $this->companyName,
            'error' => $e->getMessage(),
        ]);

        if ($this->provisioningToken !== null) {
            DB::table('trial_provisionings')
                ->where('provisioning_token', $this->provisioningToken)
                ->update([
                    'status' => 'failed',
                    'error' => mb_substr($e->getMessage(), 0, 500),
                    'updated_at' => now(),
                ]);
        }
    }

    private function issueDemoAccess(Employee $manager): void
    {
        $token = Str::random(48);
        $expiresAt = now()->addHours(72);

        $extraData = $manager->extra_data ?? [];
        $extraData['demo_access_token_hash'] = hash('sha256', $token);
        $extraData['demo_access_token_expires_at'] = $expiresAt->toIso8601String();
        $manager->update(['extra_data' => $extraData]);

        // #7238 — l'e-mail d'accès doit ouvrir le PORTAIL (UI produit), jamais
        // l'API : /demo-login/{token} est une route web du backend (session
        // serveur + dashboard Blade), on atterrissait donc sur le backend.
        // La route backend reste en place pour les liens déjà envoyés.
        // #7238 — la langue du mail doit être celle de l'utilisateur, pas la
        // locale par défaut de l'application (`APP_LOCALE`, 'en' par défaut) :
        // le manager recevait « Welcome! ... » en anglais.
        $locale = $manager->preferred_language
            ?: ($manager->company->language ?? config('app.locale', 'fr'));
        App::setLocale((string) $locale);

        $frontUrl = config('app.frontend_url', config('app.url'));
        $magicUrl = rtrim(\is_string($frontUrl) ? $frontUrl : '', '/').'/auth/login';

        // Best-effort : un échec d'envoi (mailer non configuré) ne doit pas
        // faire échouer le provisioning — le lien est loggé pour support.
        $delivered = false;
        try {
            Mail::to($this->email)->send(new CommunicationMail(
                subjectLine: __('emails.demo_access_subject'),
                bodyText: __('emails.demo_access_body', ['url' => $magicUrl]),
            ));
            $delivered = true;
        } catch (\Throwable $exception) {
            Log::warning('Demo access email could not be sent', [
                'email' => $this->email,
                'error' => $exception->getMessage(),
            ]);
        }

        // Issue #7218 (suite #7191) : /trial/status n'expose « accès envoyé »
        // que si l'envoi a réellement abouti — un échec silencieux ne doit pas
        // produire un statut mensonger (anti-faux-vert #6831).
        if ($delivered && $this->provisioningToken !== null) {
            DB::table('trial_provisionings')
                ->where('provisioning_token', $this->provisioningToken)
                ->update([
                    'access_sent_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        Log::info('Demo magic link issued', [
            'company_id' => $manager->company_id,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }
}
