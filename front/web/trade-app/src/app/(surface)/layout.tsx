import type { Metadata } from 'next';
import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';
import { TRADE_SURFACE } from '@/modules/public-surfaces/trade';
export async function generateMetadata(): Promise<Metadata> { return resolveSurfaceLayoutMetadata(TRADE_SURFACE); }
export default PublicPortalLayout;
