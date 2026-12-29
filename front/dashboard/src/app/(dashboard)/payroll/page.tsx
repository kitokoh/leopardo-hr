'use client';

import { moduleMessages, pdfBlob, requireRows } from '@/lib/module-responses';

import { useEffect, useState, useMemo, useCallback, useSyncExternalStore } from 'react';
import { motion } from 'framer-motion';
import { ApiError, apiFetch } from '@/lib/api-client';
import { ModulePageShell } from '@/components/module-page-shell';
import ComplianceBadge, { type ComplianceBlock } from '@/components/payroll/ComplianceBadge';
import { Button } from '@/components/ui/Button';
import { getCopy, getPreferredLocale, getStoredUser, toIntlLocale, type AppLocale } from '@/lib/i18n';
import { PaySlipDetailModal, type PaySlipDetail } from './_components/PaySlipDetailModal';
import {
  DollarSign,
  Download,
  FileText,
  Calendar,
  Search,
  ChevronLeft,
  ChevronRight,
  Eye,
} from 'lucide-react';

const emptySubscribe = () => () => {};

interface PaySlip {
  id: number;
  employee_id: number;
  employee_name?: string | null;
  period?: string | null;
  country_code?: string | null;
  compliance?: ComplianceBlock | null;
  currency?: string | null;
  gross_salary: number;
  net_salary: number;
  status: string;
  created_at: string;
}

interface PayrollRun {
  id: number;
  period?: string;
  period_start?: string;
  period_end?: string;
  status: string;
  country_code?: string | null;
  total_gross: number;
  total_net: number;
  employee_count: number;
  created_at: string;
}

interface CountryCompliance {
  level: string;
  warning?: string | null;
}

