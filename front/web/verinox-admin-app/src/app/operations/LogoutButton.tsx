'use client';

import { useRouter } from 'next/navigation';

export default function LogoutButton() {
  const router = useRouter();
  async function logout() {
    try { await fetch('/api/session', { method: 'DELETE', credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(5000) }); }
    catch { /* the local session is removed by the server route */ }
    router.replace('/giris');
  }
  return <button className="logout" type="button" onClick={logout}>Déconnexion sécurisée</button>;
}
