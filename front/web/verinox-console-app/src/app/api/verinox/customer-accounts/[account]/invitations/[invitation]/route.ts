import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const numericId = /^[1-9]\d{0,17}$/;
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function DELETE(request: Request, context: { params: Promise<{ account: string; invitation: string }> }) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const { account, invitation } = await context.params;
  const key = request.headers.get('idempotency-key') ?? '';
  if (!uuid.test(account) || !numericId.test(invitation) || !uuid.test(key)) return json({ error: 'İstek bilgileri geçersiz.' }, 400);
  let body: unknown;
  try { body = await readJsonBody(request, 1024); } catch (error) { return json({ error: 'İstek geçersiz veya çok büyük.' }, error instanceof JsonBodyError ? error.status : 400); }
  const reason = body && typeof body === 'object' && typeof (body as Record<string, unknown>).reason === 'string' ? String((body as Record<string, unknown>).reason).trim() : '';
  if (reason.length < 8 || reason.length > 300) return json({ error: 'İptal gerekçesi 8–300 karakter olmalıdır.' }, 422);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl(`/verinox/customer-accounts/${account}/invitations/${invitation}`);
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Davet hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'DELETE', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': key }, body: JSON.stringify({ reason }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(12000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 404) return json({ error: 'Davet bulunamadı veya yetkiniz yok.' }, 404);
    if (upstream.status === 409) return json({ error: 'Davet zaten kabul edildi ve artık iptal edilemez.' }, 409);
    if (upstream.status === 202) return json({ error: 'İptal işlemi sürüyor. Aynı gerekçeyle yeniden deneyin.' }, 202);
    if (upstream.status !== 200 || !payload || typeof payload !== 'object') return json({ error: 'Davet iptal edilemedi.' }, 503);
    return json(payload);
  } catch { return json({ error: 'Davet hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
