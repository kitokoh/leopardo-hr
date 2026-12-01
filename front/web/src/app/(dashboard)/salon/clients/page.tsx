'use client';

/**
 * Registre clients du salon (SALON-001).
 *
 * Recherche par nom (LIKE serveur) ou par contact exact (empreinte HMAC côté
 * serveur — les coordonnées sont chiffrées au repos, donc non interrogeables
 * en SQL). Archivage logique uniquement.
 */
import { useCallback, useEffect, useState } from 'react';
import { Plus, Users } from 'lucide-react';
import { ModulePageShell } from '@/components/module-page-shell';
import { archiveClient, createClient, listClients, type SalonClient } from '@/lib/salon-api';
import { getPreferredLocale } from '@/lib/i18n';
import { t } from '@/lib/i18n/locale-catalog';

export default function SalonClientsPage() {
  const locale = getPreferredLocale();
  const [clients, setClients] = useState<SalonClient[]>([]);
  const [total, setTotal] = useState(0);
  const [q, setQ] = useState('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({ full_name: '', phone: '', email: '', notes: '' });
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      const page = await listClients({ q: q || undefined, per_page: 50 });
      setClients(page.data);
      setTotal(page.meta?.total ?? page.data.length);
    } catch {
      setError(t(locale, 'salon.common.loadError', 'Impossible de charger les données du salon.'));
    } finally {
      setLoading(false);
    }
  }, [q, locale]);

  useEffect(() => {
    void load();
  }, [load]);

  async function submit() {
    if (!form.full_name.trim() || (!form.phone.trim() && !form.email.trim())) return;
    setSaving(true);
    setError('');
    try {
      await createClient({
        full_name: form.full_name.trim(),
        phone: form.phone.trim() || undefined,
        email: form.email.trim() || undefined,
        notes: form.notes.trim() || undefined,
      });
      setForm({ full_name: '', phone: '', email: '', notes: '' });
      setShowForm(false);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    } finally {
      setSaving(false);
    }
  }

  async function archive(client: SalonClient) {
    try {
      await archiveClient(client.id);
      await load();
    } catch (err) {
      setError(err instanceof Error ? err.message : t(locale, 'salon.common.saveError', 'Enregistrement impossible.'));
    }
  }

  return (
    <ModulePageShell
      icon={Users}
      title={t(locale, 'salon.clients.title', 'Clients')}
      description={t(locale, 'salon.clients.subtitle', 'Fiches clients, coordonnées et historique de visites.')}
    >
      <div className="space-y-5">
        {error ? <p className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">{error}</p> : null}

        <div className="flex flex-wrap items-center gap-3">
          <input
            type="search"
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder={t(locale, 'salon.clients.search', 'Rechercher un client…')}
            className="w-full max-w-xs rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <button
            type="button"
            onClick={() => setShowForm((v) => !v)}
            className="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
          >
            <Plus className="h-4 w-4" aria-hidden="true" />
            {t(locale, 'salon.clients.new', 'Nouveau client')}
          </button>
          <span className="text-sm text-slate-500">
            {total.toLocaleString(locale)} {t(locale, 'salon.clients.count', 'fiche(s)')}
          </span>
        </div>

        {showForm ? (
          <div className="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white/80 p-4 sm:grid-cols-2">
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.clients.fullName', 'Nom complet')}</span>
              <input
                value={form.full_name}
                onChange={(e) => setForm({ ...form, full_name: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.clients.phone', 'Téléphone')}</span>
              <input
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.clients.email', 'E-mail')}</span>
              <input
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <label className="text-sm">
              <span className="mb-1 block font-semibold text-slate-700">{t(locale, 'salon.clients.notes', 'Notes')}</span>
              <input
                value={form.notes}
                onChange={(e) => setForm({ ...form, notes: e.target.value })}
                className="w-full rounded-lg border border-slate-300 px-3 py-2"
              />
            </label>
            <p className="text-xs text-slate-500 sm:col-span-2">
              {t(locale, 'salon.clients.contactHint', 'Un téléphone ou un e-mail est nécessaire pour joindre le client.')}
            </p>
            <div className="sm:col-span-2">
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
        ) : clients.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-slate-300 bg-white/50 p-6 text-sm text-slate-500">
            {t(locale, 'salon.clients.empty', 'Aucun client enregistré.')}
          </p>
        ) : (
          <div className="overflow-x-auto rounded-2xl border border-slate-200/60 bg-white/80 shadow-sm backdrop-blur-xl">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.reference', 'Référence')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.fullName', 'Nom complet')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.phone', 'Téléphone')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.email', 'E-mail')}</th>
                  <th scope="col" className="px-4 py-3 text-left font-semibold text-slate-700">{t(locale, 'salon.clients.status', 'Statut')}</th>
                  <th scope="col" className="px-4 py-3 text-right font-semibold text-slate-700">{t(locale, 'salon.appointments.actions', 'Actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {clients.map((c) => (
                  <tr key={c.id} className="hover:bg-slate-50/60">
                    <td className="px-4 py-3 font-mono text-xs font-bold text-slate-500">{c.reference}</td>
                    <td className="px-4 py-3 font-bold text-slate-900">{c.full_name}</td>
                    <td className="px-4 py-3 text-slate-600">{c.phone ?? '—'}</td>
                    <td className="px-4 py-3 text-slate-600">{c.email ?? '—'}</td>
                    <td className="px-4 py-3 text-slate-600">
                      {t(locale, `salon.clients.statusValue.${c.status}`, c.status)}
                    </td>
                    <td className="px-4 py-3 text-right">
                      {c.status === 'active' ? (
                        <button
                          type="button"
                          onClick={() => void archive(c)}
                          className="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                        >
                          {t(locale, 'salon.clients.archive', 'Archiver')}
                        </button>
                      ) : null}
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
