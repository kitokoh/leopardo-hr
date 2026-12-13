import { notFound, redirect } from 'next/navigation';
import { getVerifiedCustomerAccount, getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from '../LogoutButton';

export const dynamic = 'force-dynamic';

export default async function CustomerAccountPage({ params }: { params: Promise<{ account: string }> }) {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');

  const { account: accountId } = await params;
  const result = session.user
    ? await getVerifiedCustomerAccount(accountId)
    : { account: null, unavailable: false, notFound: false };

  if (result.notFound) notFound();
  const name = session.user
    ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email
    : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><a className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#8be2bc' }}>.</span></a><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><a href="/hesap">Hesaplarım</a></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><a href="/hesap">← Hesaplarıma dön</a>
        {session.unavailable || result.unavailable ? <section className="card"><h1>Hesap bilgileri geçici olarak alınamıyor</h1><p>Oturum veya üyelik bilgileri doğrulanamadı. Biraz sonra tekrar deneyin. Erişim doğrulanana kadar hesap bilgileri gösterilmez.</p></section> : result.account ? <><div className="eyebrow">Müşteri hesabı</div><h1>{result.account.displayName}</h1><p className="lead">Bu hesap ve hizmetleri yalnızca geçerli üyeliği olan kişiler görüntüleyebilir.</p><section className="card"><h2>Hesap bilgileri</h2><dl className="account-details"><div><dt>Ünvan</dt><dd>{result.account.legalName ?? 'Belirtilmemiş'}</dd></div><div><dt>Üyelik rolünüz</dt><dd>{result.account.role}</dd></div><div><dt>Para birimi</dt><dd>{result.account.currency}</dd></div><div><dt>Hesap numarası</dt><dd>{result.account.id}</dd></div></dl><div className="notice">Alan adları, siparişler, faturalar ve hizmet işlemleri ilgili güvenli API sözleşmeleri tamamlandıkça bu hesaba eklenecektir.</div></section></> : <section className="card"><h1>Hesap bilgileri doğrulanamadı</h1><p>Üyelik kontrolü tamamlanamadı. Biraz sonra tekrar deneyin.</p></section>}
      </main>
    </div>
  </div>;
}
