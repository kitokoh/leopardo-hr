# Runbook Production — VDS Ubuntu (Verinox) + Double Compte Cloudflare

> Topologie de production du plan de migration VDS :
> - **Cœur applicatif (VDS Ubuntu)** : API Laravel (`FrankenPHP`), `worker` (`queue:work`), `scheduler` (`schedule:work`), **PostgreSQL 16 + PostGIS** et **Redis 7** dans `/opt/leopardo` (cohabitation propre avec `/opt/semel` qui occupe déjà 80/443).
> - **Domaine API** : `https://api.semelsavunma.com.tr/api/v1`, DNS A vers le VDS Verinox et TLS/routage via le Caddy existant de Semel.
> - **Base active actuelle** : le VDS utilise PostgreSQL externe (Neon primaire ou secours), contrôlé contre `DATABASE_URL` / `STANDBY_DATABASE_URL`. `DB_URL` reste le compte d’administration pour migrations et sauvegardes; `DB_APP_URL` est le compte runtime `leopardo_app` (`NOSUPERUSER NOBYPASSRLS`). Le PostgreSQL local Compose du VDS n’est pas encore la source des données.
> - **Configuration** : `/opt/leopardo/.env` est la source de vérité du VDS. Le déploiement ne lit aucune variable ni aucun secret dans Render.
> - **Fichiers** : R2 est utilisé si ses identifiants sont présents dans le `.env` VDS; sinon les nouveaux fichiers restent sur le volume Docker persistant `leopardo_storage`. Les fichiers éphémères de Render ne sont pas copiés par ce déploiement.
> - **Sauvegardes DB** : dumps chiffrés `age` envoyés vers le bucket Backblaze B2 de production, avant migration et chaque nuit.
> - **Cloudflare Compte 2 — Fronts Web (Pages & Workers)** (`30540c0bc96ca1925a0d4d041b98d098`) :
>   - `front/admin-dashboard` → Cloudflare Pages (`leo-admin-prod`)
>   - `front/zkteco-kiosk` → Cloudflare Pages (`leo-kiosk-prod`)
>   - `front/web` → Cloudflare Workers (`leopardo-web-prod` via `@opennextjs/cloudflare`)
>   - `front/dashboard` → Cloudflare Workers (`leopardo-dashboard-prod`)
>   - 8 vitrines verticales (`front/web/*-app`) → Cloudflare Workers (`leopardo-<vertical>-prod`)

## Garde de dérive actuelle — VDS et Cloudflare (#10705)

La cible API canonique de production est `vars.PROD_API_BASE_URL`, avec le
GitHub Deployment dans l’environnement exact `Production – api-vps`. La garde
lit `/api/v1/health`, puis compare la version publique au dernier déploiement
réussi et identifiable. Elle signale séparément un retard de release par
rapport à `main` : un déploiement ancien qui sert bien sa propre version est un
retard de publication, pas une dérive entre l’enregistrement et le code servi.

Le portail `front/web` est le Worker Cloudflare `leopardo-web-prod`. Sa cible
est `vars.PROD_WEB_PROD_URL` et son enregistrement GitHub doit utiliser
`Production – web-cloudflare`. Le build reçoit le tag et le SHA vérifiés par
`deploy-prod.yml`; `/api/meta/version` expose ces deux champs avec `no-store`.
Le garde vérifie le tag et le SHA réellement servis, puis rapporte le retard
vers `main` séparément. Un statut GitHub `success` seul ne prouve pas la version
active du Worker.

`PROD_RENDER_SERVICE_URL` et les anciennes adresses Vercel restent des
références historiques; `deploy-drift-guard.yml` ne les interroge pas. La cible
de développement est distincte via `DEV_API_BASE_URL` et peut interroger
l’environnement dev configuré. Aucun contrôle ne réveille l’ancien Render de
production, ne change DNS ou variable, ne redémarre un service et ne déclenche
de déploiement.

Un statut absent, une URL de production absente, une réponse illisible, un
statut de déploiement en cours ou une comparaison GitHub indisponible produit
`NON CONCLUANT` (code 2), jamais un succès ni un incident attribué à une cible
historique. Une santé API lisible mais différente de `ok`, ou une version ou
un SHA servi différent du dernier succès GitHub identifiable, produit un
incident ou une dérive explicite. Si la tentative la plus récente a échoué et que la
version servie correspond au succès précédent, le garde confirme que l’ancienne
release/rollback est encore servie puis rapporte son éventuel retard vers
`main`.

