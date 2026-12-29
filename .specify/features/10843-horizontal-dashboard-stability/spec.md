# Feature Specification: Parcours horizontaux fiables du dashboard

**Feature Branch**: `fix/horizontal-activation`
**Created**: 2026-12-29
**Status**: Archived — implementation merged in PR #10844; kept for historical acceptance criteria.
**Issue**: #10843

## Problème

Plusieurs pages professionnelles lisent des listes paginées ou des réponses de rapport sans vérifier assez strictement leur forme. Une réponse API invalide peut alors ressembler à un écran vide, une lecture partielle peut être confondue avec le total, et des exports peuvent contenir des champs inutiles ou une formule interprétée par un tableur.

## User stories et critères d’acceptation

### US1 — Parcourir toutes les pages de contrats et formations (P2)

1. Les pages de contrats, de formations et de sessions lisent `current_page` et `last_page` et rendent la page suivante accessible tant qu’il en reste.
2. Une réponse dont les métadonnées de pagination sont absentes, incohérentes ou mal formées produit un état d’erreur visible, jamais une liste vide présentée comme complète.
3. Les pages chargées se fusionnent par identifiant sans doublon; les sessions API ont un ordre déterministe lorsque plusieurs dates de début sont égales.
4. Une panne au chargement d’une page suivante conserve les lignes déjà visibles et permet de réessayer.

### US2 — Compter les inscriptions aux sessions sans charger les inscrits (P2)

1. La liste des sessions renvoie `enrollments_count`, qui exclut le statut `cancelled`.
2. La collection `enrollments` n’est pas incluse dans cette liste; elle peut toujours être incluse dans les parcours qui la chargent explicitement.
3. La pagination, l’ordre stable, le compteur et l’absence de relation chargée sont couverts par un test API.

### US3 — Exporter des rapports RH localisés et sûrs (P2)

1. Les exports pris en charge produisent un CSV UTF-8 avec BOM, fins de ligne CRLF, séparateur adapté et en-têtes dans les quatre locales supportées.
2. Seuls les champs nécessaires au rapport sont projetés; les valeurs numériques restent des nombres exploitables dans un tableur.
3. Les champs textuels sont échappés contre les séparateurs, guillemets et formules de tableur.
4. Une réponse de rapport invalide ou incomplète est refusée au lieu d’être transformée en zéro ou en export vide.
5. Le rapport d’échéance des contrats récupère toutes les pages avant l’export; l’API n’active la pagination que si `page` est fourni et garde la forme historique complète pour les clients existants.
6. `/me/contracts` conserve sa réponse complète sans `page`; l’application RH mobile demande les pages de 50 contrats et refuse les métadonnées incohérentes ou une collection incomplète.

### US4 — Garder le catalogue horizontal cohérent (P2)

1. La garde compare les outils activables de l’API aux deux catalogues du web et du dashboard.
2. La garde détecte les entrées manquantes, doublons, destinations absentes et flags miroirs inconnus.

## Hors périmètre

- Aucun fournisseur tiers ni environnement de production n’est sollicité.
- Aucun déploiement de production n’est demandé.
- Cloudflare Pages a créé automatiquement une prévisualisation de la PR; elle n’est pas le domaine de production.
- La pagination de `/contracts/expiring` est opt-in : sans `page`, la réponse historique complète est conservée; le dashboard demande explicitement les pages pour son export.

## Plan technique

## Architecture

- API HR : `TrainingController::indexSessions` utilise `withCount` filtré sur les inscriptions non annulées, garde la collection non chargée et fixe un ordre `start_date DESC, id DESC` avant pagination.
- API RH self-service : `/me/contracts` garde les filtres société et employé, ordonne `start_date DESC, id DESC`, et n’active `paginate()` que si `page` est fourni; l’application mobile suit toutes les pages et conserve la réponse complète des anciennes API sans métadonnées.
- Dashboard : les pages Contrats et Formation valident la forme des réponses et les métadonnées de page avant mise à jour de l’état; le chargement complémentaire fusionne par ID.
- Rapports : un module pur projette les champs utiles et sérialise les formats CSV localisés; l’export des échéances demande toutes les pages, vérifie la stabilité des métadonnées et refuse un total incomplet.
- Cohérence : la garde compare les sources API, web et dashboard dans le job rapide existant.

