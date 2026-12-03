import { RETAIL_SURFACE, surfaceManifestResponse } from '@/modules/public-surfaces';

export const dynamic = 'force-dynamic';

export async function GET(request: Request) {
  return surfaceManifestResponse(RETAIL_SURFACE, request);
}
