import type { Metadata, Viewport } from 'next';
import type { ReactNode } from 'react';

/**
 * Layout de la verticale Salon (#10245).
 *
 * Déclare le manifeste PWA dédié au salon (installable, `display:
 * standalone`, `start_url: /mes-rendez-vous`) et la couleur de thème.
 *
 * Le layout racine déclare le manifeste du produit RH : installer depuis
 * l'espace salon produirait une icône ouvrant la page de vente RH. On ne
 * touche pas au layout racine — ce groupe de routes déclare le sien, comme
 * le fait déjà le portail public.
 */

export const metadata: Metadata = {
  title: {
    default: 'Salon — rendez-vous et agenda',
    template: '%s · Salon',
  },
  description:
    'Réservez votre coiffeur, gérez vos rendez-vous et, côté salon, tenez l’agenda, les clients et les prestations.',
  manifest: '/salon/manifest.webmanifest',
  applicationName: 'Salon',
  appleWebApp: {
    capable: true,
    title: 'Salon',
    statusBarStyle: 'default',
  },
  icons: {
    icon: '/salon/icon-192.png',
    apple: '/salon/icon-192.png',
  },
};

export const viewport: Viewport = {
  themeColor: '#14110F',
  width: 'device-width',
  initialScale: 1,
  viewportFit: 'cover',
};

export default function SalonLayout({ children }: { children: ReactNode }) {
  return <>{children}</>;
}
