import { pathToFileURL } from 'node:url';

function origin(value, local, key) {
  let url;
  try { url = new URL(value); } catch { throw new Error('Adresse manquante ou invalide pour ' + key); }
  if ((value !== url.origin && value !== url.origin + '/') ||
      (local ? url.protocol !== 'http:' || url.hostname !== 'localhost' : url.protocol !== 'https:')) {
    throw new Error('Origine invalide pour ' + key);
  }
  return url.origin;
}

// No implicit production target. Local mode ignores deployment variables.
export function targets(local, env) {
  const site = origin(local ? 'http://localhost:3020' : env.VERINOX_PUBLIC_URL, local, 'VERINOX_PUBLIC_URL');
  const customer = origin(local ? 'http://localhost:3021' : env.VERINOX_CONSOLE_ORIGIN, local, 'VERINOX_CONSOLE_ORIGIN');
  const operator = origin(local ? 'http://localhost:3022' : env.VERINOX_ADMIN_ORIGIN, local, 'VERINOX_ADMIN_ORIGIN');
  const base = local ? 'http://localhost:8000/api/v1' : env.VERINOX_API_URL;
  if (!base || !base.endsWith('/api/v1')) throw new Error('VERINOX_API_URL doit se terminer par /api/v1');
  const api = origin(base.slice(0, -7), local, 'VERINOX_API_URL');
  if (base !== api + '/api/v1') throw new Error('Chemin API invalide');
  if (new Set([site, customer, operator]).size !== 3) throw new Error('Les trois interfaces doivent avoir des origines distinctes.');
  if (!local && ((env.VERINOX_PUBLIC_ORIGIN && origin(env.VERINOX_PUBLIC_ORIGIN, false, 'VERINOX_PUBLIC_ORIGIN') !== site)
    || (env.VERINOX_CONSOLE_URL && origin(env.VERINOX_CONSOLE_URL, false, 'VERINOX_CONSOLE_URL') !== customer))) {
    throw new Error('Les origines et les liens configurés ne concordent pas.');
  }
  return { site, customer, operator, api, local };
}

function ready(payload, local) {
  const checks = payload?.checks;
  return payload?.status === 'ok' && Array.isArray(payload.failed_checks) && payload.failed_checks.length === 0
    && Array.isArray(payload.degraded_checks) && payload.degraded_checks.length === 0
    && checks?.database?.ok === true && checks?.redis?.ok === true && checks?.queue?.ok === true
    && checks?.mail?.ok === true
    && (!local || (checks.redis.status === 'pong' && checks.queue.driver === 'redis'));
}

export async function inspect({ site, customer, operator, api, local }, request = fetch) {
  const results = [];
  async function check(name, url, validate, timeout = 30000) {
    let response;
    let ok = false;
    let reason = '';
    try {
      response = await request(url, {
        method: 'GET', redirect: 'manual', credentials: 'omit', cache: 'no-store',
        signal: AbortSignal.timeout(timeout),
      });
      ok = await validate(response);
      if (!ok) reason = 'réponse inattendue (HTTP ' + response.status + ')';
    } catch (error) {
      const code = error?.cause?.code;
      if (error?.name === 'TimeoutError') reason = 'délai dépassé';
      else if (code === 'ENOTFOUND' || code === 'EAI_AGAIN') reason = 'résolution DNS impossible';
      else if (code === 'ECONNREFUSED') reason = 'connexion refusée';
      else reason = 'connexion ou réponse invalide';
    } finally {
      if (response?.body && !response.bodyUsed) await response.body.cancel().catch(() => {});
    }
    results.push({ name, ok, reason });
  }

  const page = (...markers) => async response => {
    if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) return false;
    const html = await response.text();
    return markers.every(marker => html.includes(marker));
  };
  const redirect = (from, status, to) => response => {
    const location = response.headers.get('location');
    return response.status === status && !!location && new URL(location, from).href === to;
  };
  await check('Vitrine', site + '/', page('data-verinox-site-header="true"', 'href="/panel"'));
  await check('Accès client', customer + '/giris', page('Güvenli müşteri paneli', new URL(customer).host, 'href="/site"', 'noindex'));
  await check('Accès opérateur', operator + '/giris', page('OPÉRATIONS PRIVÉES', 'MFA', 'href="/site"', 'noindex'));
  await check('Ancien panel', site + '/panel', redirect(site, 308, customer + '/'));
  await check('Factures historiques', site + '/panel/faturalar', redirect(site, 308, customer + '/legacy/invoices'));
  await check('Retour après connexion', customer + '/legacy/invoices', redirect(customer, 307, customer + '/giris?returnTo=%2Flegacy%2Finvoices'));
  await check('Compte privé', customer + '/hesap', redirect(customer, 307, customer + '/giris'));
  await check('Opérations privées', operator + '/operations', redirect(operator, 307, operator + '/giris'));
  await check('Retour client', customer + '/site', redirect(customer, 307, site + '/'));
  await check('Retour opérateur', operator + '/site', redirect(operator, 307, site + '/'));
  await check('Contact', customer + '/site/contact', redirect(customer, 307, site + '/kurumsal/iletisim'));
  await check('Réponse API', api + '/up', response => response.status === 200, 60000);
  await check('Base, cache, file et messagerie', api + '/api/v1/health/ready',
    async response => response.status === 200 && ready(await response.json(), local), 60000);
  return results;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    const mode = process.argv[2];
    if (process.argv.length !== 3 || !['--local', '--https'].includes(mode)) {
      throw new Error('Choisir --local ou --https.');
    }
    const results = await inspect(targets(mode === '--local', process.env));
    for (const { name, ok, reason } of results) console.log(ok ? 'OK  ' + name : 'ÉCHEC  ' + name + ' — ' + reason);
    console.log(results.filter(result => result.ok).length + '/' + results.length + ' contrôles réussis.');
    if (results.some(result => !result.ok)) process.exitCode = 1;
  } catch (error) {
    console.error(error.message);
    process.exitCode = 2;
  }
}
