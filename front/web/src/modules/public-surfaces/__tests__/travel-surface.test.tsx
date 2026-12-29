import { renderToStaticMarkup } from 'react-dom/server';

import { TravelSurface } from '../travel/components/TravelSurface';
import { TravelCitySearch } from '../travel/components/TravelCitySearch';
import type { TravelSurfaceResult } from '../travel/application/load-travel-surface';
import { TRAVEL_SURFACE } from '../travel/identity/travel-identity';
import { formatTripPrice } from '../travel/domain/trip';

const result: TravelSurfaceResult = {
  cards: [{
    trip: {
      reference: '31',
      origin: 'Douala',
      destination: 'Yaoundé',
      departureAt: '2027-01-01 08:20:00',
      arrivalAt: null,
      priceMinor: 2500,
      currency: 'EUR',
      seatsAvailable: 12,
    },
    priceLabel: '25,00 EUR',
    seats: '12 places',
    bookable: true,
  }],
  failed: false,
  invalidSelection: false,
  cities: [
    { id: 2, name: 'Douala', country_iso2: 'CM', region: null },
    { id: 8, name: 'Yaoundé', country_iso2: 'CM', region: null },
  ],
  pagination: { currentPage: 2, perPage: 20, total: 41, lastPage: 3 },
  originCityId: 2,
  destinationCityId: 8,
};

describe('surface publique Gvoyage', () => {
  it('conserve les filtres et la langue dans les liens de pagination', () => {
    const html = renderToStaticMarkup(
      <TravelSurface identity={TRAVEL_SURFACE} result={result} locale="tr" />,
    );

    expect(html).toContain('origin_city_id=2');
    expect(html).toContain('destination_city_id=8');
    expect(html).toContain('page=3');
    expect(html).toContain('lang=tr');
    expect(html).toContain('aria-label="Sayfa 2 / 3"');
    expect(html).toContain('href="/billets?origin_city_id=2&amp;destination_city_id=8&amp;lang=tr"');
    expect(html).toContain('href="/billets?origin_city_id=2&amp;destination_city_id=8&amp;page=3&amp;lang=tr"');
    expect(html).toContain('href="/billets/31?lang=tr"');
    expect(html).toContain('Seferi görüntüle');
  });

  it('soumet les nouvelles villes sans conserver une ancienne page', () => {
    const html = renderToStaticMarkup(
      <TravelCitySearch identity={TRAVEL_SURFACE} locale="tr" result={result} />,
    );

    expect(html).toContain('action="/billets"');
    expect(html).toContain('name="lang" value="tr"');
    expect(html).toContain('name="origin_city_id"');
    expect(html).toContain('name="destination_city_id"');
    expect(html).not.toContain('name="page"');
  });

  it.each(['fr', 'en', 'tr', 'ar'])('affiche le total de recherche en devise et locale %s', (locale) => {
    const priceLabel = formatTripPrice(12500, 'TND', locale);
    const localizedResult = {
      ...result,
      cards: [{ ...result.cards[0], trip: { ...result.cards[0].trip, priceMinor: 12500, currency: 'TND' }, priceLabel }],
    };
    const html = renderToStaticMarkup(
      <TravelSurface identity={TRAVEL_SURFACE} result={localizedResult} locale={locale} />,
    );

    expect(priceLabel).toContain('TND');
    expect(html).toContain(priceLabel);
  });
});
