import type { Metadata } from 'next';
import Link from 'next/link';
import { CalendarDays, MapPin, Ticket } from 'lucide-react';
import { normalizeLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';
import { getSiteUrl } from '@/lib/site';
import { searchPublicEvents, type PublicEventSummary } from '@/lib/events-public-api';

/**
 * EVT-08 (#10291) — vitrine grand public `/evenements`.
 *
 * Annuaire SSR INDEXABLE des événements publiés : recherche, filtre par type
 * et par ville, métadonnées Open Graph. Le premier rendu est servi côté
 * serveur via `GET /api/v1/public/events` (EVT-04 #10287, DTO public strict,
 * sans auth) — les crawlers voient donc le contenu, pas un écran de
 * chargement.
 *
 * ## Ce que la page ne fait pas
 *
 * Elle n'expose aucune donnée interne : l'API ne sert que le DTO public
 * (slug, titre, type, lieu, dates, billetterie). Aucun `id`, `company_id` ni
 * e-mail n'arrive ici.
 *
 * ## Identité visuelle
 *
 * Palette propre à la verticale Événements (indigo/violet), cohérente avec le
 * design system existant (cartes arrondies, `backdrop-blur`, typographie
 * `font-black`).
 */

interface EventsPageProps {
  searchParams: Promise<{
    search?: string;
    type?: string;
    city?: string;
    lang?: string;
  }>;
}

const EVENT_TYPES = [
  'wedding',
  'ceremony',
  'concert',
  'conference',
  'festival',
  'corporate',
  'sport',
  'other',
] as const;

export async function generateMetadata({ searchParams }: EventsPageProps): Promise<Metadata> {
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');
  const siteUrl = getSiteUrl();
  const title = t(locale, 'eventsModule.public.metaTitle', 'Agenda — événements à venir');
  const description = t(
    locale,
    'eventsModule.public.metaDescription',
    'Découvrez les mariages, cérémonies, concerts et autres événements publiés par les organisateurs.',
  );

  return {
    title,
    description,
    alternates: { canonical: `${siteUrl}/evenements` },
    robots: { index: true, follow: true },
    openGraph: {
      title,
      description,
      url: `${siteUrl}/evenements`,
      type: 'website',
    },
  };
}

function formatEventDate(locale: string, iso: string | null): string {
  if (!iso) {
    return t(locale as never, 'eventsModule.public.dateTbc', 'Date à confirmer');
  }

  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) {
    return t(locale as never, 'eventsModule.public.dateTbc', 'Date à confirmer');
  }

  return new Intl.DateTimeFormat(locale, {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(date);
}

function EventCard({ event, locale }: { event: PublicEventSummary; locale: string }) {
  const typeLabel = t(locale as never, `eventsModule.types.${event.type}`, event.type_label);

  return (
    <Link
      href={`/evenements/${event.slug}`}
      className="group flex flex-col overflow-hidden rounded-3xl border border-white/50 bg-white/80 shadow-sm backdrop-blur-xl transition hover:-translate-y-0.5 hover:shadow-md"
    >
      {event.cover_image_path ? (
        // eslint-disable-next-line @next/next/no-img-element -- URL publique fournie par l'API, dimensions inconnues
        <img
          src={event.cover_image_path}
          alt={event.title}
          className="h-40 w-full object-cover"
        />
      ) : (
        <div className="flex h-40 w-full items-center justify-center bg-gradient-to-br from-indigo-100 via-violet-100 to-fuchsia-100">
          <CalendarDays className="h-10 w-10 text-indigo-400" aria-hidden="true" />
        </div>
      )}

      <div className="flex flex-1 flex-col gap-2 p-5">
        <span className="w-fit rounded-full bg-indigo-50 px-3 py-1 text-xs font-black uppercase tracking-wide text-indigo-700">
          {typeLabel}
        </span>
        <h2 className="text-lg font-black tracking-tight text-slate-950 group-hover:text-indigo-700">
          {event.title}
        </h2>
        <p className="flex items-center gap-1.5 text-sm text-slate-600">
          <CalendarDays className="h-4 w-4 text-indigo-500" aria-hidden="true" />
          {formatEventDate(locale, event.starts_at)}
        </p>
        {event.city || event.venue_name ? (
          <p className="flex items-center gap-1.5 text-sm text-slate-500">
            <MapPin className="h-4 w-4 text-indigo-500" aria-hidden="true" />
            {[event.venue_name, event.city].filter(Boolean).join(', ')}
          </p>
        ) : null}
        {event.is_sold_out ? (
          <span className="mt-auto w-fit rounded-xl bg-rose-50 px-3 py-1 text-xs font-black text-rose-700">
            {t(locale as never, 'eventsModule.public.soldOut', 'Complet')}
          </span>
        ) : event.ticketing_mode !== 'rsvp' ? (
          <span className="mt-auto inline-flex w-fit items-center gap-1 rounded-xl bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700">
            <Ticket className="h-3.5 w-3.5" aria-hidden="true" />
            {t(locale as never, 'eventsModule.modes.ticket', 'Billetterie')}
          </span>
        ) : null}
      </div>
    </Link>
  );
}

export default async function EventsPage({ searchParams }: EventsPageProps) {
  const params = await searchParams;
  const locale = normalizeLocale(params.lang ?? '');
  const dir = catalogDirection(locale);

  const search = (params.search ?? '').slice(0, 120);
  const type = EVENT_TYPES.includes(params.type as (typeof EVENT_TYPES)[number])
    ? (params.type as string)
    : '';
  const city = (params.city ?? '').slice(0, 120);

  const events = await searchPublicEvents({
    search: search || undefined,
    type: type || undefined,
    city: city || undefined,
    limit: 60,
  });

  return (
    <div
      dir={dir}
      className="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50/40 to-violet-50/40 px-4 py-10"
    >
      <div className="mx-auto max-w-6xl space-y-8">
        <header className="space-y-3">
          <p className="text-xs font-black uppercase tracking-[0.2em] text-indigo-600">
            {t(locale, 'eventsModule.title', 'Événements')}
          </p>
          <h1 className="text-4xl font-black tracking-tight text-slate-950">
            {t(locale, 'eventsModule.public.metaTitle', 'Agenda — événements à venir')}
          </h1>
          <p className="max-w-2xl text-sm text-slate-600">
            {t(
              locale,
              'eventsModule.public.metaDescriptionShort',
              'Mariages, cérémonies, concerts : découvrez les événements publiés et réservez vos billets.',
            )}
          </p>
        </header>

        {/* Filtres — formulaire GET, donc crawlable et partageable */}
        <form
          method="get"
          className="grid gap-3 rounded-3xl border border-white/50 bg-white/80 p-4 shadow-sm backdrop-blur-xl sm:grid-cols-[1fr_auto_auto_auto]"
        >
          <input
            type="search"
            name="search"
            defaultValue={search}
            placeholder={t(locale, 'eventsModule.public.searchPlaceholder', 'Rechercher un événement')}
            className="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-400"
          />
          <select
            name="type"
            defaultValue={type}
            aria-label={t(locale, 'eventsModule.form.type', 'Type')}
            className="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900"
          >
            <option value="">{t(locale, 'eventsModule.filter.all', 'Tous')}</option>
            {EVENT_TYPES.map((value) => (
              <option key={value} value={value}>
                {t(locale, `eventsModule.types.${value}`, value)}
              </option>
            ))}
          </select>
          <input
            type="text"
            name="city"
            defaultValue={city}
            placeholder={t(locale, 'eventsModule.form.city', 'Ville')}
            className="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none focus:border-indigo-400"
          />
          <button
            type="submit"
            className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-black text-white transition hover:bg-indigo-700"
          >
            {t(locale, 'eventsModule.public.filterAction', 'Filtrer')}
          </button>
        </form>

        {events === null ? (
          <p className="rounded-3xl border border-rose-200 bg-rose-50 p-6 text-sm font-bold text-rose-700">
            {t(locale, 'eventsModule.errorGeneric', 'Une erreur est survenue. Merci de réessayer.')}
          </p>
        ) : events.length === 0 ? (
          <div className="rounded-3xl border border-white/50 bg-white/80 p-10 text-center shadow-sm backdrop-blur-xl">
            <h2 className="text-lg font-black text-slate-950">
              {t(locale, 'eventsModule.empty.title', 'Aucun événement')}
            </h2>
            <p className="mt-1 text-sm text-slate-600">
              {t(
                locale,
                'eventsModule.public.emptyBody',
                'Aucun événement publié ne correspond à votre recherche pour le moment.',
              )}
            </p>
          </div>
        ) : (
          <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {events.map((event) => (
              <li key={event.slug}>
                <EventCard event={event} locale={locale} />
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}
