import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { TRAVEL_SURFACE } from '@/modules/public-surfaces/travel';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(TRAVEL_SURFACE); }
export default PublicPortalLayout;
