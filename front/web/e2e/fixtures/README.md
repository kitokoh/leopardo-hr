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


## Zeat / Gvoyage professional handoff (read-only)

First step for [issue #10645](https://github.com/kitokoh/leopardo-hr/issues/10645). Run with both standalone storefronts, the shared portal, and the Pro Dashboard started locally from the candidate. Give each application a distinct HTTP origin on 127.0.0.1. This configuration has no production defaults and does not start the API or a test mailbox.

From front/web, after installing dependencies and Playwright Chromium:

~~~bash
E2E_HANDOFF_RESTAURANT_ORIGIN=http://127.0.0.1:3010 \
E2E_HANDOFF_TRAVEL_ORIGIN=http://127.0.0.1:3014 \
E2E_HANDOFF_PORTAL_ORIGIN=http://127.0.0.1:3000 \
E2E_HANDOFF_DASHBOARD_ORIGIN=http://127.0.0.1:3003 \
npx playwright test --config=playwright.isolated-pro-handoff.config.ts
~~~

Set PORTAL_APP_URL and DASHBOARD_APP_URL in both storefront apps to the corresponding portal and dashboard origins above. A link that still points to a Worker or public hostname fails, even if the storefront home page responds. Do not pass a grep filter: both business scenarios are required. The report is test-results/isolated-pro-handoff.json; traces are retained on failure. On Windows, use the installed Edge browser by setting E2E_HANDOFF_BROWSER_CHANNEL=msedge.

The test checks the visible storefront identity, navigation to the actual forms, and business parameters. Browser requests are limited to the four local origins and GET/HEAD; redirects are refused. It submits no forms. A pass does not prove branding on the shared form, mail delivery, account activation, a kitchen order, or a travel booking. The write-enabled scenarios and CI job with an isolated database and mailbox remain to be delivered under #10645. Do not use the production smoke funnel for this work.