## Vérification

- Tests Jest du dashboard pour pagination, reprise après erreur, forme invalide, exports, PDF et parcours transverses.
- Tests Laravel ciblés pour le tri stable, la pagination opt-in des échéances, l’isolation société et l’absence de collection eager-loaded des inscriptions.
- Tests Laravel sur 5 contrats répartis en 3 pages, l’ordre stable et le refus d’un autre employé de la même société et d’un autre tenant; test Flutter sur la lecture des deux pages et le refus d’un total incomplet.
- Validation OpenAPI, garde horizontale, TypeScript et lint dashboard.
- Vérification CI sur le SHA de PR puis sur le commit réellement fusionné; aucun déploiement de production.

## Risques maîtrisés

- Une mutation concurrente des données entre pages peut changer le contenu serveur; l’interface déduplique par ID et refuse des métadonnées incohérentes.
- Une version d’API antérieure peut ignorer `page`; l’application mobile reconnaît l’absence de `meta` et traite ce payload comme la collection historique complète.
- Les indicateurs locaux des contrats restent explicitement marqués comme partiels tant qu’il reste des pages à charger.
- Les en-têtes CSV contiennent uniquement les champs autorisés, pas le salaire ou les clauses des contrats.


## Suivi des tâches

- [x] Qualifier le travail existant de `fix/horizontal-activation` avec issue, critères et périmètre.
- [x] Ajouter la validation fail-closed des métadonnées de page.
- [x] Rendre le tri des sessions déterministe et vérifier les comptes d’inscription avec pagination.
- [x] Paginer opt-in les échéances de contrat et parcourir toutes les pages avant l’export dashboard, sans casser la réponse historique.
- [x] Paginer opt-in `/me/contracts` et faire parcourir toutes les pages par le client RH mobile, sans casser les réponses de l’API antérieure.
- [x] Documenter `page`, `per_page` et `enrollments_count` dans OpenAPI.
- [x] Documenter le comportement dans CHANGELOG et les décisions dans la spec.
- [x] Ajouter les cas Jest de métadonnées absentes/incohérentes, pages multiples Contrats/Formation et en-têtes CSV des quatre locales.
- [ ] Exécuter les tests et gardes ciblés, puis corriger tout rouge.
- [x] Synchroniser la branche avec `origin/main`, examiner le diff final et pousser.
- [x] Ouvrir la PR brouillon `Closes #10843`.
- [ ] Attendre les checks requis verts sur le SHA de la PR.
- [ ] Vérifier les résultats post-merge sur le SHA réellement fusionné; ne déclencher aucun déploiement.


## Audit initial des douze outils horizontaux

23 décembre 2026, actualisé le 26 décembre · Tableau de bord professionnel · Base locale 92c5536c0

## Décision de recette

Les tests de composants couvrent les actions et les erreurs décrites ci-dessous. La recette sur un tenant de test reste ouverte. Une disparition du bouton après un clic, un code HTTP 200 ou un compte rendu de test sans assertion sur le résultat ne suffisent pas à valider un parcours.

Les références du marché servent à prioriser les usages. Les écarts concernent les écrans et chemins inspectés. Une fonction peut déjà exister dans un autre espace de la suite.

## Parcours et contrôles à poursuivre

