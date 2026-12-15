'use client';

import { useState, type FormEvent } from 'react';

type Props = { firstName: string; lastName: string; email: string; preferredLanguage: 'tr' | 'en' | 'fr' | 'ar' };

export default function ProfileForm({ firstName, lastName, email, preferredLanguage }: Props) {
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [success, setSuccess] = useState(false);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    setBusy(true);
    setMessage('');
    setSuccess(false);
    try {
      const response = await fetch('/api/profile', {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ firstName: String(data.get('firstName') ?? ''), lastName: String(data.get('lastName') ?? ''), preferredLanguage: String(data.get('preferredLanguage') ?? '') }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Profil güncellenemedi. Daha sonra tekrar deneyin.');
        return;
      }
      setSuccess(true);
      setMessage('Profiliniz güncellendi.');
    } catch {
      setMessage('Bağlantı kurulamadı. Daha sonra tekrar deneyin.');
    } finally {
      setBusy(false);
    }
  }

  return <form onSubmit={submit}>
    <div className="field"><label htmlFor="email">E-posta</label><input id="email" type="email" value={email} readOnly aria-describedby="email-note" /><small id="email-note">Güvenlik nedeniyle e-posta adresi buradan değiştirilemez.</small></div>
    <div className="field"><label htmlFor="firstName">Ad</label><input id="firstName" name="firstName" defaultValue={firstName} required maxLength={100} autoComplete="given-name" /></div>
    <div className="field"><label htmlFor="lastName">Soyad</label><input id="lastName" name="lastName" defaultValue={lastName} required maxLength={100} autoComplete="family-name" /></div>
    <div className="field"><label htmlFor="preferredLanguage">Tercih ettiğiniz dil</label><select id="preferredLanguage" name="preferredLanguage" defaultValue={preferredLanguage}><option value="tr">Türkçe</option><option value="en">English</option><option value="fr">Français</option><option value="ar">العربية</option></select><small>Bu tercih profilinizde saklanır. Müşteri panelinin arayüzü şu anda Türkçedir.</small></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'Kaydediliyor…' : 'Profili kaydet'}</button>
    <p className={success ? 'form-status success' : 'form-status'} role="status" aria-live="polite">{message}</p>
  </form>;
}
