import { NextResponse } from 'next/server';

// Build identity for the public Cloudflare Worker drift guard (#10705).
// These values are injected into the Worker build and are not runtime secrets.
export const dynamic = 'force-dynamic';
export const revalidate = 0;

export async function GET() {
  const version = process.env.NEXT_PUBLIC_RELEASE_VERSION?.trim();
  const sha = process.env.NEXT_PUBLIC_RELEASE_SHA?.trim().toLowerCase();

  if (!version || !/^v?\d+\.\d+\.\d+$/.test(version) || !sha || !/^[0-9a-f]{40}$/.test(sha)) {
    return NextResponse.json(
      { status: 'unavailable', version: null, sha: null },
      { status: 503, headers: { 'Cache-Control': 'no-store, max-age=0' } },
    );
  }

  return NextResponse.json(
    { status: 'ok', version, sha },
    { headers: { 'Cache-Control': 'no-store, max-age=0' } },
  );
}
