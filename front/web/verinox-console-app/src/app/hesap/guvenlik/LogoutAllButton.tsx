'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';

export default function LogoutAllButton() {
  const router = useRouter();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function revoke() {
    if (busy || !window.confirm('Tüm cihazlardaki Verinox oturumlarınızı kapatmak istiyor musunuz? Yeniden giriş yapmanız gerekir.')) return;
    setBusy(true);
    setError('');
    try {
      const response = await fetch('/api/session/all', { method: 'POST', headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) {
        const result: unknown = await response.json().catch(() => null);
        const message = result && typeof result === 'object' ? (result as Record<string, unknown>).error : null;
        setError(typeof message === 'string' ? message : 'Oturumlar kapatılamadı. Daha sonra tekrar deneyin.');
        return;
      }
      router.replace('/giris');
    } catch {
      setError('Bağlantı kurulamadı. Daha sonra tekrar deneyin.');
    } finally {
      setBusy(false);
    }
  }

  return <div className="danger-zone"><h3>Tüm cihazlardan çıkış yapın</h3><p>Kaybolan veya artık kullanmadığınız cihazlardaki oturumları kapatın. Bu işlem sizi de bu cihazdan çıkarır.</p><button className="danger-button" type="button" disabled={busy} onClick={revoke}>{busy ? 'Oturumlar kapatılıyor…' : 'Tüm oturumları kapat'}</button><p className="form-status" role="status" aria-live="polite">{error}</p></div>;
}
