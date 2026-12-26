export type SiteLink = {
  label: string;
  href: string;
};

export type SiteLinkGroup = {
  title: string;
  links: SiteLink[];
};

export const primaryNavigation: SiteLink[] = [
  { label: 'Alan adı', href: '/alan-adi' },
  { label: 'Hosting', href: '/hosting/web-hosting' },
  { label: 'VDS sunucu', href: '/sunucu/vds-sunucu' },
  { label: 'E-posta', href: '/e-posta/kurumsal-e-posta' },
  { label: 'Yardım', href: '/bilgi-bankasi' },
];

export const footerGroups: SiteLinkGroup[] = [
  {
    title: 'Hizmetler',
    links: [
      { label: 'Alan adı', href: '/alan-adi' },
      { label: 'Web hosting', href: '/hosting/web-hosting' },
      { label: 'VDS sunucu', href: '/sunucu/vds-sunucu' },
      { label: 'Kurumsal e-posta', href: '/e-posta/kurumsal-e-posta' },
    ],
  },
  {
    title: 'Kaynaklar',
    links: [
      { label: 'Bilgi bankası', href: '/bilgi-bankasi' },
      { label: 'Blog', href: '/blog' },
      { label: 'Duyurular', href: '/duyurular' },
      { label: 'Yedekleme', href: '/yedekleme' },
    ],
  },
  {
    title: 'Verinox',
    links: [
      { label: 'Hakkımızda', href: '/kurumsal/hakkimizda' },
      { label: 'Ticari bilgiler', href: '/kurumsal/ticari-bilgiler' },
      { label: 'İletişim', href: '/kurumsal/iletisim' },
      { label: 'Müşteri paneli', href: 'https://panel.verinox.com.tr' },
    ],
  },
];
