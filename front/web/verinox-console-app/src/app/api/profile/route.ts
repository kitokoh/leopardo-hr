import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

async function readJson(request: Request): Promise<unknown> {
  const contentLength = Number(request.headers.get('content-length') ?? 0);
  if (contentLength > 4096) throw new RangeError();
  const reader = request.body?.getReader();
  if (!reader) throw new SyntaxError();
  const chunks: Uint8Array[] = [];
  let size = 0;
  while (true) {
    const { done, value } = await reader.read();
    if (done) break;
    size += value.byteLength;
    if (size > 4096) {
      await reader.cancel();
      throw new RangeError();
    }
    chunks.push(value);
  }
  return JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
}

export async function PATCH(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek doğrulanamadı.' }, 403);

  const endpoint = getApiUrl('/user/profile');
  if (!endpoint) return json({ error: 'Profil işlemi şu anda kullanılamıyor.' }, 503);

  let payload: unknown;
  try { payload = await readJson(request); }
  catch (error) { return json({ error: error instanceof RangeError ? 'İstek çok büyük.' : 'Geçersiz istek.' }, error instanceof RangeError ? 413 : 400); }

  if (!payload || typeof payload !== 'object') return json({ error: 'Geçersiz istek.' }, 400);
  const input = payload as Record<string, unknown>;
  const firstName = typeof input.firstName === 'string' ? input.firstName.trim() : null;
  const lastName = typeof input.lastName === 'string' ? input.lastName.trim() : null;
  const language = input.preferredLanguage;
  if (firstName === null || lastName === null || firstName.length < 1 || lastName.length < 1 || firstName.length > 100 || lastName.length > 100
    || (language !== 'tr' && language !== 'en' && language !== 'fr' && language !== 'ar')) {
    return json({ error: 'Ad, soyad ve geçerli bir dil seçin.' }, 422);
  }

  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona ermiş. Yeniden giriş yapın.' }, 401);

  try {
    const upstream = await fetch(endpoint, {
      method: 'PATCH',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: JSON.stringify({ first_name: firstName, last_name: lastName, preferred_language: language }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (upstream.status === 401 || upstream.status === 403) return json({ error: 'Oturumunuz sona ermiş. Yeniden giriş yapın.' }, 401);
    if (upstream.status === 422) return json({ error: 'Profil bilgileri API doğrulamasından geçemedi.' }, 422);
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (!upstream.ok) return json({ error: 'Profil güncellenemedi. Daha sonra tekrar deneyin.' }, 502);
    return json({ ok: true });
  } catch {
    return json({ error: 'Profil güncellenemedi. Daha sonra tekrar deneyin.' }, 502);
  }
}
