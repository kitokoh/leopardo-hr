import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import EditorialArticlePage from '@/components/EditorialArticlePage';
import { findArticle, helpArticles } from '@/content/editorial';

export function generateStaticParams() { return helpArticles.map(({ slug }) => ({ slug })); }

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const { slug } = await params;
  const article = findArticle(helpArticles, slug);
  if (!article) return { title: 'Sayfa bulunamadı', robots: { index: false, follow: false } };
  return { title: `${article.title} | Verinox Bilgi Bankası`, description: article.description, alternates: { canonical: `/bilgi-bankasi/${slug}` }, openGraph: { title: article.title, description: article.description, locale: 'tr_TR', type: 'article' } };
}

export default async function HelpArticlePage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const article = findArticle(helpArticles, slug);
  if (!article) notFound();
  return <EditorialArticlePage article={article} canonical={`${process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr'}/bilgi-bankasi/${slug}`} indexPath="/bilgi-bankasi" indexLabel="Bilgi bankası" />;
}
