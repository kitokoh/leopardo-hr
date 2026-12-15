import type { Metadata } from 'next';
import Link from 'next/link';

export const metadata: Metadata = { title: 'Sayfa bulunamadı', robots: { index: false, follow: false, noarchive: true } };

export default function NotFound() {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="not-found-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <div className="eyebrow" style={{ marginTop: 28 }}>404 · Sayfa bulunamadı</div><h1 id="not-found-heading">Bu sayfayı bulamadık.</h1>
    <p>Adres yanlış olabilir veya hesabınız bu sayfaya erişemiyor. Hesap listenize dönün; hesap verileri yalnızca doğrulanmış üyelikle görüntülenir.</p>
    <Link className="submit" href="/hesap" style={{ display: 'grid', placeItems: 'center' }}>Hesaplarıma dön</Link>
    <Link className="home-link" href="/giris">Giriş sayfasına git</Link>
  </section></main>;
}
