import Link from 'next/link';
import type { Metadata } from 'next';

export const metadata: Metadata = {
  alternates: { canonical: '/' },
  openGraph: { title: 'Verinox | Alan adı, hosting ve bulut sunucu çözümleri', locale: 'tr_TR', type: 'website' },
};

const services = [
  { icon: '↗', title: 'Alan adı', href: '/alan-adi', body: 'Markanıza uygun alan adını bulun; DNS, transfer ve yenileme süreçlerinizi tek yerden yönetin.' },
  { icon: '⌂', title: 'Web hosting', href: '/web-hosting', body: 'Linux, WordPress ve bayi hosting seçenekleriyle sitenizi güvenilir altyapıda yayınlayın.' },
  { icon: '▣', title: 'VDS sunucu', href: '/vds-sunucu', body: 'Kaynakları size ayrılmış sanal sunucularla uygulamalarınıza alan açın.' },
  { icon: '✉', title: 'Kurumsal e-posta', href: '/kurumsal-e-posta', body: 'Alan adınızla uyumlu iş e-postaları ve ekip iletişimi için doğru temeli kurun.' },
  { icon: '⟳', title: 'Yedekleme', href: '/yedekleme', body: 'Yedekleme planları ve geri yükleme seçenekleri hakkında ekibimizden bilgi alın.' },
  { icon: '◌', title: 'Destek', href: '/destek', body: 'Hesabınız, hizmetleriniz ve teknik konular için doğru destek kanalına ulaşın.' },
];

export default function HomePage() {
  const consoleUrl = process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr';
  const structuredData = {
    '@context': 'https://schema.org',
    '@type': 'Organization',
    name: 'Verinox',
    url: process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr',
    logo: `${process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr'}/icon.svg`,
  };
  return <main>
    <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(structuredData).replace(/</g, '\\u003c') }} />
    <section className="hero">
      <div>
        <div className="eyebrow">İşletmeler için dijital altyapı</div>
        <h1>Dijital dünyada<br />sağlam bir <em>yeriniz</em> olsun.</h1>
        <p className="hero-copy">Alan adından web hosting’e ve sanal sunuculara kadar, çevrimiçi işinizi büyütmek için gereken altyapıyı sade ve güvenilir biçimde yönetin.</p>
        <div className="hero-actions"><a className="button button-dark" href="#hizmetler">Hizmetleri keşfedin <span aria-hidden="true">→</span></a><Link className="text-link" href="/destek">Uzmanımıza danışın</Link></div>
        <div className="trust-row"><span className="trust-item"><span className="trust-icon">✓</span>Güvenilir altyapı</span><span className="trust-item"><span className="trust-icon">↻</span>Kolay yönetim</span><span className="trust-item"><span className="trust-icon">♡</span>İnsan odaklı destek</span></div>
      </div>
      <div className="hero-art" aria-hidden="true"><div className="orb"/><div className="orbit"/><div className="orbit two"/><div className="server-card"><div className="server-top"><span>VERINOX CLOUD</span><span className="status">Sistem durumu</span></div><h3>Altyapınız hazır.</h3><div className="server-metric"><span>Alan adı</span><b>Kolay yönetim</b></div><div className="server-metric"><span>Hosting</span><b>Esnek kaynaklar</b></div><div className="server-metric"><span>Destek</span><b>Yanınızda</b></div></div></div>
    </section>
    <section className="section" id="hizmetler"><div className="section-heading"><div className="eyebrow" style={{ justifyContent: 'center' }}>Tek yerde, ihtiyacınız olanlar</div><h2>İşinizi ileri taşıyan<br/>hizmetleri seçin.</h2><p>İhtiyacınız olan hizmeti bulun ve özelliklerini inceleyin. Güncel fiyat ve uygunluk bilgileri müşteri panelinde görüntülenir.</p></div><div className="service-grid">{services.map((service) => <Link className="service-card" key={service.href} href={service.href}><span className="service-icon">{service.icon}</span><span className="card-arrow" aria-hidden="true">↗</span><h3>{service.title}</h3><p>{service.body}</p></Link>)}</div></section>
    <section className="band"><div><div className="eyebrow">Daha az karmaşa, daha çok odak</div><h2>Tek panelden<br/>kontrol sizde.</h2><p>Alan adlarınızı ve Verinox hizmetlerinizi müşteri panelinde bir arada görüntüleyin. Sipariş ve yenileme adımlarını onaylamadan önce koşulları inceleyin.</p><a className="button button-dark" href={consoleUrl}>Müşteri paneline gidin <span aria-hidden="true">↗</span></a></div><div className="band-list"><div><span className="check">✓</span> Alan adı ve hizmetlerinizi görüntüleyin</div><div><span className="check">✓</span> Destek taleplerinizi takip edin</div><div><span className="check">✓</span> Yenileme ve hesap bilgilerinizi yönetin</div><div><span className="check">✓</span> Yeni hizmetler hakkında bilgi alın</div></div></section>
    <section className="cta"><h2>İşiniz için doğru başlangıcı yapın.</h2><p>Hangi altyapının size uygun olduğundan emin değil misiniz? İhtiyacınızı anlatın, ekibimiz birlikte değerlendirsin.</p><Link className="button button-light" href="/destek">Verinox ile iletişime geçin <span aria-hidden="true">→</span></Link></section>
  </main>;
}
