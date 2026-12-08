import type { Metadata } from 'next';
import Link from 'next/link';
import { CalendarDays, MapPin, Ticket, Users } from 'lucide-react';
import { resolveApiBaseUrl } from '@/lib/api-client';
import { SITE_URL } from '@/lib/site-url';
import { t } from '@/lib/i18n/locale-catalog';

/**
 * Vitrine grand public des événements (`/agenda`) — EVT-06 (#10289).
 *
 * Page PUBLIQUE et INDEXABLE : aucun compte, aucun appel authentifié. Elle
 * interroge `GET /api/v1/public/events` (throttle `shop-public`), qui ne sert
 * que les événements PUBLIÉS de tenants actifs — un brouillon, un événement
 * archivé ou une société suspendue n'apparaît jamais ici.
 *
 * ## Pourquoi une route distincte de `/evenements`
 *
 * `/evenements` est l'espace de gestion (session + flag tenant). `/agenda` est
 * la vitrine : même partage que `/library` (public) vs `/library-admin`
 * (gestion). Un visiteur n'a donc jamais besoin d'un compte pour découvrir un
 * événement ni pour acheter un billet.
 *
 * ## Ce que la page ne fait pas
 *
 * Elle ne réimplémente ni la commande ni le paiement : la vitrine présente,
 * la page `/agenda/{slug}` vend, et le règlement se fait auprès de
 * l'organisateur (aucun encaissement simulé ici).
 */

type PublicEvent = {
  slug: string;
  title: string;
  type: string;
  type_label: string;
  description: string | null;
  venue_name: string | null;
  city: string | null;
  country: string | null;
  starts_at: string | null;
  ends_at: string | null;
  currency: string;
  cover_image_path: string | null;
  ticketing_mode: string;
  rsvp_enabled: boolean;
  is_sold_out: boolean;
  remaining_seats: number | null;
  organizer?: string;
};

export const revalidate = 60;

export const metadata: Metadata = {
  title: t('fr', 'eventsModule.public.metaTitle'),
  description: t('fr', 'eventsModule.public.metaDescription'),
  alternates: {
    canonical: `${SITE_URL}/agenda`,
    languages: {
      fr: `${SITE_URL}/agenda`,
      en: `${SITE_URL}/agenda?lang=en`,
      tr: `${SITE_URL}/agenda?lang=tr`,
      ar: `${SITE_URL}/agenda?lang=ar`,
      'x-default': `${SITE_URL}/agenda`,
    },
  },
  robots: { index: true, follow: true },
  openGraph: {
    title: t('fr', 'eventsModule.public.metaTitle'),
    description: t('fr', 'eventsModule.public.metaDescriptionShort'),
    type: 'website',
    url: `${SITE_URL}/agenda`,
  },
};

async function loadEvents(): Promise<{ events: PublicEvent[]; failed: boolean }> {
  try {
    const response = await fetch(`${resolveApiBaseUrl()}/public/events?limit=60`, {
      headers: { Accept: 'application/json' },
      next: { revalidate: 60 },
      // Borne dure : sans elle, une API injoignable au build (CI, preview)
      // bloque la generation statique jusqu'au timeout de 60 s par tentative
      // et fait echouer `next build`. On prefere l'etat honnete « indisponible ».
      signal: AbortSignal.timeout(5000),
    });
    if (!response.ok) return { events: [], failed: true };
    const payload = (await response.json()) as { data?: PublicEvent[] };
    return { events: payload.data ?? [], failed: false };
  } catch {
    // Panne réseau : on affiche un état honnête, jamais une liste inventée.
    return { events: [], failed: true };
  }
}

function formatDate(value: string | null): string {
  if (!value) return t('fr', 'eventsModule.public.dateTbc');
  try {
    return new Intl.DateTimeFormat('fr', { dateStyle: 'long', timeStyle: 'short' }).format(new Date(value));
  } catch {
    return value;
  }
}