### Vérification post-publication et réconciliation Cloudflare (#10708)

Le smoke des vitrines ciblées effectue au plus trois tentatives espacées de
5 secondes. Chaque tentative relit seulement les pages publiques en GET, sans
suivre les redirections et sans soumettre de formulaire. Les mauvais hôtes,
packs, profils, formulaires, réponses HTTP ou délais dépassés restent rouges si
la preuve complète n'arrive pas dans la fenêtre. Après chaque tentative, le
workflow relit l'API Cloudflare en GET et consigne le Worker actif, son
identifiant de déploiement, sa version et son pourcentage de trafic. La preuve
réussit seulement si une version unique reçoit 100 % du trafic et reste stable
pendant le smoke.

Si un ancien workflow a déjà publié mais a échoué au premier smoke, lancer
manuellement **Reconcile published Cloudflare surface** depuis `main`, avec la
verticale, l'identifiant exact du run de publication et le numéro de tentative.
Le workflow extrait le SHA, le nom du Worker et l'UUID de version du reçu créé
par le job de publication; pour les premiers runs Daryli/Rimaya, il utilise les
receipts historiques établis à partir de leurs journaux. Un SHA saisi à part
n'est plus accepté.

Avant et après le smoke, la version du reçu doit être l'unique version active
avec 100 % du trafic. Le workflow vérifie aussi le chemin, la branche, l'événement
et la tentative du run source. Il ne lance aucun build, publication, rollback
ni changement DNS; il n'enregistre le GitHub Deployment qu'après le smoke strict
et la preuve de la version exacte. Un reçu absent, ambigu ou incohérent, un
Worker différent ou un smoke en échec laisse le Deployment non réconcilié et le
run rouge. Le code de réconciliation n'effectue que des GET vers Cloudflare; le
secret `CLOUDFLARE_PROD_API_TOKEN` déjà configuré et
`CLOUDFLARE_PROD_ACCOUNT_ID` pointent vers le compte Fronts.

Le workflow de réconciliation utilise les origines Worker canoniques du
manifeste et les variables `PROD_PORTAL_URL` / `PROD_DASHBOARD_URL` lorsqu'elles
sont définies. Les checks de PR utilisent les fixtures hors réseau et ne
contactent jamais Cloudflare ni les surfaces publiques.

Vérification hors réseau :

```bash
python3 -m unittest discover -s dev-hub/tools/tests -p 'test_check_recorded_deployment_drift.py' -v
```

Le garde de production s’exécute en lecture seule avec `GH_TOKEN` limité à la
lecture des deployments; les tests n’appellent ni GitHub ni les surfaces
publiques.

---

## 1. Préparation unique du VDS Ubuntu (cohabitation avec `/opt/semel`)

Le fichier `/opt/leopardo/.env` est provisionné depuis le gestionnaire de
secrets VDS avant le déploiement. Il contient l’`APP_KEY` Laravel existante,
`DB_URL` (primaire ou secours autorisée), les origines web, les identifiants
Redis et les intégrations actives. Le workflow vérifie le format et la base,
actualise uniquement `APP_URL` et les identifiants de sauvegarde, et refuse un
fichier absent ou incohérent. Il n’appelle pas l’API Render et ne crée pas de
configuration partielle. Le VDS doit être joignable en SSH par les secrets de
l’environnement GitHub `production`; l’utilisateur doit pouvoir utiliser
Docker et modifier/recharger le Caddy existant.

Après l’instantané chiffré pré-déploiement, le workflow crée ou vérifie
`DB_APP_URL` avec `infra/vps/scripts/ensure-rls-app-role.py`. Le compte
d’administration contenu dans `DB_URL` reste dans le `.env` en mode `0600`;
le nouveau mot de passe runtime est généré et enregistré sans apparaître dans
les journaux.

Le Compose applique des sondes distinctes aux services de fond: `worker`
vérifie le processus `queue:work` et `scheduler` le processus `schedule:work`.
Ils ne servent pas l’endpoint metrics Caddy de l’image HTTP et ne doivent donc
pas hériter de cette sonde. L’arrêt laisse cinq minutes à ces processus pour
terminer leur travail avant un redémarrage.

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
- Les secrets Render servent aux distributions Render; le workflow VDS n’en dépend pas.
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

