import type { Metadata } from 'next';
import Link from 'next/link';
import { announcement } from '@/content/editorial';

export const metadata: Metadata = { title: 'Duyurular ve bakım arşivi | Verinox', description: 'Verinox altyapı duyuruları ve geçmiş bakım kayıtları.', alternates: { canonical: '/duyurular' }, openGraph: { title: 'Duyurular | Verinox', locale: 'tr_TR', type: 'website' } };

export default function AnnouncementsPage() {
  return <main><section className="page-hero"><div className="eyebrow">Hizmet bilgisi</div><h1>Duyurular</h1><p>Planlı bakım ve önemli hizmet bildirimleri.</p></section><section className="editorial-index"><article className="editorial-card"><div className="eyebrow">Arşiv · {new Date(announcement.publishedAt).toLocaleDateString('tr-TR')}</div><h2><Link href={`/duyurular/${announcement.slug}`}>{announcement.title}</Link></h2><p>{announcement.description}</p><Link className="editorial-more" href={`/duyurular/${announcement.slug}`}>Arşiv kaydını görüntüleyin →</Link></article></section></main>;
}
