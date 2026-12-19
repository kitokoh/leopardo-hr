import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const json = (body: unknown, status = 200) => NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let body: unknown;
  try { body = await readJsonBody(request, 2048); }
  catch (error) { return json({ error: 'İstek verisi geçersiz.' }, error instanceof JsonBodyError ? error.status : 400); }
  if (!body || typeof body !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);

  const input = body as Record<string, unknown>;
  const operation = input.operation === 'request' || input.operation === 'verify' ? input.operation : null;
  const phone = typeof input.phone_e164 === 'string' ? input.phone_e164.trim() : '';
  const password = typeof input.current_password === 'string' ? input.current_password : '';
  if (!operation || !/^\+[1-9]\d{6,14}$/.test(phone) || password.length < 1 || password.length > 1024) {
    return json({ error: 'Uluslararası telefon numaranızı ve mevcut parolanızı girin.' }, 422);
  }

  const upstreamBody: Record<string, unknown> = { phone_e164: phone, current_password: password };
  if (operation === 'verify') {
    if (typeof input.code !== 'string' || !/^\d{6}$/.test(input.code)) return json({ error: 'Altı haneli doğrulama kodunu girin.' }, 422);
    upstreamBody.code = input.code;
  }

  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  const endpoint = getApiUrl(`/user/phone/verification/${operation}`);
  if (!endpoint) return json({ error: 'Telefon doğrulaması kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: JSON.stringify(upstreamBody),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(15000),
    });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (!upstream.ok || !payload || typeof payload !== 'object') {
      const message = payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string'
        ? (payload as Record<string, unknown>).error as string
        : upstream.status === 429 ? 'Çok fazla deneme yapıldı. Bir süre bekleyin.'
          : upstream.status === 410 ? 'Kodun süresi doldu. Yeni bir kod isteyin.'
            : 'Telefon doğrulaması tamamlanamadı.';
      return json({ error: message }, upstream.status === 422 || upstream.status === 429 || upstream.status === 410 ? upstream.status : 503);
    }
    return json(payload, upstream.status);
  } catch { return json({ error: 'Telefon doğrulaması geçici olarak kullanılamıyor.' }, 503); }
}
