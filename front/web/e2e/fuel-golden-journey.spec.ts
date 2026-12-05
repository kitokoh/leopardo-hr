import { expect, test, type Page } from '@playwright/test';
import { setSessionCookie } from './session-helpers';

/**
 * FUEL-MGR-09 (#10255) — Golden journey GJ-06 « Pilote FuelStation —
 * station → vente » sur le portail web.
 *
 * `dev-hub/tools/golden-journeys.json` déclare GJ-06 et
 * `dev-hub/tools/pilot-gates.json` en fait une gate bloquante du go/no-go
 * pilote. `DEP_BC15_FUEL_MATURITY.md` (D12) le marquait ⏳ « à couvrir avec
 * l'UI manager » : aucun spec ne couvrait le parcours côté portail.
 *
 * Stratégie : mocks API (`page.route`) — aucun backend requis, déterministe en
 * CI, même approche que `restaurant-stock.spec.ts`. Le contrat mocké suit le
 * backend BC-15 réel (montants en mineur, `meta` de pagination, `delta_minor`
 * sur les intervalles de compteur).
 *
 * Parcours couvert, dans l'ordre du journey :
 *   1. `/fuel`            — cockpit : CA du jour et compteurs
 *   2. `/fuel/stations`   — la station existe et est listée
 *   3. `/fuel/pump`       — station → pompe → compteur
 *   4. relevé de compteur saisi → POST .../readings
 *   5. `/fuel/sales`      — la vente par pompe apparaît
 *   6. `/fuel/reports`    — l'écart de compteur est expliqué
 */

const baseUser = {
  id: 404,
  first_name: 'Aminata',
  last_name: 'Sow',
  email: 'manager@fuel.test.sn',
  role: 'manager',
  manager_role: 'manager',
  language: 'fr',
  is_rtl: false,
  capabilities: {
    can_view_dashboard: true,
    // `client-features.ts` (entrée `fuel`) gate sur ces clés exactes :
    // capabilityKeys ['fuel_station','fuel','can_view_fuel'] et
    // featureKeys ['fuel_station','fuel']. Une clé inventée (`fuelstation`)
    // laissait la page sur « Module non inclus ».
    fuel_station: true,
    fuel: true,
    can_view_fuel: true,
  },
  company: {
    id: 'company-fuel-1',
    name: 'Stations Sahel SARL',
    language: 'fr',
    timezone: 'Africa/Dakar',
    currency: 'XOF',
    features: { fuel_station: true, fuel: true },
    metadata: { onboarding_completed: true },
  },
};

const STATION = {
  id: 1,
  code: 'ST-DKR-01',
  name: 'Station Autoroute Dakar',
  address: 'KM 12, Autoroute',
  phone: null,
  timezone: 'Africa/Dakar',
  currency: 'XOF',
  status: 'active',
};

const EQUIPMENT = [
  { kind: 'pump', id: 10, station_id: 1, code: 'P-1', status: 'active' },
  { kind: 'meter', id: 20, station_id: 1, code: 'M-1', status: 'active' },
];

const SHIFT_ASSIGNMENT = {
  id: 5,
  shift_id: 42,
  shift: { id: 42, name: 'Matin', start_time: '06:00', end_time: '14:00' },
};

/** Vente par pompe issue du relevé : 1 250,50 l à 615 XOF/l. */
const SALE = {
  id: 900,
  station_id: 1,
  product: 'Gasoil',
  quantity: 1250.5,
  total: 769057.5,
  sale_time: '2026-12-05T09:15:00+00:00',
};

const DAILY_SALES = {
  station_id: 1,
  date: '2026-12-05',
  sales_count: 1,
  total_amount: 769057.5,
  total_quantity: 1250.5,
  average_basket: 769057.5,
  // `top_products` est une map produit → agrégats (contrat `FuelDailySales`).
  top_products: { Gasoil: { quantity: 1250.5, amount: 769057.5, sales: 1 } },
  generated_at: '2026-12-05T09:20:00+00:00',
};

/** Écart de compteur : le relevé dépasse la somme des ventes de 25 l. */
const ANOMALY = {
  id: 3,
  meter_id: 20,
  calculation_status: 'variance_detected',
  delta_minor: 2500,
  calculated_at: '2026-12-05T09:20:00+00:00',
};

function page1<T>(data: T[], total = data.length) {
  return { data, meta: { current_page: 1, last_page: 1, per_page: 25, total } };
}

/**
 * Monte le backend BC-15 mocké.
 *
 * Le catch-all répond `{ data: [] }` : une route non prévue ne casse pas le
 * parcours, elle rend simplement une liste vide — jamais une erreur réseau qui
 * ferait passer le test pour un succès trompeur.
 */