export default async function AgendaPage() {
  const { events, failed } = await loadEvents();

  return (
    <div className="min-h-screen bg-slate-50 dark:bg-slate-950">
      <header className="border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
        <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-4">
          <Link href="/agenda" className="flex items-center gap-2">
            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white">
              <CalendarDays className="h-4 w-4" />
            </span>
            <span className="text-lg font-bold text-slate-900 dark:text-white">Agenda</span>
          </Link>
          <Link
            href="/"
            className="text-sm font-medium text-slate-500 transition-colors hover:text-indigo-700 dark:text-slate-400 dark:hover:text-indigo-300"
          >
            Leopardo
          </Link>
        </div>
      </header>

      <main className="mx-auto max-w-5xl px-4 py-10 sm:py-14">
        <section className="mb-10">
          <h1 className="mb-3 text-3xl font-bold text-slate-900 dark:text-white sm:text-4xl">
            Les événements à venir
          </h1>
          <p className="max-w-2xl text-base text-slate-600 dark:text-slate-400">
            Mariages, cérémonies, concerts et autres rendez-vous : retrouvez le programme, le lieu et
            la billetterie de chaque événement publié par son organisateur.
          </p>
        </section>

        {failed && (
          <div className="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            L&apos;agenda est momentanément indisponible. Merci de réessayer dans quelques instants.
          </div>
        )}

        {events.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center dark:border-slate-700 dark:bg-slate-900">
            <CalendarDays className="mx-auto h-10 w-10 text-slate-300" />
            <p className="mt-3 text-sm font-bold text-slate-700 dark:text-slate-200">
              Aucun événement publié pour le moment
            </p>
            <p className="mt-1 text-sm text-slate-500 dark:text-slate-400">
              Les événements apparaissent ici dès que leur organisateur les publie.
            </p>
          </div>
        ) : (
          <ul className="grid gap-4 sm:grid-cols-2">
            {events.map((event) => (
              <li key={event.slug}>
                <Link
                  href={`/agenda/${event.slug}`}
                  className="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                >
                  {event.cover_image_path ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img
                      src={event.cover_image_path}
                      alt=""
                      className="h-40 w-full object-cover"
                      loading="lazy"
                    />
                  ) : (
                    <div className="flex h-40 w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-violet-600">
                      <CalendarDays className="h-10 w-10 text-white/80" />
                    </div>
                  )}

                  <div className="flex flex-1 flex-col p-4">
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                      <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                        {event.type_label}
                      </span>
                      {event.is_sold_out && (
                        <span className="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                          Complet
                        </span>
                      )}
                    </div>

                    <h2 className="text-base font-bold text-slate-900 group-hover:text-indigo-700 dark:text-white">
                      {event.title}
                    </h2>

                    {event.description && (
                      <p className="mt-1 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">
                        {event.description}
                      </p>
                    )}

                    <div className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                      <span className="inline-flex items-center gap-1">
                        <CalendarDays className="h-3.5 w-3.5" /> {formatDate(event.starts_at)}
                      </span>
                      {(event.venue_name || event.city) && (
                        <span className="inline-flex items-center gap-1">
                          <MapPin className="h-3.5 w-3.5" />
                          {[event.venue_name, event.city].filter(Boolean).join(' · ')}
                        </span>
                      )}
                      {event.ticketing_mode !== 'rsvp' && (
                        <span className="inline-flex items-center gap-1">
                          <Ticket className="h-3.5 w-3.5" /> Billetterie
                        </span>
                      )}
                      {event.ticketing_mode !== 'ticket' && (
                        <span className="inline-flex items-center gap-1">
                          <Users className="h-3.5 w-3.5" /> Invitation
                        </span>
                      )}
                    </div>

                    {event.organizer && (
                      <p className="mt-3 text-[11px] font-medium uppercase tracking-wide text-slate-400">
                        Organisé par {event.organizer}
                      </p>
                    )}
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </main>

      <footer className="mt-8 border-t border-slate-200 dark:border-slate-800">
        <div className="mx-auto max-w-5xl px-4 py-6">
          <p className="text-xs text-slate-500 dark:text-slate-400">
            Les informations et la billetterie de chaque événement sont publiées par son organisateur.
          </p>
        </div>
      </footer>
    </div>
  );
}
