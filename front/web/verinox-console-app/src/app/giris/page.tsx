import type { Metadata } from 'next';
import Link from 'next/link';
import LoginForm from './LoginForm';
import { sanitizeConsoleReturnTo } from '@/lib/legacy-panel';

export const metadata: Metadata = { title: 'Müşteri girişi', robots: { index: false, follow: false, noarchive: true } };

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ returnTo?: string | string[] }> }) {
  const params = await searchParams;
  const returnTo = sanitizeConsoleReturnTo(Array.isArray(params.returnTo) ? params.returnTo[0] : params.returnTo) ?? '/hesap';
  return <main className="login-wrap"><section className="login-card" aria-labelledby="login-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <p>Güvenli müşteri paneli</p>
    <h1 id="login-heading">Hesabınıza giriş yapın</h1>
    <p>Müşteri hesaplarınızı görüntülemek ve profil/güvenlik ayarlarınızı yönetmek için oturum açın.</p>
    <LoginForm returnTo={returnTo} />
    <div className="notice">Parolanızı veya ödeme kartınızın tam bilgilerini destek ekibiyle paylaşmayın. Oturum açarken adres çubuğunda panel.verinox.com.tr olduğunu doğrulayın.</div>
    <Link className="home-link" href="https://www.verinox.com.tr">← Verinox ana sayfası</Link>
  </section></main>;
}
