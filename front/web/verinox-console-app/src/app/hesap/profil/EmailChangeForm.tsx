'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';

export default function EmailChangeForm({ currentEmail, enabled }: { currentEmail: string; enabled: boolean }) {
  const [step, setStep] = useState<'start' | 'verify' | 'done'>('start');
  const [email, setEmail] = useState('');
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const values = new FormData(event.currentTarget);
    const payload = step === 'start'
      ? { operation: 'start', new_email: values.get('new_email'), current_password: values.get('current_password') }
      : { operation: 'verify', new_email: email, code: values.get('code') };
    setBusy(true); setError(''); setNotice('');
    try {
      const response = await fetch('/api/email-change', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(payload), cache: 'no-store' });
      const result: unknown = await response.json();
      if (!response.ok) {
        const message = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        throw new Error(typeof message === 'string' ? message : 'İşlem tamamlanamadı.');
      }
      if (step === 'start') {
        const nextEmail = typeof payload.new_email === 'string' ? payload.new_email.trim() : '';
        setEmail(nextEmail); setStep('verify');
        setNotice('Adres uygunsa sekiz haneli doğrulama kodu gönderilir. Kod 20 dakika geçerlidir.');
      } else {
        setStep('done');
        setNotice('E-posta adresiniz değiştirildi. Güvenlik için diğer oturumlar kapatıldı; yeni adresinizle tekrar giriş yapın.');
      }
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'İşlem tamamlanamadı.'); }
    finally { setBusy(false); }
  }

  return <div className="security-card email-change" aria-labelledby="email-change-heading">
    <h2 id="email-change-heading">E-posta adresini değiştir</h2>
    <p>Mevcut parolanızla isteği doğrulayın. Yeni adres etkinleşmeden önce o adrese gönderilen kod gerekir; değişiklikten sonra bütün oturumlardan çıkış yapılır.</p>
    {!enabled ? <p className="notice">E-posta değişikliği geçici olarak kapalıdır. Bu işlem açılmadan önce Verinox doğrulama e-postası ve güvenli teslimat kuyruğu hazır olmalıdır.</p> : <>
    {notice && <p className="form-status" role="status" aria-live="polite">{notice}</p>}
    {error && <p className="form-status error" role="alert">{error}</p>}
    {step === 'start' && <form className="profile-form" onSubmit={submit}>
      <p className="registration-email">Geçerli adres: {currentEmail}</p>
      <div className="field"><label htmlFor="email-change-address">Yeni e-posta</label><input id="email-change-address" name="new_email" type="email" autoComplete="email" required maxLength={254} /></div>
      <div className="field"><label htmlFor="email-change-password">Mevcut parola</label><input id="email-change-password" name="current_password" type="password" autoComplete="current-password" required maxLength={1024} /></div>
      <button className="submit" disabled={busy}>{busy ? 'İstek gönderiliyor…' : 'Doğrulama kodu iste'}</button>
    </form>}
    {step === 'verify' && <form className="profile-form" onSubmit={submit}>
      <p className="registration-email">Yeni adres: {email}</p>
      <div className="field"><label htmlFor="email-change-code">E-postayla gelen 8 haneli kod</label><input id="email-change-code" name="code" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{8}" minLength={8} maxLength={8} required /></div>
      <button className="submit" disabled={busy}>{busy ? 'Doğrulanıyor…' : 'Adresi doğrula ve değiştir'}</button>
      <button className="registration-back" type="button" disabled={busy} onClick={() => { setStep('start'); setError(''); setNotice(''); }}>Adres değiştir</button>
    </form>}
    {step === 'done' && <Link className="submit email-login-link" href="/giris">Yeni adresle giriş yap</Link>}
    </>}
  </div>;
}
