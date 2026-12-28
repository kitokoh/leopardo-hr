import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from '../LogoutButton';
import ProfileForm from './ProfileForm';
import EmailChangeForm from './EmailChangeForm';

export const dynamic = 'force-dynamic';

export default async function AccountProfilePage() {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');
  const name = session.user ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><Link className="logo" prefetch={false} href="/site">verinox<span style={{ color: '#8be2bc' }}>.</span></Link><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><Link href="/hesap">Hesaplarım</Link><Link href="/hesap/bildirimler">Bildirimler</Link><Link className="active" href="/hesap/profil">Profil</Link><Link href="/hesap/guvenlik">Güvenlik</Link></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><div className="eyebrow">Kişisel bilgiler</div><h1>Profil ayarları</h1><p className="lead">Hesap profilinizi ve tercih ettiğiniz dili yönetin.</p>
        {session.unavailable || !session.user ? <section className="card"><h2>Profil doğrulanamadı</h2><p>Profiliniz güvenli biçimde yüklenemedi. Biraz sonra tekrar deneyin.</p></section> : <><section className="card security-card"><h2>Kişisel bilgiler</h2><p>Ad, soyad ve tercih ettiğiniz dil bu ekrandan düzenlenebilir.</p><ProfileForm firstName={session.user.firstName} lastName={session.user.lastName} email={session.user.email} preferredLanguage={session.user.preferredLanguage} /></section><section className="card"><EmailChangeForm currentEmail={session.user.email} enabled={process.env.VERINOX_EMAIL_CHANGE_ENABLED === 'true'} /></section></>}
      </main>
    </div>
  </div>;
}
