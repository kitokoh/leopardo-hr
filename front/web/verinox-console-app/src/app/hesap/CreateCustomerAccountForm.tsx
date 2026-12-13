'use client';

import { useRouter } from 'next/navigation';
import { useState, type FormEvent } from 'react';

export default function CreateCustomerAccountForm() {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [key, setKey] = useState<string | null>(null);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (busy) return;
    const form = event.currentTarget; const data = new FormData(form);
    const requestKey = key ?? crypto.randomUUID(); if (!key) setKey(requestKey);
    setBusy(true); setMessage('');
    try {
      const response = await fetch('/api/verinox/customer-accounts', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': requestKey }, body: JSON.stringify({ displayName: data.get('displayName'), legalName: data.get('legalName') }), cache: 'no-store' });
      const result: unknown = await response.json();
      if (!response.ok) {
        const error = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setMessage(typeof error === 'string' ? error : 'Müşteri hesabı oluşturulamadı.'); return;
      }
      const payload = result && typeof result === 'object' ? (result as Record<string, unknown>).data : null;
      const id = payload && typeof payload === 'object' ? (payload as Record<string, unknown>).id : null;
      if (typeof id !== 'string') { setMessage('Hesap oluşturuldu, ancak hesap referansı alınamadı.'); return; }
      setKey(null);
      router.push(`/hesap/${encodeURIComponent(id)}`);
      router.refresh();
    } catch { setMessage('Bağlantı kesildi. Aynı bilgileri değiştirmeden yeniden deneyin.'); }
    finally { setBusy(false); }
  }

  return <form className="customer-account-create" onSubmit={submit} onChange={() => setKey(null)}>
    <div className="field"><label htmlFor="newCustomerAccountName">Hesap adı</label><input id="newCustomerAccountName" name="displayName" required minLength={2} maxLength={160} autoComplete="organization" /></div>
    <div className="field"><label htmlFor="newCustomerAccountLegalName">Ticari unvan <span>(isteğe bağlı)</span></label><input id="newCustomerAccountLegalName" name="legalName" maxLength={200} autoComplete="organization" /></div>
    <button className="submit" type="submit" disabled={busy}>{busy ? 'Güvenli şekilde oluşturuluyor…' : 'Müşteri hesabı oluştur'}</button>
    <p className="form-status" role="status" aria-live="polite">{message}</p>
  </form>;
}
