import { renderToStaticMarkup } from 'react-dom/server';
import { SurfaceSearchBar } from '../kernel/components/SurfaceSearchBar';
import { contrastRatio } from '../kernel/domain/contrast';
import { CAREERS_SURFACE } from '../careers/identity/careers-identity';
import { HOSPITALITY_SURFACE } from '../hospitality/identity/hospitality-identity';
import { PHARMACY_SURFACE } from '../pharmacy/identity/pharmacy-identity';
import { RETAIL_SURFACE } from '../retail/identity/retail-identity';
import { TRADE_SURFACE } from '../trade/identity/trade-identity';
import { MOBILITY_SURFACE } from '../vtc/identity/mobility-identity';

const identities = [CAREERS_SURFACE, HOSPITALITY_SURFACE, PHARMACY_SURFACE, RETAIL_SURFACE, TRADE_SURFACE, MOBILITY_SURFACE];
const labels = { searchLabel: 'Recherche', searchPlaceholder: 'Nom', cityLabel: 'Ville',
  cityPlaceholder: 'Toutes les villes', searchSubmit: 'Rechercher', searchReset: 'Réinitialiser' };

test.each(identities)('$displayName search boundaries and text remain readable on both backgrounds', identity => {
  const { palette } = identity;
  const html = renderToStaticMarkup(<SurfaceSearchBar identity={identity} basePath={identity.basePath}
    defaultQuery="fixture" labels={labels} />);
  expect(html).toContain(`border:1px solid ${palette.muted};`);
  expect(html).not.toContain(`border:1px solid ${palette.muted}44`);
  expect(html).toContain(`color:${palette.onSurface};letter-spacing:0.02em`);
  expect(contrastRatio(palette.muted, '#FFFFFF')).toBeGreaterThanOrEqual(3);
  expect(contrastRatio(palette.muted, palette.surface)).toBeGreaterThanOrEqual(3);
  expect(contrastRatio(palette.onSurface, '#FFFFFF')).toBeGreaterThanOrEqual(4.5);
  expect(contrastRatio(palette.onSurface, palette.surface)).toBeGreaterThanOrEqual(4.5);
});
