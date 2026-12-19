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
