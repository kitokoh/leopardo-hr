import { expect, test, type Locator, type Page } from '@playwright/test';

function localOrigin(name: string): string {
  const raw = process.env[name];
  if (!raw) throw new Error(`${name} est obligatoire : aucun hôte par défaut.`);
  const url = new URL(raw);
  if (url.protocol !== 'http:' || url.hostname !== '127.0.0.1' || !url.port ||
      url.username || url.password || url.pathname !== '/' || url.search || url.hash) {
    throw new Error(`${name} doit être une origine HTTP 127.0.0.1 avec port explicite.`);
  }
  return url.origin;
}

const endpoints = {
  restaurant: localOrigin('E2E_HANDOFF_RESTAURANT_ORIGIN'),
  travel: localOrigin('E2E_HANDOFF_TRAVEL_ORIGIN'),
  signup: localOrigin('E2E_HANDOFF_PORTAL_ORIGIN'),
  login: localOrigin('E2E_HANDOFF_DASHBOARD_ORIGIN'),
};
const origins = new Set(Object.values(endpoints));
if (origins.size !== 4) {
  throw new Error('Quatre origines locales distinctes sont requises (vitrines, portail, dashboard).');
}

function checkTarget(url: URL, origin: string, path: string, expected: Record<string, string>) {
  expect(url.origin).toBe(origin);
  expect(url.pathname).toBe(path);
  for (const [name, value] of Object.entries(expected)) {
    expect(url.searchParams.getAll(name), `paramètre ${name}`).toEqual([value]);
  }
}

async function clickAndVerify(
  page: Page, anchor: Locator, origin: string, path: string, expected: Record<string, string>,
) {
  await expect(anchor).toBeVisible();
  const href = await anchor.getAttribute('href');
  expect(href).toBeTruthy();
  checkTarget(new URL(href!, page.url()), origin, path, expected);
  const [landing] = await Promise.all([
    page.waitForResponse((response) => response.request().isNavigationRequest() &&
      new URL(response.url()).origin === origin && new URL(response.url()).pathname === path),
    anchor.click(),
  ]);
  expect(landing.status(), 'statut du document réellement servi après le clic').toBe(200);
  await page.waitForURL((url) => url.origin === origin && url.pathname === path);
  checkTarget(new URL(page.url()), origin, path, expected);
  await expect(page.locator('main form input[name="email"], form #login-email').first()).toBeVisible();
}

const scenarios = [
  {
    title: 'Zeat — vitrine et liens pro',
    brand: 'Zeat',
    vertical: 'restaurant',
    pack: 'restaurant',
    startPath: '/restaurants',
  },
  {
    title: 'Gvoyage — vitrine et liens pro',
    brand: 'Gvoyage',
    vertical: 'travel',
    pack: 'agence-de-voyage',
    startPath: '/billets',
  },
] as const;

for (const item of scenarios) {
  test(item.title, async ({ page, context }) => {
    const unsafe: string[] = [];
    // Les réponses sont celles des vrais serveurs locaux (route.fetch), jamais
    // des fixtures. Les redirections réseau sont refusées avant tout second hop.
    await context.route('**/*', async (route) => {
      const request = route.request();
      const url = new URL(request.url());
      if (!origins.has(url.origin) || !['GET', 'HEAD'].includes(request.method())) {
        if (request.isNavigationRequest() || !['GET', 'HEAD'].includes(request.method())) {
          unsafe.push(`${request.method()} ${url.origin}${url.pathname}`);
        }
        return route.abort();
      }
      const response = await route.fetch({ maxRedirects: 0, timeout: 15_000 });
      if (response.status() >= 300 && response.status() < 400 && response.headers().location) {
        unsafe.push(`redirection non suivie depuis ${url.origin}${url.pathname}`);
        return route.abort();
      }
      await route.fulfill({ response });
    });
    await context.routeWebSocket('**/*', (socket) => socket.close());

    const surface = endpoints[item.vertical];
    const goHome = async () => {
      const response = await page.goto(surface + item.startPath, { waitUntil: 'domcontentloaded' });
      expect(response?.status()).toBe(200);
      expect(new URL(page.url()).origin).toBe(surface);
      await expect(page.getByText(item.brand, { exact: true }).first()).toBeVisible();
    };
    const invitation = page.locator(`[data-surface-tenant-invitation="${item.vertical}"]`);

    await goHome();
    await clickAndVerify(page, invitation.locator('[data-surface-tenant-cta]'),
      endpoints.signup, '/business/signup', {
        pack: item.pack, sector: item.vertical, lang: 'fr',
      });
    await goHome();
    await clickAndVerify(page, invitation.locator('[data-surface-tenant-login]'),
      endpoints.login, '/auth/login', {
        vertical: item.vertical, lang: 'fr',
        ...(item.vertical === 'restaurant' ? { profil: 'principal' } : {}),
      });
    expect(unsafe, 'aucune mutation ni navigation inattendue').toEqual([]);
  });
}
