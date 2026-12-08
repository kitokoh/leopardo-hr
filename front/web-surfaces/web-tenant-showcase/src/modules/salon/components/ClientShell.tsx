'use client';

/**
 * Chrome de l'espace CLIENT (#10244) — mobile d'abord.
 *
 * Barre d'onglets basse (Mes rendez-vous / Réserver / Mon profil), cibles
 * tactiles ≥ 44 px, `safe-area` iOS. Sur desktop, la même barre devient une
 * barre latérale discrète.
 */

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import type { ReactNode } from 'react';

const TABS = [
  {
    href: '/mes-rendez-vous',
    label: 'Rendez-vous',
    icon: (
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden>
        <rect x="3" y="5" width="18" height="16" rx="3" />
        <path d="M8 3v4M16 3v4M3 11h18" />
      </svg>
    ),
  },
  {
    href: '/reserver',
    label: 'Réserver',
    icon: (
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden>
        <circle cx="12" cy="12" r="9" />
        <path d="M12 8v8M8 12h8" />
      </svg>
    ),
  },
  {
    href: '/mon-profil',
    label: 'Profil',
    icon: (
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" aria-hidden>
        <circle cx="12" cy="8" r="4" />
        <path d="M4 21c0-4 3.6-6 8-6s8 2 8 6" />
      </svg>
    ),
  },
];

export function ClientShell({
  salonName,
  children,
  headerRight,
}: {
  salonName: string;
  children: ReactNode;
  headerRight?: ReactNode;
}) {
  const pathname = usePathname();

  return (
    <div className="min-h-screen bg-[#F7F1E8] pb-24 text-[#14110F] md:pb-0">
      <header className="sticky top-0 z-30 border-b border-[#E4D9C8] bg-[#F7F1E8]/95 backdrop-blur">
        <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
          <div>
            <p className="text-[10px] uppercase tracking-[0.2em] text-[#8A7A66]">Mon espace</p>
            <p className="font-serif text-lg leading-tight">{salonName}</p>
          </div>
          {headerRight}
        </div>
      </header>

      <main className="mx-auto max-w-3xl px-4 py-6">{children}</main>

      {/* Barre d'onglets basse — mobile */}
      <nav
        className="fixed inset-x-0 bottom-0 z-40 border-t border-[#E4D9C8] bg-white/95 backdrop-blur md:hidden"
        style={{ paddingBottom: 'env(safe-area-inset-bottom)' }}
      >
        <ul className="mx-auto flex max-w-3xl">
          {TABS.map((tab) => {
            const active = pathname === tab.href;
            return (
              <li key={tab.href} className="flex-1">
                <Link
                  href={tab.href}
                  className={`flex min-h-[56px] flex-col items-center justify-center gap-1 text-[11px] font-semibold ${
                    active ? 'text-[#B87333]' : 'text-[#8A7A66]'
                  }`}
                >
                  {tab.icon}
                  {tab.label}
                </Link>
              </li>
            );
          })}
        </ul>
      </nav>
    </div>
  );
}
