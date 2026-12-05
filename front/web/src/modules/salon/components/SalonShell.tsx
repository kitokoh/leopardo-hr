'use client';

/**
 * Chrome de l'espace SALON (#10244).
 *
 * Navigation latérale sur desktop, tiroir sur mobile. Le rôle est lu depuis
 * la session (`/auth/me` → `salon_role` n'existe pas : on interroge l'API
 * `/salon/dashboard` qui renvoie 403 pour un client). Le gating fin est fait
 * par l'API ; l'UI masque simplement les entrées réservées au gérant.
 */

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useState, type ReactNode } from 'react';

const NAV = [
  { href: '/salon/tableau-de-bord', label: 'Tableau de bord', ownerOnly: false },
  { href: '/salon/agenda', label: 'Agenda', ownerOnly: false },
  { href: '/salon/clients', label: 'Clients', ownerOnly: false },
  { href: '/salon/prestations', label: 'Prestations', ownerOnly: false },
  { href: '/salon/equipe', label: 'Équipe', ownerOnly: true },
  { href: '/salon/reglages', label: 'Réglages', ownerOnly: true },
];

export function SalonShell({
  salonName,
  isOwner,
  children,
}: {
  salonName: string;
  isOwner: boolean;
  children: ReactNode;
}) {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);

  const links = NAV.filter((item) => !item.ownerOnly || isOwner);

  return (
    <div className="min-h-screen bg-[#F7F1E8] text-[#14110F]">
      {/* Topbar mobile */}
      <header className="sticky top-0 z-30 flex items-center justify-between border-b border-[#E4D9C8] bg-[#F7F1E8]/95 px-4 py-3 backdrop-blur lg:hidden">
        <div>
          <p className="text-[10px] uppercase tracking-[0.2em] text-[#8A7A66]">Espace salon</p>
          <p className="font-serif text-lg leading-tight">{salonName}</p>
        </div>
        <button
          type="button"
          onClick={() => setOpen((v) => !v)}
          className="min-h-[44px] min-w-[44px] rounded-full border border-[#D8C9B4]"
          aria-label="Menu"
        >
          ☰
        </button>
      </header>

      <div className="mx-auto flex max-w-7xl">
        {/* Sidebar */}
        <aside
          className={`${
            open ? 'block' : 'hidden'
          } fixed inset-x-0 top-[61px] z-20 border-b border-[#E4D9C8] bg-[#F7F1E8] p-4 lg:sticky lg:top-0 lg:block lg:h-screen lg:w-64 lg:shrink-0 lg:border-b-0 lg:border-r lg:p-6`}
        >
          <div className="mb-6 hidden lg:block">
            <p className="text-[10px] uppercase tracking-[0.2em] text-[#8A7A66]">Espace salon</p>
            <p className="font-serif text-xl leading-tight">{salonName}</p>
          </div>

          <nav className="grid gap-1">
            {links.map((item) => {
              const active = pathname === item.href;
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  onClick={() => setOpen(false)}
                  className={`flex min-h-[44px] items-center rounded-xl px-3 text-sm font-medium transition ${
                    active ? 'bg-[#14110F] text-[#F7F1E8]' : 'text-[#5C4F41] hover:bg-[#EFE5D6]'
                  }`}
                >
                  {item.label}
                </Link>
              );
            })}
          </nav>

          <div className="mt-6 border-t border-[#E4D9C8] pt-4">
            <Link
              href="/mes-rendez-vous"
              className="flex min-h-[44px] items-center rounded-xl px-3 text-sm text-[#6B5D4D] hover:bg-[#EFE5D6]"
            >
              Espace client
            </Link>
          </div>
        </aside>

        <main className="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8">{children}</main>
      </div>
    </div>
  );
}
