import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const invitationId = /^[1-9]\d{0,17}$/;
const keyPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function GET() {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl('/verinox/account-invitations');
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Davet kutusu kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object' || !Array.isArray((payload as Record<string, unknown>).data)) return json({ error: 'Davetler alınamadı.' }, 503);
    return json(payload);
  } catch { return json({ error: 'Davet kutusu geçici olarak yanıt vermiyor.' }, 503); }
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let value: unknown;
  try { value = await readJsonBody(request, 1024); } catch (error) { return json({ error: 'İstek geçersiz veya çok büyük.' }, error instanceof JsonBodyError ? error.status : 400); }
  if (!value || typeof value !== 'object') return json({ error: 'İstek geçersiz.' }, 400);
  const input = value as Record<string, unknown>;
  const id = typeof input.id === 'string' ? input.id : '';
  const code = typeof input.code === 'string' ? input.code : '';
  const key = request.headers.get('idempotency-key') ?? '';
  if (!invitationId.test(id) || !/^\d{8}$/.test(code) || !keyPattern.test(key)) return json({ error: 'Davet numarası, kod veya istek anahtarı geçersiz.' }, 422);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl(`/verinox/account-invitations/${id}/accept`);
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Davet hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': key }, body: JSON.stringify({ code }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(12000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 422) return json({ error: 'Kod geçersiz veya süresi dolmuş.' }, 422);
    if (upstream.status === 202) return json({ error: 'İşlem sürüyor. Kodu değiştirmeden yeniden deneyin.' }, 202);
    if (upstream.status !== 200 || !payload || typeof payload !== 'object') return json({ error: 'Davet kabul edilemedi.' }, 503);
    return json(payload, 200);
  } catch { return json({ error: 'Davet hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
