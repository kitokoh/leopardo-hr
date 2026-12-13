import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek doğrulanamadı.' }, 403);

  const endpoint = getApiUrl('/user/change-password');
  if (!endpoint) return json({ error: 'Güvenlik işlemi şu anda kullanılamıyor.' }, 503);

  let payload: unknown;
  try {
    const contentLength = Number(request.headers.get('content-length') ?? 0);
    if (contentLength > 4096) return json({ error: 'Geçersiz istek.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Geçersiz istek.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 4096) {
        await reader.cancel();
        return json({ error: 'Geçersiz istek.' }, 413);
      }
      chunks.push(value);
    }
    payload = JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
  } catch {
    return json({ error: 'Geçersiz istek.' }, 400);
  }

  if (!payload || typeof payload !== 'object') return json({ error: 'Geçersiz istek.' }, 400);
  const input = payload as Record<string, unknown>;
  if (typeof input.currentPassword !== 'string' || input.currentPassword.length < 1 || input.currentPassword.length > 1024
    || typeof input.newPassword !== 'string' || input.newPassword.length < 12 || input.newPassword.length > 255
    || typeof input.newPasswordConfirmation !== 'string' || input.newPasswordConfirmation !== input.newPassword) {
    return json({ error: 'Mevcut parolayı ve en az 12 karakterli yeni parolayı girin.' }, 422);
  }

  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Oturumunuz sona ermiş. Yeniden giriş yapın.' }, 401);

  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` },
      body: JSON.stringify({ current_password: input.currentPassword, new_password: input.newPassword, new_password_confirmation: input.newPasswordConfirmation }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (upstream.status === 401 || upstream.status === 403) return json({ error: 'Oturumunuz sona ermiş. Yeniden giriş yapın.' }, 401);
    if (upstream.status === 422) return json({ error: 'Mevcut parola yanlış veya yeni parola güvenlik koşullarını karşılamıyor.' }, 422);
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (!upstream.ok) return json({ error: 'Güvenlik işlemi tamamlanamadı. Daha sonra tekrar deneyin.' }, 502);
    const response = json({ ok: true, reauthenticate: true });
    response.cookies.delete(SESSION_COOKIE);
    return response;
  } catch {
    return json({ error: 'Güvenlik işlemi tamamlanamadı. Daha sonra tekrar deneyin.' }, 502);
  }
}
