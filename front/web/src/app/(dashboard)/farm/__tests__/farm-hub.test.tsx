import { render, screen, waitFor } from '@testing-library/react';
import FarmHubPage from '../page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-01 (#10256) — hub `/farm`.
 *
 * Contrat verrouillé ici :
 *  - les compteurs actionnables sont rendus depuis le dashboard réel ;
 *  - une section n'apparaît que si la capacité est activée côté serveur ;
 *  - un dashboard indisponible affiche un message honnête, jamais des zéros
 *    présentés comme des données.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
// Locale fixée : jsdom n'a pas de préférence stockée et retomberait sur l'anglais.
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const DASHBOARD = {
  generated_at: '2026-03-15T08:00:00Z',
  enabled_capabilities: ['livestock', 'parcels'],
  sections: {
    today_operations: { count: 2, items: [] },
    late_operations: { count: 1 },
    parcels: { total: 4, active: 3, with_geometry: 2 },
    livestock: {
      batches: 2,
      present_head: 37,
      health_reminders_due: 1,
      items: [{ title: 'Vaccination', event_type: 'health', next_due_at: null }],
      state: 'data_available',
    },
    finance: {
      costs_total: '1000',
      costs_real: '800',
      costs_estimated: '200',
      revenue_recorded: '1500',
      margin_estimated: '500',
      is_reliable: false,
      missing_inputs: ['feed'],
      data_quality: 'partial',
      state: 'insufficient_data',
    },
  },
  empty_state: { code: 'ready', next_action: '' },
};

describe('Hub Farm OS (#10256)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('rend les compteurs actionnables depuis le dashboard', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({ data: DASHBOARD }));
    render(<FarmHubPage />);

    await waitFor(() => expect(screen.getByTestId('farm-stat-head')).toHaveTextContent('37'));
    expect(screen.getByTestId('farm-stat-today')).toHaveTextContent('2');
    expect(screen.getByTestId('farm-stat-late')).toHaveTextContent('1');
    expect(screen.getByTestId('farm-stat-health')).toHaveTextContent('1');
  });

  it('affiche la section élevage quand la capacité est activée', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({ data: DASHBOARD }));
    render(<FarmHubPage />);

    await waitFor(() => expect(screen.getByTestId('farm-section-livestock')).toBeInTheDocument());
    expect(screen.getByText('Vaccination')).toBeInTheDocument();
  });

  it('signale une marge incomplète au lieu de la présenter comme certaine', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({ data: DASHBOARD }));
    render(<FarmHubPage />);

    await waitFor(() => expect(screen.getByTestId('farm-section-finance')).toBeInTheDocument());
    expect(screen.getByText(/Données incomplètes/)).toBeInTheDocument();
  });

  it('affiche un message honnête quand le dashboard est indisponible', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false));
    render(<FarmHubPage />);

    await waitFor(() =>
      expect(screen.getByRole('alert')).toHaveTextContent(/indisponible/i),
    );
  });
});
