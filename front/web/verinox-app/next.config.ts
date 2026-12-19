import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  // Keep this app isolated from the parent Leopardo surface in src/.
  turbopack: { root: process.cwd() },
  poweredByHeader: false,
  compress: true,
  async redirects() {
    const consoleUrl = (process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr').replace(/\/+$/, '');
    return [
      { source: '/web-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/vds-sunucu', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/kurumsal-e-posta', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/domain/whois-sorgulama', destination: '/alan-adi', permanent: true },
      { source: '/domain/dns-yonetimi', destination: '/alan-adi', permanent: true },
      { source: '/domain/com-domain', destination: '/domain-sorgulama', permanent: true },
      { source: '/domain/alan-adi-pazari', destination: '/domain-sorgulama', permanent: true },
      { source: '/domain/domain-prosedurleri', destination: '/alan-adi', permanent: true },
      { source: '/domain/domain-transfer', destination: '/alan-adi', permanent: true },
      { source: '/domain/indirimli-uzantilar', destination: '/domain-sorgulama', permanent: true },
      { source: '/hosting/linux-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/hosting/ekonomik-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/hosting/kurumsal-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/hosting/wordpress-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/hosting/reseller-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/hosting/windows-hosting', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/hosting/windows-reseller-hosting', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/sunucu/yonetilen-sunucu', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/vps-sunucu', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/ddos-korumasi', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/yedekleme-alani', destination: '/yedekleme', permanent: true },
      { source: '/sunucu/amd-ryzen-sunucu', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/sunucu/colocation', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/sunucu/almanya-colocation', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/sunucu/sunucu-barindirma', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/e-posta', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/e-posta/mail-hosting', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/e-posta/e-posta-tasima', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/ssl/standart-ssl', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/ssl/kurumsal-ssl', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/ssl/wildcard-ssl', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/ssl/ssl-nedir', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/ssl/ssl-kurulumu', destination: '/kurumsal/iletisim', permanent: true },
      { source: '/panel', destination: `${consoleUrl}/`, permanent: true },
      { source: '/panel/giris', destination: `${consoleUrl}/giris`, permanent: true },
    ];
  },
  async headers() {
    return [{
      source: '/:path*',
      headers: [
        { key: 'X-Content-Type-Options', value: 'nosniff' },
        { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
        { key: 'X-Frame-Options', value: 'DENY' },
        { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
      ],
    }];
  },
};

export default nextConfig;
