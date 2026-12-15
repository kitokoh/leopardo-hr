'use client';

import { useState, type FormEvent } from 'react';

export default function DataExportButton() {
  const [busy, setBusy] = useState(false);
  const [password, setPassword] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  async function download(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy || !password) return;
    setBusy(true); setMessage(''); setError('');
    const submittedPassword = password;
    setPassword('');
    try {
      const response = await fetch('/api/verinox/data-export', {
        method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify({ current_password: submittedPassword }), cache: 'no-store',
      });
      if (!response.ok) {
        const payload: unknown = await response.json().catch(() => null);
        throw new Error(payload && typeof payload === 'object' && typeof (payload as Record<string, unknown>).error === 'string' ? String((payload as Record<string, unknown>).error) : 'Dışa aktarma alınamadı.');
      }
      const blob = await response.blob();
      const objectUrl = URL.createObjectURL(blob);
      const anchor = document.createElement('a');
      anchor.href = objectUrl; anchor.download = 'verinox-personal-data.json';
      document.body.appendChild(anchor); anchor.click(); anchor.remove();
      window.setTimeout(() => URL.revokeObjectURL(objectUrl), 30_000);
      setMessage('Verinox verileriniz JSON dosyası olarak indirildi.');
    } catch (cause) { setError(cause instanceof Error ? cause.message : 'Dışa aktarma tamamlanamadı. Daha sonra tekrar deneyin.'); }
    finally { setBusy(false); }
  }

  return <div className="data-export"><p>Verinox hesap üyeliklerinizi, davet kayıtlarınızı ve kendi oluşturduğunuz destek taleplerindeki mesajları indirin. Diğer kişilerin yanıt içerikleri, ödeme ve fatura bilgileri ile henüz oluşturulmamış hizmet verileri bu dışa aktarmaya dahil değildir.</p><form onSubmit={(event) => void download(event)}><label htmlFor="export-current-password">Dışa aktarmayı doğrulamak için mevcut parolanız</label><input id="export-current-password" type="password" autoComplete="current-password" maxLength={1024} required value={password} onChange={(event) => setPassword(event.target.value)} disabled={busy} /><button type="submit" className="secondary-button" disabled={busy || !password}>{busy ? 'Dosya hazırlanıyor…' : 'Verinox verilerimi indir'}</button></form>{message && <p className="form-status success" role="status">{message}</p>}{error && <p className="form-status" role="alert">{error}</p>}</div>;
}
