import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const endpoint = getApiUrl('/user/registration/start');
  if (!endpoint) return json({ error: 'Kayıt hizmeti kullanılamıyor.' }, 503);
  let input: unknown;
  try {
    const reader = request.body?.getReader(); if (!reader) return json({ error: 'İstek verisi eksik.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) { const { done, value } = await reader.read(); if (done) break; size += value.byteLength; if (size > 4096) { await reader.cancel(); return json({ error: 'İstek çok büyük.' }, 413); } chunks.push(value); }
    input = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'İstek verisi geçersiz.' }, 400); }
  if (!input || typeof input !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const value = input as Record<string, unknown>;
  const firstName = typeof value.firstName === 'string' ? value.firstName.trim() : '';
  const lastName = typeof value.lastName === 'string' ? value.lastName.trim() : '';
  const email = typeof value.email === 'string' ? value.email.trim().toLowerCase() : '';
  if (!firstName || firstName.length > 100 || !lastName || lastName.length > 100 || email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return json({ error: 'Ad, soyad ve e-posta adresini kontrol edin.' }, 422);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ first_name: firstName, last_name: lastName, email }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (upstream.status !== 202 || !payload || typeof payload !== 'object') return json({ error: 'Doğrulama isteği başlatılamadı. Daha sonra tekrar deneyin.' }, 503);
    return json({ status: 'verification_if_eligible' }, 202);
  } catch { return json({ error: 'Kayıt hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
