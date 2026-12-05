'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import Link from 'next/link';
import { ArrowLeft, CalendarPlus, Loader2 } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';

/**
 * EVT-05 (#10288) — Création d'un événement (`/evenements/nouveau`).
 *
 * Le formulaire ne demande que ce qui est nécessaire pour démarrer : un
 * titre, un type, une date. Le reste (programme, billetterie, budget) se
 * remplit sur la fiche de pilotage — exiger 15 champs à la création ferait
 * abandonner l'organisateur avant d'avoir commencé.
 *
 * Le type pré-remplit le mode de billetterie (mariage → RSVP, concert →
 * billets) : c'est un défaut, pas une contrainte, et l'organisateur peut le
 * changer.
 */

const TYPES = [
  { value: 'wedding', label: 'Mariage' },
  { value: 'ceremony', label: 'Cérémonie' },
  { value: 'concert', label: 'Concert' },
  { value: 'conference', label: 'Conférence' },
  { value: 'festival', label: 'Festival' },
  { value: 'corporate', label: 'Événement d’entreprise' },
  { value: 'sport', label: 'Événement sportif' },
  { value: 'other', label: 'Autre' },
] as const;

const MODES = [
  { value: 'ticket', label: 'Billetterie' },
  { value: 'rsvp', label: 'Invitation (RSVP)' },
  { value: 'both', label: 'Billetterie et invitation' },
] as const;

export default function NouvelEvenementPage() {
  const locale = getPreferredLocale();
  const dir = catalogDirection(locale);
  const router = useRouter();

  const [form, setForm] = useState({
    title: '',
    type: 'wedding',
    ticketing_mode: 'rsvp',
    starts_at: '',
    ends_at: '',
    venue_name: '',
    city: '',
    capacity: '',
    description: '',
  });
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const genericError = useMemo(() => t(locale, 'eventsModule.errorGeneric'), [locale]);

  const onTypeChange = useCallback((value: string) => {
    // Défaut de mode par type — l'organisateur reste libre de le changer.
    const mode = value === 'wedding' || value === 'ceremony' ? 'rsvp' : 'ticket';
    setForm((current) => ({ ...current, type: value, ticketing_mode: mode }));
  }, []);

  const submit = useCallback(async () => {
    if (form.title.trim() === '') {
      setError(t(locale, 'eventsModule.form.titleRequired'));
      return;
    }

    setSaving(true);
    setError(null);

    try {
      const response = await apiFetch('/events', {
        method: 'POST',
        body: JSON.stringify({
          title: form.title.trim(),
          type: form.type,
          ticketing_mode: form.ticketing_mode,
          starts_at: form.starts_at !== '' ? form.starts_at : null,
          ends_at: form.ends_at !== '' ? form.ends_at : null,
          venue_name: form.venue_name.trim() !== '' ? form.venue_name.trim() : null,
          city: form.city.trim() !== '' ? form.city.trim() : null,
          capacity: form.capacity.trim() !== '' ? Number(form.capacity) : null,
          description: form.description.trim() !== '' ? form.description.trim() : null,
        }),
      });

      const payload = (await response.json()) as { data: { id: number } };
      router.push(`/evenements/${payload.data.id}`);
    } catch (exception) {
      setError((exception as { message?: string }).message ?? genericError);
      setSaving(false);
    }
  }, [form, genericError, locale, router]);

  return (
    <main dir={dir} className="mx-auto max-w-2xl px-4 py-8">
      <Link href="/evenements" className="mb-4 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-slate-800">
        <ArrowLeft className="h-4 w-4" /> {t(locale, 'eventsModule.back')}
      </Link>

      <div className="mb-6 flex items-center gap-3">
        <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-600 text-white">
          <CalendarPlus className="h-5 w-5" />
        </div>
        <div>
          <h1 className="text-xl font-black text-slate-950">{t(locale, 'eventsModule.form.title')}</h1>
          <p className="text-sm text-slate-500">{t(locale, 'eventsModule.form.subtitle')}</p>
        </div>
      </div>

      {error && <p className="mb-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>}

      <div className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.name')}</span>
          <input
            value={form.title}
            onChange={(event) => setForm((current) => ({ ...current, title: event.target.value }))}
            placeholder={t(locale, 'eventsModule.form.namePlaceholder')}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
          />
        </label>

        <div className="grid gap-4 sm:grid-cols-2">
          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.type')}</span>
            <select
              value={form.type}
              onChange={(event) => onTypeChange(event.target.value)}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            >
              {TYPES.map((type) => (
                <option key={type.value} value={type.value}>
                  {type.label}
                </option>
              ))}
            </select>
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.mode')}</span>
            <select
              value={form.ticketing_mode}
              onChange={(event) => setForm((current) => ({ ...current, ticketing_mode: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            >
              {MODES.map((mode) => (
                <option key={mode.value} value={mode.value}>
                  {mode.label}
                </option>
              ))}
            </select>
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.startsAt')}</span>
            <input
              type="datetime-local"
              value={form.starts_at}
              onChange={(event) => setForm((current) => ({ ...current, starts_at: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            />
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.endsAt')}</span>
            <input
              type="datetime-local"
              value={form.ends_at}
              onChange={(event) => setForm((current) => ({ ...current, ends_at: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            />
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.venue')}</span>
            <input
              value={form.venue_name}
              onChange={(event) => setForm((current) => ({ ...current, venue_name: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            />
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.city')}</span>
            <input
              value={form.city}
              onChange={(event) => setForm((current) => ({ ...current, city: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            />
          </label>

          <label className="grid gap-1">
            <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.capacity')}</span>
            <input
              type="number"
              min={1}
              value={form.capacity}
              onChange={(event) => setForm((current) => ({ ...current, capacity: event.target.value }))}
              className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
            />
          </label>
        </div>

        <label className="grid gap-1">
          <span className="text-xs font-bold uppercase tracking-wide text-slate-500">{t(locale, 'eventsModule.form.description')}</span>
          <textarea
            rows={4}
            value={form.description}
            onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))}
            className="rounded-xl border border-slate-200 px-3 py-2 text-sm outline-none focus:border-indigo-400"
          />
        </label>

        <div className="flex justify-end gap-2">
          <Link href="/evenements" className="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700">
            {t(locale, 'eventsModule.cancel')}
          </Link>
          <button
            type="button"
            onClick={() => void submit()}
            disabled={saving}
            className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-black text-white hover:bg-indigo-700 disabled:opacity-60"
          >
            {saving && <Loader2 className="h-4 w-4 animate-spin" />}
            {t(locale, 'eventsModule.form.create')}
          </button>
        </div>
      </div>
    </main>
  );
}
