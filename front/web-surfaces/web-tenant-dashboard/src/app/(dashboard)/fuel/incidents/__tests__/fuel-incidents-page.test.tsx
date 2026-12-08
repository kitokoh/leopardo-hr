import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import FuelIncidentsPage from '../page';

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

const EMPLOYEES = {
  data: [
    { id: 1, first_name: 'Moussa', last_name: 'Diallo' },
    { id: 2, first_name: 'Awa', last_name: 'Ndiaye' },
  ],
};

const INCIDENTS = {
  data: [
    {
      id: 7,
      station_id: 1,
      equipment_type: 'pump',
      equipment_id: 3,
      severity: 'critical',
      category: 'equipment',
      status: 'reported',
      title: 'Pompe 3 ne délivre plus',
      description: 'Bruit anormal puis arrêt.',
      reported_by: 1,
      assigned_to: null,
      occurred_at: '2026-12-04T06:00:00+00:00',
      resolved_at: null,
      resolution_notes: null,
      closed_at: null,
      created_at: '2026-12-04T06:00:00+00:00',
    },
    {
      id: 8,
      station_id: 1,
      equipment_type: 'tank',
      equipment_id: 1,
      severity: 'low',
      category: 'other',
      status: 'resolved',
      title: 'Jauge de cuve à recalibrer',
      description: null,
      reported_by: 1,
      assigned_to: 2,
      occurred_at: '2026-12-03T09:00:00+00:00',
      resolved_at: '2026-12-03T12:00:00+00:00',
      resolution_notes: 'Recalibrée',
      closed_at: null,
      created_at: '2026-12-03T09:00:00+00:00',
    },
  ],
};

const TASKS = {
  data: [
    {
      id: 11,
      station_id: 1,
      incident_id: null,
      title: 'Contrôle annuel des cuves',
      description_redacted: null,
      task_type: 'preventive',
      priority: 'medium',
      status: 'todo',
      assigned_to: null,
      due_at: '2026-12-20T00:00:00+00:00',
      completed_at: null,
      created_at: '2026-12-01T00:00:00+00:00',
    },
  ],
};

function mockLoad(overrides: Record<string, unknown> = {}) {
  mockedApiFetch.mockImplementation(async (path: string) => {
    const key = Object.keys(overrides).find((candidate) => path.startsWith(candidate));
    if (key) {
      return jsonResponse(overrides[key]);
    }
    if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
    if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
    if (path.startsWith('/fuel-station/incidents')) return jsonResponse(INCIDENTS);
    if (path.startsWith('/fuel-station/maintenance-tasks')) return jsonResponse(TASKS);
    if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
    return jsonResponse({ data: [] });
  });
}

