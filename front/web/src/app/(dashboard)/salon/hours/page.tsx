'use client';

/**
 * Horaires & disponibilités du salon (SALON-001).
 *
 * Deux niveaux : horaires du SALON (par défaut) et dérogations par
 * collaborateur (temps partiel, jour de repos). Une dérogation prime sur
 * l'horaire du salon pour le calcul des créneaux.
 *
 * Aucune ligne pour un jour = salon fermé ce jour-là (fail-closed : on
 * n'invente pas d'ouverture).
 */
import { useCallback, useEffect, useState } from 'react';
import { Clock } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { listOpeningHours, listStaff, saveOpeningHour, type SalonOpeningHour, type SalonStaff } from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

const WEEKDAYS = [0, 1, 2, 3, 4, 5, 6];

export default function SalonHoursPage() {
  const locale = getPreferredLocale();
  const [hours, setHours] = useState<SalonOpeningHour[]>([]);
  const [staff, setStaff] = useState<SalonStaff[]>([]);
  const [staffFilter, setStaffFilter] = useState<string>('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [savingWeekday, setSavingWeekday] = useState<number | null>(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const [h, team] = await Promise.all([
        listOpeningHours(staffFilter ? { staff_id: Number(staffFilter) } : { salon_only: true }),
        listStaff({ active_only: true }),
      ]);
      setHours(h);
      setStaff(team);
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [staffFilter, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  function hourFor(weekday: number): SalonOpeningHour | undefined {
    return hours.find((h) => h.weekday === weekday);
  }

  async function save(weekday: number, isClosed: boolean, opensAt: string, closesAt: string) {
    setSavingWeekday(weekday);
    setError('');
    try {
      await saveOpeningHour({
        weekday,
        staff_id: staffFilter ? Number(staffFilter) : null,
        is_closed: isClosed,
        opens_at: isClosed ? null : opensAt,
        closes_at: isClosed ? null : closesAt,
      });
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    } finally {
      setSavingWeekday(null);
    }
  }

  return (
    <ModulePageShell
      icon={Clock}
      title={t(locale, 'salon.hours.title', 'Horaires')}
      description={t(locale, 'salon.hours.subtitle', 'Ouverture du salon et disponibilités par collaborateur.')}
    >
      <div className="space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}

        <label className="block max-w-sm text-sm">
          <span className="mb-1 block font-semibold text-slate-700">
            {t(locale, 'salon.hours.scope', 'Horaires de')}
          </span>
          <select
            value={staffFilter}
            onChange={(e) => setStaffFilter(e.target.value)}
            className="w-full rounded-lg border border-slate-300 px-3 py-2"
          >
            <option value="">{t(locale, 'salon.hours.salon', 'Le salon (par défaut)')}</option>
            {staff.map((s) => (
              <option key={s.id} value={s.id}>
                {s.display_name}
              </option>
            ))}
          </select>
        </label>

        {loading ? (
          <div className="h-32 animate-pulse rounded-2xl border border-slate-200/60 bg-white/60" />
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/60 bg-white/80 shadow-sm backdrop-blur-xl">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.hours.day', 'Jour')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.hours.status', 'Ouverture')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.hours.opens', 'Ouvre')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.hours.closes', 'Ferme')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.appointments.actions', 'Actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {WEEKDAYS.map((weekday) => {
                  const row = hourFor(weekday);
                  const closed = row?.is_closed ?? true;
                  return (
                    <tr key={weekday} className="hover:bg-slate-50/60">
                      <td className="px-4 py-3 font-bold text-slate-900">
                        {t(locale, `salon.hours.weekday.${weekday}`, `Jour ${weekday}`)}
                      </td>
                      <td className="px-4 py-3 text-slate-600">
                        {closed
                          ? t(locale, 'salon.hours.closed', 'Fermé')
                          : t(locale, 'salon.hours.open', 'Ouvert')}
                      </td>
                      <td className="px-4 py-3">
                        <input
                          type="time"
                          defaultValue={row?.opens_at ?? '09:00'}
                          id={`opens-${weekday}`}
                          disabled={closed}
                          className="rounded-lg border border-slate-300 px-2 py-1 disabled:bg-slate-100"
                        />
                      </td>
                      <td className="px-4 py-3">
                        <input
                          type="time"
                          defaultValue={row?.closes_at ?? '19:00'}
                          id={`closes-${weekday}`}
                          disabled={closed}
                          className="rounded-lg border border-slate-300 px-2 py-1 disabled:bg-slate-100"
                        />
                      </td>
                      <td className="px-4 py-3 text-right">
                        <div className="flex justify-end gap-1">
                          <button
                            type="button"
                            disabled={savingWeekday === weekday}
                            onClick={() => {
                              const opens = (document.getElementById(`opens-${weekday}`) as HTMLInputElement | null)?.value ?? '09:00';
                              const closes = (document.getElementById(`closes-${weekday}`) as HTMLInputElement | null)?.value ?? '19:00';
                              void save(weekday, false, opens, closes);
                            }}
                            className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50"
                          >
                            {t(locale, 'salon.hours.setOpen', 'Ouvrir')}
                          </button>
                          <button
                            type="button"
                            disabled={savingWeekday === weekday}
                            onClick={() => void save(weekday, true, '09:00', '19:00')}
                            className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100 disabled:opacity-50"
                          >
                            {t(locale, 'salon.hours.setClosed', 'Fermer')}
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        <p className="text-xs text-slate-500">
          {t(
            locale,
            'salon.hours.hint',
            'Un jour sans horaire est un jour fermé. Une dérogation de collaborateur prime sur l’horaire du salon.',
          )}
        </p>
      </div>
    </ModulePageShell>
  );
}
