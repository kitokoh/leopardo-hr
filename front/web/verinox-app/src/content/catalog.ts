export type ProductPlan = {
  name: string;
  price?: string;
  unit?: string;
  features: string[];
};

// Product details transcribed from Verinox's public product pages on 19 Dec 2026.
// These are reference offers, not a live quote; checkout and current availability
// must be confirmed by the commerce provider before an order is accepted.
export const productCatalog = {
  hosting: {
    title: 'Web hosting',
    eyebrow: 'Hosting Linux · cPanel',
    intro: 'Web alanınızı NVMe depolama, cPanel yönetimi ve ücretsiz SSL ile yayınlayın. İhtiyacınız olan site sayısına göre paketinizi seçin.',
    highlights: ['cPanel kontrol paneli', 'NVMe depolama', 'PHP 7.4–8.3 desteği', 'MySQL / MariaDB', 'Ücretsiz SSL', 'Otomatik yedekleme'],
    plans: [
      { name: 'Web Starter', price: '₺49', unit: '/ay', features: ['1 web sitesi', '10 GB NVMe depolama', 'cPanel', 'Ücretsiz SSL'] },
      { name: 'Web Booster', price: '₺69', unit: '/ay', features: ['5 web sitesi', '30 GB NVMe depolama', 'cPanel', 'Ücretsiz SSL'] },
      { name: 'Web Turbo', price: '₺99', unit: '/ay', features: ['10 web sitesi', 'Sınırsız NVMe alanı*', 'cPanel', 'Ücretsiz SSL'] },
      { name: 'Web Maximum', price: '₺129', unit: '/ay', features: [] },
    ],
    footnote: '* Sınırsız alan kullanım koşullarına tabidir. Gözlemlenen aylık fiyatlar KDV hariç referans değerleridir; paket kapsamı, kullanılabilirlik ve yenileme tutarı sipariş öncesi sağlayıcıda doğrulanmalıdır.',
  },
  vds: {
    title: 'VDS sunucu',
    eyebrow: 'KVM · İstanbul',
    intro: 'KVM sanallaştırma, root erişimi ve ayrılmış kaynaklarla iş yüklerinizi çalıştırın. İşletim sistemi ve yönetim sorumluluğunu sipariş öncesi belirleyin.',
    highlights: ['KVM sanallaştırma', 'İstanbul lokasyonu', 'Root erişimi', '1 Gbps ağ bağlantısı', 'DDoS koruma', 'İşletim sistemi kurulumu'],
    plans: [
      { name: 'TR-VDS 1', price: '₺170', unit: '/ay', features: ['1 vCPU', '2 GB RAM', '20 GB disk'] },
      { name: 'TR-VDS 2', price: '₺219', unit: '/ay', features: ['2 vCPU', '4 GB RAM', '40 GB disk'] },
      { name: 'TR-VDS 3', price: '₺315', unit: '/ay', features: ['4 vCPU', '6 GB RAM', '60 GB disk'] },
      { name: 'TR-VDS 4', price: '₺395', unit: '/ay', features: ['4 vCPU', '8 GB RAM', '100 GB disk'] },
      { name: 'TR-VDS 5', price: '₺580', unit: '/ay', features: ['6 vCPU', '12 GB RAM', '140 GB disk'] },
      { name: 'TR-VDS 6', price: '₺940', unit: '/ay', features: ['6 vCPU', '16 GB RAM', '160 GB disk'] },
      { name: 'TR-VDS 7', price: '₺1.180', unit: '/ay', features: [] },
      { name: 'TR-VDS 8', price: '₺1.875', unit: '/ay', features: [] },
    ],
    footnote: 'Gözlemlenen aylık fiyatlar KDV hariç referans değerleridir. Kaynak stoku, trafik koşulları ve yenileme fiyatı ödeme öncesi doğrulanır.',
  },
  email: {
    title: 'Kurumsal e-posta',
    eyebrow: 'E-posta barındırma',
    intro: 'Kurumsal alan adınızla e-posta hesapları açın. Posta kutusu kotasını, kullanıcı sayısını ve alan adı ihtiyacınızı birlikte değerlendirin.',
    highlights: ['Ücretsiz taşıma desteği', 'Spam ve virüs koruması', 'Webmail erişimi', 'SSL ile güvenli bağlantı', 'SPF, DKIM ve DMARC yapılandırma rehberi'],
    plans: [
      { name: 'Mail 5', price: '₺99', unit: '/ay', features: ['5 hesap', 'Hesap başına 10 GB', '1 alan adı', 'Saatte 100 gönderim'] },
      { name: 'Mail 10', price: '₺179', unit: '/ay', features: ['10 hesap', 'Hesap başına 25 GB', '1 alan adı', 'Saatte 250 gönderim'] },
      { name: 'Mail 25', price: '₺399', unit: '/ay', features: ['25 hesap', 'Hesap başına 50 GB', '3 alan adı', 'Saatte 500 gönderim'] },
      { name: 'Mail 50', price: '₺699', unit: '/ay', features: [] },
    ],
    footnote: 'Gözlemlenen aylık fiyatlar KDV hariç referans değerleridir. Plan kapsamı ve güncel yenileme koşulları sağlayıcıda teyit edilmelidir.',
  },
} satisfies Record<string, { title: string; eyebrow: string; intro: string; highlights: string[]; plans: ProductPlan[]; footnote: string }>;
