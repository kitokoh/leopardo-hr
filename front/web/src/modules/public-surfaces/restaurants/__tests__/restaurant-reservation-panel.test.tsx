import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import RestaurantReservationPanel from '../components/RestaurantReservationPanel';

/**
 * #10165 — formulaire de réservation de table sur la page publique
 * `/restaurants/{slug}` : créneaux (mockés) → choix → confirmation →
 * référence affichée. Aucun compte, endpoints publics par slug.
 */

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
  ApiError: class ApiError extends Error {},
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(payload: unknown, status = 200): Response {
  return { json: async () => payload, ok: status >= 200 && status < 300, status } as unknown as Response;
}

describe('RestaurantReservationPanel', () => {
  beforeEach(() => {
    mockedApiFetch.mockReset();
  });

  it('charge les créneaux puis confirme une réservation', async () => {
    mockedApiFetch
      .mockResolvedValueOnce(
        jsonResponse({
          data: {
            date: '2026-12-10',
            covers: 2,
            timezone: 'UTC',
            slots: [
              { time: '12:00', reserved_at: '2026-12-10T12:00:00+00:00', available: true },
              { time: '12:30', reserved_at: '2026-12-10T12:30:00+00:00', available: false },
            ],
          },
        }),
      )
      .mockResolvedValueOnce(
        jsonResponse(
          {
            data: {
              reference: 'RSV-ABC123',
              status: 'pending',
              reserved_at: '2026-12-10T12:00:00+00:00',
              covers: 2,
              created: true,
            },
          },
          201,
        ),
      );

    render(<RestaurantReservationPanel locale="fr" slug="chez-leo" />);

    await userEvent.click(screen.getByRole('button', { name: /voir les créneaux/i }));

    await waitFor(() => expect(screen.getByRole('button', { name: '12:00' })).toBeInTheDocument());
    // Le créneau complet est désactivé.
    expect(screen.getByRole('button', { name: '12:30' })).toBeDisabled();

    await userEvent.click(screen.getByRole('button', { name: '12:00' }));
    await userEvent.type(screen.getByLabelText(/nom/i), 'Awa Ndiaye');
    await userEvent.type(screen.getByLabelText(/téléphone/i), '+237690000001');
    await userEvent.click(screen.getByRole('button', { name: /confirmer la réservation/i }));

    await waitFor(() => expect(screen.getByTestId('restaurant-reservation-reference')).toHaveTextContent('RSV-ABC123'));

    const postCall = mockedApiFetch.mock.calls.find(([, init]) => (init as RequestInit | undefined)?.method === 'POST');
    expect(postCall?.[0]).toBe('/public/restaurants/chez-leo/reservations');
  });

  it('affiche un message quand aucun créneau n’est disponible', async () => {
    mockedApiFetch.mockResolvedValueOnce(
      jsonResponse({ data: { date: '2026-12-10', covers: 2, timezone: 'UTC', slots: [] } }),
    );

    render(<RestaurantReservationPanel locale="fr" slug="chez-leo" />);
    await userEvent.click(screen.getByRole('button', { name: /voir les créneaux/i }));

    await waitFor(() => expect(screen.getByText(/aucun créneau disponible/i)).toBeInTheDocument());
  });
});
