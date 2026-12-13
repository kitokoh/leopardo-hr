import Link from 'next/link';
import type { EditorialArticle } from '@/content/editorial';

export default function EditorialArticlePage({ article, canonical, indexPath, indexLabel }: { article: EditorialArticle; canonical: string; indexPath: string; indexLabel: string }) {
  const structuredData = {
    '@context': 'https://schema.org',
    '@type': 'Article',
    headline: article.title,
    description: article.description,
    mainEntityOfPage: canonical,
    publisher: { '@type': 'Organization', name: 'Verinox', url: process.env.VERINOX_PUBLIC_URL ?? 'https://www.verinox.com.tr' },
  };
  return <main><script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(structuredData).replace(/</g, '\\u003c') }} /><section className="page-hero"><div className="eyebrow">{article.category}</div><h1>{article.title}</h1><p>{article.description}</p></section><article className="page-content editorial-article">
    <Link className="editorial-back" href={indexPath}>← {indexLabel}</Link>
    {article.sections.map((section) => <section key={section.heading}><h2>{section.heading}</h2><p>{section.body}</p></section>)}
    <div className="page-note">Koşullar ve adımlar hizmet sağlayıcısına, alan adı uzantısına ve yapılandırmaya göre değişebilir. İşlem öncesinde kendi sağlayıcınızın güncel dokümantasyonunu doğrulayın.</div>
    <p><Link className="text-link" href={article.related.href}>{article.related.label} hakkında bilgi alın ↗</Link></p>
    <Link className="editorial-back" href={indexPath}>← {indexLabel} sayfasına dön</Link>
  </article></main>;
}
