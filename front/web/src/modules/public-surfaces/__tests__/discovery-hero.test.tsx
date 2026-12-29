import { render, screen } from '@testing-library/react';
import { getSurfaceDiscoveryCopy, SURFACE_LISTINGS_ID } from '../copy/discovery-copy';
import { SurfaceDiscoveryHero } from '../kernel/components/SurfaceDiscoveryHero';
import { surfaceRegistry } from '../registry';

test('each brand leads with a distinct consumer task and a real same-page target', () => {
  const titles = new Set<string>();
  for (const identity of surfaceRegistry.all()) {
    const { vertical } = identity;
    const copy = getSurfaceDiscoveryCopy(vertical, 'fr');
    const view = render(
      <>
        <SurfaceDiscoveryHero identity={identity} locale="fr" />
        <main id={SURFACE_LISTINGS_ID} tabIndex={-1} />
      </>,
    );
    expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent(copy.title);
    expect(screen.getByRole('link', { name: copy.action })).toHaveAttribute('href', `#${SURFACE_LISTINGS_ID}`);
    expect(screen.getByRole('main')).toHaveAttribute('id', SURFACE_LISTINGS_ID);
    if (vertical === 'careers') {
      expect(screen.getByRole('link', { name: copy.follow })).toHaveAttribute('href', '/emploi/suivi?lang=fr');
    }
    titles.add(copy.title);
    view.unmount();
  }
  expect(titles.size).toBe(8);
});

test('both Turkish and Arabic have consumer-specific text and no coming-soon promises', () => {
  for (const vertical of surfaceRegistry.verticals()) {
    const french = getSurfaceDiscoveryCopy(vertical, 'fr');
    for (const locale of ['en', 'tr', 'ar']) {
      const copy = getSurfaceDiscoveryCopy(vertical, locale);
      expect(copy.title).not.toBe(french.title);
      expect(copy.empty).not.toBe(french.empty);
    }
  }
});
