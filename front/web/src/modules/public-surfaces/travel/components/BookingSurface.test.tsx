import { fireEvent, render, screen } from '@testing-library/react';

import { TRAVEL_SURFACE } from '../identity/travel-identity';
import { formatTravelMoney } from '../domain/money';
import { createBooking } from '../infrastructure/booking-gateway';
import { BookingSurface } from './BookingSurface';

jest.mock('../infrastructure/booking-gateway', () => ({
  createBooking: jest.fn(),
  initiatePayment: jest.fn(),
  ONLINE_PAYMENT_PROVIDERS: ['momo', 'card', 'pvit'],
}));

const createBookingMock = jest.mocked(createBooking);

describe('confirmation de réservation Gvoyage', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    createBookingMock.mockResolvedValue({
      reference: 'GV-TEST-1',
      status: 'pending',
      passengerCount: 1,
      totalMinor: 12500,
      currency: 'TND',
      paymentStatus: 'pending',
      expiresAt: null,
      agencyName: null,
    });
  });

  it.each(['fr', 'en', 'tr', 'ar'])('affiche le montant confirmé selon la devise et la locale %s', async (locale) => {
    const { container } = render(
      <BookingSurface
        identity={TRAVEL_SURFACE}
        tripId={42}
        totalSeats={40}
        prices={[{ classId: 1, adultPriceMinor: 12500, childPriceMinor: 10000, currency: 'TND' }]}
        initialSeats={[]}
        seatLayout={null}
        onRefreshSeats={jest.fn().mockResolvedValue([])}
        locale={locale}
      />,
    );

    fireEvent.change(screen.getByLabelText('Nom complet'), { target: { value: 'Awa Test' } });
    fireEvent.change(screen.getByLabelText('E-mail'), { target: { value: 'awa@example.test' } });
    fireEvent.submit(container.querySelector('form') as HTMLFormElement);

    expect(await screen.findByText('Réservation confirmée')).toBeInTheDocument();
    expect(container.textContent).toContain(formatTravelMoney(12500, 'TND', locale));
  });

  it('ne remplace pas une devise absente par EUR', async () => {
    createBookingMock.mockResolvedValueOnce({
      reference: 'GV-TEST-2',
      status: 'pending',
      passengerCount: 1,
      totalMinor: 12500,
      currency: null,
      paymentStatus: 'pending',
      expiresAt: null,
      agencyName: null,
    });
    const { container } = render(
      <BookingSurface
        identity={TRAVEL_SURFACE}
        tripId={42}
        totalSeats={40}
        prices={[{ classId: 1, adultPriceMinor: 12500, childPriceMinor: 10000, currency: 'TND' }]}
        initialSeats={[]}
        seatLayout={null}
        onRefreshSeats={jest.fn().mockResolvedValue([])}
      />,
    );

    fireEvent.change(screen.getByLabelText('Nom complet'), { target: { value: 'Awa Test' } });
    fireEvent.change(screen.getByLabelText('E-mail'), { target: { value: 'awa@example.test' } });
    fireEvent.submit(container.querySelector('form') as HTMLFormElement);

    expect(await screen.findByText('Réservation confirmée')).toBeInTheDocument();
    expect(container.textContent).toContain('—');
    expect(container.textContent).not.toContain('EUR');
  });
});
