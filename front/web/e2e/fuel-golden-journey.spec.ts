import { expect, test, type Page } from '@playwright/test';
import { setSessionCookie } from './session-helpers';

/**
 * FUEL-MGR-09 (#10255) — Golden journey GJ-06 « Pilote FuelStation —
 * station → vente » sur l'UI manager réelle.
 *
 * `dev-hub/tools/golden-journeys.json` déclare GJ-06 et
 * `dev-hub/tools/pilot-gates.json` en fait une gate bloquante du go/no-go
 * pilote ; `docs/architecture/maturity/DEP_BC15_FUEL_MATURITY.md` (D12) le
 * marquait ⏳ faute de spec Playwright côté portail web.
 *
 * Stratégie identique à `restaurant-stock.spec.ts` : API mockée par
 * `page.route`, aucun backend requis, déterministe en CI. Chaque étape asserte
 * un contenu réel rendu par la page — jamais un simple statut HTTP.
 *
 * Parcours couvert (6 étapes de l'issue) :
 *   1. /fuel            — cockpit : CA du jour + compteurs
 *   2. /fuel/stations   — la station existe et est listée
 *   3. /fuel/pump       — la pompe et son compteur sont visibles
 *   4. relevé de compteur saisi → POST .../readings avec la bonne charge
 *   5. /fuel/sales      — la vente par pompe apparaît (montant + volume)
 *   6. /fuel/reports    — l'écart de compteur est expliqué (anomalie listée)
 */

const baseUser = {
  id: 301,
  first_name: 'Manager',
  last_name: 'Fuel',
  email: 'fuel@leopardo.test',
  role: 'manager',
  manager_role: 'manager',
  language: 'fr',
  is_rtl: false,
  capabilities: {
    can_view_dashboard: true,
    fuel_station: true,
    fuel: true,
    can_view_fuel: true,
  },
  company: {
    id: 'company-fuel-1',
    name: 'Station Pilote SARL',
    language: 'fr',
    timezone: 'Africa/Douala',
    currency: 'XAF',
    features: { fuel_station: true, fuel: true },
    metadata: { onboarding_completed: true },
  },
};

const STATION = { id: 1, code: 'ST-01', name: 'Station Pilote Akwa', status: 'active', currency: 'XAF' };

const EQUIPMENT = [
  { kind: 'pump', id: 10, station_id: 1, code: 'PMP-01', status: 'active' },
  { kind: 'meter', id: 20, station_id: 1, code: 'MTR-01', status: 'active' },
];

const DAILY_SALES = {
  station_id: 1,
  date: '2026-12-05',
  sales_count: 12,
  total_amount: 450000,
  total_quantity: 300,
  average_basket: 37500,
  top_products: { 'Super 95': { quantity: 300, amount: 450000, sales: 12 } },
  generated_at: '2026-12-05T18:00:00+00:00',
};

const SALES = {
  data: [
    {
      id: 501,
      station_id: 1,
      product: 'Super 95',
      quantity: 25,
      total: 37500,
      sale_time: '2026-12-05T17:40:00+00:00',
    },
  ],
  meta: { current_page: 1, last_page: 1, per_page: 100, total: 1 },
};

const ANOMALIES = {
  data: [
    {
      id: 77,
      meter_id: 20,
      calculation_status: 'explained',
      delta_minor: 1500,
      calculated_at: '2026-12-05T17:45:00+00:00',
    },
  ],
  meta: { current_page: 1, last_page: 1, per_page: 100, total: 1 },
};

/** Charge utile du POST de relevé, capturée pour l'assertion de l'étape 4. */
type ReadingCapture = { url: string; body: Record<string, unknown> | null };

async function mockFuel(page: Page, capture: ReadingCapture) {
  // Catch-all : tout appel fuel non mocké répond 200 { data: [] }.
  await page.route('**/api/v1/fuel-station/**', (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route('**/api/v1/auth/me', (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: baseUser }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/stations\?per_page=\d+$/, (route) =>
    route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [STATION], meta: { current_page: 1, last_page: 1, per_page: 200, total: 1 } }),
    }),
  );

  await page.route(/\/api\/v1\/fuel-station\/equipment\?per_page=\d+$/, (route) =>
    route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: EQUIPMENT, meta: { current_page: 1, last_page: 1, per_page: 500, total: 2 } }),
    }),
  );

  await page.route(/\/api\/v1\/fuel-station\/me\/shifts.*/, (route) =>
    route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({
        data: [{ id: 1, shift_id: 9, shift: { id: 9, name: 'Matin' } }],
      }),
    }),
  );

  await page.route(/\/api\/v1\/fuel-station\/reports\/daily-sales.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: DAILY_SALES }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/reports\/anomalies.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(ANOMALIES) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/reports\/station-comparison.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/sales\?.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(SALES) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/cash-sessions\?.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/stocks$/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/incidents\?.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/alerts\?.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  await page.route(/\/api\/v1\/fuel-station\/shifts\?.*/, (route) =>
    route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ data: [] }) }),
  );

  // Étape 4 : le relevé de compteur. On capture la charge utile réelle.
  await page.route(/\/api\/v1\/fuel-station\/stations\/\d+\/pumps\/\d+\/meters\/\d+\/readings$/, async (route) => {
    capture.url = route.request().url();
    try {
      capture.body = route.request().postDataJSON() as Record<string, unknown>;
    } catch {
      capture.body = null;
    }
    await route.fulfill({
      status: 201,
      contentType: 'application/json',
      body: JSON.stringify({ data: { id: 900, reading_value_minor: 125000 } }),
    });
  });

  // Après le relevé, la page recharge l'intervalle (delta).
  await page.route(/\/api\/v1\/fuel-station\/stations\/\d+\/pumps\/\d+\/meters\/\d+\/intervals.*/, (route) =>
    route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [{ delta_minor: 2500 }] }),
    }),
  );
}

