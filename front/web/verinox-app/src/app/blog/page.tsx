import type { Metadata } from 'next';
import EditorialIndex from '@/components/EditorialIndex';
import { blogArticles } from '@/content/editorial';

export const metadata: Metadata = {
  title: 'Teknik rehberler ve blog | Verinox',
  description: 'Alan adı, web hosting, e-posta ve sunucu altyapısı hakkında teknik rehberler.',
  alternates: { canonical: '/blog' },
  openGraph: { title: 'Teknik rehberler | Verinox', locale: 'tr_TR', type: 'website' },
};

export default function BlogIndexPage() {
  return <EditorialIndex title="Teknik rehberler" eyebrow="Verinox blog" intro="Alan adı, hosting, e-posta ve sunucu konularında karar verirken kullanabileceğiniz uygulamalı rehberler." articles={blogArticles} basePath="/blog" />;
}
