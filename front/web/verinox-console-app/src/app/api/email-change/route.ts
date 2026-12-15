import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const json = (body: unknown, status = 200) => NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let body: unknown;
  try {
    if (Number(request.headers.get('content-length') ?? 0) > 8192) return json({ error: 'İstek verisi çok büyük.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'İstek verisi eksik.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) {
      const { done, value } = await reader.read(); if (done) break;
      size += value.byteLength;
      if (size > 8192) { await reader.cancel(); return json({ error: 'İstek verisi çok büyük.' }, 413); }
      chunks.push(value);
    }
    body = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'İstek verisi geçersiz.' }, 400); }
  if (!body || typeof body !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const input = body as Record<string, unknown>;
  const operation = input.operation === 'start' || input.operation === 'verify' ? input.operation : null;
  const email = typeof input.new_email === 'string' ? input.new_email.trim() : '';
  if (!operation || email.length > 254 || !email) return json({ error: 'E-posta bilgisi geçersiz.' }, 422);

  const upstreamBody: Record<string, unknown> = { new_email: email };
  if (operation === 'start') {
    if (typeof input.current_password !== 'string' || input.current_password.length > 1024) return json({ error: 'Mevcut parolanızı girin.' }, 422);
    upstreamBody.current_password = input.current_password;
  } else {
    if (typeof input.code !== 'string' || !/^\d{8}$/.test(input.code)) return json({ error: 'Sekiz haneli kodu girin.' }, 422);
    upstreamBody.code = input.code;
  }

  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  const endpoint = getApiUrl(`/user/email/change/${operation}`);
  if (!endpoint) return json({ error: 'E-posta değişikliği kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` }, body: JSON.stringify(upstreamBody), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object') {
      const message = payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).message === 'string'
        ? (payload as Record<string, unknown>).message as string
        : upstream.status === 422 ? 'Bilgiler geçersiz veya kod süresi dolmuş.'
          : upstream.status === 429 ? 'Yeni bir kod istemeden önce lütfen bekleyin.'
            : 'E-posta değişikliği tamamlanamadı.';
      return json({ error: message }, upstream.status === 422 || upstream.status === 429 ? upstream.status : 503);
    }
    const response = json(payload, upstream.status);
    if (operation === 'verify' && upstream.ok) response.cookies.delete(SESSION_COOKIE);
    return response;
  } catch { return json({ error: 'E-posta değişikliği geçici olarak kullanılamıyor.' }, 503); }
}
