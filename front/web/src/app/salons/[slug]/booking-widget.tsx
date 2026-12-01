'use client';

/**
 * Parcours de réservation en ligne (SALON-001) — composant client.
 *
 * Trois étapes, sans compte : prestation → créneau → coordonnées. Le client
 * n'a rien à installer ni à mémoriser.
 *
 * ## Ce que le composant ne fait PAS
 *
 * - Il ne calcule pas les créneaux : il les DEMANDE au serveur
 *   (`/public/salons/{slug}/availability`), qui applique horaires, durée
 *   bloquée, conflits et préavis. Un créneau affiché est un créneau
 *   réellement libre.
 * - Il n'annonce pas un rendez-vous confirmé : la demande part en statut
 *   `requested` et le message final dit que le salon confirme. Promettre une
 *   confirmation que le salon n'a pas donnée serait un mensonge au client.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { CalendarClock, CheckCircle2, Loader2 } from 'lucide-react';

import { apiFetch } from '@/lib/api-client';
import type { PublicSalonProfile, PublicSalonSlot } from '@/lib/salons-public-api';

interface BookingWidgetProps {
  salon: PublicSalonProfile;
}

function isoDate(offsetDays = 0): string {
  const d = new Date();
  d.setDate(d.getDate() + offsetDays);
  return d.toISOString().slice(0, 10);
}

export function SalonBookingWidget({ salon }: BookingWidgetProps) {
  const [serviceId, setServiceId] = useState<number | null>(salon.services[0]?.id ?? null);
  const [staffId, setStaffId] = useState<number | null>(null);
  const [date, setDate] = useState(isoDate());
  const [slots, setSlots] = useState<PublicSalonSlot[]>([]);
  const [slot, setSlot] = useState<PublicSalonSlot | null>(null);
  const [loadingSlots, setLoadingSlots] = useState(false);
  const [fullName, setFullName] = useState('');
  const [phone, setPhone] = useState('');
  const [email, setEmail] = useState('');
  const [notes, setNotes] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [done, setDone] = useState<{ starts_at: string; message: string } | null>(null);

  const selectedService = useMemo(
    () => salon.services.find((s) => s.id === serviceId) ?? null,
    [salon.services, serviceId],
  );

  const loadSlots = useCallback(async () => {
    if (!serviceId) {
      setSlots([]);
      return;
    }
    setLoadingSlots(true);
    setError('');
    setSlot(null);
    try {
      const params = new URLSearchParams({ service_id: String(serviceId), date });
      if (staffId) params.set('staff_id', String(staffId));
      const res = await apiFetch(`/public/salons/${encodeURIComponent(salon.slug)}/availability?${params.toString()}`);
      if (!res.ok) {
        setSlots([]);
        return;
      }
      const payload = (await res.json()) as { data?: PublicSalonSlot[] };
      setSlots(Array.isArray(payload.data) ? payload.data : []);
    } catch {
      setSlots([]);
    } finally {
      setLoadingSlots(false);
    }
  }, [serviceId, date, staffId, salon.slug]);

  useEffect(() => {
    void loadSlots();
  }, [loadSlots]);

  async function submit() {
    if (!slot || !serviceId || !fullName.trim() || (!phone.trim() && !email.trim())) {
      return;
    }
    setSubmitting(true);
    setError('');
    try {
      const res = await apiFetch(`/public/salons/${encodeURIComponent(salon.slug)}/bookings`, {
        method: 'POST',
        body: JSON.stringify({
          service_id: serviceId,
          staff_id: slot.staff_id,
          starts_at: slot.starts_at,
          full_name: fullName.trim(),
          phone: phone.trim() || undefined,
          email: email.trim() || undefined,
          notes: notes.trim() || undefined,
        }),
      });

      const payload = (await res.json().catch(() => ({}))) as {
        data?: { starts_at: string; message: string };
        message?: string;
      };

      if (!res.ok) {
        setError(payload.message ?? 'Ce créneau n’est plus disponible. Choisissez-en un autre.');
        await loadSlots();
        return;
      }

      setDone({
        starts_at: payload.data?.starts_at ?? slot.starts_at,
        message: payload.data?.message ?? 'Votre demande a été enregistrée.',
      });
    } catch {
      setError('La réservation n’a pas pu être envoyée. Réessayez dans un instant.');
    } finally {
      setSubmitting(false);
    }
  }

  if (done) {
    return (
      <div className="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
        <CheckCircle2 className="h-8 w-8 text-emerald-600" aria-hidden="true" />
        <h3 className="mt-3 text-lg font-black text-emerald-900">Demande envoyée</h3>
        <p className="mt-1 text-sm text-emerald-800">{done.message}</p>
        <p className="mt-3 text-sm font-semibold text-emerald-900">
          {new Date(done.starts_at).toLocaleString('fr-FR', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            hour: '2-digit',
            minute: '2-digit',
          })}
        </p>
        <button
          type="button"
          onClick={() => {
            setDone(null);
            setSlot(null);
            setFullName('');
            setPhone('');
            setEmail('');
            setNotes('');
            void loadSlots();
          }}
          className="mt-4 rounded-lg border border-emerald-300 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100"
        >
          Prendre un autre rendez-vous
        </button>
      </div>
    );
  }

  return (
    <div className="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <h3 className="flex items-center gap-2 text-lg font-black text-slate-950">
        <CalendarClock className="h-5 w-5 text-slate-500" aria-hidden="true" />
        Réserver en ligne
      </h3>

      {error ? <p className="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">{error}</p> : null}

      {/* 1 — Prestation */}
      <div>
        <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-service">
          Prestation
        </label>
        <select
          id="salon-service"
          value={serviceId ?? ''}
          onChange={(e) => setServiceId(Number(e.target.value))}
          className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
          {salon.services.map((s) => (
            <option key={s.id} value={s.id}>
              {s.name} · {s.duration_minutes} min · {Number(s.price).toLocaleString('fr-FR', { minimumFractionDigits: 2 })} {s.currency}
            </option>
          ))}
        </select>
      </div>

      {/* 2 — Créneau */}
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div>
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-date">
            Date
          </label>
          <input
            id="salon-date"
            type="date"
            value={date}
            min={isoDate()}
            max={isoDate(salon.max_days_ahead)}
            onChange={(e) => setDate(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div>
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-staff">
            Avec
          </label>
          <select
            id="salon-staff"
            value={staffId ?? ''}
            onChange={(e) => setStaffId(e.target.value ? Number(e.target.value) : null)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          >
            <option value="">Peu importe</option>
            {salon.staff.map((s) => (
              <option key={s.id} value={s.id}>
                {s.display_name}
              </option>
            ))}
          </select>
        </div>
      </div>

      <div>
        <p className="mb-2 text-sm font-semibold text-slate-700">Créneau</p>
        {loadingSlots ? (
          <p className="flex items-center gap-2 text-sm text-slate-500">
            <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> Recherche des disponibilités…
          </p>
        ) : slots.length === 0 ? (
          <p className="rounded-lg border border-dashed border-slate-300 px-3 py-4 text-sm text-slate-500">
            Aucun créneau libre ce jour-là. Essayez une autre date.
          </p>
        ) : (
          <div className="flex flex-wrap gap-2">
            {slots.map((s) => {
              const active = slot?.starts_at === s.starts_at && slot?.staff_id === s.staff_id;
              return (
                <button
                  key={`${s.starts_at}-${s.staff_id}`}
                  type="button"
                  onClick={() => setSlot(s)}
                  className={`rounded-lg border px-3 py-1.5 text-sm font-semibold transition ${
                    active
                      ? 'border-slate-900 bg-slate-900 text-white'
                      : 'border-slate-300 text-slate-700 hover:bg-slate-100'
                  }`}
                >
                  {new Date(s.starts_at).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}
                </button>
              );
            })}
          </div>
        )}
      </div>

      {/* 3 — Coordonnées */}
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div className="sm:col-span-2">
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-name">
            Nom complet
          </label>
          <input
            id="salon-name"
            value={fullName}
            onChange={(e) => setFullName(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div>
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-phone">
            Téléphone
          </label>
          <input
            id="salon-phone"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div>
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-email">
            E-mail
          </label>
          <input
            id="salon-email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
        <div className="sm:col-span-2">
          <label className="mb-1 block text-sm font-semibold text-slate-700" htmlFor="salon-notes">
            Précisions (facultatif)
          </label>
          <textarea
            id="salon-notes"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            rows={2}
            className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>
      </div>

      <p className="text-xs text-slate-500">
        Un téléphone ou un e-mail est nécessaire pour que le salon puisse vous confirmer le rendez-vous.
      </p>

      <button
        type="button"
        disabled={submitting || !slot || !fullName.trim() || (!phone.trim() && !email.trim())}
        onClick={() => void submit()}
        className="w-full rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-800 disabled:opacity-40"
      >
        {submitting ? 'Envoi…' : selectedService ? `Demander ce créneau` : 'Choisissez une prestation'}
      </button>
    </div>
  );
}
