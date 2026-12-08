import type { Metadata, Viewport } from 'next';
import type { ReactNode } from 'react';

/**
 * Layout de l'espace CLIENT (#10245).
 *
 * `/mes-rendez-vous`, `/mon-profil` et `/reserver` sont les trois onglets de
 * l'app installée : ils déclarent le manifeste salon et la couleur de thème,
 * pour que l'installation depuis l'espace client ouvre bien l'espace client.
 */

export const metadata: Metadata = {
  title: {
    default: 'Mes rendez-vous',
    template: '%s · Mon espace',
  },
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
  themeColor: '#F7F1E8',
  width: 'device-width',
  initialScale: 1,
  viewportFit: 'cover',
};

export default function ClientAreaLayout({ children }: { children: ReactNode }) {
  return <>{children}</>;
}
