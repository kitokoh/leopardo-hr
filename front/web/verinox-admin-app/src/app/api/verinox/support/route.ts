import { cookies } from 'next/headers';
import { NextResponse } from 'next/server';
import { getApiUrl, isSameOriginRequest, SESSION_COOKIE } from '@/lib/session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const statuses = ['open', 'pending', 'resolved', 'closed'];
const priorities = ['low', 'normal', 'high', 'urgent'];
function json(body: unknown, status = 200) { return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } }); }

async function sessionToken() { return (await cookies()).get(SESSION_COOKIE)?.value ?? null; }

export async function GET(request: Request) {
  const params = new URL(request.url).searchParams;
  const ticket = params.get('ticket');
  if (ticket !== null && !uuid.test(ticket)) return json({ error: 'Référence de ticket invalide.' }, 400);
  const status = params.get('status');
  const page = params.get('page') ?? '1';
  const perPage = params.get('per_page') ?? '20';
  if (ticket && (status || params.has('page') || params.has('per_page'))) return json({ error: 'Filtres invalides pour le détail du ticket.' }, 400);
  if (status !== null && !statuses.includes(status)) return json({ error: 'Filtre de statut invalide.' }, 400);
  if (!/^[1-9]\d{0,3}$/.test(page) || !/^(?:[1-9]|[1-9]\d|100)$/.test(perPage)) return json({ error: 'Pagination invalide.' }, 400);
  const token = await sessionToken(); if (!token) return json({ error: 'Session opérateur expirée.' }, 401);
  const query = new URLSearchParams();
  if (!ticket) { if (status) query.set('status', status); query.set('page', page); query.set('per_page', perPage); }
  const queryString = query.toString();
  const endpoint = getApiUrl(`/platform/verinox/support-tickets${ticket ? `/${ticket}` : ''}${queryString ? `?${queryString}` : ''}`);
  if (!endpoint) return json({ error: 'File de support indisponible.' }, 503);
  try {
    const upstream = await fetch(endpoint, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` }, cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(10000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Session opérateur expirée.' }, 401);
    if (upstream.status === 403) return json({ error: 'La permission de support Verinox est requise.' }, 403);
    if (upstream.status === 404) return json({ error: 'Ticket introuvable.' }, 404);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'File de support indisponible.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'File de support temporairement indisponible.' }, 503); }
}

async function forward(request: Request, operation: 'reply' | 'triage') {
  if (!isSameOriginRequest(request)) return json({ error: 'Requête refusée.' }, 403);
  const ticket = new URL(request.url).searchParams.get('ticket') ?? '';
  if (!uuid.test(ticket)) return json({ error: 'Référence de ticket invalide.' }, 400);
  const key = request.headers.get('idempotency-key') ?? '';
  if (!uuid.test(key)) return json({ error: 'Clé de requête invalide.' }, 400);
  let input: unknown;
  try {
    const declared = Number(request.headers.get('content-length') ?? 0);
    if (declared > 8192) return json({ error: 'Requête trop volumineuse.' }, 413);
    const reader = request.body?.getReader(); if (!reader) return json({ error: 'Requête invalide.' }, 400);
    const chunks: Uint8Array[] = []; let size = 0;
    while (true) { const { done, value } = await reader.read(); if (done) break; size += value.byteLength; if (size > 8192) { await reader.cancel(); return json({ error: 'Requête trop volumineuse.' }, 413); } chunks.push(value); }
    input = JSON.parse(Buffer.concat(chunks.map((part) => Buffer.from(part))).toString('utf8'));
  } catch { return json({ error: 'Requête invalide.' }, 400); }
  if (!input || typeof input !== 'object') return json({ error: 'Requête invalide.' }, 400);
  const value = input as Record<string, unknown>;
  let path = `/platform/verinox/support-tickets/${ticket}`; let body: Record<string, unknown>;
  if (operation === 'reply') {
    const message = typeof value.message === 'string' ? value.message.trim() : '';
    if (message.length < 2 || message.length > 5000) return json({ error: 'La réponse doit contenir de 2 à 5000 caractères.' }, 422);
    path += '/reply'; body = { message };
  } else {
    const status = value.status; const priority = value.priority; const reason = typeof value.reason === 'string' ? value.reason.trim() : '';
    if (typeof status !== 'string' || !statuses.includes(status) || typeof priority !== 'string' || !priorities.includes(priority) || reason.length < 8 || reason.length > 500) return json({ error: 'Statut, priorité ou motif invalide.' }, 422);
    path += '/triage'; body = { status, priority, reason };
  }
  const token = await sessionToken(); if (!token) return json({ error: 'Session opérateur expirée.' }, 401);
  const endpoint = getApiUrl(path); if (!endpoint) return json({ error: 'File de support indisponible.' }, 503);
  try {
    const upstream = await fetch(endpoint, { method: operation === 'reply' ? 'POST' : 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}`, 'Idempotency-Key': key }, body: JSON.stringify(body), cache: 'no-store', redirect: 'error', signal: AbortSignal.timeout(15000) });
    const payload: unknown = await upstream.json().catch(() => null);
    if (upstream.status === 401) return json({ error: 'Session opérateur expirée.' }, 401);
    if (upstream.status === 403) return json({ error: 'La permission de support Verinox est requise.' }, 403);
    if (upstream.status === 404) return json({ error: 'Ticket introuvable.' }, 404);
    if (upstream.status === 409) return json({ error: 'Ticket fermé ou clé réutilisée avec une autre demande.' }, 409);
    if (upstream.status === 422) return json({ error: 'Les données du ticket sont invalides.' }, 422);
    if (upstream.status === 202) return json({ error: 'La demande est en cours; réessayez sans la modifier.' }, 202);
    if (!upstream.ok || !payload || typeof payload !== 'object') return json({ error: 'La modification du ticket a échoué.' }, 503);
    return json(payload, upstream.status);
  } catch { return json({ error: 'File de support temporairement indisponible.' }, 503); }
}

export async function POST(request: Request) { return forward(request, 'reply'); }
export async function PATCH(request: Request) { return forward(request, 'triage'); }
