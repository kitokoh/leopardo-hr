'use client';

import Link from 'next/link';

import { useState, type FormEvent } from 'react';
import { useRouter } from 'next/navigation';

export default function LoginForm({ returnTo }: { returnTo: string }) {
  const router = useRouter();
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setPending(true);
    setError('');
    const form = new FormData(event.currentTarget);
    try {
      const response = await fetch('/api/session', {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email: form.get('email'), password: form.get('password') }),
      });
      if (response.ok) {
        router.replace(returnTo);
        return;
      }
      const result: unknown = await response.json().catch(() => null);
      const message = result && typeof result === 'object' && typeof (result as Record<string, unknown>).error === 'string'
        ? String((result as Record<string, unknown>).error)
        : 'Oturum açılamadı. Bilgilerinizi kontrol edip tekrar deneyin.';
      setError(response.status === 429 ? 'Çok fazla deneme yapıldı. Biraz bekleyip tekrar deneyin.' : message);
    } catch {
      setError('Bağlantı kurulamadı. Lütfen daha sonra tekrar deneyin.');
    } finally { setPending(false); }
  }

  return <form method="post" onSubmit={submit}>
    <div className="field"><label htmlFor="email">E-posta adresi</label><input autoComplete="username" autoCapitalize="none" id="email" name="email" type="email" required maxLength={254} /></div>
    <div className="field"><label htmlFor="password">Parola</label><input autoComplete="current-password" id="password" name="password" type="password" required maxLength={1024} /></div>
    <button className="submit" type="submit" disabled={pending}>{pending ? 'Kontrol ediliyor…' : 'Güvenli şekilde giriş yap'}</button>
    <p className="error" role="status" aria-live="polite">{error}</p>
    <Link className="home-link" href="/parola-yardim">Parolanızı mı unuttunuz?</Link>
    <Link className="home-link" href="/kayit">Yeni müşteri misiniz? Hesap oluşturun</Link>
  </form>;
}
