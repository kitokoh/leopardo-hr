import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, normalizeUser, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'İstek reddedildi.' }, 403);
  const endpoint = getApiUrl('/user/registration/verify');
  if (!endpoint) return json({ error: 'Kayıt hizmeti kullanılamıyor.' }, 503);
  let input: unknown;
  try {
    const reader = request.body?.getReader(); if (!reader) return json({ error: 'İstek verisi eksik.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) { const { done, value } = await reader.read(); if (done) break; size += value.byteLength; if (size > 8192) { await reader.cancel(); return json({ error: 'İstek çok büyük.' }, 413); } chunks.push(value); }
    input = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'İstek verisi geçersiz.' }, 400); }
  if (!input || typeof input !== 'object') return json({ error: 'İstek verisi geçersiz.' }, 400);
  const value = input as Record<string, unknown>;
  const email = typeof value.email === 'string' ? value.email.trim().toLowerCase() : '';
  const code = typeof value.code === 'string' ? value.code.trim() : '';
  const password = typeof value.password === 'string' ? value.password : '';
  const passwordConfirmation = typeof value.passwordConfirmation === 'string' ? value.passwordConfirmation : '';
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 254 || !/^\d{8}$/.test(code) || password.length < 12 || password.length > 255 || password !== passwordConfirmation) return json({ error: 'E-posta, kod ve onaylı parolayı kontrol edin.' }, 422);
  try {
    const upstream = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ email, code, password, password_confirmation: passwordConfirmation }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 422) return json({ error: 'Kod geçersiz veya süresi dolmuş olabilir; parolanın kurallara uyduğunu ve onayın eşleştiğini kontrol edin.' }, 422);
    if (upstream.status === 429) return json({ error: 'Çok fazla deneme yapıldı. Bir süre sonra tekrar deneyin.' }, 429);
    if (upstream.status !== 201 || !payload || typeof payload !== 'object') return json({ error: 'Hesap oluşturulamadı. Bilgileri kontrol edip tekrar deneyin.' }, 503);
    const result = payload as Record<string, unknown>;
    const user = normalizeUser(result.data);
    if (!user || typeof result.token !== 'string' || result.token.length < 16 || result.token.length > 4096 || result.token_type !== 'Bearer') return json({ error: 'Kayıt yanıtı doğrulanamadı.' }, 502);
    const response = json({ user }, 201);
    response.cookies.set(SESSION_COOKIE, result.token, { httpOnly: true, secure: process.env.NODE_ENV === 'production', sameSite: 'strict', path: '/', maxAge: 60 * 60 });
    return response;
  } catch { return json({ error: 'Kayıt hizmeti geçici olarak yanıt vermiyor.' }, 503); }
}
