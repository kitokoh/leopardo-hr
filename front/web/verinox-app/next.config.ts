import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  // package-lock.json lives at the monorepo root. Pin Turbopack to this app so
  // the parent Leopardo `src/proxy.ts` cannot become an entry point here.
  turbopack: { root: process.cwd() },
  poweredByHeader: false,
  compress: true,
  async redirects() {
    return [
      { source: '/domain-sorgulama', destination: '/alan-adi', permanent: true },
      { source: '/hosting/web-hosting', destination: '/web-hosting', permanent: true },
      { source: '/sunucu/vds-sunucu', destination: '/vds-sunucu', permanent: true },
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
