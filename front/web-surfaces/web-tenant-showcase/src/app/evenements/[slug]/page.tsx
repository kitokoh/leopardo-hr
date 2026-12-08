import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { ArrowLeft, CalendarDays, MapPin, Ticket } from 'lucide-react';
import { normalizeLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';
import { getSiteUrl } from '@/lib/site';
import { JsonLd } from '@/components/JsonLd';
import { getPublicEvent, type PublicEventProfile } from '@/lib/events-public-api';

/**
 * EVT-08 (#10291) — page publique d'un événement (`/evenements/{slug}`).
 *
 * SSR indexable : présentation, informations pratiques, programme,
 * billetterie et invitation (RSVP). Le contenu vient de
 * `GET /api/v1/public/events/{slug}` (EVT-04 #10287), qui répond **404
 * uniforme** pour un slug inconnu, un brouillon, un événement archivé ou un
 * tenant sans le flag `events` — la page ne peut donc pas distinguer ces cas,
 * et c'est voulu (aucune énumération possible).
 *
 * ## Aucune donnée interne
 *
 * Le DTO public ne porte ni `id`, ni `company_id`, ni e-mail d'acheteur. La
 * page n'affiche que ce que l'organisateur a choisi de publier.
 */

interface EventPageProps {
  params: Promise<{ slug: string }>;
  searchParams: Promise<{ lang?: string }>;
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
    dateStyle: 'full',
    timeStyle: 'short',
  }).format(date);
}

function formatPrice(locale: string, amount: number, currency: string): string {
  try {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(amount);
  } catch {
    return `${amount} ${currency}`;
  }
}

export async function generateMetadata({ params, searchParams }: EventPageProps): Promise<Metadata> {
  const { slug } = await params;
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');
  const event = await getPublicEvent(slug);
  const siteUrl = getSiteUrl();

  if (!event) {
    return {
      title: t(locale, 'eventsModule.public.notFoundTitle', 'Événement introuvable — Agenda'),
      robots: { index: false, follow: false },
    };
  }

  const title = event.city ? `${event.title} — ${event.city}` : event.title;
  const description =
    event.description ??
    t(
      locale,
      'eventsModule.public.metaDescriptionShort',
      'Mariages, cérémonies, concerts : découvrez les événements publiés et réservez vos billets.',
    );

  return {
    title,
    description,
    alternates: { canonical: `${siteUrl}/evenements/${event.slug}` },
    robots: { index: true, follow: true },
    openGraph: {
      title,
      description,
      url: `${siteUrl}/evenements/${event.slug}`,
      type: 'website',
      images: event.cover_image_path ? [event.cover_image_path] : undefined,
    },
  };
}

function eventJsonLd(event: PublicEventProfile): Record<string, unknown> {
  const siteUrl = getSiteUrl();
  const data: Record<string, unknown> = {
    '@context': 'https://schema.org',
    '@type': 'Event',
    name: event.title,
    url: `${siteUrl}/evenements/${event.slug}`,
    eventStatus: 'https://schema.org/EventScheduled',
    eventAttendanceMode: 'https://schema.org/OfflineEventAttendanceMode',
  };

  if (event.description) {
    data.description = event.description;
  }
  if (event.cover_image_path) {
    data.image = event.cover_image_path;
  }
  if (event.starts_at) {
    data.startDate = event.starts_at;
  }
  if (event.ends_at) {
    data.endDate = event.ends_at;
  }
  if (event.venue_name || event.city) {
    data.location = {
      '@type': 'Place',
      ...(event.venue_name ? { name: event.venue_name } : {}),
      address: {
        '@type': 'PostalAddress',
        ...(event.venue_address ? { streetAddress: event.venue_address } : {}),
        ...(event.city ? { addressLocality: event.city } : {}),
        ...(event.country ? { addressCountry: event.country } : {}),
      },
    };
  }
  if (event.organizer) {
    data.organizer = { '@type': 'Organization', name: event.organizer };
  }

  return data;
}

