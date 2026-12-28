import { configuredOrigin } from '@/lib/session';

export const dynamic = 'force-dynamic';

export async function GET() {
  const site = configuredOrigin(process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr');
  if (!site) return new Response('Site unavailable', { status: 503 });
  return new Response(null, {
    status: 307,
    headers: { Location: site.href, 'Cache-Control': 'private, no-store', 'Referrer-Policy': 'no-referrer' },
  });
}
