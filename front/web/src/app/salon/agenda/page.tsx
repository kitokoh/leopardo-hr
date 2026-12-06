'use client';

/**
 * Espace salon — agenda (#10244).
 *
 * Route : `/salon/agenda`
 *
 * Vue par jour, filtrable par coiffeur. Le salon peut créer un rendez-vous
 * (statut confirmé) et faire avancer son statut : confirmer, terminer,
 * annuler, marquer absent — les transitions sont validées par l'API.
 */

import { useCallback, useEffect, useMemo, useState } from 'react';
import { ApiError } from '@/lib/api-client';
import {
  addDaysIso,
  createSalonAppointment,
  fetchSalonAgenda,
  fetchSalonServices,
  fetchSalonStaff,
  formatPrice,
  formatTime,
  todayIso,
  transitionSalonAppointment,
  type SalonAppointment,
  type SalonAppointmentStatus,
  type SalonService,
  type SalonStaff,
} from '@/lib/salon-api';
import { SalonAccessGate } from '@/modules/salon/components/SalonAccessGate';
import { SalonShell } from '@/modules/salon/components/SalonShell';
import {
  EmptyState,
  ErrorNote,
  Field,
  SalonButton,
  SalonCard,
  Spinner,
  StatusBadge,
  inputClass,
} from '@/modules/salon/components/ui';

const NEXT_ACTIONS: Record<SalonAppointmentStatus, { label: string; to: SalonAppointmentStatus }[]> = {
  pending: [
    { label: 'Confirmer', to: 'confirmed' },
    { label: 'Annuler', to: 'cancelled' },
  ],
  confirmed: [
    { label: 'Terminer', to: 'completed' },
    { label: 'Absent', to: 'no_show' },
    { label: 'Annuler', to: 'cancelled' },
  ],
  completed: [],
  cancelled: [],
  no_show: [],
};

export default function SalonAgendaPage() {
  return (
    <SalonAccessGate>
      {({ salonName, isOwner }) => <AgendaContent salonName={salonName} isOwner={isOwner} />}
    </SalonAccessGate>
  );
}

