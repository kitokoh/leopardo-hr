# Leopardo pharmacy web

Application Next.js autonome pour la surface **pharmacy**.

- Racine de déploiement : `front/web/pharmacy-app`
- Routes métier : `/pharmacies`
- Sources et logique partagées depuis `front/web/src` jusqu’à la migration complète.
- Installation commune : `npm ci` dans `front/web`; build depuis ce dossier.
- Vérification : `npm run build --workspace=leopardo-pharmacy-web` puis `npm run smoke --workspace=leopardo-pharmacy-web`.

Pour démarrer en local : copie `.env.example` vers `.env.local`, lance `npm ci` depuis `front/web`, puis `npm run dev` dans ce dossier.

Le projet Vercel, ses variables, son domaine et ses secrets restent à configurer avant le déploiement.
