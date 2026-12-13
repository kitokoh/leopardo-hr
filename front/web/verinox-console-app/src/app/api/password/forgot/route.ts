import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek doğrulanamadı.' }, 403);
  const endpoint = getApiUrl('/user/password/forgot');
  if (!endpoint) return json({ error: 'Parola sıfırlama şu anda kullanılamıyor.' }, 503);
  let payload: unknown;
  try {
    const contentLength = Number(request.headers.get('content-length') ?? 0);
    if (contentLength > 2048) return json({ error: 'İstek çok büyük.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Geçersiz istek.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 2048) { await reader.cancel(); return json({ error: 'İstek çok büyük.' }, 413); }
      chunks.push(value);
    }
    payload = JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
  } catch { return json({ error: 'Geçersiz istek.' }, 400); }
  if (!payload || typeof payload !== 'object' || typeof (payload as Record<string, unknown>).email !== 'string') return json({ error: 'Geçerli bir e-posta adresi girin.' }, 422);
  const email = ((payload as Record<string, string>).email).trim();
  if (email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return json({ error: 'Geçerli bir e-posta adresi girin.' }, 422);

  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ email }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Daha sonra tekrar deneyin.' }, 429);
    if (!upstream.ok) return json({ error: 'İstek alınamadı. Daha sonra tekrar deneyin.' }, 503);
    return json({ ok: true });
  } catch { return json({ error: 'İstek alınamadı. Daha sonra tekrar deneyin.' }, 503); }
}
