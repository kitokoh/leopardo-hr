import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerifiedAdmin } from '@/lib/session';
import LogoutButton from '../operations/LogoutButton';
import SupportQueue from './SupportQueue';

export const dynamic = 'force-dynamic';

export default async function VerinoxSupportPage() {
  const session = await getVerifiedAdmin();
  if (!session.user && !session.unavailable) redirect('/giris');
  const canManageSupport = session.user?.permissions.includes('verinox.support.manage') ?? false;
  return <div className="dashboard"><header className="bar"><div><div className="bar-brand">verinox<span>.</span></div><small>ESPACE OPÉRATEUR</small></div><div className="bar-actions"><Link href="/operations">Opérations</Link>{session.user && <LogoutButton />}</div></header><main id="main-content" className="content"><div className="eyebrow">Service client</div><h1>Support Verinox</h1>{session.unavailable ? <section className="card"><p>La vérification de la session opérateur est indisponible. Aucun ticket n’est affiché.</p></section> : !canManageSupport ? <section className="card"><h2>Permission requise</h2><p>Cette file est réservée aux opérateurs disposant de la permission verinox.support.manage et d’une session MFA active.</p></section> : <SupportQueue />}</main></div>;
}
