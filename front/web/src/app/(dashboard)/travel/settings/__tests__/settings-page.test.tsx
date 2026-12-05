import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import TravelSettingsPage from '../page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true, status = 200): Response {
  return { ok, status, json: async () => body } as Response;
}

const offices = { data: [{ id: 3, name: 'Bureau Douala', address: 'Rue 12', contact_phone: '+237600' }] };
const policies = { data: [{ id: 1, hours_before_departure: 24, penalty_percent: 20, refundable: true }] };
const rates = { data: [{ id: 1, from_currency: 'EUR', to_currency: 'XAF', rate_minor: 655957 }] };
const token = {
  data: {
    id: 1,
    name: 'Public shop',
    active: true,
    token_prefix: 'tshop_ab…',
    last_used_at: null,
  },
};

function mockLoad() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path === '/travel/offices') return jsonResponse(offices);
    if (path === '/travel/cancellation-policies') return jsonResponse(policies);
    if (path === '/travel/currency-rates') return jsonResponse(rates);
    if (path === '/travel/public-shop-token') return jsonResponse(token);
    if (path === '/travel/public-shop-token/rotate') {
      return jsonResponse({ data: { id: 1, token: 'tshop_NEW_SECRET', active: true } });
    }
    return jsonResponse({ data: [] });
  });
}

describe('Travel settings (/travel/settings)', () => {
  beforeEach(() => {
    window.localStorage.setItem('preferred_locale', 'fr');
    mockedApiFetch.mockReset();
    jest.restoreAllMocks();
  });

  it('affiche les bureaux de vente', async () => {
    mockLoad();

    render(<TravelSettingsPage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });
  });

  it('affiche les politiques d’annulation', async () => {
    mockLoad();
    const user = userEvent.setup();

    render(<TravelSettingsPage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Politiques/ }));

    expect(screen.getByText('24 h')).toBeInTheDocument();
    expect(screen.getByText('20%')).toBeInTheDocument();
  });

  it('affiche les taux de change', async () => {
    mockLoad();
    const user = userEvent.setup();

    render(<TravelSettingsPage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Taux de change/ }));

    expect(screen.getByText('EUR → XAF')).toBeInTheDocument();
  });

  it('ne régénère PAS le jeton si l’utilisateur annule la confirmation', async () => {
    mockLoad();
    jest.spyOn(window, 'confirm').mockReturnValue(false);
    const user = userEvent.setup();

    render(<TravelSettingsPage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Boutique publique/ }));
    await user.click(screen.getByRole('button', { name: 'Régénérer le jeton' }));

    expect(window.confirm).toHaveBeenCalled();
    expect(mockedApiFetch).not.toHaveBeenCalledWith('/travel/public-shop-token/rotate', expect.anything());
  });

  it('affiche le nouveau jeton une seule fois après rotation confirmée', async () => {
    mockLoad();
    jest.spyOn(window, 'confirm').mockReturnValue(true);
    const user = userEvent.setup();

    render(<TravelSettingsPage />);

    await waitFor(() => {
      expect(screen.getByText('Bureau Douala')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Boutique publique/ }));
    await user.click(screen.getByRole('button', { name: 'Régénérer le jeton' }));

    await waitFor(() => {
      expect(screen.getByText('tshop_NEW_SECRET')).toBeInTheDocument();
    });
  });
});
