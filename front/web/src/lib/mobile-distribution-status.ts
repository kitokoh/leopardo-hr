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
 * Dernière observation — run `40677191254` (2026-10-28) :
 *   - `Distribute employee to Firebase`  → success
 *   - `Distribute manager to Firebase`   → success
 *   - `Distribute platform_admin to Firebase` → success
 *   - `Distribute hr to Firebase`        → success
 *
 * Les quatre canaux sont verts : la table est donc VIDE. Un slug absent n'est
 * pas « en échec » (voir `isDistributionFailed`) — c'est exactement la
 * sémantique voulue ici. La garde `mobile-distribution-status-guard.yml`
 * échouait sur une déclaration périmée (`employee`/`manager` encore `failed`
 * alors que le run du 2026-10-28 est vert) : c'est cette déclaration qui était
 * fausse, pas le canal.
 *
 * Seules les apps dont le canal est un build natif distribué (Firebase/store)
 * figurent ici. Les apps servies par un simple lien web ne sont JAMAIS
 * concernées (critère d'acceptation #8628).
 */
export const MOBILE_DISTRIBUTION_STATUS: Record<string, MobileChannelState> = {
  // Observation du run `47624909436` (2026-12-06T07:51) : le job
  // « Distribute manager to Firebase » est ROUGE (les 18 autres canaux sont
  // verts). La table le déclarait vert sur la base du run `46997172355`
  // (2026-12-02) : c'est cette déclaration qui est redevenue fausse, pas le
  // canal — la garde `mobile-distribution-status-guard.yml` le signale
  // (« canal EN ÉCHEC en CI mais déclaré ok »). On déclare donc `manager`
  // en échec : la fiche ne doit pas annoncer une app non distribuable
  // (règle d'honnêteté #6697).
  // Observation du run `44523068667` (2026-11-19T12:21) : `employee`,
  // `manager`, `platform_admin` et `hr` sont VERTS ; seul `accounting` est en
  // échec, à l'étape « Resolve Firebase distribution readiness » — le
  // `google-services.json` restauré ne déclare aucun client Android pour
  // `com.leopardo.accounting` (#9492). La table déclarait encore les quatre
  // canaux verts comme `failed` sur la base du run `42762379168`
  // (2026-11-10) : c'est cette déclaration qui était devenue fausse, pas les
  // canaux — la garde `mobile-distribution-status-guard.yml` le signalait.
  //
  // Conséquence assumée : `isDistributionHealthy()` rend `false` pour
  // `accounting-mobile` uniquement, donc le catalogue le requalifie en
  // `not_distributed` et n'affiche plus de bouton d'installation vers un
  // build inexistant (règle d'honnêteté #6697). Les quatre autres canaux
  // étant réellement verts, leurs fiches peuvent de nouveau annoncer l'app.
  //
  // `unknown` et non `failed` : le canal n'est pas cassé, il n'EXISTE pas
  // encore — l'app Android n'est pas enregistrée dans le projet Firebase
  // (#9492). Le workflow sort en skip explicite pour ce canal, donc un
  // `failed` mentirait sur la nature du problème. `unknown` reste
  // fail-closed : non publiable, exactement comme `failed`.
  'accounting-mobile': 'unknown',
  // Observation du run `47624909436` (2026-12-06T07:51) : le job
  // « Distribute manager to Firebase » est de nouveau EN ÉCHEC. La table ne
  // déclarait plus `manager` (retiré sur la base du run `46997172355` du
  // 2026-12-02, vert) : c'est cette absence qui est devenue fausse, pas le
  // canal — la garde `mobile-distribution-status-guard.yml` le signalait
  // (« canal EN ÉCHEC en CI mais déclaré ok »).
  //
  // Conséquence assumée : `isDistributionHealthy()` rend `false` pour
  // `manager`, donc le catalogue le requalifie en `not_distributed` et
  // n'affiche plus de bouton d'installation vers un build inexistant
  // (règle d'honnêteté #6697). On ne sur-promet jamais un canal rouge.
  // Observation du run `45984755280` (2026-11-27T10:45) : les ONZE canaux sont
  // VERTS, `hr` compris (« Distribute hr to Firebase » → success). La table
  // déclarait encore `hr-mobile` en `failed` sur la base d'un échec transitoire
  // du même run (conclusion `failure` relevée à 10:47:55) : c'est cette
  // déclaration qui était devenue fausse, pas le canal — la garde
  // `mobile-distribution-status-guard.yml` le signalait (« canal VERT en CI
  // mais déclaré failed »).
  //
  // Conséquence : `isDistributionHealthy()` rend de nouveau `true` pour
  // `hr-mobile`, donc le catalogue peut annoncer l'app. La règle d'honnêteté
  // #6697 reste respectée : le canal est réellement vert, vérifié sur le run
  // de référence.
  //
  // Observation du run `46997172355` (2026-12-02T23:43) : le job
  // « Distribute manager to Firebase » est de nouveau VERT. La table
  // déclarait `manager` en `failed` sur la base du run `46677689010`
  // (2026-12-01) : c'est cette déclaration qui était devenue fausse, pas le
  // canal — la garde `mobile-distribution-status-guard.yml` le signalait
  // (« canal VERT en CI mais déclaré failed »). On retire donc l'entrée :
  // `manager` est réellement vert, la fiche peut annoncer l'app (#6697).
  //
  // Observation du run `47489216285` (2026-12-05T06:29) : `employee`,
  // `manager`, `hr` et `platform_admin` sont de nouveau VERTS — le correctif
  // #10233 (`app_spacing.dart` de nouveau versionné) a rétabli les quatre
  // builds Flutter. La table les déclarait encore `failed` sur la base du run
  // `47390085035` (2026-12-04) : c'est cette déclaration qui était devenue
  // fausse, pas les canaux — la garde
  // `mobile-distribution-status-guard.yml` le signalait (« canal VERT en CI
  // mais déclaré failed »). On retire donc les quatre entrées : les canaux
  // sont réellement verts, les fiches peuvent annoncer les apps (#6697).
  //
  // Conséquence : `isDistributionHealthy()` rend de nouveau `true` pour ces
  // quatre apps. La règle d'honnêteté #6697 reste respectée — le canal est
  // réellement vert, vérifié sur le run de référence.
  //
  // Observation du run `47624909436` (2026-12-06T07:51) : le job
  // « Distribute manager to Firebase » est de nouveau ROUGE, à l'étape
  // « Build release APK for staging ». Cause racine : `stock_screen.dart`
  // (leopardo_core) référence 9 clés de localisation (`stockMobileLabel`,
  // `stockMobileScan`, `stockMobileScanHint`, `stockMobileCreateProduct`,
  // `stockMobileNewProductName`, `stockMobileBarcode`, `stockMobileCreate`,
  // `stockMobileUnitCostHint`, `stockMobileNoProducts`) absentes des 4 ARB,
  // donc `flutter gen-l10n` ne génère pas les getters et la compilation Dart
  // échoue (11 erreurs « The getter '...' isn't defined »). Les 18 autres
  // canaux sont VERTS sur ce même run.
  //
  // On déclare donc `manager` en `failed` : la fiche ne doit pas annoncer une
  // app dont le build ne se produit pas (#6697). L'entrée sera retirée dès
  // que le correctif des ARB aura rendu le canal vert — c'est la garde
  // `mobile-distribution-status-guard.yml` qui le signalera (« canal VERT en
  // CI mais déclaré failed »).
  //
  // Observation du run `47675096191` (2026-12-06T16:46, sha `8f431d5d1`) : le
  // correctif des ARB `stockMobile*` est en place et « Distribute manager to
  // Firebase » est de nouveau VERT — les 19 canaux du run sont `success`.
  // L'entrée `manager` est donc retirée : la déclaration `failed` était devenue
  // périmée, et la garde le signalait à juste titre. La règle d'honnêteté
  // #6697 reste respectée — le canal est réellement vert, vérifié sur le run
  // de référence.
  //
  // Observation du run `47746426043` (2026-12-07T04:02) : les jobs
  // « Distribute hr to Firebase », « Distribute employee to Firebase » et
  // « Distribute manager to Firebase » sont EN ÉCHEC, tous à l'étape
  // « Build release APK for staging ». Cause racine unique : `auth_provider.dart`
  // (leopardo_core) référençait un champ `_startupAuthTimer` inexistant dans le
  // bloc `catch` de `checkAuth()` (reliquat de #10312), ce qui cassait la
  // compilation Dart des trois apps. La table ne déclarait plus ces canaux
  // (retirés sur la base de runs antérieurs verts) : c'est cette absence qui
  // est devenue fausse, pas les canaux — la garde
  // `mobile-distribution-status-guard.yml` le signalait (« canal EN ÉCHEC en CI
  // mais déclaré ok »).
  //
  // #10450 / #10457 — les 15 canaux SANS client Firebase.
  //
  // Mesure sur le run `47849880102` (2026-12-07T15:06) : 19 jobs verts, mais
  // seuls 4 ont reellement execute `Build release APK for staging`. Les 15
  // autres sortaient en `exit 0` avec TOUTES leurs etapes de build `skipped` :
  // une coche verte identique a celle d'une distribution reussie.
  //
  // Ces apps n'ont ni `android/app/google-services.json` ni le plugin
  // `com.google.gms.google-services` : le projet Firebase ne les connait pas.
  // On les declare `unknown` (fail-closed, non publiables) plutot que de les
  // laisser absentes — une absence vaut `ok` pour `isDistributionHealthy()`,
  // donc le catalogue aurait continue d'annoncer un canal inexistant.
  //
  // Leur job sort desormais en `skipped` (gris) et non plus en succes vert.
  // Pour activer un canal : enregistrer l'app dans Firebase, regenerer
  // `GOOGLE_SERVICES_JSON`, committer le `google-services.json` + le plugin,
  // puis retirer `firebase_channel: false` de la matrice. Suivi : #10450.
  'travel-agent-mobile': 'unknown',
  'public-mobile': 'unknown',
  'pos-retail-mobile': 'unknown',
  'pos-restaurant-mobile': 'unknown',
  'restaurant-mobile': 'unknown',
  'retail-mobile': 'unknown',
  'hospitality-mobile': 'unknown',
  'trade-mobile': 'unknown',
  'travel-mobile': 'unknown',
  'pharmacy-mobile': 'unknown',
  'mobility-mobile': 'unknown',
  'careers-mobile': 'unknown',
  // `marketing-mobile` et `cameras-mobile` sont deja servis par le catalogue
  // (`software-catalog.ts`) : sans cette declaration ils restaient annonces
  // comme installables alors qu'aucun APK n'est produit.
  'marketing-mobile': 'unknown',
  'cameras-mobile': 'unknown',
  // #10495 — les 4 canaux qui ONT un client Firebase et dont le job sort en
  // `success` (run `48393022533`, 2026-12-09 : `Distribute employee/manager/hr/
  // platform_admin to Firebase` tous verts). Absents de cette table, ils
  // valaient `ok` PAR DEFAUT : le catalogue pouvait annoncer leur installation
  // sans qu'aucune déclaration ne porte cet etat, et `hr-mobile`/
  // `platform-admin` n'etaient meme pas mappes par
  // `check-mobile-distribution-status.py` — la garde #8628 ne les comparait
  // donc jamais a la realite. On les declare explicitement.
  employee: 'ok',
  manager: 'ok',
  'hr-mobile': 'ok',
  // Run `50003946093` sur main (2026-12-17) : le job a échoué pendant le
  // téléchargement d'artefacts Gradle après ses reprises. En attendant un
  // nouveau succès de distribution autorisé, l'état reste fail-closed afin
  // que le catalogue ne propose pas un APK qui n'a pas été produit.
  'platform-admin': 'failed',
  // Apps mobiles servies par `mobileTargets()` mais qui n'ont AUCUN job dans
  // `mobile-distribute-main.yml` : aucune mesure n'existe, donc `unknown`
  // (fail-closed, non publiable). Les declarer evite que le catalogue annonce
  // leur installation sur la base d'un silence.
  'restaurant-server': 'unknown',
  'travel-agent': 'unknown',
};

/** Référence du run CI qui a produit l'état ci-dessus (traçabilité). */
export const MOBILE_DISTRIBUTION_STATUS_SOURCE = 'mobile-distribute-main.yml@48393022533';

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
