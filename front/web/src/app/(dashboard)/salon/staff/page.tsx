'use client';

/**
 * Équipe du salon (SALON-001).
 *
 * Un collaborateur peut être rattaché à un compte employé (`employee_id`) :
 * c'est ce lien qui lui donne accès à SON agenda. Sans lien, il reste
 * planifiable mais n'a aucun accès applicatif.
 */
import { useCallback, useEffect, useState } from 'react';
import { Contact, Plus } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { createStaff, deleteStaff, listStaff, updateStaff, type SalonStaff, type StaffRole } from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

const ROLES: StaffRole[] = ['manager', 'stylist', 'esthetician', 'assistant'];

const EMPTY = { display_name: '', role: 'stylist' as StaffRole, phone: '', employee_id: '' };

export default function SalonStaffPage() {
  const locale = getPreferredLocale();
  const [staff, setStaff] = useState<SalonStaff[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState(EMPTY);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setStaff(await listStaff());
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    void load();
  }, [load]);

  async function submit() {
    if (!form.display_name.trim()) return;
    setSaving(true);
    setError('');
    try {
      await createStaff({
        display_name: form.display_name.trim(),
        role: form.role,
        phone: form.phone.trim() || undefined,
        employee_id: form.employee_id ? Number(form.employee_id) : null,
      });
      setForm(EMPTY);
      setShowForm(false);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    } finally {
      setSaving(false);
    }
  }

  async function toggle(member: SalonStaff) {
    try {
      await updateStaff(member.id, { active: !member.active });
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  async function remove(member: SalonStaff) {
    try {
      await deleteStaff(member.id);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  return (
    <ModulePageShell
      icon={Contact}
      title={t(locale, 'salon.staff.title', 'Équipe')}
      description={t(locale, 'salon.staff.subtitle', 'Coiffeurs, esthéticiennes, accueil et rattachement aux comptes.')}
    >
      <div className="space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}

        <button
          type="button"
          onClick={() => setShowForm((v) => !v)}
          className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
        >
          <Plus className="h-4 w-4" aria-hidden="true" />
          {t(locale, 'salon.staff.new', 'Nouveau collaborateur')}
        </button>

        {showForm ? (
          <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white/80 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.staff.displayName', 'Nom affiché')}</span>
              <input
                value={form.display_name}
                onChange={(e) => setForm({ ...form, display_name: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.staff.role', 'Rôle')}</span>
              <select
                value={form.role}
                onChange={(e) => setForm({ ...form, role: e.target.value as StaffRole })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                {ROLES.map((r) => (
                  <option key={r} value={r}>
                    {t(locale, `salon.staff.roleValue.${r}`, r)}
                  </option>
                ))}
              </select>
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.staff.phone', 'Téléphone')}</span>
              <input
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.staff.employeeId', 'Compte employé (ID)')}</span>
              <input
                value={form.employee_id}
                onChange={(e) => setForm({ ...form, employee_id: e.target.value })}
                inputMode="numeric"
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <p className="text-xs text-slate-500 sm:col-span-2 lg:col-span-4">
              {t(locale, 'salon.staff.employeeHint', 'Rattacher un compte employé donne accès à son agenda personnel. Facultatif.')}
            </p>
            <div className="sm:col-span-2 lg:col-span-4">
              <button
                type="button"
                disabled={saving}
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
        ) : staff.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-slate-300 bg-white/50 p-6 text-sm text-slate-500">
            {t(locale, 'salon.staff.empty', 'Aucun collaborateur. Ajoutez l’équipe pour ouvrir l’agenda.')}
          </p>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/60 bg-white/80 shadow-sm backdrop-blur-xl">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.staff.displayName', 'Nom')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.staff.role', 'Rôle')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.staff.phone', 'Téléphone')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.staff.account', 'Compte')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.status', 'Statut')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.appointments.actions', 'Actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {staff.map((m) => (
                  <tr key={m.id} className="hover:bg-slate-50/60">
                    <td className="px-4 py-3 font-bold text-slate-900">{m.display_name}</td>
                    <td className="px-4 py-3 text-slate-600">{t(locale, `salon.staff.roleValue.${m.role}`, m.role)}</td>
                    <td className="px-4 py-3 text-slate-600">{m.phone ?? '—'}</td>
                    <td className="px-4 py-3 text-slate-600">{m.employee_id ? `#${m.employee_id}` : '—'}</td>
                    <td className="px-4 py-3 text-slate-600">
                      {m.active ? t(locale, 'salon.services.active', 'Actif') : t(locale, 'salon.services.inactive', 'Inactif')}
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex justify-end gap-1">
                        <button
                          type="button"
                          onClick={() => void toggle(m)}
                          className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                          {m.active ? t(locale, 'salon.services.deactivate', 'Désactiver') : t(locale, 'salon.services.activate', 'Activer')}
                        </button>
                        <button
                          type="button"
                          onClick={() => void remove(m)}
                          className="rounded-md border border-red-200 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-50"
                        >
                          {t(locale, 'salon.common.delete', 'Supprimer')}
                        </button>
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
