'use client';

import { useState, type FormEvent } from 'react';
import { CheckCircle2, Loader2, Mail } from 'lucide-react';

import { apiFetch } from '@/lib/api-client';

const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function ForgotPasswordForm() {
  const [email, setEmail] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState('');

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const normalizedEmail = email.trim();
    if (!EMAIL_RE.test(normalizedEmail)) {
      setError('Saisissez une adresse e-mail valide.');
      return;
    }

    setError('');
    setSubmitting(true);
    try {
      // L’API répond de façon identique qu’un compte existe ou non.
      await apiFetch('/auth/forgot-password', {
        method: 'POST',
        body: JSON.stringify({ email: normalizedEmail }),
      });
      setSent(true);
    } catch {
      setError('La demande n’a pas pu être envoyée. Réessayez dans quelques instants.');
    } finally {
      setSubmitting(false);
    }
  };

  if (sent) {
    return (
      <div role="status" className="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-950">
        <div className="flex items-center gap-2 font-bold">
          <CheckCircle2 className="h-5 w-5 text-emerald-700" aria-hidden="true" /> Vérifiez votre boîte e-mail
        </div>
        <p className="mt-2 text-sm leading-6">
          Si un compte correspond à cette adresse, un lien de réinitialisation vient d’être envoyé. Vérifiez aussi les courriers indésirables.
        </p>
      </div>
    );
  }

  return (
    <form onSubmit={submit} className="space-y-5" noValidate>
      <label htmlFor="forgot-password-email" className="block text-sm font-semibold text-slate-800">
        Adresse e-mail
      </label>
      <div className="relative -mt-3">
        <Mail className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
        <input
          id="forgot-password-email"
          name="email"
          type="email"
          autoComplete="email"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
          placeholder="vous@entreprise.com"
          disabled={submitting}
          className="h-12 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-4 text-sm text-slate-950 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 disabled:opacity-60"
        />
      </div>

      {error ? <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">{error}</p> : null}

      <button
        type="submit"
        disabled={submitting}
        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 text-sm font-bold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-60"
      >
        {submitting ? <Loader2 className="h-4 w-4 animate-spin" aria-hidden="true" /> : <Mail className="h-4 w-4" aria-hidden="true" />}
        {submitting ? 'Envoi en cours…' : 'Envoyer le lien'}
      </button>
    </form>
  );
}
