# Runbook Production — VDS Ubuntu (Verinox) + Double Compte Cloudflare

> Topologie de production souveraine et sans quotas Render/Vercel :
> - **Cœur applicatif (VDS Ubuntu)** : API Laravel (`FrankenPHP`), `worker` (`queue:work`), `scheduler` (`schedule:work`), **PostgreSQL 16 + PostGIS** et **Redis 7** dans `/opt/leopardo` (cohabitation propre avec `/opt/semel` qui occupe déjà 80/443).
> - **Domaine API** : `https://api.semelsavunma.com.tr/api/v1`, DNS A vers le VDS Verinox et TLS/routage via le Caddy existant de Semel.
> - **Base active** : l’API VDS réutilise `DB_URL` du service Render existant (Neon primaire ou secours), contrôlée contre `DATABASE_URL` / `STANDBY_DATABASE_URL`. Le PostgreSQL local Compose n’est pas la source de données de cette bascule.
> - **Fichiers** : R2 est utilisé si ses identifiants de production sont présents dans la configuration Render importée; sinon les nouveaux fichiers restent sur le volume Docker persistant `leopardo_storage`. Les fichiers éphémères de Render ne sont pas copiés par ce déploiement.
> - **Sauvegardes DB** : dumps chiffrés `age` envoyés vers le bucket Backblaze B2 de production, avant migration et chaque nuit.
> - **Cloudflare Compte 2 — Fronts Web (Pages & Workers)** (`30540c0bc96ca1925a0d4d041b98d098`) :
>   - `front/admin-dashboard` → Cloudflare Pages (`leo-admin-prod`)
>   - `front/zkteco-kiosk` → Cloudflare Pages (`leo-kiosk-prod`)
>   - `front/web` → Cloudflare Workers (`leopardo-web-prod` via `@opennextjs/cloudflare`)
>   - `front/dashboard` → Cloudflare Workers (`leopardo-dashboard-prod`)
>   - 8 vitrines verticales (`front/web/*-app`) → Cloudflare Workers (`leopardo-<vertical>-prod`)

---

## 1. Préparation unique du VDS Ubuntu (cohabitation avec `/opt/semel`)

L’initialisation de `/opt/leopardo/.env` est prise en charge par le workflow
de production. Il récupère `APP_KEY` et la configuration du service Render
actuel par son API, reprend la base active connue, garde le fichier existant si
son identité correspond et refuse de remplacer une clé ou une base différente.
Le premier déploiement démarre également la sauvegarde PostgreSQL chiffrée vers
le B2 déjà configuré avant toute migration. Le VDS doit être joignable en SSH
par les secrets de l’environnement GitHub `production` et l’utilisateur doit
pouvoir utiliser Docker ainsi que modifier/recharger le Caddy existant.

Initialisation manuelle de secours, uniquement si l’accès SSH du workflow doit
être réparé :

```bash
# 1. Préparer /opt/leopardo sans toucher à /opt/semel ni aux ports 80/443
curl -fsSL https://raw.githubusercontent.com/kitokoh/leopardo-hr/main/infra/vps/scripts/bootstrap-ubuntu.sh -o /tmp/bootstrap-ubuntu.sh
sudo bash /tmp/bootstrap-ubuntu.sh "$USER"

# 2. Vérifier que le workflow de release a créé /opt/leopardo/.env (mode 600)
sudo test -s /opt/leopardo/.env && sudo stat -c '%a %n' /opt/leopardo/.env
```

Ne pas générer une nouvelle `APP_KEY` pour cette base. Les identifiants B2 et
le destinataire `age` sont injectés depuis l’environnement GitHub `production` ;
les dumps de la base active sont chiffrés avant écriture et envoyés dans le
même stockage vérifié que `database-backup.yml`.

Le routeur `infra/vps/scripts/ensure-caddy-api-route.sh` ajoute seulement le
bloc du sous-domaine API dans `/opt/semel/current/Caddyfile.production`, chemin
réellement monté par le Caddy existant. Il connecte le conteneur Caddy au réseau
Docker `leopardo_internal`, valide le fichier mis à jour depuis son entrée
standard, puis le recharge. Le script conserve une copie de l’ancien Caddyfile
et le restaure si la validation ou le rechargement échoue. À chaque release, il
répare aussi la connexion réseau si le conteneur Caddy a été recréé. Le
workflow Semel reporte ce bloc dans son nouveau Caddyfile lorsqu’il détecte
l’API Leopardo, afin que les releases Semel ultérieures ne le suppriment pas.

