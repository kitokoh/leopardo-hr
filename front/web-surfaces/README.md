# `front/web-surfaces/` — les quatre surfaces web

Ce dossier **regroupe** les quatre applications web du dépôt. C'est un rangement de
dépôt : chaque dossier reste une **application indépendante**, avec son propre
`package.json`, `package-lock.json`, ses dépendances, son build, ses tests et son
déploiement. Aucune n'est un sous-dossier fonctionnel d'une autre, et elles ne
partagent ni origine, ni cookie, ni droits d'accès.

| Dossier | Rôle | Framework | Déploiement |
|---|---|---|---|
| `web-admin-dashboard/` | **Administration de la plateforme** Leopardo (super-admin) | Vue 3 + Vite | Cloudflare Pages (projet `leo-admin`) |
| `web-tenant-dashboard/` | **Espace privé/authentifié des entreprises clientes** | Next.js | Vercel (`app.leopardo-rh.com`) |
| `web-tenant-showcase/` | **Surfaces web publiques** : vitrines par verticale, découverte, tunnels d'inscription/commande, blog/SEO, portail client | Next.js | Vercel (domaines publics) |
| `web-offline/` | **PWA hors ligne / Edge** installée chez les clients | Next.js | Edge clients (`http://leopardo.local`) |

## Frontière public / privé

- `web-tenant-showcase` sert les **visiteurs non authentifiés**.
- `web-tenant-dashboard` sert les **entreprises clientes connectées**.
- `web-admin-dashboard` sert l'**équipe interne Leopardo**.
- `web-offline` sert les **postes clients**, hors ligne.

Ces frontières sont vérifiées par les gardes du dépôt
(`dev-hub/tools/check-surface-boundary.py`,
`dev-hub/tools/check-public-surfaces-deploy-parity.sh`,
`dev-hub/tools/check-independent-identities.sh`) et par les tests de contrat de
`web-tenant-showcase/src/modules/public-surfaces/__tests__/`.

## Commandes depuis la racine

```bash
npm run web:dev      npm run admin:dev     npm run offline:dev
npm run web:build    npm run admin:build   npm run offline:build
npm run web:test     npm run admin:lint    npm run offline:test
npm run web:lint     npm run web:e2e       npm run offline:lint
```

Le dashboard tenant n'a pas d'alias racine dédié : lancer ses scripts depuis son
dossier (`cd front/web-surfaces/web-tenant-dashboard && npm run …`), ses contrôles
passant par le workflow `dashboard-ci.yml`.

## Historique

Le regroupement et le renommage sont décrits dans l'ADR-0039 et tracés par l'issue
#10465. Les chemins d'avant (`front/admin-dashboard`, `front/dashboard`, `front/web`,
`front/web-offline`) ne doivent plus apparaître dans une configuration active : les
occurrences restantes sont historiques (CHANGELOG, ADR, `docs/archive/`, `.specify/`).
