'use client';

import Link from 'next/link';
import { createContext, useContext, type CSSProperties, type ReactNode } from 'react';

const SurfaceDedicatedHostContext = createContext<boolean>(false);

/**
 * Indique aux composants clients de la vitrine qu'ils s'exécutent sur un hôte
 * vertical dédié (où `/decouvrir` et les sept autres verticales répondent 404).
 */
export function SurfaceDedicatedHostProvider({
  dedicated,
  children,
}: {
  dedicated: boolean;
  children?: ReactNode;
}) {
  return (
    <SurfaceDedicatedHostContext.Provider value={dedicated}>
      {children}
    </SurfaceDedicatedHostContext.Provider>
  );
}

/**
 * Lien CTA résistant au cloisonnement d'hôte : sur domaine dédié, un lien
 * `/decouvrir` (bloqué hors portail partagé) ramène vers `#main-content`.
 */
export function SurfaceCtaLink({
  href,
  style,
  children,
}: {
  href: string;
  style: CSSProperties;
  children?: ReactNode;
}) {
  const isDedicatedHost = useContext(SurfaceDedicatedHostContext);
  const resolvedHref = isDedicatedHost && href === '/decouvrir' ? '#main-content' : href;

  return (
    <Link href={resolvedHref} data-surface-cta="" style={style}>
      {children}
    </Link>
  );
}
