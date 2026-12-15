import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const endpoint = getApiUrl('/verinox/customer-accounts');
  if (!endpoint) return json({ error: 'Hesap oluşturma hizmeti kullanılamıyor.' }, 503);
  const idempotencyKey = request.headers.get('idempotency-key') ?? '';
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(idempotencyKey)) return json({ error: 'İstek anahtarı geçersiz.' }, 400);
  let input: unknown;
  try {
    const reader = request.body?.getReader(); if (!reader) return json({ error: 'İstek verisi eksik.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) { const { done, value } = await reader.read(); if (done) break; size += value.byteLength; if (size > 4096) { await reader.cancel(); return json({ error: 'İstek çok büyük.' }, 413); } chunks.push(value); }
    input = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'İstek verisi geçersiz.' }, 400); }
  if (!input || typeof input !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const value = input as Record<string, unknown>;
  const displayName = typeof value.displayName === 'string' ? value.displayName.trim() : '';
  const legalName = typeof value.legalName === 'string' ? value.legalName.trim() : '';
  if (displayName.length < 2 || displayName.length > 160 || legalName.length > 200) return json({ error: 'Hesap adını ve varsa ticari unvanı kontrol edin.' }, 422);
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': idempotencyKey }, body: JSON.stringify({ display_name: displayName, legal_name: legalName || null }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 403) return json({ error: 'Hesap oluşturma izni bulunamadı.' }, 403);
    if (upstream.status === 409) return json({ error: 'Bu istek anahtarı başka bilgilerle kullanılmış.' }, 409);
    if (upstream.status === 422) return json({ error: 'Kimliğinizin doğrulanması gerekiyor. E-posta adresinizi doğrulayın.' }, 422);
    if (upstream.status === 202) return json({ error: 'Hesap oluşturma işlemi sürüyor. Aynı bilgileri değiştirmeden yeniden deneyin.' }, 202);
    if (upstream.status !== 201 || !payload || typeof payload !== 'object') return json({ error: 'Hesap oluşturulamadı. Daha sonra tekrar deneyin.' }, 503);
    const data = (payload as Record<string, unknown>).data;
    if (!data || typeof data !== 'object' || typeof (data as Record<string, unknown>).id !== 'string' || typeof (data as Record<string, unknown>).display_name !== 'string') return json({ error: 'Hesap hizmetinden geçersiz yanıt alındı.' }, 502);
    return json({ data: { id: (data as Record<string, unknown>).id, displayName: (data as Record<string, unknown>).display_name } }, 201);
  } catch { return json({ error: 'Hesap oluşturma hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
