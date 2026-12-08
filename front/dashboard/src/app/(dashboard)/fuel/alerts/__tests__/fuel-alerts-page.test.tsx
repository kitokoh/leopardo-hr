import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import FuelAlertsPage from '../page';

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

const STATIONS = { data: [{ id: 1, name: 'Station A' }] };

const ALERTS = {
  data: [
    {
      id: 31,
      station_id: 1,
      event_type: 'tank_low_level',
      severity: 'critical',
      alert_key: 'tank-1',
      payload: { tank_code: 'C1', fill_ratio: 0.08 },
      status: 'open',
      resolved_at: null,
      created_at: '2026-12-04T05:00:00+00:00',
    },
    {
      id: 32,
      station_id: 1,
      event_type: 'cash_variance',
      severity: 'warning',
      alert_key: 'session-9',
      payload: null,
      status: 'acknowledged',
      resolved_at: null,
      created_at: '2026-12-03T20:00:00+00:00',
    },
  ],
};

const PREFS = {
  data: [
    { id: 1, station_id: 1, event_type: 'incident', channel: 'email', enabled: true },
    { id: 2, station_id: 1, event_type: 'incident', channel: 'in_app', enabled: false },
  ],
};

function mockLoad(overrides: Record<string, unknown> = {}) {
  mockedApiFetch.mockImplementation(async (path: string) => {
    const key = Object.keys(overrides).find((candidate) => path.startsWith(candidate));
    if (key) {
      return jsonResponse(overrides[key]);
    }
    if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
    if (path.startsWith('/fuel-station/alerts')) return jsonResponse(ALERTS);
    if (path.startsWith('/fuel-station/notifications/preferences')) return jsonResponse(PREFS);
    return jsonResponse({ data: [] });
  });
}

