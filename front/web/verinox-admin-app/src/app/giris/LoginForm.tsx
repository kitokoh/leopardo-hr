'use client';

import { useState, type FormEvent } from 'react';
import { useRouter } from 'next/navigation';

export default function LoginForm() {
  const router = useRouter();
  const [pending, setPending] = useState(false);
  const [error, setError] = useState('');
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setPending(true);
    setError('');
    const data = new FormData(event.currentTarget);
    try {
      const response = await fetch('/api/session', {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ email: data.get('email'), password: data.get('password'), two_fa_code: data.get('two_fa_code') }),
      });
      if (response.ok) { router.replace('/operations'); return; }
      const result: unknown = await response.json().catch(() => null);
      const message = result && typeof result === 'object' && typeof (result as Record<string, unknown>).error === 'string'
        ? String((result as Record<string, unknown>).error)
        : 'Connexion refusée. Vérifiez vos identifiants et votre code MFA.';
      setError(message);
    } catch { setError('Connexion impossible. Réessayez plus tard.'); }
    finally { setPending(false); }
  }
  return <form method="post" onSubmit={submit}>
    <div className="field"><label htmlFor="email">E-mail opérateur</label><input id="email" name="email" type="email" autoComplete="username" autoCapitalize="none" required maxLength={254}/></div>
    <div className="field"><label htmlFor="password">Parola</label><input id="password" name="password" type="password" autoComplete="current-password" required maxLength={1024}/></div>
    <div className="field"><label htmlFor="two_fa_code">Code MFA (application d’authentification)</label><input id="two_fa_code" name="two_fa_code" type="text" inputMode="numeric" autoComplete="one-time-code" required minLength={4} maxLength={64}/></div>
    <button className="submit" type="submit" disabled={pending}>{pending ? 'Vérification…' : 'Accès opérateur sécurisé'}</button>
    <p className="error" role="status" aria-live="polite">{error}</p>
  </form>;
}
