import type { Metadata } from 'next';
import Link from 'next/link';
import { ArrowRight, ArrowUpRight, Globe2, Mail, PanelsTopLeft, Server } from 'lucide-react';
import styles from './HomePage.module.css';

export const metadata: Metadata = {
  alternates: { canonical: '/' },
  openGraph: {
    title: 'Verinox | Alan adı, hosting ve VDS sunucu',
    locale: 'tr_TR',
    type: 'website',
  },
};

const products = [
  {
    title: 'Alan adı',
    description: 'Yeni bir adres bulun, alan adınızı taşıyın veya DNS ayarlarınızı inceleyin.',
    href: '/domain-sorgulama',
    action: 'Alan adı sorgula',
    Icon: Globe2,
  },
  {
    title: 'Web hosting',
    description: 'cPanel ve NVMe depolama seçeneklerini sitenizin ihtiyacına göre karşılaştırın.',
    href: '/hosting/web-hosting',
    action: 'Paketleri incele',
    Icon: PanelsTopLeft,
  },
  {
    title: 'VDS sunucu',
    description: 'KVM tabanlı sunucularda işlemci, bellek ve disk kaynaklarını karşılaştırın.',
    href: '/sunucu/vds-sunucu',
    action: 'Sunucuları karşılaştır',
    Icon: Server,
  },
  {
    title: 'Kurumsal e-posta',
    description: 'Alan adınıza bağlı posta kutularını ve ekip kapasitesini değerlendirin.',
    href: '/e-posta/kurumsal-e-posta',
    action: 'E-posta paketlerini gör',
    Icon: Mail,
  },
];

const setupSteps = [
  { title: 'Alan adınızı belirleyin', description: 'Yeni kayıt, transfer ve DNS bilgilerine bakın.', Icon: Globe2, href: '/domain-sorgulama' },
  { title: 'Barındırma seçin', description: 'Bir web sitesi için hosting, özel kaynak için VDS.', Icon: Server, href: '/hosting/web-hosting' },
  { title: 'Ekibinizi bağlayın', description: 'Kurumsal e-posta seçeneklerini karşılaştırın.', Icon: Mail, href: '/e-posta/kurumsal-e-posta' },
];

export default function HomePage() {
  const publicUrl = process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr';
  const supportUrl = '/kurumsal/iletisim';
  const structuredData = {
    '@context': 'https://schema.org',
    '@type': 'Organization',
    name: 'Verinox',
    url: publicUrl,
    logo: `${publicUrl}/icon.svg`,
  };

  return (
    <main className={styles.page}>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{ __html: JSON.stringify(structuredData).replace(/</g, '\\u003c') }}
      />

      <section aria-labelledby="home-title" className={styles.hero}>
        <div className={styles.heroCopy}>
          <p className={styles.eyebrow}>Alan adı · hosting · sunucu · e-posta</p>
          <h1 id="home-title">İşinizi internete taşıyan <span>altyapı.</span></h1>
          <p className={styles.heroLead}>
            Alan adınızı bulun, web siteniz için barındırma seçin veya uygulamanızın sunucu kaynaklarını karşılaştırın.
          </p>

          <form action="/domain-sorgulama" className={styles.searchCard} method="get">
            <label htmlFor="home-domain">Önce alan adınızı arayın</label>
            <div className={styles.searchRow}>
              <input autoComplete="url" id="home-domain" name="q" placeholder="ornek.com" required />
              <button type="submit">Sorgula <ArrowRight aria-hidden="true" size={15} /></button>
            </div>
            <small>Kayıt, transfer ve DNS seçenekleri alan adı sayfasında açıklanır.</small>
          </form>

          <div className={styles.heroLinks}>
            <Link className={styles.primaryLink} href="#urunler">Tüm hizmetlere göz at <ArrowRight aria-hidden="true" size={15} /></Link>
            <Link className={styles.secondaryLink} href={supportUrl}>Bize danışın</Link>
          </div>
        </div>

        <aside aria-label="Hizmet seçimi" className={styles.setupCard}>
          <h2 className={styles.setupHeading}>Nereden başlayacağınızı seçin</h2>
          <ol className={styles.setupList}>
            {setupSteps.map(({ title, description, Icon, href }) => (
              <li className={styles.setupItem} key={title}>
                <span className={styles.setupIcon}><Icon aria-hidden="true" size={18} strokeWidth={1.8} /></span>
                <div><strong>{title}</strong><span>{description}</span></div>
                <Link aria-label={title} href={href}><ArrowUpRight aria-hidden="true" size={17} /></Link>
              </li>
            ))}
          </ol>
          <p className={styles.setupNote}>Paket kapsamı, vergi ve yenileme koşullarını ürün sayfasında kontrol edin.</p>
        </aside>
      </section>

      <section aria-labelledby="products-title" className={styles.products} id="urunler">
        <header className={styles.sectionHeader}>
          <div>
            <p className={styles.eyebrow}>Hizmet kataloğu</p>
            <h2 id="products-title">İhtiyacınıza uygun ürünü seçin.</h2>
          </div>
          <p>Her hizmetin özellikleri ve paket seçenekleri ayrı sayfada yer alır. Sipariş öncesi güncel fiyatı ve koşulları doğrulayın.</p>
        </header>

        <div className={styles.productGrid}>
          {products.map(({ title, description, href, action, Icon }) => (
            <Link className={styles.productCard} href={href} key={href}>
              <span className={styles.productIcon}><Icon aria-hidden="true" size={20} strokeWidth={1.8} /></span>
              <h3>{title}</h3>
              <p>{description}</p>
              <span className={styles.cardLink}>{action} <ArrowRight aria-hidden="true" size={14} /></span>
            </Link>
          ))}
        </div>
      </section>

      <section aria-labelledby="clarity-title" className={styles.clarity}>
        <div className={styles.clarityInner}>
          <div>
            <p className={styles.eyebrow}>Satın almadan önce</p>
            <h2 id="clarity-title">Koşulları açıkça görün.</h2>
            <p className={styles.clarityIntro}>
              Hizmet seçerken paket adının yanında kapasiteyi, ödeme dönemini ve desteğin kapsamını da karşılaştırın.
            </p>
          </div>
          <ul className={styles.clarityList}>
            <li><strong>Paket</strong><span>Kaynakları, sınırları ve dâhil olan özellikleri ürün sayfasında inceleyin.</span></li>
            <li><strong>Fiyat</strong><span>KDV, ödeme dönemi ve yenileme tutarını sipariş ekranında teyit edin.</span></li>
            <li><strong>Destek</strong><span>Genel ve teknik talepler için iletişim kanallarını kullanın.</span></li>
          </ul>
        </div>
      </section>

      <section aria-labelledby="contact-title" className={styles.contact}>
        <div>
          <p className={styles.eyebrow}>Birlikte değerlendirelim</p>
          <h2 id="contact-title">Hangi hizmetin uygun olduğundan emin değil misiniz?</h2>
          <p>İhtiyacınızı anlatın; doğru kategoriye yönlenmeniz için ekibimizle iletişime geçin.</p>
        </div>
        <Link className={styles.contactLink} href={supportUrl}>İletişim bilgileri <ArrowUpRight aria-hidden="true" size={16} /></Link>
      </section>
    </main>
  );
}
