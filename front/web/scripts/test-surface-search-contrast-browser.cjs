/* Narrow local browser regression for the shared search form. No real API. */
const assert = require('node:assert/strict');
const { spawn } = require('node:child_process');
const { createServer } = require('node:http');
const path = require('node:path');
const { chromium } = require('@playwright/test');

const apiPort = Number(process.env.SURFACE_CONTRAST_API_PORT || 43860);
const webPort = Number(process.env.SURFACE_CONTRAST_WEB_PORT || 43861);
const api = 'http://127.0.0.1:' + apiPort + '/api/v1';
const unexpected = [];
const mock = createServer((req, res) => {
  if (req.method !== 'GET' || new URL(req.url, api).pathname !== '/api/v1/public/discover') {
    unexpected.push(req.method + ' ' + req.url);
    res.writeHead(404).end('{}');
    return;
  }
  res.writeHead(200, { 'Content-Type': 'application/json' });
  res.end(JSON.stringify({ data: [], meta: { current_page: 1, last_page: 1, total: 0, per_page: 20 } }));
});

async function boot(app, port) {
  const child = spawn(process.execPath, [require.resolve('next/dist/bin/next'), 'dev', '--webpack', '-H', '127.0.0.1', '-p', String(port)], {
    cwd: path.resolve(__dirname, '..', app), stdio: ['ignore', 'pipe', 'pipe'],
    env: { ...process.env, NEXT_TELEMETRY_DISABLED: '1', API_PROXY_TARGET: api, BACKEND_API_URL: api, NEXT_PUBLIC_API_URL: api },
  });
  let log = '';
  for (const stream of [child.stdout, child.stderr]) stream.on('data', chunk => { log = (log + chunk).slice(-16000); });
  for (let attempt = 0; attempt < 120; attempt++) {
    if (child.exitCode !== null) throw new Error(log || 'Next exited');
    if (/Ready in/.test(log)) return child;
    await new Promise(resolve => setTimeout(resolve, 250));
  }
  child.kill('SIGTERM');
  throw new Error(log || 'Next not ready');
}

