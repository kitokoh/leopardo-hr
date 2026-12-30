# Authenticated Playwright fixture

## Import

```ts
import { expect, test } from './fixtures/authenticated';
```

The `authenticatedPage` fixture installs a deterministic manager session before each test. It sets the `leopardo_token` httpOnly cookie on the configured `BASE_URL`, hydrates `auth_user`, mocks `GET /api/v1/auth/me`, and mocks the dashboard-wide `notifications`, `announcements`, `auth/login`, and `auth/logout` requests.

## Basic usage

```ts
import { expect, test } from './fixtures/authenticated';

test('manager can open payroll', async ({ authenticatedPage: page }) => {
  await page.route('**/api/v1/pay-slips**', async (route) => {
    await route.fulfill({
      status: 200,
      contentType: 'application/json',
      body: JSON.stringify({ data: [], meta: { total: 0 } }),
    });
  });

  await page.goto('/payroll', { waitUntil: 'domcontentloaded' });
  await expect(page).toHaveURL(/\/payroll$/);
});
```

## Feature-lock usage

For a locked module, override the user before the page is navigated to the target route. The default fixture is already installed when the test body starts, so tests that need a different user should call `installAuthenticatedSession` explicitly with `mockAuthMe: true` after registering any feature-specific routes, or use a dedicated fixture variant.

```ts
import { expect, test, installAuthenticatedSession } from './fixtures/authenticated';

test('locked payroll renders the upgrade panel', async ({ page }) => {
  await installAuthenticatedSession(page, {
    user: {
      capabilities: { employees: true, payroll: false },
      company: {
        id: 'company-1',
        name: 'TechCorp Algerie SARL',
        features: { employees: true, payroll: false },
      },
    },
  });

  await page.goto('/payroll', { waitUntil: 'domcontentloaded' });
  await expect(page.getByTestId('feature-locked-panel')).toBeVisible();
});
```

## Diagnostics

To diagnose a preview redirect without exposing credentials, install the optional diagnostics before navigation:

```ts
import { installAuthDiagnostics, test } from './fixtures/authenticated';

test('diagnostic example', async ({ page }) => {
  await installAuthDiagnostics(page);
  // ... installAuthenticatedSession(page), then navigate ...
});
```

The diagnostics report only API method, pathname and status for `401` responses, plus navigations to `/auth/login`. Tokens are never logged.

## Migration rule

Do not add a second ad-hoc session helper to individual specs. Use `authenticatedPage` for the default manager session, add only feature-specific API routes in the test body, and use `installAuthenticatedSession` for an explicit user override. Keep `BASE_URL` identical to Playwright’s configured `baseURL`; otherwise the httpOnly cookie will be scoped to the wrong origin.


## Zeat / Gvoyage professional handoff (writes to isolated services)

For [#10645](https://github.com/kitokoh/leopardo-hr/issues/10645), follow the [isolated runbook](../../../../docs/ops/RECETTE_E2E_ISOLEE_ZEAT_GVOYAGE.md). Start both storefronts, the portal, dashboard, API and Mailpit on separate loopback ports with a disposable database. Seed the restaurant and travel fixtures and export the generated trip ID as `E2E_GVOYAGE_TRIP_ID`. The test creates real accounts, a kitchen order and a reservation. Never use production services.

From front/web, after installing dependencies and Playwright Chromium:

~~~bash
E2E_HANDOFF_RESTAURANT_ORIGIN=http://127.0.0.1:3010 \
E2E_HANDOFF_TRAVEL_ORIGIN=http://127.0.0.1:3014 \
E2E_HANDOFF_PORTAL_ORIGIN=http://127.0.0.1:3000 \
E2E_HANDOFF_DASHBOARD_ORIGIN=http://127.0.0.1:3015 \
E2E_HANDOFF_API_ORIGIN=http://127.0.0.1:8000 \
E2E_HANDOFF_MAILPIT_ORIGIN=http://127.0.0.1:8025 \
npx playwright test --config=playwright.isolated-pro-handoff.config.ts
~~~

Set `NEXT_PUBLIC_PORTAL_APP_URL` and `NEXT_PUBLIC_DASHBOARD_APP_URL` in both storefront apps. Point the portal at the same dashboard. Use the workflow's local API proxy settings for all four apps. Both scenarios must execute without a filter or retry. The report is `test-results/isolated-pro-handoff.json`. Traces are retained on failure. On Windows, use the installed Edge browser by setting `E2E_HANDOFF_BROWSER_CHANNEL=msedge`.

After Playwright, verify the reference from `test-results/gvoyage-booking.json` against the seeded trip with the workflow's `e2e:travel-marketplace-fixture verify` step before discarding the database.
