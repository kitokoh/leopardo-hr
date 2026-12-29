/* Isolated browser fixture for Gvoyage, with no external API or writes. */
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { createServer } = require('node:http');
const path = require('node:path');
const { chromium } = require('@playwright/test');

const webPort = Number(process.env.GVOYAGE_WEB_TEST_PORT || 43124);
const fixturePort = Number(process.env.GVOYAGE_API_TEST_PORT || 43123);
const address = `http://127.0.0.1:${webPort}`;
const fixtureOrigin = `http://127.0.0.1:${fixturePort}`;
const selectedCalls = [];
const invalidCalls = [];
const blocked = [];
let citiesListed = true;
const cities = [
  { id: 101, name: 'Port-Lumière', country_iso2: 'FR', region: 'Région A' },
  { id: 211, name: 'Port-Lumière', country_iso2: 'BE', region: 'Région B' },
  { id: 102, name: 'Val-du-Test', country_iso2: 'FR', region: null },
  { id: 212, name: 'Mont-Témoin', country_iso2: 'BE', region: null },
];
const byId = (id) => cities.find((city) => city.id === id);
const trip = (id, origin, destination, hour, price, currency, seats) => ({
  id, code: `FIXTURE-${id}`, origin_city: byId(origin), destination_city: byId(destination),
  departure_date: '2027-02-03', departure_time: hour, arrival_date: '2027-02-03', arrival_time: '21:10:00',
  price_from_minor: price, currency, available_seats: seats,
  prices: price === null ? [] : [{ class_id: 1, adult_price_minor: price, child_price_minor: price, currency }],
});
const a = trip(901, 101, 102, '08:15:00', 3150, 'EUR', 4);
const b = trip(902, 211, 212, '16:40:00', 4600, 'CHF', 0);
const unknown = trip(903, 211, 212, '18:20:00', null, null, null);

const server = createServer((req, res) => {
  const url = new URL(req.url, fixtureOrigin);
  const reply = (status, payload) => {
    res.writeHead(status, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify(payload));
  };
  if (req.method !== 'GET') { invalidCalls.push(req.method); return reply(405, { error: 'read only' }); }
  if (url.pathname === '/api/v1/public/travel/marketplace/cities') return reply(200, { data: citiesListed ? cities : [] });
  if (url.pathname !== '/api/v1/public/travel/marketplace/trips') {
    invalidCalls.push(url.pathname); return reply(404, {});
  }
  if ([...url.searchParams.keys()].some((key) => !['origin_city_id', 'destination_city_id'].includes(key))) {
    invalidCalls.push(url.search); return reply(400, {});
  }
  const from = url.searchParams.get('origin_city_id'), to = url.searchParams.get('destination_city_id');
  selectedCalls.push([from, to]);
  if (!from && !to) return reply(200, { data: [a, b, unknown] });
  if (from === '101' && to === '102') return reply(200, { data: [a] });
  if (from === '211' && to === '212') return reply(200, { data: [b, unknown] });
  if (from === '102' && to === '101') return reply(503, {});
  return reply(200, { data: [] });
});

async function ready(child) {
  let log = '';
  for (const stream of [child.stdout, child.stderr]) stream.on('data', (chunk) => { log = (log + chunk).slice(-16000); });
  for (let attempt = 0; attempt < 80; attempt++) {
    if (child.exitCode !== null) throw new Error(log || 'Next process exited');
    if (/Ready in/.test(log)) return;
    await new Promise((resolve) => setTimeout(resolve, 250));
  }
  throw new Error(log || 'Next did not start');
}

