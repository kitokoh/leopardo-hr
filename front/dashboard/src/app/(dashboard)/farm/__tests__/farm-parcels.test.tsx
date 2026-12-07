import { render, screen, waitFor } from '@testing-library/react';
import FarmParcelsPage from '../parcels/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-05 — page parcelles et cycles.
 *
 * Contrat verrouillé ici :
 *  - une surface porte TOUJOURS sa provenance (déclarée / mesurée) ;
 *  - une surface absente n'est jamais comptée comme 0 dans le total ;
 *  - un état vide affiche un message honnête, pas un tableau muet.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const PARCELS = [
  {
    id: 1,
    farm_site_id: 1,
    name: 'Champ Nord',
    reference: 'CN',
    status: 'active',
    soil_type: 'argileux',
    irrigation_type: 'goutte',
    area: { value: '12.500', unit: 'ha', source: 'measured' },
    geometry_available: true,
    created_at: '2026-01-05T10:00:00+00:00',
  },
  {
    id: 2,
    farm_site_id: 1,
    name: 'Champ Sud',
    reference: null,
    status: 'active',
    soil_type: null,
    irrigation_type: null,
    // Surface inconnue : ne doit PAS être comptée comme 0.
    area: null,
    geometry_available: false,
    created_at: '2026-01-06T10:00:00+00:00',
  },
];

const CYCLES = [
  {
    id: 10,
    parcel_id: 1,
    crop_name: 'Blé',
    variety: 'Tendre',
    status: 'growing',
    planted_on: '2026-02-01',
    expected_harvest_on: '2026-07-15',
    closed_on: null,
  },
];

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/parcels')) return jsonResponse({ data: PARCELS });
    if (path.startsWith('/farm/crop-cycles')) return jsonResponse({ data: CYCLES });
    return jsonResponse({}, false);
  });
}

describe('Page parcelles Farm OS (FARM-UI-05)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('affiche la provenance de chaque surface', async () => {
    routeApi();
    render(<FarmParcelsPage />);

    await waitFor(() => expect(screen.getByText('Champ Nord')).toBeInTheDocument());
    expect(screen.getByText('mesurée')).toBeInTheDocument();
    // La parcelle sans surface affiche « Surface inconnue », pas 0.
    expect(screen.getByText('Surface inconnue')).toBeInTheDocument();
  });

  it('ne compte pas une surface absente comme zéro dans le total', async () => {
    routeApi();
    render(<FarmParcelsPage />);

    await waitFor(() => expect(screen.getByTestId('farm-parcels-area')).toBeInTheDocument());
    // Seule la surface connue (12,5 ha) entre dans le total.
    expect(screen.getByTestId('farm-parcels-area').textContent).toContain('12,5');
  });

  it('affiche un état vide honnête quand aucune parcelle n’existe', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/farm/parcels')) return jsonResponse({ data: [] });
      if (path.startsWith('/farm/crop-cycles')) return jsonResponse({ data: [] });
      return jsonResponse({}, false);
    });
    render(<FarmParcelsPage />);

    await waitFor(() =>
      expect(screen.getByText('Aucune parcelle enregistrée. Créez-en une depuis l’exploitation.')).toBeInTheDocument(),
    );
  });
});
