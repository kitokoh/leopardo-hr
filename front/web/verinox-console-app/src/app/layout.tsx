import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  metadataBase: new URL(process.env.VERINOX_CONSOLE_ORIGIN ?? 'https://panel.verinox.com.tr'),
  title: { default: 'Espace client | Verinox', template: '%s | Verinox' },
  description: 'Accédez à votre compte client Verinox.',
  robots: { index: false, follow: false, noarchive: true },
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return <html lang="tr-TR"><body>{children}</body></html>;
}
