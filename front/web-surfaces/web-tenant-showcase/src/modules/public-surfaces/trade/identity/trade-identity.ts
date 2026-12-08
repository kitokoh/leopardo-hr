/**
 * Identité de la vitrine B2B (Trade).
 *
 * Palette propre (bleu nuit / acier) : registre du commerce international,
 * distinct des verticales grand public de proximité. `onPrimary` est calculé.
 * Nom et accroche viennent du catalogue de copie.
 */

import { getVerticalCopy } from '../../copy/surfaces-copy';
import { buildPalette, type SurfaceIdentity } from '../../kernel';

const copy = getVerticalCopy('trade', 'fr');

export const TRADE_SURFACE: SurfaceIdentity = {
  vertical: 'trade',
  displayName: copy.displayName,
  shortName: copy.shortName,
  tagline: copy.tagline,
  canonicalDomain: 'entreprises.leopardo.app',
  basePath: '/entreprises',
  allowedPrefixes: ['/entreprises'],
  discoveryType: 'trade_company',
  iconPath: '/surfaces/trade/icon.svg',
  ogImagePath: '/og/surfaces/trade.png',
  typographyStyle: 'modern',
  schemaType: 'Organization',
  palette: buildPalette({
    primary: '#1E3A8A',
    accent: '#3B82F6',
    surface: '#F8FAFC',
    onSurface: '#0B1220',
    muted: '#64748B',
  }),
  locales: ['fr', 'en', 'tr', 'ar'],
};
