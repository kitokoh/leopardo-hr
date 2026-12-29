import { pathToFileURL } from 'node:url';
import { httpsOrigin } from './plan-surface-release.mjs';
import { careersSurfaceSmokeContract as contract } from './surface-smoke-contracts.mjs';

function pageBody(html) {
  return html.replace(/<script\b[^>]*>[\s\S]*?<\/script\s*>|<!--[\s\S]*?-->/gi, '');
}

function tagCount(html, name) {
  return [...pageBody(html).matchAll(new RegExp(`<${name}\\b`, 'gi'))].length;
}

function requireOneTag(html, name, page) {
  const count = tagCount(html, name);
  if (count !== 1) throw new Error(`${page} : attendu exactement un <${name}>, reçu ${count}.`);
}

function requireOneMarkedTag(html, name, marker, page) {
  const count = [...pageBody(html).matchAll(
    new RegExp(`<${name}\\b(?=[^>]*\\b${marker}(?:\\s|=|>))[^>]*>`, 'gi'),
  )].length;
  if (count !== 1) {
    throw new Error(`${page} : attendu exactement un <${name} ${marker}>, reçu ${count}.`);
  }
}

async function getHtml(url, fetcher) {
  const response = await fetcher(url, {
    headers: { 'accept-language': 'fr', accept: 'text/html' },
    redirect: 'manual',
    signal: AbortSignal.timeout(15_000),
  });
  if (response.status !== 200 || !response.headers.get('content-type')?.includes('text/html')) {
    throw new Error(`${url} : attendu HTTP 200 HTML, reçu ${response.status}`);
  }
  return pageBody(await response.text());
}

function requireSingleChrome(html, page) {
  requireOneMarkedTag(html, 'header', 'data-public-portal-nav', page);
  requireOneTag(html, 'main', page);
  requireOneMarkedTag(html, 'footer', 'data-public-portal-footer', page);
}

function requireSurfaceIdentity(html, page) {
  if (!new RegExp(`<title[^>]*>[^<]*${contract.label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}[^<]*</title>`, 'i').test(html)) {
    throw new Error(`${page} : identité ${contract.label} absente du titre.`);
  }
  if (tagCount(html, 'h1') !== 1) throw new Error(`${page} : attendu exactement un titre principal.`);
}

function requireNoProfessionalSignup(html, page) {
  if (/data-surface-tenant-cta|\/business\/signup(?:[/?#"']|$)/i.test(html)) {
    throw new Error(`${page} : inscription professionnelle inattendue sur le parcours candidat.`);
  }
}

function requireCandidateForm(html) {
  const forms = [...html.matchAll(/<form\b[^>]*>([\s\S]*?)<\/form\s*>/gi)];
  if (forms.length !== 1) throw new Error(`Suivi candidat : attendu exactement un formulaire, reçu ${forms.length}.`);
  const inputs = [...forms[0][1].matchAll(/<input\b[^>]*>/gi)].map(([tag]) => tag);
  const emailInputs = inputs.filter((tag) =>
    /\bid\s*=\s*["']track-email["']/i.test(tag) && /\btype\s*=\s*["']email["']/i.test(tag));
  if (emailInputs.length !== 1 || !/\btype\s*=\s*["']submit["']/i.test(forms[0][1])) {
    throw new Error('Suivi candidat : champ e-mail et action de consultation attendus absents du HTML.');
  }
}

/** Verify the public Khedma directory and candidate form using GET only. */
export async function smokeCareersSurface({ vertical, site }, fetcher = fetch) {
  if (vertical !== 'careers') throw new Error('La recette Khedma exige la verticale careers.');
  const siteOrigin = httpsOrigin(site);
  const directory = new URL(`${contract.directoryPath}?lang=fr`, siteOrigin);
  const candidate = new URL(`${contract.candidatePath}?company=${encodeURIComponent(contract.candidateCompany)}&lang=fr`, siteOrigin);

  const directoryHtml = await getHtml(directory, fetcher);
  requireSurfaceIdentity(directoryHtml, 'Annuaire Khedma');
  requireSingleChrome(directoryHtml, 'Annuaire Khedma');
  requireNoProfessionalSignup(directoryHtml, 'Annuaire Khedma');

  const candidateHtml = await getHtml(candidate, fetcher);
  requireSurfaceIdentity(candidateHtml, 'Suivi candidat Khedma');
  requireSingleChrome(candidateHtml, 'Suivi candidat Khedma');
  requireNoProfessionalSignup(candidateHtml, 'Suivi candidat Khedma');
  requireCandidateForm(candidateHtml);

  return { label: contract.label, directory: directory.href, candidate: candidate.href };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  const [vertical, site] = process.argv.slice(2);
  const verified = await smokeCareersSurface({ vertical, site });
  console.log(`${verified.label}: annuaire et formulaire de suivi vérifiés en GET, sans soumission.`);
  console.log(`directory: ${verified.directory}`);
  console.log(`candidate: ${verified.candidate}`);
}
