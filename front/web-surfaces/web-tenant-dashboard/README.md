# Leopardo RH — Web Tenant Dashboard (`web-tenant-dashboard`)

> Surface : **espace privé / authentifié des entreprises clientes** (`app.leopardo-rh.com`,
> hébergée sur Vercel).

C'est l'application autonome issue de la scission d'ADR-0039 (étape 1, issues #10311 /
#10346) : le shell authentifié du tenant et ses modules métier, extraits de la vitrine.

## Ne pas confondre les quatre surfaces web

| Dossier | Rôle | Public visé |
|---|---|---|
| `../web-tenant-showcase` | Surfaces publiques : vitrines, découverte, tunnels, blog/SEO | Visiteurs **non authentifiés** |
| `../web-tenant-dashboard` | Espace authentifié du tenant (ici) | Entreprises clientes **connectées** |
| `../web-admin-dashboard` | Administration de la plateforme Leopardo | Équipe interne Leopardo |
| `../web-offline` | PWA hors ligne / Edge installée chez les clients | Postes clients, hors ligne |

Ces quatre applications ont **leur propre `package.json`, `package-lock.json`, build,
tests et déploiement**. Elles ne partagent ni origine, ni cookie, ni droits d'accès, et
aucune n'est un sous-dossier fonctionnel d'une autre : les regrouper sous
`front/web-surfaces/` est un rangement de dépôt, pas une fusion.

## Commandes

```bash
npm ci
npm run dev
npm run lint
npm run typecheck
npm test
npm run build
```

Le build de production exige une URL d'API (`NEXT_PUBLIC_API_URL`, `API_PROXY_TARGET`
ou `BACKEND_API_URL`) — sans elle, il échoue explicitement plutôt que de figer un repli
(#7963).