---

## 2. Préparation unique des deux comptes Cloudflare

### Compte Fichiers (R2 — `28a39f5640d9a5b9a5f0a86ec7ef5111`)
1. Dans le dashboard Cloudflare, ouvrir **R2 Object Storage** et activer le palier gratuit (10 Go).
2. Créer un token API avec permission **Workers R2 Storage:Edit**, puis lancer une fois :
   ```bash
   CLOUDFLARE_R2_ACCOUNT_ID=28a39f5640d9a5b9a5f0a86ec7ef5111 \
   CLOUDFLARE_R2_API_TOKEN=<token_r2_edit> \
     bash infra/cloudflare/r2-storage/setup-r2.sh
   ```
3. Dans **R2 → Manage R2 API Tokens**, créer une paire Access Key / Secret Key S3 (Object Read & Write) et la reporter dans `/opt/leopardo/.env` (`R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`).

### Compte Fronts (Pages & Workers — `30540c0bc96ca1925a0d4d041b98d098`)
1. Créer ou vérifier le token API Cloudflare avec les permissions :
   - **Account → Cloudflare Pages → Edit**
   - **Account → Workers Scripts → Edit**
   - **Account → Workers Routes → Edit** (si domaines personnalisés)
2. Note importante sur la taille des Workers Next.js :
   - Le plan **Workers Free** limite chaque Worker à **3 MiB** compressés (`error 10027`). Si `front/web` ou `front/dashboard` dépasse 3 MiB, activer **Workers Paid (5 $/mois → 10 MiB)** sur le compte Fronts, ou ajouter le service Next.js sur le VDS.

---

## 3. Secrets & Variables GitHub Actions requis

À configurer dans **GitHub → Settings → Secrets and variables → Actions** :

### Secrets
- `VPS_HOST` (ex. `193.111.76.178`)
- `VPS_USER` (compte SSH de déploiement, membre du groupe `docker`)
- `VPS_SSH_KEY` (clé privée SSH ; la clé publique correspondante doit être
  autorisée dans `~/.ssh/authorized_keys` de `VPS_USER`)
- `VPS_SSH_PORT` (optionnel, défaut `22`)
- `RENDER_PROD_API_KEY` + `RENDER_PROD_SERVICE_ID` (lecture de la configuration live et de l’`APP_KEY` existante via l’API de gestion Render `https://api.render.com/v1`)
- `PROD_RENDER_API_BASE_URL` (URL publique du service Render ; utilisée pour ses healthchecks, pas comme URL de l’API de gestion Render)
- `DATABASE_URL` + `STANDBY_DATABASE_URL` (base primaire/secours déjà connues)
- `BACKUP_AGE_RECIPIENT`, `B2_BUCKET_NAME`, `B2_KEY_ID`, `B2_APP_KEY` (snapshot chiffré avant migration et sauvegardes VDS)
- `CLOUDFLARE_PROD_API_TOKEN` (compte Fronts)
- `CLOUDFLARE_PROD_ACCOUNT_ID` (`30540c0bc96ca1925a0d4d041b98d098`)

### Variables
- `PROD_API_BASE_URL` = `https://api.semelsavunma.com.tr/api/v1`
- `PROD_WEB_PROD_URL` (ex. `https://leopardo-rh.com` ou URL `*.workers.dev`)
- `PROD_DASHBOARD_URL` (ex. `https://app.leopardo-rh.com` ou URL `*.workers.dev`)
- `PROD_ADMIN_PROD_URL` (ex. `https://leo-admin-prod.pages.dev`)
- `PROD_KIOSK_URL` (ex. `https://leo-kiosk-prod.pages.dev`)

---

## 4. Déploiement & Rollback

