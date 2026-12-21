import Link from 'next/link';
import type { ProductPlan } from '@/content/catalog';

type Props = { title: string; eyebrow: string; intro: string; highlights: string[]; plans: ProductPlan[]; footnote: string };

export function ProductCatalogPage({ title, eyebrow, intro, highlights, plans, footnote }: Props) {
  return <main>
    <section className="catalog-hero"><div className="eyebrow">{eyebrow}</div><h1>{title}</h1><p>{intro}</p><div className="catalog-actions"><a className="button button-dark" href="#paketler">Paketleri karşılaştırın <span aria-hidden="true">↓</span></a><Link className="text-link" href="/kurumsal/iletisim">Satış ekibine danışın ↗</Link></div></section>
    <section className="catalog-benefits" aria-label="Hizmet özellikleri">{highlights.map((item) => <div key={item}><span aria-hidden="true">✓</span>{item}</div>)}</section>
    <section className="catalog-section" id="paketler"><div className="catalog-heading"><div className="eyebrow">İhtiyacınıza göre</div><h2>Paketleri karşılaştırın.</h2><p>Seçiminizi kaynak, kullanım ve yenileme koşullarına göre yapın.</p></div><div className="plan-grid">{plans.map((plan) => <article className="plan-card" key={plan.name}><div className="plan-name">{plan.name}</div>{plan.price && <div className="plan-price">{plan.price}<span>{plan.unit}</span></div>}{plan.features.length > 0 ? <ul>{plan.features.map((feature) => <li key={feature}><span aria-hidden="true">✓</span>{feature}</li>)}</ul> : <p className="plan-details-pending">Paket kapsamı sağlayıcı tarafından sipariş öncesi teyit edilmelidir.</p>}<Link className="button button-dark plan-cta" href="/kurumsal/iletisim">Teklif ve sipariş bilgisi alın <span aria-hidden="true">→</span></Link></article>)}</div><p className="catalog-footnote">{footnote}</p></section>
    <section className="catalog-support"><div><div className="eyebrow">Satın alma öncesi destek</div><h2>Doğru paketi birlikte belirleyelim.</h2><p>İhtiyacınızı ve geçiş planınızı ekibimize iletin. Sipariş öncesi güncel fiyat, yenileme bedeli ve hizmet koşulları yazılı olarak teyit edilebilir.</p></div><Link className="button button-light" href="/kurumsal/iletisim">Bize ulaşın <span aria-hidden="true">↗</span></Link></section>
  </main>;
}
