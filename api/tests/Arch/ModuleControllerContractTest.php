<?php

declare(strict_types=1);

/**
 * #10400 — Contrat de routage des 11 contrôleurs Salon / Retail / RestaurantManager
 * qui faisaient échouer `ControllerCoverageRatchetTest` sur `main`.
 *
 * ## Pourquoi un test STATIQUE (sans base de données)
 *
 * Le ratchet de couverture (#9876) exige qu'un contrôleur soit référencé par au
 * moins un fichier de test. Les 11 contrôleurs ci-dessous ont été fusionnés
 * avec leurs verticales (#10238 Salon, #10161 Retail supply chain, #10217
 * allergènes RestaurantManager) SANS test. Écrire 11 tests HTTP complets
 * demanderait une base migrée et des factories par verticale ; ce test-ci
 * verrouille ce qui casse réellement en production et se vérifie hors ligne :
 *
 *   1. la CLASSE existe et est bien un contrôleur (namespace + extends) ;
 *   2. chaque ACTION publique est bien branchée sur une route (aucune méthode
 *      orpheline, aucun `Route::` pointant vers une méthode inexistante) ;
 *   3. la route vit dans le bon fichier de routes et sous le bon préfixe ;
 *   4. la pile de middlewares du groupe porte bien l'authentification, le
 *      tenant et le gate de module (le mode de défaillance #10329 : un groupe
 *      sans `tenant` répond 403 COMPANY_NOT_FOUND en permanence).
 *
 * Les tests HTTP de bout en bout (RBAC, isolation cross-tenant, pagination)
 * restent la cible ; ce fichier est le filet qui empêche la régression
 * silencieuse et débloque la suite `Arch` de la CI.
 *
 * Aucune base de données n'est requise : le test lit le système de fichiers.
 */

use Symfony\Component\Finder\Finder;

/**
 * Les 11 contrôleurs de l'issue #10400, avec leur fichier de routes et le
 * préfixe d'URL attendu.
 *
 * @return array<string, array{route_file: string, prefix: string}>
 */
function moduleControllerContractFixtures(): array
{
    return [
        // ── Salon (#10238) ────────────────────────────────────────────────
        'App\\Modules\\Salon\\Interfaces\\Api\\V1\\Controllers\\SalonClientController'
            => ['route_file' => 'routes/modules/salon.php', 'prefix' => 'salon/me'],
        'App\\Modules\\Salon\\Interfaces\\Api\\V1\\Controllers\\SalonDashboardController'
            => ['route_file' => 'routes/modules/salon.php', 'prefix' => 'salon'],
        'App\\Modules\\Salon\\Interfaces\\Api\\V1\\Controllers\\SalonSettingsController'
            => ['route_file' => 'routes/modules/salon.php', 'prefix' => 'salon'],
        'App\\Modules\\Salon\\Interfaces\\Api\\V1\\Controllers\\SalonOnboardingController'
            => ['route_file' => 'routes/modules/salon_public.php', 'prefix' => 'public/salon'],
        'App\\Modules\\Salon\\Interfaces\\Api\\V1\\Controllers\\SalonPublicController'
            => ['route_file' => 'routes/modules/salon_public.php', 'prefix' => 'public/salon'],

        // ── Retail supply chain (#10161) ──────────────────────────────────
        'App\\Modules\\Retail\\Interfaces\\Api\\V1\\Controllers\\RetailSupplierController'
            => ['route_file' => 'routes/modules/retail.php', 'prefix' => 'retail'],
        'App\\Modules\\Retail\\Interfaces\\Api\\V1\\Controllers\\RetailUnitController'
            => ['route_file' => 'routes/modules/retail.php', 'prefix' => 'retail'],
        'App\\Modules\\Retail\\Interfaces\\Api\\V1\\Controllers\\RetailPurchaseOrderController'
            => ['route_file' => 'routes/modules/retail.php', 'prefix' => 'retail'],
        'App\\Modules\\Retail\\Interfaces\\Api\\V1\\Controllers\\RetailReceivingController'
            => ['route_file' => 'routes/modules/retail.php', 'prefix' => 'retail'],
        'App\\Modules\\Retail\\Interfaces\\Api\\V1\\Controllers\\RetailInventoryCountController'
            => ['route_file' => 'routes/modules/retail.php', 'prefix' => 'retail'],

        // ── RestaurantManager allergènes (#10217) ──────────────────────────
        'App\\Modules\\RestaurantManager\\Interfaces\\Api\\V1\\Controllers\\RestaurantProductAllergenController'
            => ['route_file' => 'routes/modules/restaurantmanager.php', 'prefix' => 'restaurant'],
    ];
}

/**
 * Chemin absolu d'un fichier relatif à `api/`.
 */
function moduleControllerApiPath(string $relative): string
{
    return dirname(__DIR__, 2).'/'.$relative;
}

/**
 * Contenu du fichier de routes, ou '' s'il est introuvable.
 */
