import type { Metadata } from 'next';
import { LegalPageShell } from '@/modules/vitrine/components/LegalPageShell';
import { legalPageSeo } from '@/modules/vitrine/data/legal-seo';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export const metadata: Metadata = {
  title: legalPageSeo.legal.title,
  description: legalPageSeo.legal.description,
  alternates: { canonical: surfaceUrl(RESTAURANT_SURFACE, '/mentions-legales') },
};

export default function LegalNoticePage() {
  return <LegalPageShell page="legal" />;
}
