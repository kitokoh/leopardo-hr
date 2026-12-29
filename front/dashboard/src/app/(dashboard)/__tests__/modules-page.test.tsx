import { SELF_ACTIVATABLE_MODULE_KEYS } from '@/lib/client-features';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import ModulesPage from '../modules/page';

/**
 * #7908 — Garde de la page « Modules » (/modules), qui reprend le contenu de
 * l'ex-panneau « Modules & plan » de la topbar :
 *  1. statut des modules de plateforme (Trial / Présent / Lock) ;
 *  2. auto-activation d'un outil horizontal (#7322 : POST
 *     /company/modules/{key}/activate puis rechargement de /auth/me) via les
 *     boutons `activate-module-<key>` conservés ;
 *  3. les verticales non activées renvoient vers /contact?topic=upgrade.
 */

jest.mock('next/navigation', () => ({
  useRouter: () => ({
    push: jest.fn(),
    replace: jest.fn(),
    prefetch: jest.fn(),
    back: jest.fn(),
    reload: jest.fn(),
  }),
  usePathname: () => '/modules',
  useSearchParams: () => new URLSearchParams(),
}));

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/client-analytics', () => ({ trackClientEvent: jest.fn() }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

const managerUser = {
  id: 101,
  first_name: 'Fatima',
  last_name: 'Meziane',
  email: 'fatima.meziane@techcorp-algerie.dz',
  role: 'manager',
  manager_role: 'principal',
  language: 'fr',
  is_rtl: false,
  capabilities: {
    can_view_dashboard: true,
    employees: true,
    attendance: true,
    absences: true,
  },
  company: {
    id: 'company-1',
    name: 'TechCorp Algerie SARL',
    status: 'active',
    language: 'fr',
    metadata: { onboarding_completed: true },
  },
};

beforeEach(() => {
  jest.clearAllMocks();
  window.localStorage.clear();
  window.localStorage.setItem('preferred_locale', 'fr');
  window.localStorage.setItem('auth_user', JSON.stringify(managerUser));

  mockedApiFetch.mockImplementation(async (endpoint: string) => {
    if (endpoint === '/auth/me') {
      return { ok: true, status: 200, json: async () => ({ data: managerUser }) } as Response;
    }

    return {
      ok: true,
      status: 200,
      json: async () => ({ data: {} }),
    } as Response;
  });
});

