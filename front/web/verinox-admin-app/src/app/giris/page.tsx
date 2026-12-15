import type { Metadata } from 'next';
import Link from 'next/link';
import LoginForm from './LoginForm';

export const metadata: Metadata = { title: 'Connexion opérateur', robots: { index: false, follow: false, noarchive: true } };

export default function LoginPage() {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="login-title">
    <Link className="brand" href="https://www.verinox.com.tr">verinox<span>.</span></Link><div className="eyebrow">OPÉRATIONS PRIVÉES</div>
    <h1 id="login-title">Administration</h1>
    <p>Connexion réservée aux opérateurs autorisés. Une MFA activée est obligatoire.</p>
    <LoginForm />
    <div className="security-note">Ne partagez jamais le code MFA. Les opérations et les accès sont journalisés. Pour le support client, utilisez le portail distinct.</div>
    <Link className="home-link" href="https://www.verinox.com.tr">← Site Verinox</Link>
  </section></main>;
}