- **Prévisualisation manuelle** : `dry_run` est activé par défaut et vaut pour
  toutes les cibles de publication, y compris `all` et `fronts-only`. Le workflow valide le
  candidat et affiche le plan, mais ne résout/publie aucune image API, ne
  déploie aucun Worker ou Pages et n'enregistre aucun GitHub Deployment. Pour
  une publication manuelle réelle, décocher `dry_run` et lancer depuis `main`;
  la revue d’environnement `production` reste obligatoire pour les surfaces
  ciblées. Un tag de release sur `main` garde son chemin automatique `api-only`.
- La cible `preflight` reste un contrôle SSH en lecture seule, distinct du
  preview de publication; elle ne lance aucun build, déploiement ou migration.
- **Prévol sans mutation** : après fusion de la procédure, lancer
  `gh workflow run deploy-prod.yml --ref main -f tag=<tag-courant-main> -f target=preflight`
  (remplacer par un tag pointant sur le HEAD courant de `main`). Ce contrôle vérifie les
  secrets de base, SSH, Docker, Caddy et le `.env` VDS sans démarrer l'API.
  Il signale seulement si l’hôte DB est local au réseau Docker ou externe,
  sans afficher l’URL ni ses identifiants. En cas d’API en échec, il rapporte
  l’état/healthcheck du conteneur, les images locales et des signatures
  d’erreur filtrées; il ne publie pas les journaux complets.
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
- **Rôle PostgreSQL RLS** : `DB_URL` reste l’URL d’administration, utilisée
  pour les sauvegardes chiffrées et les migrations. `DB_APP_URL` est utilisée
  par l’API, le worker et le scheduler et doit s’authentifier comme
  `leopardo_app` sans `SUPERUSER` ni `BYPASSRLS`. Après le snapshot,
  `ensure-rls-app-role.py` utilise l’hôte direct Neon (en retirant `-pooler`
  si nécessaire) pour appliquer `api/database/scripts/rls/create-app-role.sql`,
  crée le secret s’il manque, teste la connexion non-bypass et l’enregistre
  dans le `.env` root-only. Seul le conteneur API reçoit `DB_MIGRATE_URL` pour
  le bootstrap et le DDL; l’entrypoint reconstruit le cache Laravel avec
  `DB_APP_URL` et retire l’URL privilégiée avant de lancer FrankenPHP.
  Si PostgreSQL refuse le rôle, le script utilise `VERBOSITY=verbose` en
  capture privée et publie seulement le SQLSTATE et une catégorie fixe. Il ne
  publie jamais le texte SQL, le mot de passe ou l’URL de connexion.
  `tenant:rls-status` vérifie ensuite le rôle runtime et bloque le démarrage
  si RLS serait contourné.
- **Neon et CREATEROLE** : le compte `neondb_owner` a `CREATEROLE`, mais
  n’est pas un superuser. PostgreSQL refuse à ce compte toute affectation
  explicite de l’attribut `SUPERUSER`, y compris `NOSUPERUSER`. Le rôle créé
  hérite donc du défaut PostgreSQL `NOSUPERUSER`; l’option est réaffirmée
  seulement quand le script est exécuté par un vrai superuser. Dans tous les
  cas, la connexion `leopardo_app` doit confirmer `rolsuper=false` et
  `rolbypassrls=false` avant l’écriture de `DB_APP_URL`.
- **Premier essai `v4.35.0`** : l’image a été publiée, mais le garde RLS a
  refusé l’API car elle se connectait encore avec le compte superuser. Le
  snapshot chiffré local a été créé; son upload B2 a échoué à cause d’une
  collision entre le chemin du script et le sélecteur `BACKUP_STORE`. La PR
  #10617 corrige ce chemin et rend l’upload bloquant en cas d’erreur; le tag
  suivant refera le snapshot avant la bascule du rôle.
