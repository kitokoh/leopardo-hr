import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import FuelReportsPage from '../page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
  ApiError: class ApiError extends Error {
    status: number;
    constructor(message: string, status: number) {
      super(message);
      this.status = status;
    }
  },
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(payload: unknown, status = 200): Response {
  return {
    json: async () => payload,
    ok: status >= 200 && status < 300,
    status,
    headers: new Headers(),
    clone: () => jsonResponse(payload, status),
  } as unknown as Response;
}

beforeAll(() => {
  window.localStorage.setItem('preferred_locale', 'fr');
});

beforeEach(() => {
  jest.clearAllMocks();
});

const STATIONS = { data: [{ id: 1, name: 'Station A', currency: 'XOF' }] };
const SHIFTS = { data: [{ id: 5, name: 'Matin', start_time: '06:00:00', end_time: '14:00:00' }] };

const DAILY = {
  data: {
    station_id: 1,
    date: '2026-12-04',
    sales_count: 42,
    total_amount: 125000,
    total_quantity: 830.5,
    average_basket: 2976.19,
    top_products: {
      diesel: { quantity: 500.5, amount: 80000, sales: 25 },
      essence: { quantity: 330, amount: 45000, sales: 17 },
    },
    generated_at: '2026-12-04T07:00:00+00:00',
  },
};

const ANOMALIES = {
  data: [
    {
      id: 44,
      meter_id: 12,
      delta_minor: -12050,
      calculation_status: 'negative_delta',
      calculated_at: '2026-12-03T10:00:00+00:00',
    },
  ],
};

const COMPARISON = {
  data: [
    {
      station_id: 1,
      station_code: 'STA',
      station_name: 'Station A',
      status: 'active',
      sale_count: 42,
      quantity_total: 830.5,
      amount_total: 125000,
      amount_total_minor: 12500000,
      variance_minor: 0,
      tank_count: 3,
    },
    {
      station_id: 2,
      station_code: 'STB',
      station_name: 'Station B',
      status: 'active',
      sale_count: 30,
      quantity_total: 600,
      amount_total: 90000,
      amount_total_minor: 9000000,
      variance_minor: 0,
      tank_count: 2,
    },
  ],
};

const SHIFT_SUMMARY = {
  data: {
    shift_id: 5,
    date: '2026-12-04',
    assignments_count: 3,
    assignments: [{ employee_id: 1, status: 'assigned' }],
    sales_count: 20,
    sales_amount: 60000,
    cash_sessions_count: 2,
    cash_sessions_closed: 1,
    cash_sessions_approved: 1,
  },
};

function mockLoad(overrides: Record<string, unknown> = {}) {
  mockedApiFetch.mockImplementation(async (path: string) => {
    const key = Object.keys(overrides).find((candidate) => path.startsWith(candidate));
    if (key) {
      return jsonResponse(overrides[key]);
    }
    if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
    if (path.startsWith('/fuel-station/shifts')) return jsonResponse(SHIFTS);
    if (path.startsWith('/fuel-station/reports/daily-sales')) return jsonResponse(DAILY);
    if (path.startsWith('/fuel-station/reports/shift-summary')) return jsonResponse(SHIFT_SUMMARY);
    if (path.startsWith('/fuel-station/reports/anomalies')) return jsonResponse(ANOMALIES);
    if (path.startsWith('/fuel-station/reports/station-comparison')) return jsonResponse(COMPARISON);
    return jsonResponse({ data: [] });
  });
}

describe('Rapports (FUEL-MGR-04)', () => {
  it('affiche les ventes du jour et les meilleurs produits', async () => {
    mockLoad();

    render(<FuelReportsPage />);

    await waitFor(() => {
      expect(screen.getByTestId('report-total-amount')).toHaveTextContent('125');
    });
    expect(screen.getByTestId('report-sales-count')).toHaveTextContent('42');
    expect(screen.getByTestId('report-total-quantity')).toHaveTextContent('830');
    expect(screen.getByTestId('report-average-basket')).toHaveTextContent('2');
    expect(screen.getByTestId('report-product-diesel')).toBeInTheDocument();
    expect(screen.getByTestId('report-product-essence')).toBeInTheDocument();
  });

  it('affiche les anomalies de compteurs', async () => {
    mockLoad();

    render(<FuelReportsPage />);

    expect(await screen.findByTestId('anomaly-row-44')).toBeInTheDocument();
    expect(screen.getByText('negative_delta')).toBeInTheDocument();
    expect(screen.getByText('12')).toBeInTheDocument();
  });

  it('affiche la comparaison inter-stations', async () => {
    mockLoad();

    render(<FuelReportsPage />);

    expect(await screen.findByTestId('comparison-row-1')).toBeInTheDocument();
    expect(screen.getByTestId('comparison-row-2')).toBeInTheDocument();
    expect(screen.getByText('Station B')).toBeInTheDocument();
  });

  it('charge le résumé de shift quand un shift est sélectionné', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelReportsPage />);
    await screen.findByTestId('report-total-amount');

    // Sans shift sélectionné : invite explicite, pas de bloc muet.
    expect(screen.getByText('Sélectionnez un shift pour voir son résumé.')).toBeInTheDocument();

    await user.selectOptions(screen.getByTestId('report-shift'), '5');

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(([path]) =>
          String(path).startsWith('/fuel-station/reports/shift-summary?shift_id=5'),
        ),
      ).toBe(true);
    });
    expect(await screen.findByText('Employés affectés')).toBeInTheDocument();
    expect(screen.getByText('Caisses approuvées')).toBeInTheDocument();
  });

  it('recharge quand la station change', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelReportsPage />);
    await screen.findByTestId('report-total-amount');

    await user.selectOptions(screen.getByTestId('report-station'), '1');

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(([path]) => String(path).includes('station_id=1')),
      ).toBe(true);
    });
  });

  it('affiche « aucune donnée » plutôt qu’un chiffre inventé', async () => {
    mockLoad({
      '/fuel-station/reports/daily-sales': { data: null },
      '/fuel-station/reports/anomalies': { data: [] },
      '/fuel-station/reports/station-comparison': { data: [] },
    });

    render(<FuelReportsPage />);

    await waitFor(() => {
      expect(screen.getAllByText('Aucune donnée sur la période.').length).toBeGreaterThanOrEqual(2);
    });
    expect(screen.getByText('Aucune anomalie détectée sur la période.')).toBeInTheDocument();
  });
});
