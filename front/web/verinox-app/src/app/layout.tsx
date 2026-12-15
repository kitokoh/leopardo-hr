import type { Metadata } from 'next';
import Link from 'next/link';
import './globals.css';
import './editorial.css';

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

const menus = [
  { label: 'Domain', items: [['Alan adı sorgulama', '/domain-sorgulama'], ['Alan adı fiyatları', '/domain/domain-fiyatlari'], ['Alan adı yönetimi', '/alan-adi']] },
  { label: 'Hosting', items: [['Web hosting', '/hosting/web-hosting'], ['Yedekleme', '/yedekleme']] },
  { label: 'Sunucu', items: [['VDS sunucu', '/sunucu/vds-sunucu'], ['Sunucu rehberleri', '/bilgi-bankasi']] },
  { label: 'E-posta', items: [['Kurumsal e-posta', '/e-posta/kurumsal-e-posta'], ['E-posta rehberleri', '/bilgi-bankasi']] },
  { label: 'SSL', items: [['SSL ve HTTPS', '/bilgi-bankasi/ucretsiz-ssl-ve-https-yonlendirme']] },
  { label: 'Kurumsal', items: [['Hakkımızda', '/kurumsal/hakkimizda'], ['İletişim', '/kurumsal/iletisim']] },
];

export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) {
  return (
    <html lang="tr-TR">
      <body>
        <a className="skip-link" href="#main-content">İçeriğe geç</a>
        <div className="announcement"><span>7/24 destek</span><Link href="/blog">Blog</Link><Link href="/duyurular">Duyurular</Link><Link href="/bilgi-bankasi">Yardım merkezi</Link><span className="announcement-spacer"/><Link href="/kurumsal/iletisim">Bize ulaşın</Link></div>
        <header className="site-header">
          <Link className="wordmark" href="/" aria-label="Verinox ana sayfa"><span className="brand-mark">V</span>verinox<span className="brand-dot">.</span></Link>
          <nav className="main-nav" aria-label="Ana gezinme">
            {menus.map((menu) => <details className="nav-menu" key={menu.label}><summary>{menu.label}</summary><div className="nav-dropdown">{menu.items.map(([label, href]) => <Link key={href} href={href}>{label}<span aria-hidden="true">↗</span></Link>)}</div></details>)}
          </nav>
          <div className="header-actions"><Link className="support-link" href="/destek">Destek</Link><a className="button button-dark button-small" href={consoleUrl}>Müşteri paneli <span aria-hidden="true">↗</span></a></div>
        </header>
        <nav className="mobile-nav" aria-label="Hizmetler">
          {menus.map((menu) => <Link key={menu.label} href={menu.items[0][1]}>{menu.label}</Link>)}
        </nav>
        <div id="main-content">{children}</div>
        <footer className="site-footer">
          <div className="footer-main">
            <div className="footer-brand"><Link className="wordmark wordmark-light" href="/"><span className="brand-mark">V</span>verinox<span className="brand-dot">.</span></Link><p>Dijital varlığınız için güvenilir altyapı.</p></div>
            <div><h2>Hizmetler</h2>{menus.map((menu) => <Link key={menu.label} href={menu.items[0][1]}>{menu.label}</Link>)}<Link href="/domain/domain-fiyatlari">Alan adı fiyatları</Link></div>
            <div><h2>Yardım</h2><Link href="/destek">Destek merkezi</Link><Link href="/bilgi-bankasi">Bilgi bankası</Link><Link href="/blog">Teknik rehberler</Link><Link href="/duyurular">Duyurular</Link><a href={consoleUrl}>Müşteri paneli</a></div>
            <div><h2>Verinox</h2><Link href="/kurumsal/hakkimizda">Hakkımızda</Link><Link href="/kurumsal/ticari-bilgiler">Ticari bilgiler</Link><Link href="/kurumsal/iletisim">İletişim</Link><Link href="/gizlilik">Gizlilik ve KVKK</Link><Link href="/kullanim-kosullari">Kullanım koşulları</Link></div>
          </div>
          <div className="footer-bottom"><span>© {new Date().getFullYear()} Verinox. Tüm hakları saklıdır.</span><span>Türkiye’de işletmeler için tasarlandı.</span></div>
        </footer>
      </body>
    </html>
  );
}
