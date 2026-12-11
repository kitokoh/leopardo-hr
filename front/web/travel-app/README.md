# Leopardo travel web

Application Next.js autonome pour la surface **travel**.

- Racine de déploiement : `front/web/travel-app`
- Routes métier : `/billets`, `/travel/contact`
- Sources et logique partagées depuis `front/web/src` jusqu’à la migration complète.
- Installation commune : `npm ci` dans `front/web`; build depuis ce dossier.
- Vérification : `npm run build --workspace=leopardo-travel-web` puis `npm run smoke --workspace=leopardo-travel-web`.

Pour démarrer en local : copie `.env.example` vers `.env.local`, lance `npm ci` depuis `front/web`, puis `npm run dev` dans ce dossier.

Le projet Vercel, ses variables, son domaine et ses secrets restent à configurer avant le déploiement.
