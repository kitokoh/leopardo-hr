import { formatTripPrice, isBookable, seatsLabel, tripRoute, type Trip } from '../travel/domain/trip';
import { listMarketplaceCities, searchTrips, toTrip } from '../travel/infrastructure/trip-gateway';
import { loadTravelSurface } from '../travel/application/load-travel-surface';
import { TRAVEL_SURFACE } from '../travel/identity/travel-identity';
import { getSurfaceCopy } from '../copy/surfaces-copy';
import { surfaceRegistry } from '../registry';

const words = getSurfaceCopy('fr').shared;

function trip(overrides: Partial<Trip> = {}): Trip {
  return {
    reference: 'TR-1',
    origin: 'Lyon',
    destination: 'Paris',
    departureAt: '2026-12-01T08:00:00Z',
    arrivalAt: null,
    priceMinor: 2500,
    currency: 'EUR',
    seatsAvailable: 12,
    ...overrides,
  };
}

describe('domaine billets — réservabilité', () => {
  it('est réservable si des places restent', () => {
    expect(isBookable(trip())).toBe(true);
  });

  it('n’est pas réservable si complet', () => {
    expect(isBookable(trip({ seatsAvailable: 0 }))).toBe(false);
  });

  it('ne déclare pas complet quand la disponibilité est inconnue', () => {
    expect(isBookable(trip({ seatsAvailable: null }))).toBe(true);
  });
});

describe('domaine billets — places', () => {
  it('accorde le pluriel', () => {
    expect(seatsLabel(1, words)).toBe('1 place');
    expect(seatsLabel(12, words)).toBe('12 places');
  });

  it('signale le complet', () => {
    expect(seatsLabel(0, words)).toBe('Complet');
  });

  it('renvoie null si inconnu', () => {
    expect(seatsLabel(null, words)).toBeNull();
  });
});

describe('domaine billets — prix et itinéraire', () => {
  it('formate le prix', () => {
    expect(formatTripPrice(2500, 'EUR')).toBe('25 EUR');
  });

  it('renvoie null sur un prix invalide', () => {
    expect(formatTripPrice(null, 'EUR')).toBeNull();
  });

  it('compose l’itinéraire', () => {
    expect(tripRoute(trip())).toBe('Lyon → Paris');
  });
});

describe('adaptateur billets', () => {
  it('traduit un trajet brut vers le domaine', () => {
    const mapped = toTrip(apiTrip);

    expect(mapped).toEqual({
      reference: '31', origin: 'North', destination: 'East',
      departureAt: '2027-01-01 08:20:00', arrivalAt: '2027-01-01 11:45:00',
      priceMinor: 2500, currency: 'EUR', seatsAvailable: 2,
    });
  });

  it('conserve zéro siège et zéro prix sans transformer une absence en zéro', () => {
    expect(toTrip({ id: 41, price_from_minor: 0, available_seats: 0 }))
      .toMatchObject({ priceMinor: 0, seatsAvailable: 0 });
    expect(toTrip({ id: 42, price_from_minor: null, available_seats: null }))
      .toMatchObject({ priceMinor: null, seatsAvailable: null });
    expect(formatTripPrice(0, 'EUR')).toBe('0 EUR');
  });

  it('tolère les champs absents', () => {
    const mapped = toTrip({ id: 7 });

    expect(mapped.reference).toBe('7');
    expect(mapped.origin).toBe('');
    expect(mapped.seatsAvailable).toBeNull();
  });
});

const apiTrip = {
  id: 31,
  origin_city: { name: 'North', country_iso2: 'FR' },
  destination_city: { name: 'East', country_iso2: 'FR' },
  departure_date: '2027-01-01', departure_time: '08:20:00',
  arrival_date: '2027-01-01', arrival_time: '11:45:00',
  price_from_minor: 2500, currency: 'EUR', available_seats: 2,
};
const cities = [
  { id: 2, name: 'North', country_iso2: 'FR', region: 'Region A' },
  { id: 8, name: 'North', country_iso2: 'BE', region: 'Region B' },
];

describe('contrat de recherche marketplace', () => {
  const savedFetch = global.fetch;
  const json = (data: unknown, status = 200) => ({
    ok: status === 200,
    json: async () => data,
  });
  afterEach(() => { global.fetch = savedFetch; });

  it('identifie les villes homonymes par ID et envoie uniquement les filtres du contrôleur', async () => {
    const fetcher = jest.fn(async (url: string) => json(
      url.endsWith('/cities') ? { data: cities } : { data: [apiTrip] },
    ));
    global.fetch = fetcher as unknown as typeof fetch;
    const result = await loadTravelSurface({ originCityId: '2', destinationCityId: '8' });
    expect(result.cards[0].priceLabel).toBe('25 EUR');
    expect(result.cities).toEqual(cities);
    const [, query] = fetcher.mock.calls[1][0].split('?');
    expect(Object.fromEntries(new URLSearchParams(query))).toEqual({
      origin_city_id: '2', destination_city_id: '8',
    });
  });

  it('ne recherche pas toutes les offres pour un ID invalide, répété ou ancien nom', async () => {
    const fetcher = jest.fn(async () => json({ data: cities }));
    global.fetch = fetcher as unknown as typeof fetch;
    for (const input of [{ originCityId: '999' }, { originCityId: ['2', '8'] }, { legacySelection: true }]) {
      fetcher.mockClear();
      expect(await loadTravelSurface(input)).toMatchObject({ invalidSelection: true, failed: false, cards: [] });
      expect(fetcher).toHaveBeenCalledTimes(1);
    }
  });

  it('distingue zéro résultat de charge utile invalide ou erreur API', async () => {
    for (const [response, expected] of [
      [json({ data: [] }), []],
      [json({ data: null }), null],
      [json({ data: [null] }), null],
      [json({ data: [] }, 503), null],
    ] as const) {
      global.fetch = jest.fn(async () => response) as unknown as typeof fetch;
      expect(await searchTrips({})).toEqual(expected);
    }
    global.fetch = jest.fn(async () => json({ data: cities })) as unknown as typeof fetch;
    expect(await listMarketplaceCities()).toEqual(cities);
  });
});

describe('identité billets', () => {
  it('est déclarée avec son propre domaine', () => {
    expect(surfaceRegistry.get('travel')).toBe(TRAVEL_SURFACE);
    expect(TRAVEL_SURFACE.canonicalDomain).toBe('voyages.leopardo.app');
    expect(TRAVEL_SURFACE.basePath).toBe('/billets');
  });
});
