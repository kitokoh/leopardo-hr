<?php

declare(strict_types=1);

namespace App\Modules\Billing\Application\Actions;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Mail\MailTransportDiagnostics;
use App\Core\Tenant\Domain\Models\CompanyRequest;
use App\Mail\TrialVerificationMail;
use App\Support\CountryDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Enregistre une demande d'essai self-service en attente de vérification OTP
 * et envoie l'email contenant le code.
 */
class RequestTrialSignup
{
    public function __construct(
        private readonly MailTransportDiagnostics $mailDiagnostics,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated): bool
    {
        $email = strtolower(trim($validated['email']));

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $this->createPendingCompanyRequest($validated, $email, $otp);

        // #10466 — `TrialVerificationMail` est `ShouldQueue` : `Mail::send()`
        // ne fait que POUSSER un job, il ne touche jamais le transport et ne
        // lève donc jamais d'exception quand le mailer est cassé. Le repli
        // #9305 (`if (! $sent)`) était de ce fait du code mort : le prospect
        // restait `pending` pour toujours, sans espace ni chemin de connexion.
        //
        // On décide donc AVANT la mise en file, sur la configuration
        // réellement résolue (source unique : MailTransportDiagnostics #9317).
        // Retourner `false` ici déclenche l'activation directe synchrone.
        $undeliverable = $this->undeliverableReason();

        if ($undeliverable !== null) {
            Log::warning('trial.signup_otp_undeliverable', [
                'email_hash' => $this->emailLogId($email),
                'reason' => $undeliverable,
                'mailer' => $this->mailDiagnostics->resolvedMailer(),
                'transport' => $this->mailDiagnostics->resolvedTransport(),
            ]);

            return false;
        }

        [$firstName, $lastName] = $this->managerNameParts($validated, $email);
        $managerName = trim($firstName.' '.$lastName);
        // MULTI-PAYS (#1867) : le pays est validé en amont (obligatoire +
        // supporté) — aucun fallback silencieux vers DZ.
        $country = strtoupper(trim((string) ($validated['country'] ?? '')));
        $countryDefaults = CountryDefaults::find($country) ?? throw new \InvalidArgumentException('Pays de signup invalide.');

        try {
            Mail::to($email)->send(
                // Langue de l'e-mail = choix explicite de l'utilisateur (validé
                // en amont par `in:fr,en,ar,tr`), repli sur la langue par défaut
                // du pays pour les clients historiques. Issue #7249 : sans cela
                // un utilisateur turcophone inscrit depuis le Maroc recevait un
                // e-mail dans la langue de son pays.
                new TrialVerificationMail($managerName, $otp, (string) ($validated['locale'] ?? $countryDefaults['language']))
            );
        } catch (\Throwable $e) {
            // #7854 : TrialVerificationMail est ShouldQueue (file `emails`) —
            // ce catch couvre désormais l'échec de MISE EN FILE ; un échec de
            // transport SMTP est retenté côté worker, plus dans la requête.
            // Issue #5162 : sans visibilité sur le mailer résolu, un échec
            // d'envoi OTP (503 TRIAL_OTP_SEND_FAILED) est indiagnosticable en
            // prod. On logge transport + présence des variables requises
            // (jamais les secrets) pour un triage immédiat (même famille que
            // #5139/#5141 — egress Mailgun).
            $mailer = (string) config('mail.default', 'log');
            $mailerConfig = (array) config("mail.mailers.{$mailer}", []);
            $transport = (string) ($mailerConfig['transport'] ?? $mailer);

            Log::error('SelfServiceTrial: Failed to send OTP email', [
                'email' => $email,
                'mailer' => $mailer,
                'transport' => $transport,
                'mailgun_domain_configured' => $transport === 'mailgun'
                    ? filled($mailerConfig['domain'] ?? null)
                    : null,
                'mailgun_secret_configured' => $transport === 'mailgun'
                    ? filled($mailerConfig['secret'] ?? null)
                    : null,
                'from_address' => (string) config('mail.from.address', ''),
                'error' => $e->getMessage(),
            ]);

            // Issue #3057 : ne jamais répondre « code envoyé » si le mail a
            // échoué — la demande est conservée mais le client doit le savoir
            // (état honnête, pas d'écran OTP pour un code jamais parti).
            return false;
        }

        return true;
    }

