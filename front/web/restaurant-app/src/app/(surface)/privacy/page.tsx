import type { Metadata } from 'next';
import { LegalPageShell } from '@/modules/vitrine/components/LegalPageShell';
import { legalPageSeo } from '@/modules/vitrine/data/legal-seo';
import { surfaceUrl } from '@/modules/public-surfaces/kernel';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export const metadata: Metadata = {
  title: legalPageSeo.privacy.title,
  description: legalPageSeo.privacy.description,
  alternates: { canonical: surfaceUrl(RESTAURANT_SURFACE, '/privacy') },
};

export default function PrivacyPage() {
  return <LegalPageShell page="privacy" />;
}
