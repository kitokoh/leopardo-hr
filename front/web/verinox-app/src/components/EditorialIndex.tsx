import Link from 'next/link';
import type { EditorialArticle } from '@/content/editorial';

export default function EditorialIndex({ title, eyebrow, intro, articles, basePath }: { title: string; eyebrow: string; intro: string; articles: EditorialArticle[]; basePath: string }) {
  return <main><section className="page-hero"><div className="eyebrow">{eyebrow}</div><h1>{title}</h1><p>{intro}</p></section><section className="editorial-index" aria-label={title}>
    {articles.map((article) => <article className="editorial-card" key={article.slug}><div className="eyebrow">{article.category}</div><h2><Link href={`${basePath}/${article.slug}`}>{article.title}</Link></h2><p>{article.description}</p><Link className="editorial-more" href={`${basePath}/${article.slug}`}>İçeriği okuyun <span aria-hidden="true">→</span></Link></article>)}
  </section></main>;
}
