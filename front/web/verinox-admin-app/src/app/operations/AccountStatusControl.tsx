'use client';

import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';

export default function AccountStatusControl({ id, status }: { id: string; status: string }) {
  const router = useRouter();
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [key, setKey] = useState<string | null>(null);
  if (status !== 'active' && status !== 'suspended') return null;
  const target = status === 'active' ? 'suspended' : 'active';

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy || reason.trim().length < 8) return;
    const requestKey = key ?? crypto.randomUUID();
    if (!key) setKey(requestKey);
    setBusy(true);
    setMessage('');
    try {
      const response = await fetch(`/api/verinox/customer-accounts/${encodeURIComponent(id)}/status`, {
        method: 'PATCH',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': requestKey },
        body: JSON.stringify({ status: target, reason: reason.trim() }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Le statut du compte n’a pas pu être modifié.');
        return;
      }
      setMessage(target === 'suspended' ? 'Compte suspendu. Ses membres ne peuvent plus ouvrir cet espace.' : 'Compte réactivé.');
      setReason('');
      setKey(null);
      router.refresh();
    } catch {
      setMessage('Connexion interrompue. Réessayez sans modifier le motif.');
    } finally { setBusy(false); }
  }

  return <form className="account-status-control" onSubmit={submit}>
    <label className="sr-only" htmlFor={`status-reason-${id}`}>Motif de {target === 'suspended' ? 'suspension' : 'réactivation'}</label>
    <input id={`status-reason-${id}`} value={reason} onChange={(event) => { setReason(event.target.value); setKey(null); }} minLength={8} maxLength={500} required placeholder="Motif obligatoire (8 caractères minimum)" />
    <button type="submit" disabled={busy || reason.trim().length < 8}>{busy ? 'Enregistrement…' : target === 'suspended' ? 'Suspendre' : 'Réactiver'}</button>
    <span className="form-status" role="status" aria-live="polite">{message}</span>
  </form>;
}