describe('Alertes (FUEL-MGR-03)', () => {
  it('liste les alertes avec gravité, statut et résumé du payload', async () => {
    mockLoad();

    render(<FuelAlertsPage />);

    expect(await screen.findByTestId('alert-row-31')).toBeInTheDocument();
    expect(screen.getByTestId('alert-row-32')).toBeInTheDocument();
    expect(screen.getByTestId('alert-open-count')).toHaveTextContent('1');
    // Le résumé du payload est lisible (valeurs métier, pas un JSON brut).
    expect(screen.getByText(/tank_code: C1/)).toBeInTheDocument();
  });

  it('acquitte une alerte ouverte', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('alert-row-31');

    await user.click(screen.getByTestId('alert-31-acknowledge'));

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(
          ([path, init]) => path === '/fuel-station/alerts/31/acknowledge' && init?.method === 'POST',
        ),
      ).toBe(true);
    });
  });

  it('résout une alerte acquittée', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('alert-row-32');

    await user.click(screen.getByTestId('alert-32-resolve'));

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(
          ([path, init]) => path === '/fuel-station/alerts/32/resolve' && init?.method === 'POST',
        ),
      ).toBe(true);
    });
  });

  it('ne propose pas d’acquittement sur une alerte déjà acquittée', async () => {
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('alert-row-32');

    expect(screen.queryByTestId('alert-32-acknowledge')).not.toBeInTheDocument();
    expect(screen.getByTestId('alert-32-resolve')).toBeInTheDocument();
  });

  it('affiche les préférences de notification éditables (FUEL-MGR-07)', async () => {
    mockLoad();

    render(<FuelAlertsPage />);

    expect(await screen.findByTestId('alert-preferences')).toBeInTheDocument();
    // La matrice est rendue depuis les constantes du domaine, pas depuis les
    // lignes existantes : une préférence absente reste modifiable.
    expect(await screen.findByTestId('preference-row-incident')).toBeInTheDocument();
    expect(screen.getByTestId('preference-row-reading_anomaly')).toBeInTheDocument();
    // `incident` + `email` est activée côté serveur (PREFS).
    expect(screen.getByTestId('pref-incident-email')).toBeChecked();
    expect(screen.getByTestId('pref-incident-push')).not.toBeChecked();
  });

  it('enregistre les préférences via le PUT (FUEL-MGR-07)', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('preference-row-incident');

    await user.click(screen.getByTestId('pref-incident-push'));
    await user.click(screen.getByTestId('preferences-save'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/notifications/preferences' && init?.method === 'PUT',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as {
        preferences: { event_type: string; channel: string; enabled: boolean }[];
      };
      // Matrice complète 5 × 3 : le serveur fait un upsert idempotent.
      expect(body.preferences).toHaveLength(15);
      const pushed = body.preferences.find(
        (preference) => preference.event_type === 'incident' && preference.channel === 'push',
      );
      expect(pushed?.enabled).toBe(true);
      // Les valeurs restent dans les listes du domaine (sinon 422).
      for (const preference of body.preferences) {
        expect(['reading_anomaly', 'stock_variance', 'missing_close', 'maintenance_due', 'incident']).toContain(
          preference.event_type,
        );
        expect(['in_app', 'email', 'push']).toContain(preference.channel);
      }
    });

    expect(await screen.findByText('Préférences enregistrées.')).toBeInTheDocument();
  });

  it('affiche l’erreur API quand l’enregistrement des préférences est refusé', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string, init?: RequestInit) => {
      if (path === '/fuel-station/notifications/preferences' && init?.method === 'PUT') {
        return jsonResponse({ message: 'Action non autorisée' }, 403);
      }
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/alerts')) return jsonResponse(ALERTS);
      if (path.startsWith('/fuel-station/notifications/preferences')) return jsonResponse(PREFS);
      return jsonResponse({ data: [] });
    });

    render(<FuelAlertsPage />);
    await screen.findByTestId('preference-row-incident');

    await user.click(screen.getByTestId('preferences-save'));

    expect(await screen.findByText('Action non autorisée')).toBeInTheDocument();
  });

  it('pagine les alertes côté serveur (FUEL-MGR-08)', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/alerts')) {
        const page = new URL(path, 'http://x').searchParams.get('page') ?? '1';
        return jsonResponse({
          data: page === '2' ? [{ ...ALERTS.data[0], id: 77, event_type: 'alerte_page_2' }] : ALERTS.data,
          meta: { current_page: Number(page), last_page: 2, total: 3 },
        });
      }
      if (path.startsWith('/fuel-station/notifications/preferences')) return jsonResponse(PREFS);
      return jsonResponse({ data: [] });
    });

    render(<FuelAlertsPage />);
    await screen.findByTestId('alert-row-31');

    expect(screen.getByTestId('alert-pagination-prev')).toBeDisabled();
    await user.click(screen.getByTestId('alert-pagination-next'));

    expect(await screen.findByTestId('alert-row-77')).toBeInTheDocument();
    expect(screen.getByTestId('alert-pagination-next')).toBeDisabled();
  });

  it('affiche un état vide explicite sans alerte', async () => {
    mockLoad({ '/fuel-station/alerts': { data: [] } });

    render(<FuelAlertsPage />);

    expect(await screen.findByText('Aucune alerte sur ce filtre — rien à traiter.')).toBeInTheDocument();
  });

  it('affiche l’erreur API quand l’action est refusée', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string, init?: RequestInit) => {
      if (path === '/fuel-station/alerts/31/acknowledge' && init?.method === 'POST') {
        return jsonResponse({ message: 'Alerte déjà résolue' }, 422);
      }
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/alerts')) return jsonResponse(ALERTS);
      if (path.startsWith('/fuel-station/notifications/preferences')) return jsonResponse(PREFS);
      return jsonResponse({ data: [] });
    });

    render(<FuelAlertsPage />);
    await screen.findByTestId('alert-row-31');

    await user.click(screen.getByTestId('alert-31-acknowledge'));

    expect(await screen.findByText('Alerte déjà résolue')).toBeInTheDocument();
  });

  it('bascule une préférence via le PUT réel (FUEL-MGR-07)', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('preference-row-1');

    await user.click(screen.getByTestId('preference-1-toggle'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/notifications/preferences' && init?.method === 'PUT',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as { preferences: Record<string, unknown>[] };
      expect(body.preferences).toHaveLength(1);
      // La ligne modifiée envoie son état inversé, avec sa station.
      expect(body.preferences[0]).toEqual({
        event_type: 'tank_low_level',
        channel: 'email',
        enabled: false,
        station_id: 1,
      });
    });
  });

  it('affiche l’erreur API telle quelle quand l’enregistrement échoue', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string, init?: RequestInit) => {
      if (path === '/fuel-station/notifications/preferences' && init?.method === 'PUT') {
        return jsonResponse({ message: 'Préférence refusée par la politique' }, 403);
      }
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/alerts')) return jsonResponse(ALERTS);
      if (path.startsWith('/fuel-station/notifications/preferences')) return jsonResponse(PREFS);
      return jsonResponse({ data: [] });
    });

    render(<FuelAlertsPage />);
    await screen.findByTestId('preference-row-1');

    await user.click(screen.getByTestId('preference-1-toggle'));

    expect(await screen.findByText('Préférence refusée par la politique')).toBeInTheDocument();
  });

  it('crée une préférence absente sans quitter la page', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelAlertsPage />);
    await screen.findByTestId('preference-row-1');

    await user.selectOptions(screen.getByTestId('preference-new-event'), 'incident');
    await user.selectOptions(screen.getByTestId('preference-new-channel'), 'push');
    await user.click(screen.getByTestId('preference-create-submit'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/notifications/preferences' && init?.method === 'PUT',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as { preferences: Record<string, unknown>[] };
      expect(body.preferences[0]).toEqual({
        event_type: 'incident',
        channel: 'push',
        enabled: true,
        station_id: null,
      });
    });
  });
});
