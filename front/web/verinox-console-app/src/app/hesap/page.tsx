import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerifiedCustomerAccounts, getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from './LogoutButton';
import CreateCustomerAccountForm from './CreateCustomerAccountForm';
import InvitationsInbox from './InvitationsInbox';

export const dynamic = 'force-dynamic';

export default async function AccountHomePage() {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');
  const linkedAccounts = session.user ? await getVerifiedCustomerAccounts() : { accounts: null, unavailable: false };
  const name = session.user ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><a className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#8be2bc' }}>.</span></a><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><Link className="active" href="/hesap">Hesaplarım</Link><Link href="/hesap/bildirimler">Bildirimler</Link><Link href="/hesap/profil">Profil</Link><Link href="/hesap/guvenlik">Güvenlik</Link></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><div className="eyebrow">Hesap merkezi</div><h1>Hoş geldiniz{name !== 'Hesap' ? `, ${name}` : ''}</h1><p className="lead">Yalnızca doğrulanmış üyeliğiniz bulunan müşteri hesapları aşağıda görünür.</p>{session.user && <InvitationsInbox enabled={process.env.VERINOX_ACCOUNT_INVITATIONS_ENABLED === 'true'} />}
        {session.unavailable || linkedAccounts.unavailable ? <section className="card"><h2>Hesap bilgileri geçici olarak alınamıyor</h2><p>Oturum veya üyelik bilgileri doğrulanamadı. Biraz sonra tekrar deneyin. Hizmet erişimi doğrulanmadan hiçbir kayıt gösterilmez.</p></section> : linkedAccounts.accounts?.length ? <section className="card"><h2>Müşteri hesaplarım</h2><div className="account-list">{linkedAccounts.accounts.map((account) => <article className="account-item" key={account.id}><div><h3><a href={`/hesap/${encodeURIComponent(account.id)}`}>{account.displayName}</a></h3>{account.legalName && <p>{account.legalName}</p>}</div><div className="account-meta"><span>{account.role === 'owner' ? 'Hesap sahibi' : 'Ekip üyesi'}</span><span>{account.currency}</span></div></article>)}</div><div className="notice">Hizmetler, siparişler ve faturalar için hesap yetkilendirmeleri tamamlandıkça bilgiler burada görüntülenir.</div><h3>Başka bir müşteri hesabı oluştur</h3><CreateCustomerAccountForm /></section> : <section className="card"><h2>İlk müşteri hesabınızı oluşturun</h2><p>Bu adım hesabınızı açar ve sizi sahibi olarak ekler. Henüz sipariş, hizmet veya ödeme oluşturulmaz.</p><CreateCustomerAccountForm /></section>}
      </main>
    </div>
  </div>;
}
