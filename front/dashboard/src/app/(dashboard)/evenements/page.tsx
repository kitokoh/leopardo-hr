'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import {
  CalendarDays,
  CalendarPlus,
  Loader2,
  MapPin,
  Ticket,
  TrendingUp,
  Users,
  Wallet,
} from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';

/**
 * EVT-05 (#10288) — Cockpit de l'organisateur (`/evenements`).
 *
 * Répond à la question qu'un responsable se pose en ouvrant l'écran :
 * « qu'est-ce qui arrive, et est-ce que ça se remplit ? ». Trois chiffres
 * par événement (billets émis, recette, remplissage) et les échéances de
 * checklist en retard — pas un tableau de bord de vanité.
 *
 * Le flag tenant `events` est la barrière serveur (403) ; ici on affiche un
 * état « module inactif » honnête plutôt qu'une page vide.
 */

type EventStatus = 'draft' | 'published' | 'sold_out' | 'archived' | 'cancelled';

type EventRow = {
  id: number;
  slug: string | null;
  title: string;
  type: string;
  type_label: string;
  status: EventStatus;
  status_label: string;
  city: string | null;
  venue_name: string | null;
  starts_at: string | null;
  capacity: number | null;
  currency: string;
  remaining_seats: number | null;
  revenue_minor: number;
  public_url: string | null;
  is_past: boolean;
};

type Stats = {
  tickets_issued: number;
  checked_in: number;
  fill_rate: number | null;
  revenue_minor: number;
  tasks_overdue: number;
  guests_total: number;
};

const STATUS_STYLES: Record<EventStatus, string> = {
  draft: 'bg-slate-100 text-slate-700',
  published: 'bg-emerald-50 text-emerald-700',
  sold_out: 'bg-amber-50 text-amber-800',
  archived: 'bg-slate-100 text-slate-500',
  cancelled: 'bg-red-50 text-red-700',
};

function formatMoney(minor: number, currency: string, locale: string): string {
  try {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(minor / 100);
  } catch {
    return `${(minor / 100).toFixed(2)} ${currency}`;
  }
}

function formatDate(value: string | null, locale: string): string {
  if (!value) return '—';
  try {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
  } catch {
    return value;
  }
}

