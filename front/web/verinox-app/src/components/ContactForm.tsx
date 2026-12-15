'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';

type FormState = { kind: 'success' | 'error'; message: string } | null;

export default function ContactForm() {
  const [pending, setPending] = useState(false);
  const [state, setState] = useState<FormState>(null);
  const [submissionId, setSubmissionId] = useState<string | null>(null);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (pending) return;
    setPending(true);
    setState(null);
    const externalId = submissionId ?? crypto.randomUUID();
    if (!submissionId) setSubmissionId(externalId);
    const formElement = event.currentTarget;
    const form = new FormData(formElement);
    try {
      const response = await fetch('/api/contact', {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          name: form.get('name'),
          email: form.get('email'),
          phone: form.get('phone'),
          subject: form.get('subject'),
          message: form.get('message'),
          consent: form.get('consent') === 'on',
          website: form.get('website'),
          externalId,
        }),
      });
      const result: unknown = await response.json().catch(() => null);
      const message = result && typeof result === 'object' && typeof (result as Record<string, unknown>).message === 'string'
        ? String((result as Record<string, unknown>).message)
        : result && typeof result === 'object' && typeof (result as Record<string, unknown>).error === 'string'
          ? String((result as Record<string, unknown>).error)
          : 'Talebiniz gönderilemedi. Lütfen telefonla bize ulaşın.';
      if (response.ok) {
        setState({ kind: 'success', message });
        setSubmissionId(null);
        formElement.reset();
      } else {
        setState({ kind: 'error', message: response.status === 429 ? 'Çok sayıda talep gönderildi. Biraz bekleyip tekrar deneyin.' : message });
      }
    } catch {
      setState({ kind: 'error', message: 'Bağlantı kurulamadı. Lütfen daha sonra tekrar deneyin.' });
    } finally { setPending(false); }
  }

  return <form className="contact-form" onSubmit={submit} onChange={() => setSubmissionId(null)}>
    <div className="contact-form-grid">
      <div className="contact-field"><label htmlFor="contact-name">Ad soyad</label><input id="contact-name" name="name" autoComplete="name" required minLength={2} maxLength={120} /></div>
      <div className="contact-field"><label htmlFor="contact-email">E-posta</label><input id="contact-email" name="email" type="email" autoComplete="email" required maxLength={254} /></div>
      <div className="contact-field"><label htmlFor="contact-phone">Telefon <span>(isteğe bağlı)</span></label><input id="contact-phone" name="phone" type="tel" autoComplete="tel" maxLength={40} /></div>
      <div className="contact-field"><label htmlFor="contact-subject">Konu</label><select id="contact-subject" name="subject" required defaultValue=""><option value="" disabled>Konu seçin</option><option value="sales">Satış ve paket seçimi</option><option value="technical">Teknik destek</option><option value="billing">Fatura ve ödeme</option><option value="other">Diğer</option></select></div>
      <div className="contact-field contact-field-wide"><label htmlFor="contact-message">Mesajınız</label><textarea id="contact-message" name="message" required minLength={10} maxLength={5000} rows={6} /></div>
    </div>
    <div className="contact-honeypot" aria-hidden="true"><label htmlFor="contact-website">Web sitesi</label><input id="contact-website" name="website" tabIndex={-1} autoComplete="off" /></div>
    <label className="contact-consent"><input name="consent" type="checkbox" required /><span><Link href="/gizlilik">Aydınlatma metnini</Link> okudum ve talebime yanıt verilmesi amacıyla bilgilerimin işlenmesini kabul ediyorum.</span></label>
    <button className="button button-dark" type="submit" disabled={pending}>{pending ? 'Gönderiliyor…' : 'Talep gönder'}</button>
    <p className={`contact-status ${state?.kind ?? ''}`} role="status" aria-live="polite">{state?.message ?? ''}</p>
  </form>;
}
