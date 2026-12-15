import type { Metadata } from 'next';
import EditorialIndex from '@/components/EditorialIndex';
import { helpArticles } from '@/content/editorial';

export const metadata: Metadata = {
  title: 'Bilgi bankası | Verinox',
  description: 'Alan adı, hosting, e-posta ve VDS için teknik yardım ve sorun giderme rehberleri.',
  alternates: { canonical: '/bilgi-bankasi' },
  openGraph: { title: 'Bilgi bankası | Verinox', locale: 'tr_TR', type: 'website' },
};

export default function KnowledgeBasePage() {
  return <EditorialIndex title="Bilgi bankası" eyebrow="Yardım merkezi" intro="Sık karşılaşılan alan adı, hosting, e-posta ve sunucu işlemleri için güvenli ve sağlayıcıdan bağımsız adımlar." articles={helpArticles} basePath="/bilgi-bankasi" />;
}
