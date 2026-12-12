import { cookies } from 'next/headers';

export type AdminUser = { id: string; name: string; email: string; platformRole: string; permissions: string[] };
export const SESSION_COOKIE = process.env.NODE_ENV === 'production' ? '__Host-verinox_admin_session' : 'verinox_admin_session';

export function getApiUrl(path: string): URL | null {
  const base = process.env.VERINOX_API_URL;
  if (!base) return null;
  try {
    const url = new URL(base);
    if (!['https:', 'http:'].includes(url.protocol) || (process.env.NODE_ENV === 'production' && url.protocol !== 'https:')) return null;
    return new URL(path.replace(/^\//, ''), `${url.toString().replace(/\/$/, '')}/`);
  } catch { return null; }
}

export function isSameOriginRequest(request: Request): boolean {
  const expected = process.env.VERINOX_ADMIN_ORIGIN ?? 'http://localhost:3022';
  const origin = request.headers.get('origin');
  if (!origin) return false;
  try { return new URL(origin).origin === new URL(expected).origin; } catch { return false; }
}

export function normalizeAdmin(value: unknown): AdminUser | null {
  if (!value || typeof value !== 'object') return null;
  const data = value as Record<string, unknown>;
  if (data.two_fa_enabled !== true) return null;
  if (!(typeof data.id === 'string' || typeof data.id === 'number') || typeof data.email !== 'string' || typeof data.name !== 'string' || typeof data.platform_role !== 'string') return null;
  if (!Array.isArray(data.permissions) || !data.permissions.every((item) => typeof item === 'string')) return null;
  return {
    id: String(data.id),
    name: data.name.slice(0, 200),
    email: data.email.slice(0, 254),
    platformRole: data.platform_role.slice(0, 80),
    permissions: data.permissions.slice(0, 150).map((item) => item.slice(0, 120)),
  };
}

export async function getVerifiedAdmin(): Promise<{ user: AdminUser | null; unavailable: boolean }> {
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return { user: null, unavailable: false };
  const endpoint = getApiUrl('/platform/auth/me');
  if (!endpoint) return { user: null, unavailable: true };
  try {
    const response = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    if (response.status === 401 || response.status === 403) return { user: null, unavailable: false };
    if (!response.ok) return { user: null, unavailable: true };
    const payload: unknown = await response.json();
    const user = payload && typeof payload === 'object' ? normalizeAdmin((payload as Record<string, unknown>).data) : null;
    return user ? { user, unavailable: false } : { user: null, unavailable: false };
  } catch { return { user: null, unavailable: true }; }
}
