'use client';

import { useState, type FormEvent } from 'react';

export default function RequestResetForm() {
  const [busy, setBusy] = useState(false);
  const [sent, setSent] = useState(false);
  const [message, setMessage] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      const form = new FormData(event.currentTarget);
      const response = await fetch('/api/password/forgot', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email: form.get('email') }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'İstek gönderilemedi. Daha sonra tekrar deneyin.');
        return;
      }
      setSent(true);
      setMessage('Bu adres için bir hesap varsa parola sıfırlama adımları e-posta adresine gönderildi.');
    } catch {
      setMessage('Bağlantı kurulamadı. Daha sonra tekrar deneyin.');
    } finally { setBusy(false); }
  }

  return <form method="post" onSubmit={submit}>
    <div className="field"><label htmlFor="reset-email">E-posta adresi</label><input id="reset-email" name="email" type="email" autoComplete="email" required maxLength={254} disabled={sent} /></div>
    {!sent && <button className="submit" type="submit" disabled={busy}>{busy ? 'İstek gönderiliyor…' : 'Sıfırlama bağlantısı gönder'}</button>}
    <p className={sent ? 'form-status success' : 'form-status'} role="status" aria-live="polite">{message}</p>
  </form>;
}
