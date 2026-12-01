'use client';

/**
 * Agenda du salon (SALON-001).
 *
 * Vue du jour : rendez-vous triés par heure, avec le statut et les transitions
 * autorisées (`allowed_transitions`, calculées par le serveur). Le formulaire
 * de prise de rendez-vous interroge les créneaux RÉELS
 * (`GET /appointments/availability`) — on ne laisse pas saisir une heure que
 * le salon n'a pas ouverte.
 */
import { useCallback, useEffect, useMemo, useState } from 'react';
import { CalendarClock, Plus } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import {
  createAppointment,
  getAvailability,
  listAppointments,
  listClients,
  listServices,
  listStaff,
  transitionAppointment,
  type AppointmentStatus,
  type SalonAppointment,
  type SalonClient,
  type SalonService,
  type SalonSlot,
  type SalonStaff,
} from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

const STATUS_STYLES: Record<AppointmentStatus, string> = {
  requested: 'bg-amber-100 text-amber-800',
  confirmed: 'bg-blue-100 text-blue-800',
  checked_in: 'bg-violet-100 text-violet-800',
  completed: 'bg-emerald-100 text-emerald-800',
  cancelled: 'bg-slate-200 text-slate-600',
  no_show: 'bg-red-100 text-red-700',
};

function todayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

