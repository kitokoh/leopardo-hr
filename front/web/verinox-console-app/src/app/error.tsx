'use client';

import Link from 'next/link';

export default function ConsoleError({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return <main className="login-wrap"><section className="login-card" aria-labelledby="error-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <h1 id="error-heading">İşlem tamamlanamadı.</h1><p>Beklenmeyen bir sorun oluştu. Hesap bilgileri gösterilmedi. Yeniden deneyin veya daha sonra tekrar giriş yapın.</p>
    <button className="submit" type="button" onClick={reset}>Yeniden dene</button><Link className="home-link" href="/giris">Giriş sayfasına dön</Link>
  </section></main>;
}
