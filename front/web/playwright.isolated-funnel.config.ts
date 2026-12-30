import { defineConfig, devices } from '@playwright/test';
import baseConfig from './playwright.config';

/**
 * Issues #5146/#10645 — config dédiée du funnel prospect isolé.
 *
 * Le funnel écrit des comptes, employés et demandes. Le workflow
 * `e2e-isolated.yml` lui fournit une vitrine et une API loopback, une base
 * PostgreSQL éphémère et Mailpit. `funnel.spec.ts` refuse toute cible distante
 * quand l'opt-in d'écriture est actif. Le workflow public ne lance pas ce
 * fichier.
 *
 *   npx playwright test e2e/funnel.spec.ts \
 *     --project=chromium --config=playwright.isolated-funnel.config.ts
 *
 * Variables requises : `BASE_URL`, `E2E_API_URL`, `E2E_MAILCATCHER_URL` et
 * `E2E_ENABLE_ISOLATED_FUNNEL=true`, toutes les cibles en loopback.
 *
 * Écarts volontaires par rapport à `playwright.config.ts` (suite locale
 * mockée) :
 *   - `expect.timeout` 15 s : le backend Laravel et le provisioning synchrone
 *     partagent le runner ; on laisse une marge au navigateur pendant les
 *     transitions de session et les réponses de l'API.
 *   - `timeout` 240 s par défaut (les tests à poll US1/US3 le relèvent à
 *     300 s via test.setTimeout) : GET /trial/status est pollé jusqu'à 180 s
 *     (tolérance CI 3 min, cible produit < 2 min).
 *   - `globalTimeout` 20 min : les 5 signups, dont 3 parcours guidés avec
 *     polling, tiennent dans le job isolé de 60 min.
 *   - `retries: 0` : `/trial/signup` est sous `throttle:5,15` (5 signups /
 *     15 min / IP) — un retry doublerait les signups et 429rait la suite.
 *   - `webServer: undefined` : le workflow démarre lui-même les serveurs
 *     locaux et passe `BASE_URL` explicitement.
 */
export default defineConfig({
  ...baseConfig,
  testDir: './e2e',
  testMatch: /funnel\.spec\.ts/,
  timeout: 240_000,
  globalTimeout: 1_200_000,
  expect: { timeout: 15_000 },
  retries: 0,
  workers: 1,
  use: { ...baseConfig.use, trace: 'retain-on-failure' },
  reporter: process.env.CI
    ? [
        ['github'],
        ['html', { open: 'never' }],
        ['junit', { outputFile: 'test-results/junit-funnel.xml' }],
      ]
    : 'list',
  webServer: undefined,
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});
