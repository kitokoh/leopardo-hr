<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Issues #10441 et #10442 — cohérence des erreurs HTTP de l'API.
 *
 * #10441 : un 405 exposait le message brut du framework
 * (« The DELETE method is not supported for route api/v1/health. Supported
 * methods: GET, HEAD. ») comme code machine : anglais non localisé, instable
 * d'une route à l'autre, et révélant le chemin + l'énumération des méthodes
 * autorisées. Il doit désormais sortir en `METHOD_NOT_ALLOWED` assaini.
 *
 * #10442 : `SetLocale` vit dans le groupe `api`, donc il ne s'exécute jamais
 * quand aucune route ne matche. Un 404/405 était rendu avec
 * `config('app.locale')` ('en') alors qu'un 401 (route trouvée) sortait en
 * français (`Language::DEFAULT` = 'fr'). Le renderer rejoue la résolution du
 * middleware pour que TOUTE erreur réponde dans la même langue.
 */
class ErrorLocaleConsistencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::prefix('api')->middleware('api')->group(function (): void {
            Route::get('/_test/only-get', fn () => response()->json(['ok' => true]));
        });
    }

    public function test_405_never_leaks_the_framework_message(): void
    {
        $response = $this->call('DELETE', '/api/_test/only-get', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $response->assertStatus(405);

        // `getContent()` est typé `string|false` : PHPStan level 8 refuse de le
        // passer tel quel à `assertStringNotContainsString()`.
        $body = (string) $response->getContent();

        // Le code machine est stable, plus une phrase du framework.
        $this->assertSame('METHOD_NOT_ALLOWED', $response->json('error'));
        $this->assertSame('METHOD_NOT_ALLOWED', $response->json('message'));

        // Aucune fuite : ni la phrase du framework, ni l'énumération des
        // méthodes autorisées, ni le chemin de la route.
        $this->assertStringNotContainsString('The DELETE method is not supported', $body);
        $this->assertStringNotContainsString('Supported methods', $body);
        $this->assertStringNotContainsString('_test/only-get', $body);

        // Le message localisé est bien présent et traduit.
        $this->assertNotEmpty($response->json('localized_message'));
        $this->assertNotSame('METHOD_NOT_ALLOWED', $response->json('localized_message'));
    }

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
