'use client';

import type { ReactNode } from 'react';

/**
 * Primitives UI de l'espace station-service (BC-15 FUEL).
 *
 * Copies minimales des tokens glass-* du portail (cohérentes avec les autres
 * modules web). Ces primitives vivent ici pour ne pas dépendre d'un autre
 * module/PR non mergé.
 *
 * FUEL-MGR (#10168..#10172) — ajout des primitives partagées par les nouvelles
 * surfaces responsable (incidents, alertes, rapports, présence) : `Badge`,
 * `Section`, `EmptyState`, `ErrorBanner`, `StatCard`, `Toolbar`. Elles restent
 * sans dépendance à la locale : tout libellé est fourni par l'appelant (i18n).
 */

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <div className={`rounded-2xl border border-slate-200/60 bg-white/80 p-6 shadow-sm backdrop-blur-xl ${className}`}>
      {children}
    </div>
  );
}

export function Field({ label, hint, children }: { label: string; hint?: string; children: ReactNode }) {
  return (
    <label className="block space-y-1.5">
      <span className="text-xs font-black uppercase tracking-widest text-slate-500">{label}</span>
      {children}
      {hint ? <span className="block text-xs text-slate-400">{hint}</span> : null}
    </label>
  );
}

const inputClasses =
  'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-100';

export function TextInput(props: React.InputHTMLAttributes<HTMLInputElement>) {
  return <input {...props} className={`${inputClasses} ${props.className ?? ''}`} />;
}

export function SelectInput(props: React.SelectHTMLAttributes<HTMLSelectElement>) {
  return <select {...props} className={`${inputClasses} ${props.className ?? ''}`} />;
}

export function TextArea(props: React.TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return <textarea {...props} className={`${inputClasses} ${props.className ?? ''}`} />;
}

type ModalProps = {
  open: boolean;
  title: string;
  onClose: () => void;
  /** Audit UX 2026-11 : libellé du bouton de fermeture, fourni par l'appelant
   *  (i18n) — la primitive reste sans dépendance à la locale. */
  closeLabel?: string;
  children: ReactNode;
};

export function Modal({ open, title, onClose, closeLabel = 'Fermer', children }: ModalProps) {
  if (!open) {
    return null;
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label={title}>
      <button type="button" aria-label={closeLabel} className="absolute inset-0 bg-slate-950/40 backdrop-blur-sm" onClick={onClose} />
      <div className="relative max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-3xl border border-white/20 bg-white p-6 shadow-premium">
        <div className="mb-4 flex items-center justify-between">
          <h3 className="text-lg font-black tracking-tight text-slate-950">{title}</h3>
          <button
            type="button"
            onClick={onClose}
            className="rounded-xl px-2 py-1 text-sm font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-600"
          >
            ✕
          </button>
        </div>
        {children}
      </div>
    </div>
  );
}

