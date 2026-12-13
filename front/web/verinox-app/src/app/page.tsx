import Link from 'next/link';
import type { Metadata } from 'next';

export const metadata: Metadata = {
  alternates: { canonical: '/' },
  openGraph: { title: 'Verinox | Alan adı, hosting ve bulut sunucu çözümleri', locale: 'tr_TR', type: 'website' },
};

const services = [
  { icon: '↗', title: 'Alan adı', href: '/alan-adi', body: 'Alan adı arama, tescil, transfer ve DNS yönetimi.' },
  { icon: '⌂', title: 'Web hosting', href: '/hosting/web-hosting', body: 'cPanel hosting paketleri, NVMe alanı ve site sayısı.' },
  { icon: '▣', title: 'VDS sunucu', href: '/sunucu/vds-sunucu', body: 'İstanbul lokasyonlu KVM sunucular ve ayrılmış kaynaklar.' },
  { icon: '✉', title: 'Kurumsal e-posta', href: '/e-posta/kurumsal-e-posta', body: 'Posta kutusu, ekip kapasitesi ve alan adı e-postası.' },
  { icon: '◇', title: 'SSL sertifikası', href: '/bilgi-bankasi/ucretsiz-ssl-ve-https-yonlendirme', body: 'HTTPS, TLS ve sertifika yönetimi hakkında bilgi alın.' },
  { icon: '◌', title: 'Destek merkezi', href: '/destek', body: 'Teknik rehberler, iletişim ve müşteri yardımı.' },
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
        <div className="eyebrow">İşletmeniz için dijital altyapı</div>
        <h1>Dijital dünyadaki<br />yerinizi <em>kurun.</em></h1>
        <p className="hero-copy">Alan adından sunucuya, web siteniz ve ekibiniz için ihtiyaç duyduğunuz altyapıyı tek yerde keşfedin.</p>
        <form className="home-domain-search" action="/domain-sorgulama" method="get"><label htmlFor="home-domain">Alan adınızı arayın</label><div><input id="home-domain" name="q" placeholder="markaniz.com"/><button aria-label="Alan adını incele" type="submit">→</button></div><small>Yeni kayıt · Transfer · DNS</small></form>
        <div className="hero-actions"><a className="button button-dark" href="#hizmetler">Tüm ürünleri keşfedin <span aria-hidden="true">→</span></a><Link className="text-link" href="/destek">Uzmanımıza danışın</Link></div>
        <div className="trust-row"><span className="trust-item"><span className="trust-icon">✓</span>Açık hizmet kapsamı</span><span className="trust-item"><span className="trust-icon">↻</span>Güvenli hesap sınırları</span><span className="trust-item"><span className="trust-icon">♡</span>İnsan odaklı iletişim</span></div>
      </div>
      <div className="hero-art" aria-hidden="true"><div className="orb"/><div className="orbit"/><div className="orbit two"/><div className="server-card"><div className="server-top"><span>VERINOX</span><span>Altyapı hizmetleri</span></div><h3>İşinizi büyütün.</h3><div className="server-metric"><span>Domain</span><b>Kimliğinizi oluşturun</b></div><div className="server-metric"><span>Hosting</span><b>Sitenizi yayınlayın</b></div><div className="server-metric"><span>VDS</span><b>İş yükünüzü yönetin</b></div></div></div>
    </section>
    <section className="section" id="hizmetler"><div className="section-heading"><div className="eyebrow" style={{ justifyContent: 'center' }}>Dijital altyapı tek yerde</div><h2>İşletmenize gereken<br/>hizmetleri seçin.</h2><p>Alan adı, hosting, VDS ve kurumsal e-posta seçeneklerini inceleyin; paket kapsamını ve koşullarını satın almadan önce karşılaştırın.</p></div><div className="service-grid">{services.map((service) => <Link className="service-card" key={service.href} href={service.href}><span className="service-icon">{service.icon}</span><span className="card-arrow" aria-hidden="true">↗</span><h3>{service.title}</h3><p>{service.body}</p></Link>)}</div></section>
    <section className="band"><div><div className="eyebrow">Müşteri hesabı</div><h2>Üyelikleriniz,<br/>güvenli erişimle.</h2><p>Müşteri panelinden profilinizi ve parolanızı yönetin, ayrıca size bağlı müşteri hesaplarını görüntüleyin. Alan adı işlemleri, siparişler, faturalar ve destek kayıtları ilgili API ve sağlayıcı işlevleri geliştikçe açılacaktır.</p><a className="button button-dark" href={consoleUrl}>Müşteri paneline gidin <span aria-hidden="true">↗</span></a></div><div className="band-list"><div><span className="check">✓</span> Üyelikler API tarafından sunucu tarafında doğrulanır</div><div><span className="check">✓</span> Profil ve parola panelden yönetilir</div><div><span className="check">✓</span> Ürün koşulları sağlayıcı doğrulanmadan satış vaadi taşımaz</div><div><span className="check">✓</span> Genel sorular için iletişim formu kullanılabilir</div></div></section>
    <section className="cta"><h2>İşiniz için doğru başlangıcı yapın.</h2><p>Hangi altyapının size uygun olduğundan emin değil misiniz? İhtiyacınızı anlatın, ekibimiz birlikte değerlendirsin.</p><Link className="button button-light" href="/destek">Verinox ile iletişime geçin <span aria-hidden="true">→</span></Link></section>
  </main>;
}
