/* Browser smoke for locale propagation; fixtures only, no API outside the loopback server. */
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { createServer } = require('node:http');
const path = require('node:path');
const { chromium } = require('@playwright/test');

const apiPort = Number(process.env.SURFACE_LOCALE_API_PORT || 43720);
const startPort = Number(process.env.SURFACE_LOCALE_WEB_PORT || 43721);
const api = `http://127.0.0.1:${apiPort}/api/v1`;
const apiTraffic = [];
const unexpected = [];
const external = [];
const fixture = {
  slug: 'zeat-fixture', name: 'Zeat fixture', establishment_type: 'pizzeria',
  cuisine_types: ['Test'], city: 'Ankara', address: null, phone: null, description: 'Fixture only',
  cover_image_url: null, latitude: null, longitude: null, currency: 'TRY', timezone: null,
  hours: [], menu: [], rating_avg: null, reviews_count: 0,
};
const mock = createServer((req, res) => {
  const url = new URL(req.url, api);
  const page = Number(url.searchParams.get('page')) || 1;
  const reply = (status, data) => {
    res.writeHead(status, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify(data));
  };
  if (req.method !== 'GET') { unexpected.push(req.method); return reply(405, {}); }
  apiTraffic.push([url.pathname, Object.fromEntries(url.searchParams)]);
  if (url.pathname === '/api/v1/public/discover') return reply(200, {
    data: [{ type:'retail_shop', slug:'tijaroq-fixture', name:'Tijaroq fixture', city:'Ankara' }],
    meta: { page, last_page: 2, total: 2, per_page: 1 },
  });
  if (url.pathname === '/api/v1/public/restaurants') return reply(200, {
    data: [fixture], meta: { current_page: page, last_page: 2, total: 2, per_page: 1 },
  });
  if (url.pathname === '/api/v1/public/restaurants/zeat-fixture') return reply(200, { data: fixture });
  if (url.pathname === '/api/v1/public/restaurants/zeat-fixture/reviews') return reply(200, { data: [] });
  unexpected.push(url.pathname);
  return reply(404, {});
});

async function boot(app, port) {
  const child = spawn(process.execPath, [require.resolve('next/dist/bin/next'), 'dev', '--webpack', '-H', '127.0.0.1', '-p', String(port)], {
    cwd: path.resolve(__dirname, '..', app), stdio: ['ignore', 'pipe', 'pipe'],
    env: { ...process.env, NEXT_TELEMETRY_DISABLED: '1', API_PROXY_TARGET: api, BACKEND_API_URL: api, NEXT_PUBLIC_API_URL: api },
  });
  let log = '';
  for (const stream of [child.stdout, child.stderr]) stream.on('data', (chunk) => { log = (log + chunk).slice(-16000); });
  for (let attempt = 0; attempt < 100; attempt++) {
    if (child.exitCode !== null) throw new Error(log || 'Next process exited');
    if (/Ready in/.test(log)) return child;
    await new Promise((resolve) => setTimeout(resolve, 250));
  }
  child.kill('SIGTERM');
  throw new Error(log || 'Next did not start');
}

async function openPage(browser, port, url) {
  const base = `http://127.0.0.1:${port}`;
  // Deliberately French browser: dropping ?lang would visibly fall back.
  const context = await browser.newContext({ locale: 'fr-FR', viewport:{ width:390, height:844 } });
  await context.route('**/*', (route) => {
    const request = route.request();
    if (new URL(request.url()).origin !== base) { external.push(request.url()); return route.abort(); }
    if (request.method() !== 'GET') { unexpected.push(request.method()); return route.abort(); }
    return route.continue();
  });
  const page = await context.newPage();
  let response;
  for (let attempt=0; attempt<3; attempt++) {
    try {
      response = await page.goto(base + url, { waitUntil: 'domcontentloaded', timeout: 100000 });
      if (response?.ok()) break;
    } catch (error) { if (attempt === 2) throw error; }
  }
  assert.equal(response?.status(),200);
  return { page, context, base };
}
async function assertLanguage(page, lang, dir) {
  assert.equal(await page.locator('html').getAttribute('lang'),lang);
  assert.equal(await page.locator('html').getAttribute('dir'),dir);
  assert.equal(new URL(page.url()).searchParams.get('lang'),lang);
}
async function clickFor(page, locator, condition) {
  await Promise.all([page.waitForURL(condition), locator.click()]);
  await page.waitForLoadState('domcontentloaded');
}
async function common(browser) {
  const child = await boot('retail-app',startPort);
  let context;
  try {
    const { page, context: active, base } = await openPage(browser,startPort,'/boutiques?lang=tr');
    context=active;
    const search=page.getByRole('search');
    assert.equal(await search.getByRole('button',{ name:'Ara',exact:true }).count(),1);
    await search.locator('input[name=q]').fill('fırın');
    await search.locator('input[name=city]').fill('Ankara');
    await clickFor(page, search.getByRole('button',{ name:'Ara',exact:true }), (url)=>url.searchParams.get('q')==='fırın');
    await page.reload();
    await assertLanguage(page,'tr','ltr');
    assert.equal(await search.locator('input[name=city]').inputValue(),'Ankara');
    const pageTwo=page.locator('[data-surface-pagination] a[rel=next]');
    await clickFor(page,pageTwo,(url)=>url.searchParams.get('page')==='2');
    await assertLanguage(page,'tr','ltr');
    assert.equal(new URL(page.url()).searchParams.get('q'),'fırın');
    assert.equal(new URL(page.url()).searchParams.get('city'),'Ankara');
    assert.match(await page.locator('a[data-surface-card-link]').first().getAttribute('href'),/\/boutiques\/tijaroq-fixture\?lang=tr/);
    await clickFor(page,search.getByRole('link',{ name:'Sıfırla' }),(url)=>!url.searchParams.has('q'));
    await assertLanguage(page,'tr','ltr');
    assert.equal(new URL(page.url()).searchParams.has('page'),false);
    await page.goto(base+'/boutiques?lang=ar');
    await assertLanguage(page,'ar','rtl');
    assert.equal(await search.getByRole('button',{ name:'بحث',exact:true }).count(),1);
    console.log('PASS Tijaroq: Turkish GET → reload → page 2/detail href → reset and Arabic labels/RTL.');
  } finally {
    await context?.close();
    child.kill('SIGTERM');
  }
}

