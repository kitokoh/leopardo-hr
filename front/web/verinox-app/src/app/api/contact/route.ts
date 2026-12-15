import { NextResponse } from 'next/server';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

const genericMessage = 'Talebiniz iletişim kaydı olarak alındı.';
const subjects = new Set(['sales', 'technical', 'billing', 'other']);

function json(body: unknown, status = 200) {
  return NextResponse.json(body, { status, headers: { 'Cache-Control': 'no-store, private', Pragma: 'no-cache' } });
}

function sameOrigin(request: Request): boolean {
  const expected = process.env.VERINOX_PUBLIC_ORIGIN ?? (process.env.NODE_ENV === 'production' ? '' : 'http://localhost:3020');
  const origin = request.headers.get('origin');
  if (!expected || !origin) return false;
  try { return new URL(expected).origin === new URL(origin).origin; } catch { return false; }
}

export async function POST(request: Request) {
  if (!sameOrigin(request)) return json({ error: 'İstek doğrulanamadı.' }, 403);
  if (process.env.VERINOX_CONTACT_FORM_ENABLED !== 'true') return json({ error: 'İletişim formu henüz etkinleştirilmedi. Lütfen telefon veya e-posta ile bize ulaşın.' }, 503);
  const apiBase = process.env.VERINOX_API_URL;
  const webhookToken = process.env.VERINOX_MARKETING_LEAD_TOKEN;
  if (!apiBase || !webhookToken) return json({ error: 'İletişim formu geçici olarak kullanılamıyor. Lütfen telefonla bize ulaşın.' }, 503);

  let raw: unknown;
  try {
    const declaredLength = Number(request.headers.get('content-length') ?? 0);
    if (declaredLength > 8192) return json({ error: 'Form verileri geçersiz.' }, 413);
    const reader = request.body?.getReader();
    if (!reader) return json({ error: 'Form verileri geçersiz.' }, 400);
    const chunks: Uint8Array[] = [];
    let size = 0;
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > 8192) { await reader.cancel(); return json({ error: 'Form verileri geçersiz.' }, 413); }
      chunks.push(value);
    }
    raw = JSON.parse(Buffer.concat(chunks.map((chunk) => Buffer.from(chunk))).toString('utf8'));
  } catch { return json({ error: 'Form verileri geçersiz.' }, 400); }
  if (!raw || typeof raw !== 'object') return json({ error: 'Form verileri geçersiz.' }, 400);
  const input = raw as Record<string, unknown>;
  const name = typeof input.name === 'string' ? input.name.trim() : '';
  const email = typeof input.email === 'string' ? input.email.trim().toLowerCase() : '';
  const phone = typeof input.phone === 'string' ? input.phone.trim() : '';
  const subject = typeof input.subject === 'string' ? input.subject : '';
  const message = typeof input.message === 'string' ? input.message.trim() : '';
  const website = typeof input.website === 'string' ? input.website.trim() : '';
  const externalId = typeof input.externalId === 'string' ? input.externalId : '';
  if (website !== '') return json({ success: true, message: genericMessage }, 202);
  if (!/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(externalId) || name.length < 2 || name.length > 120 || email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || phone.length > 40 || !subjects.has(subject) || message.length < 10 || message.length > 5000 || input.consent !== true) {
    return json({ error: 'Ad, e-posta, konu, mesaj ve aydınlatma onayı alanlarını kontrol edin.' }, 422);
  }

  let endpoint: URL;
  try {
    const base = new URL(apiBase);
    if (!['https:', 'http:'].includes(base.protocol) || (process.env.NODE_ENV === 'production' && base.protocol !== 'https:')) throw new Error('Unsupported API URL');
    endpoint = new URL('marketing/leads', `${base.toString().replace(/\/$/, '')}/`);
  } catch { return json({ error: 'İletişim formu geçici olarak kullanılamıyor.' }, 503); }

  try {
    const timestamp = String(Math.floor(Date.now() / 1000));
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${webhookToken}`, 'X-Webhook-Timestamp': timestamp },
      body: JSON.stringify({
        external_id: externalId,
        type: 'contact',
        email,
        locale: 'tr-TR',
        page: '/kurumsal/iletisim',
        source: 'verinox-public-web',
        payload: { name, phone: phone || null, subject, message, consent: true, consent_version: 'contact-v1' },
      }),
      cache: 'no-store',
      redirect: 'error',
      signal: AbortSignal.timeout(10000),
    });
    if (response.status === 429) return json({ error: 'Çok sayıda talep gönderildi. Biraz bekleyip tekrar deneyin.' }, 429);
    if (!response.ok) return json({ error: 'Talebiniz şu anda gönderilemedi. Lütfen telefonla bize ulaşın.' }, 503);
    return json({ success: true, message: genericMessage }, 202);
  } catch { return json({ error: 'Talebiniz şu anda gönderilemedi. Lütfen telefonla bize ulaşın.' }, 503); }
}
