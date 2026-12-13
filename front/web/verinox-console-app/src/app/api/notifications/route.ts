import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const json = (body: unknown, status = 200) => NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });

async function tokenOrResponse() {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  return token || json({ error: 'Oturumunuz sona erdi.' }, 401);
}

export async function GET() {
  const token = await tokenOrResponse();
  if (typeof token !== 'string') return token;
  const endpoint = getApiUrl('/user/notifications');
  if (!endpoint) return json({ error: 'Bildirim hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'Bildirimler geçici olarak alınamıyor.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Bildirim hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let body: unknown;
  try { body = await readJsonBody(request, 1024); }
  catch (error) { return json({ error: 'İstek verisi geçersiz veya çok büyük.' }, error instanceof JsonBodyError ? error.status : 400); }
  if (!body || typeof body !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const input = body as Record<string, unknown>;
  const endpointPath = input.operation === 'read-all'
    ? '/user/notifications/read-all'
    : Number.isSafeInteger(input.id) && Number(input.id) > 0
      ? `/user/notifications/${Number(input.id)}/read`
      : null;
  if (!endpointPath) return json({ error: 'Bildirim işlemi geçersiz.' }, 400);
  const token = await tokenOrResponse();
  if (typeof token !== 'string') return token;
  const endpoint = getApiUrl(endpointPath);
  if (!endpoint) return json({ error: 'Bildirim hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: upstream.status === 404 ? 'Bildirim bulunamadı.' : 'Bildirim güncellenemedi.' }, upstream.status === 404 ? 404 : 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Bildirim hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
