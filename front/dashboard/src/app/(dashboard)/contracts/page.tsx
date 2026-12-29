'use client';

import { moduleMessages, pdfBlob, readPage, mergePage } from '@/lib/module-responses';

import { useEffect, useState, useMemo, useCallback } from 'react';
import { motion } from 'framer-motion';
import { apiFetch } from '@/lib/api-client';
import { ModulePageShell } from '@/components/module-page-shell';
import { t } from '@/lib/i18n/locale-catalog';
import { getPreferredLocale } from '@/lib/i18n';
import {
  FileText,
  Search,
  Calendar,
  AlertTriangle,
  CheckCircle2,
  Clock,
  Download,
} from 'lucide-react';

interface Contract {
  id: number;
  employee_id: number;
  employee_name?: string;
  employee?: { first_name?: string; last_name?: string } | null;
  type: string;
  start_date: string;
  end_date: string | null;
  status: string;
  salary: number;
  created_at: string;
}

function employeeName(row: Contract) {
  return row.employee_name?.trim() || [row.employee?.first_name, row.employee?.last_name].filter(Boolean).join(' ') || '#' + row.employee_id;
}

export default function ContractsPage() {
  const locale = getPreferredLocale();
  const [failed, setFailed] = useState(false);
  const [next, setNext] = useState(0);
  const [adding, setAdding] = useState(false);
  const [appendError, setAppendError] = useState(false);
  const messages = moduleMessages[locale];
  const [contracts, setContracts] = useState<Contract[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [statusFilter, setStatusFilter] = useState('all');
  const [downloadError, setDownloadError] = useState<string | null>(null);

  const loadContracts = useCallback(async (page = 1) => {
    if (page === 1) setLoading(true);
    else setAdding(true);
    setAppendError(false);
    try {
      const res = await apiFetch(page === 1 ? '/contracts' : '/contracts?page=' + page);
      const data = await res.json();
      const result = readPage<Contract>(data, page);
      setContracts(prev => page === 1 ? result.rows : mergePage(prev, result.rows));
      setNext(result.next);
      setFailed(false);
    } catch {
      if (page === 1) setFailed(true);
      else setAppendError(true);
    } finally {
      setLoading(false);
      setAdding(false);
    }
  }, []);

  useEffect(() => { loadContracts(); }, [loadContracts]);

  const filtered = useMemo(() =>
    contracts.filter(c => {
      const matchesSearch = employeeName(c).toLowerCase().includes(search.toLowerCase()) || c.type?.toLowerCase().includes(search.toLowerCase());
      const matchesStatus = statusFilter === 'all' || c.status === statusFilter;
      return matchesSearch && matchesStatus;
    }), [contracts, search, statusFilter]);

  const stats = useMemo(() => ({
    active: contracts.filter(c => c.status === 'active').length,
    expiring: contracts.filter(c => {
      if (c.status !== 'active' || !c.end_date) return false;
      const diff = new Date(c.end_date).getTime() - Date.now();
      return diff > 0 && diff < 30 * 24 * 3600 * 1000;
    }).length,
    suspended: contracts.filter(c => c.status === 'suspended').length,
    total: contracts.length,
  }), [contracts]);

  const statusBadge = (status: string) => {
    const styles: Record<string, string> = {
      active: 'bg-emerald-50 text-emerald-700',
      suspended: 'bg-amber-50 text-amber-700',
      terminated: 'bg-red-50 text-red-700',
      draft: 'bg-slate-100 text-slate-600',
    };
    const labels: Record<string, string> = { active: 'Actif', suspended: 'Suspendu', terminated: 'Termine', draft: 'Brouillon' };
    return <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider ${styles[status] || styles.draft}`}>{labels[status] || status}</span>;
  };

  const downloadPdf = async (id: number) => {
    try {
      const res = await apiFetch(`/contracts/${id}/generate-pdf`);
      const blob = await pdfBlob(res);
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `contract-${id}.pdf`;
      a.click();
      URL.revokeObjectURL(url);
    } catch {
      setDownloadError(messages.failed);
    }
  };

  const statCards = [
    { label: 'Actifs', value: stats.active, icon: CheckCircle2, accent: 'text-emerald-700 bg-emerald-50' },
    { label: 'Échéance sous 30 jours', value: stats.expiring, icon: AlertTriangle, accent: 'text-amber-600 bg-amber-50' },
    { label: 'Suspendus', value: stats.suspended, icon: Clock, accent: 'text-red-500 bg-red-50' },
    { label: 'Total', value: stats.total, icon: FileText, accent: 'text-emerald-700 bg-emerald-50' },
  ];

  return (
    <ModulePageShell
      title="Contrats"
      subtitle={moduleMessages[locale].contracts}
      accentClassName="bg-gradient-to-br from-rh-light via-white to-white"
    >
      {failed && <div role="alert">{messages.unavailable} <button onClick={() => void loadContracts()}>{messages.retry}</button></div>}
      {!failed && next > 0 && <p>{messages.partial}</p>}
      {downloadError && (
        <div className="mb-4 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
          <AlertTriangle className="h-4 w-4 shrink-0" />
          <span>{downloadError}</span>
        </div>
      )}
      <section className="grid grid-cols-2 gap-4 sm:grid-cols-4">
        {statCards.map((stat, i) => (
          <motion.div
            key={stat.label}
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: i * 0.05 }}
            className="rounded-2xl border border-app-border bg-white p-5 shadow-sm"
          >
            <div className={`mb-3 inline-flex h-10 w-10 items-center justify-center rounded-xl ${stat.accent}`}>
              <stat.icon className="h-5 w-5" />
            </div>
            <p className="text-2xl font-black text-slate-950">{failed || loading ? '—' : stat.value}</p>
            <p className="text-xs font-bold uppercase tracking-widest text-slate-500">{stat.label}</p>
          </motion.div>
        ))}
      </section>

      <div className="flex flex-col gap-3 sm:flex-row">
        <div className="relative flex-1">
          <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-500" />
          {/* #4574 : placeholder localisé */}
          <input
            type="text"
            placeholder={t(locale, 'contracts.searchPlaceholder')}
            value={search}
            onChange={e => setSearch(e.target.value)}
            className="w-full rounded-xl border border-app-border bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500"
          />
        </div>
        <select
          value={statusFilter}
          onChange={e => setStatusFilter(e.target.value)}
          className="rounded-xl border border-app-border bg-white px-3 py-2.5 text-sm font-medium text-slate-700"
        >
          <option value="all">{t(locale, 'contracts.allStatuses')}</option>
          <option value="active">Actif</option>
          <option value="suspended">Suspendu</option>
          <option value="terminated">Termine</option>
        </select>
      </div>

      <section className="overflow-hidden rounded-3xl border border-app-border bg-white shadow-sm">
        <div className="border-b border-app-border px-6 py-4">
          <h2 className="text-sm font-bold uppercase tracking-wider text-slate-800">Contrats</h2>
        </div>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-app-border bg-transparent/50">
                <th scope="col" className="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Employe</th>
                <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Type</th>
                <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Debut</th>
                <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Fin</th>
                <th scope="col" className="px-4 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-500">Statut</th>
                <th scope="col" className="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-app-border">
              {loading ? (
                <tr><td colSpan={6} className="px-6 py-10 text-center text-sm text-slate-500">Chargement des contrats...</td></tr>
              ) : failed ? null : filtered.length === 0 ? (
                <tr><td colSpan={6} className="px-6 py-10 text-center text-sm text-slate-500">Aucun contrat trouvé.</td></tr>
              ) : filtered.map(c => (
                <tr key={c.id} className="transition-colors hover:bg-transparent/60">
                  <td className="px-6 py-4 font-bold text-slate-950">{employeeName(c)}</td>
                  <td className="px-4 py-4 text-xs font-bold uppercase tracking-wider text-slate-500">{c.type}</td>
                  <td className="px-4 py-4 text-slate-600">
                    <span className="inline-flex items-center gap-1"><Calendar className="h-3 w-3 text-slate-500" />{c.start_date}</span>
                  </td>
                  <td className="px-4 py-4 text-slate-600">{c.end_date || 'Indéfini'}</td>
                  <td className="px-4 py-4 text-center">{statusBadge(c.status)}</td>
                  <td className="px-6 py-4 text-right">
                    <button onClick={() => downloadPdf(c.id)} className="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-emerald-700" title="Télécharger le PDF">
                      <Download className="h-4 w-4" />
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>
      {appendError && <p role="alert">{messages.unavailable}</p>}
      {next > 0 && <button type="button" className="rounded-xl border px-4 py-2" disabled={adding}
        onClick={() => void loadContracts(next)}>{adding ? messages.loading : appendError ? messages.retry : messages.more}</button>}
    </ModulePageShell>
  );
}

