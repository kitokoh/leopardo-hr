import type { Metadata } from 'next';
import Link from 'next/link';
import ResetPasswordForm from './ResetPasswordForm';

export const metadata: Metadata = { title: 'Parola sıfırlama', robots: { index: false, follow: false, noarchive: true }, referrer: 'no-referrer' };

export default function ResetPasswordPage() {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="reset-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <p>Güvenli müşteri paneli</p><h1 id="reset-heading">Yeni parola belirleyin</h1>
    <p>E-postadaki tek kullanımlık kodu girin. Kod 60 dakika geçerlidir ve sıfırlamadan sonra kullanılamaz.</p>
    <ResetPasswordForm />
    <Link className="home-link" href="/parola-yardim">Yeni sıfırlama bağlantısı isteyin</Link>
    <Link className="home-link" href="/giris">← Giriş sayfasına dön</Link>
  </section></main>;
}
