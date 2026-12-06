import { render, screen, waitFor } from '@testing-library/react';
import FarmLivestockPage from '../livestock/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-02 (#10257) — page élevage.
 *
 * Contrat verrouillé ici :
 *  - l'effectif présent vient des lots, jamais d'une estimation ;
 *  - les coûts connus et manquants sont séparés (une marge incomplète n'est
 *    jamais présentée comme certaine) ;
 *  - un élevage indisponible affiche un message honnête.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
// Locale fixée : jsdom n'a pas de préférence stockée et retomberait sur l'anglais.
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const BATCHES = [
  { id: 1, farm_site_id: 1, name: 'Lot A', reference: 'LA', species: 'bovin', breed: 'Holstein', sex: null, head_count: 20, location: null, started_on: '2026-01-10', status: 'active', notes: null },
  { id: 2, farm_site_id: 1, name: 'Lot B', reference: null, species: 'ovin', breed: null, sex: null, head_count: 15, location: null, started_on: '2026-02-01', status: 'active', notes: null },
];

const SUMMARY = {
  present_head_count_by_species: { bovin: 20, ovin: 15 },
  production: [{ production_type: 'lait', unit: 'L', quantity: 120, records: 4 }],
  costs: {
    feed_known: '500',
    feed_unknown_count: 1,
    health_known: '200',
    health_unknown_count: 0,
    total_known: '700',
    is_complete: false,
  },
  alerts: [{ kind: 'health', farm_livestock_batch_id: 1, farm_animal_id: null, title: 'Vaccination', due_at: '2026-03-20' }],
};

/** Route les appels par URL (3 endpoints en parallèle). */
function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/livestock/batches')) return jsonResponse({ data: BATCHES });
    if (path.startsWith('/farm/livestock/animals')) return jsonResponse({ data: [] });
    if (path.startsWith('/farm/livestock/summary')) return jsonResponse({ data: SUMMARY });
    return jsonResponse({}, false);
  });
}

describe('Page élevage Farm OS (#10257)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('calcule l’effectif présent à partir des lots', async () => {
    routeApi();
    render(<FarmLivestockPage />);

    await waitFor(() => expect(screen.getByTestId('farm-livestock-head')).toHaveTextContent('35'));
    expect(screen.getByTestId('farm-livestock-batches')).toHaveTextContent('2');
  });

  it('sépare les coûts connus des coûts manquants', async () => {
    routeApi();
    render(<FarmLivestockPage />);

    await waitFor(() => expect(screen.getByTestId('farm-livestock-costs')).toBeInTheDocument());
    expect(screen.getByText(/1 ligne\(s\) sans coût/)).toBeInTheDocument();
  });

  it('affiche les échéances sanitaires déclarées', async () => {
    routeApi();
    render(<FarmLivestockPage />);

    await waitFor(() => expect(screen.getByTestId('farm-livestock-health')).toBeInTheDocument());
    expect(screen.getByText('Vaccination')).toBeInTheDocument();
  });

  it('affiche un message honnête quand l’élevage est indisponible', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false));
    render(<FarmLivestockPage />);

    await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent(/indisponible/i));
  });
});