/* ------------------------------------------------------------------------- */
/* FUEL-MGR — primitives des surfaces responsable                            */
/* ------------------------------------------------------------------------- */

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
    <span
      className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset ${BADGE_TONES[tone]}`}
    >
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
    <section
      className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
      data-testid={testId}
    >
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
    <div
      className="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center"
      data-testid="fuel-empty"
    >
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

/** Barre de filtres commune (station / statut / période). */
export function Toolbar({ children }: { children: ReactNode }) {
  return <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{children}</div>;
}

/**
 * Pagination serveur d'une liste de travail (FUEL-MGR-08, #10254).
 *
 * Les listes fuel chargeaient une seule page `per_page=100` et jetaient le
 * `meta` de l'API : au-delà de 100 lignes, les plus anciennes disparaissaient
 * de l'écran sans que rien ne le signale. Ce composant rend la page courante,
 * le total et la navigation explicites.
 *
 * Il ne s'affiche pas quand il n'y a qu'une page : une pagination inutile est
 * du bruit. Les libellés sont fournis par l'appelant (i18n).
 */
export function PaginationControls({
  meta,
  onPageChange,
  labels,
  testId = 'pagination',
}: {
  meta: { current_page: number; last_page: number; total: number };
  onPageChange: (page: number) => void;
  labels: { previous: string; next: string; page: string; of: string; total: string };
  testId?: string;
}) {
  if (meta.last_page <= 1) {
    return null;
  }

  const atStart = meta.current_page <= 1;
  const atEnd = meta.current_page >= meta.last_page;

  return (
    <nav
      className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3"
      aria-label={labels.page}
      data-testid={testId}
    >
      <p className="text-xs text-slate-500" data-testid={`${testId}-summary`}>
        {labels.page} <strong>{meta.current_page}</strong> {labels.of} <strong>{meta.last_page}</strong>
        {' · '}
        {meta.total} {labels.total}
      </p>
      <div className="flex items-center gap-2">
        <button
          type="button"
          onClick={() => onPageChange(meta.current_page - 1)}
          disabled={atStart}
          data-testid={`${testId}-prev`}
          className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        >
          {labels.previous}
        </button>
        <button
          type="button"
          onClick={() => onPageChange(meta.current_page + 1)}
          disabled={atEnd}
          data-testid={`${testId}-next`}
          className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        >
          {labels.next}
        </button>
      </div>
    </nav>
  );
}

/** Bouton d'action compact des listes (workflow). */
export function ActionButton({
  onClick,
  disabled,
  tone = 'neutral',
  children,
  testId,
}: {
  onClick: () => void;
  disabled?: boolean;
  tone?: 'neutral' | 'primary' | 'danger';
  children: ReactNode;
  testId?: string;
}) {
  const tones = {
    neutral: 'border border-slate-200 text-slate-600 hover:bg-slate-50',
    primary: 'bg-amber-600 text-white hover:bg-amber-700',
    danger: 'border border-red-200 text-red-700 hover:bg-red-50',
  } as const;

  return (
    <button
      type="button"
      onClick={onClick}
      disabled={disabled}
      data-testid={testId}
      className={`rounded-lg px-3 py-1.5 text-xs font-bold transition disabled:opacity-50 ${tones[tone]}`}
    >
      {children}
    </button>
  );
}

/**
 * Pagination partagée des listes de travail (FUEL-MGR-08 #10254).
 *
 * Les listes fuel étaient chargées en une seule page `per_page=100` et le bloc
 * `meta` était jeté : au-delà de 100 lignes, les plus anciennes disparaissaient
 * sans le dire. Ce composant rend la page courante, le total et les bornes
 * visibles, et désactive précédent/suivant aux extrémités.
 */
export function Pagination({
  page,
  lastPage,
  total,
  onPageChange,
  disabled,
  testId = 'fuel-pagination',
  labels,
}: {
  page: number;
  lastPage: number;
  total: number;
  onPageChange: (page: number) => void;
  disabled?: boolean;
  testId?: string;
  labels: { previous: string; next: string; pageOf: (page: number, lastPage: number) => string; total: (total: number) => string };
}) {
  const atStart = page <= 1;
  const atEnd = page >= lastPage;

  return (
    <nav
      className="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600"
      aria-label={labels.pageOf(page, lastPage)}
      data-testid={testId}
    >
      <p data-testid={`${testId}-summary`}>
        {labels.pageOf(page, lastPage)} · {labels.total(total)}
      </p>
      <div className="flex items-center gap-2">
        <button
          type="button"
          onClick={() => onPageChange(page - 1)}
          disabled={disabled || atStart}
          data-testid={`${testId}-previous`}
          className="rounded-lg border border-slate-200 px-3 py-1.5 font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        >
          {labels.previous}
        </button>
        <button
          type="button"
          onClick={() => onPageChange(page + 1)}
          disabled={disabled || atEnd}
          data-testid={`${testId}-next`}
          className="rounded-lg border border-slate-200 px-3 py-1.5 font-bold text-slate-600 transition hover:bg-slate-50 disabled:opacity-40"
        >
          {labels.next}
        </button>
      </div>
    </nav>
  );
}
