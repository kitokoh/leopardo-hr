<?php

declare(strict_types=1);

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * #10136 — garde d'architecture : `SET search_path` ne doit exister que dans
 * les fichiers propriétaires désignés.
 *
 * `search_path` est un état de session mutable. Une bascule posée sans
 * restauration garantie laisse la connexion sur le mauvais schéma pour le
 * reste de la requête (ou du worker) : les tables tenant deviennent
 * introuvables (42P01), puis toute instruction suivante échoue (25P02) —
 * c'est le bug #9115. Le garde Python `dev-hub/tools/check-search-path-guard.py`
 * couvre déjà les *nouvelles* occurrences, mais c'est un ratchet de CI, pas un
 * test PHPUnit : rien n'empêche un fichier de réintroduire le motif sans que
 * le garde soit lancé.
 *
 * Ce test est le filet côté PHPUnit. Il scanne `app/` et échoue si un fichier
 * hors de la liste autorisée contient un `SET search_path` **exécuté** (les
 * commentaires et docblocks sont ignorés).
 *
 * La liste `TOLERATED` est une dette figée : elle ne peut que DIMINUER.
 * Corriger un fichier = le retirer de la liste. Ajouter une entrée est une
 * décision explicite, relue en PR.
 *
 * Test volontairement SANS boot Laravel (pur PHPUnit + Finder) : il ne dépend
 * d'aucune base de données.
 */
class SearchPathOnlyInTenantManagerTest extends TestCase
{
    /**
     * Fichiers propriétaires : ils portent l'implémentation unique du SQL brut
     * et/ou des bascules appariées (pose dans une méthode, restauration dans
     * une autre) qui ne peuvent pas être encapsulées dans un `finally` unique.
     *
     * @var list<string>
     */
    private const OWNED = [
        'app/Core/Tenant/TenantManager.php',
        'app/Support/SearchPathGuard.php',
    ];

    /**
     * Dette figée : fichiers qui posent encore un `SET search_path` brut.
     *
     * Chacun a un `try/finally` de restauration, mais devrait migrer vers
     * `SearchPathGuard::run()` / `TenantManager::withinSearchPath()`. Cette
     * liste ne peut que diminuer — ne jamais y ajouter une entrée sans
     * justification en PR.
     *
     * @var list<string>
     */
    private const TOLERATED = [
        'app/Console/Commands/PilotSeedCommand.php',
        'app/Core/Auth/Infrastructure/Services/AuthService.php',
        'app/Core/Auth/Infrastructure/Services/TenantContextService.php',
        'app/Core/Auth/Infrastructure/Services/TwoFactorAuthService.php',
        'app/Core/Auth/Interfaces/Api/V1/Controllers/PasswordResetController.php',
        'app/Core/Tenant/Domain/Models/Company.php',
        'app/Http/Middleware/AuthenticateZktecoDevice.php',
        'app/Http/Middleware/EnsureKioskSearchPathReset.php',
        'app/Http/Middleware/ResolveKioskDevice.php',
        'app/Http/Middleware/TenantMiddleware.php',
        'app/Http/Middleware/Travel/TravelDistributorAuthMiddleware.php',
        'app/Http/Middleware/Travel/TravelPartnerAuthMiddleware.php',
        'app/Listeners/NotifyTaxRateValidation.php',
        'app/Modules/Billing/Application/Actions/RequestTrialSignup.php',
        'app/Modules/Billing/Application/Actions/VerifyTrialSignup.php',
        'app/Modules/Platform/Infrastructure/Services/PlatformNotificationObservabilityService.php',
        'app/Support/PlatformCompanyLookup.php',
    ];

    public function test_set_search_path_only_lives_in_owned_or_tolerated_files(): void
    {
        $appPath = dirname(__DIR__, 3).'/app';
        $violations = [];

        $finder = Finder::create()->files()->in($appPath)->name('*.php');

        foreach ($finder as $file) {
            $relative = 'app/'.str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());

            if (in_array($relative, self::OWNED, true) || in_array($relative, self::TOLERATED, true)) {
                continue;
            }

            if ($this->containsExecutedSetSearchPath($file->getContents())) {
                $violations[] = $relative;
            }
        }

        $this->assertSame(
            [],
            $violations,
            "`SET search_path` hors des fichiers autorises (#10136) :\n - ".implode("\n - ", $violations)
            ."\nUtiliser App\\Support\\SearchPathGuard::run(\$path, fn () => ...) ou "
            ."TenantManager::withinSearchPath() — jamais un SET brut."
        );
    }

    public function test_tolerated_list_stays_fresh(): void
    {
        $appPath = dirname(__DIR__, 3).'/app';

        foreach (self::TOLERATED as $relative) {
            $absolute = $appPath.'/'.substr($relative, strlen('app/'));

            $this->assertFileExists(
                $absolute,
                "Entree obsolete dans TOLERATED : {$relative} n'existe plus — la retirer."
            );

            $this->assertTrue(
                $this->containsExecutedSetSearchPath((string) file_get_contents($absolute)),
                "Entree obsolete dans TOLERATED : {$relative} ne contient plus de SET search_path — la retirer."
            );
        }
    }

    /**
     * Détecte un `SET search_path` réellement exécuté, en ignorant les
     * commentaires `//`, `#` et les blocs `/* ... *\/`.
     */
    private function containsExecutedSetSearchPath(string $source): bool
    {
        $stripped = preg_replace('#/\*.*?\*/#s', '', $source) ?? $source;
        $stripped = preg_replace('#^\s*(//|\#).*$#m', '', $stripped) ?? $stripped;

        return preg_match('/SET\s+search_path/i', $stripped) === 1;
    }
}
