import type { Metadata } from 'next';
import Link from 'next/link';
import './globals.css';

const origin = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';
const consoleUrl = process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr';

export const metadata: Metadata = {
  metadataBase: new URL(origin),
  title: {
    default: 'Verinox | Alan adı, hosting ve bulut sunucu çözümleri',
    template: '%s | Verinox',
  },
  description: 'Alan adınızı yönetin, web sitenizi güvenilir hosting ile yayınlayın ve iş yüklerinizi VDS altyapısında çalıştırın. Verinox hizmetlerini keşfedin.',
  applicationName: 'Verinox',
  openGraph: {
    type: 'website',
    locale: 'tr_TR',
    siteName: 'Verinox',
    title: 'İşletmeniz için güvenilir dijital altyapı | Verinox',
    description: 'Alan adı, hosting, kurumsal e-posta ve VDS çözümlerini tek yerden keşfedin.',
    images: ['/opengraph-image'],
  },
  twitter: { card: 'summary_large_image', images: ['/opengraph-image'] },
  robots: { index: true, follow: true },
};

const nav = [
  ['Alan Adı', '/alan-adi'],
  ['Web Hosting', '/web-hosting'],
  ['VDS Sunucu', '/vds-sunucu'],
  ['E-posta', '/kurumsal-e-posta'],
  ['Yedekleme', '/yedekleme'],
];

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="tr-TR">
      <body>
        <a className="skip-link" href="#main-content">İçeriğe geç</a>
        <div className="announcement">İşiniz büyürken altyapınız yanınızda.</div>
        <header className="site-header">
          <Link className="wordmark" href="/" aria-label="Verinox ana sayfa"><span className="brand-mark">V</span>verinox<span className="brand-dot">.</span></Link>
          <nav className="main-nav" aria-label="Ana gezinme">
            {nav.map(([label, href]) => <Link key={href} href={href}>{label}</Link>)}
          </nav>
          <div className="header-actions"><Link className="support-link" href="/destek">Destek</Link><a className="button button-dark button-small" href={consoleUrl}>Müşteri paneli <span aria-hidden="true">↗</span></a></div>
        </header>
        <nav className="mobile-nav" aria-label="Hizmetler">
          {nav.map(([label, href]) => <Link key={href} href={href}>{label}</Link>)}
        </nav>
        <div id="main-content">{children}</div>
        <footer className="site-footer">
          <div className="footer-main">
            <div className="footer-brand"><Link className="wordmark wordmark-light" href="/"><span className="brand-mark">V</span>verinox<span className="brand-dot">.</span></Link><p>Dijital varlığınız için güvenilir altyapı.</p></div>
            <div><h2>Hizmetler</h2>{nav.map(([label, href]) => <Link key={href} href={href}>{label}</Link>)}</div>
            <div><h2>Yardım</h2><Link href="/destek">Destek merkezi</Link><a href={consoleUrl}>Müşteri paneli</a></div>
            <div><h2>Verinox</h2><Link href="/hakkimizda">Hakkımızda</Link><Link href="/gizlilik">Gizlilik ve KVKK</Link><Link href="/kullanim-kosullari">Kullanım koşulları</Link></div>
          </div>
          <div className="footer-bottom"><span>© {new Date().getFullYear()} Verinox. Tüm hakları saklıdır.</span><span>Türkiye’de işletmeler için tasarlandı.</span></div>
        </footer>
      </body>
    </html>
  );
}
