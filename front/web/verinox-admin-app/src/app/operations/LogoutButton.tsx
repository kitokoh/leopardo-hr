'use client';

export default function LogoutButton() {
  async function logout() {
    try { await fetch('/api/session', { method: 'DELETE', credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(5000) }); }
    catch { /* the local session is removed by the server route */ }
    window.location.assign('/giris');
  }
  return <button className="logout" type="button" onClick={logout}>Déconnexion sécurisée</button>;
}
