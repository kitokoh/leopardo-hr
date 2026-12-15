import type { Metadata } from 'next';
import Link from 'next/link';

export const metadata: Metadata = { title: 'Sayfa bulunamadı', robots: { index: false, follow: false, noarchive: true } };

export default function NotFound() {
  return <main><section className="page-hero"><div className="eyebrow">404 · Sayfa bulunamadı</div><h1>Aradığınız sayfaya ulaşamıyoruz.</h1><p>Bağlantı değişmiş veya sayfa kaldırılmış olabilir. Hizmetleri inceleyebilir ya da ekibimizle iletişime geçebilirsiniz.</p><div className="hero-actions"><Link className="button button-dark" href="/">Ana sayfaya dön</Link><Link className="text-link" href="/kurumsal/iletisim">İletişim</Link></div></section></main>;
}
