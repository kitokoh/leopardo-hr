import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function GET() {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  const endpoint = getApiUrl('/verinox/notification-preferences');
  if (!endpoint) return json({ error: 'Bildirim ayarları kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'Bildirim ayarları alınamadı.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Bildirim ayarları geçici olarak alınamıyor.' }, 503); }
}

export async function PATCH(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let body: unknown;
  try { body = await readJsonBody(request, 1024); }
  catch (error) { return json({ error: 'İstek verisi geçersiz.' }, error instanceof JsonBodyError ? error.status : 400); }
  const preferences = body && typeof body === 'object' ? body as Record<string, unknown> : null;
  if (!preferences || !['support_email_enabled', 'support_whatsapp_enabled'].some((key) => typeof preferences[key] === 'boolean')) return json({ error: 'Bildirim tercihi geçersiz.' }, 422);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  const endpoint = getApiUrl('/verinox/notification-preferences');
  if (!endpoint) return json({ error: 'Bildirim ayarları kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` }, body: JSON.stringify(body), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 422) {
      const detail = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).error : null;
      return json({ error: typeof detail === 'string' ? detail : 'Bildirim tercihi geçersiz.' }, 422);
    }
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'Bildirim ayarı kaydedilemedi.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Bildirim ayarı geçici olarak kaydedilemedi.' }, 503); }
}
