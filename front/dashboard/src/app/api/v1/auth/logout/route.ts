/**
 * Déconnexion du back-office (front/dashboard).
 *
 * Révoque le jeton côté API puis efface le cookie httpOnly de session.
 */
import { NextRequest, NextResponse } from 'next/server';

import { resolveBackendBaseUrl } from '@/lib/backend-url';

const COOKIE_NAME = 'leopardo_dashboard_token';

export async function POST(request: NextRequest): Promise<NextResponse> {
  const token = request.cookies.get(COOKIE_NAME)?.value;

  let revocationFailed = false;
  if (token) {
    try {
      const backendResponse = await fetch(`${resolveBackendBaseUrl()}/auth/logout`, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
        cache: 'no-store',
      });
      revocationFailed = !backendResponse.ok;
    } catch {
      revocationFailed = true;
    }
  }

  const response = NextResponse.json(
    revocationFailed
      ? { success: false, revoked: false, error: 'LOGOUT_REVOCATION_FAILED' }
      : { success: true, revoked: true },
    {
      status: revocationFailed ? 502 : 200,
      headers: { 'Cache-Control': 'no-store' },
    },
  );
  response.cookies.set(COOKIE_NAME, '', {
    httpOnly: true,
    secure: request.nextUrl.protocol === 'https:' || process.env.NODE_ENV === 'production',
    sameSite: 'strict',
    maxAge: 0,
    path: '/',
  });
  return response;
}