- **Premier essai `v4.35.1`** : le snapshot chiffré B2 a réussi, mais le
  bootstrap du rôle s’est arrêté avant les migrations. Neon a refusé
  `ALTER ROLE ... NOSUPERUSER` pour `neondb_owner` (`CREATEROLE`, pas
  `SUPERUSER`). Le correctif retire cette affectation pour ce chemin et garde
  la vérification du rôle par connexion réelle; un test transactionnel contre
  Neon a confirmé la création/grant puis annulé le rôle de sonde.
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
- **Rollback API automatique** : une release saine enregistre son image dans `.leopardo-api-image`. Si l’API suivante ne répond pas `"status":"ok"` sur `/api/v1/health`, `deploy-release.sh` restaure cette image et revérifie son healthcheck. Sans image précédente connue, il arrête le nouveau conteneur en échec au lieu de laisser un service instable tourner. Le test `bash infra/vps/scripts/test-compose-rollback.sh` utilise Compose v2 et deux images BusyBox publiques sans port publié. Après une panne de sonde et un tag modifié, il exige trois démarrages `Healthy` et le même digest, la même version et le même identifiant local au premier et au troisième; il nettoie le projet et le tag temporaires. Il ne valide ni le code applicatif, ni les migrations, ni la restauration des données, ni un déploiement réel.
- **Sauvegarde & restauration DB** :
  - Automatique toutes les nuits à `02:25 UTC` (`/etc/cron.d/leopardo-prod-backup`) + snapshot chiffré pré-déploiement. Un échec de fournisseur ou d’upload échoue le déploiement; aucun faux message de réussite n’est émis.
  - Restauration manuelle : `CONFIRM_RESTORE=YES bash infra/vps/scripts/restore-db.sh /opt/leopardo/backups/<dump>.age /root/age-key.txt`.
  - **Bascule de la base sur le VDS** : la base active reste externe tant que la sauvegarde chiffrée n’a pas été restaurée dans `leopardo_pgdata`, puis comparée (version, schémas, tables, volumes et sondes applicatives). Une restauration `--clean` ou un changement de `DB_URL` en production exige une fenêtre de bascule; conserver l’URL externe pour rollback jusqu’à validation complète.

### Images immuables et validation du manifeste de release

Le script de livraison utilise le digest explicite reçu de la CI. Le mode de compatibilité accepte encore un tag GHCR : il prend uniquement le digest indiqué par **ce** pull et refuse de continuer si l'image immuable n'est pas locale. Les services et le marqueur de release utilisent alors ce digest, jamais le tag.

Avant de tirer le candidat, le script identifie la release saine précédente. Il utilise le digest du marqueur quand il correspond à l'image du conteneur sain ; sinon il prend le seul digest du bon dépôt porté par l'identifiant immuable du conteneur. Un ancien marqueur de tag n'est jamais interrogé au registre. Sans conteneur sain, un marqueur de digest écrit par un déploiement précédent peut être utilisé avec le numéro de release du répertoire actif. Si un ancien déploiement existe mais ne donne pas de référence sûre, la livraison s'arrête avant la migration. Le retour de l'API restaure aussi son APP_VERSION d'origine.

Test hors VDS, sans Docker réel : `bash infra/vps/scripts/test-release-image.sh`. Les fixtures couvrent les sorties de pull invalides, l'absence d'image et un marqueur qui ne correspond pas à l'image en cours.

**Limite :** le mode tag ne lie pas encore directement le SHA Git au digest du manifeste de publication. La CI doit transmettre le digest faisant autorité plutôt que reconstruire ou republier le même tag. Ce contrôle n'est ni une recette de rollback Docker isolée ni une preuve d'un rollback en production. Aucun rollback de schéma n'est effectué automatiquement.

#### Validation du manifeste avant promotion

Le workflow de production doit télécharger l'asset `deploy-manifest.txt` de la release GitHub dont le tag correspond déjà au candidat vérifié. Après l'attente bornée de cet asset, le contrôle local suivant ne contacte ni GitHub ni la registry :

```bash
python3 infra/vps/scripts/read_release_manifest.py \
  --manifest deploy-manifest.txt \
  --repository ghcr.io/kitokoh/leopardo-hr \
  --tag "$VERIFIED_TAG" --revision "$VERIFIED_SHA"
```

La sortie standard est uniquement l'image `ghcr.io/…@sha256:…`. Le parseur rejette une identité qui diverge, une taille supérieure à 1 Kio, tout champ absent, dupliqué, inconnu ou invalide, et n'écrit aucune référence candidate sur erreur. Utiliser les valeurs attendues du job de vérification, jamais des valeurs dérivées du manifeste lui-même. Ce contrôle ne remplace pas la vérification du tag GitHub ni l'accès en lecture au digest de la registry.

Commande de test hors ligne : `python3 infra/vps/scripts/test_read_release_manifest.py`.

#### Workflow handoff

The production deploy job resolves the image from the exact GitHub Release created by `Release - Leopardo` for the verified tag and commit. It does not build or overwrite GHCR tags. If the release or its single manifest asset does not arrive within the bounded read-only wait, rerun API-only for the same verified tag after release publication has finished. Rejected or unavailable manifests stop the API job before SSH. The canonical digest is passed to the VDS release script; no mutable deployment fallback is allowed.
