import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerinoxAdminAccounts, getVerifiedAdmin } from '@/lib/session';
import CreateCustomerAccountForm from './CreateCustomerAccountForm';
import AccountStatusControl from './AccountStatusControl';
import LogoutButton from './LogoutButton';

export const dynamic = 'force-dynamic';

export default async function OperationsPage() {
  const session = await getVerifiedAdmin();
  if (!session.user && !session.unavailable) redirect('/giris');
  const canViewAccounts = session.user?.permissions.includes('verinox.accounts.view') ?? false;
  const canManageAccounts = session.user?.permissions.includes('verinox.accounts.manage') ?? false;
  const directory = canViewAccounts ? await getVerinoxAdminAccounts() : null;
  return <div className="dashboard"><header className="bar"><div><div className="bar-brand">verinox<span>.</span></div><small>ESPACE OPÉRATEUR</small></div><div className="bar-actions">{session.user?.permissions.includes('verinox.support.manage') && <Link href="/support">File de support</Link>}{session.user && <LogoutButton />}</div></header><main id="main-content" className="content"><div className="eyebrow">Opérations de la plateforme</div><h1>{session.user ? `Bienvenue, ${session.user.name}` : 'Administration temporairement indisponible'}</h1><p className="lead">{session.user ? 'Votre identité opérateur et votre MFA ont été revérifiées auprès de l’API de la plateforme.' : 'La vérification de votre session est indisponible. Aucune donnée ni action opérateur n’est présentée.'}</p>
    {session.user && !canViewAccounts ? <section className="card"><h2>Permission Verinox requise</h2><p>Votre rôle plateforme ne possède pas la permission verinox.accounts.view. Demandez à un administrateur plateforme autorisé de faire vérifier votre accès.</p></section> : null}
    {canViewAccounts && <section className="card"><h2>Comptes clients Verinox</h2><p>Chaque consultation est journalisée. Les fonctions d’administration visibles dépendent de votre permission plateforme.</p>
      {directory?.forbidden ? <div className="notice">L’API a refusé cette permission. Aucune donnée n’est affichée.</div> : directory?.unavailable ? <div className="notice">L’annuaire est temporairement indisponible.</div> : directory?.accounts?.length ? <div className="account-list">{directory.accounts.map((account) => <article className="account-item" key={account.id}><div><h3>{account.displayName}</h3>{account.legalName && <p>{account.legalName}</p>}<small>{account.id}</small></div><div className="account-meta"><span>{account.status}</span><span>{account.activeMembers} membres</span><span>{account.currency}</span></div>{canManageAccounts && <AccountStatusControl id={account.id} status={account.status} />}</article>)}</div> : <p>Aucun compte Verinox n’est enregistré.</p>}
    </section>}
    {session.user && canManageAccounts && <section className="card"><h2>Créer un compte client</h2><p>Cette action crée le compte et rattache atomiquement une identité Verinox active dont l’e-mail est vérifié. Elle n’envoie pas d’invitation et ne crée pas l’identité. Chaque création est auditée et protégée contre les doubles soumissions.</p><CreateCustomerAccountForm /><p>La suspension et la réactivation exigent un motif et sont inscrites dans le journal d’audit.</p></section>}
    <section className="card"><h2>Autres capacités en cours d’intégration</h2><p>Les domaines, l’hébergement, les serveurs, les sauvegardes, les paiements et les factures n’exposent encore aucune opération fournisseur. Chaque capacité sera ouverte après livraison de son contrat API, de ses autorisations et de son audit.</p>{session.user && <div className="meta">Rôle plateforme : {session.user.platformRole}<br/>Permissions retournées par l’API : {session.user.permissions.length}</div>}</section>
  </main></div>;
}
