/**
 * BOS-A-05 / #8628 — source de vérité VERSIONNÉE de l'état réel des canaux de
 * distribution mobile.
 *
 * Le catalogue « Mon Logiciel » dérivait le statut d'une application de ses
 * cibles DÉCLARÉES (`softwareAvailability()`), jamais de l'état réel du canal.
 * Un job CI `Distribute <app> to Firebase` pouvait donc être rouge en
 * permanence pendant que la fiche affichait « accès pilote » avec un bouton
 * d'installation : la règle d'honnêteté #6697 était contournée par un job CI
 * rouge, et un client cliquait vers un build qui n'existe pas.
 *
 * Ce fichier est la source unique consultée par `softwareAvailability()` et
 * `mobileTargets()`. Il est **alimenté par la CI** : le workflow
 * `mobile-distribution-status-guard.yml` compare son contenu au dernier run de
 * `mobile-distribute-main.yml` et échoue si un canal déclaré `ok` est en
 * réalité en échec (ou l'inverse). Un état ne peut donc pas pourrir en
 * silence — c'est la garde qui rend la déclaration vérifiable.
 *
 * `unknown` est volontairement traité comme NON publiable : on ne sur-promet
 * jamais un canal dont on ne connaît pas l'état (fail-closed, même exigence
 * que `isOfflineClaimed()`).
 */

export type MobileChannelState = 'ok' | 'failed' | 'unknown';

/**
 * État observé du canal de distribution, par slug d'application du catalogue.
 *
 * Provenance : dernier run de `mobile-distribute-main.yml` sur `main`.
 *
 * Dernière observation — run `47390085035` (2026-12-04T17:43), mesurée par
 * `python3 dev-hub/tools/check-mobile-distribution-status.py` :
 *   - `Distribute employee to Firebase`     → failure
 *   - `Distribute manager to Firebase`      → failure
 *   - `Distribute hr to Firebase`           → failure
 *   - `Distribute platform_admin to Firebase` → failure
 *
 * Les quatre canaux natifs sont donc RÉELLEMENT en échec : les déclarer `ok`
 * (ou les omettre) ferait annoncer par la fiche une application dont le build
 * n'existe pas — exactement le mensonge que #6697 interdit. La garde
 * `mobile-distribution-status-guard.yml`, requise sur `main`, le refusait
 * (« canal EN ÉCHEC en CI mais déclaré ok »), ce qui bloquait TOUTE fusion :
 * la déclaration était périmée, pas les canaux.
 *
 * Conséquence assumée : `isDistributionHealthy()` rend `false` pour ces quatre
 * slugs, donc le catalogue les requalifie en `not_distributed` et n'affiche
 * plus de bouton d'installation vers un build inexistant. Dès qu'un run de
 * `mobile-distribute-main.yml` repasse au vert, **retirer** l'entrée
 * correspondante (et mettre à jour `MOBILE_DISTRIBUTION_STATUS_SOURCE`) — la
 * garde signale l'inverse (« canal VERT en CI mais déclaré failed »).
 *
 * Seules les apps dont le canal est un build natif distribué (Firebase/store)
 * figurent ici. Les apps servies par un simple lien web ne sont JAMAIS
 * concernées (critère d'acceptation #8628).
 */
export const MOBILE_DISTRIBUTION_STATUS: Record<string, MobileChannelState> = {
  // Observation du run `44523068667` (2026-11-19T12:21) : `accounting` est en
  // échec à l'étape « Resolve Firebase distribution readiness » — le
  // `google-services.json` restauré ne déclare aucun client Android pour
  // `com.leopardo.accounting` (#9492).
  //
  // `unknown` et non `failed` : le canal n'est pas cassé, il n'EXISTE pas
  // encore — l'app Android n'est pas enregistrée dans le projet Firebase
  // (#9492). Le workflow sort en skip explicite pour ce canal, donc un
  // `failed` mentirait sur la nature du problème. `unknown` reste
  // fail-closed : non publiable, exactement comme `failed`.
  'accounting-mobile': 'unknown',
  // Run `47390085035` (2026-12-04T17:43) — mesuré, les quatre canaux natifs
  // sont en échec. Un canal observé en échec et déclaré `ok`/absent bloque
  // la garde requise et donc toutes les fusions.
  'employee': 'failed',
  'manager': 'failed',
  'hr-mobile': 'failed',
  'platform-admin': 'failed',
};

/** Référence du run CI qui a produit l'état ci-dessus (traçabilité). */
export const MOBILE_DISTRIBUTION_STATUS_SOURCE = 'mobile-distribute-main.yml@47390085035';

/**
 * Le canal de distribution de cette application est-il en échec connu ?
 *
 * Un slug absent de la table n'est PAS en échec : il n'a simplement pas de
 * canal natif suivi (lien web, ou app sans distribution publique).
 */
export function isDistributionFailed(slug: string): boolean {
  return MOBILE_DISTRIBUTION_STATUS[slug] === 'failed';
}

/**
 * Le canal est-il d'état INCONNU ? Traité comme non publiable (fail-closed).
 */
export function isDistributionUnknown(slug: string): boolean {
  return MOBILE_DISTRIBUTION_STATUS[slug] === 'unknown';
}

/**
 * Le canal peut-il être annoncé comme disponible (publié ou pilote) ?
 * Faux dès que l'état est `failed` ou `unknown`.
 */
export function isDistributionHealthy(slug: string): boolean {
  return !isDistributionFailed(slug) && !isDistributionUnknown(slug);
}
