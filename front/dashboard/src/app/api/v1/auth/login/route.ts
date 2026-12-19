/**
 * Connexion du back-office (front/dashboard).
 *
 * Relaie `POST /auth/login` vers l'API Laravel puis pose le jeton dans un
 * cookie httpOnly (`leopardo_dashboard_token`) : le jeton n'est jamais
 * exposé au JavaScript de la page. Les appels suivants passent par le proxy
 * same-origin `/api/v1/[...path]`, qui relit ce cookie côté serveur.
 */
import { NextRequest, NextResponse } from 'next/server';

import { resolveBackendBaseUrl } from '@/lib/backend-url';

const COOKIE_NAME = 'leopardo_dashboard_token';
const COOKIE_MAX_AGE = 60 * 60 * 24 * 30; // 30 jours
const LOGIN_TIMEOUT_MS = 60_000;

export async function POST(request: NextRequest): Promise<NextResponse> {
  let body: unknown;

  try {
    body = await request.json();
  } catch {
    return NextResponse.json(
      { error: 'INVALID_JSON', message: 'Corps de requête invalide.' },
      { status: 400 },
    );
  }

  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), LOGIN_TIMEOUT_MS);

  let backendResponse: Response;
  try {
    backendResponse = await fetch(`${resolveBackendBaseUrl()}/auth/login`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'Accept-Language': request.headers.get('Accept-Language') || 'fr',
      },
      body: JSON.stringify(body),
      signal: controller.signal,
      cache: 'no-store',
    });
  } catch (error) {
    const isTimeout = error instanceof DOMException && error.name === 'AbortError';
    return NextResponse.json(
      {
        error: isTimeout ? 'TIMEOUT' : 'NETWORK_ERROR',
        message: isTimeout
          ? 'Le serveur met trop de temps à répondre. Réessayez dans quelques instants.'
          : 'Impossible de contacter le serveur.',
      },
      { status: isTimeout ? 408 : 502 },
    );
  } finally {
    clearTimeout(timeout);
  }

  let payload: Record<string, unknown>;
  try {
    payload = (await backendResponse.json()) as Record<string, unknown>;
  } catch {
    return NextResponse.json(
      { error: 'BACKEND_ERROR', message: 'Réponse serveur inattendue.' },
      { status: 502 },
    );
  }

  // 2FA ou erreur : on relaie la réponse telle quelle, sans poser de cookie.
  if (backendResponse.status === 202 || !backendResponse.ok) {
    return NextResponse.json(payload, { status: backendResponse.status });
  }

  const token = payload?.token as string | undefined;
  if (!token) {
    return NextResponse.json(payload, { status: backendResponse.status });
  }

  const response = NextResponse.json(
    { data: payload.data, success: true },
    { status: 200, headers: { 'Cache-Control': 'no-store' } },
  );
  response.cookies.set(COOKIE_NAME, token, {
    httpOnly: true,
    secure: request.nextUrl.protocol === 'https:' || process.env.NODE_ENV === 'production',
    sameSite: 'strict',
    maxAge: COOKIE_MAX_AGE,
    path: '/',
  });
  return response;
}
