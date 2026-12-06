'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import {
  ArrowLeft,
  Archive,
  CalendarDays,
  Check,
  Copy,
  ExternalLink,
  Loader2,
  MapPin,
  Plus,
  QrCode,
  Send,
  Ticket,
  Trash2,
  Users,
  Wallet,
  X,
} from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';

/**
 * EVT-05 (#10288) — Fiche de pilotage d'un événement (`/evenements/{id}`).
 *
 * Un seul écran, sept onglets : c'est le poste de travail de l'organisateur.
 * Chaque onglet charge ses données à la demande (pas de requête inutile) et
 * affiche l'erreur réelle de l'API — jamais un succès supposé.
 *
 * Les actions destructrices sont explicites : archiver (fin d'événement,
 * retire la page publique) et supprimer (refusé si des billets ont été
 * payés — le serveur le dit, l'écran le relaie).
 */

type Tab = 'overview' | 'tickets' | 'orders' | 'guests' | 'budget' | 'vendors' | 'tasks' | 'checkin';

type EventDetail = {
  id: number;
  slug: string | null;
  title: string;
  type: string;
  type_label: string;
  ticketing_mode: string;
  ticketing_mode_label: string;
  description: string | null;
  program: string | null;
  venue_name: string | null;
  venue_address: string | null;
  city: string | null;
  starts_at: string | null;
  ends_at: string | null;
  capacity: number | null;
  currency: string;
  status: string;
  status_label: string;
  rsvp_public: boolean;
  public_url: string | null;
  remaining_seats: number | null;
  revenue_minor: number;
};

type Stats = {
  tickets_issued: number;
  checked_in: number;
  attendance_rate: number | null;
  fill_rate: number | null;
  remaining_seats: number | null;
  orders_paid: number;
  orders_pending: number;
  revenue_minor: number;
  guests_total: number;
  guests_accepted: number;
  guests_pending: number;
  seats_confirmed: number;
  budget_planned_minor: number;
  budget_actual_minor: number;
  budget_variance_minor: number;
  margin_minor: number;
  tasks_total: number;
  tasks_done: number;
  tasks_overdue: number;
};

type TicketType = {
  id: number;
  name: string;
  price_minor: number;
  currency: string;
  quota: number | null;
  sold_count: number;
  remaining: number | null;
  is_active: boolean;
  is_on_sale: boolean;
};

type Order = {
  id: number;
  reference: string;
  buyer_name: string;
  buyer_email: string | null;
  total_minor: number;
  currency: string;
  status: string;
  status_label: string;
  tickets_count?: number;
};

type Guest = {
  id: number;
  name: string;
  email: string | null;
  seats: number;
  rsvp_status: string;
  rsvp_status_label: string;
  group_label: string | null;
};

type BudgetLine = {
  id: number;
  label: string;
  category_label: string;
  planned_minor: number;
  actual_minor: number;
  variance_minor: number;
};

type Vendor = {
  id: number;
  name: string;
  category_label: string;
  amount_minor: number;
  status: string;
  status_label: string;
  phone: string | null;
};

type Task = {
  id: number;
  title: string;
  priority_label: string;
  due_at: string | null;
  is_done: boolean;
  is_overdue: boolean;
};

function money(minor: number, currency: string, locale: AppLocale): string {
  try {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(minor / 100);
  } catch {
    return `${(minor / 100).toFixed(2)} ${currency}`;
  }
}

function dateLabel(value: string | null, locale: AppLocale): string {
  if (!value) return '—';
  try {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
  } catch {
    return value;
  }
}

