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

Le smoke HTTP de la build (`npm run smoke` depuis ce dossier) vérifie les pages statiques, titres/canonicals, le sitemap, robots et trois redirections historiques confirmées.

## Configuration

- `VERINOX_PUBLIC_URL` fixe l’origine canonique (défaut `https://www.verinox.com.tr`).
- `VERINOX_CONSOLE_URL` pointe vers l’espace client (défaut `https://panel.verinox.com.tr`).
- Aucun secret ni accès fournisseur n’est requis pour rendre les pages publiques.

## État fonctionnel

Cette tranche fournit le catalogue éditorial et les pages SEO turques. Elle ne prétend pas vérifier une disponibilité de domaine, accepter une commande ou provisionner un service. Ces actions ne doivent être activées qu’après raccordement des fournisseurs via l’API Verinox et preuve de leurs contrats. Les contenus de confidentialité/conditions sont des brouillons, hors sitemap et `noindex`, jusqu’à validation des flux réels par Verinox et son conseil juridique. L’inventaire complet des anciennes URL et leurs redirections reste un prérequis à la bascule SEO.
