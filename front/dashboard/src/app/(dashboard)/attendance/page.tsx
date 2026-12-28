'use client';

import { moduleMessages, requireRows } from '@/lib/module-responses';

import { useEffect, useState, useSyncExternalStore } from 'react';
import { ApiError, apiFetch } from '@/lib/api-client';
import { getCopy, getPreferredLocale, type AppLocale } from '@/lib/i18n';
import { ModulePageShell } from '@/components/module-page-shell';

type AttendanceItem = {
  employee_id?: number;
  name?: string;
  matricule?: string;
  checked_in?: boolean;
  check_in_time?: string | null;
  check_out_time?: string | null;
  status?: string;
  hours_worked?: number | string | null;
};

type AttendancePayload = {
  data?: {
    mode?: string;
    items?: AttendanceItem[];
    meta?: { total: number; per_page: number; current_page: number };
    item?: AttendanceItem;
    checked_in?: boolean;
    check_in_time?: string | null;
    check_out_time?: string | null;
    status?: string;
    hours_worked?: number | string | null;
  };
};

const emptySubscribe = () => () => {};

export default function AttendancePage() {
  const locale = useSyncExternalStore<AppLocale>(emptySubscribe, getPreferredLocale, () => 'fr');
  const copy = getCopy(locale);
  const [mode, setMode] = useState<'collection' | 'single'>('single');
  const [page, setPage] = useState(1);
  const [pages, setPages] = useState(1);
  const [total, setTotal] = useState(0);
  const messages = moduleMessages[locale];
  const [items, setItems] = useState<AttendanceItem[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;

    async function load() {
      try {
        const response = await apiFetch(page === 1 ? '/attendance/today' : '/attendance/today?page=' + page);
        const payload = await response.json() as AttendancePayload;
        const data = payload.data;

        if (!active) {
          return;
        }

        if (data?.mode === 'collection') {
          const rows = requireRows(data.items);
          setMode('collection');
          setItems(rows);
          setTotal(data.meta?.total ?? rows.length);
          setPages(data.meta?.per_page ? Math.ceil(data.meta.total / data.meta.per_page) : 1);
          return;
        }
        if (data?.mode !== 'single' || !data.item || data.item.employee_id == null) {
          throw new Error('Invalid attendance response');
        }
        setMode('single');
        setItems([data.item]);
        setTotal(1);
        setPages(1);
      } catch (err) {
        if (!active) {
          return;
        }

        setError(err instanceof ApiError ? err.message : copy.attendancePage.loadError);
      } finally {
        if (active) {
          setLoading(false);
        }
      }
    }

    void load();

    return () => {
      active = false;
    };
  }, [copy.attendancePage.loadError, page]);

  return (
    <ModulePageShell
      title={messages.today}
      subtitle={messages.attendance}
      accentClassName="bg-gradient-to-br from-warning/10 via-white to-white"
    >
      {error ? (
        <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          {error}
        </div>
      ) : null}

      <section className="grid gap-4 md:grid-cols-2">
        <div className="rounded-2xl border border-app-border bg-white p-5 shadow-sm">
          <p className="text-xs font-bold uppercase tracking-widest text-slate-500">{messages.view}</p>
          <p className="mt-3 text-3xl font-black text-slate-950">{loading ? '...' : error ? '—' : mode === 'collection' ? messages.team : messages.individual}</p>
        </div>
        <div className="rounded-2xl border border-app-border bg-white p-5 shadow-sm">
          <p className="text-xs font-bold uppercase tracking-widest text-slate-500">{messages.people}</p>
          <p className="mt-3 text-3xl font-black text-slate-950">{loading ? '...' : error ? '—' : total}</p>
        </div>
      </section>

      <section className="overflow-hidden rounded-3xl border border-app-border bg-white shadow-sm">
        <div className="border-b border-app-border px-6 py-4">
          <h2 className="text-sm font-bold uppercase tracking-wider text-slate-800">{messages.entries}</h2>
        </div>
        <div className="divide-y divide-app-border">
          {loading ? (
            <div className="px-6 py-8 text-sm text-slate-500">{messages.loading}</div>
          ) : error ? null : items.length === 0 ? (
            <div className="px-6 py-8 text-sm text-slate-500">{messages.empty}</div>
          ) : (
            items.map((item, index) => (
              <div key={`${item.employee_id ?? 'self'}-${index}`} className="flex flex-col gap-3 px-6 py-5 md:flex-row md:items-center md:justify-between">
                <div>
                  <p className="text-sm font-bold text-slate-950">{item.name ?? messages.mine}</p>
                  <p className="text-xs text-slate-500">{item.matricule ?? '—'}</p>
                </div>
                <div className="flex flex-wrap gap-2 text-xs font-bold uppercase tracking-wider">
                  <span className="rounded-full bg-slate-100 px-3 py-1 text-slate-600">{item.check_in_time ?? messages.noEntry}</span>
                  <span className="rounded-full bg-slate-100 px-3 py-1 text-slate-600">{item.check_out_time ?? messages.noExit}</span>
                  <span className="rounded-full bg-warning/15 px-3 py-1 text-warning">{item.status ?? '—'}</span>
                </div>
              </div>
            ))
          )}
        </div>
      </section>
      {pages > 1 && (
        <nav className="flex items-center justify-center gap-4">
          <button disabled={loading || page === 1} onClick={() => { setError(null); setLoading(true); setPage(page - 1); }}>{messages.previous}</button>
          <span aria-live="polite">{page} / {pages}</span>
          <button disabled={loading || page >= pages} onClick={() => { setError(null); setLoading(true); setPage(page + 1); }}>{messages.next}</button>
        </nav>
      )}
    </ModulePageShell>
  );
}

