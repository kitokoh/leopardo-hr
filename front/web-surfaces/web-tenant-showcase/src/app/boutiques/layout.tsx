import {
  PublicPortalLayout,
  RETAIL_SURFACE,
  resolveSurfaceLayoutMetadata,
} from '@/modules/public-surfaces';

/**
 * Chrome du portail public pour l'annuaire `/boutiques`.
 *
 * Sans ce layout, un visiteur arrivé sur une fiche boutique depuis un moteur
 * de recherche n'avait aucun lien de retour vers le portail ni vers les autres
 * verticales (impasse de navigation).
 */
export function generateMetadata() {
  return resolveSurfaceLayoutMetadata(RETAIL_SURFACE);
}

export default PublicPortalLayout;
