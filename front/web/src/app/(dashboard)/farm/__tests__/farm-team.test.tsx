import { render, screen, waitFor } from '@testing-library/react';
import FarmTeamPage from '../team/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-04 (#10259) — page équipe & outils.
 *
 * Contrat verrouillé ici :
 *  - seuls les outils réellement activés sont listés ;
 *  - aucun faux lien de téléchargement mobile : `mobile_available: false` est
 *    respecté et expliqué ;
 *  - les rôles affichés sont ceux du registre serveur.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
// Locale fixée : jsdom n'a pas de préférence stockée et retomberait sur l'anglais.
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const CATALOGUE = {
  tools: [
    { code: 'livestock', label_key: 'farm.tool.livestock', platforms: ['web'], access: 'read', mobile_available: true },
    { code: 'stocks_inputs', label_key: 'farm.tool.stocks', platforms: ['web'], access: 'read', mobile_available: false },
  ],
  mobile_app: { available: false, reason: 'not_published' },
  roles: { owner: ['livestock', 'stocks_inputs'], farm_worker: ['livestock'] },
};

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/apps/catalogue')) return jsonResponse({ data: CATALOGUE });
    if (path.includes('/farm/apps/roles/')) {
      const role = decodeURIComponent(path.split('/roles/')[1].split('/tools')[0]);
      return jsonResponse({ data: { role, tools: CATALOGUE.roles[role as keyof typeof CATALOGUE.roles] ?? [] } });
    }
    return jsonResponse({}, false);
  });
}

describe('Page équipe & outils Farm OS (#10259)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('liste les outils activés avec leur libellé traduit', async () => {
    routeApi();
    render(<FarmTeamPage />);

    await waitFor(() => expect(screen.getByTestId('farm-team-tools')).toBeInTheDocument());
    expect(screen.getAllByText('Élevage').length).toBeGreaterThan(0);
    expect(screen.getAllByText('Stocks & intrants').length).toBeGreaterThan(0);
  });

  it('respecte mobile_available: false sans afficher de faux lien', async () => {
    routeApi();
    render(<FarmTeamPage />);

    await waitFor(() => expect(screen.getByTestId('farm-team-mobile')).toBeInTheDocument());
    expect(screen.getByText(/pas encore publiée/)).toBeInTheDocument();
    expect(screen.queryByRole('link', { name: /télécharger/i })).not.toBeInTheDocument();
  });

  it('affiche les rôles du registre serveur', async () => {
    routeApi();
    render(<FarmTeamPage />);

    await waitFor(() => expect(screen.getByTestId('farm-team-roles')).toBeInTheDocument());
    expect(screen.getByText('Propriétaire / responsable')).toBeInTheDocument();
    expect(screen.getByText('Ouvrier agricole')).toBeInTheDocument();
  });

  it('affiche un message honnête quand le catalogue est indisponible', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse({}, false));
    render(<FarmTeamPage />);

    await waitFor(() => expect(screen.getByRole('alert')).toHaveTextContent(/indisponible/i));
  });
});
