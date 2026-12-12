import { redirect } from 'next/navigation';
import { getVerinoxAdminAccounts, getVerifiedAdmin } from '@/lib/session';
import LogoutButton from './LogoutButton';

export const dynamic = 'force-dynamic';

export default async function OperationsPage() {
  const session = await getVerifiedAdmin();
  if (!session.user && !session.unavailable) redirect('/giris');
  const canViewAccounts = session.user?.permissions.includes('verinox.accounts.view') ?? false;
  const directory = canViewAccounts ? await getVerinoxAdminAccounts() : null;
  return <div className="dashboard"><header className="bar"><div><div className="bar-brand">verinox<span>.</span></div><small>ESPACE OPÉRATEUR</small></div>{session.user && <LogoutButton />}</header><main id="main-content" className="content"><div className="eyebrow">Opérations de la plateforme</div><h1>{session.user ? `Bienvenue, ${session.user.name}` : 'Administration temporairement indisponible'}</h1><p className="lead">{session.user ? 'Votre identité opérateur et votre MFA ont été revérifiées auprès de l’API de la plateforme.' : 'La vérification de votre session est indisponible. Aucune donnée ni action opérateur n’est présentée.'}</p>
    {session.user && !canViewAccounts ? <section className="card"><h2>Permission Verinox requise</h2><p>Votre rôle plateforme ne possède pas la permission verinox.accounts.view. Demandez à un administrateur plateforme autorisé de faire vérifier votre accès.</p></section> : null}
    {canViewAccounts && <section className="card"><h2>Comptes clients Verinox</h2><p>Annuaire en lecture seule. Chaque consultation est journalisée; les actions de gestion restent désactivées tant que leurs permissions et parcours d’audit ne sont pas livrés.</p>
      {directory?.forbidden ? <div className="notice">L’API a refusé cette permission. Aucune donnée n’est affichée.</div> : directory?.unavailable ? <div className="notice">L’annuaire est temporairement indisponible.</div> : directory?.accounts?.length ? <div className="account-list">{directory.accounts.map((account) => <article className="account-item" key={account.id}><div><h3>{account.displayName}</h3>{account.legalName && <p>{account.legalName}</p>}<small>{account.id}</small></div><div className="account-meta"><span>{account.status}</span><span>{account.activeMembers} membres</span><span>{account.currency}</span></div></article>)}</div> : <p>Aucun compte Verinox n’est enregistré.</p>}
    </section>}
    <section className="card"><h2>Autres capacités en cours d’intégration</h2><p>Les domaines, l’hébergement, les serveurs, les sauvegardes, les paiements, les factures et le support n’exposent encore aucune opération fournisseur. Chaque capacité sera ouverte après livraison de son contrat API, de ses autorisations et de son audit.</p>{session.user && <div className="meta">Rôle plateforme : {session.user.platformRole}<br/>Permissions retournées par l’API : {session.user.permissions.length}</div>}</section>
  </main></div>;
}
