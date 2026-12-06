<?php

declare(strict_types=1);

namespace Tests\Feature\Events;

use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Enums\EventType;
use App\Modules\Events\Domain\Enums\TicketingMode;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Infrastructure\Services\EventPublicationService;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * EVT-08 (#10291) — surface PUBLIQUE des evenements, de bout en bout.
 *
 * ## L'invariant central : 404 uniforme
 *
 * Slug inconnu, evenement brouillon, evenement archive et tenant sans le flag
 * `events` doivent produire la MEME reponse. Un 403 sur l'un d'eux
 * confirmerait l'existence de la ressource et permettrait d'enumerer les
 * evenements d'un tenant.
 *
 * ## Ce que ces tests mesurent
 *
 * Le contrat observable (code HTTP + payload), pas l'implementation : le
 * service de publication peut etre reecrit sans casser les tests.
 */
final class PublicEventSurfaceTest extends TestCase
{
    use RefreshTenantDatabase;

    /**
     * @param  array<string, bool>  $features
     */
    private function company(array $features = ['events' => true, 'notifications' => true]): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'CM',
            'currency' => 'XAF',
            'features' => $features,
        ]);

        return $company;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function event(Company $company, array $attributes = []): Event
    {
        return app(TenantManager::class)->withinTenant($company, function () use ($company, $attributes): Event {
            /** @var Event $event */
            $event = Event::create(array_merge([
                'company_id' => $company->id,
                'title' => 'Mariage de Awa et Karim',
                'type' => EventType::WEDDING->value,
                'ticketing_mode' => TicketingMode::RSVP->value,
                'description' => 'Une celebration familiale.',
                'venue_name' => 'Salle des fetes',
                'city' => 'Douala',
                'country' => 'CM',
                'starts_at' => now()->addMonth(),
                'timezone' => 'Africa/Douala',
                'currency' => 'XAF',
                'status' => EventStatus::DRAFT->value,
                'rsvp_public' => true,
            ], $attributes));

            return $event;
        });
    }

    private function publish(Company $company, Event $event): Event
    {
        return app(TenantManager::class)->withinTenant(
            $company,
            fn (): Event => app(EventPublicationService::class)->publish($event),
        );
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->getJson('/api/v1/public/events/slug-inexistant')->assertNotFound();
    }

    public function test_draft_event_is_not_served(): void
    {
        $company = $this->company();
        $this->event($company);

        // Aucune entree d'annuaire n'existe pour un brouillon : 404.
        $this->getJson('/api/v1/public/events/mariage-awa-karim')->assertNotFound();
    }

    public function test_published_event_is_served_without_internal_state(): void
    {
        $company = $this->company();
        $event = $this->publish($company, $this->event($company));

        $this->assertNotNull($event->slug);

        $response = $this->getJson('/api/v1/public/events/'.$event->slug);

        $response->assertOk();
        $response->assertJsonPath('data.slug', $event->slug);
        $response->assertJsonPath('data.title', 'Mariage de Awa et Karim');
        $response->assertJsonPath('data.type', 'wedding');

        // Aucune donnee interne ne fuit.
        foreach (['id', 'company_id', 'created_by', 'status', 'archived_at', 'contact_email'] as $forbidden) {
            $response->assertJsonMissingPath('data.'.$forbidden);
        }
    }

    public function test_archived_event_page_is_removed(): void
    {
        $company = $this->company();
        $event = $this->publish($company, $this->event($company));
        $slug = $event->slug;

        app(TenantManager::class)->withinTenant(
            $company,
            fn (): Event => app(EventPublicationService::class)->archive($event),
        );

        // Fin d'evenement : la page publique cesse de repondre.
        $this->getJson('/api/v1/public/events/'.$slug)->assertNotFound();
    }

    public function test_unpublished_event_page_is_removed(): void
    {
        $company = $this->company();
        $event = $this->publish($company, $this->event($company));
        $slug = $event->slug;

        app(TenantManager::class)->withinTenant(
            $company,
            fn (): Event => app(EventPublicationService::class)->unpublish($event),
        );

        $this->getJson('/api/v1/public/events/'.$slug)->assertNotFound();
    }

    public function test_tenant_without_events_flag_is_not_served(): void
    {
        $company = $this->company(['notifications' => true]);
        $event = $this->event($company);

        // Publication directe en base : le flag coupe la surface publique.
        app(TenantManager::class)->withinTenant($company, function () use ($event): void {
            $event->forceFill([
                'slug' => 'evenement-sans-flag',
                'status' => EventStatus::PUBLISHED->value,
                'published_at' => now(),
            ])->save();

            \App\Modules\Events\Domain\Models\EventPublicLink::query()->create([
                'slug' => 'evenement-sans-flag',
                'company_id' => $event->company_id,
                'event_id' => $event->id,
                'status' => 'published',
            ]);
        });

        $this->getJson('/api/v1/public/events/evenement-sans-flag')->assertNotFound();
    }

    public function test_public_directory_lists_only_published_events(): void
    {
        $company = $this->company();
        $published = $this->publish($company, $this->event($company, ['title' => 'Concert de gala']));
        $this->event($company, ['title' => 'Brouillon prive']);

        $response = $this->getJson('/api/v1/public/events');

        $response->assertOk();
        $slugs = array_column($response->json('data'), 'slug');

        $this->assertContains($published->slug, $slugs);
        $this->assertNotContains('brouillon-prive', $slugs);
    }
}
