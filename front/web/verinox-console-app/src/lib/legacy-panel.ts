const legacyFeatures = new Set([
  'services',
  'invoices',
  'domains',
  'balance',
  'notifications',
  'support',
  'comments',
  'comment-reward',
  'rewards-wheel',
  'domain-market',
]);

const preservedQueryKeys = new Set(['page', 'status', 'sort', 'tab']);
const safeSegment = /^[A-Za-z0-9._~-]{1,128}$/;

function canonicalLegacyPath(pathname: string): string | null {
  if (!pathname.startsWith('/legacy/')) return null;
  const encodedSegments = pathname.slice('/legacy/'.length).split('/');
  if (encodedSegments.length < 1 || encodedSegments.length > 7 || encodedSegments.some((segment) => !segment)) return null;

  let segments: string[];
  try {
    segments = encodedSegments.map((segment) => decodeURIComponent(segment));
  } catch {
    return null;
  }
  if (!legacyFeatures.has(segments[0])) return null;
  if (segments.some((segment) => segment === '.' || segment === '..' || !safeSegment.test(segment))) return null;
  if (segments[0] === 'notifications' && segments.length > 1) return null;
  if (segments[0] === 'balance' && segments.length > 1) return null;
  return `/legacy/${segments.map(encodeURIComponent).join('/')}`;
}

function copySafeQuery(searchParams: URLSearchParams): URLSearchParams {
  const result = new URLSearchParams();
  for (const key of preservedQueryKeys) {
    const value = searchParams.get(key);
    if (!value || value.length > 64 || !/^[A-Za-z0-9._~-]+$/.test(value)) continue;
    result.set(key, value);
  }
  return result;
}

/** Restrict login return destinations to known, same-site legacy panel pages. */
export function sanitizeConsoleReturnTo(value: string | undefined): string | null {
  if (!value || value.length > 2048 || !value.startsWith('/') || value.startsWith('//') || /[\\\u0000-\u001f]/.test(value)) return null;
  let url: URL;
  try {
    url = new URL(value, 'https://panel.verinox.invalid');
  } catch {
    return null;
  }
  if (url.origin !== 'https://panel.verinox.invalid') return null;
  const path = canonicalLegacyPath(url.pathname);
  if (!path) return null;
  const query = copySafeQuery(url.searchParams).toString();
  return query ? `${path}?${query}` : path;
}

export function safeLegacyReturnTo(pathname: string, searchParams: Record<string, string | string[] | undefined>): string | null {
  const query = new URLSearchParams();
  for (const key of preservedQueryKeys) {
    const value = searchParams[key];
    if (typeof value === 'string') query.set(key, value);
    else if (Array.isArray(value) && value[0]) query.set(key, value[0]);
  }
  const suffix = query.toString();
  return sanitizeConsoleReturnTo(suffix ? `${pathname}?${suffix}` : pathname);
}

export function getLegacyPanelLabel(feature: string): string | null {
  const labels: Record<string, string> = {
    services: 'Hizmetlerim',
    invoices: 'Faturalarım',
    domains: 'Alan adlarım',
    balance: 'Bakiye ve ödemeler',
    notifications: 'Bildirimler',
    support: 'Destek talepleri',
    comments: 'Yorumlarım',
    'comment-reward': 'Yorum ödülleri',
    'rewards-wheel': 'Ödül çarkı',
    'domain-market': 'Alan adı pazarı',
  };
  return labels[feature] ?? null;
}
