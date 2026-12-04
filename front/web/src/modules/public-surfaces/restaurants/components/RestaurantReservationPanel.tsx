'use client';

import { useCallback, useState } from 'react';
import { CalendarCheck, CheckCircle2, Loader2 } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import type { AppLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

/**
 * #10165 — Formulaire de réservation de table sur la page publique
 * `/restaurants/{slug}`.
 *
 * Parcours : date + couverts → créneaux disponibles (`GET
 * /public/restaurants/{slug}/reservations/availability`) → choix d'un créneau
 * → nom + téléphone → confirmation (`POST /public/restaurants/{slug}/reservations`,
 * idempotente). Aucun compte, aucun jeton : endpoints publics par slug.
 * La réponse ne contient que la référence `RSV-…` (jamais de PII).
 */

interface Slot {
  time: string;
  reserved_at: string;
  available: boolean;
}

interface ReservationResult {
  reference: string;
  status: string;
  reserved_at: string | null;
  covers: number;
  created: boolean;
}

interface RestaurantReservationPanelProps {
  locale: AppLocale;
  slug: string;
}

function todayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

function uuid(): string {
  if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
    return crypto.randomUUID();
  }
  return `res-${Date.now()}-${Math.random().toString(16).slice(2)}`;
}

export default function RestaurantReservationPanel({ locale, slug }: RestaurantReservationPanelProps) {
  const [date, setDate] = useState(todayIso());
  const [covers, setCovers] = useState(2);
  const [slots, setSlots] = useState<Slot[] | null>(null);
  const [selected, setSelected] = useState<string | null>(null);
  const [name, setName] = useState('');
  const [phone, setPhone] = useState('');
  const [note, setNote] = useState('');
  const [loadingSlots, setLoadingSlots] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [result, setResult] = useState<ReservationResult | null>(null);
  const [idempotencyKey, setIdempotencyKey] = useState(uuid());

  const loadSlots = useCallback(async () => {
    setLoadingSlots(true);
    setError('');
    setSelected(null);
    try {
      const res = await apiFetch(
        `/public/restaurants/${encodeURIComponent(slug)}/reservations/availability?date=${encodeURIComponent(date)}&covers=${covers}`,
      );
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = (await res.json()) as { data?: { slots?: Slot[] } };
      setSlots(payload.data?.slots ?? []);
    } catch {
      setSlots([]);
      setError(t(locale, 'restaurant.public_reservation.error'));
    } finally {
      setLoadingSlots(false);
    }
  }, [covers, date, locale, slug]);

  const submit = useCallback(async () => {
    if (!selected || !name.trim() || !phone.trim()) {
      setError(t(locale, 'restaurant.public_reservation.required'));
      return;
    }
    setSubmitting(true);
    setError('');
    try {
      const res = await apiFetch(`/public/restaurants/${encodeURIComponent(slug)}/reservations`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          contact_name: name.trim(),
          contact_phone: phone.trim(),
          reserved_at: selected,
          covers,
          note: note.trim() || null,
          idempotency_key: idempotencyKey,
        }),
      });
      if (res.status === 409) {
        setError(t(locale, 'restaurant.public_reservation.slotFull'));
        return;
      }
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = (await res.json()) as { data?: ReservationResult };
      if (payload.data) {
        setResult(payload.data);
        setIdempotencyKey(uuid());
      }
    } catch {
      setError(t(locale, 'restaurant.public_reservation.error'));
    } finally {
      setSubmitting(false);
    }
  }, [covers, idempotencyKey, locale, name, note, phone, selected, slug]);

  if (result) {
    return (
      <section
        data-testid="restaurant-reservation-success"
        className="rounded-3xl border border-emerald-200 bg-emerald-50 p-6 shadow-sm"
      >
        <h2 className="flex items-center gap-2 text-lg font-black text-emerald-900">
          <CheckCircle2 className="h-5 w-5" aria-hidden="true" />
          {t(locale, 'restaurant.public_reservation.successTitle')}
        </h2>
        <p className="mt-2 text-sm text-emerald-800">{t(locale, 'restaurant.public_reservation.successBody')}</p>
        <p className="mt-3 text-sm font-bold text-emerald-900">
          {t(locale, 'restaurant.public_reservation.referenceLabel')} :{' '}
          <span data-testid="restaurant-reservation-reference" className="font-mono">
            {result.reference}
          </span>
        </p>
      </section>
    );
  }

  return (
    <section
      data-testid="restaurant-reservation-panel"
      className="rounded-3xl border border-white/40 bg-white/80 p-6 shadow-sm backdrop-blur-xl"
    >
      <h2 className="flex items-center gap-2 text-lg font-black tracking-tight text-slate-950">
        <CalendarCheck className="h-5 w-5 text-amber-600" aria-hidden="true" />
        {t(locale, 'restaurant.public_reservation.title')}
      </h2>
      <p className="mt-1 text-sm text-slate-500">{t(locale, 'restaurant.public_reservation.subtitle')}</p>

      <div className="mt-4 grid gap-3 sm:grid-cols-3">
        <label className="text-sm font-semibold text-slate-700">
          {t(locale, 'restaurant.public_reservation.dateLabel')}
          <input
            type="date"
            value={date}
            min={todayIso()}
            onChange={(e) => setDate(e.target.value)}
            className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
        </label>
        <label className="text-sm font-semibold text-slate-700">
          {t(locale, 'restaurant.public_reservation.coversLabel')}
          <input
            type="number"
            min={1}
            max={999}
            value={covers}
            onChange={(e) => setCovers(Math.max(1, Number(e.target.value) || 1))}
            className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
          />
        </label>
        <div className="flex items-end">
          <button
            type="button"
            onClick={() => void loadSlots()}
            disabled={loadingSlots}
            className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-amber-700 disabled:opacity-60"
          >
            {loadingSlots ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : null}
            {t(locale, 'restaurant.public_reservation.checkAvailability')}
          </button>
        </div>
      </div>

      {slots !== null ? (
        slots.length === 0 ? (
          <p className="mt-4 text-sm text-slate-500">{t(locale, 'restaurant.public_reservation.noSlots')}</p>
        ) : (
          <div className="mt-4">
            <p className="text-sm font-semibold text-slate-700">{t(locale, 'restaurant.public_reservation.selectSlot')}</p>
            <div className="mt-2 flex flex-wrap gap-2">
              {slots.map((slot) => (
                <button
                  key={slot.reserved_at}
                  type="button"
                  disabled={!slot.available}
                  onClick={() => setSelected(slot.reserved_at)}
                  className={`rounded-xl border px-3 py-1.5 text-sm font-bold transition ${
                    selected === slot.reserved_at
                      ? 'border-amber-600 bg-amber-600 text-white'
                      : slot.available
                        ? 'border-slate-200 bg-white text-slate-700 hover:border-amber-400'
                        : 'cursor-not-allowed border-slate-100 bg-slate-50 text-slate-300'
                  }`}
                >
                  {slot.time}
                </button>
              ))}
            </div>
          </div>
        )
      ) : null}

      {selected ? (
        <div className="mt-4 grid gap-3 sm:grid-cols-2">
          <label className="text-sm font-semibold text-slate-700">
            {t(locale, 'restaurant.public_reservation.nameLabel')}
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              maxLength={150}
              className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
            />
          </label>
          <label className="text-sm font-semibold text-slate-700">
            {t(locale, 'restaurant.public_reservation.phoneLabel')}
            <input
              type="tel"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
              maxLength={40}
              className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
            />
          </label>
          <label className="text-sm font-semibold text-slate-700 sm:col-span-2">
            {t(locale, 'restaurant.public_reservation.noteLabel')}
            <input
              type="text"
              value={note}
              onChange={(e) => setNote(e.target.value)}
              maxLength={500}
              className="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
            />
          </label>
          <div className="sm:col-span-2">
            <button
              type="button"
              onClick={() => void submit()}
              disabled={submitting}
              className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700 disabled:opacity-60"
            >
              {submitting ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : null}
              {submitting
                ? t(locale, 'restaurant.public_reservation.submitting')
                : t(locale, 'restaurant.public_reservation.submit')}
            </button>
          </div>
        </div>
      ) : null}

      {error ? <p className="mt-3 text-sm font-semibold text-red-600">{error}</p> : null}
    </section>
  );
}
