import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { CalendarDays, MapPin, Phone, Ticket, Users } from 'lucide-react';
import { resolveApiBaseUrl } from '@/lib/api-client';
import { eventsFetchSignal } from '@/lib/events-public-api';
import { SITE_URL } from '@/lib/site-url';
import { t } from '@/lib/i18n/locale-catalog';
import { PublicEventBooking } from './PublicEventBooking';

/**
 * Page PUBLIQUE d'un événement (`/agenda/{slug}`) — EVT-06 (#10289).
 *
 * C'est la page que l'organisateur crée pour expliquer son événement, donner
 * les informations pratiques et vendre/attribuer les billets. Elle est
 * supprimée de fait à la fin de l'événement : dès que l'organisateur archive
 * l'événement (ou le dépublie), l'API publique répond 404 et cette page
 * renvoie `notFound()` — le lien partagé cesse de fonctionner, sans laisser
 * de page fantôme indexée.
 *
 * ## 404 uniforme
 *
 * L'API ne distingue jamais « slug inconnu » de « événement non publié » : les
 * deux répondent 404. La page relaie ce comportement tel quel — elle ne
 * révèle pas l'existence d'un brouillon.
 *
 * ## Aucune donnée interne
 *
 * Le DTO public ne contient ni `id`, ni `company_id`, ni e-mail d'acheteur.
 * La commande se fait par `ticket_type_key` (index stable), jamais par id.
 */

type PublicTicketType = {
  key: number;
  name: string;
  description: string | null;
  price_minor: number;
  price: number;
  currency: string;
  remaining: number | null;
  min_per_order: number;
  max_per_order: number;
  is_free: boolean;
  is_on_sale: boolean;
};

type PublicEvent = {
  slug: string;
  title: string;
  type: string;
  type_label: string;
  description: string | null;
  program: string | null;
  venue_name: string | null;
  venue_address: string | null;
  city: string | null;
  country: string | null;
  starts_at: string | null;
  ends_at: string | null;
  timezone: string | null;
  currency: string;
  cover_image_path: string | null;
  contact_phone: string | null;
  ticketing_mode: string;
  rsvp_enabled: boolean;
  is_sold_out: boolean;
  remaining_seats: number | null;
  ticket_types?: PublicTicketType[];
};

async function loadEvent(slug: string): Promise<PublicEvent | null> {
  try {
    const response = await fetch(`${resolveApiBaseUrl()}/public/events/${encodeURIComponent(slug)}`, {
      // Borne dure : une API injoignable au build ne doit pas bloquer la
      // generation statique jusqu'au timeout de 60 s par tentative.
      signal: AbortSignal.timeout(5000),
      headers: { Accept: 'application/json' },
      next: { revalidate: 60 },
      signal: eventsFetchSignal(),
    });
    if (!response.ok) return null;
    const payload = (await response.json()) as { data?: PublicEvent };
    return payload.data ?? null;
  } catch {
    return null;
  }
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const event = await loadEvent(slug);

  if (!event) {
    return {
      title: t('fr', 'eventsModule.public.notFoundTitle'),
      robots: { index: false, follow: false },
    };
  }

  const description =
    event.description ??
    [event.type_label, event.venue_name, event.city].filter(Boolean).join(' · ');

  return {
    title: `${event.title} — Agenda`,
    description,
    alternates: { canonical: `${SITE_URL}/agenda/${event.slug}` },
    robots: { index: true, follow: true },
    openGraph: {
      title: event.title,
      description,
      type: 'website',
      url: `${SITE_URL}/agenda/${event.slug}`,
      images: event.cover_image_path ? [event.cover_image_path] : undefined,
    },
  };
}

function formatDate(value: string | null): string {
  if (!value) return t('fr', 'eventsModule.public.dateTbc');
  try {
    return new Intl.DateTimeFormat('fr', { dateStyle: 'full', timeStyle: 'short' }).format(new Date(value));
  } catch {
    return value;
  }
}

function formatMoney(minor: number, currency: string): string {
  try {
    return new Intl.NumberFormat('fr', { style: 'currency', currency }).format(minor / 100);
  } catch {
    return `${(minor / 100).toFixed(2)} ${currency}`;
  }
}

