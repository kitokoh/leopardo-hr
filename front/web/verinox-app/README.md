# Verinox public website

Application publique indépendante de `front/web`, mais installée comme workspace Node dans `front/web/package-lock.json`. Le nom de domaine de production attendu est `www.verinox.com.tr`; la configuration Vercel doit garder `front/web/verinox-app` comme racine et installer les workspaces depuis `front/web`.

## Commandes

Depuis `front/web` :

```sh
npm ci
npm run dev --workspace=verinox-public-web
npm run build --workspace=verinox-public-web
npm run typecheck --workspace=verinox-public-web
```

Le smoke HTTP du workspace est maintenu dans `scripts/smoke-routes.mjs`; il couvre les pages éditoriales, institutionnelles et catalogue, la route de contact BFF, le sitemap, robots et les redirections des anciens slugs. À exécuter après la phase de développement complète.

## Catalogue public

La navigation produit distingue Domain, Hosting, Sunucu, E-posta, SSL et Kurumsal. Les pages canoniques `/domain-sorgulama`, `/domain/domain-fiyatlari`, `/hosting/web-hosting`, `/sunucu/vds-sunucu` et `/e-posta/kurumsal-e-posta` reprennent la structure et les offres de référence du site Verinox. Les offres observées sont centralisées dans `src/content/catalog.ts` avec date de relevé et réserves sur prix, stock et renouvellement. Aucun CTA ne lance une fausse recherche, commande ou réservation : la disponibilité de domaine n’est pas connectée et les demandes produit vont au contact commercial. Avant d’activer le commerce, raccorder les prix autoritatifs, la TVA, les contrats et le prestataire dans les modules de commande documentés.

## Configuration

- `VERINOX_PUBLIC_URL` fixe l’origine canonique (défaut `https://www.verinox.com.tr`).
- `VERINOX_PUBLIC_ORIGIN` est l’origine exacte acceptée pour les mutations du BFF (défaut local `http://localhost:3020`; obligatoire en production).
- `VERINOX_CONSOLE_URL` pointe vers l’espace client (défaut `https://panel.verinox.com.tr`).
- `VERINOX_API_URL` est l’URL de base de l’API Laravel se terminant par `/api/v1`.
- `VERINOX_MARKETING_LEAD_TOKEN` est un secret serveur-à-serveur qui doit correspondre au secret d’ingestion Marketing configuré dans l’API. Il n’est jamais rendu au navigateur. Sans API ou secret, le formulaire de contact répond `503` et n’accepte rien.
- `VERINOX_CONTACT_FORM_ENABLED` reste à `false` tant que le texte juridique/consentement et le routage réel des demandes n’ont pas été validés; le BFF refuse les envois sauf valeur exacte `true`.

Le formulaire conserve une clé UUID stable tant que le contenu soumis n’est pas modifié. Le BFF transmet cet identifiant comme `external_id`; l’API Marketing l’utilise comme identifiant d’événement afin qu’une retransmission du même envoi ne crée pas de lead en double. Modifier un champ crée une nouvelle soumission logique.

## État fonctionnel

Le site public expose maintenant les parcours de services, blog, base d’aide, annonces et pages d’entreprise du sitemap historique. Les entrées articles et d’aide sont rédigées comme conseils généraux; elles ne prétendent pas décrire des menus fournisseur non vérifiés. La notice de maintenance de novembre 2026 reste une archive `noindex`. La disponibilité de domaine, le checkout et le provisioning ne sont pas activés avant raccordement des fournisseurs et preuve de leurs contrats. Les textes confidentialité/conditions restent des brouillons `noindex` à valider avec les flux réels et le conseil juridique. Les routes éditoriales historiques sont rendues directement; les anciennes familles de services sont redirigées vers les pages canoniques.
