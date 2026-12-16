'use client';

import { useCallback, useEffect, useState, type FormEvent } from 'react';

type PendingInvitation = { id: number; email: string; expires_at: string; created_at: string };
type ActiveMember = { user_id: number; email: string; name: string; role: string; joined_at: string | null };

export default function AccountInviteForm({ account, enabled }: { account: string; enabled: boolean }) {
  const [email, setEmail] = useState('');
  const [key, setKey] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [invitations, setInvitations] = useState<PendingInvitation[]>([]);
  const [members, setMembers] = useState<ActiveMember[]>([]);
  const [revokeKeys, setRevokeKeys] = useState<Record<number, string>>({});
  const [memberKeys, setMemberKeys] = useState<Record<number, string>>({});
  const [queueError, setQueueError] = useState('');

  const refresh = useCallback(async () => {
    setQueueError('');
    try {
      const response = await fetch(`/api/verinox/customer-accounts/${encodeURIComponent(account)}/invitations`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object' || !Array.isArray((payload as Record<string, unknown>).data)) throw new Error('Ekip erişimi yenilenemedi.');
      {
        const responseData = payload as { data: PendingInvitation[]; members?: ActiveMember[] };
        setInvitations(responseData.data);
        setMembers(Array.isArray(responseData.members) ? responseData.members : []);
      }
    } catch (cause) { setQueueError(cause instanceof Error ? cause.message : 'Ekip erişimi geçici olarak alınamıyor.'); }
  }, [account]);

  useEffect(() => { void refresh(); }, [refresh]);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (busy || !enabled) return;
    const stableKey = key ?? crypto.randomUUID();
    setKey(stableKey); setBusy(true); setMessage(''); setError('');
    try {
      const response = await fetch(`/api/verinox/customer-accounts/${encodeURIComponent(account)}/invitations`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': stableKey }, body: JSON.stringify({ email }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (response.status !== 202) throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Davet gönderilemedi.');
      setMessage('Davet uygunsa e-postayla gönderildi. Kod 20 dakika geçerlidir; alıcı hesabı doğrulanmış adresiyle açıp davet kutusuna girmelidir.');
      setEmail(''); setKey(null);
      await refresh();
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Davet gönderilemedi. Değiştirmeden tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function revoke(invitationId: number) {
    if (busy) return;
    const stableKey = revokeKeys[invitationId] ?? crypto.randomUUID();
    setRevokeKeys((current) => ({ ...current, [invitationId]: stableKey })); setBusy(true); setError(''); setMessage('');
    try {
      const response = await fetch(`/api/verinox/customer-accounts/${encodeURIComponent(account)}/invitations/${invitationId}`, { method: 'DELETE', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': stableKey }, body: JSON.stringify({ reason: 'Hesap sahibi daveti geri çekti.' }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok) throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Davet iptal edilemedi.');
      setRevokeKeys((current) => { const next = { ...current }; delete next[invitationId]; return next; });
      setMessage('Davet iptal edildi.'); await refresh();
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Davet iptal edilemedi.'); }
    finally { setBusy(false); }
  }

  async function removeMember(member: ActiveMember) {
    if (busy || member.role === 'owner' || !window.confirm(`${member.name || member.email} adlı ekip üyesinin bu hesaba erişimi kaldırılsın mı?`)) return;
    const stableKey = memberKeys[member.user_id] ?? crypto.randomUUID();
    setMemberKeys((current) => ({ ...current, [member.user_id]: stableKey })); setBusy(true); setError(''); setMessage('');
    try {
      const response = await fetch(`/api/verinox/customer-accounts/${encodeURIComponent(account)}/members/${member.user_id}`, { method: 'DELETE', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': stableKey }, body: JSON.stringify({ reason: 'Hesap sahibi ekip erişimini kaldırdı.' }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok) throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Ekip üyesi kaldırılamadı.');
      setMemberKeys((current) => { const next = { ...current }; delete next[member.user_id]; return next; });
      setMessage('Ekip üyesinin erişimi kaldırıldı.'); await refresh();
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Ekip üyesi kaldırılamadı.'); }
    finally { setBusy(false); }
  }

  return <section className="card"><h2>Ekip erişimi</h2><p>Hesap sahibi ekip üyelerini görebilir, davetleri geri çekebilir ve üyelerin erişimini kaldırabilir. Hesap sahibinin rolü bu ekrandan değiştirilemez.</p>{queueError && <p className="form-status" role="alert">{queueError} <button type="button" className="secondary-button" onClick={() => void refresh()}>Yenile</button></p>}<h3 className="pending-heading">Etkin üyeler</h3><ul className="pending-invitations">{members.map((member) => <li key={member.user_id}><div><strong>{member.name || member.email}</strong><small>{member.email} · {member.role === 'owner' ? 'Hesap sahibi' : 'Ekip üyesi'}</small></div>{member.role !== 'owner' && <button type="button" className="cancel-invitation" disabled={busy} onClick={() => void removeMember(member)}>Erişimi kaldır</button>}</li>)}</ul>{enabled ? <form className="invite-form" onSubmit={(event) => void submit(event)} onChange={() => { setKey(null); setMessage(''); }}><label htmlFor="account-invite-email">Ekip arkadaşınızın e-postası</label><div><input id="account-invite-email" type="email" maxLength={254} autoComplete="email" required value={email} onChange={(event) => setEmail(event.target.value)} /><button className="submit" disabled={busy}>{busy ? 'Gönderiliyor…' : 'Davet gönder'}</button></div></form> : <div className="notice">Yeni davet gönderimi kapalı. Davet gönderimi için Verinox e-posta kuyruğu ve `VERINOX_ACCOUNT_INVITATIONS_ENABLED` ayarı doğrulanmalıdır. Var olan davetleri geri çekebilirsiniz.</div>}{message && <p className="form-status success" role="status">{message}</p>}{error && <p className="form-status" role="alert">{error}</p>}<h3 className="pending-heading">Bekleyen davetler</h3>{invitations.length ? <ul className="pending-invitations">{invitations.map((invitation) => <li key={invitation.id}><div><strong>{invitation.email}</strong><small>Geçerlilik: {new Date(invitation.expires_at).toLocaleString('tr-TR')}</small></div><button type="button" className="cancel-invitation" disabled={busy} onClick={() => void revoke(invitation.id)}>Daveti geri çek</button></li>)}</ul> : <p>Bekleyen davet yok.</p>}</section>;
}

