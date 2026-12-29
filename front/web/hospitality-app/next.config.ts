import path from 'node:path';
import type { NextConfig } from 'next';

/**
 * This app owns its Next.js build and deployment, while public UI and domain
 * logic remain shared from `../src/modules/public-surfaces` during migration.
 * Keep the root at `front/web`: expanding it to the monorepo root previously
 * broke Vercel file tracing for the umbrella application.
 */
const sharedWebRoot = path.resolve(__dirname, '..');

const nextConfig: NextConfig = {
  env: { NEXT_PUBLIC_STANDALONE_TENANT_SURFACE: 'hospitality' },
  allowedDevOrigins: ['127.0.0.1'],
  turbopack: { root: sharedWebRoot },
  outputFileTracingRoot: sharedWebRoot,
  images: {
    formats: ['image/avif', 'image/webp'],
    deviceSizes: [640, 750, 828, 1080, 1200, 1920, 2048, 3840],
    imageSizes: [16, 32, 48, 64, 96, 128, 256, 384],
    minimumCacheTTL: 60 * 60 * 24 * 365,
    dangerouslyAllowSVG: process.env.NEXT_IMAGE_ALLOW_SVG === 'true',
    contentSecurityPolicy: "default-src 'self'; script-src 'none'; sandbox;",
  },
  compress: true,
};

export default nextConfig;
