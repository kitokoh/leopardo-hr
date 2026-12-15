'use client';

import { useCallback, useEffect, useState, type FormEvent } from 'react';

type Invitation = { id: number; account_name: string; expires_at: string; created_at: string };

export default function InvitationsInbox({ enabled }: { enabled: boolean }) {
  const [items, setItems] = useState<Invitation[]>([]);
  const [codes, setCodes] = useState<Record<number, string>>({});
  const [keys, setKeys] = useState<Record<number, string>>({});
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);

  const refresh = useCallback(async () => {
    setLoading(true); setError('');
    try {
      const response = await fetch('/api/verinox/account-invitations', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Davetler alınamadı.');
      const data = (payload as Record<string, unknown>).data;
      if (!Array.isArray(data)) throw new Error('Davet yanıtı geçersiz.');
      setItems(data as Invitation[]);
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Davetler geçici olarak alınamıyor.'); }
    finally { setLoading(false); }
  }, []);

  useEffect(() => { void refresh(); }, [refresh]);

  async function accept(event: FormEvent<HTMLFormElement>, id: number) {
    event.preventDefault(); if (busy !== null) return;
    const code = codes[id] ?? '';
    const key = keys[id] ?? crypto.randomUUID();
    setKeys((current) => ({ ...current, [id]: key })); setBusy(id); setError(''); setNotice('');
    try {
      const response = await fetch('/api/verinox/account-invitations', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify({ id: String(id), code }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok) throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Davet kabul edilemedi.');
      setNotice('Hesaba katıldınız. Hesap listeniz yenileniyor.');
      await refresh();
      window.location.reload();
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Davet kabul edilemedi. Kodu değiştirmeden tekrar deneyin.'); }
    finally { setBusy(null); }
  }

  return <section className="card"><div className="card-heading"><div><h2>Hesap davetleri</h2><p>Katılmak için davetin gönderildiği doğrulanmış e-posta adresiyle giriş yapın.</p></div><button className="secondary-button" type="button" onClick={() => void refresh()} disabled={loading}>Yenile</button></div>{!enabled && items.length > 0 && <div className="notice">Davet kabulü geçici olarak kapalıdır. Kod geçerlilik süresi içinde davet sahibine bildirin.</div>}
    {notice && <p className="form-status success" role="status">{notice}</p>}{error && <p className="form-status" role="alert">{error}</p>}
    {loading ? <p>Davetler yükleniyor…</p> : items.length ? <ul className="invitation-list">{items.map((invitation) => <li key={invitation.id}><div><strong>{invitation.account_name}</strong><small>Son geçerlilik: {new Date(invitation.expires_at).toLocaleString('tr-TR')}</small></div><form onSubmit={(event) => void accept(event, invitation.id)}><label htmlFor={`invitation-code-${invitation.id}`}>E-postadaki 8 haneli kod</label><div><input id={`invitation-code-${invitation.id}`} inputMode="numeric" autoComplete="one-time-code" pattern="[0-9]{8}" maxLength={8} required value={codes[invitation.id] ?? ''} onChange={(event) => { setCodes((current) => ({ ...current, [invitation.id]: event.target.value.replace(/\D/g, '').slice(0, 8) })); setKeys((current) => { const next = { ...current }; delete next[invitation.id]; return next; }); }} /><button className="submit" disabled={busy !== null || !enabled}>{busy === invitation.id ? 'Onaylanıyor…' : 'Davetiyeyi kabul et'}</button></div></form></li>)}</ul> : <p>Bekleyen davetiniz yok.</p>}
  </section>;
}