export default function PayrollPage() {
  const locale = useSyncExternalStore<AppLocale>(emptySubscribe, getPreferredLocale, () => 'fr');
  const labels = getCopy(locale).payrollPage;
  const [payslips, setPayslips] = useState<PaySlip[]>([]);
  const [runs, setRuns] = useState<PayrollRun[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [currentPage, setCurrentPage] = useState(1);
  const [tab, setTab] = useState<'slips' | 'runs'>('slips');
  const itemsPerPage = 10;

  // #5017 (FLOW 6 / EXIG-37) — workflow de clôture : préparer → calculer →
  // valider RH → verrouiller (comptable).
  const [actingRun, setActingRun] = useState<number | null>(null);
  const [runFeedback, setRunFeedback] = useState<{ kind: 'success' | 'error'; text: string } | null>(null);
  const [confirmAction, setConfirmAction] = useState<{ run: PayrollRun; action: 'lock' | 'unlock' | 'validate' } | null>(null);
  const [countryCompliance, setCountryCompliance] = useState<Record<string, CountryCompliance>>({});

  const user = getStoredUser();
  const canApprove = user?.role === 'manager' && ['principal', 'comptable'].includes(user.manager_role ?? '');
  const [unlockReason, setUnlockReason] = useState('');
  const [nextPage, setNextPage] = useState({ slips: 0, runs: 0 });
  const [adding, setAdding] = useState(false);
  const [moreFailed, setMoreFailed] = useState(false);
  const periodLabel = (run: PayrollRun) => run.period ?? ([run.period_start, run.period_end].filter(Boolean).join(' – ') || '—');
  const [slipsFailed, setSlipsFailed] = useState(false);
  const [runsFailed, setRunsFailed] = useState(false);
  const [countriesFailed, setCountriesFailed] = useState(false);
  const [downloadFailed, setDownloadFailed] = useState(false);
  const messages = moduleMessages[locale];
  const runAction = async (run: PayrollRun, action: 'calculate' | 'validate' | 'lock' | 'unlock', confirmed = false) => {
    if (action !== 'calculate' && !canApprove) return;
    if (action === 'unlock' && !unlockReason.trim()) return;
    setActingRun(run.id);
    setRunFeedback(null);
    try {
      const body = action === 'unlock'
        ? JSON.stringify({ reason: unlockReason.trim() })
        : action === 'validate' && confirmed && isPlaceholderRun(run)
          ? JSON.stringify({ confirm_placeholder: true })
          : undefined;
      await apiFetch(`/payroll-runs/${run.id}/${action}`, {
        method: 'POST',
        ...(body ? { body } : {}),
      });
      setConfirmAction(null);
      setUnlockReason('');
      await loadData();
    } catch (err) {
      const msg = err instanceof ApiError ? err.message : labels.runActionError;
      setRunFeedback({ kind: 'error', text: msg });
    } finally {
      setActingRun(null);
    }
  };

  const runStatusLabel = (status: string) => {
    switch (status) {
      case 'draft':
      case 'calculating':
      case 'processing':
        return labels.runDraft;
      case 'calculated':
        return labels.runCalculated;
      case 'validated':
        return labels.runValidated;
      case 'locked':
        return labels.runLocked;
      case 'paid':
      case 'completed':
        return labels.statusCompleted;
      default:
        return status;
    }
  };

  const runStatusTone = (status: string) => {
    if (status === 'locked' || status === 'paid' || status === 'completed') {
      return 'bg-emerald-50 text-emerald-700';
    }
    if (status === 'validated' || status === 'calculated') {
      return 'bg-sky-50 text-sky-700';
    }
    return 'bg-amber-50 text-amber-700';
  };

  const runCompliance = (run: PayrollRun): CountryCompliance | null =>
    run.country_code ? (countryCompliance[run.country_code] ?? null) : null;

  const isPlaceholderRun = (run: PayrollRun): boolean =>
    runCompliance(run)?.level === 'placeholder';

  const handleValidateClick = (run: PayrollRun) => {
    if (isPlaceholderRun(run)) {
      // Issue #5623 — barèmes placeholder : confirmation explicite requise.
      setConfirmAction({ run, action: 'validate' });
      return;
    }
    void runAction(run, 'validate');
  };

  const loadMore = async () => {
    const page = nextPage[tab];
    if (!page || adding || loading || actingRun !== null) return;
    setAdding(true);
    setMoreFailed(false);
    try {
      const path = tab === 'slips' ? '/pay-slips' : '/payroll-runs';
      const response = await apiFetch(path + '?page=' + page, { _cacheBust: true });
      const body = await response.json();
      if (body.meta?.current_page !== page) throw new Error('Unexpected page');
      const rows = requireRows<PayrollRun | PaySlip>(body.data);
      if (tab === 'slips') {
        const ids = new Set(payslips.map(item => item.id));
        setPayslips([...payslips, ...(rows as PaySlip[]).filter(item => !ids.has(item.id))]);
      } else {
        const ids = new Set(runs.map(item => item.id));
        setRuns([...runs, ...(rows as PayrollRun[]).filter(item => !ids.has(item.id))]);
      }
      setNextPage(prev => ({ ...prev, [tab]: body.meta.last_page > page ? page + 1 : 0 }));
    } catch {
      setMoreFailed(true);
    } finally {
      setAdding(false);
    }
  };

  const loadData = useCallback(async () => {
    setLoading(true);
    try {
      const collection = async <T,>(path: string) => {
        const response = await apiFetch(path, { _cacheBust: true });
        const body = await response.json();
        return { rows: requireRows<T>(body.data), next: body.meta?.last_page > 1 ? 2 : 0 };
      };
      const [slips, periods, countries] = await Promise.allSettled([
        collection<PaySlip>('/pay-slips'),
        collection<PayrollRun>('/payroll-runs'),
        collection<{ country?: string; compliance?: CountryCompliance }>('/supported-countries'),
      ]);
      setSlipsFailed(slips.status === 'rejected');
      setRunsFailed(periods.status === 'rejected');
      setCountriesFailed(countries.status === 'rejected');
      setNextPage({
        slips: slips.status === 'fulfilled' ? slips.value.next : 0,
        runs: periods.status === 'fulfilled' ? periods.value.next : 0,
      });
      setMoreFailed(false);
      setCurrentPage(1);
      setPayslips(slips.status === 'fulfilled' ? slips.value.rows : []);
      setRuns(periods.status === 'fulfilled' ? periods.value.rows : []);
      // Issue #5623 — carte pays → niveau de confiance des barèmes (placeholder/pilot/...).
      const complianceMap: Record<string, CountryCompliance> = {};
      for (const c of countries.status === 'fulfilled' ? countries.value.rows : []) {
        if (c.country && c.compliance?.level) {
          complianceMap[c.country] = c.compliance;
        }
      }
      setCountryCompliance(complianceMap);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { loadData(); }, [loadData]);

  const filtered = useMemo(() =>
    payslips.filter(p => !search ||
      p.employee_name?.toLowerCase().includes(search.toLowerCase()) ||
      p.period?.includes(search)
    ), [payslips, search]);

  const totalPages = Math.ceil(filtered.length / itemsPerPage);
  const paginated = filtered.slice((currentPage - 1) * itemsPerPage, currentPage * itemsPerPage);

  const companyCurrency = user?.company?.currency;
  const formatCurrency = (val: number, code = companyCurrency) => {
    if (val == null || !Number.isFinite(Number(val))) return '—';
    const currency = code?.trim().toUpperCase();
    const options: Intl.NumberFormatOptions = currency && /^[A-Z]{3}$/.test(currency)
      ? { style: 'currency', currency, currencyDisplay: 'code' }
      : { maximumFractionDigits: 3 };
    return new Intl.NumberFormat(toIntlLocale(locale), options).format(Number(val));
  };

  const downloadPdf = async (id: number) => {
    try {
      setDownloadFailed(false);
      const res = await apiFetch(`/pay-slips/${id}/pdf`);
      const blob = await pdfBlob(res);
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `payslip-${id}.pdf`;
      a.click();
      URL.revokeObjectURL(url);
    } catch {
      setDownloadFailed(true);
    }
  };

  const [detailSlip, setDetailSlip] = useState<PaySlipDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [detailError, setDetailError] = useState(false);

  const closeDetail = useCallback(() => {
    setDetailSlip(null);
    setDetailLoading(false);
    setDetailError(false);
  }, []);

  const openDetail = useCallback(async (slip: PaySlip) => {
    // #2491 : PaySlip -> PaySlipDetail minimal pour l'affichage immédiat
    // (le payload complet arrive ensuite via /pay-slips/{id}).
    setDetailSlip({
      id: slip.id,
      employee_id: slip.employee_id,
      employee_name: slip.employee_name ?? undefined,
      period: slip.period ?? undefined,
      currency: slip.currency ?? undefined,
      gross_salary: slip.gross_salary,
      net_salary: slip.net_salary,
      status: slip.status,
      created_at: slip.created_at,
    });
    setDetailLoading(true);
    setDetailError(false);
    try {
      const res = await apiFetch(`/pay-slips/${slip.id}`);
      const payload = await res.json() as { data?: PaySlipDetail };
      if (payload?.data) {
        // Ne rouvre pas le modal si l'utilisateur l'a ferme pendant le chargement.
        setDetailSlip((current) => (current?.id === slip.id ? payload.data ?? current : current));
      }
    } catch {
      // Repli sur les donnees de la ligne deja chargees.
      setDetailError(true);
    } finally {
      setDetailLoading(false);
    }
  }, []);

  const statCards = [
    { label: labels.statTotalGross, value: formatCurrency(runs.reduce((s, r) => s + Number(r.total_gross ?? 0), 0)), icon: DollarSign, accent: 'text-emerald-700 bg-emerald-50' },
    { label: labels.statTotalNet, value: formatCurrency(runs.reduce((s, r) => s + Number(r.total_net ?? 0), 0)), icon: FileText, accent: 'text-finance-dark bg-finance-light' },
    { label: labels.statPayslips, value: String(payslips.length), icon: Calendar, accent: 'text-ia-dark bg-ia-light' },
  ];

  return (
    <ModulePageShell
      title={labels.title}
      subtitle={moduleMessages[locale].payroll}
      accentClassName="bg-gradient-to-br from-finance-light via-white to-white"
    >
      {!loading && (slipsFailed || runsFailed || countriesFailed) && (
        <div role="alert" className="rounded-xl bg-amber-50 p-4 text-amber-900">
          {messages.unavailable} <button className="underline" disabled={adding || actingRun !== null} onClick={() => void loadData()}>{messages.retry}</button>
        </div>
      )}
      {downloadFailed && <p role="alert">{messages.failed}</p>}
      {!loading && (nextPage.slips > 0 || nextPage.runs > 0) && <p className="text-sm">{messages.partial}</p>}
      <section className="grid grid-cols-1 gap-4 sm:grid-cols-3">
        {statCards.map((stat, i) => (
          <motion.div
            key={stat.label}
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: i * 0.05 }}
            className="rounded-2xl border border-app-border bg-white p-5 shadow-sm"
          >
            <div className="flex items-center justify-between">
              <div>
                <p className="text-xs font-bold uppercase tracking-widest text-slate-500">{stat.label}</p>
                <p className="mt-2 text-2xl font-black text-slate-950">{loading || (stat.label === labels.statPayslips ? slipsFailed : runsFailed) ? '—' : stat.value}</p>
              </div>
              <div className={`flex h-11 w-11 items-center justify-center rounded-xl ${stat.accent}`}>
                <stat.icon className="h-5 w-5" />
              </div>
            </div>
          </motion.div>
        ))}
      </section>

      <div className="flex gap-2 border-b border-app-border">
        <button
          onClick={() => setTab('slips')}
          className={`px-4 py-2.5 text-sm font-bold uppercase tracking-wide border-b-2 transition-colors ${tab === 'slips' ? 'border-emerald-500 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-700'}`}
        >
          {labels.tabSlips}
        </button>
        <button
          onClick={() => setTab('runs')}
          className={`px-4 py-2.5 text-sm font-bold uppercase tracking-wide border-b-2 transition-colors ${tab === 'runs' ? 'border-emerald-500 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-700'}`}
        >
          {labels.tabRuns}
        </button>
      </div>

      {tab === 'slips' && (
        <>
          <div className="relative">
            <Search className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
            <input
              type="text"
              placeholder={labels.searchPlaceholder}
              value={search}
              onChange={e => { setSearch(e.target.value); setCurrentPage(1); }}
              className="w-full rounded-xl border border-app-border bg-white pl-10 pr-4 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500"
            />
          </div>

          <section className="overflow-hidden rounded-3xl border border-app-border bg-white shadow-sm">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-app-border bg-transparent/50">
                    <th scope="col" className="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnEmployee}</th>
                    <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnPeriod}</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnGross}</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnNet}</th>
                    <th scope="col" className="px-4 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnStatus}</th>
                    <th scope="col" className="px-4 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnCompliance}</th>
                    <th scope="col" className="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnActions}</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-app-border">
                  {loading ? (
                    <tr><td colSpan={7} className="px-6 py-10 text-center text-sm text-slate-500">{labels.loading}</td></tr>
                  ) : slipsFailed ? null : paginated.length === 0 ? (
                    <tr><td colSpan={7} className="px-6 py-10 text-center text-sm text-slate-500">{labels.noPayslips}</td></tr>
                  ) : paginated.map(slip => (
                    <tr key={slip.id} className="transition-colors hover:bg-transparent/60">
                      <td className="px-6 py-4 font-bold text-slate-950">{slip.employee_name ?? '—'}</td>
                      <td className="px-4 py-4 text-slate-600">{slip.period ?? '—'}</td>
                      <td className="px-4 py-4 text-right tabular-nums text-slate-900">{formatCurrency(slip.gross_salary, slip.currency ?? companyCurrency)}</td>
                      <td className="px-4 py-4 text-right tabular-nums font-bold text-emerald-700">{formatCurrency(slip.net_salary, slip.currency ?? companyCurrency)}</td>
                      <td className="px-4 py-4 text-center">
                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider ${slip.status === 'validated' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                          {slip.status === 'validated' ? labels.statusValidated : labels.statusDraft}
                        </span>
                      </td>
                      <td className="px-4 py-4">
                        {/* Issue #2116 — rétro-compatible : aucun affichage si le payload n'expose pas le bloc compliance */}
                        {slip.compliance ? (
                          <ComplianceBadge compliance={slip.compliance} countryCode={slip.country_code} locale={locale} />
                        ) : null}
                      </td>
                      <td className="px-6 py-4 text-right">
                        <div className="flex items-center justify-end gap-1">
                          <Button variant="ghost" size="sm" onClick={() => downloadPdf(slip.id)} title={labels.downloadPdf} aria-label={labels.downloadPdf} icon={<Download className="h-4 w-4" />} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700" />
                          <Button variant="ghost" size="sm" onClick={() => openDetail(slip)} title={labels.viewDetail} aria-label={labels.viewDetail} icon={<Eye className="h-4 w-4" />} className="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-emerald-700" />
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
            {totalPages > 1 && (
              <div className="flex items-center justify-between border-t border-app-border px-6 py-3">
                <p className="text-xs font-medium text-slate-500">{filtered.length} {labels.resultsCount}</p>
                <div className="flex items-center gap-1">
                  <button onClick={() => setCurrentPage(p => Math.max(1, p - 1))} disabled={currentPage === 1} className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30"><ChevronLeft className="h-4 w-4" /></button>
                  <span className="px-2 text-sm font-medium text-slate-600">{currentPage}/{totalPages}</span>
                  <button onClick={() => setCurrentPage(p => Math.min(totalPages, p + 1))} disabled={currentPage === totalPages} className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 disabled:opacity-30"><ChevronRight className="h-4 w-4" /></button>
                </div>
              </div>
            )}
          </section>
        </>
      )}

      {tab === 'runs' && (
        <>
          {runFeedback ? (
            <div className={`mb-4 rounded-2xl border px-4 py-3 text-sm ${
              runFeedback.kind === 'success'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                : 'border-red-200 bg-red-50 text-red-700'
            }`}>
              {runFeedback.text}
            </div>
          ) : null}

          <section className="overflow-hidden rounded-3xl border border-app-border bg-white shadow-sm">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-app-border bg-transparent/50">
                    <th scope="col" className="px-6 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnPeriod}</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnEmployees}</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnTotalGross}</th>
                    <th scope="col" className="px-4 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnTotalNet}</th>
                    <th scope="col" className="px-6 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnStatus}</th>
                    <th scope="col" className="px-6 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">{labels.columnActions}</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-app-border">
                  {loading ? (
                    <tr><td colSpan={6} className="px-6 py-10 text-center text-sm text-slate-500">{labels.loading}</td></tr>
                  ) : runsFailed ? null : runs.length === 0 ? (
                    <tr><td colSpan={6} className="px-6 py-10 text-center text-sm text-slate-500">{labels.noRuns}</td></tr>
                  ) : runs.map(run => (
                    <tr key={run.id} className="transition-colors hover:bg-transparent/60">
                      <td className="px-6 py-4 font-bold text-slate-950">{periodLabel(run)}</td>
                      <td className="px-4 py-4 text-right text-slate-600">{run.employee_count}</td>
                      <td className="px-4 py-4 text-right tabular-nums text-slate-900">{formatCurrency(run.total_gross)}</td>
                      <td className="px-4 py-4 text-right tabular-nums font-bold text-emerald-700">{formatCurrency(run.total_net)}</td>
                      <td className="px-6 py-4 text-center">
                        {isPlaceholderRun(run) && (
                          <span
                            className="mb-1 inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-black uppercase tracking-widest text-red-700 ring-1 ring-red-200 dark:bg-red-950/30 dark:text-red-400 dark:ring-red-900/40"
                            title={runCompliance(run)?.warning ?? undefined}
                          >
                            ⚠ {labels.runPlaceholderBadge}
                          </span>
                        )}
                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider ${runStatusTone(run.status)}`}>
                          {runStatusLabel(run.status)}
                        </span>
                      </td>
                      <td className="px-6 py-4 text-right">
                        <div className="flex items-center justify-end gap-1.5">
                          {(run.status === 'draft' || run.status === 'calculating' || run.status === 'processing' || run.status === 'error') && (
                            <Button variant="outline" size="sm" disabled={adding || actingRun !== null} onClick={() => void runAction(run, 'calculate')}>
                              {labels.runCalculate}
                            </Button>
                          )}
                          {canApprove && run.status === 'calculated' && (
                            <Button variant="outline" size="sm" disabled={adding || actingRun !== null} onClick={() => handleValidateClick(run)}>
                              {labels.runValidate}
                            </Button>
                          )}
                          {canApprove && run.status === 'validated' && (
                            <Button variant="outline" size="sm" disabled={adding || actingRun !== null} onClick={() => setConfirmAction({ run, action: 'lock' })}>
                              {labels.runLock}
                            </Button>
                          )}
                          {canApprove && run.status === 'locked' && (
                            <Button variant="ghost" size="sm" disabled={adding || actingRun !== null} onClick={() => setConfirmAction({ run, action: 'unlock' })}>
                              {labels.runUnlock}
                            </Button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>
        </>
      )}

      {!loading && nextPage[tab] > 0 && (
        <button className="rounded-xl border px-4 py-2" disabled={adding || actingRun !== null} onClick={() => void loadMore()}>
          {adding ? labels.loading : messages.more}
        </button>
      )}
      {moreFailed && <p role="alert">{messages.unavailable}</p>}
      {confirmAction ? (
        <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
          <div className="w-full max-w-sm rounded-3xl border border-app-border bg-white p-6 shadow-xl">
            <h3 className="text-base font-bold text-slate-950">
              {confirmAction.action === 'lock'
                ? labels.runConfirmLock
                : confirmAction.action === 'unlock'
                  ? labels.runConfirmUnlock
                  : labels.runConfirmValidate}
            </h3>
            <p className="mt-1 text-sm text-slate-500">
              {labels.columnPeriod} : {periodLabel(confirmAction.run)}
              {confirmAction.action === 'validate' && isPlaceholderRun(confirmAction.run) && (
                <span className="mt-2 block rounded-xl bg-red-50 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-950/30 dark:text-red-300">
                  {runCompliance(confirmAction.run)?.warning ?? labels.runPlaceholderWarning}
                </span>
              )}
            </p>
            {confirmAction.action === 'unlock' && (
              <label className="mt-3 block text-sm">{messages.reason}
                <textarea required maxLength={1000} value={unlockReason}
                  onChange={event => setUnlockReason(event.target.value)}
                  className="mt-1 block w-full rounded-xl border p-2" />
              </label>
            )}
            {runFeedback && <p role="alert">{runFeedback.text}</p>}
            <div className="mt-5 flex justify-end gap-2">
              <button
                type="button"
                disabled={actingRun !== null}
                onClick={() => { setConfirmAction(null); setUnlockReason(''); setRunFeedback(null); }}
                className="rounded-full bg-slate-100 px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-200"
              >
                {labels.runCancel}
              </button>
              <button
                type="button"
                disabled={actingRun !== null || (confirmAction.action === 'unlock' && !unlockReason.trim())}
                onClick={() => void runAction(confirmAction.run, confirmAction.action, true)}
                className={`rounded-full px-4 py-2 text-xs font-bold text-white transition disabled:opacity-50 ${
                  confirmAction.action === 'lock' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-700 hover:bg-slate-800'
                }`}
              >
                {confirmAction.action === 'lock'
                  ? labels.runLock
                  : confirmAction.action === 'unlock'
                    ? labels.runUnlock
                    : labels.runConfirmValidateCta}
              </button>
            </div>
          </div>
        </div>
      ) : null}

      <PaySlipDetailModal
        slip={detailSlip}
        loading={detailLoading}
        error={detailError}
        labels={labels}
        formatCurrency={(value) => formatCurrency(value, detailSlip?.currency ?? companyCurrency)}
        onClose={closeDetail}
      />
    </ModulePageShell>
  );
}

