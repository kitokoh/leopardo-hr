import Link from 'next/link';
import { redirect } from 'next/navigation';
import { getVerifiedSessionUser } from '@/lib/session';
import LogoutButton from '../LogoutButton';
import PasswordChangeForm from './PasswordChangeForm';
import LogoutAllButton from './LogoutAllButton';
import DataExportButton from './DataExportButton';

export const dynamic = 'force-dynamic';

export default async function AccountSecurityPage() {
  const session = await getVerifiedSessionUser();
  if (!session.user && !session.unavailable) redirect('/giris');
  const name = session.user ? [session.user.firstName, session.user.lastName].filter(Boolean).join(' ') || session.user.email : 'Hesap';

  return <div className="shell">
    <aside className="sidebar"><Link className="logo" prefetch={false} href="/site">verinox<span style={{ color: '#8be2bc' }}>.</span></Link><div className="subbrand">MÜŞTERİ PANELİ</div><nav className="nav" aria-label="Hesap menüsü"><Link href="/hesap">Hesaplarım</Link><Link href="/hesap/bildirimler">Bildirimler</Link><Link href="/hesap/profil">Profil</Link><Link className="active" href="/hesap/guvenlik">Güvenlik</Link></nav><div className="side-bottom">Hesabınız ve hizmetleriniz için güvenli alan.</div></aside>
    <div className="main"><header className="topbar"><div className="profile"><span className="avatar" aria-hidden="true">{name.slice(0, 1).toLocaleUpperCase('tr-TR')}</span><span>{name}</span><LogoutButton /></div></header>
      <main className="content" id="main-content"><div className="eyebrow">Güvenlik</div><h1>Parola ve hesap güvenliği</h1><p className="lead">Parola değişikliği hesabınızla doğrulanır. Parolanızı e-posta veya destek mesajlarında paylaşmayın.</p>
        {session.unavailable ? <section className="card"><h2>Oturum doğrulanamadı</h2><p>Güvenlik ayarları yüklenemedi. Lütfen daha sonra tekrar deneyin.</p></section> : <section className="card security-card"><h2>Parolanızı değiştirin</h2><p>Yeni parolanız en az 12 karakter ve en az bir rakam içermelidir. Güncelleme sunucu tarafında mevcut parolanızla doğrulanır.</p><PasswordChangeForm /><LogoutAllButton /></section>}
        {session.user && <section className="card"><h2>Veri taşınabilirliği</h2><DataExportButton /></section>}
      </main>
    </div>
  </div>;
}
