import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek doğrulanamadı.' }, 403);
  const endpoint = getApiUrl('/user/logout-all');
  if (!endpoint) return json({ error: 'Oturum güvenliği işlemi şu anda kullanılamıyor.' }, 503);
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona ermiş.' }, 401);

  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (upstream.status === 401 || upstream.status === 403) return json({ error: 'Oturumunuz sona ermiş.' }, 401);
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Daha sonra tekrar deneyin.' }, 429);
    if (upstream.status !== 204 && !upstream.ok) return json({ error: 'Diğer oturumlar kapatılamadı. Daha sonra tekrar deneyin.' }, 502);
    const response = json({ ok: true });
    response.cookies.delete(SESSION_COOKIE);
    return response;
  } catch {
    return json({ error: 'Diğer oturumlar kapatılamadı. Daha sonra tekrar deneyin.' }, 502);
  }
}
