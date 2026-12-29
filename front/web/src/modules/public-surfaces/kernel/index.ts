/**
 * Noyau des vitrines publiques verticales.
 *
 * Le noyau ne connaît **aucune** verticale : il fournit les contrats
 * (identité, registre, résolution) et le rendu générique piloté par l'identité.
 * Chaque verticale apporte son domaine, ses cas d'usage, son adaptateur et son
 * identité propre.
 */

export {
  AA_LARGE,
  AA_NORMAL,
  contrastRatio,
  meetsContrast,
  parseHex,
  pickReadableOn,
  relativeLuminance,
} from './domain/contrast';

export {
  SURFACE_VERTICALS,
  SURFACE_TYPOGRAPHY_STYLES,
  assertSurfaceIdentity,
  buildPalette,
  surfaceIconAssets,
  type SurfaceIconAssets,
  type SurfaceIdentity,
  type SurfacePalette,
  type SurfaceTypographyStyle,
  type SurfaceVertical,
} from './domain/surface-identity';

export {
  createSurfaceRegistry,
  type SurfaceRegistry,
} from './domain/surface-registry';

export {
  BRAND_LINE,
  BRAND_LINE_ATTRIBUTION,
  allInOneBrand,
  assertBrandLine,
  brandLineForVertical,
  brandLineRegistry,
  createBrandLineRegistry,
  type BrandLine,
  type BrandLineAttribution,
  type BrandLineAudience,
  type BrandLineRole,
} from './domain/brand-line';

export {
  DASHBOARD_LOGIN_PATH,
  TENANT_INVITATIONS,
  TENANT_SIGNUP_PATH,
  tenantLoginHref,
  tenantSignupHref,
  type TenantInvitation,
} from './domain/tenant-invitation';

export {
  filterByQuery,
  matchesQuery,
  normalizeQuery,
  paginateList,
  type ListPage,
} from './domain/list-filter';

export { requireSurface, resolveSurface } from './application/resolve-surface';

export {
  SURFACE_DOMAIN_ENV,
  resolveSurfaceDomain,
  surfaceUrl,
} from './application/resolve-surface-domain';

export {
  NON_VERTICAL_PUBLIC_PREFIXES,
  evaluateSurfaceHostRequest,
  isSurfaceHost,
  normalizeHost,
  resolveVerticalByHost,
  surfacePathForHost,
  verticalsForHosts,
  type SurfaceHostDecision,
} from './application/resolve-surface-by-host';

export { SurfaceDiscoveryHero } from './components/SurfaceDiscoveryHero';
export { SurfaceHero } from './components/SurfaceHero';
export { SurfacePagination } from './components/SurfacePagination';
export { SurfaceSearchBar } from './components/SurfaceSearchBar';
export { SurfaceShell } from './components/SurfaceShell';
export { SurfaceManagerLoginHint } from './components/SurfaceManagerLoginHint';
export { SurfaceTenantInvitation } from './components/SurfaceTenantInvitation';
export {
  SurfaceBadge,
  SurfaceCard,
  SurfaceCta,
  SurfaceGrid,
  SurfaceMeta,
  SurfaceNotice,
  SurfaceSectionTitle,
} from './components/SurfacePrimitives';
export { SurfaceDedicatedHostProvider } from './components/SurfaceHostNavigation';
