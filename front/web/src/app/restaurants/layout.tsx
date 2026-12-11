import PublicPortalLayout from '@/modules/public-surfaces/portal/components/PublicPortalLayout';
import { RESTAURANT_SURFACE } from '@/modules/public-surfaces/restaurants';
import { resolveSurfaceLayoutMetadata } from '@/modules/public-surfaces/portal/data/surface-layout-metadata';

/**
 * Chrome du portail public pour l'annuaire `/restaurants`.
 *
 * La page existait déjà (RESTO-903) mais sans en-tête ni pied de page : un
 * visiteur venu de `/decouvrir` ne pouvait pas changer de verticale ni revenir
 * au portail autrement qu'avec le bouton « précédent » du navigateur.
 */
export function generateMetadata() {
  return resolveSurfaceLayoutMetadata(RESTAURANT_SURFACE);
}

export default PublicPortalLayout;
