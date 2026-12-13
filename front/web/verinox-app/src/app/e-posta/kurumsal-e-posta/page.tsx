import type { Metadata } from 'next';
import { ProductCatalogPage } from '@/components/ProductCatalogPage';
import { productCatalog } from '@/content/catalog';

export const metadata: Metadata = { title: 'Kurumsal e-posta', description: 'Posta kutusu kapasitesine ve ekip boyutuna göre kurumsal e-posta paketlerini karşılaştırın.', alternates: { canonical: '/e-posta/kurumsal-e-posta' } };
export default function EmailPage() { return <ProductCatalogPage {...productCatalog.email} />; }
