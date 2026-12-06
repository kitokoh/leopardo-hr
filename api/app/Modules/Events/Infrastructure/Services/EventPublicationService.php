<?php

declare(strict_types=1);

namespace App\Modules\Events\Infrastructure\Services;

use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Events\Domain\Enums\EventStatus;
use App\Modules\Events\Domain\Exceptions\EventException;
use App\Modules\Events\Domain\Models\Event;
use App\Modules\Events\Domain\Models\EventPublicLink;
use App\Modules\Events\Domain\Support\EventReference;
use App\Modules\Events\Domain\Support\EventsFeatures;
use App\Shared\Services\PublicCommerce\PublicTenantResolver;
use Closure;

/**
 * Publication et resolution publique d'un evenement (verticale EVENTS,
 * #10287).
 *
 * ## Deux invariants, un seul endroit
 *
 * 1. **Publier** ecrit l'entree d'annuaire (`event_public_links`) et le slug
 *    sur l'evenement. Depublier et archiver la retirent. Un brouillon n'a
 *    donc jamais d'entree : la surface publique ne peut pas le servir, meme
 *    par erreur de code.
 * 2. **Resoudre** un slug passe par `PublicTenantResolver` (BOS-050) : societe
 *    suspendue/expiree, flag `events` coupe, slug inconnu, evenement non
 *    publie -> **404 uniforme**. Aucun de ces cas ne doit etre distinguable,
 *    sinon la surface publique devient un annuaire de tenants.
 *
 * ## Pourquoi le slug ne change jamais apres publication
 *
 * Un lien partage (faire-part, affiche, story) ne doit pas casser parce que
 * l'organisateur a corrige une faute dans le titre. Le slug est fige a la
 * premiere publication ; seul le titre affiche change.
 */
final class EventPublicationService
{
    public function __construct(private readonly PublicTenantResolver $resolver) {}

    /**
     * Publie l'evenement : slug + entree d'annuaire + statut.
     *
     * @throws EventException
     */
    public function publish(Event $event): Event
    {
        if (! $event->status->isEditable()) {
            throw EventException::notEditable($event->status->value);
        }

        $this->assertPublishable($event);

        $slug = $event->slug;

        if ($slug === null || $slug === '') {
            $slug = EventReference::slug($event->title);
        }

        $event->forceFill([
            'slug' => $slug,
            'status' => EventStatus::PUBLISHED,
            'published_at' => $event->published_at ?? now(),
            'archived_at' => null,
        ])->save();

        EventPublicLink::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'company_id' => $event->company_id,
                'event_id' => $event->id,
                'status' => 'published',
            ],
        );

        return $event->refresh();
    }

    /** Retire la page publique (le lien partage cesse de fonctionner). */
    public function unpublish(Event $event): Event
    {
        if (! $event->status->isEditable()) {
            throw EventException::notEditable($event->status->value);
        }

        $this->removePublicEntry($event);

        $event->forceFill(['status' => EventStatus::DRAFT])->save();

        return $event->refresh();
    }

    /**
     * Fin d'evenement : archive, retire la page publique, conserve les
     * donnees (billets, presence, budget, prestataires).
     */
    public function archive(Event $event): Event
    {
        if ($event->status === EventStatus::ARCHIVED) {
            return $event;
        }

        if (! $event->status->canTransitionTo(EventStatus::ARCHIVED)) {
            throw EventException::invalidTransition($event->status->value, EventStatus::ARCHIVED->value);
        }

        $this->removePublicEntry($event);

        $event->forceFill([
            'status' => EventStatus::ARCHIVED,
            'archived_at' => now(),
        ])->save();

        return $event->refresh();
    }

    /**
     * Resout un evenement public par slug, fail-closed.
     *
     * @param  Closure(Event): mixed  $callback
     */
    public function withPublicEvent(string $slug, Closure $callback): mixed
    {
        /** @var EventPublicLink|null $link */
        $link = EventPublicLink::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (! $link instanceof EventPublicLink) {
            abort(404);
        }

        /** @var Company|null $company */
        $company = Company::query()->whereKey($link->company_id)->first();

        if (! $company instanceof Company) {
            abort(404);
        }

        return $this->resolver->withinTenant($company, function () use ($company, $link, $callback): mixed {
            // Gardes fail-closed : statut d'abonnement + flag vertical.
            $this->resolver->assertAccessible($company, EventsFeatures::EVENTS);

            /** @var Event|null $event */
            $event = Event::query()
                ->where('company_id', $company->id)
                ->whereKey($link->event_id)
                ->first();

            if (! $event instanceof Event || ! $event->status->isPubliclyVisible()) {
                abort(404);
            }

            return $callback($event);
        });
    }

    /**
     * Annuaire public : evenements publies de tous les tenants actifs.
     *
     * @return list<array{slug: string, event: Event, company: Company}>
     */
    public function publicDirectory(?string $search = null, ?string $type = null, ?string $city = null, int $limit = 60): array
    {
        $links = EventPublicLink::query()
            ->where('status', 'published')
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $results = [];

        foreach ($links as $link) {
            /** @var Company|null $company */
            $company = Company::query()->whereKey($link->company_id)->first();

            if (! $company instanceof Company) {
                continue;
            }

            if (in_array($company->status, ['suspended', 'expired'], true)) {
                continue;
            }

            if (! $company->hasFeature(EventsFeatures::EVENTS)) {
                continue;
            }

            $event = $this->resolver->withinTenant($company, function () use ($company, $link): ?Event {
                /** @var Event|null $event */
                $event = Event::query()
                    ->where('company_id', $company->id)
                    ->whereKey($link->event_id)
                    ->first();

                return $event instanceof Event && $event->status->isPubliclyVisible() ? $event : null;
            });

            if (! $event instanceof Event) {
                continue;
            }

            if ($search !== null && $search !== '') {
                $haystack = mb_strtolower($event->title.' '.($event->city ?? '').' '.($event->venue_name ?? ''));

                if (! str_contains($haystack, mb_strtolower($search))) {
                    continue;
                }
            }

            if ($type !== null && $type !== '' && $event->type->value !== $type) {
                continue;
            }

            if ($city !== null && $city !== '' && mb_strtolower((string) $event->city) !== mb_strtolower($city)) {
                continue;
            }

            $results[] = ['slug' => $link->slug, 'event' => $event, 'company' => $company];

            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }

    private function removePublicEntry(Event $event): void
    {
        if ($event->slug !== null && $event->slug !== '') {
            EventPublicLink::query()->where('slug', $event->slug)->delete();
        }

        EventPublicLink::query()
            ->where('company_id', $event->company_id)
            ->where('event_id', $event->id)
            ->delete();
    }

    /**
     * Une page publique honnete exige de quoi la comprendre et d'y participer.
     *
     * Sans date de debut, le visiteur ne peut pas savoir quand venir ; sans
     * billet actif ni RSVP, il n'a aucun moyen de repondre. Publier dans ces
     * conditions produirait une page qui ne sert a rien.
     */
    private function assertPublishable(Event $event): void
    {
        if (trim((string) $event->title) === '') {
            throw EventException::notPublishable('titre manquant');
        }

        if ($event->starts_at === null) {
            throw EventException::notPublishable('date de debut manquante');
        }

        $hasActiveTicket = $event->ticketTypes()->where('is_active', true)->exists();
        $hasRsvp = $event->rsvp_public || $event->ticketing_mode->hasRsvp();

        if (! $hasActiveTicket && ! $hasRsvp) {
            throw EventException::notPublishable('aucun billet actif ni RSVP');
        }
    }
}
