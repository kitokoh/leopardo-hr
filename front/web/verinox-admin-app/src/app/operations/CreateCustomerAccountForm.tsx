'use client';

import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';

export default function CreateCustomerAccountForm() {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [createdId, setCreatedId] = useState('');
  const [idempotencyKey, setIdempotencyKey] = useState<string | null>(null);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    const form = event.currentTarget;
    const values = new FormData(form);
    const key = idempotencyKey ?? crypto.randomUUID();
    if (!idempotencyKey) setIdempotencyKey(key);
    setBusy(true);
    setMessage('');
    setCreatedId('');
    try {
      const response = await fetch('/api/verinox/customer-accounts', {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': key },
        body: JSON.stringify({ displayName: values.get('displayName'), legalName: values.get('legalName'), ownerEmail: values.get('ownerEmail'), ownerEmailConfirmation: values.get('ownerEmailConfirmation') }),
        cache: 'no-store',
      });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Le compte n’a pas pu être créé.');
        return;
      }
      if (response.status === 202) {
        setMessage('La création est toujours en cours. Réessayez sans modifier la demande.');
        return;
      }
      const data = result && typeof result === 'object' ? (result as Record<string, unknown>).data : null;
      const id = data && typeof data === 'object' ? (data as Record<string, unknown>).id : null;
      if (typeof id !== 'string') { setMessage('Réponse reçue sans identifiant de compte.'); return; }
      setCreatedId(id);
      setMessage('Compte client créé et propriétaire actif rattaché. Aucun e-mail d’invitation n’a été envoyé.');
      setIdempotencyKey(null);
      form.reset();
      router.refresh();
    } catch {
      setMessage('Connexion interrompue. Réessayez sans modifier la demande pour éviter un doublon.');
    } finally { setBusy(false); }
  }

  return <form className="create-account-form" onSubmit={submit} onChange={() => { setIdempotencyKey(null); setCreatedId(''); }}>
    <div className="field"><label htmlFor="displayName">Nom du compte</label><input id="displayName" name="displayName" required minLength={2} maxLength={160} /></div>
    <div className="field"><label htmlFor="legalName">Raison sociale <span>(facultatif)</span></label><input id="legalName" name="legalName" maxLength={200} /></div>
    <div className="field"><label htmlFor="ownerEmail">E-mail vérifié du propriétaire</label><input id="ownerEmail" name="ownerEmail" type="email" autoComplete="email" autoCapitalize="none" required maxLength={254} /><small>Seule une identité Verinox active avec e-mail vérifié peut être rattachée. Cette action ne crée pas d’identité et n’envoie pas d’invitation.</small></div>
    <div className="field"><label htmlFor="ownerEmailConfirmation">Confirmer l’e-mail du propriétaire</label><input id="ownerEmailConfirmation" name="ownerEmailConfirmation" type="email" autoComplete="off" autoCapitalize="none" required maxLength={254} /></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'Création sécurisée…' : 'Créer le compte et rattacher son propriétaire'}</button>
    <p className={createdId ? 'form-status success' : 'form-status'} role="status" aria-live="polite">{message}</p>
    {createdId && <small className="account-created-id">Référence : {createdId}</small>}
  </form>;
}
