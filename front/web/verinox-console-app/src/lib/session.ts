import { cookies } from 'next/headers';
import { parseWorkspace } from './workspace';

const accountIdPattern = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export type ConsoleUser = { id: string; email: string; firstName: string; lastName: string; preferredLanguage: 'tr' | 'en' | 'fr' | 'ar' };
export type CustomerAccount = { id: string; displayName: string; legalName: string | null; currency: string; role: string };

export const SESSION_COOKIE = process.env.NODE_ENV === 'production'
  ? '__Host-verinox_session'
  : 'verinox_session';

export function getApiUrl(path: string): URL | null {
  const base = process.env.VERINOX_API_URL;
  if (!base) return null;
  try {
    const url = new URL(base);
    if (!['https:', 'http:'].includes(url.protocol)) return null;
    if (process.env.NODE_ENV === 'production' && url.protocol !== 'https:') return null;
    return new URL(path.replace(/^\//, ''), `${url.toString().replace(/\/$/, '')}/`);
  } catch {
    return null;
  }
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
  const expected = configuredOrigin(process.env.VERINOX_CONSOLE_ORIGIN
    ?? (process.env.NODE_ENV === 'production' ? undefined : 'http://localhost:3021'));
  return expected !== null && request.headers.get('origin') === expected.origin;
}

export function normalizeUser(value: unknown): ConsoleUser | null {
  if (!value || typeof value !== 'object') return null;
  const user = value as Record<string, unknown>;
  if (!(typeof user.id === 'string' || typeof user.id === 'number') || typeof user.email !== 'string') return null;
  return {
    id: String(user.id),
    email: user.email.slice(0, 254),
    firstName: typeof user.first_name === 'string' ? user.first_name.slice(0, 100) : '',
    lastName: typeof user.last_name === 'string' ? user.last_name.slice(0, 100) : '',
    preferredLanguage: user.preferred_language === 'en' || user.preferred_language === 'fr' || user.preferred_language === 'ar' ? user.preferred_language : 'tr',
  };
}

export async function getSessionToken(): Promise<string | null> {
  const jar = await cookies();
  return jar.get(SESSION_COOKIE)?.value ?? null;
}

export async function getVerifiedSessionUser(): Promise<{ user: ConsoleUser | null; unavailable: boolean }> {
  const token = await getSessionToken();
  if (!token) return { user: null, unavailable: false };
  const endpoint = getApiUrl('/user/me');
  if (!endpoint) return { user: null, unavailable: true };
  try {
    const response = await fetch(endpoint, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (response.status === 401 || response.status === 403) return { user: null, unavailable: false };
    if (!response.ok) return { user: null, unavailable: true };
    const payload: unknown = await response.json();
    const user = payload && typeof payload === 'object' ? normalizeUser((payload as Record<string, unknown>).data) : null;
    return user ? { user, unavailable: false } : { user: null, unavailable: true };
  } catch { return { user: null, unavailable: true }; }
}

export async function getVerifiedCustomerAccounts(): Promise<{ accounts: CustomerAccount[] | null; unavailable: boolean }> {
  const token = await getSessionToken();
  if (!token) return { accounts: null, unavailable: false };
  const endpoint = getApiUrl('/verinox/customer-accounts');
  if (!endpoint) return { accounts: null, unavailable: true };
  try {
    const response = await fetch(endpoint, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (response.status === 401 || response.status === 403) return { accounts: null, unavailable: false };
    if (!response.ok) return { accounts: null, unavailable: true };
    const payload: unknown = await response.json();
    if (!payload || typeof payload !== 'object' || !Array.isArray((payload as Record<string, unknown>).data)) return { accounts: null, unavailable: true };
    const accounts = (payload as { data: unknown[] }).data.map((value): CustomerAccount | null => {
      if (!value || typeof value !== 'object') return null;
      const account = value as Record<string, unknown>;
      if (typeof account.id !== 'string' || !accountIdPattern.test(account.id) || typeof account.display_name !== 'string' || typeof account.currency !== 'string' || typeof account.role !== 'string') return null;
      return {
        id: account.id,
        displayName: account.display_name.slice(0, 160),
        legalName: typeof account.legal_name === 'string' ? account.legal_name.slice(0, 200) : null,
        currency: account.currency.slice(0, 3),
        role: account.role.slice(0, 32),
      };
    });
    if (accounts.some((account) => account === null)) return { accounts: null, unavailable: true };
    return { accounts: accounts as CustomerAccount[], unavailable: false };
  } catch { return { accounts: null, unavailable: true }; }
}

export async function getVerifiedCustomerAccount(accountId: string): Promise<{ account: CustomerAccount | null; unavailable: boolean; notFound: boolean }> {
  if (!accountIdPattern.test(accountId)) return { account: null, unavailable: false, notFound: true };
  const token = await getSessionToken();
  if (!token) return { account: null, unavailable: false, notFound: true };
  const endpoint = getApiUrl(`/verinox/customer-accounts/${encodeURIComponent(accountId)}`);
  if (!endpoint) return { account: null, unavailable: true, notFound: false };
  try {
    const response = await fetch(endpoint, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (response.status === 404 || response.status === 401 || response.status === 403) return { account: null, unavailable: false, notFound: true };
    if (!response.ok) return { account: null, unavailable: true, notFound: false };
    const payload: unknown = await response.json();
    const value = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).data : null;
    if (!value || typeof value !== 'object') return { account: null, unavailable: true, notFound: false };
    const account = value as Record<string, unknown>;
    if (typeof account.id !== 'string' || account.id.toLowerCase() !== accountId.toLowerCase() || typeof account.display_name !== 'string' || typeof account.currency !== 'string' || typeof account.role !== 'string') return { account: null, unavailable: true, notFound: false };
    return {
      account: {
        id: account.id,
        displayName: account.display_name.slice(0, 160),
        legalName: typeof account.legal_name === 'string' ? account.legal_name.slice(0, 200) : null,
        currency: account.currency.slice(0, 3),
        role: account.role.slice(0, 32),
      },
      unavailable: false,
      notFound: false,
    };
  } catch { return { account: null, unavailable: true, notFound: false }; }
}

export async function getOwnerWorkspace(account: CustomerAccount) {
  if (account.role !== 'owner' || !accountIdPattern.test(account.id)) return null;
  const token = await getSessionToken();
  const endpoint = getApiUrl(`/verinox/customer-accounts/${account.id}/workspace`);
  if (!token || !endpoint) return null;
  try {
    const response = await fetch(endpoint, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (!response.ok) return null;
    return parseWorkspace(await response.json());
  } catch {
    return null;
  }
}
