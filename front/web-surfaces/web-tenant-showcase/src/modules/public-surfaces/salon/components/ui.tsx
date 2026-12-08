'use client';

/**
 * Kit UI PUBLIC de la verticale Salon (#10243, #10273).
 *
 * Vit dans `modules/public-surfaces/salon` et non dans `modules/salon` : la
 * vitrine `/coiffure/[slug]` est une surface PUBLIQUE (anonyme, indexable) et
 * ne doit pas importer le module métier privé `modules/salon` (espace
 * authentifié). La garde `check-surface-boundary.py` interdit cette fuite.
 *
 * Direction visuelle : noir encre, crème, accent cuivre, titres serif
 * éditorial, cartes douces, badges de statut. Aucune dépendance externe :
 * les tokens sont des classes Tailwind arbitraires, ce qui garde le thème
 * isolé du design system global de la plateforme.
 */

import Link from 'next/link';
import type { ReactNode } from 'react';
import { STATUS_CLASSES, STATUS_LABELS, type SalonAppointmentStatus } from '@/lib/salon-api';

export const INK = '#14110F';
export const CREAM = '#F7F1E8';
export const COPPER = '#B87333';

export function SalonCard({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <div
      className={`rounded-2xl border border-[#E4D9C8] bg-white/80 p-5 shadow-[0_1px_2px_rgba(20,17,15,0.04),0_12px_32px_-16px_rgba(20,17,15,0.18)] ${className}`}
    >
      {children}
    </div>
  );
}

export function SalonSectionTitle({ children, hint }: { children: ReactNode; hint?: string }) {
  return (
    <div className="mb-4 flex items-end justify-between gap-4">
      <h2 className="font-serif text-2xl tracking-tight text-[#14110F]">{children}</h2>
      {hint ? <span className="text-xs uppercase tracking-[0.18em] text-[#8A7A66]">{hint}</span> : null}
    </div>
  );
}

export function StatusBadge({ status }: { status: SalonAppointmentStatus }) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide ring-1 ${STATUS_CLASSES[status]}`}
    >
      {STATUS_LABELS[status]}
    </span>
  );
}

export function EmptyState({
  title,
  description,
  action,
}: {
  title: string;
  description: string;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col items-center justify-center rounded-2xl border border-dashed border-[#D8C9B4] bg-[#FBF7F0] px-6 py-14 text-center">
      <div className="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#F1E6D6]">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke={COPPER} strokeWidth="1.6" aria-hidden>
          <circle cx="6" cy="6" r="3" />
          <circle cx="6" cy="18" r="3" />
          <path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" />
        </svg>
      </div>
      <p className="font-serif text-lg text-[#14110F]">{title}</p>
      <p className="mt-1 max-w-sm text-sm text-[#6B5D4D]">{description}</p>
      {action ? <div className="mt-5">{action}</div> : null}
    </div>
  );
}

export function SalonButton({
  children,
  href,
  onClick,
  variant = 'primary',
  type = 'button',
  disabled,
  className = '',
}: {
  children: ReactNode;
  href?: string;
  onClick?: () => void;
  variant?: 'primary' | 'ghost' | 'outline' | 'danger';
  type?: 'button' | 'submit';
  disabled?: boolean;
  className?: string;
}) {
  const base =
    'inline-flex min-h-[44px] items-center justify-center gap-2 rounded-full px-5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50';
  const styles = {
    primary: 'bg-[#14110F] text-[#F7F1E8] hover:bg-[#2A241F]',
    ghost: 'text-[#14110F] hover:bg-[#EFE5D6]',
    outline: 'border border-[#14110F]/20 text-[#14110F] hover:border-[#B87333] hover:text-[#B87333]',
    danger: 'border border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100',
  }[variant];

  if (href) {
    return (
      <Link href={href} className={`${base} ${styles} ${className}`}>
        {children}
      </Link>
    );
  }

  return (
    <button type={type} onClick={onClick} disabled={disabled} className={`${base} ${styles} ${className}`}>
      {children}
    </button>
  );
}

export function Field({
  label,
  children,
  hint,
}: {
  label: string;
  children: ReactNode;
  hint?: string;
}) {
  return (
    <label className="block">
      <span className="mb-1.5 block text-xs font-semibold uppercase tracking-[0.14em] text-[#6B5D4D]">{label}</span>
      {children}
      {hint ? <span className="mt-1 block text-xs text-[#8A7A66]">{hint}</span> : null}
    </label>
  );
}

export const inputClass =
  'w-full min-h-[44px] rounded-xl border border-[#D8C9B4] bg-white px-3.5 py-2.5 text-sm text-[#14110F] outline-none transition placeholder:text-[#A99A87] focus:border-[#B87333] focus:ring-2 focus:ring-[#B87333]/20';

export function Spinner({ label = 'Chargement…' }: { label?: string }) {
  return (
    <div className="flex items-center gap-3 py-10 text-sm text-[#6B5D4D]">
      <span className="h-4 w-4 animate-spin rounded-full border-2 border-[#B87333] border-t-transparent" />
      {label}
    </div>
  );
}

export function ErrorNote({ children }: { children: ReactNode }) {
  return (
    <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{children}</div>
  );
}
