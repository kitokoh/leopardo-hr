import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { TRAVEL_SURFACE } from '../identity/travel-identity';
import { TravelerAccountSurface } from './TravelerAccountSurface';
import { restoreSession } from '../../retail/application/load-buyer-session';
import { fetchMyBookings, type CustomerBookingPage } from '../infrastructure/account-gateway';
import { getSurfaceCopy } from '../../copy/surfaces-copy';
import { formatTravelMoney } from '../domain/money';

jest.mock('../../retail/application/load-buyer-session', () => ({
  restoreSession: jest.fn(),
  persistSession: jest.fn(),
  forgetSession: jest.fn(),
}));

jest.mock('../infrastructure/account-gateway', () => ({
  fetchMyBookings: jest.fn(),
}));

const firstPage: CustomerBookingPage = {
  items: [{
    reference: 'GV-PAGE-1',
    status: 'pending',
    paymentStatus: 'pending',
    passengerCount: 1,
    totalMinor: 12500,
    currency: 'TND',
    createdAt: '2026-12-26T12:00:00Z',
    agencyName: 'Agence Alpha',
    originCity: 'Douala',
    destinationCity: 'Yaoundé',
    departureDate: '2026-12-27',
    departureTime: '09:00',
    tickets: [],
  }],
  currentPage: 1,
  lastPage: 2,
  perPage: 20,
  total: 21,
};

const secondPage: CustomerBookingPage = {
  ...firstPage,
  items: [{ ...firstPage.items[0], reference: 'GV-PAGE-21', agencyName: 'Agence Beta' }],
  currentPage: 2,
};

const restoreSessionMock = jest.mocked(restoreSession);
const fetchMyBookingsMock = jest.mocked(fetchMyBookings);

describe('TravelerAccountSurface pagination', () => {
  beforeEach(() => {
    jest.clearAllMocks();
    restoreSessionMock.mockResolvedValue({
      buyer: { name: 'Awa Client', email: 'awa@example.test', phone: null, createdAt: null },
    });
    fetchMyBookingsMock
      .mockResolvedValueOnce(firstPage)
      .mockResolvedValueOnce(secondPage);
  });

  it('lets the traveller reach every page of the account history', async () => {
    render(<TravelerAccountSurface identity={TRAVEL_SURFACE} locale="fr" />);

    expect(await screen.findByText('Page 1 sur 2')).toBeInTheDocument();
    expect(screen.getByText(/GV-PAGE-1/)).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Page suivante' }));

    expect(await screen.findByText('Page 2 sur 2')).toBeInTheDocument();
    expect(screen.getByText(/GV-PAGE-21/)).toBeInTheDocument();
    expect(fetchMyBookingsMock).toHaveBeenNthCalledWith(2, 2);
  });

  it.each(['fr', 'en', 'tr', 'ar'])('renders page two with the TND exponent in %s', async (locale) => {
    render(<TravelerAccountSurface identity={TRAVEL_SURFACE} locale={locale} />);

    const copy = getSurfaceCopy(locale).shared;
    await screen.findByText(copy.pageOf.replace('{page}', '1').replace('{last}', '2'));
    fireEvent.click(screen.getByRole('button', { name: copy.nextPage }));

    expect(
      await screen.findByText(copy.pageOf.replace('{page}', '2').replace('{last}', '2')),
    ).toBeInTheDocument();
    expect(document.body.textContent).toContain(formatTravelMoney(12500, 'TND', locale));
  });
});