    public function findExistingManager(string $email): ?Employee
    {
        // Issue #2678 — une erreur DB ne doit pas être confondue avec
        // « aucun manager existant » (sinon l'entreprise peut être créée deux
        // fois) : seules les recherches sans résultat renvoient null, les
        // erreurs remontent.
        $previous = null;

        try {
            if (DB::getDriverName() === 'pgsql') {
                // Save/restore du search_path PRÉCÉDENT (jamais un `public`
                // en dur : il effacerait `shared_tenants` du chemin pour le
                // reste de la connexion partagée — 42P01 ensuite, pattern
                // Company::booted #ADR-0028).
                $previous = DB::selectOne('SHOW search_path')->search_path ?? 'public';
                DB::statement('SET search_path TO shared_tenants, public');
            }

            return Employee::query()
                ->where('email', $email)
                ->where('role', 'manager')
                ->first();
        } finally {
            if ($previous !== null) {
                DB::statement("SET search_path TO {$previous}");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: string, 1: string}
     */
    public function managerNameParts(array $validated, string $email): array
    {
        $firstName = trim((string) ($validated['first_name'] ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? ''));

        if ($firstName === '') {
            [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, null);
            $nameParts = preg_split('/[._\-+]/', $localPart ?: 'manager', 2) ?: ['Manager'];
            $firstName = ucfirst($nameParts[0]);

            if ($lastName === '') {
                $lastName = isset($nameParts[1]) && trim($nameParts[1]) !== ''
                    ? ucfirst($nameParts[1])
                    : ucfirst(strtolower($domain ?: 'principal'));
            }
        }

        if ($lastName === '') {
            $lastName = 'Principal';
        }

        return [$firstName, $lastName];
    }

    /**
     * #7853 — inscription par e-mail seul : le nom d'entreprise n'est plus
     * obligatoire au signup. Résolution déterministe :
     *
     *  1. valeur fournie (déjà validée 2..120) → telle quelle (trim) ;
     *  2. sinon, nom PROVISOIRE dérivé de la partie locale de l'e-mail
     *     (`jean.dupont@x.com` → « Jean Dupont », capitalisé) ;
     *  3. sinon (partie locale inexploitable, ex. `x@y.com`), repli localisé
     *     « Mon entreprise » selon la langue choisie (sinon langue du pays).
     *
     * Le nom définitif est demandé ensuite dans l'entretien de préparation
     * (#7493, question `company_name`) — la génération de slug race-safe en
     * aval (VerifyTrialSignup / ProvisionGuidedTrial) reste inchangée.
     *
     * @param  array<string, mixed>  $validated
     */
    public function resolveCompanyName(array $validated, string $email): string
    {
        $provided = trim((string) ($validated['company'] ?? ''));
        if ($provided !== '') {
            return mb_substr($provided, 0, 120);
        }

        $localPart = explode('@', $email)[0];
        $parts = preg_split('/[._\-+]+/', $localPart) ?: [];
        $words = [];
        foreach ($parts as $part) {
            $part = trim($part);
            // Les segments purement numériques (jean.dupont+42, contact123…)
            // ne font pas un nom présentable.
            if ($part === '' || preg_match('/^\d+$/', $part) === 1) {
                continue;
            }
            $words[] = mb_convert_case(mb_strtolower($part), MB_CASE_TITLE, 'UTF-8');
        }

        $derived = trim(implode(' ', $words));
        if (mb_strlen($derived) >= 2) {
            return mb_substr($derived, 0, 120);
        }

        // Repli localisé : langue d'interface choisie, sinon langue par défaut
        // du pays validé (jamais de régression dure).
        $locale = strtolower(trim((string) ($validated['locale'] ?? '')));
        if (! in_array($locale, ['fr', 'en', 'ar', 'tr'], true)) {
            $country = strtoupper(trim((string) ($validated['country'] ?? '')));
            $defaults = CountryDefaults::find($country);
            $locale = is_array($defaults) ? strtolower((string) $defaults['language']) : 'fr';
        }

        return __('billing.trial_company_fallback', [], $locale);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function managerNameForCompanyRequest(array $validated, string $email): string
    {
        $name = trim(implode(' ', array_filter([
            $validated['first_name'] ?? null,
            $validated['last_name'] ?? null,
        ], fn ($value) => is_string($value) && trim($value) !== '')));

        if ($name !== '') {
            return $name;
        }

        $localPart = explode('@', $email)[0] ?: 'manager';

        return str($localPart)
            ->replace(['.', '_', '-', '+'], ' ')
            ->title()
            ->toString();
    }

    private function mapRoleToSector(?string $role): string
    {
        return match ($role) {
            'founder' => 'Direction générale',
            'hr' => 'Ressources humaines',
            'operations' => 'Opérations',
            default => 'Non précisé',
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function createPendingCompanyRequest(array $validated, string $email, string $otp): void
    {
        $previous = null;

        try {
            if (DB::getDriverName() === 'pgsql') {
                // Save/restore du search_path PRÉCÉDENT (même raison que
                // findExistingManager — jamais de fuite session-level).
                $previous = DB::selectOne('SHOW search_path')->search_path ?? 'public';
                DB::statement('SET search_path TO public');
            }

            CompanyRequest::query()->create([
                // #7853 — le nom peut avoir été dérivé de l'e-mail (company
                // absent au signup) : résolution centralisée, jamais vide.
                'company_name' => $this->resolveCompanyName($validated, $email),
                'sector' => $this->mapRoleToSector($validated['role'] ?? null),
                'country' => strtoupper(trim($validated['country'])),
                'city' => 'Non précisé',
                'manager_name' => $this->managerNameForCompanyRequest($validated, $email),
                'manager_phone' => $validated['phone'] ?? null,
                'notes' => 'Self-service trial signup.',
                'email' => $email,
                'phone' => $validated['phone'] ?? null,
                'description' => 'Self-service trial signup pending verification — source: '.($validated['source'] ?? 'direct'),
                'status' => 'pending',
                'verification_token' => $otp,
                'verification_expires_at' => now()->addMinutes(30),
                'signup_payload' => $validated,
            ]);
        } catch (\Throwable $e) {
            // Issue #2678 — ne pas avaler l'échec : sans CompanyRequest, le
            // verify échouera (OTP sans demande en attente) et l'utilisateur
            // reste dans un demi-état. L'échec fait échouer le signup.
            Log::error('SelfServiceTrial: Failed to create pending CompanyRequest record', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            if ($previous !== null) {
                DB::statement("SET search_path TO {$previous}");
            }
        }
    }

    /**
     * #10466 — le transport e-mail RÉELLEMENT résolu peut-il livrer ce message ?
     *
     * `TrialVerificationMail` est `ShouldQueue` : `Mail::send()` ne fait que
     * pousser un job et ne lève jamais d'exception quand le mailer est cassé.
     * Attendre un `Throwable` pour basculer sur l'activation directe (#9305)
     * ne fonctionne donc pas. On interroge la configuration résolue AVANT la
     * mise en file, via la source unique `MailTransportDiagnostics` (#9317).
     *
     * @return string|null slug machine de la raison, `null` si l'envoi est
     *                     plausible (aucun secret n'est jamais journalisé)
     */
    private function undeliverableReason(): ?string
    {
        // `log`/`null` : le message n'est écrit que dans un fichier ou jeté —
        // aucun e-mail ne part, quel que soit le destinataire.
        //
        // `array` est VOLONTAIREMENT exclu : c'est le transport de la suite de
        // tests (`phpunit.xml` : MAIL_MAILER=array) et il n'est jamais utilisé
        // par un déploiement réel. Le traiter comme indélivrable ferait basculer
        // tous les tests self-service sur l'activation directe et masquerait le
        // parcours OTP qu'ils vérifient. En production, le transport est
        // `resend` : le cas « cassé » y est couvert par les credentials
        // manquants ci-dessous, pas par ce test de transport local.
        $transport = $this->mailDiagnostics->resolvedTransport();

        if (in_array($transport, ['log', 'null'], true)) {
            return 'MAILER_LOCAL_TRANSPORT';
        }

        // Credentials absents (`RESEND_KEY`, `MAIL_HOST`…) : le transport
        // échouera à coup sûr, et le job resterait en file sans consommateur.
        if ($this->mailDiagnostics->missingRequiredEnv() !== []) {
            return $this->mailDiagnostics->missingCredentialSlug() ?? 'MAILER_CREDENTIALS_MISSING';
        }

        // Domaine d'envoi NXDOMAIN : impossible à vérifier chez le
        // fournisseur, donc aucun envoi ne partira (cf. #8062 / #9317).
        if ($this->mailDiagnostics->requiresVerifiedSendingDomain()) {
            $domain = $this->mailDiagnostics->fromDomain();

            if ($domain !== '' && ! $this->mailDiagnostics->domainResolves($domain)) {
                return 'MAILER_FROM_DOMAIN_UNRESOLVED';
            }
        }

        return null;
    }

    /**
     * Identifiant de corrélation pour les logs : jamais l'adresse en clair
     * (donnée personnelle), un préfixe de hash suffit au triage.
     */
    private function emailLogId(string $email): string
    {
        return substr(hash('sha256', strtolower(trim($email))), 0, 16);
    }
}
