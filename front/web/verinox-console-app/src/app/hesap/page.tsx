import { redirect } from 'next/navigation';
import { getVerifiedCustomerAccounts, getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from './LogoutButton';

export const dynamic = 'force-dynamic';

export default async function AccountHomePage() {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');
  const linkedAccounts = session.user ? await getVerifiedCustomerAccounts() : { accounts: null, unavailable: false };
  const name = session.user ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><a className="logo" href="https://www.verinox.com.tr">verinox<span style={{ color: '#8be2bc' }}>.</span></a><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><a className="active" href="/hesap">Hesaplarım</a></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><div className="eyebrow">Hesap merkezi</div><h1>Hoş geldiniz{name !== 'Hesap' ? `, ${name}` : ''}</h1><p className="lead">Yalnızca doğrulanmış üyeliğiniz bulunan müşteri hesapları aşağıda görünür.</p>
        {session.unavailable || linkedAccounts.unavailable ? <section className="card"><h2>Hesap bilgileri geçici olarak alınamıyor</h2><p>Oturum veya üyelik bilgileri doğrulanamadı. Biraz sonra tekrar deneyin. Hizmet erişimi doğrulanmadan hiçbir kayıt gösterilmez.</p></section> : linkedAccounts.accounts?.length ? <section className="card"><h2>Müşteri hesaplarım</h2><div className="account-list">{linkedAccounts.accounts.map((account) => <article className="account-item" key={account.id}><div><h3><a href={`/hesap/${encodeURIComponent(account.id)}`}>{account.displayName}</a></h3>{account.legalName && <p>{account.legalName}</p>}</div><div className="account-meta"><span>{account.role}</span><span>{account.currency}</span></div></article>)}</div><div className="notice">Hizmetler, siparişler ve faturalar için hesap yetkilendirmeleri tamamlandıkça bilgiler burada görüntülenir.</div></section> : <section className="card"><h2>Henüz bağlı bir müşteri hesabı yok</h2><p>Hesabınıza bir müşteri üyeliği bağlandığında burada görünür. Hesap kimliği tek başına erişim sağlamaz; üyelik doğrulaması sunucu tarafında yapılır.</p></section>}
      </main>
    </div>
  </div>;
}
