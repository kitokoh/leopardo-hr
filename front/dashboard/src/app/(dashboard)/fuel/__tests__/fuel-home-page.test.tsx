import { render, screen, waitFor } from '@testing-library/react';
import { apiFetch } from '@/lib/api-client';
import FuelHomePage from '../page';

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

/**
 * Le cockpit charge 7 sources en parallèle (stations, shifts, incidents,
 * alertes, caisses, cuves, ventes du jour). On répond par URL plutôt que par
 * ordre d'appel : un `Promise.all` ne garantit pas l'ordre d'arrivée.
 */
function mockCockpit(overrides: Record<string, unknown> = {}) {
  const defaults: Record<string, unknown> = {
    '/fuel-station/stations': { data: [] },
    '/fuel-station/shifts': { data: [] },
    '/fuel-station/incidents': { data: [] },
    '/fuel-station/alerts': { data: [] },
    '/fuel-station/cash-sessions': { data: [] },
    '/fuel-station/stocks': { data: [] },
    '/fuel-station/reports/daily-sales': { data: null },
  };

  mockedApiFetch.mockImplementation(async (path: string) => {
    const key = Object.keys(overrides).find((candidate) => path.startsWith(candidate));
    if (key) {
      return jsonResponse(overrides[key]);
    }
    const fallback = Object.keys(defaults).find((candidate) => path.startsWith(candidate));
    return jsonResponse(fallback ? defaults[fallback] : { data: [] });
  });
}

