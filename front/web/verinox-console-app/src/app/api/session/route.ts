import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, normalizeUser, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const endpoint = getApiUrl('/user/login');
  if (!endpoint) return json({ error: 'Connexion momentanément indisponible.' }, 503);

  let body: unknown;
  try {
    const length = Number(request.headers.get('content-length') ?? 0);
    if (length > 8192) return json({ error: 'Requête invalide.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Identifiants invalides.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 8192) {
        await reader.cancel();
        return json({ error: 'Requête invalide.' }, 413);
      }
      chunks.push(value);
    }
    const buffer = Buffer.concat(chunks.map((chunk) => Buffer.from(chunk)));
    body = JSON.parse(buffer.toString('utf8'));
  } catch { return json({ error: 'Identifiants invalides.' }, 400); }
  if (!body || typeof body !== 'object') return json({ error: 'Identifiants invalides.' }, 400);
  const input = body as Record<string, unknown>;
  if (typeof input.email !== 'string' || input.email.length > 254 || typeof input.password !== 'string' || input.password.length < 1 || input.password.length > 1024) {
    return json({ error: 'Identifiants invalides.' }, 400);
  }

  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: input.email.trim(), password: input.password, device_name: 'Verinox customer portal' }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (!upstream.ok) return json({ error: 'E-posta veya parola doğrulanamadı.' }, upstream.status === 429 ? 429 : 401);
    const payload: unknown = await upstream.json();
    if (!payload || typeof payload !== 'object') return json({ error: 'Connexion momentanément indisponible.' }, 502);
    const result = payload as Record<string, unknown>;
    const user = normalizeUser(result.data);
    if (!user || typeof result.token !== 'string' || result.token.length < 16 || result.token.length > 4096 || result.token_type !== 'Bearer') {
      return json({ error: 'Connexion momentanément indisponible.' }, 502);
    }

    const response = json({ user });
    response.cookies.set(SESSION_COOKIE, result.token, {
      httpOnly: true,
      secure: process.env.NODE_ENV === 'production',
      sameSite: 'strict',
      path: '/',
      maxAge: 60 * 60,
    });
    return response;
  } catch {
    return json({ error: 'Connexion momentanément indisponible.' }, 502);
  }
}

export async function GET() {
  const endpoint = getApiUrl('/user/me');
  if (!endpoint) return json({ error: 'Connexion momentanément indisponible.' }, 503);
  const { cookies } = await import('next/headers');
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Session absente.' }, 401);
  try {
    const upstream = await fetch(endpoint, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (!upstream.ok) {
      const response = json({ error: 'Session expirée.' }, 401);
      response.cookies.delete(SESSION_COOKIE);
      return response;
    }
    const payload: unknown = await upstream.json();
    const user = payload && typeof payload === 'object' ? normalizeUser((payload as Record<string, unknown>).data) : null;
    if (!user) return json({ error: 'Connexion momentanément indisponible.' }, 502);
    return json({ user });
  } catch { return json({ error: 'Connexion momentanément indisponible.' }, 502); }
}

export async function DELETE(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const { cookies } = await import('next/headers');
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (token) {
    const endpoint = getApiUrl('/user/logout');
    if (endpoint) {
      try {
        await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(5000) });
      } catch { /* revoke the local session even when the upstream is unavailable */ }
    }
  }
  const response = json({ ok: true });
  response.cookies.delete(SESSION_COOKIE);
  return response;
}
