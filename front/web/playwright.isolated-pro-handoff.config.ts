import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './e2e',
  testMatch: 'isolated-pro-handoff.contract.ts',
  // Même budget que le funnel isolé (Mailpit et provisioning synchrones).
  timeout: 240_000,
  expect: { timeout: 15_000 },
  retries: 0,
  workers: 1,
  forbidOnly: true,
  reporter: [
    ['list'],
    ['json', { outputFile: 'test-results/isolated-pro-handoff.json' }],
    ['./e2e/fixtures/require-pro-handoff-results.ts'],
  ],
  outputDir: 'test-results/isolated-pro-handoff',
  use: {
    navigationTimeout: 30_000,
    actionTimeout: 15_000,
    browserName: 'chromium',
    ...(process.env.E2E_HANDOFF_BROWSER_CHANNEL === 'msedge' ? { channel: 'msedge' } : {}),
    locale: 'fr-FR',
    serviceWorkers: 'block',
    trace: 'retain-on-failure',
  },
});