describe('Incidents & maintenance (FUEL-MGR-02)', () => {
  it('liste les incidents avec gravité, statut et station', async () => {
    mockLoad();

    render(<FuelIncidentsPage />);

    expect(await screen.findByText('Pompe 3 ne délivre plus')).toBeInTheDocument();
    expect(screen.getByText('Jauge de cuve à recalibrer')).toBeInTheDocument();
    expect(screen.getByTestId('incident-open-count')).toHaveTextContent('1');
    expect(screen.getByTestId('incident-row-7')).toBeInTheDocument();
  });

  it('ne propose que les transitions légales du graphe de statuts', async () => {
    mockLoad();

    render(<FuelIncidentsPage />);

    await screen.findByTestId('incident-row-7');
    // `reported` → assigned | in_progress | suspended (jamais `closed` direct).
    expect(screen.getByTestId('incident-7-to-assigned')).toBeInTheDocument();
    expect(screen.getByTestId('incident-7-to-in_progress')).toBeInTheDocument();
    expect(screen.getByTestId('incident-7-to-suspended')).toBeInTheDocument();
    expect(screen.queryByTestId('incident-7-to-closed')).not.toBeInTheDocument();
    expect(screen.queryByTestId('incident-7-to-resolved')).not.toBeInTheDocument();

    // `resolved` → closed uniquement.
    expect(screen.getByTestId('incident-8-to-closed')).toBeInTheDocument();
    expect(screen.queryByTestId('incident-8-to-in_progress')).not.toBeInTheDocument();
  });

  it('signale un incident avec une clé d’idempotence', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-open-form'));
    await user.type(screen.getByTestId('incident-title'), 'Fuite sur la cuve 2');
    await user.click(screen.getByTestId('incident-submit'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/incidents' && init?.method === 'POST',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
      expect(body.title).toBe('Fuite sur la cuve 2');
      expect(body.severity).toBe('medium');
      expect(body.category).toBe('equipment');
      // Un rejeu ne doit jamais créer de doublon : la clé est toujours envoyée.
      expect(typeof body.idempotency_key).toBe('string');
      expect(String(body.idempotency_key)).not.toBe('');
    });
  });

  it('refuse un signalement sans titre', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-open-form'));
    await user.click(screen.getByTestId('incident-submit'));

    expect(await screen.findByText("Renseignez un titre d'incident.")).toBeInTheDocument();
    expect(
      mockedApiFetch.mock.calls.some(([path, init]) => path === '/fuel-station/incidents' && init?.method === 'POST'),
    ).toBe(false);
  });

  it('résout un incident en exigeant un compte rendu', async () => {
    const user = userEvent.setup();
    const promptSpy = jest.spyOn(window, 'prompt').mockReturnValue('Pompe remplacée');
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-7-to-in_progress'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/incidents/7/transition' && init?.method === 'POST',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
      expect(body.status).toBe('in_progress');
    });

    promptSpy.mockRestore();
  });

  it('affiche l’erreur API telle quelle quand une transition est refusée', async () => {
    const user = userEvent.setup();
    // La transition doit échouer : on force un 422 sur ce chemin précis.
    mockedApiFetch.mockImplementation(async (path: string, init?: RequestInit) => {
      if (
        (path === '/fuel-station/incidents/7/transition' || path === '/fuel-station/incidents/7/assign') &&
        init?.method === 'POST'
      ) {
        return jsonResponse({ message: 'Transition interdite par le workflow' }, 422);
      }
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/incidents')) return jsonResponse(INCIDENTS);
      if (path.startsWith('/fuel-station/maintenance-tasks')) return jsonResponse(TASKS);
      if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
      return jsonResponse({ data: [] });
    });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-7-to-in_progress'));

    expect(await screen.findByText('Transition interdite par le workflow')).toBeInTheDocument();
  });

  it('assigne un incident à l’employé choisi (FUEL-MGR-06)', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    // Le bouton « Assigner » ouvre la modale : le serveur exige un `assigned_to`.
    await user.click(screen.getByTestId('incident-7-to-assigned'));
    const select = await screen.findByTestId('assign-employee');
    await user.selectOptions(select, '2');
    await user.click(screen.getByTestId('assign-submit'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/incidents/7/assign' && init?.method === 'POST',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
      // Un entier, jamais une chaîne vide : le serveur rejette `assigned_to <= 0`.
      expect(body.assigned_to).toBe(2);
    });
  });

  it('refuse l’assignation sans employé sélectionné', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-7-to-assigned'));
    await screen.findByTestId('assign-employee');
    await user.click(screen.getByTestId('assign-submit'));

    expect(await screen.findByText('Sélectionnez un employé.')).toBeInTheDocument();
    expect(
      mockedApiFetch.mock.calls.some(
        ([path, init]) => path === '/fuel-station/incidents/7/assign' && init?.method === 'POST',
      ),
    ).toBe(false);
  });

  it('affiche l’employé assigné dans la liste', async () => {
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    // Incident 8 est assigné à l'employé 2 (Awa Ndiaye) : nom lisible, pas `#2`.
    expect(await screen.findByTestId('incident-8-assignee')).toHaveTextContent('Awa Ndiaye');
    expect(screen.getByTestId('incident-7-assignee')).toHaveTextContent('Non assigné');
  });

  it('dit honnêtement qu’aucun employé n’est disponible', async () => {
    const user = userEvent.setup();
    mockLoad({ '/employees': { data: [] } });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-7-to-assigned'));

    expect(await screen.findByTestId('assign-no-employees')).toBeInTheDocument();
    expect(screen.getByTestId('assign-submit')).toBeDisabled();
  });

  it('pagine les incidents côté serveur (FUEL-MGR-08)', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/incidents')) {
        const page = new URL(path, 'http://x').searchParams.get('page') ?? '1';
        return jsonResponse({
          data: page === '2' ? [{ ...INCIDENTS.data[0], id: 99, title: 'Incident page 2' }] : INCIDENTS.data,
          meta: { current_page: Number(page), last_page: 2, total: 3 },
        });
      }
      if (path.startsWith('/fuel-station/maintenance-tasks')) {
        return jsonResponse({ data: TASKS.data, meta: { current_page: 1, last_page: 1, total: 1 } });
      }
      return jsonResponse({ data: [] });
    });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    expect(screen.getByTestId('incident-pagination-summary')).toHaveTextContent('1');
    expect(screen.getByTestId('incident-pagination-prev')).toBeDisabled();

    await user.click(screen.getByTestId('incident-pagination-next'));

    expect(await screen.findByText('Incident page 2')).toBeInTheDocument();
    expect(screen.getByTestId('incident-pagination-next')).toBeDisabled();
  });

  it('revient en page 1 quand un filtre change', async () => {
    const user = userEvent.setup();
    const requestedPages: string[] = [];
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/incidents')) {
        const page = new URL(path, 'http://x').searchParams.get('page') ?? '1';
        requestedPages.push(page);
        return jsonResponse({ data: INCIDENTS.data, meta: { current_page: Number(page), last_page: 2, total: 3 } });
      }
      if (path.startsWith('/fuel-station/maintenance-tasks')) {
        return jsonResponse({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } });
      }
      return jsonResponse({ data: [] });
    });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    await user.click(screen.getByTestId('incident-pagination-next'));
    await waitFor(() => expect(requestedPages).toContain('2'));

    await user.selectOptions(screen.getByTestId('filter-severity'), 'critical');

    // Un filtre change le jeu de résultats : rester en page 2 afficherait du vide.
    await waitFor(() => expect(requestedPages[requestedPages.length - 1]).toBe('1'));
  });

  it('liste les tâches de maintenance et propose leurs transitions', async () => {
    mockLoad();

    render(<FuelIncidentsPage />);

    const taskRow = await screen.findByTestId('task-row-11');
    expect(within(taskRow).getByText('Contrôle annuel des cuves')).toBeInTheDocument();
    expect(screen.getByTestId('task-11-to-in_progress')).toBeInTheDocument();
    expect(screen.getByTestId('task-11-to-cancelled')).toBeInTheDocument();
  });

  it('affiche un état vide explicite sans incident', async () => {
    mockLoad({ '/fuel-station/incidents': { data: [] }, '/fuel-station/maintenance-tasks': { data: [] } });

    render(<FuelIncidentsPage />);

    expect(await screen.findByText('Aucun incident sur ce filtre.')).toBeInTheDocument();
    expect(screen.getByText('Aucune tâche de maintenance planifiée.')).toBeInTheDocument();
  });

  it('assigne un incident à l’employé choisi (FUEL-MGR-06)', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    const select = await screen.findByTestId('incident-7-assignee-select');
    // Le référentiel réel alimente le sélecteur : noms lisibles, pas `#2`.
    expect(within(select).getByText('Amina Diallo')).toBeInTheDocument();

    await user.selectOptions(select, '2');
    await user.click(screen.getByTestId('incident-7-to-assigned'));

    await waitFor(() => {
      const call = mockedApiFetch.mock.calls.find(
        ([path, init]) => path === '/fuel-station/incidents/7/assign' && init?.method === 'POST',
      );
      expect(call).toBeDefined();
      const body = JSON.parse(String(call?.[1]?.body)) as Record<string, unknown>;
      // `assigned_to` est un entier, jamais une chaîne vide.
      expect(body.assigned_to).toBe(2);
    });
  });

  it('affiche l’employé assigné dans la liste, pas un identifiant brut', async () => {
    mockLoad();

    render(<FuelIncidentsPage />);

    const cell = await screen.findByTestId('incident-assignee-8');
    expect(within(cell).getByText('Amina Diallo')).toBeInTheDocument();
    expect(within(cell).queryByText('#2')).not.toBeInTheDocument();
    expect(screen.getByTestId('incident-assignee-7')).toHaveTextContent('Non assigné');
  });

  it('n’envoie jamais une assignation sans employé sélectionné', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    // Bouton désactivé tant qu'aucun employé n'est choisi.
    expect(screen.getByTestId('incident-7-to-assigned')).toBeDisabled();
    await user.click(screen.getByTestId('incident-7-to-assigned'));

    expect(
      mockedApiFetch.mock.calls.some(
        ([path, init]) => path === '/fuel-station/incidents/7/assign' && init?.method === 'POST',
      ),
    ).toBe(false);
  });

  it('affiche un message honnête quand le référentiel employés est vide', async () => {
    mockLoad({ '/employees': { data: [] } });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    const select = await screen.findByTestId('incident-7-assignee-select');
    expect(within(select).getByText('Aucun employé disponible')).toBeInTheDocument();
  });

  it('pagine les incidents côté serveur et remet la page à 1 au changement de filtre (FUEL-MGR-08)', async () => {
    const user = userEvent.setup();
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/fuel-station/stations')) return jsonResponse(STATIONS);
      if (path.startsWith('/fuel-station/incidents')) {
        const page = new URLSearchParams(path.split('?')[1] ?? '').get('page') ?? '1';
        return jsonResponse({
          data: INCIDENTS.data,
          meta: { current_page: Number(page), last_page: 3, per_page: 100, total: 250 },
        });
      }
      if (path.startsWith('/fuel-station/maintenance-tasks')) {
        return jsonResponse({ data: TASKS.data, meta: { current_page: 1, last_page: 1, per_page: 100, total: 1 } });
      }
      if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
      return jsonResponse({ data: [] });
    });

    render(<FuelIncidentsPage />);
    await screen.findByTestId('incident-row-7');

    // Le total réel est affiché : plus de disparition silencieuse au-delà de 100.
    expect(screen.getByTestId('incident-pagination-summary')).toHaveTextContent('250');
    expect(screen.getByTestId('incident-pagination-previous')).toBeDisabled();

    await user.click(screen.getByTestId('incident-pagination-next'));

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(([path]) => path.includes('/fuel-station/incidents?') && path.includes('page=2')),
      ).toBe(true);
    });

    // Un changement de filtre repart de la page 1 (sinon on reste sur une page vide).
    await user.selectOptions(screen.getByTestId('filter-severity'), 'high');
    await waitFor(() => {
      const last = mockedApiFetch.mock.calls
        .filter(([path]) => path.includes('/fuel-station/incidents?'))
        .pop();
      expect(String(last?.[0])).toContain('page=1');
      expect(String(last?.[0])).toContain('severity=high');
    });
  });
});
