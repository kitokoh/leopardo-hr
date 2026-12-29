import { fetchMyBookings } from './account-gateway';

const originalFetch = global.fetch;

function response(payload: unknown): Response {
  return {
    ok: true,
    json: async () => payload,
  } as Response;
}

describe('fetchMyBookings', () => {
  beforeEach(() => {
    global.fetch = jest.fn();
  });

  afterEach(() => {
    global.fetch = originalFetch;
    jest.clearAllMocks();
  });

  it('requests the requested page and preserves its pagination metadata', async () => {
    const fetchMock = global.fetch as jest.Mock;
    fetchMock.mockResolvedValue(response({
      data: [{
        reference: 'GV-PAGE-21',
        status: 'pending',
        payment_status: 'pending',
        passenger_count: 1,
        total_amount_minor: 15000,
        currency: 'XAF',
        created_at: '2026-12-26T12:00:00Z',
        agency: { name: 'Agence Beta' },
        trip: { origin_city: 'Kribi', destination_city: 'Limbé' },
        tickets: [],
      }],
      meta: { current_page: 2, last_page: 3, per_page: 20, total: 41 },
    }));

    const result = await fetchMyBookings(2);

    expect(fetchMock).toHaveBeenCalledWith(
      '/api/v1/public/travel/marketplace/account/bookings?page=2&per_page=20',
      expect.objectContaining({ credentials: 'include', cache: 'no-store' }),
    );
    expect(result).toEqual(expect.objectContaining({
      currentPage: 2,
      lastPage: 3,
      perPage: 20,
      total: 41,
      items: [expect.objectContaining({ reference: 'GV-PAGE-21', agencyName: 'Agence Beta' })],
    }));
  });

  it('does not silently drop malformed reservations from a page', async () => {
    const fetchMock = global.fetch as jest.Mock;
    fetchMock.mockResolvedValue(response({
      data: [{ status: 'pending' }],
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
    }));

    await expect(fetchMyBookings()).resolves.toBeNull();
  });

  it('preserves a zero total and leaves an unqualified currency absent', async () => {
    const fetchMock = global.fetch as jest.Mock;
    fetchMock.mockResolvedValue(response({
      data: [{
        reference: 'GV-LEGACY-1',
        total_amount_minor: 0,
      }],
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
    }));

    const result = await fetchMyBookings();

    expect(result?.items[0]).toEqual(expect.objectContaining({ totalMinor: 0, currency: null }));
  });

  it('keeps an absent amount distinct from zero', async () => {
    const fetchMock = global.fetch as jest.Mock;
    fetchMock.mockResolvedValue(response({
      data: [{ reference: 'GV-LEGACY-2', currency: 'EUR' }],
      meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
    }));

    const result = await fetchMyBookings();

    expect(result?.items[0]).toEqual(expect.objectContaining({ totalMinor: null, currency: 'EUR' }));
  });
});
