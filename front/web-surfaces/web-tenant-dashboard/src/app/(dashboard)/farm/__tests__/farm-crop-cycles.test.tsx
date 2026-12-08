import { render, screen, waitFor } from '@testing-library/react';
import FarmCropCyclesPage from '../crop-cycles/page';
import { apiFetch } from '@/lib/api-client';

/**
 * Farm OS — page cycles culturaux.
 *
 * Contrat verrouillé ici :
 *  - les champs lus sont ceux de `CropCycleController::payload`
 *    (`crop_code`, `crop_variety`, `planned_sowing_on`, `is_closed`) ;
 *  - `is_closed` vient du serveur, le web ne rejoue pas `CLOSED_STATUSES` ;
 *  - le rendement affiché préfère le réel au prévu, jamais l'inverse ;
 *  - un état vide affiche un message honnête, pas un tableau muet.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const CYCLES = [
  {
    id: 1,
    parcel_id: 10,
    crop_code: 'BLE',
    crop_variety: 'Tendre',
    season_label: '2026',
    status: 'growing',
    is_closed: false,
    planned_sowing_on: '2026-03-01',
    actual_sowing_on: '2026-03-03',
    planned_harvest_on: '2026-08-01',
    actual_harvest_on: null,
    expected_yield: { value: '1200', unit: 'kg' },
    actual_yield: null,
  },
  {
    id: 2,
    parcel_id: 11,
    crop_code: 'MAIS',
    crop_variety: null,
    season_label: '2026',
    status: 'harvested',
    is_closed: true,
    planned_sowing_on: '2026-04-01',
    actual_sowing_on: '2026-04-02',
    planned_harvest_on: '2026-09-01',
    actual_harvest_on: '2026-09-05',
    expected_yield: { value: '900', unit: 'kg' },
    actual_yield: { value: '950', unit: 'kg' },
  },
];

describe('Page cycles culturaux Farm OS', () => {
  beforeEach(() => {
    mockedApiFetch.mockReset();
  });

  it('affiche les cycles avec les champs réels du contrôleur', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/farm/crop-cycles')) {
        return jsonResponse({ data: CYCLES });
      }
      return jsonResponse({ data: [] });
    });

    render(<FarmCropCyclesPage />);

    await waitFor(() => expect(screen.getByTestId('farm-cycle-table')).toBeInTheDocument());

    expect(screen.getByText('BLE')).toBeInTheDocument();
    expect(screen.getByText('Tendre')).toBeInTheDocument();
    expect(screen.getByText('MAIS')).toBeInTheDocument();
  });

  it('compte les cycles ouverts et clos à partir de is_closed', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/farm/crop-cycles')) {
        return jsonResponse({ data: CYCLES });
      }
      return jsonResponse({ data: [] });
    });

    render(<FarmCropCyclesPage />);

    await waitFor(() => expect(screen.getByTestId('farm-cycles-open')).toBeInTheDocument());

    expect(screen.getByTestId('farm-cycles-open').textContent).toContain('1');
    expect(screen.getByTestId('farm-cycles-closed').textContent).toContain('1');
  });

  it('préfère le rendement réel au rendement prévu', async () => {
    mockedApiFetch.mockImplementation(async (path: string) => {
      if (path.startsWith('/farm/crop-cycles')) {
        return jsonResponse({ data: CYCLES });
      }
      return jsonResponse({ data: [] });
    });

    render(<FarmCropCyclesPage />);

    await waitFor(() => expect(screen.getByTestId('farm-cycle-table')).toBeInTheDocument());

    const table = screen.getByTestId('farm-cycle-table');
    // Le cycle clos porte un rendement réel (950) distinct du prévu (900).
    expect(table.textContent).toContain('950');
    // Le cycle ouvert n'a pas de réel : on retombe sur le prévu (1 200).
    // `formatQuantity` sépare les milliers par une espace insécable.
    expect(table.textContent?.replace(/\u202f|\u00a0/g, ' ')).toContain('1 200');
  });

  it('affiche un état vide honnête sans cycle', async () => {
    mockedApiFetch.mockImplementation(async () => jsonResponse({ data: [] }));

    render(<FarmCropCyclesPage />);

    // Sans cycle, la page ne rend pas de tableau : elle affiche le message vide.
    await waitFor(() =>
      expect(screen.getByText('Aucun cycle cultural enregistré.')).toBeInTheDocument(),
    );
  });
});
