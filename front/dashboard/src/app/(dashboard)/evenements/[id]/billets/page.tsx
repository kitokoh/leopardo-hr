'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { ArrowLeft, Copy, Loader2, Plus, Ticket } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';

/**
 * EVT-05 (#10288) — Boutique de billets d'un événement (`/evenements/{id}/billets`).
 *
 * Écran dédié à la billetterie : créer / éditer un type de billet, voir les
 * ventes, copier le lien public. Il partage le contrat de l'onglet
 * « Billetterie » de la fiche de pilotage (`/events/{id}/ticket-types`) mais
 * reste utilisable seul — c'est l'écran qu'on ouvre au comptoir.
 *
 * Règle produit : aucun écran ne prétend qu'une action a eu lieu si l'API a
 * échoué. Chaque mutation affiche l'erreur réelle renvoyée par le serveur.
 */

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

type EventSummary = {
  id: number;
  title: string;
  currency: string;
  public_url: string | null;
};

function money(minor: number, currency: string, locale: AppLocale): string {
  try {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(minor / 100);
  } catch {
    return `${(minor / 100).toFixed(2)} ${currency}`;
  }
}

export default function EvenementBilletsPage() {
  const params = useParams<{ id: string }>();
  const eventId = Number(params.id);
  const locale = getPreferredLocale();
  const dir = catalogDirection(locale);

  const [event, setEvent] = useState<EventSummary | null>(null);
  const [types, setTypes] = useState<TicketType[]>([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [notice, setNotice] = useState<string | null>(null);
  const [form, setForm] = useState({ name: '', price: '', quota: '' });

  const genericError = useMemo(() => t(locale, 'eventsModule.errorGeneric'), [locale]);

  const load = useCallback(async () => {
    const [eventRes, typesRes] = await Promise.all([
      apiFetch(`/events/${eventId}`),
      apiFetch(`/events/${eventId}/ticket-types`),
    ]);
    const eventBody = (await eventRes.json()) as { data: EventSummary };
    const typesBody = (await typesRes.json()) as { data: TicketType[] };
    setEvent(eventBody.data);
    setTypes(typesBody.data ?? []);
  }, [eventId]);

  useEffect(() => {
    void (async () => {
      setLoading(true);
      try {
        await load();
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      } finally {
        setLoading(false);
      }
    })();
  }, [genericError, load]);

  const act = useCallback(
    async (key: string, path: string, method: string, body?: unknown, successMessage?: string) => {
      setBusy(key);
      setError(null);
      setNotice(null);
      try {
        await apiFetch(path, { method, body: body !== undefined ? JSON.stringify(body) : undefined });
        if (successMessage) setNotice(successMessage);
        await load();
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      } finally {
        setBusy(null);
      }
    },
    [genericError, load],
  );

  const createType = useCallback(async () => {
    if (form.name.trim() === '') {
      setError(t(locale, 'eventsModule.tickets.name'));
      return;
    }
    const priceMinor = Math.round(Number(form.price.replace(',', '.') || '0') * 100);
    const quota = form.quota.trim() === '' ? null : Number(form.quota);
    await act(
      'create',
      `/events/${eventId}/ticket-types`,
      'POST',
      { name: form.name.trim(), price_minor: Number.isFinite(priceMinor) ? priceMinor : 0, quota },
      t(locale, 'eventsModule.tickets.created'),
    );
    setForm({ name: '', price: '', quota: '' });
  }, [act, eventId, form, locale]);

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

  if (loading) {
    return (
      <main dir={dir} className="flex min-h-[60vh] items-center justify-center">
        <Loader2 className="h-8 w-8 animate-spin text-indigo-600" />
      </main>
    );
  }

  return (
    <main dir={dir} className="mx-auto max-w-4xl px-4 py-8">
      <Link
        href={`/evenements/${eventId}`}
        className="mb-4 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-slate-800"
      >
        <ArrowLeft className="h-4 w-4" /> {t(locale, 'eventsModule.back')}
      </Link>

      <div className="mb-5 flex flex-wrap items-center gap-3">
        <h1 className="me-auto flex items-center gap-2 text-xl font-black tracking-tight text-slate-950">
          <Ticket className="h-5 w-5" /> {t(locale, 'eventsModule.tabs.tickets')}
          {event && <span className="text-sm font-bold text-slate-400">· {event.title}</span>}
        </h1>
        {event?.public_url && (
          <button
            type="button"
            onClick={() => void copyLink()}
            className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-700"
          >
            <Copy className="h-4 w-4" /> {t(locale, 'eventsModule.copyLink')}
          </button>
        )}
      </div>

      {notice && <p className="mb-4 rounded-xl bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-800">{notice}</p>}
      {error && <p className="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>}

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
          onClick={() => void createType()}
          disabled={busy !== null}
          className="mt-3 inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-60"
        >
          {busy === 'create' ? <Loader2 className="h-4 w-4 animate-spin" /> : <Plus className="h-4 w-4" />}
          {t(locale, 'eventsModule.tickets.add')}
        </button>
      </div>

      <div className="mt-4 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        {types.length === 0 ? (
          <p className="px-4 py-10 text-center text-sm text-slate-500">{t(locale, 'eventsModule.tickets.empty')}</p>
        ) : (
          <table className="w-full text-sm">
            <thead className="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
              <tr>
                <th className="px-4 py-2 text-start">{t(locale, 'eventsModule.tickets.name')}</th>
                <th className="px-4 py-2 text-end">{t(locale, 'eventsModule.tickets.price')}</th>
                <th className="px-4 py-2 text-end">{t(locale, 'eventsModule.tickets.quota')}</th>
                <th className="px-4 py-2 text-start">{t(locale, 'eventsModule.orders.status')}</th>
                <th className="px-4 py-2" />
              </tr>
            </thead>
            <tbody>
              {types.map((type) => (
                <tr key={type.id} className="border-t border-slate-100">
                  <td className="px-4 py-2 font-bold text-slate-800">{type.name}</td>
                  <td className="px-4 py-2 text-end">{money(type.price_minor, type.currency, locale)}</td>
                  <td className="px-4 py-2 text-end">
                    {type.quota === null
                      ? t(locale, 'eventsModule.tickets.unlimited')
                      : `${type.sold_count}/${type.quota}`}
                  </td>
                  <td className="px-4 py-2">
                    <span
                      className={`rounded-full px-2 py-0.5 text-[11px] font-bold ${
                        type.is_on_sale ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'
                      }`}
                    >
                      {type.is_on_sale ? t(locale, 'eventsModule.tickets.onSale') : t(locale, 'eventsModule.tickets.offSale')}
                    </span>
                  </td>
                  <td className="px-4 py-2 text-end">
                    <button
                      type="button"
                      onClick={() =>
                        void act(
                          `toggle:${type.id}`,
                          `/events/${eventId}/ticket-types/${type.id}`,
                          'PATCH',
                          { is_on_sale: !type.is_on_sale },
                          type.is_on_sale ? t(locale, 'eventsModule.tickets.deactivate') : t(locale, 'eventsModule.tickets.activate'),
                        )
                      }
                      disabled={busy !== null}
                      className="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700"
                    >
                      {type.is_on_sale ? t(locale, 'eventsModule.tickets.deactivate') : t(locale, 'eventsModule.tickets.activate')}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </main>
  );
}