| Module | Défaut traité et preuve locale | Critère de recette restant |
| --- | --- | --- |
| Employés | Les réponses invalides de l’annuaire et les pannes de départements ne doivent plus afficher un effectif nul. Tests de création salarié et manager, invitations et renvoi. | Créer deux collaborateurs dans des départements différents, accepter une invitation puis vérifier les droits réels après reconnexion. Contrôler le cas de plus de 100 départements. |
| Pointage | La vue manager ignorait les pages après les 50 premières lignes. La navigation se fonde sur les métadonnées de l’API. Une collection invalide ne produit plus un faux pointage personnel. | Sur 51 employés, retrouver le 51e et rapprocher les heures de deux sessions le même jour. Vérifier les horaires de nuit et les fuseaux du site. |
| Absences | La réponse doit identifier la demande et sa décision. Une autre ligne déjà approuvée suffisait à faire passer l’ancien test. L’employé ne voit plus les actions du manager. Une erreur de relecture après création reste visible. | Contrôler les soldes avant et après acceptation, le motif de refus, les demandes simultanées et le chevauchement avec un pointage. |
| Contrats | Une panne se distingue d’une liste vide. Seuls les contrats actifs sont comptés parmi les échéances proches. Le nom est lu dans la relation employee. Les pages suivantes restent accessibles après une panne et la recherche utilise les lignes déjà chargées. | Tester fin de contrat le jour même, renouvellement et rappel. Parcourir toutes les pages avant de considérer les compteurs comme des totaux d’entreprise. |
| Paie | Le bulletin et les cycles utilisent leur devise ou celle de l’entreprise. Les montants décimaux sont additionnés numériquement. Les pages suivantes sont accessibles. Validation, verrouillage et réouverture suivent les rôles principal et comptable. Un barème provisoire exige une confirmation explicite. La réouverture envoie le motif requis. | Vérifier calcul, validation, clôture puis réouverture dans deux pays avec un jeu de référence approuvé. Rapprocher bulletins et écritures. Contrôler le journal serveur et le refus direct d’une validation par les RH. |
| Formation | Un échec de chargement des sessions ne reste plus en cache comme une liste vide. La relance cible le cours concerné. Les cours et les sessions ont une pagination distincte. Le serveur compte les inscriptions hors annulations sans envoyer les fiches des participants. | Vérifier les sessions au-delà des 50 premiers cours, les inscriptions, la présence, la certification et sa visibilité dans la fiche salarié. |
| Rapports | Contrôle de la signature et de la fin du PDF avant téléchargement. Rejet des réponses JSON d’erreur explicites. Le message indique le lancement du téléchargement. | Ouvrir les fichiers produits par le serveur et rapprocher les totaux. Vérifier dans le tableur cible les séparateurs locaux et les arrondis. Les cinq rapports JSON proposent aussi le CSV. Le rapport de présence reste au format PDF. |
| Comptabilité | Deux appels et deux invitations à activer pouvaient coexister. Une seule lecture alimente désormais la liste des étapes. L’échec permet une relance. | Vérifier la reprise après interruption, l’absence de double facture exemple, le rapprochement et la préservation des écritures à la clôture. |
| CRM | Le pipeline utilise currency et expected_close_date du serveur et permet de dépasser 100 opportunités. Les refus de l’API sont séparés des pannes de transport. | Vérifier le changement d’étape persistant, les responsabilités et les prévisions par date et devise. Le pipeline inspecté reste une vue de lecture. |
| Marketing | Un bilan hebdomadaire incomplet pouvait faire disparaître la page. L’erreur reste dans sa carte. Les chiffres partiels sont signalés. | Publier sur un compte de test uniquement, rapprocher statut du fournisseur et statut local, puis simuler un échec et une relance sans doublon. |
| Vitrine | Le retour de publication doit indiquer published et le retrait draft. Une erreur de lecture ne propose plus de créer un second site. Un jeton vide est refusé. | Tester en navigation privée le brouillon, la prévisualisation, la publication et le retrait. Vérifier la route publique sur le bon domaine et l’expiration du jeton. |
| Caméras | Le test RTSP lit data.ok et data.skipped. Une réponse vide ou un contrôle ignoré n’est plus annoncé comme un flux joignable. | Brancher une caméra de test autorisée, couper puis rétablir le flux. Vérifier lecture vidéo, horodatage du dernier contrôle et alerte de déconnexion. |

## Ordre recommandé

