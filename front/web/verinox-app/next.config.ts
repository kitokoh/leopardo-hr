import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  // package-lock.json lives at the monorepo root. Pin Turbopack to this app so
  // the parent Leopardo `src/proxy.ts` cannot become an entry point here.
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
      { source: '/hosting/linux-hosting', destination: '/hosting/web-hosting', permanent: true },
      { source: '/sunucu/yonetilen-sunucu', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/vps-sunucu', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/ddos-korumasi', destination: '/sunucu/vds-sunucu', permanent: true },
      { source: '/sunucu/yedekleme-alani', destination: '/yedekleme', permanent: true },
      { source: '/e-posta', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/e-posta/mail-hosting', destination: '/e-posta/kurumsal-e-posta', permanent: true },
      { source: '/e-posta/e-posta-tasima', destination: '/e-posta/kurumsal-e-posta', permanent: true },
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
