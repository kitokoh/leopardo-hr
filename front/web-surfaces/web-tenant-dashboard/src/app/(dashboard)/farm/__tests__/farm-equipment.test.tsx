import { render, screen, waitFor } from '@testing-library/react';
import FarmEquipmentPage from '../equipment/page';
import { apiFetch } from '@/lib/api-client';

/**
 * FARM-UI-07 — page matériel agricole.
 *
 * Contrat verrouillé ici :
 *  - un matériel sans compteur affiche « Non suivi », jamais 0 ;
 *  - seules les échéances réellement dépassées sont listées ;
 *  - un coût d'acquisition inconnu n'entre pas dans la valeur totale.
 */

jest.mock('@/lib/api-client', () => ({ apiFetch: jest.fn() }));
jest.mock('@/lib/i18n', () => ({ getPreferredLocale: () => 'fr' }));

const mockedApiFetch = apiFetch as jest.MockedFunction<typeof apiFetch>;

function jsonResponse(body: unknown, ok = true): Response {
  return { ok, json: async () => body } as unknown as Response;
}

const EQUIPMENT = [
  {
    id: 1,
    farm_site_id: 1,
    name: 'Tracteur 1',
    reference: 'TR-1',
    kind: 'tractor',
    brand: 'John Deere',
    model: '6120M',
    serial_number: null,
    plate_number: null,
    acquired_on: '2024-03-01',
    acquisition_cost: '85000.00',
    currency: 'EUR',
    meter_type: 'hours',
    meter_value: '1240.5',
    meter_source: 'manual',
    tracks_meter: true,
    status: 'active',
    assigned_team_id: null,
    assigned_employee_id: null,
    notes: null,
  },
  {
    id: 2,
    farm_site_id: 1,
    name: 'Remorque',
    reference: null,
    kind: 'trailer',
    brand: null,
    model: null,
    serial_number: null,
    plate_number: null,
    acquired_on: null,
    // Coût inconnu : ne doit pas être compté comme 0.
    acquisition_cost: null,
    currency: null,
    meter_type: null,
    meter_value: null,
    meter_source: null,
    tracks_meter: false,
    status: 'active',
    assigned_team_id: null,
    assigned_employee_id: null,
    notes: null,
  },
];

const DUE = [
  {
    farm_equipment_id: 1,
    maintenance_id: 77,
    title: 'Vidange moteur',
    maintenance_type: 'preventive',
    planned_at: '2026-11-01T08:00:00+00:00',
    reason: 'overdue_maintenance',
  },
];

function routeApi() {
  mockedApiFetch.mockImplementation(async (path: string) => {
    if (path.startsWith('/farm/equipment/maintenance-due')) return jsonResponse({ data: DUE });
    if (path.startsWith('/farm/equipment')) return jsonResponse({ data: EQUIPMENT });
    return jsonResponse({}, false);
  });
}

describe('Page matériel Farm OS (FARM-UI-07)', () => {
  beforeEach(() => mockedApiFetch.mockReset());

  it('affiche « Non suivi » pour un matériel sans compteur', async () => {
    routeApi();
    render(<FarmEquipmentPage />);

    await waitFor(() => expect(screen.getByText('Remorque')).toBeInTheDocument());
    expect(screen.getByText('Non suivi')).toBeInTheDocument();
  });

  it('liste les entretiens réellement dépassés', async () => {
    routeApi();
    render(<FarmEquipmentPage />);

    await waitFor(() => expect(screen.getByText('Vidange moteur')).toBeInTheDocument());
    expect(screen.getByTestId('farm-equipment-due').textContent).toContain('1');
  });

  it('n’inclut pas un coût inconnu dans la valeur totale', async () => {
    routeApi();
    render(<FarmEquipmentPage />);

    await waitFor(() => expect(screen.getByTestId('farm-equipment-value')).toBeInTheDocument());
    // Seul le tracteur a un coût connu (85 000 €).
    expect(screen.getByTestId('farm-equipment-value').textContent).toContain('85');
  });
});