async function zeat(browser) {
  const child=await boot('restaurant-app',startPort+1);
  let context;
  try {
    const {page,base,context:active}=await openPage(browser,startPort+1,'/restaurants?lang=tr');
    context=active;
    // In dev, wait for Next hydration before exercising the client history branch.
    await page.waitForLoadState('networkidle');
    const search=page.getByRole('search');
    await search.locator('input[name=q]').fill('pizza');
    await search.locator('input[name=city]').fill('Ankara');
    await search.locator('select[name=type]').selectOption('pizzeria');
    await clickFor(page,search.getByRole('button',{name:'Ara',exact:true}),(url)=>url.searchParams.get('q')==='pizza');
    await page.reload();
    await assertLanguage(page,'tr','ltr');
    assert.equal(await search.locator('input[name=q]').inputValue(),'pizza');
    assert.equal(await search.locator('select[name=type]').inputValue(),'pizzeria');
    await clickFor(page,page.getByRole('link',{name:'Sonraki',exact:true}),(url)=>url.searchParams.get('page')==='2');
    await assertLanguage(page,'tr','ltr');
    assert.equal(new URL(page.url()).searchParams.get('q'),'pizza');
    assert.equal(new URL(page.url()).searchParams.get('city'),'Ankara');
    await clickFor(page,page.locator('a[href^="/restaurants/zeat-fixture"]').first(),(url)=>url.pathname==='/restaurants/zeat-fixture');
    await assertLanguage(page,'tr','ltr');
    assert.equal(await page.getByRole('region',{name:'Hakkında'}).count(),1);
    await page.goBack();
    await assertLanguage(page,'tr','ltr');
    assert.equal(new URL(page.url()).searchParams.get('page'),'2');
    // Zeat has no dedicated reset button: clear the existing inputs and submit.
    await search.locator('input[name=q]').fill('');
    await search.locator('input[name=city]').fill('');
    await search.locator('select[name=type]').selectOption('');
    await clickFor(page,search.getByRole('button',{name:'Ara',exact:true}),(url)=>!url.searchParams.get('q'));
    await assertLanguage(page,'tr','ltr');
    assert.equal(new URL(page.url()).searchParams.has('page'),false);
    const home=page.locator('header.sticky a[href="/?lang=tr"]').first();
    assert.equal(await home.count(),1);
    await page.goto(base+'/restaurants?lang=ar');
    await assertLanguage(page,'ar','rtl');
    assert.equal(await search.getByRole('button',{name:'بحث',exact:true}).count(),1);
    console.log('PASS Zeat: Turkish client search → reload → page 2 → menu/detail → back/clear search, and Arabic labels/RTL.');
  } finally {
    await context?.close();
    child.kill('SIGTERM');
  }
}

(async()=>{
  await new Promise((resolve,reject)=>mock.once('error',reject).listen(apiPort,'127.0.0.1',resolve));
  let browser;
  try{
    browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH,args:['--no-sandbox']});
    await common(browser);
    await zeat(browser);
    assert.ok(apiTraffic.some(([p,q])=>p.endsWith('/discover')&&q.q==='fırın'&&q.city==='Ankara'&&q.page==='2'));
    assert.ok(apiTraffic.some(([p,q])=>p.endsWith('/restaurants')&&q.q==='pizza'&&q.type==='pizzeria'&&q.page==='2'));
    assert.deepEqual(unexpected,[]);
    assert.deepEqual(external,[]);
    console.log('PASS fixture: 0 external requests, no writes; API filters and pagination preserved.');
  }catch(error){
    console.error({apiTraffic,unexpected,external});throw error;
  }finally{
    await browser?.close();
    await new Promise((resolve)=>mock.close(resolve));
  }
})().catch((error)=>{console.error(error);process.exitCode=1;});
