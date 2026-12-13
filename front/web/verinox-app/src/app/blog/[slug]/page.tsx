import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import EditorialArticlePage from '@/components/EditorialArticlePage';
import { blogArticles, findArticle } from '@/content/editorial';

export function generateStaticParams() { return blogArticles.map(({ slug }) => ({ slug })); }

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }): Promise<Metadata> {
  const { slug } = await params;
  const article = findArticle(blogArticles, slug);
  if (!article) return { title: 'Sayfa bulunamadı', robots: { index: false, follow: false } };
  return { title: `${article.title} | Verinox Blog`, description: article.description, alternates: { canonical: `/blog/${slug}` }, openGraph: { title: article.title, description: article.description, locale: 'tr_TR', type: 'article' } };
}

export default async function BlogArticlePage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = await params;
  const article = findArticle(blogArticles, slug);
  if (!article) notFound();
  return <EditorialArticlePage article={article} canonical={`${process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr'}/blog/${slug}`} indexPath="/blog" indexLabel="Tüm rehberler" />;
}
