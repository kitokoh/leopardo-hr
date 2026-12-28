import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from '../LogoutButton';
import NotificationsInbox from './NotificationsInbox';
import NotificationPreferences from './NotificationPreferences';

export const dynamic = 'force-dynamic';

export default async function NotificationsPage() {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');
  const name = session.user ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><Link className="logo" prefetch={false} href="/site">verinox<span style={{ color: '#8be2bc' }}>.</span></Link><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><Link href="/hesap">Hesaplarım</Link><Link className="active" href="/hesap/bildirimler">Bildirimler</Link><Link href="/hesap/profil">Profil</Link><Link href="/hesap/guvenlik">Güvenlik</Link></nav><div className="side-bottom">Güvenli bildirim kutunuz.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><div className="eyebrow">Hesap merkezi</div><h1>Bildirimler</h1><p className="lead">Hesabınıza ait bildirimler. Bağlantılar açılırken üyeliğiniz API tarafından yeniden doğrulanır.</p>{session.unavailable ? <section className="card"><p>Bildirim kutusu şu anda doğrulanamıyor. Daha sonra tekrar deneyin.</p></section> : <><NotificationPreferences /><NotificationsInbox /></>}</main>
    </div>
  </div>;
}
