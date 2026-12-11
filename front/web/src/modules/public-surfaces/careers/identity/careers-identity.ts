/**
 * Identité de la vitrine Emploi (Careers).
 *
 * Palette propre (vert profond / ambre) : registre du recrutement, distinct du
 * commerce et du voyage. `onPrimary` est calculé. Nom et accroche viennent du
 * catalogue de copie.
 */

import { getVerticalCopy } from '../../copy/surfaces-copy';
import { buildPalette, type SurfaceIdentity } from '../../kernel';

const copy = getVerticalCopy('careers', 'fr');

export const CAREERS_SURFACE: SurfaceIdentity = {
  vertical: 'careers',
  displayName: copy.displayName,
  shortName: copy.shortName,
  tagline: copy.tagline,
  canonicalDomain: 'carrieres.leopardo.app',
  basePath: '/emploi',
  allowedPrefixes: ['/emploi'],
  discoveryType: 'careers',
  iconPath: '/surfaces/careers/icon.svg',
  ogImagePath: '/og/surfaces/careers.png',
  typographyStyle: 'modern',
  schemaType: 'EmploymentAgency',
  palette: buildPalette({
    primary: '#166534',
    accent: '#F59E0B',
    surface: '#F7FDF9',
    onSurface: '#052E1B',
    muted: '#5B6B62',
  }),
  locales: ['fr', 'en', 'tr', 'ar'],
};
