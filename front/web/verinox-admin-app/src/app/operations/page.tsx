import { redirect } from 'next/navigation';
import { getVerifiedAdmin } from '@/lib/session';
import LogoutButton from './LogoutButton';

export const dynamic = 'force-dynamic';

export default async function OperationsPage() {
  const session = await getVerifiedAdmin();
  if (!session.user && !session.unavailable) redirect('/giris');
  return <div className="dashboard"><header className="bar"><div><div className="bar-brand">verinox<span>.</span></div><small>ESPACE OPÉRATEUR</small></div>{session.user && <LogoutButton />}</header><main id="main-content" className="content"><div className="eyebrow">Opérations de la plateforme</div><h1>{session.user ? `Bienvenue, ${session.user.name}` : 'Administration temporairement indisponible'}</h1><p className="lead">{session.user ? 'Votre identité opérateur et votre MFA ont été revérifiées auprès de l’API de la plateforme.' : 'La vérification de votre session est indisponible. Aucune donnée ni action opérateur n’est présentée.'}</p>
    <section className="card"><h2>Capacités Verinox en cours d’intégration</h2><p>Cette console ne déclenche actuellement aucune opération client ou infrastructure. Les vues domaines, hébergement, serveurs, sauvegardes, paiements et support seront exposées uniquement par les contrats API Verinox autorisés et audités.</p><div className="notice">Accès fermé par défaut : la session super-admin Leopardo n’accorde pas automatiquement des droits Verinox. Une permission opérateur Verinox dédiée et un journal d’audit sont requis avant d’activer les actions.</div>{session.user && <div className="meta">Rôle plateforme : {session.user.platformRole}<br/>Permissions retournées par l’API : {session.user.permissions.length}</div>}</section>
  </main></div>;
}