1. Avant mise en service, vérifier sur données de test le lien contrat, temps travaillé, congés et paie. Documenter chaque écart de montant et vérifier les refus de rôle côté serveur.
2. Avant présentation client, vérifier les sorties PDF et tableur, les listes volumineuses et les parcours en français, anglais, turc et arabe. Des libellés français restent présents dans plusieurs écrans.
3. Avant ouverture des intégrations, exécuter le test de publication et le test caméra avec les services de test correspondants. Ne pas interpréter un test ignoré comme une disponibilité.

## Repères produit

- [Contrats dans Odoo](https://www.odoo.com/documentation/19.0/applications/hr/payroll/contracts.html) et [conflits des temps de travail](https://www.odoo.com/documentation/19.0/applications/hr/payroll/work_entries.html) pour les contrôles avant paie.
- [Formation des salariés](https://www.odoo.com/documentation/19.0/applications/hr/employees/learning.html) pour les présences et certifications sur la fiche individuelle.
- [Rapports comptables](https://www.odoo.com/documentation/19.0/applications/finance/accounting/reporting.html) pour le détail et les exports PDF et XLSX.
- [Prévisions commerciales](https://www.odoo.com/documentation/19.0/applications/sales/crm/performance/expected_revenue_report.html) pour la date de clôture et les montants attendus.
- [Marketing social](https://www.odoo.com/documentation/19.0/applications/marketing/social_marketing.html) et [publication de pages](https://www.odoo.com/documentation/19.0/applications/productivity/ai/webpage.html) pour le suivi des contenus et leur visibilité.
- [AXIS Camera Station](https://help.axis.com/en-us/axis-camera-station-5) pour la supervision de l’état des dispositifs.

## Portée des mesures

Les pages React ont été montées dans Edge avec un routeur de test et des réponses HTTP simulées. Cette vérification exclut la mise en page complète de Next.js, l’authentification réelle, les transactions PostgreSQL et les services externes. Les tests PHP indépendants de la base exécutent du code du dépôt local. Le lot ne modifie aucun calcul de paie du serveur.

Depuis front/dashboard, relancer les contrôles ciblés avec Jest et TypeScript.

```sh
node node_modules/jest/bin/jest.js --runInBand 'report-csv|horizontal-workflows|modules-page|layout-|employees-page|absences-page|cameras-page|accounting/'
node node_modules/typescript/bin/tsc --noEmit --incremental false
```

## Contrôles complémentaires du 26 décembre

- Les 12 écrans ont été chargés dans Edge hors ligne. Les requêtes du navigateur ont reçu des réponses simulées. Deux fichiers CSV et un JSON ont été téléchargés et relus. Les assertions ont vérifié le montant décimal de la paie, le nom du salarié, l’extension et l’absence des champs de salaire et de clauses dans le CSV des échéances.
- Le serveur de formation a fait l’objet d’un contrôle distinct. Le contrôleur Laravel et sa ressource ont été exécutés sur une base SQLite en mémoire avec deux sessions. Sur la première page, deux inscriptions sur trois ont été comptées, la troisième étant annulée. La deuxième page a renvoyé zéro. Aucun détail de participant n’était transmis. Un cours d’une autre entreprise a renvoyé 404. Le test de fonctionnalité PostgreSQL ajouté au dépôt reste à exécuter en CI.
- Les erreurs de lecture restent distinguées d’une liste vide. Les boutons de chargement étendent progressivement la liste. Les filtres et indicateurs locaux ne couvrent pas encore les lignes qui restent à charger.
- Les exports CSV de paie, de congés, d’effectifs, de formation et de contrats ont des en-têtes en français, anglais, turc et arabe. Les codes métier des lignes restent ceux du serveur. Le CSV ne remplace pas le JSON d’origine, qui conserve tous les champs renvoyés par l’API. Choisir le CSV pour une liste limitée aux échéances.
- Le rapport d’effectif distingue les employés actifs des ventilations par contrat. Un salarié ayant plusieurs contrats peut apparaître dans plusieurs groupes. Éviter de totaliser les catégories entre elles.
