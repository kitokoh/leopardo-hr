'use client';

import { useEffect, useState } from 'react';

export default function NotificationPreferences() {
  const [enabled, setEnabled] = useState(true);
  const [loaded, setLoaded] = useState(false);
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    void fetch('/api/verinox/notification-preferences', { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(async (response) => {
        const payload: unknown = await response.json();
        if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Bildirim tercihi yüklenemedi.');
        const data = (payload as Record<string, unknown>).data;
        if (!data || typeof data !== 'object' || typeof (data as Record<string, unknown>).support_email_enabled !== 'boolean') throw new Error('Bildirim yanıtı geçersiz.');
        if (active) setEnabled((data as { support_email_enabled: boolean }).support_email_enabled);
      })
      .catch((reason: unknown) => { if (active) setError(reason instanceof Error ? reason.message : 'Bildirim tercihi yüklenemedi.'); })
      .finally(() => { if (active) setLoaded(true); });
    return () => { active = false; };
  }, []);

  async function save() {
    if (!loaded || busy) return;
    setBusy(true); setError(''); setMessage('');
    try {
      const response = await fetch('/api/verinox/notification-preferences', { method: 'PATCH', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ support_email_enabled: enabled }), cache: 'no-store' });
      const payload: unknown = await response.json();
      if (!response.ok || !payload || typeof payload !== 'object') throw new Error('Tercih kaydedilemedi.');
      setMessage('Tercihiniz kaydedildi.');
    } catch (reason) { setError(reason instanceof Error ? reason.message : 'Tercih kaydedilemedi.'); }
    finally { setBusy(false); }
  }

  return <section className="card" aria-labelledby="notification-preferences-heading">
    <h2 id="notification-preferences-heading">Bildirim tercihleri</h2>
    <p>Destek talepleriniz yanıtlandığında e-posta almayı seçebilirsiniz. Hesap içi bildirimleriniz gelen kutusunda kalır.</p>
    <label className="notification-preference"><input type="checkbox" checked={enabled} disabled={!loaded || busy} onChange={(event) => setEnabled(event.target.checked)} /> Destek yanıtları için e-posta gönder</label>
    <p className="notice">WhatsApp bildirimi henüz kullanılamıyor; bu ayar bağlayıcı ve doğrulanmış numara etkinleşince eklenecek.</p>
    {error && <p className="form-status" role="alert">{error}</p>}
    {message && <p className="form-status success" role="status">{message}</p>}
    <button type="button" className="submit" disabled={!loaded || busy} onClick={() => void save()}>{busy ? 'Kaydediliyor…' : 'Tercihi kaydet'}</button>
  </section>;
}
