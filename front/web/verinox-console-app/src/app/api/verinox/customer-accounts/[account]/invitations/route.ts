import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function GET(_request: Request, context: { params: Promise<{ account: string }> }) {
  const { account } = await context.params;
  if (!uuid.test(account)) return json({ error: 'Hesap numarası geçersiz.' }, 400);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl(`/verinox/customer-accounts/${account}/invitations`);
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Davet hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 404) return json({ error: 'Hesap bulunamadı veya davet yetkiniz yok.' }, 404);
    if (!upstream.ok || !payload || typeof payload !== 'object' || !Array.isArray((payload as Record<string, unknown>).data)) return json({ error: 'Davetler alınamadı.' }, 503);
    return json(payload);
  } catch { return json({ error: 'Davet hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}

export async function POST(request: Request, context: { params: Promise<{ account: string }> }) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const { account } = await context.params;
  if (!uuid.test(account)) return json({ error: 'Hesap numarası geçersiz.' }, 400);
  let value: unknown;
  try { value = await readJsonBody(request, 1024); } catch (error) { return json({ error: 'İstek geçersiz veya çok büyük.' }, error instanceof JsonBodyError ? error.status : 400); }
  if (!value || typeof value !== 'object') return json({ error: 'İstek geçersiz.' }, 400);
  const email = (value as Record<string, unknown>).email;
  const key = request.headers.get('idempotency-key') ?? '';
  if (typeof email !== 'string' || email.trim().length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) || !uuid.test(key)) return json({ error: 'E-posta veya istek anahtarı geçersiz.' }, 422);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl(`/verinox/customer-accounts/${account}/invitations`);
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Davet hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': key }, body: JSON.stringify({ email: email.trim() }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(12000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 404) return json({ error: 'Hesap bulunamadı veya davet yetkiniz yok.' }, 404);
    if (upstream.status === 429) return json({ error: 'Davet sınırına ulaşıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (upstream.status !== 202 || !payload || typeof payload !== 'object') return json({ error: 'Davet gönderilemedi.' }, 503);
    return json({ status: 'invitation_if_eligible' }, 202);
  } catch { return json({ error: 'Davet hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
