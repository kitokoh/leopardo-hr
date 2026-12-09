<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * Issues #10441, #10442 et #3810 (suite) — cohérence de localisation des
 * erreurs rendues SANS route matchée.
 *
 * `SetLocale` est déclaré dans le groupe `api` (bootstrap/app.php:115) : il ne
 * s'exécute que si une route a été trouvée. Un 404 (route inconnue) et un 405
 * (méthode non supportée) sont donc rendus avant lui, avec
 * `config('app.locale')` = 'en', alors qu'un 401 — route trouvée, middleware
 * exécuté — sortait en français (`Language::DEFAULT` = 'fr').
 *
 * #10441 : un 405 exposait en plus le message brut du framework
 * (« The DELETE method is not supported for route api/v1/health. Supported
 * methods: GET, HEAD. ») comme code machine : anglais non localisé, instable
 * d'une route à l'autre, et révélant le chemin + l'énumération des méthodes
 * autorisées. Il sort désormais en `METHOD_NOT_ALLOWED` assaini.
 *
 * Mesuré sur l'API servie (sans en-tête Accept-Language) avant correction :
 *   401 -> "Connexion requise."   (fr)
 *   404 -> "Resource not found."  (en)
 *   405 -> "This HTTP method is not supported…" (en)
 *
 * Note : `Symfony\Component\HttpFoundation\Request::create()` — utilisé par le
 * client de test — injecte par défaut `Accept-Language: en-us,en;q=0.5`. Les
 * tests ci-dessous posent donc TOUJOURS l'en-tête explicitement, sinon ils
 * mesureraient cette valeur par défaut de Symfony et non le comportement de
 * l'application.
 */
final class ErrorLocaleConsistencyTest extends TestCase
{
    public function test_unknown_route_404_is_localized(): void
    {
        $this->getJson('/api/v1/route-qui-nexiste-pas', ['Accept-Language' => 'fr'])
            ->assertStatus(404)
            ->assertJsonPath('error', 'RESOURCE_NOT_FOUND')
            ->assertJsonPath('localized_message', __('errors.NOT_FOUND', [], 'fr'));
    }

    public function test_method_not_allowed_405_is_localized(): void
    {
        $this->deleteJson('/api/v1/health', [], ['Accept-Language' => 'fr'])
            ->assertStatus(405)
            ->assertJsonPath('error', 'METHOD_NOT_ALLOWED')
            ->assertJsonPath('localized_message', __('errors.METHOD_NOT_ALLOWED', [], 'fr'));
    }

    public function test_405_never_leaks_the_framework_message(): void
    {
        $response = $this->deleteJson('/api/v1/health', [], ['Accept-Language' => 'fr']);

        $response->assertStatus(405);

        $body = (string) $response->getContent();

        // Le message du framework énumère les méthodes autorisées et n'est
        // pas localisé : il ne doit apparaître nulle part dans la réponse.
        $this->assertStringNotContainsString('The DELETE method is not supported', $body);
        $this->assertStringNotContainsString('Supported methods', $body);
        $this->assertStringNotContainsString('api/v1/health', $body);
    }

    public function test_accept_language_is_honoured_without_a_matched_route(): void
    {
        $this->getJson('/api/v1/route-qui-nexiste-pas', ['Accept-Language' => 'tr'])
            ->assertStatus(404)
            ->assertJsonPath('localized_message', __('errors.NOT_FOUND', [], 'tr'));

        $this->deleteJson('/api/v1/health', [], ['Accept-Language' => 'ar'])
            ->assertStatus(405)
            ->assertJsonPath('localized_message', __('errors.METHOD_NOT_ALLOWED', [], 'ar'));
    }

    /**
     * L'invariant réellement mesuré avant correction : pour un MÊME en-tête,
     * un 401 (route trouvée) et un 404 (route inconnue) doivent répondre dans
     * la MÊME langue. Avant, le 401 sortait en français et le 404 en anglais.
     */
    public function test_401_and_404_share_the_same_locale_for_the_same_header(): void
    {
        foreach (['fr', 'en', 'tr', 'ar'] as $locale) {
            $unauthorized = $this->getJson('/api/v1/employees', ['Accept-Language' => $locale]);
            $notFound = $this->getJson('/api/v1/route-qui-nexiste-pas', ['Accept-Language' => $locale]);

            $unauthorized->assertStatus(401);
            $notFound->assertStatus(404);

            $this->assertSame(
                __('errors.UNAUTHENTICATED', [], $locale),
                $unauthorized->json('localized_message'),
                "401 non localisé en [{$locale}]",
            );
            $this->assertSame(
                __('errors.NOT_FOUND', [], $locale),
                $notFound->json('localized_message'),
                "404 non localisé en [{$locale}]",
            );
        }
    }
}