export default async function PublicEventPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const event = await loadEvent(slug);

  // Slug inconnu, brouillon, archivé, annulé ou tenant suspendu : 404.
  if (!event) notFound();

  const ticketTypes = event.ticket_types ?? [];
  const showTickets = event.ticketing_mode !== 'rsvp' && ticketTypes.length > 0;

  return (
    <div className="min-h-screen bg-slate-50 dark:bg-slate-950">
      <header className="border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
        <div className="mx-auto flex max-w-4xl items-center justify-between px-4 py-4">
          <Link href="/agenda" className="flex items-center gap-2">
            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white">
              <CalendarDays className="h-4 w-4" />
            </span>
            <span className="text-lg font-bold text-slate-900 dark:text-white">Agenda</span>
          </Link>
          <Link
            href="/agenda"
            className="text-sm font-medium text-slate-500 transition-colors hover:text-indigo-700 dark:text-slate-400 dark:hover:text-indigo-300"
          >
            Tous les événements
          </Link>
        </div>
      </header>

      <main className="mx-auto max-w-4xl px-4 py-8 sm:py-12">
        <article className="overflow-hidden rounded-3xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
          {event.cover_image_path ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={event.cover_image_path} alt="" className="h-56 w-full object-cover sm:h-72" />
          ) : (
            <div className="flex h-40 w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-violet-600 sm:h-56">
              <CalendarDays className="h-12 w-12 text-white/80" />
            </div>
          )}

          <div className="p-5 sm:p-8">
            <div className="mb-3 flex flex-wrap items-center gap-2">
              <span className="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                {event.type_label}
              </span>
              {event.is_sold_out && (
                <span className="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">
                  Complet
                </span>
              )}
              {event.remaining_seats !== null && !event.is_sold_out && (
                <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                  {event.remaining_seats} place(s) restante(s)
                </span>
              )}
            </div>

            <h1 className="text-2xl font-bold text-slate-900 dark:text-white sm:text-3xl">{event.title}</h1>

            <dl className="mt-5 grid gap-3 sm:grid-cols-2">
              <div className="flex items-start gap-2 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                <CalendarDays className="mt-0.5 h-4 w-4 shrink-0 text-indigo-600" />
                <div>
                  <dt className="text-[11px] font-bold uppercase tracking-wide text-slate-500">Date</dt>
                  <dd className="text-sm font-medium text-slate-800 dark:text-slate-200">
                    {formatDate(event.starts_at)}
                    {event.ends_at && (
                      <span className="block text-xs text-slate-500">jusqu&apos;au {formatDate(event.ends_at)}</span>
                    )}
                  </dd>
                </div>
              </div>

              {(event.venue_name || event.city) && (
                <div className="flex items-start gap-2 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                  <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-indigo-600" />
                  <div>
                    <dt className="text-[11px] font-bold uppercase tracking-wide text-slate-500">Lieu</dt>
                    <dd className="text-sm font-medium text-slate-800 dark:text-slate-200">
                      {[event.venue_name, event.venue_address, event.city, event.country]
                        .filter(Boolean)
                        .join(', ')}
                    </dd>
                  </div>
                </div>
              )}

              {event.contact_phone && (
                <div className="flex items-start gap-2 rounded-xl bg-slate-50 p-3 dark:bg-slate-800/60">
                  <Phone className="mt-0.5 h-4 w-4 shrink-0 text-indigo-600" />
                  <div>
                    <dt className="text-[11px] font-bold uppercase tracking-wide text-slate-500">Contact</dt>
                    <dd className="text-sm font-medium text-slate-800 dark:text-slate-200">{event.contact_phone}</dd>
                  </div>
                </div>
              )}
            </dl>

            {event.description && (
              <section className="mt-6">
                <h2 className="mb-2 text-lg font-bold text-slate-900 dark:text-white">À propos</h2>
                <p className="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                  {event.description}
                </p>
              </section>
            )}

            {event.program && (
              <section className="mt-6">
                <h2 className="mb-2 text-lg font-bold text-slate-900 dark:text-white">Programme</h2>
                <p className="whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300">
                  {event.program}
                </p>
              </section>
            )}
          </div>
        </article>

        {showTickets && (
          <section className="mt-6 rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <h2 className="mb-1 flex items-center gap-2 text-lg font-bold text-slate-900 dark:text-white">
              <Ticket className="h-5 w-5 text-indigo-600" /> Billetterie
            </h2>
            <p className="mb-4 text-sm text-slate-500 dark:text-slate-400">
              Choisissez votre catégorie de billet. Le règlement se fait auprès de l&apos;organisateur.
            </p>

            <ul className="mb-5 grid gap-2">
              {ticketTypes.map((type) => (
                <li
                  key={type.key}
                  className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-700"
                >
                  <div>
                    <p className="text-sm font-bold text-slate-900 dark:text-white">{type.name}</p>
                    {type.description && (
                      <p className="text-xs text-slate-500 dark:text-slate-400">{type.description}</p>
                    )}
                    <p className="mt-0.5 text-[11px] text-slate-400">
                      {type.remaining !== null ? `${type.remaining} disponible(s)` : t('fr', 'eventsModule.public.unlimited')}
                      {type.max_per_order > 1 ? ` · ${type.max_per_order} max par commande` : ''}
                    </p>
                  </div>
                  <div className="text-end">
                    <p className="text-sm font-black text-slate-900 dark:text-white">
                      {type.is_free ? 'Gratuit' : formatMoney(type.price_minor, type.currency)}
                    </p>
                    {!type.is_on_sale && (
                      <p className="text-[11px] font-bold text-red-600">Vente fermée</p>
                    )}
                  </div>
                </li>
              ))}
            </ul>

            <PublicEventBooking
              slug={event.slug}
              ticketTypes={ticketTypes.map((type) => ({
                key: type.key,
                name: type.name,
                priceLabel: type.is_free ? 'Gratuit' : formatMoney(type.price_minor, type.currency),
                maxPerOrder: type.max_per_order,
                isOnSale: type.is_on_sale,
              }))}
            />
          </section>
        )}

        {event.ticketing_mode !== 'ticket' && event.rsvp_enabled && (
          <section className="mt-6 rounded-3xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-8">
            <h2 className="mb-1 flex items-center gap-2 text-lg font-bold text-slate-900 dark:text-white">
              <Users className="h-5 w-5 text-indigo-600" /> Vous êtes invité ?
            </h2>
            <p className="text-sm text-slate-600 dark:text-slate-400">
              Confirmez votre présence depuis le lien personnel reçu de l&apos;organisateur. Ce lien
              contient votre jeton d&apos;invitation : il est unique et ne doit pas être partagé.
            </p>
          </section>
        )}
      </main>

      <footer className="mt-8 border-t border-slate-200 dark:border-slate-800">
        <div className="mx-auto max-w-4xl px-4 py-6">
          <p className="text-xs text-slate-500 dark:text-slate-400">
            Événement publié par son organisateur via Leopardo. Cette page est retirée à la fin de
            l&apos;événement.
          </p>
        </div>
      </footer>
    </div>
  );
}
