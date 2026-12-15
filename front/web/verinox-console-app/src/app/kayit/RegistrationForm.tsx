'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';
import { useRouter } from 'next/navigation';

type Values = { firstName: string; lastName: string; email: string };

async function readError(response: Response, fallback: string): Promise<string> {
  const payload: unknown = await response.json().catch(() => null);
  const error = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).error : null;
  return typeof error === 'string' ? error : fallback;
}

export default function RegistrationForm() {
  const router = useRouter();
  const [step, setStep] = useState<'identity' | 'verify'>('identity');
  const [values, setValues] = useState<Values>({ firstName: '', lastName: '', email: '' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  async function start(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (busy) return;
    const form = new FormData(event.currentTarget);
    const next = { firstName: String(form.get('firstName') ?? '').trim(), lastName: String(form.get('lastName') ?? '').trim(), email: String(form.get('email') ?? '').trim().toLowerCase() };
    setValues(next); setBusy(true); setError('');
    try {
      const response = await fetch('/api/registration/start', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(next), cache: 'no-store' });
      if (!response.ok) { setError(await readError(response, 'Doğrulama isteği başlatılamadı.')); return; }
      setStep('verify');
      setNotice('Bu adres için bir hesap oluşturulabiliyorsa, doğrulama kodu e-posta ile gönderildi. Kod 20 dakika geçerlidir. Gelmezse bir dakika sonra yeniden isteyin.');
    } catch { setError('Bağlantı kurulamadı. Bir süre sonra tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function verify(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (busy) return;
    const form = new FormData(event.currentTarget);
    const code = String(form.get('code') ?? '').trim();
    const password = String(form.get('password') ?? '');
    const passwordConfirmation = String(form.get('passwordConfirmation') ?? '');
    if (!/^\d{8}$/.test(code)) { setError('E-postadaki sekiz haneli kodu girin.'); return; }
    if (password !== passwordConfirmation) { setError('Parola onayı eşleşmiyor.'); return; }
    setBusy(true); setError('');
    try {
      const response = await fetch('/api/registration/verify', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ email: values.email, code, password, passwordConfirmation }), cache: 'no-store' });
      if (!response.ok) { setError(await readError(response, 'Hesap oluşturulamadı.')); return; }
      router.replace('/hesap');
    } catch { setError('Bağlantı kesildi. Kod ve parola değişmediyse tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function resend() {
    if (busy) return;
    setBusy(true); setError('');
    try {
      const response = await fetch('/api/registration/start', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(values), cache: 'no-store' });
      if (!response.ok) { setError(await readError(response, 'Kod yeniden gönderilemedi.')); return; }
      setNotice('Adres doğrulanabiliyorsa yeni bir kod gönderildi. En son gelen kodu kullanın.');
    } catch { setError('Bağlantı kurulamadı. Bir süre sonra tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  if (step === 'verify') return <form onSubmit={verify}>
    <p className="registration-email">Doğrulama kodu şu adres için istendi: <strong>{values.email}</strong></p>
    <div className="field"><label htmlFor="verificationCode">E-posta doğrulama kodu</label><input id="verificationCode" name="code" inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{8}" minLength={8} maxLength={8} required /></div>
    <div className="field"><label htmlFor="registrationPassword">Parola</label><input id="registrationPassword" name="password" type="password" autoComplete="new-password" minLength={12} maxLength={255} required /><small>En az 12 karakter ve bir rakam kullanın. Yaygın parolalar kabul edilmez.</small></div>
    <div className="field"><label htmlFor="registrationPasswordConfirmation">Parolayı tekrar girin</label><input id="registrationPasswordConfirmation" name="passwordConfirmation" type="password" autoComplete="new-password" minLength={12} maxLength={255} required /></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'E-posta doğrulanıyor…' : 'E-postayı doğrula ve hesabı oluştur'}</button>
    <p className="error" role="alert">{error}</p><p className="form-status" role="status" aria-live="polite">{notice}</p>
    <button className="registration-back" type="button" disabled={busy} onClick={() => void resend()}>Doğrulama kodunu yeniden gönder</button>
    <button className="registration-back" type="button" disabled={busy} onClick={() => { setStep('identity'); setError(''); setNotice(''); }}>E-posta adresini değiştir</button>
  </form>;

  return <form onSubmit={start}>
    <div className="field"><label htmlFor="registrationFirstName">Ad</label><input id="registrationFirstName" name="firstName" autoComplete="given-name" required maxLength={100} /></div>
    <div className="field"><label htmlFor="registrationLastName">Soyad</label><input id="registrationLastName" name="lastName" autoComplete="family-name" required maxLength={100} /></div>
    <div className="field"><label htmlFor="registrationEmail">E-posta adresi</label><input id="registrationEmail" name="email" type="email" autoComplete="email" autoCapitalize="none" required maxLength={254} /></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'İstek gönderiliyor…' : 'Doğrulama kodu iste'}</button>
    <p className="error" role="alert">{error}</p>
    <p className="registration-hint">Bu adres için daha önce hesap oluşturduysanız <Link href="/parola-yardim">parolanızı sıfırlayın</Link>. E-posta adresi doğrulanmamış mevcut kimlikler, gelen kod ve yeni parola ile güvenli biçimde doğrulanabilir.</p>
  </form>;
}