- **Prévol sans mutation** : après fusion de la procédure, lancer
  `gh workflow run deploy-prod.yml --ref main -f tag=<tag-courant-main> -f target=preflight`
  (remplacer par un tag pointant sur le HEAD courant de `main`). Ce contrôle vérifie les
  secrets de base, la lecture de `APP_KEY`/`DB_URL` Render, SSH, Docker et les
  droits Caddy sans démarrer l'API. Le prévol vérifie le SSH et le `.env` du VDS
  avant d'appeler Render. Si ce fichier existe, son `APP_KEY` et son `DB_URL`
  restent la source de configuration : l'initialiseur vérifie le format de la
  clé, compare la base aux URLs primaire/secours connues et refuse tout conflit
  avec Render lorsqu'il est joignable. Si le fichier manque, une réponse Render
  complète est obligatoire ; aucune nouvelle `APP_KEY` n'est inventée.
  Si SSH répond `Permission denied (publickey,password)`, vérifier que la clé
  publique du secret `VPS_SSH_KEY` est autorisée pour le compte `VPS_USER` avant
  de relancer le prévol.
- **API automatique** : pousser un tag `vX.Y.Z` pointant exactement sur le
  `HEAD` de `main` déclenche `deploy-prod.yml` et déploie l'API seule sur le
  VDS. Le workflow refuse un tag hors de `main`, un tag qui n'est pas le
  `HEAD` courant de `main`, ou un commit dont les checks requis n'ont pas
  réussi. La portée automatique `api-only` évite de publier les fronts par
  surprise.
- **Relance API** : après un échec transitoire, relancer le même tag avec
  `gh workflow run deploy-prod.yml --ref main -f tag=vX.Y.Z -f target=api-only`.
  Le workflow récupère explicitement le tag lors d'un déclenchement manuel,
  puis vérifie que son commit appartient à `main` et que les checks requis
  sont verts. `deploy-api-vps` a un délai maximal de 60 minutes : le premier
  pull froid de l'image `v4.35.0` a pris 24 minutes et le délai précédent de
  25 minutes s'est achevé pendant le téléchargement du client de sauvegarde
  PostgreSQL, avant toute migration.
- **Fronts et lancement manuel** : pour publier les fronts ensuite, lancer
  `gh workflow run deploy-prod.yml --ref main -f tag=vX.Y.Z
  -f target=fronts-only|surfaces-only|all`. `target=all` publie aussi l'API;
  `api-only` reste disponible pour rejouer une livraison API. Le déclenchement
  manuel conserve `all` comme valeur par défaut.
- **Création du tag** : depuis `main`, après validation des checks du commit,
  créer puis pousser le tag (par exemple `git tag v1.2.3` puis
  `git push origin v1.2.3`). Le push déclenche le déploiement API; ne pas
  pousser de tag avant que les prérequis VDS (`/opt/leopardo/.env`) et le DNS
  HTTPS de l'API soient prêts. L’A record `api.semelsavunma.com.tr` doit
  rester dirigé vers ce VDS; le workflow vérifie le healthcheck public après
  le rechargement de Caddy. Le déploiement API ne publie aucun front.
- **Parcours Salon/Restaurant** : le code API, le portail `front/web` (dont les
  parcours Salon) et la vitrine Restaurant autonome sont des cibles distinctes.
  Pour publier ensemble une tranche qui touche ces trois surfaces, choisir
  `target=all`. `surfaces-only` ne met à jour ni l'API ni le portail Salon ;
  `fronts-only` ne met pas à jour l'API. Le déploiement mobile de
  `leopardo_public` suit son workflow de distribution mobile séparé.
- Les domaines personnalisés doivent déjà être reliés aux Workers dans le
  compte Cloudflare Fronts et répondre en HTTPS avant d'être annoncés comme
  disponibles. Le déploiement du Worker et son URL `workers.dev` ne prouvent
  pas à eux seuls que le domaine canonique est provisionné.
- **Rollback API automatique** : si le nouveau conteneur `api` ne répond pas `"status":"ok"` sur `/api/v1/health`, `deploy-release.sh` restaure automatiquement l'image Docker précédente.
- **Sauvegarde & restauration DB** :
  - Automatique toutes les nuits à `02:25 UTC` (`/etc/cron.d/leopardo-prod-backup`) + snapshot pré-déploiement à chaque release.
  - Restauration manuelle : `CONFIRM_RESTORE=YES bash infra/vps/scripts/restore-db.sh /opt/leopardo/backups/<dump>.age /root/age-key.txt`.