async function mockFuelBackend(page: Page) {
  const readings: Record<string, unknown>[] = [];

  await page.route('**/api/v1/fuel-station/**', async (route) => {
    const url = new URL(route.request().url());
    const path = url.pathname.replace('/api/v1/fuel-station', '');
    const method = route.request().method();

    const json = (body: unknown, status = 200) =>
      route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(body) });

    // Relevé de compteur — le geste central du journey.
    if (method === 'POST' && /\/stations\/\d+\/pumps\/\d+\/meters\/\d+\/readings$/.test(path)) {
      readings.push(JSON.parse(route.request().postData() ?? '{}') as Record<string, unknown>);
      return json({ data: { id: 99 } }, 201);
    }

    // Intervalles de compteur : c'est ici que l'écart est calculé.
    if (/\/stations\/\d+\/pumps\/\d+\/meters\/\d+\/intervals$/.test(path)) {
      return json({ data: [{ delta_minor: 2500 }] });
    }

    if (path === '/stations') return json(page1([STATION]));
    if (path === '/equipment') return json(page1(EQUIPMENT));
    if (path === '/me/shifts') return json(page1([SHIFT_ASSIGNMENT]));
    if (path === '/shifts') return json(page1([{ id: 42, name: 'Matin' }]));
    if (path === '/stocks') return json({ data: [] });
    if (path === '/cash-sessions') return json(page1([]));
    if (path === '/sales') return json(page1([SALE]));
    if (path === '/alerts') return json(page1([]));
    if (path === '/incidents') return json(page1([]));
    if (path === '/maintenance-tasks') return json(page1([]));
    if (path === '/notifications/preferences') return json({ data: [] });
    if (path === '/reports/daily-sales') return json({ data: DAILY_SALES });
    if (path === '/reports/anomalies') return json(page1([ANOMALY]));
    if (path === '/reports/station-comparison') {
      return json(
        page1([
          {
            station_id: 1,
            station_name: STATION.name,
            sale_count: 1,
            amount_total: 769057.5,
            quantity_total: 1250.5,
          },
        ]),
      );
    }

    return json({ data: [] });
  });

  await page.route('**/api/v1/employees**', (route) =>
    route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify(page1([{ id: 1, first_name: 'Moussa', last_name: 'Diallo' }])),
    }),
  );

  return { readings };
}

async function openAsManager(page: Page) {
  await page.addInitScript((user) => {
    window.localStorage.setItem('auth_token', 'fuel-e2e-token');
    window.localStorage.setItem('auth_user', JSON.stringify(user));
    window.localStorage.setItem('preferred_locale', 'fr');
  }, baseUser);
  await page.route('**/api/v1/auth/me', (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: baseUser }) }),
  );
  await setSessionCookie(page);
}

