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
      { source: '/domain-sorgulama', destination: '/alan-adi', permanent: true },
      { source: '/domain/domain-fiyatlari', destination: '/alan-adi', permanent: true },
      { source: '/domain/whois-sorgulama', destination: '/alan-adi', permanent: true },
      { source: '/domain/dns-yonetimi', destination: '/alan-adi', permanent: true },
      { source: '/hosting/web-hosting', destination: '/web-hosting', permanent: true },
      { source: '/sunucu/vds-sunucu', destination: '/vds-sunucu', permanent: true },
      { source: '/sunucu/yonetilen-sunucu', destination: '/vds-sunucu', permanent: true },
      { source: '/e-posta/kurumsal-e-posta', destination: '/kurumsal-e-posta', permanent: true },
      { source: '/e-posta/mail-hosting', destination: '/kurumsal-e-posta', permanent: true },
      { source: '/bilgi-bankasi/destek-talebi-acma', destination: '/destek', permanent: true },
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
