import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';
import { JsonBodyError, readJsonBody } from '@/lib/request';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status: number) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private, max-age=0', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  let value: unknown;
  try { value = await readJsonBody(request, 2048); }
  catch (error) { return json({ error: 'İstek geçersiz veya çok büyük.' }, error instanceof JsonBodyError ? error.status : 400); }
  const password = value && typeof value === 'object' ? (value as Record<string, unknown>).current_password : null;
  if (typeof password !== 'string' || password.length < 1 || password.length > 1024) return json({ error: 'Mevcut parolanızı girin.' }, 422);

  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  const endpoint = getApiUrl('/verinox/my-data-export');
  if (!token) return json({ error: 'Oturumunuz sona erdi.' }, 401);
  if (!endpoint) return json({ error: 'Veri dışa aktarma hizmeti kullanılamıyor.' }, 503);
  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: JSON.stringify({ current_password: password }),
      cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(30000),
    });
    if (upstream.status === 401) return json({ error: 'Oturumunuz sona erdi.' }, 401);
    if (upstream.status === 422) return json({ error: 'Mevcut parola doğrulanamadı. Bilgilerinizi kontrol edip tekrar deneyin.' }, 422);
    if (upstream.status === 429) return json({ error: 'Çok sık dışa aktarma isteği yapıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (!upstream.ok || !upstream.body) return json({ error: 'Veri dışa aktarma tamamlanamadı.' }, 503);
    return new NextResponse(upstream.body, { status: 200, headers: {
      'Content-Type': 'application/json; charset=utf-8',
      'Content-Disposition': 'attachment; filename="verinox-personal-data.json"',
      'Cache-Control': 'no-store, private, max-age=0', Pragma: 'no-cache',
      'X-Content-Type-Options': 'nosniff', 'Referrer-Policy': 'no-referrer',
    } });
  } catch { return json({ error: 'Veri dışa aktarma hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
