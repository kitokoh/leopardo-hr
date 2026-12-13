import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

export async function PATCH(request: Request, context: { params: Promise<{ account: string }> }) {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const { account } = await context.params;
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(account)) return json({ error: 'Compte invalide.' }, 400);
  const endpoint = getApiUrl(`/platform/verinox/customer-accounts/${account}/status`);
  if (!endpoint) return json({ error: 'Gestion des comptes momentanément indisponible.' }, 503);

  const idempotencyKey = request.headers.get('idempotency-key') ?? '';
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(idempotencyKey)) return json({ error: 'Clé de requête invalide.' }, 400);
  let input: unknown;
  try {
    const declared = Number(request.headers.get('content-length') ?? 0);
    if (declared > 2048) return json({ error: 'Requête trop volumineuse.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Données invalides.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 2048) { await reader.cancel(); return json({ error: 'Requête trop volumineuse.' }, 413); }
      chunks.push(value);
    }
    input = JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
  } catch { return json({ error: 'Données invalides.' }, 400); }

  if (!input || typeof input !== 'object') return json({ error: 'Données invalides.' }, 400);
  const value = input as Record<string, unknown>;
  const status = value.status;
  const reason = typeof value.reason === 'string' ? value.reason.trim() : '';
  if ((status !== 'active' && status !== 'suspended') || reason.length < 8 || reason.length > 500) return json({ error: 'Indiquez un statut et un motif (8 à 500 caractères).' }, 422);

  const token = (await cookies()).get(SESSION_COOKIE)?.value;
  if (!token) return json({ error: 'Session opérateur expirée.' }, 401);
  try {
    const upstream = await fetch(endpoint, {
      method: 'PATCH',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': idempotencyKey },
      body: JSON.stringify({ status, reason }), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000),
    });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Session opérateur expirée.' }, 401);
    if (upstream.status === 403) return json({ error: 'La permission de gestion des comptes Verinox est requise.' }, 403);
    if (upstream.status === 404) return json({ error: 'Compte client introuvable.' }, 404);
    if (upstream.status === 409) return json({ error: 'Cette clé de requête a déjà été utilisée avec d’autres données.' }, 409);
    if (upstream.status === 202) return json({ error: 'La modification est toujours en cours. Réessayez sans modifier la demande.' }, 202);
    if (upstream.status === 422) return json({ error: 'Le statut ou le motif est invalide.' }, 422);
    if (upstream.status !== 200 || !payload || typeof payload !== 'object') return json({ error: 'Le statut du compte n’a pas pu être modifié.' }, 503);
    const data = (payload as Record<string, unknown>).data;
    if (!data || typeof data !== 'object' || (data as Record<string, unknown>).id !== account || (data as Record<string, unknown>).status !== status) return json({ error: 'Réponse API invalide.' }, 502);
    return json({ data: { id: account, status } });
  } catch { return json({ error: 'Le service de gestion est momentanément indisponible.' }, 503); }
}
