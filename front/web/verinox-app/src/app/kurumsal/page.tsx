import type { Metadata } from 'next';
import Link from 'next/link';

export const metadata: Metadata = { title: 'Kurumsal | Verinox', description: 'Verinox hakkında, işletme bilgileri, iletişim ve altyapı yaklaşımı.', alternates: { canonical: '/kurumsal' }, openGraph: { title: 'Kurumsal | Verinox', locale: 'tr_TR', type: 'website' } };

const pages = [
  { href: '/kurumsal/hakkimizda', title: 'Hakkımızda', description: 'Verinox’un ürün yaklaşımını ve hizmet kapsamını öğrenin.' },
  { href: '/kurumsal/ticari-bilgiler', title: 'Ticari bilgiler', description: 'İşletme unvanı, adres ve resmi iletişim bilgileri.' },
  { href: '/kurumsal/iletisim', title: 'İletişim', description: 'Satış, teknik destek, muhasebe ve kötüye kullanım bildirim kanalları.' },
  { href: '/kurumsal/altyapimiz', title: 'Altyapı yaklaşımı', description: 'Hizmet sağlayıcıları, güvenlik ve operasyon ilkeleri.' },
];

export default function CorporateIndexPage() {
  return <main><section className="page-hero"><div className="eyebrow">Verinox</div><h1>Kurumsal bilgiler</h1><p>İşletme, iletişim ve hizmet altyapısına ilişkin doğrulanabilir bilgiler.</p></section><section className="editorial-index">{pages.map((page) => <article className="editorial-card" key={page.href}><h2><Link href={page.href}>{page.title}</Link></h2><p>{page.description}</p><Link className="editorial-more" href={page.href}>Sayfayı görüntüleyin →</Link></article>)}</section></main>;
}
