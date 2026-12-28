import { NextResponse, type NextRequest } from 'next/server';

const queryKeys = new Set(['page', 'status', 'sort', 'tab', 'tur', 'hizmet']);
const safeSegment = /^[A-Za-z0-9._~-]{1,128}$/;
const safeQueryValue: Record<string, RegExp> = {
  page: /^[A-Za-z0-9._~-]{1,64}$/,
  status: /^[A-Za-z0-9._~-]{1,64}$/,
  sort: /^[A-Za-z0-9._~-]{1,64}$/,
  tab: /^[A-Za-z0-9._~-]{1,64}$/,
  tur: /^[A-Za-z0-9._~-]{1,64}$/,
  hizmet: /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i,
};

function legacyPath(segments: string[]): string | null {
  if (!segments.length) return '/';
  if (segments.length === 1 && segments[0] === 'giris') return '/giris';
  const [section, ...rest] = segments;
  const routes: Record<string, string> = {
    hizmetler: 'services',
    faturalar: 'invoices',
    'resmi-faturalar': 'official-invoices',
    'hesap-hareketleri': 'transactions',
    kartlarim: 'payment-methods',
    'fiyat-teklifleri': 'quotes',
    'alan-adlari': 'domains',
    bakiye: 'balance',
    bildirimler: 'notifications',
    destek: 'support',
    yorumlar: 'comments',
    'yorum-odul': 'comment-reward',
    carkifelek: 'rewards-wheel',
    'alan-adi-pazari': 'domain-market',
  };
  const feature = Object.hasOwn(routes, section) ? routes[section] : null;
  if (!feature || rest.length > 6 || rest.some((segment) => !safeSegment.test(segment) || segment === '.' || segment === '..')) return null;
  if ((feature === 'balance' || feature === 'notifications') && rest.length) return null;
  const mappedRest = feature === 'support' && rest[0] === 'yeni' ? ['new', ...rest.slice(1)] : rest;
  return `/legacy/${[feature, ...mappedRest].map(encodeURIComponent).join('/')}`;
}

function getConsoleOrigin(): URL | null {
  try {
    const configured = process.env.VERINOX_CONSOLE_URL ?? 'https://panel.verinox.com.tr';
    const url = new URL(configured);
    if (configured !== url.origin && configured !== url.origin + '/') return null;
    const local = process.env.NODE_ENV !== 'production' && ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
    if (url.protocol !== 'https:' && !(local && url.protocol === 'http:')) return null;
    return url;
  } catch {
    return null;
  }
}

export async function GET(request: NextRequest, { params }: { params: Promise<{ segments?: string[] }> }) {
  const { segments = [] } = await params;
  const path = legacyPath(segments);
  const consoleOrigin = getConsoleOrigin();
  if (!path) return new NextResponse('Not found', { status: 404 });
  if (!consoleOrigin) return new NextResponse('Customer portal is unavailable', { status: 503 });

  const destination = new URL(path, consoleOrigin.origin);
  for (const key of queryKeys) {
    const value = request.nextUrl.searchParams.get(key);
    if (!value || !safeQueryValue[key]?.test(value)) continue;
    if (key === 'tur' && !path.startsWith('/legacy/services')) continue;
    if (key === 'hizmet' && path !== '/legacy/support/new') continue;
    destination.searchParams.set(key, value);
  }
  return NextResponse.redirect(destination, 308);
}
