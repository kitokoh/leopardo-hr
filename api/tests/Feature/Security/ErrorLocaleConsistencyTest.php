<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * Issue #10442 — localisation cohérente des erreurs de l'API.
 *
 * `SetLocale` est déclaré dans le groupe `api` : il ne s'exécute QUE si une
 * route a été trouvée. Les 404 (route inconnue) et 405 (méthode non
 * supportée) sont rendus AVANT lui, donc avec `config('app.locale')` ('en'),
 * alors qu'un 401 (route trouvée, middleware exécuté) sortait en français
 * (`Language::DEFAULT` = 'fr'). Trois erreurs de la même API répondaient dans
 * deux langues différentes.
 *
 * Le renderer rejoue désormais la résolution de `SetLocale` pour que TOUTE
 * réponse d'erreur soit localisée de façon cohérente.
 */
class ErrorLocaleConsistencyTest extends TestCase
{
    public function test_401_and_404_share_the_same_locale_without_any_header(): void
    {
        $unauth = $this->getJson('/api/v1/employees');
        $notFound = $this->getJson('/api/v1/nexistepas');

        $unauth->assertStatus(401);
        $notFound->assertStatus(404);

        // Sans en-tête, les deux doivent tomber sur la locale par défaut de
        // l'application (fr) — pas l'une en fr et l'autre en en.
        $this->assertSame(
            __('errors.UNAUTHENTICATED', [], 'fr'),
            $unauth->json('localized_message'),
        );
        $this->assertSame(
            __('errors.NOT_FOUND', [], 'fr'),
            $notFound->json('localized_message'),
        );
    }

    public function test_404_follows_the_accept_language_header(): void
    {
        foreach (['fr', 'en', 'tr', 'ar'] as $locale) {
            $response = $this->getJson('/api/v1/nexistepas', ['Accept-Language' => $locale]);

            $response->assertStatus(404);
            $this->assertSame(
                __('errors.NOT_FOUND', [], $locale),
                $response->json('localized_message'),
                "Le 404 doit être servi en {$locale}.",
            );
        }
    }

    public function test_405_follows_the_accept_language_header(): void
    {
        // `DELETE /api/v1/health` n'est pas supporté : 405 rendu avant
        // `SetLocale`, donc c'est le renderer qui doit localiser.
        foreach (['fr', 'en', 'tr', 'ar'] as $locale) {
            $response = $this->call('DELETE', '/api/v1/health', [], [], [], [
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_ACCEPT_LANGUAGE' => $locale,
            ]);

            $response->assertStatus(405);
            $this->assertSame(
                __('errors.METHOD_NOT_ALLOWED', [], $locale),
                $response->json('localized_message'),
                "Le 405 doit être servi en {$locale}.",
            );
        }
    }
}