async function measure(page) {
  return page.getByRole('search').evaluate(form => {
    const rgb = value => {
      const result = value.match(/[\d.]+/g)?.map(Number);
      if (!result || result.length < 3 || result.length > 4) throw Error('Unexpected color: ' + value);
      return [result[0], result[1], result[2], result[3] ?? 1];
    };
    const mix = (fg, bg) => fg.slice(0, 3).map((v, i) => v * fg[3] + bg[i] * (1 - fg[3])).concat(1);
    const linear = v => (v /= 255) <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    const luminance = values => [0.2126, 0.7152, 0.0722].reduce((sum, w, i) => sum + w * linear(values[i]), 0);
    const ratio = (a, b) => (Math.max(luminance(a), luminance(b)) + 0.05) / (Math.min(luminance(a), luminance(b)) + 0.05);
    function background(el) {
      const layers = [];
      for (let node = el; node; node = node.parentElement) {
        const style = getComputedStyle(node);
        if (style.backgroundImage !== 'none') throw Error('Gradient/background image not supported in contrast calculation');
        layers.unshift(rgb(style.backgroundColor));
        if (layers[0][3] === 1) break;
      }
      return layers.reduce((bg, layer) => mix(layer, bg), [255, 255, 255, 1]);
    }
    const outer = background(form);
    const input = [...form.querySelectorAll('input[type=search]')].map(el => {
      const style = getComputedStyle(el), placeholder = getComputedStyle(el, '::placeholder');
      const bg = background(el);
      const border = mix(rgb(style.borderTopColor), bg);
      const placeholderRgb = rgb(placeholder.color); placeholderRgb[3] *= Number(placeholder.opacity);
      return {
        label: ratio(mix(rgb(getComputedStyle(el.previousElementSibling).color), outer), outer),
        border: Math.min(ratio(border, bg), ratio(border, outer)),
        text: ratio(mix(rgb(style.color), bg), bg),
        placeholder: ratio(mix(placeholderRgb, bg), bg),
      };
    });
    const reset = form.querySelector('a');
    const resetStyle = getComputedStyle(reset);
    const resetBg = background(reset), resetBorder = mix(rgb(resetStyle.borderTopColor), resetBg);
    const button = form.querySelector('button');
    return {
      input, reset: { border: Math.min(ratio(resetBorder, outer), ratio(resetBorder, resetBg)), text: ratio(mix(rgb(resetStyle.color), resetBg), resetBg) },
      submit: { background: getComputedStyle(button).backgroundColor, text: getComputedStyle(button).color },
      background: outer,
    };
  });
}
async function keyboard(page, baseline, formColors) {
  const visited = [];
  for (let i = 0; i < 30 && visited.length < 4; i++) {
    await page.keyboard.press('Tab');
    const result = await page.evaluate(() => {
      const active = document.activeElement;
      if (!active.closest('[data-surface-search]')) return null;
      const style = getComputedStyle(active);
      return { tag: active.nodeName, name: active.getAttribute('name'), visible: active.matches(':focus-visible'), outline: style.outlineStyle, width: parseFloat(style.outlineWidth), color: style.outlineColor };
    });
    if (result) visited.push(result);
  }
  assert.deepEqual(visited.map(v => [v.tag, v.name]), [['INPUT','q'],['INPUT','city'],['BUTTON',null],['A',null]]);
  assert.ok(visited.every(v => v.visible));
  if (!baseline) {
    const lin = v => (v /= 255) <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
    const lum = values => [0.2126,0.7152,0.0722].reduce((sum,w,i)=>sum+w*lin(values[i]),0);
    const bg = lum(formColors.background);
    for (const focus of visited) {
      assert.equal(focus.outline,'solid');
      assert.ok(focus.width >= 3);
      const f = lum(focus.color.match(/[\d.]+/g).map(Number));
      assert.ok((Math.max(f,bg)+.05)/(Math.min(f,bg)+.05)>=3);
    }
  }
  return visited;
}
(async () => {
  const baseline = process.env.BASELINE === '1';
  await new Promise(resolve => mock.listen(apiPort, '127.0.0.1', resolve));
  let browser;
  try {
    browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH, args: ['--no-sandbox','--disable-gpu','--disable-dev-shm-usage'] });
    for (const [app, route, width] of [['hospitality-app','/stay',320], ['retail-app','/boutiques',390]]) {
      const child = await boot(app, webPort);
      let context;
      try {
        const origin = 'http://127.0.0.1:' + webPort;
        context = await browser.newContext({ locale: 'fr-FR', viewport: {width,height:844} });
        await context.route('**/*',r => {
          const request = r.request();
          if (new URL(request.url()).origin !== origin || request.method() !== 'GET') {
            unexpected.push(request.method()+' '+request.url()); return r.abort();
          }
          return r.continue();
        });
        const page = await context.newPage();
        const response = await page.goto(origin + route + '?q=fixture&lang=fr', { waitUntil: 'domcontentloaded', timeout:100000 });
        assert.equal(response.status(),200);
        await page.getByRole('search').waitFor({state:'visible'});
        const colors = await measure(page);
        const visited = await keyboard(page,baseline,colors);
        console.log(JSON.stringify({app,width,colors,visited}));
        if (!baseline) {
          for (const field of colors.input) {
            assert.ok(field.label >=4.5 && field.text >=4.5 && field.placeholder>=4.5 && field.border>=3);
          }
          assert.ok(colors.reset.text>=4.5 && colors.reset.border>=3);
        }
      } finally {
        await context?.close();
        child.kill('SIGTERM');
        await new Promise(resolve => child.once('exit',resolve));
      }
    }
    assert.deepEqual(unexpected,[]);
  } finally { await browser?.close(); mock.close(); }
})().catch(error => { console.error(error); process.exitCode=1; });