describe('Page /modules (#7908, ex-panneau « Modules & plan »)', () => {
  it.each(SELF_ACTIVATABLE_MODULE_KEYS)('confirme le passage de %s de verrouillé à accessible', async (key) => {
    const account = (enabled: boolean) => ({
      ...managerUser, capabilities: { can_view_dashboard: true },
      company: { ...managerUser.company, modules: { [key]: enabled } },
    });
    localStorage.setItem('auth_user', JSON.stringify(account(false)));
    mockedApiFetch.mockResolvedValueOnce({ ok: true } as Response)
      .mockResolvedValueOnce({ ok: true, json: async () => ({ data: account(true) }) } as Response);
    render(<ModulesPage />);
    const button = await screen.findByTestId('activate-module-' + key);
    await userEvent.click(button);
    await waitFor(() => expect(button).not.toBeInTheDocument());
    expect(mockedApiFetch).toHaveBeenCalledWith('/company/modules/' + key + '/activate', { method: 'POST' });
    expect(JSON.parse(localStorage.getItem('auth_user')!).company.modules[key]).toBe(true);
  });

  it('affiche le statut des modules de plateforme', async () => {
    render(<ModulesPage />);

    const page = await screen.findByTestId('modules-page');
    expect(page).toBeInTheDocument();

    // Titre et sections localisés (fr).
    expect(screen.getByRole('heading', { name: 'Modules & plan' })).toBeInTheDocument();
    const platform = screen.getByTestId('modules-platform-section');
    expect(platform).toHaveTextContent('Facturation');
    expect(platform).toHaveTextContent('Intégrations');
  });

  it('active un outil horizontal via activate-module-<key> (#7322)', async () => {
    localStorage.setItem('auth_user', JSON.stringify({
      ...managerUser, company: { ...managerUser.company, modules: { crm: false, training: false } },
    }));
    render(<ModulesPage />);
    await screen.findByTestId('modules-page');

    // `crm` est self-activable et non activé pour ce manager : bouton monté.
    const updated = jest.fn();
    window.addEventListener('leopardo:module-access-updated', updated, { once: true });
    mockedApiFetch.mockResolvedValueOnce({ ok: true } as Response).mockResolvedValueOnce({
      ok: true,
      json: async () => ({ data: {
        ...managerUser,
        company: { ...managerUser.company, modules: { crm: true, training: true } },
      } }),
    } as Response);
    const activate = screen.getByTestId('activate-module-crm');
    await userEvent.click(activate);

    await waitFor(() => expect(mockedApiFetch).toHaveBeenCalledWith(
      '/company/modules/crm/activate',
      { method: 'POST' },
    ));
    // La surface d'activation est rechargée sans reconnexion.
    await waitFor(() => expect(mockedApiFetch).toHaveBeenCalledWith('/auth/me'));
    await waitFor(() => expect(activate).not.toBeInTheDocument());
    expect(updated).toHaveBeenCalledTimes(1);
    expect(JSON.parse(localStorage.getItem('auth_user')!).company.modules).toEqual({ crm: true, training: false });
  });

  it.each([
    ['indisponible', false, managerUser],
    ['vide', true, null],
    ['inchangée', true, managerUser],
    ['autre entreprise', true, { ...managerUser, company: { id: 'other', modules: { crm: true } } }],
    ['autre compte', true, { ...managerUser, id: 102, capabilities: { crm: true } }],
  ] as const)('signale une session %s sans remplacer les droits', async (_, ok, data) => {
    mockedApiFetch.mockResolvedValueOnce({ ok: true } as Response)
      .mockResolvedValueOnce({ ok, json: async () => ({ data }) } as Response);
    render(<ModulesPage />);
    await userEvent.click(await screen.findByTestId('activate-module-crm'));
    expect(await screen.findByRole('alert')).toHaveTextContent('Activation non confirmée');
    expect(screen.getByTestId('activate-module-crm')).toBeEnabled();
    expect(JSON.parse(localStorage.getItem('auth_user')!)).toEqual(managerUser);
  });

  it.each(['comptable', 'superviseur', null])('masque les activations interdites au profil %s', async (manager_role) => {
    localStorage.setItem('auth_user', JSON.stringify({ ...managerUser, manager_role }));
    render(<ModulesPage />);
    await screen.findByTestId('modules-page');
    expect(screen.queryAllByTestId(/^activate-module-/)).toHaveLength(0);
  });

  it('écarte les outils d’équipe du profil solo', async () => {
    localStorage.setItem('auth_user', JSON.stringify({
      ...managerUser, company: { ...managerUser.company, type: 'solo' },
    }));
    render(<ModulesPage />);
    expect(await screen.findByTestId('activate-module-crm')).toBeEnabled();
    for (const key of ['employees', 'contracts', 'training']) {
      expect(screen.queryByTestId('activate-module-' + key)).toBeNull();
    }
  });

  it('renvoie les verticales non activées vers /contact?topic=upgrade', async () => {
    render(<ModulesPage />);
    await screen.findByTestId('modules-page');

    const discover = screen.getByTestId('modules-discover-section');
    const upgradeLinks = discover.querySelectorAll('a[href="/contact?topic=upgrade"]');
    expect(upgradeLinks.length).toBeGreaterThan(0);
  });

  it('affiche une erreur localisée quand l’activation échoue', async () => {
    mockedApiFetch.mockImplementation(async (endpoint: string) => {
      if (endpoint.startsWith('/company/modules/')) {
        return { ok: false, status: 422, json: async () => ({}) } as Response;
      }
      return { ok: true, status: 200, json: async () => ({ data: {} }) } as Response;
    });

    render(<ModulesPage />);
    await screen.findByTestId('modules-page');

    await userEvent.click(screen.getByTestId('activate-module-crm'));

    expect(await screen.findByRole('alert')).toHaveTextContent("L'activation a échoué. Réessayez.");
  });
});
