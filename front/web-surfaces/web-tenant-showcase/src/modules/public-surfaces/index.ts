/**
 * Vitrines publiques des verticales grand public.
 *
 * ## Périmètre
 *
 * Ce module ne concerne **que** les vitrines publiques des verticales
 * (restaurant, retail, hôtellerie, B2B, billets, pharmacie).
 *
 * Il ne touche pas :
 * - la super administration ni sa vitrine ;
 * - la partie Etna ;
 * - la Vitrine existante (`(public)/`, `vitrine/[slug]`, `modules/vitrine`) ;
 * - le branding d'un tenant — sujet distinct, déjà traité ailleurs.
 *
 * ## Structure
 *
 * ```
 * public-surfaces/
 *   kernel/          contrats partagés (identité, registre, contraste, rendu)
 *   <vertical>/      un bounded context par verticale
 *     domain/        modèle public, pur, zéro E/S
 *     application/   cas d'usage
 *     infrastructure/ adaptateur vers le client public existant
 *     identity/      identité propre (nom, palette, domaine canonique)
 *     components/    rendu pur
 * ```
 */

export * from './kernel';
export { surfaceRegistry } from './registry';
export {
  SURFACE_COPY_LOCALES,
  getSurfaceCopy,
  getTenantInvitationCopy,
  getVerticalCopy,
  localizeSurfaceIdentity,
  type SurfaceCopy,
  type SurfaceCopyLocale,
  type VerticalCopy,
} from './copy/surfaces-copy';
export * from './portal';
export * from './restaurants';
export * from './retail';
export * from './hospitality';
export * from './trade';
export * from './travel';
export * from './pharmacy';
export * from './vtc';
export * from './careers';