function AgendaContent({ salonName, isOwner }: { salonName: string; isOwner: boolean }) {
  const [day, setDay] = useState(todayIso());
  const [staffFilter, setStaffFilter] = useState<number | ''>('');
  const [items, setItems] = useState<SalonAppointment[]>([]);
  const [services, setServices] = useState<SalonService[]>([]);
  const [team, setTeam] = useState<SalonStaff[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<number | null>(null);

  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    service_id: '',
    staff_id: '',
    time: '10:00',
    client_name: '',
    client_phone: '',
    notes: '',
  });
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await fetchSalonAgenda({
        from: day,
        to: day,
        staff_id: staffFilter === '' ? undefined : Number(staffFilter),
      });
      setItems(data);
    } catch {
      setError('Impossible de charger l’agenda.');
    } finally {
      setLoading(false);
    }
  }, [day, staffFilter]);

  useEffect(() => {
    void load();
  }, [load]);

  useEffect(() => {
    Promise.all([fetchSalonServices(), fetchSalonStaff()])
      .then(([serviceList, staffList]) => {
        setServices(serviceList.filter((s) => s.active !== false));
        setTeam(staffList.filter((s) => s.active !== false));
      })
      .catch(() => undefined);
  }, []);

  const days = useMemo(() => Array.from({ length: 7 }, (_, i) => addDaysIso(todayIso(), i - 1)), []);

  async function advance(appointment: SalonAppointment, to: SalonAppointmentStatus) {
    setBusyId(appointment.id);
    try {
      await transitionSalonAppointment(appointment.id, to);
      await load();
    } catch (err) {
      setError(
        err instanceof ApiError && err.status === 422
          ? 'Cette transition n’est pas autorisée.'
          : 'La mise à jour a échoué.',
      );
    } finally {
      setBusyId(null);
    }
  }

  async function create() {
    setSaving(true);
    setFormError(null);
    try {
      const service = services.find((s) => String(s.id) === form.service_id);
      if (!service || !form.staff_id || !form.client_name.trim()) {
        setFormError('Prestation, coiffeur et nom du client sont requis.');
        return;
      }

      await createSalonAppointment({
        service_id: service.id,
        staff_id: Number(form.staff_id),
        start_at: `${day}T${form.time}:00`,
        client_name: form.client_name.trim(),
        client_phone: form.client_phone.trim() || null,
        notes: form.notes.trim() || null,
      });

      setShowForm(false);
      setForm({ service_id: '', staff_id: '', time: '10:00', client_name: '', client_phone: '', notes: '' });
      await load();
    } catch (err) {
      setFormError(
        err instanceof ApiError && err.status === 409
          ? 'Ce coiffeur a déjà un rendez-vous sur ce créneau.'
          : 'La création a échoué.',
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <SalonShell salonName={salonName} isOwner={isOwner}>
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="font-serif text-3xl tracking-tight">Agenda</h1>
          <p className="mt-1 text-sm text-[#6B5D4D]">
            {new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(
              new Date(`${day}T12:00:00`),
            )}
          </p>
        </div>
        <SalonButton onClick={() => setShowForm((v) => !v)}>{showForm ? 'Fermer' : 'Nouveau rendez-vous'}</SalonButton>
      </div>

      {/* Sélecteur de jour */}
      <div className="mt-5 -mx-1 flex gap-2 overflow-x-auto pb-2">
        {days.map((d) => {
          const date = new Date(`${d}T12:00:00`);
          const active = d === day;
          return (
            <button
              key={d}
              type="button"
              onClick={() => setDay(d)}
              className={`flex min-h-[60px] min-w-[60px] flex-col items-center justify-center rounded-2xl border px-2 ${
                active ? 'border-[#14110F] bg-[#14110F] text-[#F7F1E8]' : 'border-[#E4D9C8] bg-white'
              }`}
            >
              <span className="text-[10px] uppercase opacity-70">
                {new Intl.DateTimeFormat('fr-FR', { weekday: 'short' }).format(date)}
              </span>
              <span className="font-serif text-lg">{date.getDate()}</span>
            </button>
          );
        })}
      </div>

      <div className="mt-4 flex flex-wrap items-center gap-2">
        <select
          className={`${inputClass} max-w-[220px]`}
          value={staffFilter}
          onChange={(e) => setStaffFilter(e.target.value === '' ? '' : Number(e.target.value))}
        >
          <option value="">Tous les coiffeurs</option>
          {team.map((member) => (
            <option key={member.id} value={member.id}>
              {member.name}
            </option>
          ))}
        </select>
      </div>

      {error ? <div className="mt-4"><ErrorNote>{error}</ErrorNote></div> : null}

      {/* Formulaire de création */}
      {showForm ? (
        <SalonCard className="mt-5">
          <h2 className="font-serif text-xl">Nouveau rendez-vous</h2>
          <div className="mt-4 grid gap-4 sm:grid-cols-2">
            <Field label="Prestation">
              <select
                className={inputClass}
                value={form.service_id}
                onChange={(e) => setForm({ ...form, service_id: e.target.value })}
              >
                <option value="">Choisir…</option>
                {services.map((service) => (
                  <option key={service.id} value={service.id}>
                    {service.name} · {service.duration_min} min
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Coiffeur">
              <select
                className={inputClass}
                value={form.staff_id}
                onChange={(e) => setForm({ ...form, staff_id: e.target.value })}
              >
                <option value="">Choisir…</option>
                {team.map((member) => (
                  <option key={member.id} value={member.id}>
                    {member.name}
                  </option>
                ))}
              </select>
            </Field>
            <Field label="Heure">
              <input
                type="time"
                className={inputClass}
                value={form.time}
                onChange={(e) => setForm({ ...form, time: e.target.value })}
              />
            </Field>
            <Field label="Nom du client">
              <input
                className={inputClass}
                value={form.client_name}
                onChange={(e) => setForm({ ...form, client_name: e.target.value })}
              />
            </Field>
            <Field label="Téléphone">
              <input
                className={inputClass}
                value={form.client_phone}
                onChange={(e) => setForm({ ...form, client_phone: e.target.value })}
                inputMode="tel"
              />
            </Field>
            <Field label="Note (facultatif)">
              <input
                className={inputClass}
                value={form.notes}
                onChange={(e) => setForm({ ...form, notes: e.target.value })}
              />
            </Field>
          </div>
          {formError ? <div className="mt-3"><ErrorNote>{formError}</ErrorNote></div> : null}
          <div className="mt-4">
            <SalonButton onClick={create} disabled={saving}>
              {saving ? 'Création…' : 'Créer le rendez-vous'}
            </SalonButton>
          </div>
        </SalonCard>
      ) : null}

      {/* Liste */}
      <div className="mt-6 grid gap-3">
        {loading ? (
          <Spinner />
        ) : items.length === 0 ? (
          <EmptyState
            title="Aucun rendez-vous ce jour"
            description="Créez un rendez-vous ou laissez la réservation en ligne remplir l’agenda."
          />
        ) : (
          items.map((appointment) => (
            <SalonCard key={appointment.id}>
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                  <p className="font-serif text-lg">
                    {formatTime(appointment.start_at)} – {formatTime(appointment.end_at)}
                  </p>
                  <p className="text-sm font-medium">{appointment.client_name}</p>
                  <p className="text-xs text-[#8A7A66]">
                    {appointment.service?.name} · {appointment.staff?.name}
                    {appointment.client_phone ? ` · ${appointment.client_phone}` : ''}
                  </p>
                  {appointment.notes ? (
                    <p className="mt-1 rounded-lg bg-[#FBF7F0] px-2 py-1 text-xs text-[#6B5D4D]">{appointment.notes}</p>
                  ) : null}
                </div>
                <div className="flex flex-col items-end gap-2">
                  <StatusBadge status={appointment.status} />
                  <span className="text-xs text-[#6B5D4D]">{formatPrice(appointment.price_cents)}</span>
                </div>
              </div>

              {NEXT_ACTIONS[appointment.status].length > 0 ? (
                <div className="mt-3 flex flex-wrap gap-2">
                  {NEXT_ACTIONS[appointment.status].map((action) => (
                    <SalonButton
                      key={action.to}
                      variant={action.to === 'cancelled' ? 'danger' : 'outline'}
                      disabled={busyId === appointment.id}
                      onClick={() => advance(appointment, action.to)}
                    >
                      {action.label}
                    </SalonButton>
                  ))}
                </div>
              ) : null}
            </SalonCard>
          ))
        )}
      </div>
    </SalonShell>
  );
}