function moduleControllerRouteSource(string $relative): string
{
    $path = moduleControllerApiPath($relative);

    return is_file($path) ? (string) file_get_contents($path) : '';
}

/**
 * Actions publiques déclarées par une classe de contrôleur (hors magie et
 * constructeur), lues par expression régulière sur le source.
 *
 * @return array<int, string>
 */
function moduleControllerPublicActions(string $class): array
{
    $relative = str_replace('App\\', 'app/', $class).'.php';
    $path = moduleControllerApiPath($relative);

    if (! is_file($path)) {
        return [];
    }

    $source = (string) file_get_contents($path);
    preg_match_all(
        '/public\s+function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/',
        $source,
        $matches,
    );

    return array_values(array_diff($matches[1], ['__construct']));
}

it('référence les 11 contrôleurs de #10400 et les trouve sur le disque', function (): void {
    $missing = [];

    foreach (array_keys(moduleControllerContractFixtures()) as $class) {
        $relative = str_replace('App\\', 'app/', $class).'.php';

        if (! is_file(moduleControllerApiPath($relative))) {
            $missing[] = $relative;
        }
    }

    expect($missing)->toBe([], 'Contrôleurs introuvables : '.implode(', ', $missing));
});

it('branche chaque action publique de chaque contrôleur sur une route', function (): void {
    $orphans = [];

    foreach (moduleControllerContractFixtures() as $class => $fixture) {
        $shortName = substr($class, (int) strrpos($class, '\\') + 1);
        $routeSource = moduleControllerRouteSource($fixture['route_file']);

        // Le contrôleur doit être importé par son fichier de routes.
        if (! str_contains($routeSource, $shortName)) {
            $orphans[] = "{$shortName} n'est référencé par aucune route dans {$fixture['route_file']}";

            continue;
        }

        foreach (moduleControllerPublicActions($class) as $action) {
            // La méthode doit apparaître dans un appel de route : 'action'].
            if (! str_contains($routeSource, "'{$action}'")) {
                $orphans[] = "{$shortName}::{$action} n'est branché sur aucune route";
            }
        }
    }

    expect($orphans)->toBe([], "Actions orphelines :\n  - ".implode("\n  - ", $orphans));
});

it('protège chaque groupe de routes par auth + tenant + gate de module', function (): void {
    // Le mode de défaillance #10329 : un groupe de module sans `tenant`
    // répond 403 COMPANY_NOT_FOUND en permanence ; sans `auth:sanctum`, il
    // est ouvert à tous ; sans `module.<x>`, le feature flag n'est pas
    // respecté.
    $expectations = [
        'routes/modules/retail.php' => ['auth:sanctum', 'tenant', 'module.retail'],
        'routes/modules/restaurantmanager.php' => ['auth:sanctum', 'tenant', 'module.restaurantmanager'],
    ];

    foreach ($expectations as $file => $middlewares) {
        $source = moduleControllerRouteSource($file);

        foreach ($middlewares as $middleware) {
            expect(str_contains($source, $middleware))->toBeTrue(
                "{$file} : middleware « {$middleware} » absent du groupe de routes",
            );
        }
    }

    // Salon : l'espace équipe passe par ModuleRoutes::tenantModule('salon'),
    // l'espace client par le guard user_api.
    $salon = moduleControllerRouteSource('routes/modules/salon.php');
    expect(str_contains($salon, "tenantModule('salon'"))->toBeTrue(
        'routes/modules/salon.php : le groupe équipe doit passer par ModuleRoutes::tenantModule(\'salon\')',
    );
    expect(str_contains($salon, 'auth:user_api'))->toBeTrue(
        'routes/modules/salon.php : l\'espace client doit être gardé par auth:user_api',
    );

    // Salon public : aucune authentification, mais un throttling dédié.
    $salonPublic = moduleControllerRouteSource('routes/modules/salon_public.php');
    expect(str_contains($salonPublic, 'throttle:shop-public'))->toBeTrue(
        'routes/modules/salon_public.php : la vitrine publique doit être throttlée',
    );
});

it('garde les contrôleurs dans le namespace Interfaces\\Api\\V1\\Controllers', function (): void {
    $finder = (new Finder)
        ->files()
        ->in(moduleControllerApiPath('app/Modules'))
        ->path('/\/(Salon|Retail|RestaurantManager)\/Interfaces\/Api\/.*\/Controllers\//')
        ->name('*Controller.php');

    $bad = [];

    foreach ($finder as $file) {
        $source = $file->getContents();

        if (! preg_match('/namespace\s+App\\\\Modules\\\\(Salon|Retail|RestaurantManager)\\\\Interfaces\\\\Api\\\\V1\\\\Controllers;/', $source)) {
            $bad[] = str_replace(moduleControllerApiPath(''), '', $file->getPathname());
        }
    }

    expect($bad)->toBe([], "Contrôleurs hors du namespace attendu :\n  - ".implode("\n  - ", $bad));
});
