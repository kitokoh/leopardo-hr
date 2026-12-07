import { render, screen, waitFor, within } from '@testing-library/react';
import FarmHarvestPage from '../harvests/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-08 — page récoltes et stockage.
 *
 * Contrat verrouillé ici :
 *  - la quantité récoltée (figée) et la quantité restante sont distinctes ;
 *  - une capacité de stockage inconnue affiche « Inconnue », jamais 0 ;
 *  - les pertes viennent du résumé serveur, pas d'un recalcul local.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const LOTS = [
  {
    id: 1,
    parcel_id: 1,
    crop_cycle_id: 10,
    farm_site_id: 1,
    lot_code: 'LOT-2026-01',
    crop_name: 'Blé',
    quantity_harvested: '1000.000',
    unit: 'kg',
    quality_grade: 'A',
    storage_location_id: 5,
    harvested_at: '2026-07-20T09:00:00+00:00',
    quantity_remaining: '750.000',
    status: 'open',
  },
];

const LOCATIONS = [
  {
    id: 5,
    farm_site_id: 1,
    name: 'Silo A',
    reference: 'SA',
    location_type: 'silo',
    // Capacité inconnue : ne doit pas être affichée comme 0.
    capacity: null,
    capacity_unit: null,
  },
];

const SUMMARY = {
  remaining_by_crop: [{ crop: 'Blé', remaining: '750.000', unit: 'kg' }],
  losses: [{ crop: 'Blé', quantity: '25.000', unit: 'kg', reason: 'moisture' }],
};

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/harvests/lots')) return jsonResponse({ data: LOTS });
    if (path.startsWith('/farm/harvests/locations')) return jsonResponse({ data: LOCATIONS });
    if (path.startsWith('/farm/harvests/summary')) return jsonResponse({ data: SUMMARY });
    return jsonResponse({}, false);
  });
}

describe('Page récoltes Farm OS (FARM-UI-08)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('distingue la quantité récoltée de la quantité restante', async () => {
    routeApi();
    render(<FarmHarvestPage />);

    await waitFor(() => expect(screen.getByText('LOT-2026-01')).toBeInTheDocument());
    // La ligne du lot porte les deux valeurs, distinctes : recolte (figee) vs restant.
    const lotTable = within(screen.getByTestId('farm-harvest-lot-table'));
    expect(lotTable.getByText('1 000 kg')).toBeInTheDocument();
    expect(lotTable.getByText('750 kg')).toBeInTheDocument();
    // La carte de synthese agrege les quantites restantes (750 kg ici).
    expect(screen.getByTestId('farm-harvest-remaining').textContent).toContain('750 kg');
  });

  it('affiche « Inconnue » pour une capacité de stockage absente', async () => {
    routeApi();
    render(<FarmHarvestPage />);

    await waitFor(() => expect(screen.getByText('Silo A')).toBeInTheDocument());
    expect(screen.getByText('Inconnue')).toBeInTheDocument();
  });

  it('affiche les pertes déclarées par le serveur', async () => {
    routeApi();
    render(<FarmHarvestPage />);

    await waitFor(() => expect(screen.getByText('moisture')).toBeInTheDocument());
    expect(screen.getByTestId('farm-harvest-losses').textContent).toContain('1');
  });
});
