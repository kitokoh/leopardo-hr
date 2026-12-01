'use client';

/**
 * Prestations & tarifs du salon (SALON-001).
 *
 * La durée et le battement déterminent le créneau bloqué dans l'agenda :
 * `blocked_minutes = duration + buffer`. Une prestation déjà planifiée ne se
 * supprime pas (422 SALON_RESOURCE_IN_USE) — elle se désactive.
 */
import { useCallback, useEffect, useState } from 'react';
import { Plus, Sparkles } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import {
  createService,
  deleteService,
  listServices,
  updateService,
  type SalonService,
  type ServiceCategory,
} from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

const CATEGORIES: ServiceCategory[] = ['hair', 'beauty', 'care', 'other'];

const EMPTY = {
  code: '',
  name: '',
  category: 'hair' as ServiceCategory,
  duration_minutes: 30,
  buffer_minutes: 0,
  price: 0,
  description: '',
};

export default function SalonServicesPage() {
  const locale = getPreferredLocale();
  const [services, setServices] = useState<SalonService[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState(EMPTY);
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      setServices(await listServices());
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
    if (!form.code.trim() || !form.name.trim()) return;
    setSaving(true);
    setError('');
    try {
      await createService({
        code: form.code.trim().toUpperCase(),
        name: form.name.trim(),
        category: form.category,
        duration_minutes: Number(form.duration_minutes),
        buffer_minutes: Number(form.buffer_minutes),
        price: Number(form.price),
        description: form.description.trim() || undefined,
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

  async function toggle(service: SalonService) {
    try {
      await updateService(service.id, { active: !service.active });
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  async function remove(service: SalonService) {
    try {
      await deleteService(service.id);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  return (
    <ModulePageShell
      icon={Sparkles}
      title={t(locale, 'salon.services.title', 'Prestations & tarifs')}
      description={t(locale, 'salon.services.subtitle', 'Coupes, colorations, soins : durée, battement et prix.')}
    >
      <div className="space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}

        <button
          type="button"
          onClick={() => setShowForm((v) => !v)}
          className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
        >
          <Plus className="h-4 w-4" aria-hidden="true" />
          {t(locale, 'salon.services.new', 'Nouvelle prestation')}
        </button>

        {showForm ? (
          <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white/80 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.code', 'Code')}</span>
              <input
                value={form.code}
                onChange={(e) => setForm({ ...form, code: e.target.value })}
                placeholder="COUPE_F"
                className="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono uppercase"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.name', 'Nom')}</span>
              <input
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.category', 'Catégorie')}</span>
              <select
                value={form.category}
                onChange={(e) => setForm({ ...form, category: e.target.value as ServiceCategory })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              >
                {CATEGORIES.map((c) => (
                  <option key={c} value={c}>
                    {t(locale, `salon.services.categoryValue.${c}`, c)}
                  </option>
                ))}
              </select>
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.duration', 'Durée (min)')}</span>
              <input
                type="number"
                min={5}
                value={form.duration_minutes}
                onChange={(e) => setForm({ ...form, duration_minutes: Number(e.target.value) })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.buffer', 'Battement (min)')}</span>
              <input
                type="number"
                min={0}
                value={form.buffer_minutes}
                onChange={(e) => setForm({ ...form, buffer_minutes: Number(e.target.value) })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.services.price', 'Prix')}</span>
              <input
                type="number"
                min={0}
                step="0.01"
                value={form.price}
                onChange={(e) => setForm({ ...form, price: Number(e.target.value) })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <div className="sm:col-span-2 lg:col-span-3">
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
        ) : services.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-slate-300 bg-white/50 p-6 text-sm text-slate-500">
            {t(locale, 'salon.services.empty', 'Aucune prestation. Ajoutez votre première prestation pour ouvrir l’agenda.')}
          </p>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/60 bg-white/80 shadow-sm backdrop-blur-xl">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.services.code', 'Code')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.services.name', 'Nom')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.services.category', 'Catégorie')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.services.duration', 'Durée')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.services.price', 'Prix')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.status', 'Statut')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.appointments.actions', 'Actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {services.map((s) => (
                  <tr key={s.id} className="hover:bg-slate-50/60">
                    <td className="px-4 py-3 font-mono text-xs font-bold text-slate-500">{s.code}</td>
                    <td className="px-4 py-3 font-bold text-slate-900">{s.name}</td>
                    <td className="px-4 py-3 text-slate-600">{t(locale, `salon.services.categoryValue.${s.category}`, s.category)}</td>
                    <td className="px-4 py-3 text-right text-slate-600">{s.blocked_minutes} min</td>
                    <td className="px-4 py-3 text-right font-bold text-slate-900">
                      {Number(s.price).toLocaleString(locale, { minimumFractionDigits: 2 })} {s.currency}
                    </td>
                    <td className="px-4 py-3 text-slate-600">
                      {s.active ? t(locale, 'salon.services.active', 'Active') : t(locale, 'salon.services.inactive', 'Inactive')}
                    </td>
                    <td className="px-4 py-3 text-right">
                      <div className="flex justify-end gap-1">
                        <button
                          type="button"
                          onClick={() => void toggle(s)}
                          className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                          {s.active ? t(locale, 'salon.services.deactivate', 'Désactiver') : t(locale, 'salon.services.activate', 'Activer')}
                        </button>
                        <button
                          type="button"
                          onClick={() => void remove(s)}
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
