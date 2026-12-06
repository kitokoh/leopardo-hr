import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import FuelTeamPage from '../page';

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

const SHIFTS = { data: [{ id: 5, name: 'Matin', start_time: '06:00:00', end_time: '14:00:00' }] };
const EMPLOYEES = {
  data: [
    { id: 1, first_name: 'Awa', last_name: 'Diallo' },
    { id: 2, first_name: 'Moussa', last_name: 'Traoré' },
  ],
};
const ASSIGNMENTS = {
  data: [
    {
      id: 100,
      shift_id: 5,
      employee_id: 1,
      assignment_date: '2026-12-04',
      status: 'assigned',
      employee: { id: 1, first_name: 'Awa', last_name: 'Diallo' },
    },
  ],
};

const PRESENCE = {
  data: {
    shift_id: 5,
    date: '2026-12-04',
    presence: [
      {
        employee_id: 1,
        assignment_id: 100,
        status: 'present',
        check_in: '06:02:00',
        check_out: null,
        hours_worked: 3.5,
        late_minutes: 0,
        outside_shift: false,
        employee: { id: 1, first_name: 'Awa', last_name: 'Diallo' },
      },
      {
        employee_id: 2,
        assignment_id: 101,
        status: 'late',
        check_in: '06:25:00',
        check_out: null,
        hours_worked: 3.1,
        late_minutes: 25,
        outside_shift: false,
        employee: { id: 2, first_name: 'Moussa', last_name: 'Traoré' },
      },
    ],
  },
};

function mockLoad(overrides: Record<string, unknown> = {}) {
  mockedApiFetch.mockImplementation(async (path: string) => {
    const key = Object.keys(overrides).find((candidate) => path.startsWith(candidate));
    if (key) {
      return jsonResponse(overrides[key]);
    }
    if (path.startsWith('/fuel-station/shifts/5/presence')) return jsonResponse(PRESENCE);
    if (path.startsWith('/fuel-station/shifts/5/assignments')) return jsonResponse(ASSIGNMENTS);
    if (path.startsWith('/fuel-station/shifts')) return jsonResponse(SHIFTS);
    if (path.startsWith('/employees')) return jsonResponse(EMPLOYEES);
    return jsonResponse({ data: [] });
  });
}

describe('Présence de l’équipe sur un shift (FUEL-MGR-05)', () => {
  it('invite à choisir un shift avant d’afficher la présence', async () => {
    mockLoad();

    render(<FuelTeamPage />);

    expect(await screen.findByTestId('team-presence')).toBeInTheDocument();
    expect(screen.getByText('Choisissez un shift pour voir qui est en poste.')).toBeInTheDocument();
  });

  it('affiche la présence réelle avec retards et heures travaillées', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelTeamPage />);
    await screen.findByText(/Matin/);

    await user.selectOptions(screen.getByTestId('team-shift'), '5');

    expect(await screen.findByTestId('presence-row-1')).toBeInTheDocument();
    expect(screen.getByTestId('presence-row-2')).toBeInTheDocument();
    // Les noms apparaissent aussi dans le sélecteur d'employé : on cible la ligne.
    expect(within(screen.getByTestId('presence-row-1')).getByText('Awa Diallo')).toBeInTheDocument();
    expect(within(screen.getByTestId('presence-row-2')).getByText('Moussa Traoré')).toBeInTheDocument();
    // Heures travaillées et retard affichés.
    expect(screen.getByText('3.50')).toBeInTheDocument();
    expect(screen.getByText(/Retard 25 min/)).toBeInTheDocument();
  });

  it('interroge l’endpoint de présence avec le shift et la date', async () => {
    const user = userEvent.setup();
    mockLoad();

    render(<FuelTeamPage />);
    await screen.findByText(/Matin/);

    await user.selectOptions(screen.getByTestId('team-shift'), '5');

    await waitFor(() => {
      expect(
        mockedApiFetch.mock.calls.some(([path]) =>
          String(path).startsWith('/fuel-station/shifts/5/presence?date='),
        ),
      ).toBe(true);
    });
  });

  it('affiche un état vide explicite quand personne n’est affecté', async () => {
    const user = userEvent.setup();
    mockLoad({
      '/fuel-station/shifts/5/presence': { data: { shift_id: 5, date: '2026-12-04', presence: [] } },
    });

    render(<FuelTeamPage />);
    await screen.findByText(/Matin/);

    await user.selectOptions(screen.getByTestId('team-shift'), '5');

    expect(
      await screen.findByText('Aucun employé affecté à ce shift pour cette date.'),
    ).toBeInTheDocument();
  });
});
