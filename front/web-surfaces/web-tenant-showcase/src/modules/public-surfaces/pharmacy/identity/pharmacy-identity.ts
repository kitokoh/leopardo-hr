/**
 * Identité de la vitrine Pharmacie.
 *
 * Palette propre (vert clinique) : registre de la santé, distinct du retail et
 * du séjour. `onPrimary` est calculé. Nom et accroche viennent du catalogue.
 */

import { getVerticalCopy } from '../../copy/surfaces-copy';
import { buildPalette, type SurfaceIdentity } from '../../kernel';

const copy = getVerticalCopy('pharmacy', 'fr');

export const PHARMACY_SURFACE: SurfaceIdentity = {
  vertical: 'pharmacy',
  displayName: copy.displayName,
  shortName: copy.shortName,
  tagline: copy.tagline,
  canonicalDomain: 'pharmacies.leopardo.app',
  basePath: '/pharmacies',
  allowedPrefixes: ['/pharmacies'],
  discoveryType: 'pharmacy',
  iconPath: '/surfaces/pharmacy/icon.svg',
  ogImagePath: '/og/surfaces/pharmacy.png',
  typographyStyle: 'modern',
  schemaType: 'Pharmacy',
  palette: buildPalette({
    primary: '#047857',
    accent: '#22C55E',
    surface: '#F7FBF8',
    onSurface: '#0A1F16',
    muted: '#5B7A6B',
  }),
  locales: ['fr', 'en', 'tr', 'ar'],
};
