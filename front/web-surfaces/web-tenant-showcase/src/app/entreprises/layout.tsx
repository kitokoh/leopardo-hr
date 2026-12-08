import {
  PublicPortalLayout,
  TRADE_SURFACE,
  resolveSurfaceLayoutMetadata,
} from '@/modules/public-surfaces';

/**
 * Chrome du portail public pour l'annuaire `/entreprises`.
 *
 * Sans ce layout, un visiteur arrivé sur une fiche entreprise depuis un moteur
 * de recherche n'avait aucun lien de retour vers le portail ni vers les autres
 * verticales (impasse de navigation).
 */
export function generateMetadata() {
  return resolveSurfaceLayoutMetadata(TRADE_SURFACE);
}

export default PublicPortalLayout;
