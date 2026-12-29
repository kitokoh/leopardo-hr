'use client';

import { reportCsv } from '@/lib/report-csv';
import { loadAllPages, moduleMessages, pdfBlob } from '@/lib/module-responses';

import { useState, useCallback } from 'react';
import { motion } from 'framer-motion';
import { apiFetch } from '@/lib/api-client';
import { ModulePageShell } from '@/components/module-page-shell';
import { useSyncExternalStore } from 'react';
import { getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { t as i18nT } from '@/lib/i18n/locale-catalog';
import {
  BarChart3,
  Download,
  FileText,
  Calendar,
  Users,
  Clock,
  TrendingUp,
  DollarSign,
} from 'lucide-react';

interface ReportConfig {
  id: string;
  title: string;
  description: string;
  icon: typeof BarChart3;
  color: string;
  endpoint: string;
  params: { key: string; label: string; type: string }[];
  supportsPdf?: boolean;
  /** Build the querystring from the collected param values (defaults to simple key=value join). */
  buildQuery?: (values: Record<string, string>) => string;
}

function getReports(locale: AppLocale): ReportConfig[] {
  return [
  {
    id: 'attendance-summary',
    title: i18nT(locale, 'reports.attendance_title'),
    description: i18nT(locale, 'reports.attendance_desc'),
    icon: Clock,
    color: 'text-security-dark bg-security-light',
    endpoint: '/attendance/monthly-report',
    params: [
      { key: 'month', label: i18nT(locale, 'reports.month_label'), type: 'month' },
    ],
    supportsPdf: true,
    buildQuery: values => {
      const qs = new URLSearchParams({ format: 'pdf' });
      if (values.month) qs.set('month', values.month);
      return qs.toString();
    },
  },
  {
    id: 'payroll-summary',
    title: i18nT(locale, 'reports.payroll_title'),
    description: i18nT(locale, 'reports.payroll_desc'),
    icon: DollarSign,
    color: 'text-emerald-700 bg-emerald-50',
    endpoint: '/reports/payroll-summary',
    params: [
      { key: 'period', label: i18nT(locale, 'reports.period_label'), type: 'month' },
    ],
    buildQuery: values => {
      const qs = new URLSearchParams();
      if (values.period) {
        const [year, month] = values.period.split('-');
        if (year) qs.set('year', year);
        if (month) qs.set('month', String(Number(month)));
      }
      return qs.toString();
    },
  },
  {
    id: 'leave-balances',
    title: i18nT(locale, 'reports.leave_title'),
    description: i18nT(locale, 'reports.leave_desc'),
    icon: Calendar,
    color: 'text-ia-dark bg-ia-light',
    endpoint: '/leave-balances',
    params: [
      { key: 'year', label: i18nT(locale, 'reports.year_label'), type: 'number' },
    ],
  },
  {
    id: 'headcount',
    title: i18nT(locale, 'reports.headcount_title'),
    description: i18nT(locale, 'reports.headcount_desc'),
    icon: Users,
    color: 'text-amber-600 bg-amber-50',
    endpoint: '/reports/headcount',
    params: [],
  },
  {
    id: 'training-progress',
    title: i18nT(locale, 'reports.training_title'),
    description: i18nT(locale, 'reports.training_desc'),
    icon: TrendingUp,
    color: 'text-emerald-700 bg-emerald-50',
    endpoint: '/reports/training-completion',
    params: [],
  },
  {
    id: 'contract-expiry',
    title: i18nT(locale, 'reports.contract_title'),
    description: i18nT(locale, 'reports.contract_desc'),
    icon: FileText,
    color: 'text-red-500 bg-red-50',
    endpoint: '/contracts/expiring',
    params: [
      { key: 'days', label: i18nT(locale, 'reports.days_label'), type: 'number' },
    ],
  },
  ];
}

export default function ReportsPage() {
  const locale = useSyncExternalStore<AppLocale>(() => () => {}, getPreferredLocale, () => 'fr');
  const reports = getReports(locale);
  const [formats, setFormats] = useState<Record<string, 'csv' | 'json'>>({});
  const [generating, setGenerating] = useState<string | null>(null);
  const [params, setParams] = useState<Record<string, Record<string, string>>>({});
  const [results, setResults] = useState<Record<string, { ok: boolean; message: string }>>({});

  const updateParam = (reportId: string, key: string, value: string) => {
    setResults(prev => { const next = { ...prev }; delete next[reportId]; return next; });
    setParams(prev => ({
      ...prev,
      [reportId]: { ...(prev[reportId] || {}), [key]: value },
    }));
  };

  const generateReport = useCallback(async (report: ReportConfig) => {
    setGenerating(report.id);
    setResults(prev => { const next = { ...prev }; delete next[report.id]; return next; });
    try {
      const queryParams = params[report.id] || {};
      const qs = report.buildQuery
        ? report.buildQuery(queryParams)
        : Object.entries(queryParams).filter(([, v]) => v).map(([k, v]) => `${k}=${encodeURIComponent(v)}`).join('&');
      const url = `${report.endpoint}${qs ? `?${qs}` : ''}`;
      let blob: Blob;
      let extension: string;
      if (report.supportsPdf) {
        const res = await apiFetch(url, { _cacheBust: true });
        // Backend renders a real PDF for this report.
        blob = await pdfBlob(res);
        extension = 'pdf';
      } else {
        const json = report.id === 'contract-expiry'
          ? { data: await loadAllPages(async page => {
            const pageParams = new URLSearchParams(qs);
            pageParams.set('page', String(page));
            pageParams.set('per_page', '100');
            const pageResponse = await apiFetch(`${report.endpoint}?${pageParams.toString()}`, { _cacheBust: true });
            return pageResponse.json();
          }) }
          : await (await apiFetch(url, { _cacheBust: true })).json();
        if (!json?.data || typeof json.data !== 'object' || json.error || json.success === false || json.ok === false) {
          throw new Error('Invalid report response');
        }
        extension = formats[report.id] ?? 'csv';
        blob = extension === 'csv'
          ? new Blob([reportCsv(report.id, json.data, locale)], { type: 'text/csv;charset=utf-8' })
          : new Blob([JSON.stringify(json, null, 2)], { type: 'application/json' });
      }
      const downloadUrl = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = downloadUrl;
      a.download = `${report.id}-${new Date().toISOString().slice(0, 10)}.${extension}`;
      a.click();
      window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
      setResults(prev => ({ ...prev, [report.id]: { ok: true, message: moduleMessages[locale].download } }));
    } catch {
      setResults(prev => ({ ...prev, [report.id]: { ok: false, message: i18nT(locale, 'reports.error') } }));
    } finally {
      setGenerating(null);
    }
  }, [params, locale, formats]);

  return (
    <ModulePageShell
      title="Rapports"
      subtitle={i18nT(locale, 'reports.subtitle')}
      accentClassName="bg-gradient-to-br from-ia/10 via-white to-white"
    >
      <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        {reports.map((report, i) => (
          <motion.div
            key={report.id}
            initial={{ opacity: 0, y: 15 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: i * 0.05 }}
            className="flex flex-col rounded-2xl border border-app-border bg-white p-5 shadow-sm"
          >
            <div className="mb-3 flex items-start gap-3">
              <div className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${report.color}`}>
                <report.icon className="h-5 w-5" />
              </div>
              <div className="flex-1">
                <h3 className="text-sm font-bold text-slate-950">{report.title}</h3>
                <p className="mt-0.5 text-xs text-slate-500">{report.description}</p>
              </div>
            </div>

            <div className="mb-4 flex-1 space-y-2">
              {report.params.map(p => (
                <div key={p.key}>
                  <label htmlFor={report.id + p.key} className="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">{p.label}</label>
                  <input
                    id={report.id + p.key}
                    disabled={generating === report.id}
                    type={p.type}
                    value={params[report.id]?.[p.key] || ''}
                    onChange={e => updateParam(report.id, p.key, e.target.value)}
                    className="w-full rounded-xl border border-app-border bg-transparent px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  />
                </div>
              ))}
            </div>

            <div className="mb-3 flex justify-end gap-2" role="group" aria-label={report.title}>
              {report.supportsPdf ? <span className="text-xs font-bold text-slate-600">PDF</span> :
                (['csv', 'json'] as const).map(format => (
                  <button
                    key={format}
                    type="button"
                    disabled={generating === report.id}
                    aria-pressed={(formats[report.id] ?? 'csv') === format}
                    className="rounded-lg border px-3 py-1 text-xs font-bold text-slate-600 aria-pressed:border-emerald-600 aria-pressed:bg-emerald-50 aria-pressed:text-emerald-800"
                    onClick={() => {
                      setFormats(prev => ({ ...prev, [report.id]: format }));
                      setResults(prev => { const next = { ...prev }; delete next[report.id]; return next; });
                    }}
                  >{format.toUpperCase()}</button>
                ))}
            </div>
            <button
              onClick={() => void generateReport(report)}
              disabled={generating !== null}
              className="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50"
            >
              {generating === report.id ? (
                <>
                  <BarChart3 className="h-4 w-4 animate-spin" />
                  {moduleMessages[locale].loading}
                </>
              ) : (
                <>
                  <Download className="h-4 w-4" />
                  {i18nT(locale, 'reports.generate')}
                </>
              )}
            </button>

            {results[report.id] && (
              <p role={results[report.id].ok ? 'status' : 'alert'} className={`mt-2 text-xs font-medium ${results[report.id].ok ? 'text-emerald-700' : 'text-red-500'}`}>
                {results[report.id].message}
              </p>
            )}
          </motion.div>
        ))}
      </div>
    </ModulePageShell>
  );
}

