import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import ContactForm from '@/components/ContactForm';
import Link from 'next/link';

type CorporatePage = { title: string; eyebrow: string; description: string; sections: { heading: string; body: string }[] };

const pages: Record<string, CorporatePage> = {
  hakkimizda: {
    title: 'Hakkımızda', eyebrow: 'Verinox', description: 'Verinox, işletmelerin alan adı ve çevrimiçi altyapı ihtiyaçlarını anlaşılır hizmet kapsamı ve tek bir dijital deneyim altında ele alır.',
    sections: [
      { heading: 'Hizmet yaklaşımı', body: 'Alan adı, hosting, sunucu, e-posta ve yedekleme ihtiyaçları farklı operasyon ve güvenlik sorumlulukları taşır. Her hizmetin kapsamı, yenileme koşulları, destek kanalı ve sağlayıcı bağımlılığı satın alma öncesinde açıkça belirtilmelidir.' },
      { heading: 'Şeffaflık', body: 'Fiyat, kapasite veya sağlayıcı durumu doğrulanmadığında bu bilgi sipariş vaadi olarak sunulmamalıdır. İşletme bilgileri ve resmi iletişim kanalları ticari bilgiler sayfasında yer alır.' },
    ],
  },
  'ticari-bilgiler': {
    title: 'Ticari bilgiler', eyebrow: 'Resmi işletme bilgileri', description: 'Verinox markasına ilişkin işletme ve resmi iletişim bilgileri.',
    sections: [
      { heading: 'İşletme bilgileri', body: 'Ticari unvan: Atacan Cengiz - Verinox Bilişim Hizmetleri. İşletme türü: şahıs işletmesi. Adres: Ören Mah. Cumhuriyet Cad. No:1, Milas / Muğla. Vergi dairesi: Milas Vergi Dairesi. Vergi numarası: 2051053136.' },
      { heading: 'İletişim', body: 'Telefon: 0850 335 11 04. Genel e-posta: info@verinox.com.tr. Web: verinox.com.tr. Kötüye kullanım bildirimi: abuse@verinox.com.tr.' },
      { heading: 'Yer sağlayıcılığı bildirimi', body: 'Verinox’un mevcut ticari sayfası 5651 sayılı Kanun kapsamında BTK yer sağlayıcılığı bildirimini beyan eder. Resmi kayıt durumunu doğrulamak için BTK’nın yer sağlayıcı listesi kullanılmalıdır.' },
    ],
  },
  altyapimiz: {
    title: 'Altyapı ve hizmet yaklaşımı', eyebrow: 'Operasyon ilkeleri', description: 'Hizmet sağlayıcıları, veri koruma ve çalışma hedefleri doğrulanabilir sözleşmelerle tanımlanır.',
    sections: [
      { heading: 'Sağlayıcı şeffaflığı', body: 'Alan adı kayıt operatörü, hosting paneli, e-posta platformu, sanallaştırma altyapısı ve yedekleme sağlayıcısı hizmet sözleşmesinde açıklanmalıdır. Güncel sağlayıcı ve kapasite bilgisi teyit edilmeden belirli bir veri merkezi, SLA veya performans garantisi verilmez.' },
      { heading: 'Veri ve süreklilik', body: 'Hizmet tasarımında erişim yetkileri, veri aktarımı, yedeklerin bağımsız saklanması ve geri yükleme yöntemi birlikte ele alınır. Yedekleme işi tamamlandı sinyali tek başına geri yükleme başarısını kanıtlamaz.' },
      { heading: 'Hizmet durumu', body: 'Kesinti ve bakım bilgileri olay bazında yayımlanmalı; geçmiş bir duyuru güncel durum kanıtı sayılmamalıdır. Güncel olay kaydı bulunmadığında destek kanalından doğrulama istenebilir.' },
    ],
  },
};

export function generateStaticParams() { return [...Object.keys(pages), 'iletisim'].map((section) => ({ section })); }

export async function generateMetadata({ params }: { params: Promise<{ section: string }> }): Promise<Metadata> {
  const { section } = await params;
  if (section === 'iletisim') return { title: 'İletişim | Verinox', description: 'Verinox satış, teknik destek, muhasebe ve kötüye kullanım iletişim kanalları.', alternates: { canonical: '/kurumsal/iletisim' }, openGraph: { title: 'İletişim | Verinox', locale: 'tr_TR', type: 'website' } };
  const page = pages[section];
  return page ? { title: `${page.title} | Verinox`, description: page.description, alternates: { canonical: `/kurumsal/${section}` }, openGraph: { title: `${page.title} | Verinox`, description: page.description, locale: 'tr_TR', type: 'website' } } : { title: 'Sayfa bulunamadı', robots: { index: false, follow: false } };
}

export default async function CorporatePage({ params }: { params: Promise<{ section: string }> }) {
  const { section } = await params;
  if (section === 'iletisim') return <main><section className="page-hero"><div className="eyebrow">Kurumsal</div><h1>İletişim</h1><p>Satış öncesi sorularınız, genel talepleriniz ve mevcut hizmetlerle ilgili yardım için bize ulaşın. Müşteri portalında henüz destek kaydı ve talep takibi bulunmadığından teknik konularda telefon veya e-posta kanallarını kullanabilirsiniz.</p></section><article className="page-content"><section><h2>Doğrudan iletişim</h2><dl className="company-details"><div><dt>Telefon</dt><dd><a href="tel:+908503351104">0850 335 11 04</a></dd></div><div><dt>Genel</dt><dd><a href="mailto:info@verinox.com.tr">info@verinox.com.tr</a></dd></div><div><dt>Muhasebe</dt><dd><a href="mailto:muhasebe@verinox.com.tr">muhasebe@verinox.com.tr</a></dd></div><div><dt>Kötüye kullanım bildirimi</dt><dd><a href="mailto:abuse@verinox.com.tr">abuse@verinox.com.tr</a></dd></div><div><dt>Merkez adresi</dt><dd>Ören Mah. Cumhuriyet Cad. No:1, Milas / Muğla</dd></div></dl></section><section><h2>İletişim formu</h2><p>Form, e-posta adresinizi ve mesajınızı iletişim kaydı olarak oluşturur. Acil hizmet sorunlarında telefon veya e-posta kanalını kullanın. Parola, ödeme kartı bilgisi, özel anahtar veya alan adı transfer kodu göndermeyin.</p><ContactForm /><div className="page-note">Formun açılması için API adresi, özel ingest anahtarı, yasal metin ve gerçek talep yönlendirme süreci doğrulanmalıdır. Varsayılan olarak gönderimler kapalıdır. Aydınlatma metni yayına alınmadan önce gerçek veri akışlarına göre hukuk danışmanı tarafından doğrulanmalıdır.</div></section></article></main>;

  const page = pages[section];
  if (!page) notFound();
  return <main><section className="page-hero"><div className="eyebrow">{page.eyebrow}</div><h1>{page.title}</h1><p>{page.description}</p></section><article className="page-content">{page.sections.map((item) => <section key={item.heading}><h2>{item.heading}</h2><p>{item.body}</p></section>)}{section === 'ticari-bilgiler' && <div className="page-note">Ticari ve vergi bilgileri yayımdan önce işletme sahibi tarafından teyit edilmelidir. <a href="https://internet.btk.gov.tr/yer-saglayici-listesi?q=verinox" target="_blank" rel="noopener noreferrer">BTK yer sağlayıcı listesini açın ↗</a></div>}<p><Link className="text-link" href="/kurumsal/iletisim">Verinox ile iletişime geçin ↗</Link></p></article></main>;
}
