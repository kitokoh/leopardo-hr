import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import EditorialIndex from '@/components/EditorialIndex';
import { blogArticles } from '@/content/editorial';

const authors = [{ slug: 'atacan-cengiz', name: 'Atacan Cengiz', description: 'Verinox altyapı ve teknoloji rehberleri.' }];

export function generateStaticParams() { return authors.map(({ slug }) => ({ author: slug })); }

export async function generateMetadata({ params }: { params: Promise<{ author: string }> }): Promise<Metadata> {
  const { author } = await params;
  const profile = authors.find((item) => item.slug === author);
  return profile ? { title: `Yazar: ${profile.name} | Verinox`, description: profile.description, alternates: { canonical: `/blog/yazar/${author}` } } : { title: 'Yazar bulunamadı', robots: { index: false, follow: false } };
}

export default async function BlogAuthorPage({ params }: { params: Promise<{ author: string }> }) {
  const { author } = await params;
  const profile = authors.find((item) => item.slug === author);
  if (!profile) notFound();
  return <EditorialIndex title={profile.name} eyebrow="Rehber yazarı" intro={profile.description} articles={blogArticles} basePath="/blog" />;
}
