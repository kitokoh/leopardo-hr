import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { RETAIL_SURFACE } from '@/modules/public-surfaces/retail';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(RETAIL_SURFACE); }
export default PublicPortalLayout;
