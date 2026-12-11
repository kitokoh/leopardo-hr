import type { Metadata } from 'next';
import { LegalPageShell } from '@/modules/vitrine/components/LegalPageShell';
import { legalPageSeo } from '@/modules/vitrine/data/legal-seo';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export const metadata: Metadata = {
  title: legalPageSeo.terms.title,
  description: legalPageSeo.terms.description,
  alternates: { canonical: surfaceUrl(RESTAURANT_SURFACE, '/terms') },
};

export default function TermsPage() {
  return <LegalPageShell page="terms" />;
}
