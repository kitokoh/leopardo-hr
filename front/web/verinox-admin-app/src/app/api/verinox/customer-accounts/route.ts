import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function POST(request: Request) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const endpoint = getApiUrl('/platform/verinox/customer-accounts');
  if (!endpoint) return json({ error: 'Gestion des comptes momentanément indisponible.' }, 503);

  const idempotencyKey = request.headers.get('idempotency-key') ?? '';
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(idempotencyKey)) {
    return json({ error: 'Clé de requête invalide.' }, 400);
  }

  let input: unknown;
  try {
    const declared = Number(request.headers.get('content-length') ?? 0);
    if (declared > 8192) return json({ error: 'Requête trop volumineuse.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Données invalides.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 8192) { await reader.cancel(); return json({ error: 'Requête trop volumineuse.' }, 413); }
      chunks.push(value);
    }
    input = JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
  } catch { return json({ error: 'Données invalides.' }, 400); }

  if (!input || typeof input !== 'object') return json({ error: 'Données invalides.' }, 400);
  const value = input as Record<string, unknown>;
  const displayName = typeof value.displayName === 'string' ? value.displayName.trim() : '';
  const legalName = typeof value.legalName === 'string' ? value.legalName.trim() : '';
  const ownerEmail = typeof value.ownerEmail === 'string' ? value.ownerEmail.trim().toLowerCase() : '';
  const ownerEmailConfirmation = typeof value.ownerEmailConfirmation === 'string' ? value.ownerEmailConfirmation.trim().toLowerCase() : '';
  if (displayName.length < 2 || displayName.length > 160 || legalName.length > 200
    || ownerEmail.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(ownerEmail) || ownerEmail !== ownerEmailConfirmation) {
    return json({ error: 'Vérifiez le nom du compte et l’adresse e-mail du propriétaire.' }, 422);
  }

  const jar = await cookies();
  const token = jar.get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Session opérateur expirée.' }, 401);
  try {
    const upstream = await fetch(endpoint, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Authorization: `Bearer ${token}`,
        'Idempotency-Key': idempotencyKey,
      },
      body: JSON.stringify({ display_name: displayName, legal_name: legalName || null, owner_email: ownerEmail, owner_email_confirmation: ownerEmail }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Session opérateur expirée.' }, 401);
    if (upstream.status === 403) return json({ error: 'La permission de gestion des comptes Verinox est requise.' }, 403);
    if (upstream.status === 422) return json({ error: 'Le propriétaire doit avoir une identité Verinox active avec une adresse e-mail vérifiée.' }, 422);
    if (upstream.status === 409) return json({ error: 'Cette clé de requête a déjà été utilisée avec d’autres données.' }, 409);
    if (upstream.status === 429) return json({ error: 'Trop de tentatives. Réessayez plus tard.' }, 429);
    if (upstream.status === 202) return json({ error: 'La création est toujours en cours. Réessayez sans modifier la demande.' }, 202);
    if (upstream.status !== 201 || !payload || typeof payload !== 'object') return json({ error: 'Le compte n’a pas pu être créé.' }, 503);
    const data = (payload as Record<string, unknown>).data;
    if (!data || typeof data !== 'object' || typeof (data as Record<string, unknown>).id !== 'string'
      || typeof (data as Record<string, unknown>).display_name !== 'string') return json({ error: 'Réponse API invalide.' }, 502);
    return json({ data: { id: (data as Record<string, unknown>).id, displayName: (data as Record<string, unknown>).display_name } }, 201);
  } catch {
    return json({ error: 'Le service de gestion est momentanément indisponible.' }, 503);
  }
}
