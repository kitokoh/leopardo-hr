'use client';

import { useState } from 'react';

export default function LogoutButton() {
  const [pending, setPending] = useState(false);
  async function logout() {
    setPending(true);
    try { await fetch('/api/session', { method: 'DELETE', credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(5000) }); }
    catch { /* local cookie is removed even when API logout times out */ }
    finally { window.location.assign('/giris'); }
  }
  return <button className="logout" type="button" onClick={logout} disabled={pending}>{pending ? 'Çıkış yapılıyor…' : 'Güvenli çıkış'}</button>;
}
