'use client';

import { useCallback, useEffect, useState, type FormEvent } from 'react';

type Ticket = { id: string; customer_account_id: string; account_name: string | null; subject: string; category: string; status: string; priority: string; messages_count: number; last_message_at: string | null };
type Message = { id: number; sender_type: 'customer' | 'platform'; body: string; created_at: string | null };
type Detail = Ticket & { messages: Message[] };
const statuses = ['open', 'pending', 'resolved', 'closed'];
const priorities = ['low', 'normal', 'high', 'urgent'];
const statusNames: Record<string, string> = { open: 'Açık', pending: 'Yanıt bekliyor', resolved: 'Çözüldü', closed: 'Kapalı' };
const priorityNames: Record<string, string> = { low: 'Düşük', normal: 'Normal', high: 'Yüksek', urgent: 'Acil' };

export default function SupportQueue() {
  const [tickets, setTickets] = useState<Ticket[]>([]);
  const [selected, setSelected] = useState<Detail | null>(null);
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [replyKey, setReplyKey] = useState<string | null>(null);
  const [triageKey, setTriageKey] = useState<string | null>(null);
  const [statusFilter, setStatusFilter] = useState('');
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [total, setTotal] = useState(0);

  const load = useCallback(async (ticket?: string, queuePage = page, queueStatus = statusFilter) => {
    setLoading(true); setError('');
    try {
      const params = new URLSearchParams();
      if (ticket) params.set('ticket', ticket);
      else { params.set('page', String(queuePage)); if (queueStatus) params.set('status', queueStatus); }
      const response = await fetch(`/api/verinox/support?${params.toString()}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Destek bilgileri alınamadı.');
      const data = (payload as Record<string, unknown>).data;
      if (ticket) { if (data && typeof data === 'object') setSelected(data as Detail); }
      else if (Array.isArray(data)) {
        setTickets(data as Ticket[]);
        const meta = (payload as Record<string, unknown>).meta;
        if (meta && typeof meta === 'object') {
          const pagination = meta as Record<string, unknown>;
          setLastPage(typeof pagination.last_page === 'number' ? pagination.last_page : 1);
          setTotal(typeof pagination.total === 'number' ? pagination.total : data.length);
        }
      }
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Destek hizmeti geçici olarak yanıt vermiyor.'); }
    finally { setLoading(false); }
  }, [page, statusFilter]);

  useEffect(() => { void load(); }, [load]);

  async function mutate(kind: 'reply' | 'triage', ticket: string, body: Record<string, unknown>, key: string) {
    const response = await fetch(`/api/verinox/support?ticket=${encodeURIComponent(ticket)}`, { method: kind === 'reply' ? 'POST' : 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify(body), cache: 'no-store' });
    const payload: unknown = await response.json();
    if (!response.ok) throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'İşlem tamamlanamadı.');
  }

  async function reply(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (!selected || busy) return;
    const form = event.currentTarget; const message = String(new FormData(form).get('message') ?? '').trim();
    const key = replyKey ?? crypto.randomUUID(); if (!replyKey) setReplyKey(key); setBusy(true); setNotice('');
    try { await mutate('reply', selected.id, { message }, key); setReplyKey(null); form.reset(); await load(selected.id); await load(); setNotice('Yanıt gönderildi.'); }
    catch (cause) { setNotice(cause instanceof Error ? cause.message : 'Yanıt gönderilemedi. Değiştirmeden tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  async function triage(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); if (!selected || busy) return;
    const values = new FormData(event.currentTarget); const body = { status: values.get('status'), priority: values.get('priority'), reason: values.get('reason') };
    const key = triageKey ?? crypto.randomUUID(); if (!triageKey) setTriageKey(key); setBusy(true); setNotice('');
    try { await mutate('triage', selected.id, body, key); setTriageKey(null); await load(selected.id); await load(); setNotice('Ticket güncellendi ve işlem denetim kaydına eklendi.'); }
    catch (cause) { setNotice(cause instanceof Error ? cause.message : 'Ticket güncellenemedi. Değiştirmeden tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  return <div className="support-queue">
    {notice && <p className="form-status" role="status" aria-live="polite">{notice}</p>}
    {error && <div className="notice" role="alert">{error} <button type="button" onClick={() => void load()}>Tekrar dene</button></div>}
    {!selected ? <section className="card"><h2>Verinox destek kuyruğu</h2><p>Müşteri destek talepleri, yalnızca hesap üyeliği doğrulandıktan sonra açılır.</p><div className="queue-toolbar"><label htmlFor="ticket-status-filter">Duruma göre filtrele<select id="ticket-status-filter" value={statusFilter} onChange={(event) => { setStatusFilter(event.target.value); setPage(1); }}><option value="">Tüm durumlar</option>{statuses.map((status) => <option key={status} value={status}>{statusNames[status]}</option>)}</select></label><button type="button" onClick={() => void load()}>Kuyruğu yenile</button></div>{loading ? <p>Kuyruk yükleniyor…</p> : tickets.length ? <><p className="queue-count">{total} kayıt · Sayfa {page} / {lastPage}</p><ul className="operator-ticket-list">{tickets.map((ticket) => <li key={ticket.id}><button type="button" onClick={() => void load(ticket.id)}><span><strong>{ticket.subject}</strong><small>{ticket.account_name ?? 'Verinox hesabı'} · {ticket.category} · {ticket.messages_count} ileti</small></span><span>{statusNames[ticket.status] ?? ticket.status} / {priorityNames[ticket.priority] ?? ticket.priority}</span></button></li>)}</ul><div className="queue-pagination"><button type="button" disabled={loading || page <= 1} onClick={() => setPage((current) => Math.max(1, current - 1))}>← Önceki</button><span>Sayfa {page} / {lastPage}</span><button type="button" disabled={loading || page >= lastPage} onClick={() => setPage((current) => Math.min(lastPage, current + 1))}>Sonraki →</button></div></> : <p>{statusFilter ? 'Bu durumda destek kaydı bulunamadı.' : 'Destek kaydı bulunamadı.'}</p>}</section> : <section className="card"><button className="support-back" type="button" onClick={() => { setSelected(null); setNotice(''); }}>← Kuyruğa dön</button><button className="support-back" type="button" onClick={() => void load(selected.id)}>Yazışmayı yenile</button><h2>{selected.subject}</h2><p>{selected.account_name ?? selected.customer_account_id} · {selected.category} · {selected.id}</p><ol className="operator-messages">{selected.messages.map((message) => <li className={message.sender_type === 'platform' ? 'operator-message staff' : 'operator-message'} key={message.id}><strong>{message.sender_type === 'platform' ? 'Verinox Destek' : 'Müşteri'}</strong><p>{message.body}</p><time>{message.created_at ? new Date(message.created_at).toLocaleString('tr-TR') : ''}</time></li>)}</ol><form className="operator-support-form" onSubmit={reply} onChange={() => setReplyKey(null)}><label htmlFor={`operator-reply-${selected.id}`}>Yanıt</label><textarea id={`operator-reply-${selected.id}`} name="message" rows={4} minLength={2} maxLength={5000} required /><button className="submit" disabled={busy || selected.status === 'closed'}>{busy ? 'Gönderiliyor…' : 'Yanıt gönder'}</button></form><form key={`${selected.id}-${selected.status}-${selected.priority}`} className="operator-support-form triage-form" onSubmit={triage} onChange={() => setTriageKey(null)}><h3>Durum ve öncelik</h3><div className="triage-fields"><label>Durum<select name="status" defaultValue={selected.status}>{statuses.map((status) => <option key={status} value={status}>{statusNames[status]}</option>)}</select></label><label>Öncelik<select name="priority" defaultValue={selected.priority}>{priorities.map((priority) => <option key={priority} value={priority}>{priorityNames[priority]}</option>)}</select></label></div><label htmlFor={`triage-reason-${selected.id}`}>İşlem gerekçesi</label><textarea id={`triage-reason-${selected.id}`} name="reason" rows={2} minLength={8} maxLength={500} required placeholder="En az 8 karakter" /><button className="submit" disabled={busy}>{busy ? 'Kaydediliyor…' : 'Durumu kaydet'}</button></form></section>}
  </div>;
}
