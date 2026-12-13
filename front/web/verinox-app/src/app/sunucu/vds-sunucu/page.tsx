import type { Metadata } from 'next';
import { ProductCatalogPage } from '@/components/ProductCatalogPage';
import { productCatalog } from '@/content/catalog';

export const metadata: Metadata = { title: 'KVM VDS sunucu', description: 'İstanbul lokasyonlu KVM VDS kaynaklarını ve aylık referans paketlerini karşılaştırın.', alternates: { canonical: '/sunucu/vds-sunucu' } };
export default function VdsPage() { return <ProductCatalogPage {...productCatalog.vds} />; }
