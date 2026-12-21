/**
 * Origine du back-office (`front/dashboard`) lue à l'exécution.
 *
 * `DASHBOARD_APP_URL` (variable serveur, non inlinée au build) prime sur
 * `NEXT_PUBLIC_DASHBOARD_APP_URL`, puis sur l'origine de production. Les
 * vitrines publiques s'en servent pour construire le lien de connexion du
 * professionnel vers la page de connexion unique du back-office.
 */
export const DEFAULT_DASHBOARD_APP_ORIGIN = 'https://app.leopardo-rh.com';

export function getDashboardAppOrigin(): string {
  const raw =
    process.env.DASHBOARD_APP_URL ||
    process.env.NEXT_PUBLIC_DASHBOARD_APP_URL ||
    DEFAULT_DASHBOARD_APP_ORIGIN;

  return raw.replace(/\/+$/, '');
}

// Fallbacks for the two independent apps while their custom domains are pending.
// The main portal and other verticals retain their current URL behavior.
const TEMPORARY_PORTAL_ORIGIN = 'https://leopardo-web-prod.leopardo-prod.workers.dev';
const TEMPORARY_DASHBOARD_ORIGIN = 'https://leopardo-dashboard-prod.leopardo-prod.workers.dev';

function readOrigin(value?: string): string | undefined {
  if (!value) return undefined;
  try {
    const url = new URL(value);
    const httpLoopback = url.protocol === 'http:' &&
      ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
    if (
      (url.protocol !== 'https:' && !httpLoopback) ||
      url.username || url.password || url.pathname !== '/' || url.search || url.hash
    ) return undefined;
    return url.origin;
  } catch {
    return undefined;
  }
}

/** Read only trusted deployment config; never infer cross-origin links from Host. */
export function getSurfaceTenantOrigins(vertical: string): {
  signupOrigin?: string;
  dashboardOrigin: string;
} {
  const standalone = (vertical === 'restaurant' || vertical === 'travel') &&
    process.env.NEXT_PUBLIC_STANDALONE_TENANT_SURFACE === vertical;
  if (!standalone) return { dashboardOrigin: getDashboardAppOrigin() };

  return {
    signupOrigin:
      readOrigin(process.env.PORTAL_APP_URL) ??
      readOrigin(process.env.NEXT_PUBLIC_PORTAL_APP_URL) ??
      TEMPORARY_PORTAL_ORIGIN,
    dashboardOrigin:
      readOrigin(process.env.DASHBOARD_APP_URL) ??
      readOrigin(process.env.NEXT_PUBLIC_DASHBOARD_APP_URL) ??
      TEMPORARY_DASHBOARD_ORIGIN,
  };
}
