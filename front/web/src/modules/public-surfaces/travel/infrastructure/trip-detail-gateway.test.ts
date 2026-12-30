import { toTripDetail } from './trip-detail-gateway';

describe('adaptateur de détail marketplace Gvoyage', () => {
  it('normalise les noms réels des champs API et les tarifs par classe', () => {
    const trip = toTripDetail({
      id: 42,
      departure_date: '2026-12-15',
      departure_time: '08:30',
      arrival_date: '2026-12-15',
      arrival_time: '12:45',
      origin_city: { name: 'Tunis' },
      destination_city: { name: 'Sfax' },
      total_seats: 40,
      available_seats: 17,
      seat_layout: { seats_per_row: 4, aisle_after: 2, is_configured: true },
      prices: [
        { class_id: 3, adult_price_minor: 12500, child_price_minor: null, currency: 'TND' },
        { class_id: 0, adult_price_minor: 1, child_price_minor: 1, currency: 'TND' },
      ],
      seats: [{ seat_number: 1, status: 'free' }, { seat_number: 2, status: 'sold' }],
    });

    expect(trip).toMatchObject({
      reference: '42',
      origin: 'Tunis',
      destination: 'Sfax',
      departureAt: '2026-12-15 08:30',
      arrivalAt: '2026-12-15 12:45',
      seatsAvailable: 17,
      totalSeats: 40,
      seatLayout: { seats_per_row: 4, aisle_after: 2, is_configured: true },
      prices: [{ classId: 3, adultPriceMinor: 12500, childPriceMinor: 12500, currency: 'TND' }],
      seats: [{ seat_number: 1, status: 'free' }, { seat_number: 2, status: 'sold' }],
    });
  });
});
