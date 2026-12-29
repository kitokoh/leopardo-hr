/* Real browser smoke for the static /leopardo-hr/gitops/ entry point, no remote URLs. */
const assert=require('node:assert/strict');
const {createServer}=require('node:http');
const {readFileSync}=require('node:fs');
const path=require('node:path');
const {chromium}=require(process.env.PLAYWRIGHT_CORE_PATH || 'playwright-core');
const root=path.resolve(__dirname,'../../../site/gh-pages/gitops');
const prefix='/leopardo-hr/gitops/';
const files=new Map([['','index.html'],['annuaire.js','annuaire.js'],['inventory.mjs','inventory.mjs'],['style.css','style.css'],['liens.json','liens.json']]);
const mime={'.html':'text/html','.js':'text/javascript','.mjs':'text/javascript','.css':'text/css','.json':'application/json'};
const blocked=[];
const server=createServer((req,res)=>{
  const url=new URL(req.url,'http://127.0.0.1');
  const relative=url.pathname.startsWith(prefix)?url.pathname.slice(prefix.length):null;
  if(req.method!=='GET'||!files.has(relative)){blocked.push(req.method+' '+url.pathname);res.writeHead(404).end();return;}
  const f=files.get(relative);
  res.writeHead(200,{'content-type':mime[path.extname(f)]}).end(readFileSync(path.join(root,f)));
});
(async()=>{
 await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
 const base='http://127.0.0.1:'+server.address().port;
 const rows=JSON.parse(readFileSync(path.join(root,'liens.json')));
 const routesIn=env=>rows.filter(x=>x.env===env);
 const hostCount=items=>new Set(items.map(x=>new URL(x.url).hostname)).size;
 let browser;
 try{
  browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH,args:['--no-sandbox']});
  const ctx=await browser.newContext({viewport:{width:1366,height:900}});
  await ctx.route('**/*',r=>{
    const request=r.request();
    if(new URL(request.url()).origin!==base || request.method()!=='GET'){blocked.push(request.method()+' '+request.url());return r.abort();}
    return r.continue();
  });
  const page=await ctx.newPage();
  const errors=[];page.on('pageerror',e=>errors.push(e.message));
  const response=await page.goto(base+prefix);
  assert.equal(response.status(),200);
  await page.locator('.host-card').first().waitFor();
  const active=rows.filter(x=>x.env==='Production'||x.env==='Développement');
  assert.equal(await page.locator('.host-card:visible').count(),hostCount(active));
  assert.equal(await page.locator('.route:visible').count(),hostCount(active));
  assert.match(await page.locator('#totals').innerText(),new RegExp(hostCount(active)+' hôtes prod/dev'));
  assert.match(await page.locator('#totals').innerText(),new RegExp(hostCount(rows)+' hôtes distincts'));
  assert.match(await page.locator('#totals').innerText(),new RegExp(rows.length+' URL distinctes'));
  for(const env of ['Historique','Domaines futurs','GitHub et outils']) assert.equal(await page.locator(`[data-environment="${env}"]`).getAttribute('open'),null);
  const portal=page.locator('[data-hostname="leopardo-web-prod.leopardo-prod.workers.dev"]');
  await portal.locator('.additional-routes>summary').click();
  assert.equal(await portal.locator('.route:visible').count(),routesIn('Production').filter(x=>new URL(x.url).hostname==='leopardo-web-prod.leopardo-prod.workers.dev').length);
  // All categories and secondary routes are still accessible without leaving the page.
  while(await page.locator('.environment:not([open])>.environment-summary').count()) await page.locator('.environment:not([open])>.environment-summary').first().click();
  while(await page.locator('.additional-routes:not([open])>summary').count()) await page.locator('.additional-routes:not([open])>summary').first().click();
  assert.equal(await page.locator('.route:visible').count(),rows.length);
  assert.deepEqual((await page.locator('.route').evaluateAll(nodes=>nodes.map(x=>x.dataset.routeId).sort())),rows.map(x=>x.id).sort());

  await page.locator('#env').selectOption('Production');
  await page.locator('#state').selectOption('echec');
  assert.equal(await page.locator('.route:visible').count(),routesIn('Production').filter(x=>x.status==='echec').length);
  assert.equal(await page.locator('[data-route-id="retail-old-signup"] .route-state .tag').innerText(),'Indisponible');
  await page.locator('#env').selectOption('');
  await page.locator('#state').selectOption('');
  await page.locator('#query').fill('Gvoyage · inscription pro');
  assert.deepEqual(await page.locator('.route').evaluateAll(nodes=>nodes.map(x=>x.dataset.routeId)),['travel-signup']);
  const entry=page.locator('[data-route-id="travel-signup"]');
  assert.match(await entry.locator('.route-state').innerText(),/Vérifié le/);
  await entry.locator('.personal-note>summary').click();
  await entry.locator('textarea').fill('fixture note locale uniquement');
  await entry.getByRole('button',{name:'Enregistrer'}).click();
  await page.reload(); await page.locator('.host-card').first().waitFor();
  await page.locator('#query').fill('fixture note locale uniquement');
  assert.deepEqual(await page.locator('.route').evaluateAll(nodes=>nodes.map(x=>x.dataset.routeId)),['travel-signup']);
  assert.equal(await page.locator('[data-route-id="travel-signup"] .personal-note>summary').innerText(),'Note personnelle enregistrée');
  await page.locator('#query').fill('');
  await page.setViewportSize({width:390,height:844});
  assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  assert.equal(await page.locator('.host-card:visible').count(),hostCount(active));
  assert.deepEqual(errors,[]);
  assert.deepEqual(blocked,[]);
  console.log('PASS /leopardo-hr/gitops/: '+hostCount(active)+' hosts shown, '+hostCount(rows)+' distinct total, '+rows.length+' route rows recoverable, status/query filters and per-route notes persist, mobile layout fits; no external access or writes.');
  await ctx.close();
 }finally{await browser?.close();server.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
