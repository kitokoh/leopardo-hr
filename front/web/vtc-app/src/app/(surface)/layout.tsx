import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { MOBILITY_SURFACE } from '@/modules/public-surfaces/vtc';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(MOBILITY_SURFACE); }
export default PublicPortalLayout;