export default async function EventPage({ params, searchParams }: EventPageProps) {
  const { slug } = await params;
  const { lang } = await searchParams;
  const locale = normalizeLocale(lang ?? '');
  const dir = catalogDirection(locale);

  const event = await getPublicEvent(slug);

  if (!event) {
    notFound();
  }

  const typeLabel = t(locale, `eventsModule.types.${event.type}`, event.type_label);
  const hasTickets = event.ticketing_mode !== 'rsvp' && event.ticket_types.length > 0;

  return (
    <div
      dir={dir}
      className="min-h-screen bg-gradient-to-br from-slate-50 via-indigo-50/40 to-violet-50/40 px-4 py-10"
    >
      <JsonLd data={eventJsonLd(event)} />
      <div className="mx-auto max-w-4xl space-y-8">
        <Link
          href="/evenements"
          className="inline-flex items-center gap-1.5 text-sm font-bold text-indigo-700 hover:text-indigo-900"
        >
          <ArrowLeft className="h-4 w-4" aria-hidden="true" />
          {t(locale, 'eventsModule.back', 'Retour')}
        </Link>

        <header className="overflow-hidden rounded-3xl border border-white/50 bg-white/80 shadow-sm backdrop-blur-xl">
          {event.cover_image_path ? (
            // eslint-disable-next-line @next/next/no-img-element -- URL publique fournie par l'API, dimensions inconnues
            <img
              src={event.cover_image_path}
              alt={event.title}
              className="h-56 w-full object-cover sm:h-72"
            />
          ) : null}
          <div className="space-y-3 p-6">
            <span className="w-fit rounded-full bg-indigo-50 px-3 py-1 text-xs font-black uppercase tracking-wide text-indigo-700">
              {typeLabel}
            </span>
            <h1 className="text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">
              {event.title}
            </h1>
            <p className="flex items-center gap-1.5 text-sm font-bold text-slate-700">
              <CalendarDays className="h-4 w-4 text-indigo-500" aria-hidden="true" />
              {formatEventDate(locale, event.starts_at)}
            </p>
            {event.venue_name || event.city ? (
              <p className="flex items-center gap-1.5 text-sm text-slate-600">
                <MapPin className="h-4 w-4 text-indigo-500" aria-hidden="true" />
                {[event.venue_name, event.venue_address, event.city].filter(Boolean).join(', ')}
              </p>
            ) : null}
            {event.is_sold_out ? (
              <span className="inline-block rounded-xl bg-rose-50 px-3 py-1 text-xs font-black text-rose-700">
                {t(locale, 'eventsModule.public.soldOut', 'Complet')}
              </span>
            ) : null}
          </div>
        </header>

        {event.description ? (
          <section className="rounded-3xl border border-white/50 bg-white/80 p-6 shadow-sm backdrop-blur-xl">
            <h2 className="mb-2 text-lg font-black tracking-tight text-slate-950">
              {t(locale, 'eventsModule.public.aboutTitle', 'À propos')}
            </h2>
            <p className="whitespace-pre-line text-sm text-slate-600">{event.description}</p>
          </section>
        ) : null}

        {event.program ? (
          <section className="rounded-3xl border border-white/50 bg-white/80 p-6 shadow-sm backdrop-blur-xl">
            <h2 className="mb-2 text-lg font-black tracking-tight text-slate-950">
              {t(locale, 'eventsModule.public.programTitle', 'Programme')}
            </h2>
            <p className="whitespace-pre-line text-sm text-slate-600">{event.program}</p>
          </section>
        ) : null}

        {hasTickets ? (
          <section className="rounded-3xl border border-white/50 bg-white/80 p-6 shadow-sm backdrop-blur-xl">
            <h2 className="mb-4 flex items-center gap-2 text-lg font-black tracking-tight text-slate-950">
              <Ticket className="h-5 w-5 text-indigo-500" aria-hidden="true" />
              {t(locale, 'eventsModule.tabs.tickets', 'Billetterie')}
            </h2>
            <ul className="space-y-3">
              {event.ticket_types.map((ticket) => (
                <li
                  key={ticket.key}
                  className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-white p-4"
                >
                  <div>
                    <p className="font-black text-slate-950">{ticket.name}</p>
                    {ticket.description ? (
                      <p className="text-sm text-slate-500">{ticket.description}</p>
                    ) : null}
                    <p className="mt-1 text-xs font-bold text-slate-500">
                      {ticket.remaining === null
                        ? t(locale, 'eventsModule.public.unlimited', 'Disponibilité non limitée')
                        : `${ticket.remaining} ${t(locale, 'eventsModule.public.remaining', 'places restantes')}`}
                    </p>
                  </div>
                  <div className="text-right">
                    <p className="text-lg font-black text-indigo-700">
                      {ticket.is_free
                        ? t(locale, 'eventsModule.public.free', 'Gratuit')
                        : formatPrice(locale, ticket.price, ticket.currency)}
                    </p>
                    {!ticket.is_on_sale ? (
                      <p className="text-xs font-bold text-rose-600">
                        {t(locale, 'eventsModule.tickets.offSale', 'Vente fermée')}
                      </p>
                    ) : null}
                  </div>
                </li>
              ))}
            </ul>
            <p className="mt-4 text-xs text-slate-500">
              {t(
                locale,
                'eventsModule.public.orderHint',
                'La réservation se fait depuis la page de l’événement, sans créer de compte.',
              )}
            </p>
          </section>
        ) : event.rsvp_enabled ? (
          <section className="rounded-3xl border border-white/50 bg-white/80 p-6 shadow-sm backdrop-blur-xl">
            <h2 className="mb-2 text-lg font-black tracking-tight text-slate-950">
              {t(locale, 'eventsModule.modes.rsvp', 'Invitation (RSVP)')}
            </h2>
            <p className="text-sm text-slate-600">
              {t(
                locale,
                'eventsModule.public.rsvpHint',
                'Cet événement se gère sur invitation : répondez depuis le lien personnel reçu de l’organisateur.',
              )}
            </p>
          </section>
        ) : null}

        {event.contact_phone ? (
          <p className="text-sm text-slate-600">
            {t(locale, 'eventsModule.public.contact', 'Contact')} : {event.contact_phone}
          </p>
        ) : null}
      </div>
    </div>
  );
}
