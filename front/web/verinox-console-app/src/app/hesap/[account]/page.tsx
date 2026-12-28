import { Suspense } from 'react';
import CustomerWorkspace from './CustomerWorkspace';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { getVerifiedCustomerAccount, getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from '../LogoutButton';
import SupportCenter from './SupportCenter';
import AccountInviteForm from './AccountInviteForm';

export const dynamic = 'force-dynamic';

export default async function CustomerAccountPage({ params, searchParams }: { params: Promise<{ account: string }>; searchParams?: Promise<{ ticket?: string }> }) {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');

  const { account: accountId } = await params;
  const query = await searchParams;
  const initialTicket = typeof query?.ticket === 'string' && /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(query.ticket)
    ? query.ticket
    : undefined;
  const result = session.user
    ? await getVerifiedCustomerAccount(accountId)
    : { account: null, unavailable: false, notFound: false };

  if (result.notFound) notFound();
  const name = session.user
    ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email
    : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><Link className="logo" prefetch={false} href="/site">verinox<span style={{ color: '#8be2bc' }}>.</span></Link><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><Link href="/hesap">Hesaplarım</Link><Link href="/hesap/bildirimler">Bildirimler</Link><Link href="/hesap/profil">Profil</Link><Link href="/hesap/guvenlik">Güvenlik</Link></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><Link href="/hesap">← Hesaplarıma dön</Link>
        {session.unavailable || result.unavailable ? <section className="card"><h1>Hesap bilgileri geçici olarak alınamıyor</h1><p>Oturum veya üyelik bilgileri doğrulanamadı. Biraz sonra tekrar deneyin. Erişim doğrulanana kadar hesap bilgileri gösterilmez.</p></section> : result.account ? <><div className="eyebrow">Müşteri hesabı</div><h1>{result.account.displayName}</h1><p className="lead">Bu hesap ve hizmetleri yalnızca geçerli üyeliği olan kişiler görüntüleyebilir.</p><section className="card"><h2>Hesap bilgileri</h2><dl className="account-details"><div><dt>Ünvan</dt><dd>{result.account.legalName ?? 'Belirtilmemiş'}</dd></div><div><dt>Üyelik rolünüz</dt><dd>{result.account.role === 'owner' ? 'Hesap sahibi' : 'Ekip üyesi'}</dd></div><div><dt>Para birimi</dt><dd>{result.account.currency}</dd></div><div><dt>Hesap numarası</dt><dd>{result.account.id}</dd></div></dl>{result.account.role !== 'owner' && <p className="member-limits">Ekip üyesi erişimi şu anda salt okunur. Destek talepleri, üyelik yönetimi ve hizmet işlemleri henüz ekip üyesine açık değildir.</p>}</section>
          {result.account.role === 'owner' && <>
            <Suspense key={result.account.id} fallback={<p role="status">Hizmetler ve faturalar yükleniyor…</p>}>
              <CustomerWorkspace account={result.account} />
            </Suspense>
            <SupportCenter key={result.account.id} account={result.account.id} initialTicket={initialTicket} />
            <AccountInviteForm key={`invite-${result.account.id}`} account={result.account.id} enabled={process.env.VERINOX_ACCOUNT_INVITATIONS_ENABLED === 'true'} />
          </>}
        </> : <section className="card"><h1>Hesap bilgileri doğrulanamadı</h1><p>Üyelik kontrolü tamamlanamadı. Biraz sonra tekrar deneyin.</p></section>}
      </main>
    </div>
  </div>;
}
