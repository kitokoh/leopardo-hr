import { render, screen, waitFor } from '@testing-library/react';
import FarmOperationsPage from '../operations/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-03 (#10258) — page parcelles & travaux.
 *
 * Contrat verrouillé ici :
 *  - une superficie « déclarée » n'est jamais présentée comme « mesurée » ;
 *  - la carte n'est proposée que si une géométrie existe réellement ;
 *  - les travaux en retard sont listés avec leur date planifiée.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
// Locale fixée : jsdom n'a pas de préférence stockée et retomberait sur l'anglais.
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const PARCELS = [
  { id: 1, farm_site_id: 1, name: 'Parcelle Nord', reference: 'PN', status: 'active', soil_type: 'argile', irrigation_type: 'goutte', area: { value: '2.5', unit: 'ha', source: 'measured' }, geometry_available: true, created_at: null },
  { id: 2, farm_site_id: 1, name: 'Parcelle Sud', reference: null, status: 'active', soil_type: null, irrigation_type: null, area: { value: '1.2', unit: 'ha', source: 'declared' }, geometry_available: false, created_at: null },
];

const OPERATIONS = [
  { id: 10, farm_site_id: 1, parcel_id: 1, crop_cycle_id: null, op_type: 'sowing', title: 'Semis blé', instructions: null, status: 'planned', priority: 'high', planned_start_at: '2026-03-10T08:00:00Z', planned_end_at: null, started_at: null, finished_at: null, progress_percent: null },
];

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/parcels')) return jsonResponse({ data: PARCELS });
    if (path.startsWith('/farm/operations/today')) return jsonResponse({ data: [] });
    if (path.startsWith('/farm/operations/late')) return jsonResponse({ data: OPERATIONS });
    if (path.startsWith('/farm/operations')) return jsonResponse({ data: OPERATIONS });
    return jsonResponse({}, false);
  });
}

describe('Page parcelles & travaux Farm OS (#10258)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('distingue les superficies mesurées des déclarées', async () => {
    routeApi();
    render(<FarmOperationsPage />);

    await waitFor(() => expect(screen.getByTestId('farm-ops-parcels-table')).toBeInTheDocument());
    expect(screen.getByText('Mesurée')).toBeInTheDocument();
    expect(screen.getByText('Déclarée')).toBeInTheDocument();
  });

  it('n’affiche la carte que si une géométrie existe', async () => {
    routeApi();
    render(<FarmOperationsPage />);

    await waitFor(() => expect(screen.getByTestId('farm-ops-parcels-table')).toBeInTheDocument());
    expect(screen.getByText('Disponible')).toBeInTheDocument();
    expect(screen.getByText('Non tracée')).toBeInTheDocument();
  });

  it('liste les travaux en retard', async () => {
    routeApi();
    render(<FarmOperationsPage />);

    await waitFor(() => expect(screen.getByTestId('farm-ops-late-list')).toBeInTheDocument());
    expect(screen.getAllByText('Semis blé').length).toBeGreaterThan(0);
  });

  it('affiche un message honnête quand les données sont indisponibles', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false));
    render(<FarmOperationsPage />);

    await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent(/indisponibles/i));
  });
});
