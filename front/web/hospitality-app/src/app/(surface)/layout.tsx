import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { HOSPITALITY_SURFACE } from '@/modules/public-surfaces/hospitality';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(HOSPITALITY_SURFACE); }
export default PublicPortalLayout;
