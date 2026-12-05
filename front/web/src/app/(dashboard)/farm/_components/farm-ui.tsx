'use client';

import type { ReactNode } from 'react';

/**
 * FARM-UI-01..04 (#10256..#10259) — primitives UI de l'espace Farm OS.
 *
 * Copies minimales des tokens glass-* du portail, cohérentes avec les autres
 * modules web (fuel, hospitality…). Aucune dépendance à la locale : tout
 * libellé est fourni par l'appelant.
 */

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <div className={`rounded-2xl border border-slate-200/60 bg-white/80 p-6 shadow-sm backdrop-blur-xl ${className}`}>
      {children}
    </div>
  );
}

export type BadgeTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

const BADGE_TONES: Record<BadgeTone, string> = {
  neutral: 'bg-slate-100 text-slate-700 ring-slate-200',
  info: 'bg-sky-50 text-sky-700 ring-sky-200',
  success: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
  warning: 'bg-amber-50 text-amber-800 ring-amber-200',
  danger: 'bg-rose-50 text-rose-700 ring-rose-200',
};

export function Badge({ tone = 'neutral', children }: { tone?: BadgeTone; children: ReactNode }) {
  return (
    <span className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset ${BADGE_TONES[tone]}`}>
      {children}
    </span>
  );
}

/** Carte de section titrée — structure commune des pages responsable. */
export function Section({
  title,
  description,
  actions,
  children,
  testId,
}: {
  title: string;
  description?: string;
  actions?: ReactNode;
  children: ReactNode;
  testId?: string;
}) {
  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-testid={testId}>
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-sm font-bold uppercase tracking-wide text-slate-500">{title}</h2>
          {description ? <p className="mt-1 text-sm text-slate-500">{description}</p> : null}
        </div>
        {actions ? <div className="flex flex-wrap items-center gap-2">{actions}</div> : null}
      </div>
      <div className="mt-4">{children}</div>
    </section>
  );
}

/** État vide explicite : jamais un tableau muet, toujours une phrase + action. */
export function EmptyState({ message, action }: { message: string; action?: ReactNode }) {
  return (
    <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center" data-testid="farm-empty">
      <p className="text-sm text-slate-500">{message}</p>
      {action ? <div className="mt-3 flex justify-center">{action}</div> : null}
    </div>
  );
}

/** Bandeau d'erreur — le message API est affiché tel quel, jamais avalé. */
export function ErrorBanner({ message }: { message: string }) {
  if (message === '') {
    return null;
  }
  return (
    <p role="alert" className="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-700">
      {message}
    </p>
  );
}

/** Compteur cliquable du cockpit : un chiffre qui mène toujours à l'action. */
export function StatCard({
  label,
  value,
  hint,
  href,
  tone = 'neutral',
  testId,
}: {
  label: string;
  value: string | number;
  hint?: string;
  href?: string;
  tone?: BadgeTone;
  testId?: string;
}) {
  const tones: Record<BadgeTone, string> = {
    neutral: 'text-slate-900',
    info: 'text-sky-700',
    success: 'text-emerald-700',
    warning: 'text-amber-700',
    danger: 'text-rose-700',
  };

  const body = (
    <>
      <p className={`text-2xl font-black tracking-tight ${tones[tone]}`} data-testid={testId}>
        {value}
      </p>
      <p className="text-xs font-bold uppercase tracking-wide text-slate-500">{label}</p>
      {hint ? <p className="mt-1 text-xs text-slate-400">{hint}</p> : null}
    </>
  );

  const className =
    'block rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-slate-300 hover:shadow-md';

  if (href) {
    return (
      <a href={href} className={className} data-testid={testId ? `${testId}-link` : undefined}>
        {body}
      </a>
    );
  }

  return <div className={className}>{body}</div>;
}

/** Tableau simple et accessible des listes Farm OS. */
export function DataTable({
  columns,
  rows,
  emptyMessage,
  testId,
}: {
  columns: Array<{ key: string; label: string; align?: 'left' | 'right' }>;
  rows: Array<{ key: string; cells: Record<string, ReactNode> }>;
  emptyMessage: string;
  testId?: string;
}) {
  if (rows.length === 0) {
    return <EmptyState message={emptyMessage} />;
  }

  return (
    <div className="overflow-x-auto" data-testid={testId}>
      <table className="min-w-full divide-y divide-slate-200 text-sm">
        <thead>
          <tr>
            {columns.map((column) => (
              <th
                key={column.key}
                scope="col"
                className={`px-3 py-2 text-xs font-black uppercase tracking-wide text-slate-500 ${
                  column.align === 'right' ? 'text-right' : 'text-left'
                }`}
              >
                {column.label}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-slate-100">
          {rows.map((row) => (
            <tr key={row.key} className="hover:bg-slate-50/70">
              {columns.map((column) => (
                <td
                  key={column.key}
                  className={`px-3 py-2 text-slate-700 ${column.align === 'right' ? 'text-right tabular-nums' : 'text-left'}`}
                >
                  {row.cells[column.key] ?? '—'}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

/** Bandeau d'état de chargement discret. */
export function LoadingState({ label = 'Chargement…' }: { label?: string }) {
  return (
    <p role="status" className="rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
      {label}
    </p>
  );
}
