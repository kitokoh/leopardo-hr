import { render, screen, waitFor } from '@testing-library/react';
import { apiFetch } from '@/lib/api-client';
import TravelHomePage from '../page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true, status = 200): Response {
  return { ok, status, json: async () => body } as Response;
}

const overviewWithAlerts = {
  data: {
    date: '2026-12-05',
    period_days: 1,
    kpis: {
      date: '2026-12-05',
      period_days: 1,
      trip_id: null,
      sales_today: 12,
      passengers: 27,
      revenue_minor: 450000,
      confirmed_minor: 400000,
      cancellations: 2,
      occupancy_rate: 0.68,
      trips_count: 4,
    },
    alerts: [
      {
        code: 'trip_low_occupancy',
        severity: 'warning',
        count: 3,
        label: 'Départs sous 24 h sous-remplis',
        href: '/travel/trips',
      },
      {
        code: 'booking_pending_expiring',
        severity: 'critical',
        count: 5,
        label: 'Réservations en attente expirant sous 2 h',
        href: '/travel/bookings',
      },
    ],
    offices: [
      {
        office_id: 3,
        name: 'Bureau Douala',
        city: 'Douala',
        bookings_count: 8,
        passengers_count: 18,
        revenue_minor: 300000,
        cancellations_count: 1,
      },
    ],
    offices_totals: {
      bookings_count: 8,
      passengers_count: 18,
      revenue_minor: 300000,
      cancellations_count: 1,
    },
  },
};

const overviewWithoutAlerts = {
  data: {
    ...overviewWithAlerts.data,
    alerts: [],
  },
};

describe('Travel cockpit (/travel)', () => {
  beforeEach(() => {
    window.localStorage.setItem('preferred_locale', 'fr');
    mockedApiFetch.mockReset();
  });

  it('affiche les alertes actionnables, la plus critique en premier', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(overviewWithAlerts));

    render(<TravelHomePage />);

    await waitFor(() => {
      expect(screen.getByText('Réservations en attente expirant sous 2 h')).toBeInTheDocument();
    });

    const links = screen.getAllByRole('link');
    const critical = links.find((link) =>
      link.textContent?.includes('Réservations en attente expirant sous 2 h'),
    );
    const warning = links.find((link) => link.textContent?.includes('Départs sous 24 h sous-remplis'));

    expect(critical).toHaveAttribute('href', '/travel/bookings');
    expect(warning).toHaveAttribute('href', '/travel/trips');

    // Le critique doit précéder l'avertissement dans le DOM.
    expect(critical!.compareDocumentPosition(warning!) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
  });

  it('affiche un état vide explicite quand il n’y a aucune alerte', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(overviewWithoutAlerts));

    render(<TravelHomePage />);

    await waitFor(() => {
      expect(
        screen.getByText('Aucune alerte : rien ne requiert votre attention.'),
      ).toBeInTheDocument();
    });
  });

  it('affiche un état d’erreur avec un bouton de reprise', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false, 500));

    render(<TravelHomePage />);

    await waitFor(() => {
      expect(screen.getByText('Impossible de charger les données.')).toBeInTheDocument();
    });

    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument();
  });

  it('affiche la ventilation par bureau et son total', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(overviewWithAlerts));

    render(<TravelHomePage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });

    expect(screen.getByText('Total')).toBeInTheDocument();
  });
});
