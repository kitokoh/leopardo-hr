/**
 * Identité de la vitrine Hôtellerie (Stay).
 *
 * Palette propre (teal profond) : registre du séjour, distinct du retail et du
 * restaurant. `onPrimary` est calculé. Nom et accroche viennent du catalogue.
 */

import { getVerticalCopy } from '../../copy/surfaces-copy';
import { buildPalette, type SurfaceIdentity } from '../../kernel';

const copy = getVerticalCopy('hospitality', 'fr');

export const HOSPITALITY_SURFACE: SurfaceIdentity = {
  vertical: 'hospitality',
  displayName: copy.displayName,
  shortName: copy.shortName,
  tagline: copy.tagline,
  canonicalDomain: 'sejours.leopardo.app',
  basePath: '/stay',
  allowedPrefixes: ['/stay'],
  discoveryType: 'hospitality_property',
  iconPath: '/surfaces/hospitality/icon.svg',
  ogImagePath: '/og/surfaces/hospitality.png',
  typographyStyle: 'editorial',
  schemaType: 'LodgingBusiness',
  palette: buildPalette({
    primary: '#0F766E',
    accent: '#14B8A6',
    surface: '#F7FAF9',
    onSurface: '#0B1F1C',
    muted: '#5F7A76',
  }),
  locales: ['fr', 'en', 'tr', 'ar'],
};
