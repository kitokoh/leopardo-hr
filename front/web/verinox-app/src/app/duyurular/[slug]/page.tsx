import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import Link from 'next/link';
import { announcement } from '@/content/editorial';

export function generateStaticParams() { return [{ slug: announcement.slug }]; }

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const { slug } = await params;
  return slug === announcement.slug
    ? { title: `${announcement.title} | Verinox`, description: announcement.description, alternates: { canonical: `/duyurular/${slug}` }, robots: { index: false, follow: true } }
    : { title: 'Duyuru bulunamadı', robots: { index: false, follow: false } };
}

export default async function AnnouncementDetailPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  if (slug !== announcement.slug) notFound();
  return <main><section className="page-hero"><div className="eyebrow">Geçmiş duyuru · Arşiv</div><h1>{announcement.title}</h1><p>{announcement.description}</p></section><article className="page-content editorial-article"><Link className="editorial-back" href="/duyurular">← Duyurular</Link>{announcement.sections.map((section) => <section key={section.heading}><h2>{section.heading}</h2><p>{section.body}</p></section>)}<div className="page-note">Bu duyuru geçmiş tarihlidir ve mevcut sistem durumu hakkında bilgi vermez.</div><p><Link className="text-link" href="/kurumsal/iletisim">Güncel destek kanallarını görüntüleyin ↗</Link></p></article></main>;
}
