'use client';

/**
 * Chrome public de la vitrine salon (#10243, #10273).
 *
 * Déplacé dans `modules/public-surfaces/salon` : la vitrine est une surface
 * publique et ne peut pas dépendre du module métier privé `modules/salon`.
 *
 * En-tête crème/ink avec le nom du salon, navigation vitrine, et pied de page.
 * Volontairement autonome : la vitrine d'un tenant ne porte pas la navigation
 * du portail plateforme.
 */

import Link from 'next/link';
import type { ReactNode } from 'react';

export function SalonPublicShell({
  slug,
  name,
  children,
}: {
  slug: string;
  name: string;
  children: ReactNode;
}) {
  return (
    <div className="min-h-screen bg-[#F7F1E8] text-[#14110F]">
      <header className="sticky top-0 z-30 border-b border-[#E4D9C8] bg-[#F7F1E8]/90 backdrop-blur">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
          <Link href={`/coiffure/${slug}`} className="flex items-center gap-2.5">
            <span className="flex h-9 w-9 items-center justify-center rounded-full bg-[#14110F] text-[#F7F1E8]">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden>
                <circle cx="6" cy="6" r="3" />
                <circle cx="6" cy="18" r="3" />
                <path d="M20 4 8.12 15.88M14.47 14.48 20 20M8.12 8.12 12 12" />
              </svg>
            </span>
            <span className="font-serif text-lg tracking-tight">{name}</span>
          </Link>

          <nav className="flex items-center gap-1 text-sm">
            <Link href={`/coiffure/${slug}#prestations`} className="hidden rounded-full px-3 py-2 hover:bg-[#EFE5D6] sm:block">
              Prestations
            </Link>
            <Link href={`/coiffure/${slug}#equipe`} className="hidden rounded-full px-3 py-2 hover:bg-[#EFE5D6] sm:block">
              Équipe
            </Link>
            <a
              href={`leopardo://public/coiffure/${encodeURIComponent(slug)}`}
              className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full hover:bg-[#EFE5D6] sm:w-auto sm:px-3"
              aria-label={`Ouvrir la vitrine de ${name} dans l’application Leopardo`}
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                <path d="M14 3h7v7M10 14 21 3" />
                <path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6" />
              </svg>
              <span className="sr-only sm:not-sr-only sm:ml-2">Ouvrir dans l’app</span>
            </a>
            <Link href="/mes-rendez-vous" className="rounded-full px-3 py-2 hover:bg-[#EFE5D6]">
              Mes rendez-vous
            </Link>
            <Link
              href={`/coiffure/${slug}/reserver`}
              className="ml-1 inline-flex min-h-[40px] items-center rounded-full bg-[#B87333] px-4 text-sm font-semibold text-white hover:bg-[#A2652C]"
            >
              Réserver
            </Link>
          </nav>
        </div>
      </header>

      <main>{children}</main>

      <footer className="mt-16 border-t border-[#E4D9C8] bg-[#14110F] text-[#E9DFD0]">
        <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <p className="font-serif text-base">{name}</p>
          <p className="text-[#B7A894]">Réservation en ligne · Paiement sur place</p>
        </div>
      </footer>
    </div>
  );
}
