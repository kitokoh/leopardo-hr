import { render, screen, waitFor } from '@testing-library/react';
import FarmSettingsPage from '../settings/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-10 — page réglages de l'exploitation.
 *
 * Contrat verrouillé ici :
 *  - un outil non activé est affiché DÉSACTIVÉ (il disparaît de l'API) ;
 *  - les activités déclarées sont lues telles quelles ;
 *  - les référentiels sont affichés en lecture seule.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const SETTINGS = {
  solution: 'farm_os',
  activities: [
    { activity: 'cereal_crops', is_primary: true, declared_at: '2026-01-02T08:00:00+00:00', ended_at: null },
  ],
  capabilities: {
    enabled: ['parcels_crops', 'stocks_inputs'],
    decisions: { parcels_crops: true, stocks_inputs: true, livestock: false },
    available: ['parcels_crops', 'stocks_inputs', 'livestock'],
  },
  reference: {
    operation_types: ['sowing', 'harvest'],
    operation_statuses: ['planned', 'done'],
    area_units: ['ha', 'm2'],
  },
};

describe('Page réglages Farm OS (FARM-UI-10)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('affiche un outil non activé comme désactivé', async () => {
    mockedApiFetch.mockImplementation(async () => jsonResponse({ data: SETTINGS }));
    render(<FarmSettingsPage />);

    await waitFor(() => expect(screen.getByText('Élevage')).toBeInTheDocument());
    // `livestock` n'est pas dans `enabled` : il doit apparaître désactivé.
    expect(screen.getByText('Désactivé')).toBeInTheDocument();
    expect(screen.getAllByText('Activé').length).toBe(2);
  });

  it('affiche les activités déclarées avec leur date', async () => {
    mockedApiFetch.mockImplementation(async () => jsonResponse({ data: SETTINGS }));
    render(<FarmSettingsPage />);

    await waitFor(() => expect(screen.getByText('cereal_crops')).toBeInTheDocument());
    expect(screen.getByText('Oui')).toBeInTheDocument();
  });

  it('affiche les référentiels en lecture seule', async () => {
    mockedApiFetch.mockImplementation(async () => jsonResponse({ data: SETTINGS }));
    render(<FarmSettingsPage />);

    await waitFor(() => expect(screen.getByText('sowing, harvest')).toBeInTheDocument());
    expect(screen.getByText('ha, m2')).toBeInTheDocument();
  });
});