test.describe('GJ-06 — Pilote FuelStation : station → vente', () => {
  test('déroule le parcours complet du responsable, du cockpit à l’écart expliqué', async ({ page }) => {
    await openAsManager(page);
    const { readings } = await mockFuelBackend(page);

    // ── 1. Cockpit : le chiffre du jour et les compteurs sont réels ──────────
    await page.goto('/fuel');
    await expect(page.getByTestId('fuel-cockpit')).toBeVisible();
    await expect(page.getByTestId('fuel-kpi-sales')).toContainText('769');
    await expect(page.getByTestId('fuel-kpi-stations')).toContainText('1');

    // ── 2. La station existe et est listée ──────────────────────────────────
    await page.goto('/fuel/stations');
    await expect(page.getByTestId('station-row-1')).toBeVisible();
    await expect(page.getByTestId('station-row-1')).toContainText('ST-DKR-01');
    await expect(page.getByTestId('station-row-1')).toContainText('Station Autoroute Dakar');

    // ── 3. Station → pompe → compteur ───────────────────────────────────────
    await page.goto('/fuel/pump');
    await expect(page.getByText(/Shift : Matin/)).toBeVisible();
    await page.getByRole('button', { name: /Station Autoroute Dakar/ }).click();
    await page.getByRole('button', { name: /^P-1$/ }).click();
    await page.getByRole('button', { name: /^M-1$/ }).click();
    await expect(page.getByText('Relevé du compteur')).toBeVisible();

    // ── 4. Relevé saisi → POST .../readings avec la bonne charge ────────────
    await page.getByLabel('Relevé du compteur').fill('1250.5');
    await page.getByRole('button', { name: /Enregistrer le relevé/ }).click();

    await expect(page.getByText(/Relevé enregistré/)).toBeVisible();
    // L'écart calculé par le serveur est affiché, pas inventé côté client.
    await expect(page.getByText(/Delta : 25\.00 l/)).toBeVisible();

    expect(readings).toHaveLength(1);
    expect(readings[0].reading_value_minor).toBe(125050);
    expect(readings[0].reading_unit).toBe('l');
    expect(readings[0].shift_id).toBe(42);
    expect(String(readings[0].idempotency_key)).toMatch(/^[A-Za-z0-9\-_.]{8,191}$/);

    // ── 5. La vente par pompe apparaît, montant et volume cohérents ─────────
    await page.goto('/fuel/sales');
    const saleRow = page.getByTestId('sale-row-900');
    await expect(saleRow).toBeVisible();
    await expect(saleRow).toContainText('Gasoil');
    await expect(saleRow).toContainText('1250.5');
    await expect(saleRow).toContainText('769057.5');

    // ── 6. L'écart de compteur est expliqué dans les rapports ───────────────
    await page.goto('/fuel/reports');
    await expect(page.getByTestId('report-total-amount')).toContainText('769');
    await expect(page.getByTestId('report-total-quantity')).toContainText('1,250.5');
    const anomalyRow = page.getByTestId('anomaly-row-3');
    await expect(anomalyRow).toBeVisible();
    await expect(anomalyRow).toContainText('variance_detected');
    await expect(anomalyRow).toContainText('25');
  });

  test('le cockpit mène à la surface d’action de chaque compteur', async ({ page }) => {
    await openAsManager(page);
    await mockFuelBackend(page);

    await page.goto('/fuel');
    await expect(page.getByTestId('fuel-cockpit')).toBeVisible();

    // Chaque KPI est un lien : un compteur qui ne mène nulle part est un cul-de-sac.
    await page.getByTestId('fuel-kpi-incidents').click();
    await expect(page).toHaveURL(/\/fuel\/incidents$/);
  });

  test('l’assignation d’un incident envoie un assigned_to entier', async ({ page }) => {
    await openAsManager(page);
    await mockFuelBackend(page);

    // Un incident ouvert, pour que la cible `assigned` soit proposée.
    await page.route('**/api/v1/fuel-station/incidents**', (route) =>
      route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify(
          page1([
            {
              id: 7,
              station_id: 1,
              equipment_type: 'pump',
              equipment_id: 10,
              severity: 'high',
              status: 'reported',
              title: 'Pompe P-1 bloquée',
              assigned_to: null,
              occurred_at: '2026-12-05T08:00:00+00:00',
            },
          ]),
        ),
      }),
    );

    const captured: { body: Record<string, unknown> | null } = { body: null };
    await page.route('**/api/v1/fuel-station/incidents/7/assign', async (route) => {
      captured.body = JSON.parse(route.request().postData() ?? '{}') as Record<string, unknown>;
      await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: { id: 7 } }) });
    });

    await page.goto('/fuel/incidents');
    await expect(page.getByTestId('incident-row-7')).toBeVisible();
    await expect(page.getByTestId('incident-7-assignee')).toContainText('Non assigné');

    await page.getByTestId('incident-7-to-assigned').click();
    await page.getByTestId('assign-employee').selectOption('1');
    await page.getByTestId('assign-submit').click();

    await expect.poll(() => captured.body).not.toBeNull();
    expect(captured.body).toEqual({ assigned_to: 1 });
  });

  test('les préférences de notification s’enregistrent via le PUT', async ({ page }) => {
    await openAsManager(page);
    await mockFuelBackend(page);

    // Un conteneur mutable : TypeScript ne voit pas l'affectation faite dans
    // la closure de `page.route` et réduirait une simple `let` à `null`.
    const captured: { body: { preferences?: { event_type: string; channel: string; enabled: boolean }[] } | null } = {
      body: null,
    };
    await page.route('**/api/v1/fuel-station/notifications/preferences', async (route) => {
      if (route.request().method() === 'PUT') {
        captured.body = JSON.parse(route.request().postData() ?? '{}') as typeof captured.body;
        await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) });
        return;
      }
      await route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) });
    });

    await page.goto('/fuel/alerts');
    await expect(page.getByTestId('preference-row-incident')).toBeVisible();

    await page.getByTestId('pref-incident-email').check();
    await page.getByTestId('preferences-save').click();

    await expect(page.getByText('Préférences enregistrées.')).toBeVisible();
    await expect.poll(() => captured.body).not.toBeNull();
    // Matrice complète 5 × 3, valeurs dans les listes du domaine.
    expect(captured.body?.preferences).toHaveLength(15);
    expect(
      captured.body?.preferences?.find((p) => p.event_type === 'incident' && p.channel === 'email')?.enabled,
    ).toBe(true);
  });
});
