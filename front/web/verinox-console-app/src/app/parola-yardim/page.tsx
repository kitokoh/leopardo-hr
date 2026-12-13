import type { Metadata } from 'next';
import Link from 'next/link';
import RequestResetForm from './RequestResetForm';

export const metadata: Metadata = { title: 'Parola yardımı', robots: { index: false, follow: false, noarchive: true }, referrer: 'no-referrer' };

export default function PasswordHelpPage() {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="reset-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <p>Güvenli müşteri paneli</p><h1 id="reset-heading">Parolanızı mı unuttunuz?</h1>
    <p>E-posta adresinizi girin. Bir hesap varsa tek kullanımlık sıfırlama bağlantısı gönderilir.</p>
    <RequestResetForm />
    <Link className="home-link" href="/giris">← Giriş sayfasına dön</Link>
  </section></main>;
}
