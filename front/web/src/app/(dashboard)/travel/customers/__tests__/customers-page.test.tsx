import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { apiFetch } from '@/lib/api-client';
import TravelCustomersPage from '../page';

jest.mock('@/lib/api-client', () => ({
  apiFetch: jest.fn(),
}));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true, status = 200): Response {
  return { ok, status, json: async () => body } as Response;
}

const customers = {
  data: {
    search: null,
    contacts: [
      {
        id: 1,
        name: 'Awa Ndiaye',
        email: 'awa@example.com',
        phone: '+237600000000',
        consents: { email: true, sms: false, whatsapp: true },
        bookings_count: 3,
        passengers_count: 5,
        revenue_minor: 90000,
      },
    ],
    contacts_total: 1,
    corporate_accounts: [
      {
        id: 7,
        name: 'ACME Voyages',
        contact_email: 'rh@acme.test',
        credit_limit_minor: 500000,
        currency: 'XAF',
        is_active: true,
      },
    ],
    loyalty_accounts: [
      { id: 9, contact_identifier: 'awa@example.com', points_balance: 120, opt_in: true },
    ],
  },
};

describe('Travel customers (/travel/customers)', () => {
  beforeEach(() => {
    window.localStorage.setItem('preferred_locale', 'fr');
    mockedApiFetch.mockReset();
  });

  it('affiche les voyageurs et leurs consentements', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(customers));

    render(<TravelCustomersPage />);

    await waitFor(() => {
      expect(screen.getByText('Awa Ndiaye')).toBeInTheDocument();
    });

    expect(screen.getByText('awa@example.com')).toBeInTheDocument();
    expect(screen.getByText('SMS')).toBeInTheDocument();
  });

  it('bascule vers l’onglet entreprises', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(customers));
    const user = userEvent.setup();

    render(<TravelCustomersPage />);

    await waitFor(() => {
      expect(screen.getByText('Awa Ndiaye')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Entreprises/ }));

    expect(screen.getByText('ACME Voyages')).toBeInTheDocument();
  });

  it('bascule vers l’onglet fidélité', async () => {
    mockedApiFetch.mockResolvedValue(jsonResponse(customers));
    const user = userEvent.setup();

    render(<TravelCustomersPage />);

    await waitFor(() => {
      expect(screen.getByText('Awa Ndiaye')).toBeInTheDocument();
    });

    await user.click(screen.getByRole('tab', { name: /Fidélité/ }));

    expect(screen.getByText('120')).toBeInTheDocument();
  });

  it('affiche un état vide quand la recherche ne renvoie rien', async () => {
    mockedApiFetch.mockResolvedValue(
      jsonResponse({
        data: {
          search: 'zzz',
          contacts: [],
          contacts_total: 0,
          corporate_accounts: [],
          loyalty_accounts: [],
        },
      }),
    );

    render(<TravelCustomersPage />);

    await waitFor(() => {
      expect(
        screen.getByText('Aucun voyageur ne correspond à la recherche.'),
      ).toBeInTheDocument();
    });
  });
});
