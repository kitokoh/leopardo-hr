import type { Metadata } from 'next';
import { ProductCatalogPage } from '@/components/ProductCatalogPage';
import { productCatalog } from '@/content/catalog';

export const metadata: Metadata = { title: 'Web hosting cPanel', description: 'Web hosting Linux cPanel ile NVMe depolama, SSL ve hosting paketlerini karşılaştırın.', alternates: { canonical: '/hosting/web-hosting' } };
export default function WebHostingPage() { return <ProductCatalogPage {...productCatalog.hosting} />; }
