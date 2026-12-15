import type { Metadata } from 'next';
import Link from 'next/link';
import RegistrationForm from './RegistrationForm';

export const metadata: Metadata = { title: 'Müşteri hesabı oluştur', robots: { index: false, follow: false, noarchive: true } };

export default function RegistrationPage() {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="registration-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <p>Güvenli müşteri paneli</p>
    <h1 id="registration-heading">Müşteri hesabı oluşturun</h1>
    <p>Hesabınız yalnızca e-posta adresinizi doğruladıktan ve güçlü bir parola belirledikten sonra açılır.</p>
    <RegistrationForm />
    <div className="notice">Bir hesabınız varsa <Link href="/parola-yardim">parolanızı sıfırlayın</Link> veya giriş yapın. Doğrulama kodunu kimseyle paylaşmayın.</div>
    <Link className="home-link" href="/giris">Zaten hesabınız var mı? Giriş yapın</Link>
    <Link className="home-link" href="https://www.verinox.com.tr">← Verinox ana sayfası</Link>
  </section></main>;
}
