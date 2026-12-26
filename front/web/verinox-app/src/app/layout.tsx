import type { Metadata } from 'next';
import './globals.css';
import './editorial.css';
import SiteFooter from '@/components/site/SiteFooter';
import SiteHeader from '@/components/site/SiteHeader';

const origin = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';

export const metadata: Metadata = {
  metadataBase: new URL(origin),
  title: {
    default: 'Verinox | Alan adı, hosting ve VDS sunucu',
    template: '%s | Verinox',
  },
  description: 'Alan adınızı bulun, web hosting paketlerini veya KVM tabanlı VDS sunucuları karşılaştırın. Kurumsal e-posta ve destek kaynaklarına tek yerden ulaşın.',
  applicationName: 'Verinox',
  openGraph: {
    type: 'website',
    locale: 'tr_TR',
    siteName: 'Verinox',
    title: 'İşletmeniz için dijital altyapı | Verinox',
    description: 'Alan adı, hosting, kurumsal e-posta ve VDS çözümlerini inceleyin.',
    images: ['/opengraph-image'],
  },
  twitter: { card: 'summary_large_image', images: ['/opengraph-image'] },
  robots: { index: true, follow: true },
};

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="tr-TR">
      <body>
        <a className="skip-link" href="#main-content">İçeriğe geç</a>
        <SiteHeader />
        <div id="main-content">{children}</div>
        <SiteFooter />
      </body>
    </html>
  );
}
