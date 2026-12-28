import { configuredOrigin } from '@/lib/session';

export const dynamic = 'force-dynamic';

export async function GET(_request: Request, { params }: { params: Promise<{ path?: string[] }> }) {
  const { path = [] } = await params;
  if (path.length && (path.length !== 1 || path[0] !== 'contact')) {
    return new Response('Not found', { status: 404 });
  }
  const site = configuredOrigin(process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr');
  if (!site) return new Response('Site unavailable', { status: 503 });
  if (path.length) site.pathname = '/kurumsal/iletisim';
  return new Response(null, {
    status: 307,
    headers: { Location: site.href, 'Cache-Control': 'private, no-store', 'Referrer-Policy': 'no-referrer' },
  });
}
