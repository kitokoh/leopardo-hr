'use client';

import { useCallback, useMemo, useState } from 'react';
import { CheckCircle2, Loader2, Ticket } from 'lucide-react';
import { resolveApiBaseUrl } from '@/lib/api-client';
import { t } from '@/lib/i18n/locale-catalog';

/**
 * Formulaire de commande publique (`/agenda/{slug}`) — EVT-06 (#10289).
 *
 * Le client public ne connaît pas l'`id` interne d'un type de billet : il
 * envoie la `key` servie par l'API, que le serveur résout dans le périmètre de
 * l'événement. Aucun encaissement n'est simulé : la commande est enregistrée
 * et le règlement se fait auprès de l'organisateur — le message affiché le dit
 * explicitement.
 */

type TicketOption = {
  key: number;
  name: string;
  priceLabel: string;
  maxPerOrder: number;
  isOnSale: boolean;
};

type OrderResult = {
  reference: string;
  status: string;
  status_label: string;
  total_minor: number;
  total: number;
  currency: string;
  tickets_count: number;
  payment_instructions: string | null;
};

export function PublicEventBooking({
  slug,
  ticketTypes,
}: {
  slug: string;
  ticketTypes: TicketOption[];
}) {
  const onSale = useMemo(() => ticketTypes.filter((type) => type.isOnSale), [ticketTypes]);

  const [selected, setSelected] = useState<number | null>(onSale[0]?.key ?? null);
  const [quantity, setQuantity] = useState(1);
  const [buyerName, setBuyerName] = useState('');
  const [buyerEmail, setBuyerEmail] = useState('');
  const [buyerPhone, setBuyerPhone] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [result, setResult] = useState<OrderResult | null>(null);

  const current = onSale.find((type) => type.key === selected) ?? null;
  const maxQuantity = Math.max(1, Math.min(current?.maxPerOrder ?? 10, 100));

  const submit = useCallback(async () => {
    if (selected === null) {
      setError(t('fr', 'eventsModule.public.chooseCategory'));
      return;
    }
    if (buyerName.trim() === '') {
      setError(t('fr', 'eventsModule.public.nameRequired'));
      return;
    }

    setSubmitting(true);
    setError(null);

    try {
      const response = await fetch(`${resolveApiBaseUrl()}/public/events/${encodeURIComponent(slug)}/orders`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          ticket_type_key: selected,
          quantity,
          buyer_name: buyerName.trim(),
          buyer_email: buyerEmail.trim() !== '' ? buyerEmail.trim() : null,
          buyer_phone: buyerPhone.trim() !== '' ? buyerPhone.trim() : null,
        }),
      });

      const payload = (await response.json()) as { data?: OrderResult; message?: string };

      if (!response.ok || !payload.data) {
        setError(payload.message ?? t('fr', 'eventsModule.public.orderFailed'));
        setSubmitting(false);
        return;
      }

      setResult(payload.data);
    } catch {
      setError(t('fr', 'eventsModule.public.networkError'));
    } finally {
      setSubmitting(false);
    }
  }, [buyerEmail, buyerName, buyerPhone, quantity, selected, slug]);

  if (result) {
    return (
      <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
        <div className="flex items-center gap-2 text-emerald-800">
          <CheckCircle2 className="h-5 w-5" />
          <p className="text-sm font-bold">Commande enregistrée</p>
        </div>
        <p className="mt-2 text-sm text-emerald-900">
          Référence : <span className="font-mono font-bold">{result.reference}</span>
        </p>
        <p className="mt-1 text-sm text-emerald-900">
          {result.tickets_count} billet(s) · {result.status_label}
        </p>
        {result.payment_instructions && (
          <p className="mt-2 text-xs text-emerald-800">{result.payment_instructions}</p>
        )}
        <p className="mt-3 text-xs text-emerald-700">
          Conservez cette référence : elle permet de retrouver vos billets.
        </p>
      </div>
    );
  }

  if (onSale.length === 0) {
    return (
      <p className="rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
        La billetterie n&apos;est pas ouverte pour le moment.
      </p>
    );
  }

  return (
    <div className="grid gap-3">
      {error && (
        <p className="rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>
      )}

      <div className="grid gap-3 sm:grid-cols-2">
        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">Catégorie</span>
          <select
            value={selected ?? ''}
            onChange={(event) => {
              setSelected(Number(event.target.value));
              setQuantity(1);
            }}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-800"
          >
            {onSale.map((type) => (
              <option key={type.key} value={type.key}>
                {type.name} — {type.priceLabel}
              </option>
            ))}
          </select>
        </label>

        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">Quantité</span>
          <input
            type="number"
            min={1}
            max={maxQuantity}
            value={quantity}
            onChange={(event) =>
              setQuantity(Math.max(1, Math.min(maxQuantity, Number(event.target.value) || 1)))
            }
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-800"
          />
        </label>

        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">Nom complet</span>
          <input
            value={buyerName}
            onChange={(event) => setBuyerName(event.target.value)}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-800"
          />
        </label>

        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">E-mail (optionnel)</span>
          <input
            type="email"
            value={buyerEmail}
            onChange={(event) => setBuyerEmail(event.target.value)}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-800"
          />
        </label>

        <label className="grid gap-1 sm:col-span-2">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">Téléphone (optionnel)</span>
          <input
            value={buyerPhone}
            onChange={(event) => setBuyerPhone(event.target.value)}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400 dark:border-slate-700 dark:bg-slate-800"
          />
        </label>
      </div>

      <div className="flex justify-end">
        <button
          type="button"
          onClick={() => void submit()}
          disabled={submitting}
          className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-60"
        >
          {submitting ? <Loader2 className="h-4 w-4 animate-spin" /> : <Ticket className="h-4 w-4" />}
          Commander
        </button>
      </div>
    </div>
  );
}