describe('Hub station-service (BC-15 FUEL)', () => {
  it('affiche les tuiles d’outils et l’état vide quand aucune station n’existe', async () => {
    mockCockpit();

    render(<FuelHomePage />);

    // Tuiles de navigation vers chaque outil.
    expect(await screen.findByText('Équipe & shifts')).toBeInTheDocument();
    expect(screen.getByText('Rotations & plannings')).toBeInTheDocument();
    expect(screen.getByText('Stock & carburants')).toBeInTheDocument();
    expect(screen.getByText('Ventes & caisse')).toBeInTheDocument();
    expect(screen.getByText('Poste pompiste')).toBeInTheDocument();
    // FUEL-MGR-01 — les trois nouvelles surfaces sont atteignables depuis le hub.
    expect(screen.getByText('Incidents & maintenance')).toBeInTheDocument();
    expect(screen.getByText('Alertes')).toBeInTheDocument();
    expect(screen.getByText('Rapports')).toBeInTheDocument();
    // « Stations » apparaît deux fois : le KPI et la tuile.
    expect(screen.getAllByText('Stations').length).toBeGreaterThanOrEqual(2);

    // État vide actionnable pointant vers la création de station.
    expect(await screen.findByTestId('fuel-empty-state')).toBeInTheDocument();
    expect(screen.getByText('Créer une station')).toBeInTheDocument();
  });

  it('compte les stations, shifts et incidents dans les KPIs', async () => {
    mockCockpit({
      '/fuel-station/stations': { data: [{ id: 1 }, { id: 2 }] },
      '/fuel-station/shifts': { data: [{ id: 10 }] },
      '/fuel-station/incidents': {
        data: [
          { id: 20, status: 'reported', severity: 'high' },
          { id: 21, status: 'in_progress', severity: 'critical' },
          { id: 22, status: 'closed', severity: 'low' },
        ],
      },
    });

    render(<FuelHomePage />);

    await waitFor(() => {
      expect(screen.getByTestId('fuel-kpi-stations')).toHaveTextContent('2');
    });
    expect(screen.getByTestId('fuel-kpi-shifts')).toHaveTextContent('1');
    // 3 incidents au total, dont 2 ouverts (le clôturé ne compte pas).
    expect(screen.getByTestId('fuel-kpi-incidents')).toHaveTextContent('2');

    // Non vide → pas d'état vide.
    expect(screen.queryByTestId('fuel-empty-state')).not.toBeInTheDocument();
  });

  it('expose le chiffre du jour, les alertes, les caisses et les cuves basses', async () => {
    mockCockpit({
      '/fuel-station/stations': { data: [{ id: 1, name: 'Station A' }] },
      '/fuel-station/alerts': { data: [{ id: 1, status: 'open' }, { id: 2, status: 'open' }] },
      '/fuel-station/cash-sessions': {
        data: [
          { id: 1, status: 'closed' },
          { id: 2, status: 'open' },
        ],
      },
      '/fuel-station/stocks': {
        data: [
          { id: 1, status: 'active', fill_ratio: 0.1 },
          { id: 2, status: 'active', fill_ratio: 0.8 },
          { id: 3, status: 'inactive', fill_ratio: 0.05 },
        ],
      },
      '/fuel-station/reports/daily-sales': {
        data: { total_amount: 125000, sales_count: 42, total_quantity: 830.5 },
      },
    });

    render(<FuelHomePage />);

    await waitFor(() => {
      expect(screen.getByTestId('fuel-kpi-sales')).toHaveTextContent('125');
    });
    expect(screen.getByTestId('fuel-kpi-alerts')).toHaveTextContent('2');
    // Une seule caisse est clôturée (donc à approuver) ; l'ouverte ne l'est pas.
    expect(screen.getByTestId('fuel-kpi-cash')).toHaveTextContent('1');
    // Une seule cuve active sous 25 % ; l'inactive est ignorée.
    expect(screen.getByTestId('fuel-kpi-low-tanks')).toHaveTextContent('1');
  });

  it('rend chaque KPI cliquable vers la surface d’action', async () => {
    mockCockpit({
      '/fuel-station/stations': { data: [{ id: 1, name: 'Station A' }] },
      '/fuel-station/alerts': { data: [{ id: 1, status: 'open' }] },
    });

    render(<FuelHomePage />);

    await waitFor(() => {
      expect(screen.getByTestId('fuel-kpi-alerts-link')).toHaveAttribute('href', '/fuel/alerts');
    });
    expect(screen.getByTestId('fuel-kpi-sales-link')).toHaveAttribute('href', '/fuel/reports');
    expect(screen.getByTestId('fuel-kpi-incidents-link')).toHaveAttribute('href', '/fuel/incidents');
    expect(screen.getByTestId('fuel-kpi-cash-link')).toHaveAttribute('href', '/fuel/sales');
    expect(screen.getByTestId('fuel-kpi-low-tanks-link')).toHaveAttribute('href', '/fuel/stock');
  });

  it('liste les actions urgentes du jour', async () => {
    mockCockpit({
      '/fuel-station/stations': { data: [{ id: 1, name: 'Station A' }] },
      '/fuel-station/incidents': { data: [{ id: 1, status: 'reported', severity: 'critical' }] },
      '/fuel-station/alerts': { data: [{ id: 1, status: 'open' }] },
    });

    render(<FuelHomePage />);

    expect(await screen.findByTestId('fuel-urgent-actions')).toBeInTheDocument();
    expect(screen.getByTestId('fuel-urgent-critical-incidents')).toHaveAttribute('href', '/fuel/incidents');
    expect(screen.getByTestId('fuel-urgent-open-alerts')).toHaveAttribute('href', '/fuel/alerts');
  });

  it('ne casse pas la page quand un compteur secondaire est inaccessible', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/fuel-station/stations')) {
        return jsonResponse({ data: [{ id: 1, name: 'Station A' }] });
      }
      // Tous les autres endpoints échouent (403 manager-only, 500, …).
      return jsonResponse({ message: 'Forbidden' }, 403);
    });

    render(<FuelHomePage />);

    await waitFor(() => {
      expect(screen.getByTestId('fuel-kpi-stations')).toHaveTextContent('1');
    });
    expect(screen.getByTestId('fuel-kpi-alerts')).toHaveTextContent('0');
    expect(screen.getByTestId('fuel-kpi-incidents')).toHaveTextContent('0');
  });
});