export default function EvenementsPage() {
  const locale = getPreferredLocale();
  const dir = catalogDirection(locale);

  const [events, setEvents] = useState<EventRow[]>([]);
  const [stats, setStats] = useState<Record<number, Stats>>({});
  const [loading, setLoading] = useState(true);
  const [forbidden, setForbidden] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [filter, setFilter] = useState<'upcoming' | 'all' | 'archived'>('upcoming');

  const genericError = useMemo(() => t(locale, 'eventsModule.errorGeneric'), [locale]);

  const load = useCallback(async () => {
    const query = filter === 'upcoming' ? '?upcoming=1&per_page=50' : filter === 'archived' ? '?status=archived&per_page=50' : '?per_page=50';
    const response = await apiFetch(`/events${query}`);
    const payload = (await response.json()) as { data: EventRow[] };
    const rows = payload.data ?? [];
    setEvents(rows);

    // Les compteurs viennent de `/stats` : les calculer côté client à partir
    // de listes paginées donnerait des totaux faux dès la 2e page.
    const entries = await Promise.all(
      rows.slice(0, 20).map(async (row) => {
        try {
          const res = await apiFetch(`/events/${row.id}/stats`);
          const body = (await res.json()) as { data: Stats };
          return [row.id, body.data] as const;
        } catch {
          return null;
        }
      }),
    );

    setStats(Object.fromEntries(entries.filter((entry): entry is readonly [number, Stats] => entry !== null)));
  }, [filter]);

  useEffect(() => {
    void (async () => {
      setLoading(true);
      setError(null);
      try {
        await load();
      } catch (exception) {
        const status = (exception as { status?: number }).status;
        if (status === 403 || status === 404) {
          setForbidden(true);
        } else {
          setError(genericError);
        }
      } finally {
        setLoading(false);
      }
    })();
  }, [genericError, load]);

  if (loading) {
    return (
      <main dir={dir} className="flex min-h-[60vh] items-center justify-center">
        <Loader2 className="h-8 w-8 animate-spin text-indigo-600" />
      </main>
    );
  }

  if (forbidden) {
    return (
      <main dir={dir} className="mx-auto max-w-2xl px-4 py-16 text-center">
        <Ticket className="mx-auto h-10 w-10 text-slate-300" />
        <h1 className="mt-3 text-xl font-black text-slate-950">{t(locale, 'eventsModule.inactive.title')}</h1>
        <p className="mt-2 text-sm text-slate-500">{t(locale, 'eventsModule.inactive.body')}</p>
      </main>
    );
  }

  const totals = Object.values(stats).reduce(
    (acc, item) => ({
      tickets: acc.tickets + item.tickets_issued,
      revenue: acc.revenue + item.revenue_minor,
      overdue: acc.overdue + item.tasks_overdue,
    }),
    { tickets: 0, revenue: 0, overdue: 0 },
  );

  return (
    <main dir={dir} className="mx-auto max-w-6xl px-4 py-8">
      <div className="mb-6 flex flex-wrap items-center gap-3">
        <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/20">
          <CalendarDays className="h-5 w-5" />
        </div>
        <div className="me-auto">
          <h1 className="text-xl font-black tracking-tight text-slate-950">{t(locale, 'eventsModule.title')}</h1>
          <p className="text-sm text-slate-500">{t(locale, 'eventsModule.subtitle')}</p>
        </div>
        <Link
          href="/evenements/nouveau"
          className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-black text-white shadow-lg shadow-indigo-600/20 hover:bg-indigo-700"
        >
          <CalendarPlus className="h-4 w-4" />
          {t(locale, 'eventsModule.newEvent')}
        </Link>
      </div>

      {error && <p className="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>}

      <div className="mb-6 grid gap-3 sm:grid-cols-3">
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
            <Ticket className="h-4 w-4" /> {t(locale, 'eventsModule.kpi.tickets')}
          </div>
          <p className="mt-2 text-2xl font-black text-slate-950">{totals.tickets}</p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
            <Wallet className="h-4 w-4" /> {t(locale, 'eventsModule.kpi.revenue')}
          </div>
          <p className="mt-2 text-2xl font-black text-slate-950">
            {formatMoney(totals.revenue, events[0]?.currency ?? 'EUR', locale)}
          </p>
        </div>
        <div className="rounded-2xl border border-slate-200 bg-white p-4">
          <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
            <TrendingUp className="h-4 w-4" /> {t(locale, 'eventsModule.kpi.overdue')}
          </div>
          <p className={`mt-2 text-2xl font-black ${totals.overdue > 0 ? 'text-red-600' : 'text-slate-950'}`}>
            {totals.overdue}
          </p>
        </div>
      </div>

      <div className="mb-4 flex gap-2">
        {(['upcoming', 'all', 'archived'] as const).map((key) => (
          <button
            key={key}
            type="button"
            onClick={() => setFilter(key)}
            className={`rounded-xl px-4 py-2 text-sm font-bold ${
              filter === key ? 'bg-slate-950 text-white' : 'border border-slate-200 bg-white text-slate-700'
            }`}
          >
            {t(locale, `eventsModule.filter.${key}`)}
          </button>
        ))}
      </div>

      {events.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
          <CalendarDays className="mx-auto h-9 w-9 text-slate-300" />
          <p className="mt-3 text-sm font-bold text-slate-700">{t(locale, 'eventsModule.empty.title')}</p>
          <p className="mt-1 text-sm text-slate-500">{t(locale, 'eventsModule.empty.body')}</p>
        </div>
      ) : (
        <ul className="grid gap-3">
          {events.map((event) => {
            const stat = stats[event.id];
            return (
              <li key={event.id}>
                <Link
                  href={`/evenements/${event.id}`}
                  className="block rounded-2xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 hover:shadow-sm"
                >
                  <div className="flex flex-wrap items-start gap-3">
                    <div className="me-auto min-w-0">
                      <div className="flex flex-wrap items-center gap-2">
                        <h2 className="truncate text-base font-black text-slate-950">{event.title}</h2>
                        <span className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${STATUS_STYLES[event.status]}`}>
                          {event.status_label}
                        </span>
                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">
                          {event.type_label}
                        </span>
                      </div>
                      <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                        <span className="inline-flex items-center gap-1">
                          <CalendarDays className="h-3.5 w-3.5" /> {formatDate(event.starts_at, locale)}
                        </span>
                        {(event.venue_name || event.city) && (
                          <span className="inline-flex items-center gap-1">
                            <MapPin className="h-3.5 w-3.5" /> {[event.venue_name, event.city].filter(Boolean).join(' · ')}
                          </span>
                        )}
                        {stat && (
                          <span className="inline-flex items-center gap-1">
                            <Users className="h-3.5 w-3.5" /> {stat.guests_total} {t(locale, 'eventsModule.guestsShort')}
                          </span>
                        )}
                      </p>
                    </div>
                    <div className="flex gap-4 text-end">
                      <div>
                        <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.tickets')}</p>
                        <p className="text-sm font-black text-slate-950">{stat?.tickets_issued ?? 0}</p>
                      </div>
                      <div>
                        <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.fill')}</p>
                        <p className="text-sm font-black text-slate-950">
                          {stat?.fill_rate !== null && stat?.fill_rate !== undefined ? `${stat.fill_rate}%` : '—'}
                        </p>
                      </div>
                      <div>
                        <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.revenue')}</p>
                        <p className="text-sm font-black text-slate-950">
                          {formatMoney(stat?.revenue_minor ?? event.revenue_minor, event.currency, locale)}
                        </p>
                      </div>
                    </div>
                  </div>
                </Link>
              </li>
            );
          })}
        </ul>
      )}
    </main>
  );
}
