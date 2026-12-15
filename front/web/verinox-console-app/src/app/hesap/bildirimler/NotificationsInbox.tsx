'use client';

import { useCallback, useEffect, useState } from 'react';

type Notification = { id: number; type: string; title: string; body: string; data: Record<string, unknown>; read: boolean; created_at: string | null };
type Inbox = { data: Notification[]; meta: { unread: number } };
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

export default function NotificationsInbox() {
  const [items, setItems] = useState<Notification[]>([]);
  const [unread, setUnread] = useState(0);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const reload = useCallback(async () => {
    setError('');
    try {
      const response = await fetch('/api/notifications', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Bildirimler alınamadı.');
      const result = payload as Inbox;
      if (!Array.isArray(result.data) || !result.meta || typeof result.meta.unread !== 'number') throw new Error('Bildirim yanıtı geçersiz.');
      setItems(result.data); setUnread(result.meta.unread);
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Bildirimler geçici olarak alınamıyor.'); }
  }, []);
  useEffect(() => { void reload(); }, [reload]);

  async function mark(id?: number) {
    if (busy) return;
    setBusy(true); setError('');
    try {
      const response = await fetch('/api/notifications', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(id ? { id } : { operation: 'read-all' }), cache: 'no-store' });
      if (!response.ok) throw new Error('Bildirim durumu güncellenemedi.');
      await reload();
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Bildirim güncellenemedi.'); }
    finally { setBusy(false); }
  }

  return <section className="card" aria-labelledby="notifications-heading">
    <div className="support-heading"><div><h2 id="notifications-heading">Gelen kutusu</h2><p>{unread} okunmamış bildirim</p></div><div className="support-actions"><button type="button" className="support-secondary" onClick={() => void reload()}>Yenile</button>{unread > 0 && <button type="button" className="support-secondary" disabled={busy} onClick={() => void mark()}>Tümünü okundu işaretle</button>}</div></div>
    {error && <p className="form-status" role="alert">{error}</p>}
    {items.length === 0 ? <p>Şu anda bildiriminiz yok.</p> : <ul className="notification-list">{items.map((item) => {
      const account = typeof item.data?.account_id === 'string' && uuid.test(item.data.account_id) ? item.data.account_id : null;
      const ticket = typeof item.data?.ticket_id === 'string' && uuid.test(item.data.ticket_id) ? item.data.ticket_id : null;
      const href = item.type === 'verinox_support_reply' && account && ticket ? `/hesap/${encodeURIComponent(account)}?ticket=${encodeURIComponent(ticket)}` : null;
      return <li key={item.id} className={item.read ? 'notification-item' : 'notification-item unread'}><div><strong>{item.title}</strong><p>{item.body}</p>{item.created_at && <time dateTime={item.created_at}>{new Date(item.created_at).toLocaleString('tr-TR')}</time>}{href && <p><a href={href}>Destek talebini görüntüle</a></p>}</div>{!item.read && <button type="button" className="support-secondary" disabled={busy} onClick={() => void mark(item.id)}>Okundu</button>}</li>;
    })}</ul>}
  </section>;
}
