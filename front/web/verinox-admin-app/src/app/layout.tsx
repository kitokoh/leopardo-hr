import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  metadataBase: new URL(process.env.VERINOX_ADMIN_ORIGIN ?? 'https://ops.verinox.com.tr'),
  title: { default: 'Administration Verinox', template: '%s | Verinox Ops' },
  description: 'Espace sécurisé pour les opérations Verinox.',
  robots: { index: false, follow: false, noarchive: true },
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) { return <html lang="tr-TR"><body>{children}</body></html>; }
