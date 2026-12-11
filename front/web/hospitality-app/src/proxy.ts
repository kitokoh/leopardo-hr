import { NextResponse, type NextRequest } from 'next/server';
import { buildCspDirectives, cspHeaderName, generateCspNonce } from '@/lib/csp';
import { isSupportedLocale, resolveSsrVitrineLang } from '@/lib/i18n';
import { PROTECTED_PREFIXES } from '@/lib/protected-prefixes';
import {
  evaluateSurfaceHostRequest,
  normalizeHost,
} from '@/modules/public-surfaces/kernel/application/resolve-surface-by-host';
import { surfaceRegistry } from '@/modules/public-surfaces/registry';
import { HOSPITALITY_SURFACE } from '@/modules/public-surfaces/hospitality';

export function proxy(request: NextRequest) {
  const decision = evaluateSurfaceHostRequest(
    HOSPITALITY_SURFACE,
    request.nextUrl.pathname,
    surfaceRegistry,
    PROTECTED_PREFIXES,
  );

  const nonce = generateCspNonce();
  const csp = buildCspDirectives({ nonce });

  if (decision.kind === 'deny') {
    const denied = new NextResponse('Not Found', { status: 404 });
    denied.headers.set(cspHeaderName(), csp);
    denied.headers.set('x-robots-tag', 'noindex, nofollow');
    denied.headers.set('x-surface-vertical', HOSPITALITY_SURFACE.vertical);
    return denied;
  }

  const url = request.nextUrl.clone();
  if (decision.kind === 'rewrite') url.pathname = decision.pathname;

  const urlLang = request.nextUrl.searchParams.get('lang');
  const locale = urlLang && isSupportedLocale(urlLang)
    ? urlLang
    : resolveSsrVitrineLang(null, request.headers.get('accept-language'));
  const requestHeaders = new Headers(request.headers);

  // Surface identity comes from this app's deployment, never from a client
  // supplied internal header.
  requestHeaders.delete('x-surface-vertical');
  requestHeaders.delete('x-surface-host');
  requestHeaders.delete('x-nonce');
  requestHeaders.set('x-surface-vertical', HOSPITALITY_SURFACE.vertical);
  requestHeaders.set('x-surface-host', normalizeHost(request.headers.get('host')));
  requestHeaders.set('x-nonce', nonce);
  requestHeaders.set('x-vitrine-lang', locale);
  requestHeaders.set('content-security-policy', csp);

  const response = decision.kind === 'rewrite'
    ? NextResponse.rewrite(url, { request: { headers: requestHeaders } })
    : NextResponse.next({ request: { headers: requestHeaders } });

  response.headers.set(cspHeaderName(), csp);
  response.headers.set('x-vitrine-lang', locale);
  response.headers.set('x-surface-vertical', HOSPITALITY_SURFACE.vertical);
  return response;
}

export const config = {
  matcher: ['/((?!api|_next/static|_next/image|favicon.ico).*)'],
};
