import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { PHARMACY_SURFACE } from '@/modules/public-surfaces/pharmacy';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(PHARMACY_SURFACE); }
export default PublicPortalLayout;
