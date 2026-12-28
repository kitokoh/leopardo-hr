import type { Metadata } from 'next';
import Link from 'next/link';
import LoginForm from './LoginForm';
import { sanitizeConsoleReturnTo } from '@/lib/legacy-panel';
import { configuredOrigin } from '@/lib/session';

export const metadata: Metadata = { title: 'Müşteri girişi', robots: { index: false, follow: false, noarchive: true } };

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ returnTo?: string | string[] }> }) {
  const params = await searchParams;
  const consoleHost = configuredOrigin(process.env.VERINOX_CONSOLE_ORIGIN
    ?? (process.env.NODE_ENV === 'production' ? undefined : 'http://localhost:3021'))?.host;
  const returnTo = sanitizeConsoleReturnTo(Array.isArray(params.returnTo) ? params.returnTo[0] : params.returnTo) ?? '/hesap';
  return <main className="login-wrap"><section className="login-card" aria-labelledby="login-heading">
    <Link className="logo" prefetch={false} href="/site">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <p>Güvenli müşteri paneli</p>
    <h1 id="login-heading">Hesabınıza giriş yapın</h1>
    <p>Müşteri hesaplarınızı görüntülemek ve profil/güvenlik ayarlarınızı yönetmek için oturum açın.</p>
    {consoleHost ? <LoginForm returnTo={returnTo} /> : <p role="alert">Giriş şu anda kullanılamıyor. Lütfen daha sonra tekrar deneyin.</p>}
    <div className="notice">Parolanızı veya ödeme kartınızın tam bilgilerini destek ekibiyle paylaşmayın.
      {consoleHost && <> Oturum açarken adres çubuğunda <strong>{consoleHost}</strong> yazdığını doğrulayın.</>}
    </div>
    <Link className="home-link" prefetch={false} href="/site">← Verinox ana sayfası</Link>
  </section></main>;
}
