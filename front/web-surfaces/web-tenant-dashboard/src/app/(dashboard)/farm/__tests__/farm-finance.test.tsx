import { render, screen, waitFor } from '@testing-library/react';
import FarmFinancePage from '../finance/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-09 — page résultat économique.
 *
 * Contrat verrouillé ici :
 *  - une marge incomplète est marquée NON fiable et les données manquantes
 *    sont nommées (jamais remplacées par zéro) ;
 *  - une dépense estimée est signalée comme telle ;
 *  - les ventes sont des références vers le service de ventes existant.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const CAMPAIGNS = [
  { id: 1, name: 'Campagne 2026', start_year: 2026, starts_on: '2026-01-01', ends_on: '2026-12-31', status: 'open' },
];

const EXPENSES = [
  {
    id: 1,
    category: 'seeds',
    label: 'Semences blé',
    amount: '1200.00',
    currency: 'EUR',
    is_estimated: false,
    data_quality: 'real',
    spent_on: '2026-02-10',
    parcel_id: 1,
    crop_cycle_id: 10,
    farm_livestock_batch_id: null,
    farm_equipment_id: null,
    farm_campaign_id: 1,
    supplier_id: null,
    purchase_document_id: null,
    farm_input_id: null,
    quantity: null,
    unit: null,
    file_id: null,
  },
  {
    id: 2,
    category: 'fuel',
    label: 'Carburant (estimation)',
    amount: '300.00',
    currency: 'EUR',
    is_estimated: true,
    data_quality: 'estimated',
    spent_on: '2026-03-01',
    parcel_id: null,
    crop_cycle_id: null,
    farm_livestock_batch_id: null,
    farm_equipment_id: 1,
    farm_campaign_id: 1,
    supplier_id: null,
    purchase_document_id: null,
    farm_input_id: null,
    quantity: null,
    unit: null,
    file_id: null,
  },
];

const SALE_LINKS = [
  {
    id: 1,
    sale_document_id: 42,
    sale_line_id: 1,
    farm_harvest_lot_id: 1,
    farm_livestock_batch_id: null,
    quantity: '500.000',
    unit: 'kg',
    amount: '2500.00',
    currency: 'EUR',
    customer_id: null,
    sold_on: '2026-08-01',
  },
];

const PROFITABILITY = [
  {
    axis: 'campaign',
    axis_id: 1,
    currency: 'EUR',
    costs_real: '1200.00',
    costs_estimated: '300.00',
    costs_total: '1500.00',
    revenue_recorded: '2500.00',
    margin_estimated: '1000.00',
    by_category: {},
    // Des coûts estimés existent : la marge n'est PAS fiable.
    missing_inputs: ['estimated_costs'],
    is_reliable: false,
    data_quality: 'estimated',
    campaign_name: 'Campagne 2026',
    start_year: 2026,
    status: 'open',
  },
];

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/finance/campaigns')) return jsonResponse({ data: CAMPAIGNS });
    if (path.startsWith('/farm/finance/expenses')) return jsonResponse({ data: EXPENSES });
    if (path.startsWith('/farm/finance/sale-links')) return jsonResponse({ data: SALE_LINKS });
    if (path.startsWith('/farm/finance/profitability-by-campaign')) return jsonResponse({ data: PROFITABILITY });
    return jsonResponse({}, false);
  });
}

describe('Page finance Farm OS (FARM-UI-09)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('marque la marge non fiable et nomme les données manquantes', async () => {
    routeApi();
    render(<FarmFinancePage />);

    await waitFor(() =>
      expect(screen.getByText('Des données manquent ou sont estimées : la marge n’est PAS fiable.')).toBeInTheDocument(),
    );
    expect(screen.getByText(/coûts estimés/)).toBeInTheDocument();
  });

  it('signale une dépense estimée comme telle', async () => {
    routeApi();
    render(<FarmFinancePage />);

    await waitFor(() => expect(screen.getByText('Carburant (estimation)')).toBeInTheDocument());
    expect(screen.getByText('estimée')).toBeInTheDocument();
  });

  it('affiche les ventes comme des références de document', async () => {
    routeApi();
    render(<FarmFinancePage />);

    await waitFor(() => expect(screen.getByText('#42')).toBeInTheDocument());
  });
});
