'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';

export default function PasswordChangeForm() {
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [success, setSuccess] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    const currentPassword = String(data.get('currentPassword') ?? '');
    const newPassword = String(data.get('newPassword') ?? '');
    const confirmation = String(data.get('confirmation') ?? '');
    setMessage('');
    setSuccess(false);

    if (newPassword !== confirmation) {
      setMessage('Yeni parola ve doğrulama alanları aynı olmalıdır.');
      return;
    }
    if (currentPassword === newPassword) {
      setMessage('Yeni parolanız mevcut parolanızdan farklı olmalıdır.');
      return;
    }

    setBusy(true);
    try {
      const response = await fetch('/api/security/password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ currentPassword, newPassword, newPasswordConfirmation: confirmation }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Parola değiştirilemedi. Daha sonra tekrar deneyin.');
        return;
      }
      form.reset();
      setSuccess(true);
      setMessage('Parolanız güncellendi ve tüm cihazlardaki oturumlarınız kapatıldı. Yeni parolanızla tekrar giriş yapın.');
    } catch {
      setMessage('Bağlantı kurulamadı. Daha sonra tekrar deneyin.');
    } finally {
      setBusy(false);
    }
  }

  return <form onSubmit={submit}>
    <div className="field"><label htmlFor="currentPassword">Mevcut parola</label><input id="currentPassword" name="currentPassword" type="password" autoComplete="current-password" required maxLength={1024} /></div>
    <div className="field"><label htmlFor="newPassword">Yeni parola</label><input id="newPassword" name="newPassword" type="password" autoComplete="new-password" required minLength={12} maxLength={255} aria-describedby="password-hint" /><small id="password-hint">En az 12 karakter ve en az bir rakam kullanın. Yaygın parolalar kabul edilmez.</small></div>
    <div className="field"><label htmlFor="confirmation">Yeni parolayı doğrulayın</label><input id="confirmation" name="confirmation" type="password" autoComplete="new-password" required minLength={12} maxLength={255} /></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'Güncelleniyor…' : 'Parolayı güncelle'}</button>
    <p className={success ? 'form-status success' : 'form-status'} role="status" aria-live="polite">{message}</p>
    {success && <Link className="home-link" href="/giris">Giriş sayfasına git</Link>}
  </form>;
}
