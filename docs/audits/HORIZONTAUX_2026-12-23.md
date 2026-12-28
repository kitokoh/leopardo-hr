# Leopardo — Revue des douze outils horizontaux

23 décembre 2026 · Tableau de bord professionnel · Base locale 92c5536c0

## Décision de recette

Les tests de composants couvrent les actions et les erreurs décrites ci-dessous. La recette sur un tenant de test reste ouverte. Une disparition du bouton après un clic, un code HTTP 200 ou un compte rendu de test sans assertion sur le résultat ne suffisent pas à valider un parcours.

Les références du marché servent à prioriser les usages. Les écarts concernent les écrans et chemins inspectés. Une fonction peut déjà exister dans un autre espace de la suite.

## Parcours et contrôles à poursuivre

| Module | Défaut traité et preuve locale | Critère de recette restant |
| --- | --- | --- |
| Employés | Les réponses invalides de l’annuaire et les pannes de départements ne doivent plus afficher un effectif nul. Tests de création salarié et manager, invitations et renvoi. | Créer deux collaborateurs dans des départements différents, accepter une invitation puis vérifier les droits réels après reconnexion. Contrôler le cas de plus de 100 départements. |
| Pointage | La vue manager ignorait les pages après les 50 premières lignes. La navigation se fonde sur les métadonnées de l’API. Une collection invalide ne produit plus un faux pointage personnel. | Sur 51 employés, retrouver le 51e et rapprocher les heures de deux sessions le même jour. Vérifier les horaires de nuit et les fuseaux du site. |
| Absences | La réponse doit identifier la demande et sa décision. Une autre ligne déjà approuvée suffisait à faire passer l’ancien test. L’employé ne voit plus les actions du manager. Une erreur de relecture après création reste visible. | Contrôler les soldes avant et après acceptation, le motif de refus, les demandes simultanées et le chevauchement avec un pointage. |
| Contrats | Une panne se distingue d’une liste vide. Seuls les contrats actifs sont comptés parmi les échéances proches. Les résultats partiels sont signalés lorsque l’API expose le total. | Tester fin de contrat le jour même, renouvellement et rappel. Parcourir toutes les pages avant de considérer les compteurs comme des totaux d’entreprise. |
| Paie | Le bulletin et les cycles utilisent leur devise ou celle de l’entreprise. Les montants décimaux sont additionnés numériquement. Les pages suivantes sont accessibles. Validation, verrouillage et réouverture suivent les rôles principal et comptable. Un barème provisoire exige une confirmation explicite. La réouverture envoie le motif requis. | Vérifier calcul, validation, clôture puis réouverture dans deux pays avec un jeu de référence approuvé. Rapprocher bulletins et écritures. Contrôler le journal serveur et le refus direct d’une validation par les RH. |
| Formation | Un échec de chargement des sessions ne reste plus en cache comme une liste vide. La relance cible le cours concerné. | Vérifier les sessions au-delà des 50 premiers cours, les inscriptions, la présence, la certification et sa visibilité dans la fiche salarié. |
| Rapports | Contrôle de la signature et de la fin du PDF avant téléchargement. Rejet des réponses JSON d’erreur explicites. Le message indique le lancement du téléchargement. | Ouvrir les fichiers produits par le serveur et rapprocher les totaux. Sur cet écran, cinq des six rapports proposent du JSON. Donner aux utilisateurs métier une sortie tableur exploitable. |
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
node node_modules/jest/bin/jest.js --runInBand 'horizontal-workflows|modules-page|layout-|employees-page|absences-page|cameras-page|accounting/'
node node_modules/typescript/bin/tsc --noEmit --incremental false
```
