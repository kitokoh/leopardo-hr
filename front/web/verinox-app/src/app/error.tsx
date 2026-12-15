'use client';

import Link from 'next/link';

export default function PublicError({ reset }: { error: Error & { digest?: string }; reset: () => void }) {
  return <main><section className="page-hero"><div className="eyebrow">Geçici sorun</div><h1>Sayfa şu anda açılamıyor.</h1><p>İsteğiniz tamamlanamadı. Biraz sonra yeniden deneyebilir veya iletişim kanallarımızdan bize ulaşabilirsiniz.</p><div className="hero-actions"><button className="button button-dark" type="button" onClick={reset}>Yeniden dene</button><Link className="text-link" href="/kurumsal/iletisim">İletişim</Link></div></section></main>;
}
