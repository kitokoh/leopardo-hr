import { GET as getRestaurantManifest } from '@web/app/restaurants/manifest.webmanifest/route';

export const dynamic = 'force-dynamic';

export async function GET(request: Request) {
  return getRestaurantManifest(request);
}
