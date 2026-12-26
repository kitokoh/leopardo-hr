'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';

export default function ResetPasswordForm() {
  const [busy, setBusy] = useState(false);
  const [complete, setComplete] = useState(false);
  const [message, setMessage] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const email = String(form.get('email') ?? '').trim();
    const token = String(form.get('token') ?? '').trim();
    const password = String(form.get('password') ?? '');
    const confirmation = String(form.get('confirmation') ?? '');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || !/^[A-Za-z0-9]{64}$/.test(token)) { setMessage('E-posta adresini ve e-postadaki 64 karakterli kodu kontrol edin.'); return; }
    if (password !== confirmation) { setMessage('Parola ve doğrulama alanları aynı olmalıdır.'); return; }
    setBusy(true);
    setMessage('');
    try {
      const response = await fetch('/api/password/reset', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email, token, password, confirmation }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Parola güncellenemedi. Daha sonra tekrar deneyin.');
        return;
      }
      setComplete(true);
      setMessage('Parolanız güncellendi. Tüm oturumlar kapatıldı; yeni parolanızla giriş yapabilirsiniz.');
    } catch {
      setMessage('Bağlantı kurulamadı. Daha sonra tekrar deneyin.');
    } finally { setBusy(false); }
  }

  return <form method="post" onSubmit={submit}>
    <div className="field"><label htmlFor="reset-email">E-posta adresi</label><input id="reset-email" name="email" type="email" autoComplete="email" required maxLength={254} disabled={complete} /></div>
    <div className="field"><label htmlFor="reset-token">E-postadaki sıfırlama kodu</label><input id="reset-token" name="token" type="text" autoComplete="one-time-code" required minLength={64} maxLength={64} pattern="[A-Za-z0-9]{64}" spellCheck={false} autoCapitalize="off" disabled={complete} /></div>
    <div className="field"><label htmlFor="reset-password">Yeni parola</label><input id="reset-password" name="password" type="password" autoComplete="new-password" required minLength={12} maxLength={255} aria-describedby="reset-password-hint" disabled={complete} /><small id="reset-password-hint">En az 12 karakter ve en az bir rakam kullanın. Yaygın parolalar kabul edilmez.</small></div>
    <div className="field"><label htmlFor="reset-confirmation">Yeni parolayı doğrulayın</label><input id="reset-confirmation" name="confirmation" type="password" autoComplete="new-password" required minLength={12} maxLength={255} disabled={complete} /></div>
    {!complete && <button className="submit" type="submit" disabled={busy}>{busy ? 'Güncelleniyor…' : 'Yeni parolayı kaydet'}</button>}
    <p className={complete ? 'form-status success' : 'form-status'} role="status" aria-live="polite">{message}</p>
    {complete && <Link className="home-link" href="/giris">Giriş sayfasına git</Link>}
  </form>;
}
