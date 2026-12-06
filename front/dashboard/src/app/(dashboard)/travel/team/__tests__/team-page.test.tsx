import { render, screen, waitFor } from '@testing-library/react';
import { apiFetch } from '@/lib/api-client';
import TravelTeamPage from '../page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true, status = 200): Response {
  return { ok, status, json: async () => body } as Response;
}

const team = {
  data: {
    from: '2026-12-01T00:00:00Z',
    to: '2026-12-05T23:59:59Z',
    office_id: null,
    members: [
      {
        employee_id: 10,
        name: 'Awa Ndiaye',
        email: 'awa@example.com',
        role: 'agent',
        role_label: 'Guichetier',
        office_id: 3,
        office_name: 'Bureau Douala',
        bookings_count: 4,
        passengers_count: 9,
        revenue_minor: 120000,
        cancellations_count: 1,
        cancellation_rate: 0.2,
        last_activity_at: '2026-12-04T10:00:00Z',
      },
      {
        employee_id: 11,
        name: 'Malik Sow',
        email: null,
        role: 'agent',
        role_label: 'Guichetier',
        office_id: 3,
        office_name: 'Bureau Douala',
        bookings_count: 0,
        passengers_count: 0,
        revenue_minor: 0,
        cancellations_count: 0,
        cancellation_rate: 0,
        last_activity_at: null,
      },
    ],
    totals: {
      members_count: 2,
      bookings_count: 4,
      passengers_count: 9,
      revenue_minor: 120000,
      cancellations_count: 1,
    },
  },
};

describe('Travel team (/travel/team)', () => {
  beforeEach(() => {
    window.localStorage.setItem('preferred_locale', 'fr');
    mockedApiFetch.mockReset();
  });

  it('affiche chaque collaborateur, y compris celui sans vente', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(team));

    render(<TravelTeamPage />);

    await waitFor(() => {
      expect(screen.getByText('Awa Ndiaye')).toBeInTheDocument();
    });

    // Un agent inactif est PRÉSENT avec des zéros, jamais masqué.
    expect(screen.getByText('Malik Sow')).toBeInTheDocument();
    expect(screen.getByText('Aucune vente')).toBeInTheDocument();
  });

  it('affiche le taux d’annulation en pourcentage', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(team));

    render(<TravelTeamPage />);

    await waitFor(() => {
      expect(screen.getByText('20%')).toBeInTheDocument();
    });
  });

  it('affiche un état vide quand aucun collaborateur n’est affecté', async () => {
    mockedApiFetch.mockResolvedValue(
      jsonResponse({
        data: {
          from: '2026-12-01T00:00:00Z',
          to: '2026-12-05T23:59:59Z',
          office_id: null,
          members: [],
          totals: {
            members_count: 0,
            bookings_count: 0,
            passengers_count: 0,
            revenue_minor: 0,
            cancellations_count: 0,
          },
        },
      }),
    );

    render(<TravelTeamPage />);

    await waitFor(() => {
      expect(
        screen.getByText(/Aucun collaborateur affecté à la verticale/),
      ).toBeInTheDocument();
    });
  });

  it('affiche un état d’erreur avec reprise', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false, 500));

    render(<TravelTeamPage />);

    await waitFor(() => {
      expect(screen.getByText('Impossible de charger les données.')).toBeInTheDocument();
    });

    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument();
  });
});
