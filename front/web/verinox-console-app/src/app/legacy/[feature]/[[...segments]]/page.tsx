import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { getVerifiedSessionUser } from '@/lib/session';
import { getLegacyPanelLabel, safeLegacyReturnTo } from '@/lib/legacy-panel';

export const dynamic = 'force-dynamic';
export const metadata: Metadata = { title: 'Eski panel bağlantısı', robots: { index: false, follow: false, noarchive: true } };

type PageProps = {
  params: Promise<{ feature: string; segments?: string[] }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
};

export default async function LegacyPanelRoute({ params, searchParams }: PageProps) {
  const [{ feature, segments = [] }, query] = await Promise.all([params, searchParams]);
  const label = getLegacyPanelLabel(feature);
  if (!label || segments.length > 6 || segments.some((segment) => !/^[A-Za-z0-9._~-]{1,128}$/.test(segment) || segment === '.' || segment === '..')) notFound();
  if ((feature === 'notifications' || feature === 'balance') && segments.length) notFound();

  const routePath = `/legacy/${[feature, ...segments].map(encodeURIComponent).join('/')}`;
  const returnTo = safeLegacyReturnTo(routePath, query);
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) {
    redirect(`/giris${returnTo ? `?returnTo=${encodeURIComponent(returnTo)}` : ''}`);
  }
  if (session.user && feature === 'notifications') redirect('/hesap/bildirimler');

  return <main className="login-wrap"><section className="login-card" aria-labelledby="legacy-heading">
    <Link className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#0b796d' }}>.</span></Link>
    <div className="eyebrow" style={{ marginTop: 28 }}>Bağlantı yönlendirmesi</div>
    <h1 id="legacy-heading">{session.unavailable ? 'Hesap doğrulaması şu anda yapılamıyor.' : `${label} ekranı yeni panele henüz taşınmadı.`}</h1>
    <p>{session.unavailable
      ? 'Güvenliğiniz için bu bağlantıda hesap bilgisi gösterilmedi. Biraz sonra yeniden deneyin.'
      : 'Eski panel adresinizi tanıdık. Bu özellik yeni müşteri panelinde hazır olduğunda aynı yerden açılabilecek; şu anda hizmet veya ödeme bilgisi gösterilmiyor.'}</p>
    <Link className="submit" href="/hesap" style={{ display: 'grid', placeItems: 'center' }}>Hesap merkezine dön</Link>
    <Link className="home-link" href="https://www.verinox.com.tr/kurumsal/iletisim">Verinox ile iletişime geçin</Link>
  </section></main>;
}
