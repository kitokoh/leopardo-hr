import type { NextConfig } from 'next';

const config: NextConfig = {
  turbopack: { root: process.cwd() },
  poweredByHeader: false,
  compress: true,
  async redirects() {
    return [
      { source: '/', destination: '/giris', permanent: false },
      { source: '/login', destination: '/giris', permanent: true },
      { source: '/account', destination: '/hesap', permanent: true },
    ];
  },
  async headers() {
    return [{
      source: '/:path*',
      headers: [
        { key: 'X-Content-Type-Options', value: 'nosniff' },
        { key: 'X-Frame-Options', value: 'DENY' },
        { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
        { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
        { key: 'Cache-Control', value: 'no-store' },
      ],
    }];
  },
};

export default config;
