# Recette des vitrines Restauration et Voyage

## Décision du 21 décembre : Zeat et Gvoyage

Les noms publics retenus sont **Zeat** pour Restauration et **Gvoyage** pour Voyage. Les identifiants techniques `restaurant` et `travel` et les packs restent inchangés. Les anciennes marques signalées dans le constat décrivent la version observée, pas les noms à employer désormais. Les domaines clients définitifs sont différés ; utiliser les URLs temporaires des Workers.

- [#10643 : liens professionnels et marques](https://github.com/kitokoh/leopardo-hr/issues/10643)
- [#10644 : déploiement Cloudflare ciblé et vérifications publiques](https://github.com/kitokoh/leopardo-hr/issues/10644)
- [#10645 : recette navigateur isolée](https://github.com/kitokoh/leopardo-hr/issues/10645)
- [#10646 : promotion et retour arrière de l'API VDS par digest](https://github.com/kitokoh/leopardo-hr/issues/10646), indépendant du lancement des vitrines.

La [connexion professionnelle Zeat](https://leopardo-dashboard-prod.leopardo-prod.workers.dev/auth/login?vertical=restaurant&profil=principal&lang=fr) et la [connexion professionnelle Gvoyage](https://leopardo-dashboard-prod.leopardo-prod.workers.dev/auth/login?vertical=travel&lang=fr) sur le Worker commun répondent HTTP 200 en GET. C'est une preuve d'accès à l'écran, pas de connexion réussie.

## Les trois preuves à distinguer

| Niveau | Preuve minimale | Ne prouve pas |
| --- | --- | --- |
| Déploiement | SHA, exécution CI et identifiant du déploiement par application | Que le domaine client dessert cette révision |
| Accès public | Résolution DNS, HTTPS, identité rendue, destinations réelles des deux boutons pro | Qu'un compte neuf peut finir son inscription et travailler |
| Recette métier | Environnement isolé, compte neuf, vérifications exécutées et trace de la première action par métier | Que les autres métiers ou environnements sont validés |

## Constat daté : 21 décembre 2026, Windows

- [Run frontend #58](https://github.com/kitokoh/leopardo-hr/actions/runs/50683328311), SHA `9e142f7b0` : déploiements Cloudflare enregistrés pour Restauration (#8711948680), Voyage (#8711964979) et le tableau de bord professionnel (#8711950888).
- [API publique](https://api.semelsavunma.com.tr/api/v1/health) : HTTP 200, `status: ok`, version `4.35.7` observée à 06:12 UTC. Contrôle de santé uniquement, indépendant du frontend.

| Métier | Domaine client déclaré | Vitrine technique, lecture seule | Clics professionnels observés sur la vitrine technique |
| --- | --- | --- | --- |
| Restauration | [restaurants.leopardo.app](https://restaurants.leopardo.app/) : NXDOMAIN | [Worker Restauration](https://leopardo-resto-prod.leopardo-prod.workers.dev/) : HTTP 200, « Restaurants près de chez vous » | « Créer mon espace » : HTTP 404 sur le Worker, avec pack `restaurant`. « Se connecter » : cible `app.leopardo-rh.com`, non résolue depuis le poste. |
| Voyage / Rihlo | [voyages.leopardo.app](https://voyages.leopardo.app/) : NXDOMAIN | [Worker Voyage](https://leopardo-travel-prod.leopardo-prod.workers.dev/) : HTTP 200, « Rihlo » | « Créer mon espace » : HTTP 404 sur le Worker, avec pack `agence-de-voyage`. « Se connecter » : même hôte non résolu, avec `vertical=travel`. |

Les deux NXDOMAIN ont été recoupés auprès des résolveurs publics Google et Cloudflare. Les liens Workers permettent de voir les accueils, pas de créer un compte de test. Aucun compte, commande ou réservation n'a été créé en production ; **recette de bout en bout non exécutée**.

**Voir les formulaires sans les soumettre :** [inscription Restauration sur le portail commun](https://leopardo-web-prod.leopardo-prod.workers.dev/business/signup?pack=restaurant&sector=restaurant&lang=fr) et [inscription Voyage sur le portail commun](https://leopardo-web-prod.leopardo-prod.workers.dev/business/signup?pack=agence-de-voyage&sector=travel&lang=fr), HTTP 200 en GET. Ceci ne répare pas les liens des vitrines ni ne prouve la soumission. Dans le checkout `adc1d4cbb`, la page `/business/signup` est présente dans le portail `front/web/src/app/`, pas dans les deux apps de vitrine autonomes. Le résolveur public Google renvoie aussi NXDOMAIN pour la cible de connexion `app.leopardo-rh.com`.

## Reprendre la recette

1. Depuis chaque domaine client, confirmer DNS et HTTPS, puis relever la page visible, le métier, le lien réel et l'hôte final de **Créer mon espace** et **Se connecter**. Faire les premiers GET sans soumettre le formulaire. Faire un contrôle de langue sur le rendu, pas uniquement sur le paramètre URL.
2. Vérifier le checkout et les cibles web, dashboard, API, base jetable et boîte mail de test avant toute écriture. Ne pas utiliser la production comme bac à sable. Pour chaque métier, créer un compte neuf ; noter le mode réel (guidé ou libre-service). Si un code e-mail est requis, le recevoir et le vérifier réellement.
3. Restauration : créer un deuxième établissement de test, envoyer une commande de la caisse à la cuisine et vérifier l'isolation de la file par établissement. Voyage : créer un trajet fictif et effectuer la première réservation. Noter séparément la première action et sa preuve persistée pour chaque compte.
4. Pour chaque résultat, noter SHA, URLs réellement servies, scénario et assertions exécutées. Un test simulé, sauté ou qui n'a que vérifié HTTP 200 ne vaut pas recette. Le [funnel Playwright](../../front/web/e2e/funnel.spec.ts) et le [smoke générique](../../front/web/e2e/staging-smoke.spec.ts) sont des points de départ : vérifier les skips, et ne pas prendre le titre RH attendu par le smoke générique pour une preuve d'identité métier.

**Triage.** Domaines absents : propriétaire DNS/Cloudflare. Liens pro ou inscription cassés dans les deux vitrines : vérifier ensemble le routage des Workers et l'origine du back-office avec le propriétaire du socle, sans ouvrir deux correctifs concurrents. Cuisine ou réservations : propriétaire du métier correspondant. Vérifier issues, PR et branches distantes avant de prendre la main ; une branche existante peut déjà réserver le travail.
