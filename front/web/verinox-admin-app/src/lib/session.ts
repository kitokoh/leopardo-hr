import { cookies } from 'next/headers';

export type AdminUser = { id: string; name: string; email: string; platformRole: string; permissions: string[] };
export type VerinoxAdminAccount = { id: string; displayName: string; legalName: string | null; status: string; currency: string; activeMembers: number };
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

export function configuredOrigin(value: string | undefined): URL | null {
  if (!value) return null;
  try {
    const url = new URL(value);
    if (value !== url.origin && value !== url.origin + '/') return null;
    const local = process.env.NODE_ENV !== 'production' && ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
    return url.protocol === 'https:' || (local && url.protocol === 'http:') ? url : null;
  } catch { return null; }
}

export function isSameOriginRequest(request: Request): boolean {
  const expected = configuredOrigin(process.env.VERINOX_ADMIN_ORIGIN
    ?? (process.env.NODE_ENV === 'production' ? undefined : 'http://localhost:3022'));
  return expected !== null && request.headers.get('origin') === expected.origin;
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

export async function getVerinoxAdminAccounts(): Promise<{ accounts: VerinoxAdminAccount[] | null; unavailable: boolean; forbidden: boolean }> {
  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return { accounts: null, unavailable: false, forbidden: false };
  const endpoint = getApiUrl('/platform/verinox/customer-accounts');
  if (!endpoint) return { accounts: null, unavailable: true, forbidden: false };
  try {
    const response = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    if (response.status === 403) return { accounts: null, unavailable: false, forbidden: true };
    if (response.status === 401) return { accounts: null, unavailable: false, forbidden: false };
    if (!response.ok) return { accounts: null, unavailable: true, forbidden: false };
    const payload: unknown = await response.json();
    if (!payload || typeof payload !== 'object' || !Array.isArray((payload as Record<string, unknown>).data)) return { accounts: null, unavailable: true, forbidden: false };
    const accounts = (payload as { data: unknown[] }).data.map((value): VerinoxAdminAccount | null => {
      if (!value || typeof value !== 'object') return null;
      const item = value as Record<string, unknown>;
      if (typeof item.id !== 'string' || typeof item.display_name !== 'string' || typeof item.status !== 'string' || typeof item.currency !== 'string' || typeof item.active_members_count !== 'number') return null;
      return { id: item.id, displayName: item.display_name.slice(0, 160), legalName: typeof item.legal_name === 'string' ? item.legal_name.slice(0, 200) : null, status: item.status.slice(0, 24), currency: item.currency.slice(0, 3), activeMembers: Math.max(0, Math.floor(item.active_members_count)) };
    });
    if (accounts.some((account) => account === null)) return { accounts: null, unavailable: true, forbidden: false };
    return { accounts: accounts as VerinoxAdminAccount[], unavailable: false, forbidden: false };
  } catch { return { accounts: null, unavailable: true, forbidden: false }; }
}
