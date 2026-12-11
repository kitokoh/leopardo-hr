import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';

export async function generateMetadata(): Promise<Metadata> {
  return resolveSurfaceLayoutMetadata(RESTAURANT_SURFACE);
}

export default PublicPortalLayout;
