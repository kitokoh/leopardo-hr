'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { ArrowLeft, Check, Loader2, QrCode, X } from 'lucide-react';
import { apiFetch } from '@/lib/api-client';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { catalogDirection, t } from '@/lib/i18n/locale-catalog';

/**
 * EVT-05 (#10288) — Mode scan / contrôle d'entrée (`/evenements/{id}/entree`).
 *
 * Écran mobile-first utilisé SUR PLACE, à la porte : un champ de saisie (ou
 * douchette / clavier de téléphone), un résultat explicite et un compteur de
 * présence. Il appelle le même contrat que l'onglet « Contrôle d'entrée » de
 * la fiche de pilotage (`POST /events/{id}/check-ins`).
 *
 * Le statut HTTP dit la vérité : un scan refusé répond 422 avec un motif
 * (`result_label`). On l'affiche tel quel — jamais un « vert » supposé.
 */

type ScanResult = {
  result: string;
  result_label: string;
  admitted: boolean;
  checked_in_at: string | null;
  ticket: { code: string; holder_name: string | null; status: string } | null;
  attendance: { issued: number; checked_in: number; remaining: number };
};

type EventSummary = { id: number; title: string };

function dateLabel(value: string | null, locale: AppLocale): string {
  if (!value) return '—';
  try {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
  } catch {
    return value;
  }
}

export default function EvenementEntreePage() {
  const params = useParams<{ id: string }>();
  const eventId = Number(params.id);
  const locale = getPreferredLocale();
  const dir = catalogDirection(locale);

  const [event, setEvent] = useState<EventSummary | null>(null);
  const [code, setCode] = useState('');
  const [result, setResult] = useState<ScanResult | null>(null);
  const [attendance, setAttendance] = useState<{ issued: number; checked_in: number; remaining: number } | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const genericError = useMemo(() => t(locale, 'eventsModule.errorGeneric'), [locale]);

  const loadEvent = useCallback(async () => {
    const res = await apiFetch(`/events/${eventId}`);
    const body = (await res.json()) as { data: EventSummary };
    setEvent(body.data);
  }, [eventId]);

  useEffect(() => {
    void (async () => {
      try {
        await loadEvent();
      } catch (exception) {
        setError((exception as { message?: string }).message ?? genericError);
      }
    })();
  }, [genericError, loadEvent]);

  const scan = useCallback(async () => {
    if (code.trim() === '') return;
    setBusy(true);
    setResult(null);
    setError(null);
    try {
      const res = await apiFetch(`/events/${eventId}/check-ins`, {
        method: 'POST',
        body: JSON.stringify({ code: code.trim() }),
      });
      const body = (await res.json()) as { data: ScanResult };
      setResult(body.data);
      setAttendance(body.data.attendance);
      setCode('');
    } catch (exception) {
      // 422 = refus explicite (billet déjà utilisé, invalide, mauvais
      // événement…) : le corps porte le motif. On l'affiche, on ne l'avale pas.
      const payload = (exception as { payload?: { data?: ScanResult } }).payload;
      if (payload?.data) {
        setResult(payload.data);
        setAttendance(payload.data.attendance);
        setCode('');
      } else {
        setError((exception as { message?: string }).message ?? genericError);
      }
    } finally {
      setBusy(false);
    }
  }, [code, eventId, genericError]);

  return (
    <main dir={dir} className="mx-auto max-w-xl px-4 py-6">
      <Link
        href={`/evenements/${eventId}`}
        className="mb-4 inline-flex items-center gap-1 text-sm font-bold text-slate-500 hover:text-slate-800"
      >
        <ArrowLeft className="h-4 w-4" /> {t(locale, 'eventsModule.back')}
      </Link>

      <h1 className="flex items-center gap-2 text-lg font-black tracking-tight text-slate-950">
        <QrCode className="h-5 w-5" /> {t(locale, 'eventsModule.checkin.title')}
      </h1>
      {event && <p className="mt-0.5 text-sm font-bold text-slate-400">{event.title}</p>}
      <p className="mt-1 text-xs text-slate-500">{t(locale, 'eventsModule.checkin.hint')}</p>

      {error && <p className="mt-4 rounded-xl bg-red-50 px-4 py-2 text-sm font-bold text-red-700">{error}</p>}

      <div className="mt-4 flex gap-2">
        <input
          value={code}
          onChange={(e) => setCode(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Enter') void scan();
          }}
          autoFocus
          inputMode="text"
          autoComplete="off"
          placeholder="BT-XXXXXXXXXX.SIGNATURE"
          className="flex-1 rounded-xl border border-slate-200 px-3 py-3 font-mono text-base outline-none focus:border-indigo-400"
        />
        <button
          type="button"
          onClick={() => void scan()}
          disabled={busy}
          className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-black text-white disabled:opacity-60"
        >
          {busy ? <Loader2 className="h-4 w-4 animate-spin" /> : <Check className="h-4 w-4" />}
          {t(locale, 'eventsModule.checkin.validate')}
        </button>
      </div>

      {result && (
        <div
          className={`mt-4 rounded-2xl px-5 py-4 ${
            result.admitted ? 'bg-emerald-50 text-emerald-900' : 'bg-red-50 text-red-800'
          }`}
        >
          <p className="flex items-center gap-2 text-base font-black">
            {result.admitted ? <Check className="h-5 w-5" /> : <X className="h-5 w-5" />}
            {result.result_label}
          </p>
          {result.ticket?.holder_name && <p className="mt-1 text-sm font-bold">{result.ticket.holder_name}</p>}
          {result.checked_in_at && (
            <p className="mt-0.5 text-xs opacity-80">{dateLabel(result.checked_in_at, locale)}</p>
          )}
        </div>
      )}

      {attendance && (
        <div className="mt-4 grid grid-cols-3 gap-3">
          <div className="rounded-2xl border border-slate-200 bg-white p-4 text-center">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.tickets')}</p>
            <p className="text-xl font-black text-slate-950">{attendance.issued}</p>
          </div>
          <div className="rounded-2xl border border-slate-200 bg-white p-4 text-center">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.checkedIn')}</p>
            <p className="text-xl font-black text-slate-950">{attendance.checked_in}</p>
          </div>
          <div className="rounded-2xl border border-slate-200 bg-white p-4 text-center">
            <p className="text-[11px] font-bold uppercase text-slate-400">{t(locale, 'eventsModule.kpi.attendance')}</p>
            <p className="text-xl font-black text-slate-950">{attendance.remaining}</p>
          </div>
        </div>
      )}
    </main>
  );
}