async function openAsManager(page: Page) {
  await page.addInitScript((user) => {
    window.localStorage.setItem('auth_token', 'fuel-e2e-token');
    window.localStorage.setItem('auth_user', JSON.stringify(user));
  }, baseUser);
  await setSessionCookie(page);
}

test.describe('Golden journey GJ-06 — FuelStation station → vente (FUEL-MGR-09)', () => {
  // Le parcours traverse 6 routes distinctes : en dev, Next compile chaque
  // page à la première visite et le budget par défaut de 30 s ne laisse pas
  // de marge (mesuré 22 s à chaud, davantage sur un runner froid). Le budget
  // porte sur le parcours entier, pas sur une assertion — chaque `expect`
  // garde son timeout court et échoue donc vite en cas de régression réelle.
  test.setTimeout(90_000);

  test('déroule les 6 étapes du parcours pilote sur l’UI manager', async ({ page }) => {
    const capture: ReadingCapture = { url: '', body: null };
    await openAsManager(page);
    await mockFuel(page, capture);

    // ── 1. /fuel — cockpit : CA du jour et compteurs ────────────────────────
    await page.goto('/fuel');
    await expect(page.getByTestId('fuel-cockpit')).toBeVisible();
    // Le CA du jour vient de `reports/daily-sales` : 450 000 XAF, 12 ventes.
    await expect(page.getByTestId('fuel-kpi-sales')).toContainText('450');
    await expect(page.getByTestId('fuel-kpi-sales-link')).toContainText('12');
    await expect(page.getByTestId('fuel-kpi-stations')).toHaveText('1');

    // ── 2. /fuel/stations — la station existe et est listée ─────────────────
    await page.goto('/fuel/stations');
    const stationRow = page.getByTestId('station-row-1');
    await expect(stationRow).toBeVisible();
    await expect(stationRow).toContainText('ST-01');
    await expect(stationRow).toContainText('Station Pilote Akwa');

    // ── 3. /fuel/pump — la pompe et son compteur sont visibles ──────────────
    await page.goto('/fuel/pump');
    await page.getByRole('button', { name: /Station Pilote Akwa/ }).click();
    await page.getByRole('button', { name: 'PMP-01' }).click();
    // La liste des compteurs est rendue après le choix de la pompe : on attend
    // qu'elle soit stable avant de cliquer (sinon Playwright voit un élément
    // en cours de re-render et refuse le clic).
    const meterButton = page.getByRole('button', { name: 'MTR-01' });
    await expect(meterButton).toBeVisible();
    await meterButton.scrollIntoViewIfNeeded();
    await meterButton.click();
    // L'étape « relevé » s'ouvre : le compteur choisi et le champ de saisie
    // sont visibles (assertion sur le contenu réel, pas sur un statut HTTP).
    await expect(page.getByLabel('Relevé du compteur', { exact: true })).toBeVisible();
    await expect(page.getByText('MTR-01').first()).toBeVisible();

    // ── 4. relevé de compteur → POST .../readings avec la bonne charge ──────
    await page.getByLabel('Relevé du compteur', { exact: true }).fill('1250');
    await page.getByRole('button', { name: 'Enregistrer le relevé' }).click();

    await expect(page.getByRole('status')).toContainText('1250');
    expect(capture.url).toContain('/fuel-station/stations/1/pumps/10/meters/20/readings');
    expect(capture.body).not.toBeNull();
    // 1250 L → 125 000 minor units, unité litre, shift du jour rattaché.
    expect(capture.body?.reading_value_minor).toBe(125000);
    expect(capture.body?.reading_unit).toBe('l');
    expect(capture.body?.shift_id).toBe(9);
    expect(typeof capture.body?.idempotency_key).toBe('string');

    // ── 5. /fuel/sales — la vente par pompe apparaît ────────────────────────
    await page.goto('/fuel/sales');
    const saleRow = page.getByTestId('sale-row-501');
    await expect(saleRow).toBeVisible();
    await expect(saleRow).toContainText('Super 95');
    await expect(saleRow).toContainText('25');
    await expect(saleRow).toContainText('37500');

    // ── 6. /fuel/reports — l'écart de compteur est expliqué ─────────────────
    await page.goto('/fuel/reports');
    await expect(page.getByTestId('report-anomalies')).toBeVisible();
    const anomalyRow = page.getByTestId('anomaly-row-77');
    await expect(anomalyRow).toBeVisible();
    // Le compteur concerné et le statut de calcul sont lisibles.
    await expect(anomalyRow).toContainText('20');
    await expect(anomalyRow).toContainText('explained');
  });
});