export default function EvenementDetailPage() {
  const params = useParams<{ id: string }>();
  const eventId = Number(params.id);
  const locale = getPreferredLocale();
  const dir = catalogDirection(locale);

  const [tab, setTab] = useState<Tab>('overview');
  const [event, setEvent] = useState<EventDetail | null>(null);
  const [stats, setStats] = useState<Stats | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [busy, setBusy] = useState<string | null>(null);

  const [ticketTypes, setTicketTypes] = useState<TicketType[]>([]);
  const [orders, setOrders] = useState<Order[]>([]);
  const [guests, setGuests] = useState<Guest[]>([]);
  const [budgetLines, setBudgetLines] = useState<BudgetLine[]>([]);
  const [budgetTotals, setBudgetTotals] = useState<{ planned_minor: number; actual_minor: number; margin_minor: number } | null>(null);
  const [vendors, setVendors] = useState<Vendor[]>([]);
  const [tasks, setTasks] = useState<Task[]>([]);

  const [scanCode, setScanCode] = useState('');
  const [scanResult, setScanResult] = useState<{ result: string; result_label: string; admitted: boolean; checked_in_at: string | null } | null>(null);

  const genericError = useMemo(() => t(locale, 'eventsModule.errorGeneric'), [locale]);

  const loadEvent = useCallback(async () => {
    const [eventRes, statsRes] = await Promise.all([
      apiFetch(`/events/${eventId}`),
      apiFetch(`/events/${eventId}/stats`),
    ]);
    const eventBody = (await eventRes.json()) as { data: EventDetail };
    const statsBody = (await statsRes.json()) as { data: Stats };
    setEvent(eventBody.data);
    setStats(statsBody.data);
  }, [eventId]);

  const loadTab = useCallback(
    async (target: Tab) => {
      if (target === 'tickets') {
        const res = await apiFetch(`/events/${eventId}/ticket-types`);
        const body = (await res.json()) as { data: TicketType[] };
        setTicketTypes(body.data ?? []);
      } else if (target === 'orders') {
        const res = await apiFetch(`/events/${eventId}/orders?per_page=50`);
        const body = (await res.json()) as { data: Order[] };
        setOrders(body.data ?? []);
      } else if (target === 'guests') {
        const res = await apiFetch(`/events/${eventId}/guests`);
        const body = (await res.json()) as { data: Guest[] };
        setGuests(body.data ?? []);
      } else if (target === 'budget') {
        const res = await apiFetch(`/events/${eventId}/budget-lines`);
        const body = (await res.json()) as { data: BudgetLine[]; totals: { planned_minor: number; actual_minor: number; margin_minor: number } };
        setBudgetLines(body.data ?? []);
        setBudgetTotals(body.totals ?? null);
      } else if (target === 'vendors') {
        const res = await apiFetch(`/events/${eventId}/vendors`);
        const body = (await res.json()) as { data: Vendor[] };
        setVendors(body.data ?? []);
      } else if (target === 'tasks') {
        const res = await apiFetch(`/events/${eventId}/tasks`);
        const body = (await res.json()) as { data: Task[] };
        setTasks(body.data ?? []);
      }
    },
    [eventId],
  );

  useEffect(() => {
    void (async () => {
      setLoading(true);
      try {
        await loadEvent();
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      } finally {
        setLoading(false);
      }
    })();
  }, [genericError, loadEvent]);

  useEffect(() => {
    if (tab === 'overview') return;
    void (async () => {
      try {
        await loadTab(tab);
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      }
    })();
  }, [genericError, loadTab, tab]);

  const act = useCallback(
    async (key: string, path: string, method: string, body?: unknown, successMessage?: string) => {
      setBusy(key);
      setError(null);
      setNotice(null);
      try {
        await apiFetch(path, { method, body: body !== undefined ? JSON.stringify(body) : undefined });
        if (successMessage) setNotice(successMessage);
        await loadEvent();
        if (tab !== 'overview') await loadTab(tab);
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      } finally {
        setBusy(null);
      }
    },
    [genericError, loadEvent, loadTab, tab],
  );

  const copyLink = useCallback(async () => {
    if (!event?.public_url) return;
    const url = `${window.location.origin}${event.public_url}`;
    try {
      await navigator.clipboard.writeText(url);
      setNotice(t(locale, 'eventsModule.linkCopied'));
    } catch {
      setError(url);
    }
  }, [event?.public_url, locale]);

  const scan = useCallback(async () => {
    if (scanCode.trim() === '') return;
    setBusy('scan');
    setScanResult(null);
    try {
      const res = await apiFetch(`/events/${eventId}/check-ins`, {
        method: 'POST',
        body: JSON.stringify({ code: scanCode.trim() }),
      });
      const body = (await res.json()) as { data: { result: string; result_label: string; admitted: boolean; checked_in_at: string | null } };
      setScanResult(body.data);
      setScanCode('');
      await loadEvent();
    } catch (exception) {
      // 422 = refus explicite (billet déjà utilisé, invalide…) : le corps
      // porte le motif. On l'affiche tel quel, on ne l'avale pas.
      const payload = (exception as { payload?: { data?: { result: string; result_label: string; admitted: boolean; checked_in_at: string | null } } }).payload;
      if (payload?.data) {
        setScanResult(payload.data);
      } else {
        setError((exception as { message?: string }).message ?? genericError);
      }
    } finally {
      setBusy(null);
    }
  }, [eventId, genericError, loadEvent, scanCode]);

  if (loading) {
    return (
      <main dir={dir} className="flex min-h-[60vh] items-center justify-center">
        <Loader2 className="h-8 w-8 animate-spin text-indigo-600" />
      </main>
    );
  }

  if (!event) {
    return (
      <main dir={dir} className="mx-auto max-w-2xl px-4 py-16 text-center">
        <p className="text-sm font-bold text-slate-700">{error ?? genericError}</p>
        <Link href="/evenements" className="mt-4 inline-block text-sm font-bold text-indigo-600">
          {t(locale, 'eventsModule.back')}
        </Link>
      </main>
    );
  }

  const tabs: { key: Tab; label: string }[] = [
    { key: 'overview', label: t(locale, 'eventsModule.tabs.overview') },
    { key: 'tickets', label: t(locale, 'eventsModule.tabs.tickets') },
    { key: 'orders', label: t(locale, 'eventsModule.tabs.orders') },
    { key: 'guests', label: t(locale, 'eventsModule.tabs.guests') },
    { key: 'budget', label: t(locale, 'eventsModule.tabs.budget') },
    { key: 'vendors', label: t(locale, 'eventsModule.tabs.vendors') },
    { key: 'tasks', label: t(locale, 'eventsModule.tabs.tasks') },
    { key: 'checkin', label: t(locale, 'eventsModule.tabs.checkin') },
  ];

  return (
    <main dir={dir} className="mx-auto max-w-6xl px-4 py-8">
      <Link href="/evenements" className="mb-4 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-slate-800">
        <ArrowLeft className="h-4 w-4" /> {t(locale, 'eventsModule.back')}
      </Link>

      <div className="mb-5 flex flex-wrap items-start gap-3">
        <div className="me-auto min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <h1 className="text-xl font-black tracking-tight text-slate-950">{event.title}</h1>
            <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">{event.status_label}</span>
            <span className="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700">{event.type_label}</span>
          </div>
          <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
            <span className="inline-flex items-center gap-1">
              <CalendarDays className="h-3.5 w-3.5" /> {dateLabel(event.starts_at, locale)}
            </span>
            {(event.venue_name || event.city) && (
              <span className="inline-flex items-center gap-1">
                <MapPin className="h-3.5 w-3.5" /> {[event.venue_name, event.city].filter(Boolean).join(' · ')}
              </span>
            )}
            <span className="inline-flex items-center gap-1">
              <Ticket className="h-3.5 w-3.5" /> {event.ticketing_mode_label}
            </span>
          </p>
        </div>

        <div className="flex flex-wrap gap-2">
          {event.public_url ? (
            <>
              <button
                type="button"
                onClick={() => void copyLink()}
                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700"
              >
                <Copy className="h-4 w-4" /> {t(locale, 'eventsModule.copyLink')}
              </button>
              <a
                href={event.public_url}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700"
              >
                <ExternalLink className="h-4 w-4" /> {t(locale, 'eventsModule.viewPublic')}
              </a>
              <button
                type="button"
                onClick={() => void act('unpublish', `/events/${eventId}/unpublish`, 'POST', undefined, t(locale, 'eventsModule.unpublished'))}
                disabled={busy !== null}
                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700"
              >
                <X className="h-4 w-4" /> {t(locale, 'eventsModule.unpublish')}
              </button>
            </>
          ) : (
            <button
              type="button"
              onClick={() => void act('publish', `/events/${eventId}/publish`, 'POST', undefined, t(locale, 'eventsModule.published'))}
              disabled={busy !== null}
              className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3 py-2 text-sm font-black text-white hover:bg-indigo-700"
            >
              <Send className="h-4 w-4" /> {t(locale, 'eventsModule.publish')}
            </button>
          )}

          {event.status !== 'archived' && (
            <button
              type="button"
              onClick={() => void act('archive', `/events/${eventId}/archive`, 'POST', undefined, t(locale, 'eventsModule.archived'))}
              disabled={busy !== null}
              className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700"
            >
              <Archive className="h-4 w-4" /> {t(locale, 'eventsModule.archive')}
            </button>
          )}
        </div>
      </div>

      {notice && <p className="mb-4 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-800">{notice}</p>}
      {error && <p className="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>}

      <div className="mb-5 flex flex-wrap gap-2">
        {tabs.map((item) => (
          <button
            key={item.key}
            type="button"
            onClick={() => setTab(item.key)}
            className={`rounded-xl px-3 py-2 text-sm font-bold ${
              tab === item.key ? 'bg-slate-950 text-white' : 'border border-slate-200 bg-white text-slate-700'
            }`}
          >
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'overview' && stats && (
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {[
            { label: t(locale, 'eventsModule.kpi.tickets'), value: String(stats.tickets_issued) },
            { label: t(locale, 'eventsModule.kpi.checkedIn'), value: String(stats.checked_in) },
            { label: t(locale, 'eventsModule.kpi.fill'), value: stats.fill_rate !== null ? `${stats.fill_rate}%` : '—' },
            { label: t(locale, 'eventsModule.kpi.revenue'), value: money(stats.revenue_minor, event.currency, locale) },
            { label: t(locale, 'eventsModule.kpi.guests'), value: `${stats.guests_accepted}/${stats.guests_total}` },
            { label: t(locale, 'eventsModule.kpi.budget'), value: money(stats.budget_actual_minor, event.currency, locale) },
            { label: t(locale, 'eventsModule.kpi.margin'), value: money(stats.margin_minor, event.currency, locale) },
            { label: t(locale, 'eventsModule.kpi.tasks'), value: `${stats.tasks_done}/${stats.tasks_total}` },
          ].map((card) => (
            <div key={card.label} className="rounded-2xl border border-slate-200 bg-white p-4">
              <p className="text-[11px] font-bold uppercase tracking-wide text-slate-400">{card.label}</p>
              <p className="mt-1 text-xl font-black text-slate-950">{card.value}</p>
            </div>
          ))}

          {stats.tasks_overdue > 0 && (
            <div className="sm:col-span-2 lg:col-span-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-bold text-amber-900">
              {stats.tasks_overdue} {t(locale, 'eventsModule.overdueTasks')}
            </div>
          )}

          {event.description && (
            <div className="sm:col-span-2 lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-4">
              <p className="text-[11px] font-bold uppercase tracking-wide text-slate-400">{t(locale, 'eventsModule.form.description')}</p>
              <p className="mt-2 whitespace-pre-line text-sm text-slate-700">{event.description}</p>
            </div>
          )}
        </div>
      )}

      {tab === 'tickets' && (
        <TicketTypesPanel
          eventId={eventId}
          currency={event.currency}
          locale={locale}
          types={ticketTypes}
          busy={busy}
          onAct={act}
        />
      )}

      {tab === 'orders' && (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
          {orders.length === 0 ? (
            <p className="px-4 py-10 text-center text-sm text-slate-500">{t(locale, 'eventsModule.orders.empty')}</p>
          ) : (
            <table className="w-full text-sm">
              <thead className="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                <tr>
                  <th className="px-4 py-2 text-start">{t(locale, 'eventsModule.orders.reference')}</th>
                  <th className="px-4 py-2 text-start">{t(locale, 'eventsModule.orders.buyer')}</th>
                  <th className="px-4 py-2 text-end">{t(locale, 'eventsModule.orders.total')}</th>
                  <th className="px-4 py-2 text-start">{t(locale, 'eventsModule.orders.status')}</th>
                  <th className="px-4 py-2" />
                </tr>
              </thead>
              <tbody>
                {orders.map((order) => (
                  <tr key={order.id} className="border-t border-slate-100">
                    <td className="px-4 py-2 font-mono text-xs">{order.reference}</td>
                    <td className="px-4 py-2">{order.buyer_name}</td>
                    <td className="px-4 py-2 text-end">{money(order.total_minor, order.currency, locale)}</td>
                    <td className="px-4 py-2">{order.status_label}</td>
                    <td className="px-4 py-2 text-end">
                      {order.status === 'pending' && (
                        <button
                          type="button"
                          onClick={() => void act(`paid:${order.id}`, `/events/${eventId}/orders/${order.id}/mark-paid`, 'POST', undefined, t(locale, 'eventsModule.orders.markedPaid'))}
                          disabled={busy !== null}
                          className="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white"
                        >
                          {t(locale, 'eventsModule.orders.markPaid')}
                        </button>
                      )}
                      {order.status !== 'cancelled' && (
                        <button
                          type="button"
                          onClick={() => void act(`cancel:${order.id}`, `/events/${eventId}/orders/${order.id}/cancel`, 'POST', undefined, t(locale, 'eventsModule.orders.cancelled'))}
                          disabled={busy !== null}
                          className="ms-2 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700"
                        >
                          {t(locale, 'eventsModule.orders.cancel')}
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      )}

      {tab === 'guests' && (
        <GuestsPanel eventId={eventId} locale={locale} guests={guests} busy={busy} onAct={act} />
      )}

      {tab === 'budget' && (
        <BudgetPanel
          eventId={eventId}
          currency={event.currency}
          locale={locale}
          lines={budgetLines}
          totals={budgetTotals}
          busy={busy}
          onAct={act}
        />
      )}

      {tab === 'vendors' && (
        <VendorsPanel eventId={eventId} currency={event.currency} locale={locale} vendors={vendors} busy={busy} onAct={act} />
      )}

      {tab === 'tasks' && (
        <TasksPanel eventId={eventId} locale={locale} tasks={tasks} busy={busy} onAct={act} />
      )}

      {tab === 'checkin' && (
        <div className="grid gap-4">
          <div className="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 className="flex items-center gap-2 text-sm font-black text-slate-950">
              <QrCode className="h-4 w-4" /> {t(locale, 'eventsModule.checkin.title')}
            </h2>
            <p className="mt-1 text-xs text-slate-500">{t(locale, 'eventsModule.checkin.hint')}</p>
            <div className="mt-3 flex gap-2">
              <input
                value={scanCode}
                onChange={(e) => setScanCode(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === 'Enter') void scan();
                }}
                placeholder="BT-XXXXXXXXXX.SIGNATURE"
                className="flex-1 rounded-xl border border-slate-200 px-3 py-2 font-mono text-sm outline-none focus:border-indigo-400"
              />
              <button
                type="button"
                onClick={() => void scan()}
                disabled={busy !== null}
                className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white"
              >
                {busy === 'scan' ? <Loader2 className="h-4 w-4 animate-spin" /> : <Check className="h-4 w-4" />}
                {t(locale, 'eventsModule.checkin.validate')}
              </button>
            </div>

            {scanResult && (
              <div
                className={`mt-3 rounded-xl px-4 py-3 text-sm font-bold ${
                  scanResult.admitted ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-700'
                }`}
              >
                {scanResult.result_label}
                {scanResult.checked_in_at && (
                  <span className="ms-2 font-normal opacity-80">({dateLabel(scanResult.checked_in_at, locale)})</span>
                )}
              </div>
            )}
          </div>

          {stats && (
            <div className="grid gap-3 sm:grid-cols-3">
              <div className="rounded-2xl border border-slate-200 bg-white p-4">
                <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.tickets')}</p>
                <p className="text-xl font-black">{stats.tickets_issued}</p>
              </div>
              <div className="rounded-2xl border border-slate-200 bg-white p-4">
                <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.checkedIn')}</p>
                <p className="text-xl font-black">{stats.checked_in}</p>
              </div>
              <div className="rounded-2xl border border-slate-200 bg-white p-4">
                <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.attendance')}</p>
                <p className="text-xl font-black">{stats.attendance_rate !== null ? `${stats.attendance_rate}%` : '—'}</p>
              </div>
            </div>
          )}
        </div>
      )}
    </main>
  );
}

// ── Panneaux ──────────────────────────────────────────────────────────────

type ActFn = (key: string, path: string, method: string, body?: unknown, successMessage?: string) => Promise<void>;

function TicketTypesPanel({
  eventId,
  currency,
  locale,
  types,
  busy,
  onAct,
}: {
  eventId: number;
  currency: string;
  locale: AppLocale;
  types: TicketType[];
  busy: string | null;
  onAct: ActFn;
}) {
  const [form, setForm] = useState({ name: '', price: '', quota: '' });

  return (
    <div className="grid gap-4">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 className="text-sm font-black text-slate-950">{t(locale, 'eventsModule.tickets.new')}</h2>
        <div className="mt-3 grid gap-3 sm:grid-cols-4">
          <input
            value={form.name}
            onChange={(e) => setForm((c) => ({ ...c, name: e.target.value }))}
            placeholder={t(locale, 'eventsModule.tickets.name')}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm sm:col-span-2"
          />
          <input
            value={form.price}
            onChange={(e) => setForm((c) => ({ ...c, price: e.target.value }))}
            placeholder={t(locale, 'eventsModule.tickets.price')}
            inputMode="decimal"
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <input
            value={form.quota}
            onChange={(e) => setForm((c) => ({ ...c, quota: e.target.value }))}
            placeholder={t(locale, 'eventsModule.tickets.quota')}
            inputMode="numeric"
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
        </div>
        <button
          type="button"
          disabled={busy !== null || form.name.trim() === ''}
          onClick={() => {
            void onAct(
              'new-ticket',
              `/events/${eventId}/ticket-types`,
              'POST',
              {
                name: form.name.trim(),
                price_minor: form.price.trim() !== '' ? Math.round(Number(form.price.replace(',', '.')) * 100) : 0,
                quota: form.quota.trim() !== '' ? Number(form.quota) : null,
              },
              t(locale, 'eventsModule.tickets.created'),
            );
            setForm({ name: '', price: '', quota: '' });
          }}
          className="mt-3 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
        >
          <Plus className="h-4 w-4" /> {t(locale, 'eventsModule.tickets.add')}
        </button>
      </div>

      {types.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">
          {t(locale, 'eventsModule.tickets.empty')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {types.map((type) => (
            <li key={type.id} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
              <div className="me-auto">
                <p className="text-sm font-black text-slate-950">{type.name}</p>
                <p className="text-xs text-slate-500">
                  {money(type.price_minor, type.currency || currency, locale)} ·{' '}
                  {type.quota === null
                    ? t(locale, 'eventsModule.tickets.unlimited')
                    : `${type.sold_count}/${type.quota}`}
                </p>
              </div>
              <span
                className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${
                  type.is_on_sale ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'
                }`}
              >
                {type.is_on_sale ? t(locale, 'eventsModule.tickets.onSale') : t(locale, 'eventsModule.tickets.offSale')}
              </span>
              <button
                type="button"
                disabled={busy !== null}
                onClick={() =>
                  void onAct(
                    `toggle:${type.id}`,
                    `/events/${eventId}/ticket-types/${type.id}`,
                    'PATCH',
                    { is_active: !type.is_active },
                    t(locale, 'eventsModule.saved'),
                  )
                }
                className="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700"
              >
                {type.is_active ? t(locale, 'eventsModule.tickets.deactivate') : t(locale, 'eventsModule.tickets.activate')}
              </button>
              <button
                type="button"
                disabled={busy !== null}
                onClick={() => void onAct(`del:${type.id}`, `/events/${eventId}/ticket-types/${type.id}`, 'DELETE', undefined, t(locale, 'eventsModule.deleted'))}
                className="rounded-lg border border-red-200 px-2 py-1 text-xs font-bold text-red-600"
                aria-label={t(locale, 'eventsModule.delete')}
              >
                <Trash2 className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function GuestsPanel({
  eventId,
  locale,
  guests,
  busy,
  onAct,
}: {
  eventId: number;
  locale: AppLocale;
  guests: Guest[];
  busy: string | null;
  onAct: ActFn;
}) {
  const [name, setName] = useState('');
  const [seats, setSeats] = useState('1');
  const [raw, setRaw] = useState('');

  return (
    <div className="grid gap-4">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 className="flex items-center gap-2 text-sm font-black text-slate-950">
          <Users className="h-4 w-4" /> {t(locale, 'eventsModule.guests.add')}
        </h2>
        <div className="mt-3 flex flex-wrap gap-2">
          <input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder={t(locale, 'eventsModule.guests.name')}
            className="min-w-[200px] flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <input
            value={seats}
            onChange={(e) => setSeats(e.target.value)}
            inputMode="numeric"
            className="w-24 rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <button
            type="button"
            disabled={busy !== null || name.trim() === ''}
            onClick={() => {
              void onAct(
                'new-guest',
                `/events/${eventId}/guests`,
                'POST',
                { name: name.trim(), seats: Number(seats) || 1 },
                t(locale, 'eventsModule.guests.created'),
              );
              setName('');
              setSeats('1');
            }}
            className="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
          >
            {t(locale, 'eventsModule.add')}
          </button>
        </div>

        <details className="mt-4">
          <summary className="cursor-pointer text-xs font-bold text-slate-600">{t(locale, 'eventsModule.guests.import')}</summary>
          <textarea
            rows={4}
            value={raw}
            onChange={(e) => setRaw(e.target.value)}
            placeholder={t(locale, 'eventsModule.guestsImportPlaceholder')}
            className="mt-2 w-full rounded-xl border border-slate-200 px-3 py-2 font-mono text-xs"
          />
          <button
            type="button"
            disabled={busy !== null || raw.trim() === ''}
            onClick={() => {
              void onAct('import-guests', `/events/${eventId}/guests/import`, 'POST', { raw }, t(locale, 'eventsModule.guests.imported'));
              setRaw('');
            }}
            className="mt-2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700"
          >
            {t(locale, 'eventsModule.guests.importAction')}
          </button>
        </details>
      </div>

      {guests.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">
          {t(locale, 'eventsModule.guests.empty')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {guests.map((guest) => (
            <li key={guest.id} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
              <div className="me-auto">
                <p className="text-sm font-bold text-slate-950">{guest.name}</p>
                <p className="text-xs text-slate-500">
                  {guest.seats} {t(locale, 'eventsModule.guests.seats')}
                  {guest.email ? ` · ${guest.email}` : ''}
                </p>
              </div>
              <select
                value={guest.rsvp_status}
                onChange={(e) =>
                  void onAct(`rsvp:${guest.id}`, `/events/${eventId}/guests/${guest.id}`, 'PATCH', { rsvp_status: e.target.value }, t(locale, 'eventsModule.saved'))
                }
                className="rounded-lg border border-slate-200 px-2 py-1 text-xs font-bold"
              >
                <option value="pending">{t(locale, 'eventsModule.guests.pending')}</option>
                <option value="accepted">{t(locale, 'eventsModule.guests.accepted')}</option>
                <option value="declined">{t(locale, 'eventsModule.guests.declined')}</option>
                <option value="maybe">{t(locale, 'eventsModule.guests.maybe')}</option>
              </select>
              <button
                type="button"
                disabled={busy !== null}
                onClick={() => void onAct(`delg:${guest.id}`, `/events/${eventId}/guests/${guest.id}`, 'DELETE', undefined, t(locale, 'eventsModule.deleted'))}
                className="rounded-lg border border-red-200 px-2 py-1 text-red-600"
                aria-label={t(locale, 'eventsModule.delete')}
              >
                <Trash2 className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function BudgetPanel({
  eventId,
  currency,
  locale,
  lines,
  totals,
  busy,
  onAct,
}: {
  eventId: number;
  currency: string;
  locale: AppLocale;
  lines: BudgetLine[];
  totals: { planned_minor: number; actual_minor: number; margin_minor: number } | null;
  busy: string | null;
  onAct: ActFn;
}) {
  const [form, setForm] = useState({ label: '', planned: '', actual: '' });

  return (
    <div className="grid gap-4">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 className="flex items-center gap-2 text-sm font-black text-slate-950">
          <Wallet className="h-4 w-4" /> {t(locale, 'eventsModule.budget.add')}
        </h2>
        <div className="mt-3 grid gap-2 sm:grid-cols-4">
          <input
            value={form.label}
            onChange={(e) => setForm((c) => ({ ...c, label: e.target.value }))}
            placeholder={t(locale, 'eventsModule.budget.label')}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm sm:col-span-2"
          />
          <input
            value={form.planned}
            onChange={(e) => setForm((c) => ({ ...c, planned: e.target.value }))}
            placeholder={t(locale, 'eventsModule.budget.planned')}
            inputMode="decimal"
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <input
            value={form.actual}
            onChange={(e) => setForm((c) => ({ ...c, actual: e.target.value }))}
            placeholder={t(locale, 'eventsModule.budget.actual')}
            inputMode="decimal"
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
        </div>
        <button
          type="button"
          disabled={busy !== null || form.label.trim() === ''}
          onClick={() => {
            void onAct(
              'new-budget',
              `/events/${eventId}/budget-lines`,
              'POST',
              {
                label: form.label.trim(),
                planned_minor: form.planned.trim() !== '' ? Math.round(Number(form.planned.replace(',', '.')) * 100) : 0,
                actual_minor: form.actual.trim() !== '' ? Math.round(Number(form.actual.replace(',', '.')) * 100) : 0,
              },
              t(locale, 'eventsModule.saved'),
            );
            setForm({ label: '', planned: '', actual: '' });
          }}
          className="mt-3 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
        >
          {t(locale, 'eventsModule.add')}
        </button>
      </div>

      {totals && (
        <div className="grid gap-3 sm:grid-cols-3">
          <div className="rounded-2xl border border-slate-200 bg-white p-4">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.budget.planned')}</p>
            <p className="text-lg font-black">{money(totals.planned_minor, currency, locale)}</p>
          </div>
          <div className="rounded-2xl border border-slate-200 bg-white p-4">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.budget.actual')}</p>
            <p className="text-lg font-black">{money(totals.actual_minor, currency, locale)}</p>
          </div>
          <div className="rounded-2xl border border-slate-200 bg-white p-4">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.margin')}</p>
            <p className={`text-lg font-black ${totals.margin_minor < 0 ? 'text-red-600' : 'text-emerald-700'}`}>
              {money(totals.margin_minor, currency, locale)}
            </p>
          </div>
        </div>
      )}

      {lines.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">
          {t(locale, 'eventsModule.budget.empty')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {lines.map((line) => (
            <li key={line.id} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
              <div className="me-auto">
                <p className="text-sm font-bold text-slate-950">{line.label}</p>
                <p className="text-xs text-slate-500">{line.category_label}</p>
              </div>
              <p className="text-xs text-slate-600">
                {money(line.planned_minor, currency, locale)} → {money(line.actual_minor, currency, locale)}
              </p>
              <button
                type="button"
                disabled={busy !== null}
                onClick={() => void onAct(`delb:${line.id}`, `/events/${eventId}/budget-lines/${line.id}`, 'DELETE', undefined, t(locale, 'eventsModule.deleted'))}
                className="rounded-lg border border-red-200 px-2 py-1 text-red-600"
                aria-label={t(locale, 'eventsModule.delete')}
              >
                <Trash2 className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function VendorsPanel({
  eventId,
  currency,
  locale,
  vendors,
  busy,
  onAct,
}: {
  eventId: number;
  currency: string;
  locale: AppLocale;
  vendors: Vendor[];
  busy: string | null;
  onAct: ActFn;
}) {
  const [form, setForm] = useState({ name: '', amount: '', phone: '' });

  return (
    <div className="grid gap-4">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 className="text-sm font-black text-slate-950">{t(locale, 'eventsModule.vendors.add')}</h2>
        <div className="mt-3 grid gap-2 sm:grid-cols-4">
          <input
            value={form.name}
            onChange={(e) => setForm((c) => ({ ...c, name: e.target.value }))}
            placeholder={t(locale, 'eventsModule.vendors.name')}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm sm:col-span-2"
          />
          <input
            value={form.amount}
            onChange={(e) => setForm((c) => ({ ...c, amount: e.target.value }))}
            placeholder={t(locale, 'eventsModule.vendors.amount')}
            inputMode="decimal"
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <input
            value={form.phone}
            onChange={(e) => setForm((c) => ({ ...c, phone: e.target.value }))}
            placeholder={t(locale, 'eventsModule.vendors.phone')}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
        </div>
        <button
          type="button"
          disabled={busy !== null || form.name.trim() === ''}
          onClick={() => {
            void onAct(
              'new-vendor',
              `/events/${eventId}/vendors`,
              'POST',
              {
                name: form.name.trim(),
                amount_minor: form.amount.trim() !== '' ? Math.round(Number(form.amount.replace(',', '.')) * 100) : 0,
                phone: form.phone.trim() !== '' ? form.phone.trim() : null,
              },
              t(locale, 'eventsModule.saved'),
            );
            setForm({ name: '', amount: '', phone: '' });
          }}
          className="mt-3 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
        >
          {t(locale, 'eventsModule.add')}
        </button>
      </div>

      {vendors.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">
          {t(locale, 'eventsModule.vendors.empty')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {vendors.map((vendor) => (
            <li key={vendor.id} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
              <div className="me-auto">
                <p className="text-sm font-bold text-slate-950">{vendor.name}</p>
                <p className="text-xs text-slate-500">
                  {vendor.category_label}
                  {vendor.phone ? ` · ${vendor.phone}` : ''}
                </p>
              </div>
              <p className="text-xs font-bold text-slate-700">{money(vendor.amount_minor, currency, locale)}</p>
              <select
                value={vendor.status}
                onChange={(e) =>
                  void onAct(`vst:${vendor.id}`, `/events/${eventId}/vendors/${vendor.id}`, 'PATCH', { status: e.target.value }, t(locale, 'eventsModule.saved'))
                }
                className="rounded-lg border border-slate-200 px-2 py-1 text-xs font-bold"
              >
                <option value="prospect">{t(locale, 'eventsModule.vendors.prospect')}</option>
                <option value="confirmed">{t(locale, 'eventsModule.vendors.confirmed')}</option>
                <option value="declined">{t(locale, 'eventsModule.vendors.declined')}</option>
              </select>
              <button
                type="button"
                disabled={busy !== null}
                onClick={() => void onAct(`delv:${vendor.id}`, `/events/${eventId}/vendors/${vendor.id}`, 'DELETE', undefined, t(locale, 'eventsModule.deleted'))}
                className="rounded-lg border border-red-200 px-2 py-1 text-red-600"
                aria-label={t(locale, 'eventsModule.delete')}
              >
                <Trash2 className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function TasksPanel({
  eventId,
  locale,
  tasks,
  busy,
  onAct,
}: {
  eventId: number;
  locale: AppLocale;
  tasks: Task[];
  busy: string | null;
  onAct: ActFn;
}) {
  const [title, setTitle] = useState('');
  const [due, setDue] = useState('');

  return (
    <div className="grid gap-4">
      <div className="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 className="text-sm font-black text-slate-950">{t(locale, 'eventsModule.tasks.add')}</h2>
        <div className="mt-3 flex flex-wrap gap-2">
          <input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder={t(locale, 'eventsModule.tasks.title')}
            className="min-w-[220px] flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <input
            type="date"
            value={due}
            onChange={(e) => setDue(e.target.value)}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
          <button
            type="button"
            disabled={busy !== null || title.trim() === ''}
            onClick={() => {
              void onAct(
                'new-task',
                `/events/${eventId}/tasks`,
                'POST',
                { title: title.trim(), due_at: due !== '' ? `${due}T12:00:00` : null },
                t(locale, 'eventsModule.saved'),
              );
              setTitle('');
              setDue('');
            }}
            className="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white disabled:opacity-60"
          >
            {t(locale, 'eventsModule.add')}
          </button>
        </div>
      </div>

      {tasks.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-10 text-center text-sm text-slate-500">
          {t(locale, 'eventsModule.tasks.empty')}
        </p>
      ) : (
        <ul className="grid gap-2">
          {tasks.map((task) => (
            <li key={task.id} className="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3">
              <input
                type="checkbox"
                checked={task.is_done}
                onChange={(e) =>
                  void onAct(`task:${task.id}`, `/events/${eventId}/tasks/${task.id}`, 'PATCH', { is_done: e.target.checked }, t(locale, 'eventsModule.saved'))
                }
                className="h-4 w-4 rounded border-slate-300"
              />
              <div className="me-auto">
                <p className={`text-sm font-bold ${task.is_done ? 'text-slate-400 line-through' : 'text-slate-950'}`}>{task.title}</p>
                <p className="text-xs text-slate-500">
                  {task.priority_label}
                  {task.due_at ? ` · ${dateLabel(task.due_at, locale)}` : ''}
                </p>
              </div>
              {task.is_overdue && (
                <span className="rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-bold text-red-700">
                  {t(locale, 'eventsModule.tasks.overdue')}
                </span>
              )}
              <button
                type="button"
                disabled={busy !== null}
                onClick={() => void onAct(`delt:${task.id}`, `/events/${eventId}/tasks/${task.id}`, 'DELETE', undefined, t(locale, 'eventsModule.deleted'))}
                className="rounded-lg border border-red-200 px-2 py-1 text-red-600"
                aria-label={t(locale, 'eventsModule.delete')}
              >
                <Trash2 className="h-3.5 w-3.5" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
