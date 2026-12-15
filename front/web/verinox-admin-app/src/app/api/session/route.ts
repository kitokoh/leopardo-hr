import { NextResponse } from 'next/server';
import { cookies } from 'next/headers';
import { getApiUrl, isSameOriginRequest, normalizeAdmin, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

async function readBoundedJson(request: Request): Promise<unknown> {
  const declared = Number(request.headers.get('content-length') ?? 0);
  if (declared > 8192) throw new RangeError('too large');
  const reader = request.body?.getReader();
  if (!reader) throw new SyntaxError('empty body');
  const chunks: Uint8Array[] = [];
  let size = 0;
  while (true) {
    const { done, value } = await reader.read();
    if (done) break;
    size += value.byteLength;
    if (size > 8192) { await reader.cancel(); throw new RangeError('too large'); }
    chunks.push(value);
  }
  return JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8')) as unknown;
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const endpoint = getApiUrl('/platform/auth/login');
  if (!endpoint) return json({ error: 'Connexion momentanément indisponible.' }, 503);
  let body: unknown;
  try { body = await readBoundedJson(request); }
  catch (error) { return json({ error: error instanceof RangeError ? 'Requête trop volumineuse.' : 'Identifiants invalides.' }, error instanceof RangeError ? 413 : 400); }
  if (!body || typeof body !== 'object') return json({ error: 'Identifiants invalides.' }, 400);
  const input = body as Record<string, unknown>;
  if (typeof input.email !== 'string' || input.email.length > 254 || typeof input.password !== 'string' || input.password.length < 1 || input.password.length > 1024 || typeof input.two_fa_code !== 'string' || input.two_fa_code.length < 4 || input.two_fa_code.length > 64) {
    return json({ error: 'Identifiants ou code de vérification invalides.' }, 400);
  }

  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ email: input.email.trim(), password: input.password, two_fa_code: input.two_fa_code, device_name: 'Verinox operator console' }),
      cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000),
    });
    const payload: unknown = await upstream.json().catch(() => null);
    if (!upstream.ok) return json({ error: upstream.status === 429 ? 'Trop de tentatives. Réessayez plus tard.' : 'Identifiants ou code de vérification invalides.' }, upstream.status === 429 ? 429 : 401);
    if (!payload || typeof payload !== 'object') return json({ error: 'Connexion momentanément indisponible.' }, 502);
    const result = payload as Record<string, unknown>;
    const user = normalizeAdmin(result.data);
    const loginData = result.data && typeof result.data === 'object' ? result.data as Record<string, unknown> : null;
    if (!user || loginData?.mfa_enrollment_required !== false || typeof result.token !== 'string' || result.token.length < 16 || result.token.length > 4096 || result.token_type !== 'Bearer') {
      if (typeof result.token === 'string' && result.token.length <= 4096) {
        const logout = getApiUrl('/platform/auth/logout');
        if (logout) await fetch(logout, { method: 'POST', headers: { Authorization: `Bearer ${result.token}`, Accept: 'application/json' }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(3000) }).catch(() => undefined);
      }
      return json({ error: 'L’accès opérateur exige une MFA déjà activée. Faites enrôler ce compte par un administrateur autorisé.' }, 403);
    }

    const response = json({ user });
    response.cookies.set(SESSION_COOKIE, result.token, { httpOnly: true, secure: process.env.NODE_ENV === 'production', sameSite: 'strict', path: '/', maxAge: 30 * 60 });
    return response;
  } catch { return json({ error: 'Connexion momentanément indisponible.' }, 502); }
}

export async function GET() {
  const endpoint = getApiUrl('/platform/auth/me');
  if (!endpoint) return json({ error: 'Connexion momentanément indisponible.' }, 503);
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Session absente.' }, 401);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    if (!upstream.ok) { const response = json({ error: 'Session expirée.' }, 401); response.cookies.delete(SESSION_COOKIE); return response; }
    const payload: unknown = await upstream.json();
    const user = payload && typeof payload === 'object' ? normalizeAdmin((payload as Record<string, unknown>).data) : null;
    if (!user) { const response = json({ error: 'Session sans MFA valide.' }, 403); response.cookies.delete(SESSION_COOKIE); return response; }
    return json({ user });
  } catch { return json({ error: 'Connexion momentanément indisponible.' }, 502); }
}

export async function DELETE(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (token) {
    const endpoint = getApiUrl('/platform/auth/logout');
    if (endpoint) await fetch(endpoint, { method: 'POST', headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(5000) }).catch(() => undefined);
  }
  const response = json({ ok: true });
  response.cookies.delete(SESSION_COOKIE);
  return response;
}