export default function SalonAppointmentsPage() {
  const locale = getPreferredLocale();
  const [date, setDate] = useState(todayIso());
  const [appointments, setAppointments] = useState<SalonAppointment[]>([]);
  const [services, setServices] = useState<SalonService[]>([]);
  const [staff, setStaff] = useState<SalonStaff[]>([]);
  const [clients, setClients] = useState<SalonClient[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showForm, setShowForm] = useState(false);

  const [form, setForm] = useState({ client_id: '', staff_id: '', service_id: '', date: todayIso(), slot: '' });
  const [slots, setSlots] = useState<SalonSlot[]>([]);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [appts, svc, team, cl] = await Promise.all([
        listAppointments({ date }),
        listServices({ active_only: true }),
        listStaff({ active_only: true }),
        listClients({ per_page: 200 }),
      ]);
      setAppointments(appts.data);
      setServices(svc);
      setStaff(team);
      setClients(cl.data);
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [date, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  const serviceById = useMemo(() => new Map(services.map((s) => [s.id, s])), [services]);
  const staffById = useMemo(() => new Map(staff.map((s) => [s.id, s])), [staff]);
  const clientById = useMemo(() => new Map(clients.map((c) => [c.id, c])), [clients]);

  const refreshSlots = useCallback(async () => {
    if (!form.service_id || !form.date) {
      setSlots([]);
      return;
    }
    try {
      setSlots(
        await getAvailability({
          service_id: Number(form.service_id),
          date: form.date,
          staff_id: form.staff_id ? Number(form.staff_id) : undefined,
        }),
      );
    } catch {
      setSlots([]);
    }
  }, [form.service_id, form.date, form.staff_id]);

  useEffect(() => {
    if (showForm) void refreshSlots();
  }, [showForm, refreshSlots]);

  async function submit() {
    if (!form.client_id || !form.service_id || !form.slot) return;
    setSaving(true);
    setError('');
    try {
      const slot = slots.find((s) => s.starts_at === form.slot);
      await createAppointment({
        client_id: Number(form.client_id),
        service_id: Number(form.service_id),
        staff_id: slot ? slot.staff_id : Number(form.staff_id),
        starts_at: form.slot,
      });
      setShowForm(false);
      setForm({ client_id: '', staff_id: '', service_id: '', date: todayIso(), slot: '' });
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    } finally {
      setSaving(false);
    }
  }

  async function advance(appointment: SalonAppointment, status: AppointmentStatus) {
    try {
      await transitionAppointment(appointment.id, status);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  return (
    <ModulePageShell
      icon={CalendarClock}
      title={t(locale, 'salon.appointments.title', 'Agenda')}
      description={t(locale, 'salon.appointments.subtitle', 'Rendez-vous du salon, arrivées et encaissement.')}
    >
      <div className="space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}

        <div className="flex flex-wrap items-center gap-3">
          <input
            type="date"
            value={date}
            onChange={(e) => setDate(e.target.value)}
            className="rounded-lg border border-slate-300 px-3 py-2 text-sm"
            aria-label={t(locale, 'salon.appointments.date', 'Date')}
          />
          <button
            type="button"
            onClick={() => setShowForm((v) => !v)}
            className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
          >
            <Plus className="h-4 w-4" aria-hidden="true" />
            {t(locale, 'salon.appointments.new', 'Nouveau rendez-vous')}
          </button>
        </div>

        {showForm ? (
          <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white/80 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.appointments.client', 'Client')}</span>
              <select
                value={form.client_id}
                onChange={(e) => setForm({ ...form, client_id: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                <option value="">—</option>
                {clients.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.full_name} ({c.reference})
                  </option>
                ))}
              </select>
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.appointments.service', 'Prestation')}</span>
              <select
                value={form.service_id}
                onChange={(e) => setForm({ ...form, service_id: e.target.value, slot: '' })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                <option value="">—</option>
                {services.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.name} · {s.duration_minutes} min
                  </option>
                ))}
              </select>
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.appointments.staff', 'Collaborateur')}</span>
              <select
                value={form.staff_id}
                onChange={(e) => setForm({ ...form, staff_id: e.target.value, slot: '' })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                <option value="">{t(locale, 'salon.appointments.anyStaff', 'Peu importe')}</option>
                {staff.map((s) => (
                  <option key={s.id} value={s.id}>
                    {s.display_name}
                  </option>
                ))}
              </select>
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.appointments.slot', 'Créneau')}</span>
              <select
                value={form.slot}
                onChange={(e) => setForm({ ...form, slot: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                <option value="">—</option>
                {slots.map((s) => (
                  <option key={`${s.starts_at}-${s.staff_id}`} value={s.starts_at}>
                    {new Date(s.starts_at).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' })} ·{' '}
                    {staffById.get(s.staff_id)?.display_name ?? `#${s.staff_id}`}
                  </option>
                ))}
              </select>
            </label>
            <div className="sm:col-span-2 lg:col-span-4">
              <button
                type="button"
                disabled={saving || !form.client_id || !form.service_id || !form.slot}
                onClick={() => void submit()}
                className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
              >
                {t(locale, 'salon.common.save', 'Enregistrer')}
              </button>
            </div>
          </div>
        ) : null}

        {loading ? (
          <div className="h-32 animate-pulse rounded-2xl border border-slate-200/60 bg-white/60" />
        ) : appointments.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-slate-300 bg-white/50 p-6 text-sm text-slate-500">
            {t(locale, 'salon.appointments.empty', 'Aucun rendez-vous ce jour.')}
          </p>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/60 bg-white/80 shadow-sm backdrop-blur-xl">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.appointments.time', 'Heure')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.appointments.client', 'Client')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.appointments.service', 'Prestation')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.appointments.staff', 'Collaborateur')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.appointments.status', 'Statut')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.appointments.actions', 'Actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {appointments.map((a) => (
                  <tr key={a.id} className="hover:bg-slate-50/60">
                    <td className="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-600">
                      {new Date(a.starts_at).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' })}
                      {' – '}
                      {new Date(a.ends_at).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' })}
                    </td>
                    <td className="px-4 py-3 font-bold text-slate-900">
                      {clientById.get(a.client_id)?.full_name ?? `#${a.client_id}`}
                    </td>
                    <td className="px-4 py-3 text-slate-600">{serviceById.get(a.service_id)?.name ?? `#${a.service_id}`}</td>
                    <td className="px-4 py-3 text-slate-600">{staffById.get(a.staff_id)?.display_name ?? `#${a.staff_id}`}</td>
                    <td className="px-4 py-3">
                      <span className={`rounded-full px-2 py-0.5 text-xs font-bold ${STATUS_STYLES[a.status]}`}>
                        {t(locale, `salon.appointments.statusValue.${a.status}`, a.status)}
                      </span>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex flex-wrap justify-end gap-1">
                        {a.allowed_transitions.map((next) => (
                          <button
                            key={next}
                            type="button"
                            onClick={() => void advance(a, next)}
                            className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                          >
                            {t(locale, `salon.appointments.action.${next}`, next)}
                          </button>
                        ))}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </ModulePageShell>
  );
}
