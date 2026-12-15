import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const categories = ['general', 'billing', 'domain', 'hosting', 'technical', 'account', 'other'];
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

async function tokenOrResponse() {
  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  return token ? token : json({ error: 'Oturumunuz sona erdi.' }, 401);
}

export async function GET(request: Request) {
  const params = new URL(request.url).searchParams;
  const account = params.get('account') ?? '';
  const ticket = params.get('ticket');
  if (!uuid.test(account) || (ticket !== null && !uuid.test(ticket))) return json({ error: 'Hesap veya destek kaydı geçersiz.' }, 400);
  const token = await tokenOrResponse();
  if (typeof token !== 'string') return token;
  const endpoint = getApiUrl(`/verinox/customer-accounts/${account}/support-tickets${ticket ? `/${ticket}` : ''}`);
  if (!endpoint) return json({ error: 'Destek hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if ([401, 403, 404].includes(upstream.status)) return json({ error: upstream.status === 404 ? 'Destek kaydı bulunamadı.' : 'Oturumunuz sona erdi.' }, upstream.status);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'Destek bilgileri geçici olarak alınamıyor.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Destek hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const key = request.headers.get('idempotency-key') ?? '';
  if (!uuid.test(key)) return json({ error: 'İstek anahtarı geçersiz.' }, 400);
  let input: unknown;
  try {
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'İstek verisi eksik.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) {
      const { done, value } = await reader.read(); if (done) break;
      size += value.byteLength; if (size > 12000) { await reader.cancel(); return json({ error: 'İstek çok büyük.' }, 413); }
      chunks.push(value);
    }
    input = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'İstek verisi geçersiz.' }, 400); }
  if (!input || typeof input !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const value = input as Record<string, unknown>;
  const account = typeof value.account === 'string' ? value.account : '';
  const ticket = typeof value.ticket === 'string' ? value.ticket : '';
  const operation = value.operation;
  if (!uuid.test(account)) return json({ error: 'Hesap geçersiz.' }, 400);
  const method = 'POST'; let path = `/verinox/customer-accounts/${account}/support-tickets`; let body: Record<string, unknown>;
  if (operation === 'create') {
    const subject = typeof value.subject === 'string' ? value.subject.trim() : '';
    const message = typeof value.message === 'string' ? value.message.trim() : '';
    const category = value.category;
    if (subject.length < 3 || subject.length > 200 || message.length < 10 || message.length > 5000 || typeof category !== 'string' || !categories.includes(category)) return json({ error: 'Başlığı, kategoriyi ve en az 10 karakterlik mesajı kontrol edin.' }, 422);
    body = { subject, category, message };
  } else {
    if (!uuid.test(ticket)) return json({ error: 'Destek kaydı geçersiz.' }, 400);
    path += `/${ticket}`;
    if (operation === 'reply') {
      const message = typeof value.message === 'string' ? value.message.trim() : '';
      if (message.length < 2 || message.length > 5000) return json({ error: 'Yanıt 2–5000 karakter arasında olmalıdır.' }, 422);
      path += '/reply'; body = { message };
    } else if (operation === 'close') {
      path += '/close'; body = {};
    } else return json({ error: 'İşlem geçersiz.' }, 400);
  }

  const token = await tokenOrResponse();
  if (typeof token !== 'string') return token;
  const endpoint = getApiUrl(path);
  if (!endpoint) return json({ error: 'Destek hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method, headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': key }, body: JSON.stringify(body), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 404) return json({ error: 'Hesap veya destek kaydı bulunamadı.' }, 404);
    if (upstream.status === 409) return json({ error: 'Kayıt kapalı veya istek anahtarı farklı bir işlemde kullanılmış.' }, 409);
    if (upstream.status === 422) return json({ error: 'Gönderdiğiniz bilgi geçersiz.' }, 422);
    if (upstream.status === 202) return json({ error: 'İşlem sürüyor. Aynı isteği tekrar deneyin.' }, 202);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'Destek işlemi tamamlanamadı.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'Destek hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