(async () => {
  await new Promise((resolve, reject) => server.once('error', reject).listen(fixturePort, '127.0.0.1', resolve));
  const app = path.resolve(__dirname, '..');
  const next = spawn(process.execPath, [require.resolve('next/dist/bin/next'), 'dev', '--webpack', '-H', '127.0.0.1', '-p', String(webPort)], {
    cwd: app, stdio: ['ignore', 'pipe', 'pipe'],
    env: { ...process.env, NEXT_TELEMETRY_DISABLED: '1', API_PROXY_TARGET: fixtureOrigin + '/api/v1', BACKEND_API_URL: fixtureOrigin + '/api/v1', NEXT_PUBLIC_API_URL: fixtureOrigin + '/api/v1' },
  });
  let browser;
  try {
    await ready(next);
    browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH, args: ['--no-sandbox'] });
    const context = await browser.newContext({ locale: 'fr-FR', viewport: { width: 390, height: 844 } });
    await context.route('**/*', (route) => {
      const url = new URL(route.request().url());
      if (url.origin !== address) { blocked.push(url.origin); return route.abort(); }
      assert.equal(route.request().method(), 'GET');
      return route.continue();
    });
    const page = await context.newPage();
    const url = address + '/billets?lang=fr';
    let response;
    for (let attempt = 0; attempt < 3; attempt++) {
      try {
        response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 100000 });
        if (response?.ok()) break;
      } catch (error) {
        if (attempt === 2) throw error;
        await new Promise((resolve) => setTimeout(resolve, 500));
      }
    }
    assert.equal(response?.status(), 200);
    const from = page.locator('select[name=origin_city_id]'), to = page.locator('select[name=destination_city_id]');
    assert.match(await from.locator('option[value="101"]').innerText(), /Port-Lumière · Région A · FR/);
    assert.match(await from.locator('option[value="211"]').innerText(), /Port-Lumière · Région B · BE/);

    async function selectPair(origin, destination, locale = 'fr') {
      await from.selectOption(origin); await to.selectOption(destination);
      await Promise.all([page.waitForURL((url) => url.searchParams.get('origin_city_id') === origin &&
        url.searchParams.get('destination_city_id') === destination), page.getByRole('search').locator('button[type=submit]').click()]);
      await page.waitForLoadState('domcontentloaded');
      const query = new URL(page.url()).searchParams;
      assert.equal(query.get('lang'), locale);
      assert.equal(query.has('origin'), false);
    }

    await selectPair('101', '102');
    const first = page.locator('main li').filter({ hasText: 'Val-du-Test' });
    assert.equal(await first.count(), 1);
    assert.match(await first.innerText(), /Port-Lumière → Val-du-Test[\s\S]*2027-02-03 08:15:00[\s\S]*4 places[\s\S]*31,50 EUR/);
    assert.equal(await page.locator('main li').filter({ hasText: 'Mont-Témoin' }).count(), 0);
    await selectPair('211', '212');
    const secondCards = page.locator('main li').filter({ hasText: 'Mont-Témoin' });
    assert.equal(await secondCards.count(), 2);
    assert.match(await secondCards.nth(0).innerText(), /Port-Lumière → Mont-Témoin[\s\S]*16:40:00[\s\S]*Complet[\s\S]*46 CHF/);
    assert.doesNotMatch(await secondCards.nth(1).innerText(), /0 CHF|Complet|Réservable/);
    assert.equal(await page.locator('main li').filter({ hasText: 'Val-du-Test' }).count(), 0);
    await selectPair('101', '212');
    assert.match(await page.locator('main').innerText(), /Aucun trajet ne correspond/);
    await selectPair('102', '101');
    assert.doesNotMatch(await page.locator('main').innerText(), /Aucun trajet ne correspond/);
    assert.match(await page.locator('main [role=alert]').innerText(), /indisponible/i);
    const before = selectedCalls.length;
    await page.goto(url + '&origin_city_id=999999&destination_city_id=102', { waitUntil: 'domcontentloaded' });
    assert.match(await page.locator('main [role=alert]').innerText(), /ville demandée ne figure pas/);
    assert.equal(selectedCalls.length, before, 'unknown city must not issue any trip search');

    // The same browser flow verifies the catalogue in Turkish and Arabic;
    // the browser locale stays French so a lost explicit lang cannot pass.
    for (const localized of [
      { lang: 'tr', dir: 'ltr', all: 'Hizmet verilen tüm şehirler', noPrice: 'Fiyat belirtilmemiş',
        none: 'Şu anda listelenen şehir yok.', invalid: 'İstenen şehir listede yok. Listeden bir şehir seçin.', soldOut: 'Dolu' },
      { lang: 'ar', dir: 'rtl', all: 'جميع المدن المتاحة', noPrice: 'السعر غير مذكور',
        none: 'لا توجد مدن مدرجة حاليًا.', invalid: 'المدينة المطلوبة غير مدرجة. اختر مدينة من القائمة.', soldOut: 'مكتمل' },
    ]) {
      const localizedUrl = address + '/billets?lang=' + localized.lang;
      await page.goto(localizedUrl, { waitUntil: 'domcontentloaded' });
      assert.equal(await page.locator('html').getAttribute('lang'), localized.lang);
      assert.equal(await page.locator('html').getAttribute('dir'), localized.dir);
      assert.equal(await from.locator('option[value=""]').innerText(), localized.all);
      assert.equal(await to.locator('option[value=""]').innerText(), localized.all);

      await selectPair('211', '212', localized.lang);
      const cards = page.locator('main li').filter({ hasText: 'Mont-Témoin' });
      assert.equal(await cards.count(), 2);
      const soldOut = await cards.nth(0).innerText();
      assert.ok(soldOut.includes(localized.soldOut) && soldOut.includes('46 CHF'));
      assert.ok(!soldOut.includes(localized.noPrice));
      const absent = await cards.nth(1).innerText();
      assert.ok(absent.includes(localized.noPrice) && !absent.includes(localized.soldOut));
      assert.doesNotMatch(absent, /0 CHF|0 EUR/);
      const reset = page.getByRole('search').locator('a');
      assert.equal(await reset.getAttribute('href'), '/billets?lang=' + localized.lang);
      await Promise.all([page.waitForURL(url => url.searchParams.get('lang') === localized.lang &&
        !url.searchParams.has('origin_city_id') && !url.searchParams.has('destination_city_id')), reset.click()]);

      const callsBefore = selectedCalls.length;
      await page.goto(localizedUrl + '&origin_city_id=999999', { waitUntil: 'domcontentloaded' });
      assert.ok((await page.locator('main [role=alert]').innerText()).includes(localized.invalid));
      assert.equal(selectedCalls.length, callsBefore);
      citiesListed = false;
      try {
        await page.goto(localizedUrl, { waitUntil: 'domcontentloaded' });
        assert.ok((await page.locator('main').innerText()).includes(localized.none));
      } finally { citiesListed = true; }
      console.log('PASS /billets ' + localized.lang + ': translated four messages, preserved form/reset language, direction, sold-out vs missing price.');
    }
    assert.deepEqual(invalidCalls, []);
    assert.deepEqual(blocked, []);
    assert.deepEqual([...new Set(selectedCalls.filter(([f]) => f).map((pair) => pair.join('/')))], ['101/102','211/212','101/212','102/101']);
    console.log('PASS /billets: two different real selections; expected calls, route, local time, price/currency, seats, no matches, unavailable, invalid ID. All API calls were local GETs.');
    console.log(`Blocked external browser requests: ${blocked.length}.`);
  } catch (error) {
    console.error('Fixture receipts:', { selectedCalls, invalidCalls, blocked });
    throw error;
  } finally {
    if (browser) await browser.close();
    next.kill('SIGTERM');
    await new Promise((resolve) => server.close(resolve));
  }
})().catch((error) => { console.error(error); process.exitCode = 1; });
