/**
 * Proxy API same-origin du back-office (front/dashboard).
 *
 * Le navigateur appelle `/api/v1/...`. Ce route handler lit le cookie httpOnly
 * `leopardo_dashboard_token` et l'injecte en en-tête `Authorization: Bearer`
 * avant de relayer la requête à l'API Laravel. Le jeton n'est jamais lisible
 * par le JavaScript de la page.
 */
import { NextRequest } from 'next/server';

import { resolveBackendBaseUrl } from '@/lib/backend-url';

const SESSION_COOKIE_NAME = 'leopardo_dashboard_token';
const BACKEND_TIMEOUT_MS = 30_000;

const HOP_BY_HOP_HEADERS = new Set([
  'connection',
  'content-length',
  'host',
  'keep-alive',
  'proxy-authenticate',
  'proxy-authorization',
  'te',
  'trailer',
  'transfer-encoding',
  'upgrade',
]);

function toBackendUrl(request: NextRequest, path: string[]): string {
  const url = new URL(request.url);
  const backendUrl = new URL(`${resolveBackendBaseUrl()}/${path.join('/')}`);
  backendUrl.search = url.search;
  return backendUrl.toString();
}

function proxyHeaders(request: NextRequest, sessionToken?: string): Headers {
  const headers = new Headers(request.headers);
  for (const key of Array.from(headers.keys())) {
    if (HOP_BY_HOP_HEADERS.has(key.toLowerCase())) {
      headers.delete(key);
    }
  }
  headers.set('Accept', headers.get('Accept') || 'application/json');
  // Le cookie de session reste côté serveur Next : il ne part pas vers l'API.
  headers.delete('cookie');
  if (sessionToken && !headers.has('authorization')) {
    headers.set('Authorization', `Bearer ${sessionToken}`);
  }
  return headers;
}

async function proxy(
  request: NextRequest,
  context: { params: Promise<{ path: string[] }> },
): Promise<Response> {
  const { path } = await context.params;
  const method = request.method.toUpperCase();
  const body = method === 'GET' || method === 'HEAD' ? undefined : await request.arrayBuffer();
  const sessionToken = request.cookies.get(SESSION_COOKIE_NAME)?.value;

  let response: Response;
  try {
    response = await fetch(toBackendUrl(request, path), {
      method,
      headers: proxyHeaders(request, sessionToken),
      body,
      redirect: 'manual',
      cache: 'no-store',
      signal: AbortSignal.timeout(BACKEND_TIMEOUT_MS),
    });
  } catch {
    return Response.json(
      {
        error: 'backend_unavailable',
        message: 'Le service backend est temporairement indisponible.',
      },
      { status: 502 },
    );
  }

  const headers = new Headers(response.headers);
  headers.delete('content-encoding');
  headers.delete('content-length');
  headers.set('Cache-Control', 'no-store');

  return new Response(response.body, {
    status: response.status,
    statusText: response.statusText,
    headers,
  });
}

export const GET = proxy;
export const POST = proxy;
export const PUT = proxy;
export const PATCH = proxy;
export const DELETE = proxy;
export const OPTIONS = proxy;
