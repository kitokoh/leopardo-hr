# Runbook Production — VDS Ubuntu (Verinox) + Double Compte Cloudflare

> Topologie de production souveraine et sans quotas Render/Vercel :
> - **Cœur applicatif (VDS Ubuntu)** : API Laravel (`FrankenPHP`), `worker` (`queue:work`), `scheduler` (`schedule:work`), **PostgreSQL 16 + PostGIS** et **Redis 7** dans `/opt/leopardo` (cohabitation propre avec `/opt/semel` qui occupe déjà 80/443).
> - **Cloudflare Compte 1 — Fichiers & Backups (R2)** (`28a39f5640d9a5b9a5f0a86ec7ef5111`) : stockage objet S3-compatible (`FILESYSTEM_DISK=s3`, `LIBRARY_STORAGE_DRIVER=s3`) + sauvegardes chiffrées `age`.
> - **Cloudflare Compte 2 — Fronts Web (Pages & Workers)** (`30540c0bc96ca1925a0d4d041b98d098`) :
>   - `front/admin-dashboard` → Cloudflare Pages (`leo-admin-prod`)
>   - `front/zkteco-kiosk` → Cloudflare Pages (`leo-kiosk-prod`)
>   - `front/web` → Cloudflare Workers (`leopardo-web-prod` via `@opennextjs/cloudflare`)
>   - `front/dashboard` → Cloudflare Workers (`leopardo-dashboard-prod`)
>   - 8 vitrines verticales (`front/web/*-app`) → Cloudflare Workers (`leopardo-<vertical>-prod`)

---

## 1. Préparation unique du VDS Ubuntu (cohabitation avec `/opt/semel`)

Sur le VDS (en SSH) :

```bash
# 1. Préparer /opt/leopardo sans toucher à /opt/semel ni aux ports 80/443
curl -fsSL https://raw.githubusercontent.com/kitokoh/leopardo-hr/main/infra/vps/scripts/bootstrap-ubuntu.sh -o /tmp/bootstrap-ubuntu.sh
sudo bash /tmp/bootstrap-ubuntu.sh "$USER"

# 2. Créer /opt/leopardo/.env depuis le modèle
curl -fsSL https://raw.githubusercontent.com/kitokoh/leopardo-hr/main/infra/vps/production.env.example -o /opt/leopardo/.env
chmod 600 /opt/leopardo/.env
nano /opt/leopardo/.env
```

Points critiques à renseigner dans `/opt/leopardo/.env` :
- `APP_KEY` : `base64:$(openssl rand -base64 32)`
- `POSTGRES_PASSWORD` et `REDIS_PASSWORD` : mots de passe forts dédiés.
- `R2_*` : clés S3 générées sur le compte Cloudflare **Fichiers** (`28a39f5640d9a5b9a5f0a86ec7ef5111`).
- Exposition HTTPS de l'API (`127.0.0.1:8080`) :
  - **Option A (zéro touche sur `/opt/semel`)** : créer un Cloudflare Tunnel (`cloudflared`) vers `http://api:8080`, poser `CLOUDFLARE_TUNNEL_TOKEN` et décommenter `COMPOSE_PROFILES=tunnel`.
  - **Option B (Caddy hôte de `/opt/semel`)** : ajouter le bloc de `infra/vps/Caddyfile.leopardo.snippet` à `/opt/semel/Caddyfile.production` et recharger Caddy.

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
- `VPS_USER` (utilisateur SSH)
- `VPS_SSH_KEY` (clé privée SSH)
- `VPS_SSH_PORT` (optionnel, défaut `22`)
- `CLOUDFLARE_PROD_API_TOKEN` (compte Fronts)
- `CLOUDFLARE_PROD_ACCOUNT_ID` (`30540c0bc96ca1925a0d4d041b98d098`)

### Variables
- `PROD_API_BASE_URL` (ex. `https://api.leopardo-rh.com/api/v1`)
- `PROD_WEB_PROD_URL` (ex. `https://leopardo-rh.com` ou URL `*.workers.dev`)
- `PROD_DASHBOARD_URL` (ex. `https://app.leopardo-rh.com` ou URL `*.workers.dev`)
- `PROD_ADMIN_PROD_URL` (ex. `https://leo-admin-prod.pages.dev`)
- `PROD_KIOSK_URL` (ex. `https://leo-kiosk-prod.pages.dev`)

---

## 4. Déploiement & Rollback

- **Déclenchement** : après création d'un tag `vX.Y.Z` sur `main`, lancer
  explicitement le workflow avec `gh workflow run deploy-prod.yml --ref main
  -f tag=vX.Y.Z -f target=all|api-only|fronts-only|surfaces-only`. Le workflow
  ne se déclenche plus automatiquement sur un push de tag : cette étape permet
  de livrer l'API et les fronts à des moments distincts.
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
