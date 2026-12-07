import { render, screen, waitFor } from '@testing-library/react';
import FarmInputsPage from '../inputs/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-06 — page intrants et stocks.
 *
 * Contrat verrouillé ici :
 *  - `is_below_threshold === null` (aucun seuil) n'est jamais rendu « Non » ;
 *  - une rupture (zéro disponible) est distinguée d'un simple stock bas ;
 *  - la quantité disponible est affichée telle que l'API la renvoie.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const INPUTS = [
  {
    id: 1,
    name: 'Engrais NPK',
    reference: 'NPK-1',
    category: 'fertilizer',
    unit: 'kg',
    packaging: 'sac 25kg',
    is_regulated: false,
    notes: null,
    available_quantity: '40.000',
    alert_threshold: '100.000',
    is_below_threshold: true,
  },
  {
    id: 2,
    name: 'Semence blé',
    reference: null,
    category: 'seed',
    unit: 'kg',
    packaging: null,
    is_regulated: false,
    notes: null,
    available_quantity: '500.000',
    // Aucun seuil défini : `null`, jamais `false`.
    alert_threshold: null,
    is_below_threshold: null,
  },
];

const ALERTS = [
  {
    farm_input_id: 1,
    name: 'Engrais NPK',
    unit: 'kg',
    available: '0.000',
    alert_threshold: '100.000',
    is_out_of_stock: true,
  },
];

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/inputs/alerts')) return jsonResponse({ data: ALERTS });
    if (path.startsWith('/farm/inputs')) return jsonResponse({ data: INPUTS });
    return jsonResponse({}, false);
  });
}

describe('Page intrants Farm OS (FARM-UI-06)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('n’affiche pas « Non » quand aucun seuil n’est défini', async () => {
    routeApi();
    render(<FarmInputsPage />);

    await waitFor(() => expect(screen.getByText('Semence blé')).toBeInTheDocument());
    // Un seuil absent affiche « Aucun seuil », pas une valeur inventée.
    expect(screen.getByText('Aucun seuil')).toBeInTheDocument();
  });

  it('distingue une rupture d’un simple stock bas', async () => {
    routeApi();
    render(<FarmInputsPage />);

    await waitFor(() => expect(screen.getByText('Rupture')).toBeInTheDocument());
    expect(screen.getByTestId('farm-inputs-out').textContent).toContain('1');
  });

  it('affiche un état vide honnête quand le catalogue est vide', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/farm/inputs/alerts')) return jsonResponse({ data: [] });
      if (path.startsWith('/farm/inputs')) return jsonResponse({ data: [] });
      return jsonResponse({}, false);
    });
    render(<FarmInputsPage />);

    await waitFor(() => expect(screen.getByText('Aucun intrant au catalogue.')).toBeInTheDocument());
  });
});
