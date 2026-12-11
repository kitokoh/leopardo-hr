import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';
import { surfaceManifestResponse } from '@/modules/public-surfaces/portal/data/surface-manifest';

export const dynamic = 'force-dynamic';

export async function GET(request: Request) {
  return surfaceManifestResponse(RESTAURANT_SURFACE, request);
}
