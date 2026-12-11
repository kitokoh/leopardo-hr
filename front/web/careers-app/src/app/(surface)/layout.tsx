import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { CAREERS_SURFACE } from '@/modules/public-surfaces/careers';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(CAREERS_SURFACE); }
export default PublicPortalLayout;
