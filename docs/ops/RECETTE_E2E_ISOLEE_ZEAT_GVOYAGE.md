# Recette navigateur isolée Zeat et Gvoyage (#10645)

## Autorité d’exécution

La recette est lancée par `.github/workflows/e2e-isolated.yml`, après création de PostgreSQL et Redis éphémères, démarrage de l’API locale et installation de Mailpit. Les vitrines, le portail, le tableau de bord et l’API doivent répondre en loopback (`127.0.0.1` ou `localhost`) avec des ports explicites. Le test refuse les autres origines avant de commencer.

Chromium effectue les lectures sur les origines locales déclarées. Après la vérification du code, le proxy redirige les lectures de `/dashboard` du portail vers le même chemin et les mêmes paramètres sur l’application professionnelle. Toute autre redirection fait échouer le scénario. Les écritures ne suivent aucune redirection.

| Surface | Origine CI | Usage |
| --- | --- | --- |
| Zeat | `http://127.0.0.1:3010` | Vitrine restaurant et transfert vers le portail professionnel |
| Gvoyage | `http://127.0.0.1:3014` | Vitrine voyage, fiche trajet et checkout public |
| Portail | `http://127.0.0.1:3000` | Formulaire d’inscription entreprise (serveur local partagé, port distinct des vitrines) |
| Tableau de bord | `http://127.0.0.1:3015` | Écran de connexion professionnel |
| API | `http://127.0.0.1:8000` | Opérations métier et vérification des réponses |
| Mailpit | `http://127.0.0.1:8025` | Réception du véritable OTP, sans boîte externe |

Le visiteur ouvre le lien de connexion avant de suivre le lien d’inscription de sa vitrine. La saisie respecte le délai anti-spam `MIN_FILL_DURATION_MS` après activation du formulaire. Un HTTP 201 sans compte est un échec. Il faut un HTTP 200 avec `pending_verification`, le code du message complet envoyé au nouveau compte dans Mailpit, puis un HTTP 201 de vérification avec `sessionEstablished`. Le tableau de bord récupère le profil via `/auth/me` à partir du cookie HTTP-only. Son menu de compte doit apparaître sans panneau de verrouillage ni retour à la connexion.

Les écritures métier du navigateur se limitent aux deux formulaires et à la réservation Gvoyage. Après vérification, deux POST techniques sont admis sur leur origine locale respective pour la résolution des piles Next en développement et l’événement `dashboard_loaded`. Un événement `feature_blocked` reste un échec. Le test ferme ensuite l’onglet professionnel. Zeat utilise une session API indépendante pour sa caisse et Gvoyage ouvre un nouvel onglet dans le même contexte contrôlé.

## Données synthétiques

- `php artisan pilot:seed resto` crée le tenant de recette `resto-pilot-001`, les établissements `BR-CENTRE` et `BR-NORD`, le catalogue et les comptes UAT. Le mot de passe documenté est réservé aux environnements de test.
- `php artisan e2e:travel-marketplace-fixture seed` crée un tenant Gvoyage isolé, un trajet publié à venir, ses tarifs, ses sièges et le jeton public nécessaire à l’opt-in marketplace. Cette commande échoue hors des environnements locaux/test et sur le tier de production.
- Le workflow détruit le service PostgreSQL à la fin du job. Aucune donnée de recette n’est créée sur un service persistant.

## Assertions métier

### Zeat

1. La vitrine rend son identité et son vrai CTA. L’inscription `restaurant` issue de ce CTA crée un compte neuf; le vrai OTP Mailpit est vérifié et la session doit être établie.
2. Le compte UAT isolé ouvre ou reprend une caisse sur `BR-CENTRE`.
3. Le test crée une commande à emporter avec un produit disponible, l’envoie et la fait prendre en charge par la cuisine.
4. La file de `BR-CENTRE` contient cette commande. La file de `BR-NORD` ne la contient pas (ou refuse l’accès à cet établissement).

### Gvoyage

1. La vitrine rend son identité et son vrai CTA. L’inscription `travelagency` issue de ce CTA crée un compte neuf; le vrai OTP Mailpit est vérifié et la session doit être établie.
2. La fiche du trajet synthétique ouvre le checkout par son vrai lien.
3. Le navigateur envoie une réservation avec les tarifs et l’inventaire renvoyés par l’API marketplace.
4. Le workflow relit la référence dans PostgreSQL et vérifie que la réservation appartient au trajet attendu et qu’un siège est réservé pour chaque passager.

Le rapport Playwright et les traces en échec sont conservés dans l’artefact `isolated-pro-handoff-playwright-report`. Un résultat manquant, ignoré, un faux HTTP 200 sans commande ou réservation créée, ou une route réseau non autorisée fait échouer le job.

## Exécution locale

Utiliser une base PostgreSQL jetable et les six origines du tableau. Garder le même hôte pour le portail et le tableau de bord afin de partager le cookie de session. Ne pas lancer ces tests avec une adresse Render, Vercel ou de production. Depuis `front/web`, lancer la recette avec la commande suivante.

```sh
npx playwright test --config=playwright.isolated-pro-handoff.config.ts
```

Variables requises : `E2E_HANDOFF_RESTAURANT_ORIGIN`, `E2E_HANDOFF_TRAVEL_ORIGIN`, `E2E_HANDOFF_PORTAL_ORIGIN`, `E2E_HANDOFF_DASHBOARD_ORIGIN`, `E2E_HANDOFF_API_ORIGIN`, `E2E_HANDOFF_MAILPIT_ORIGIN`, `E2E_GVOYAGE_TRIP_ID` et `E2E_GVOYAGE_BOOKING_REPORT`.

## Critère de clôture

Le run CI doit réussir sur le SHA final et être rejoué une seconde fois sur ce même SHA. Le funnel #5146 et les deux inscriptions verticales consomment la limitation d’essai réelle; le workflow vide uniquement le cache de limitation éphémère entre les suites, sans modifier le seuil applicatif.
