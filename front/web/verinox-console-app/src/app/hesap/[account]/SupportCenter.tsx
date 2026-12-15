'use client';

import { useCallback, useEffect, useState, type FormEvent } from 'react';

type Ticket = { id: string; subject: string; category: string; status: string; priority: string; messages_count: number; last_message_at: string | null; created_at: string | null };
type Message = { id: number; sender_type: 'customer' | 'platform'; body: string; created_at: string | null };
type Detail = Ticket & { customer_account_id: string; messages: Message[] };
const categoryNames: Record<string, string> = { general: 'Genel', billing: 'Faturalandırma', domain: 'Alan adı', hosting: 'Hosting', technical: 'Teknik', account: 'Hesap', other: 'Diğer' };
const statusNames: Record<string, string> = { open: 'Açık', pending: 'Yanıt bekleniyor', resolved: 'Çözüldü', closed: 'Kapalı' };

export default function SupportCenter({ account, initialTicket }: { account: string; initialTicket?: string }) {
  const [tickets, setTickets] = useState<Ticket[]>([]);
  const [selected, setSelected] = useState<Detail | null>(null);
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [creating, setCreating] = useState(false);
  const [createKey, setCreateKey] = useState<string | null>(null);
  const [replyKey, setReplyKey] = useState<string | null>(null);
  const [notice, setNotice] = useState('');

  const reload = useCallback(async (ticketId?: string) => {
    setLoading(true); setError('');
    try {
      const query = new URLSearchParams({ account, ...(ticketId ? { ticket: ticketId } : {}) });
      const response = await fetch(`/api/verinox/support?${query}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Destek bilgileri alınamadı.');
      if (ticketId) {
        const data = (payload as Record<string, unknown>).data;
        if (data && typeof data === 'object') setSelected(data as Detail);
      } else {
        const data = (payload as Record<string, unknown>).data;
        if (Array.isArray(data)) setTickets(data as Ticket[]);
      }
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Destek hizmeti geçici olarak yanıt vermiyor.'); }
    finally { setLoading(false); }
  }, [account]);

  useEffect(() => { void reload(initialTicket); }, [reload, initialTicket]);

  async function mutate(body: Record<string, unknown>, key: string) {
    const response = await fetch('/api/verinox/support', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify({ ...body, account }), cache: 'no-store' });
    const result: unknown = await response.json();
    if (!response.ok) {
      const text = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
      throw new Error(typeof text === 'string' ? text : 'İşlem tamamlanamadı.');
    }
    return result as Record<string, unknown>;
  }

  async function create(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (busy) return;
    const form = event.currentTarget; const values = new FormData(form);
    const key = createKey ?? crypto.randomUUID(); if (!createKey) setCreateKey(key);
    setBusy(true); setNotice('');
    try {
      const result = await mutate({ operation: 'create', subject: values.get('subject'), category: values.get('category'), message: values.get('message') }, key);
      const data = result.data as Detail | undefined;
      setCreateKey(null); setCreating(false); form.reset(); setNotice('Destek kaydınız oluşturuldu. Referansı güvenli hesabınızdan görüntüleyebilirsiniz.');
      await reload(data?.id); await reload();
    } catch (reason) { setNotice(reason instanceof Error ? reason.message : 'Kayıt oluşturulamadı. Bağlantı kesildiyse formu değiştirmeden tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function reply(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (!selected || busy) return;
    const form = event.currentTarget; const data = new FormData(form); const key = replyKey ?? crypto.randomUUID();
    if (!replyKey) setReplyKey(key); setBusy(true); setNotice('');
    try {
      await mutate({ operation: 'reply', ticket: selected.id, message: data.get('message') }, key);
      setReplyKey(null); form.reset(); await reload(selected.id); await reload(); setNotice('Yanıtınız gönderildi.');
    } catch (reason) { setNotice(reason instanceof Error ? reason.message : 'Yanıt gönderilemedi. Değişiklik yapmadan tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function close() {
    if (!selected || busy || !window.confirm('Bu destek kaydını kapatmak istediğinizden emin misiniz?')) return;
    const key = replyKey ?? crypto.randomUUID(); if (!replyKey) setReplyKey(key); setBusy(true);
    try { await mutate({ operation: 'close', ticket: selected.id }, key); setReplyKey(null); await reload(selected.id); await reload(); setNotice('Destek kaydı kapatıldı.'); }
    catch (reason) { setNotice(reason instanceof Error ? reason.message : 'Kayıt kapatılamadı.'); }
    finally { setBusy(false); }
  }

  return <section className="card support-card" aria-labelledby="support-heading">
    <div className="support-heading"><div><h2 id="support-heading">Destek talepleri</h2><p>Yalnızca hesap sahibi bu yazışmaları görebilir. Parola, ödeme kartı veya erişim kodu göndermeyin.</p></div><div className="support-actions"><button type="button" className="support-secondary" onClick={() => void reload(selected?.id)}>Yenile</button><button type="button" className="support-secondary" onClick={() => { setCreating((value) => !value); setSelected(null); setNotice(''); }}>{creating ? 'Listeye dön' : 'Yeni talep oluştur'}</button></div></div>
    {notice && <p className="form-status" role="status" aria-live="polite">{notice}</p>}
    {creating ? <form className="support-form" onSubmit={create} onChange={() => setCreateKey(null)}>
      <div className="field"><label htmlFor={`support-subject-${account}`}>Konu</label><input id={`support-subject-${account}`} name="subject" required minLength={3} maxLength={200} /></div>
      <div className="field"><label htmlFor={`support-category-${account}`}>Kategori</label><select id={`support-category-${account}`} name="category" defaultValue="general">{Object.entries(categoryNames).map(([value, label]) => <option value={value} key={value}>{label}</option>)}</select></div>
      <div className="field"><label htmlFor={`support-message-${account}`}>Mesajınız</label><textarea id={`support-message-${account}`} name="message" required minLength={10} maxLength={5000} rows={6} /></div>
      <button className="submit" disabled={busy}>{busy ? 'Gönderiliyor…' : 'Destek talebi gönder'}</button>
    </form> : selected ? <div className="support-thread"><button type="button" className="support-back" onClick={() => { setSelected(null); setNotice(''); }}>← Taleplerime dön</button><h3>{selected.subject}</h3><p>{categoryNames[selected.category] ?? selected.category} · {statusNames[selected.status] ?? selected.status} · {selected.id}</p><ol className="support-messages">{selected.messages?.map((message) => <li className={message.sender_type === 'platform' ? 'support-message staff' : 'support-message'} key={message.id}><strong>{message.sender_type === 'platform' ? 'Verinox Destek' : 'Hesabınız'}</strong><p>{message.body}</p><time>{message.created_at ? new Date(message.created_at).toLocaleString('tr-TR') : ''}</time></li>)}</ol>{selected.status !== 'closed' && <><form className="support-form" onSubmit={reply} onChange={() => setReplyKey(null)}><div className="field"><label htmlFor={`support-reply-${selected.id}`}>Yanıtınız</label><textarea id={`support-reply-${selected.id}`} name="message" required minLength={2} maxLength={5000} rows={4} /></div><button className="submit" disabled={busy}>{busy ? 'Gönderiliyor…' : 'Yanıt gönder'}</button></form><button className="support-close" type="button" disabled={busy} onClick={() => void close()}>Talebi kapat</button></>}</div> : loading ? <p>Destek kayıtları yükleniyor…</p> : error ? <div className="notice" role="alert">{error} <button type="button" onClick={() => void reload()}>Tekrar dene</button></div> : tickets.length ? <ul className="support-list">{tickets.map((ticket) => <li key={ticket.id}><button type="button" onClick={() => void reload(ticket.id)}><span><strong>{ticket.subject}</strong><small>{categoryNames[ticket.category] ?? ticket.category} · {ticket.messages_count} ileti</small></span><span>{statusNames[ticket.status] ?? ticket.status}</span></button></li>)}</ul> : <p>Bu hesap için henüz destek talebi yok.</p>}
    <small className="support-disclaimer">Dosya ekleme bu ekranda kapalıdır. Acil hesap güvenliği sorunlarında parola sıfırlama ve tüm cihazlardan çıkış seçeneklerini kullanın.</small>
  </section>;
}
