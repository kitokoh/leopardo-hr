# Dossier de sécurité — sections 1 à 3

> **Version :** v0.1 · **Date :** 2026-12-03 · **Périmètre :** Leopardo RH (Kitokoh)
> **Statut :** partiel et assumé. Sections 1 à 3 seulement, conformément à
> `PLAN_DOSSIER.md` §3 : « Ne pas attendre la section 4 pour envoyer les sections
> 1-3. Un RSSI préfère un dossier partiel daté à un dossier complet en retard. »
>
> **Comment lire ce document.** Chaque affirmation porte sa **preuve** — un fichier
> du dépôt, une ligne de configuration, un workflow. Une affirmation sans preuve
> n'est pas dans ce document. Les écarts connus sont dans la §4, et ils sont écrits
> aussi franchement que les points forts : c'est la page qu'un RSSI lit en premier.
>
> **Ce que ce document n'est pas** : une certification, une garantie contractuelle,
> ni un avis juridique. Il décrit des pratiques et des configurations, à la date
> indiquée.

## Sommaire

| Section | Questions type | État |
|---|---|---|
| 1. Hébergement et localisation | 8 | ✅ rédigée |
| 2. Chiffrement | 6 | ✅ rédigée |
| 3. Authentification et accès | 10 | ✅ rédigée |
| 4. Journalisation et audit | 8 | ⏳ après livraison de l'audit immuable |
| 5. Isolation des données | 7 | ⏳ à rédiger |
| 6. Sauvegarde et continuité | 6 | ⏳ à rédiger |
| 7. Développement sécurisé | 8 | ⏳ à rédiger |
| 8. Conformité et sous-traitance | 7 | ⏳ à rédiger |

---

# Section 1 — Hébergement et localisation

## 1.1 Où tourne la plateforme

L'architecture est **multi-fournisseurs et multi-tiers** : un tier de
développement/recette et un tier de production, sur des comptes distincts.

| Composant | Fournisseur | Région | Preuve |
|---|---|---|---|
| API (production) | Render | `frankfurt` (UE) | `render.prod.yaml` l. 95-100 |
| API (dev/recette) | Render | `frankfurt` (UE) | `render.yaml` l. 15-20 |
| Base de données (production) | Neon Postgres | `eu-central-1` (UE) | `docs/ops/PROD_STACK_ROTATION.md` l. 44 |
| Base de données (dev) | Neon Postgres | `eu-west-2` (UE) | `render.yaml` l. 48 |
| Front web / vitrines | Vercel | Réseau de diffusion Vercel | `docs/ops/DOMAINS.md` |
| Console d'administration | Cloudflare Pages | Réseau Cloudflare | `docs/ops/PROD_STACK_ROTATION.md` §2 |
| Cache / file d'attente | Redis (Upstash / Render Key Value) | UE | `render.prod.yaml` l. 410 |
| Sauvegardes | Backblaze B2 (S3-compatible) | À confirmer avec le fournisseur | `.github/workflows/database-backup.yml` l. 91-99 |

**Réponse à la question « où sont mes données »** : les données métier (RH, paie,
pointages, documents) résident dans une base **PostgreSQL hébergée dans l'Union
européenne** (Neon, `eu-central-1` en production). L'API qui les sert tourne à
Francfort. Les fronts (Vercel, Cloudflare) sont des couches de diffusion : ils
servent du contenu et relaient des appels, ils ne stockent pas la base.

## 1.2 Transferts hors UE

| Flux | Destination | Nature | Statut |
|---|---|---|---|
| API ↔ base | Interne UE (Francfort ↔ `eu-central-1`) | Données métier | ✅ reste dans l'UE |
| Sauvegardes | Backblaze B2 | Dumps chiffrés | ⚠️ **région à confirmer** — voir §4 |
| E-mail transactionnel | Fournisseur configuré | Adresses, contenu d'e-mail | ⚠️ **fournisseur à nommer** — voir §4 |
| Push mobile | Firebase (Google) | Jetons d'appareil, notifications | ⚠️ transfert hors UE possible — voir §4 |
| Paiement | Stripe / Chargily | Données de facturation | ⚠️ dépend du PSP activé — voir §4 |

**Ce qu'on répond à un RSSI** : « Les données métier restent dans l'UE. Quatre
flux sortants existent (sauvegarde, e-mail, push, paiement) ; leur localisation
exacte dépend du fournisseur activé pour votre compte, et nous la documentons
contractuellement avant le pilote. » C'est honnête et vérifiable ; prétendre que
rien ne sortirait de l'UE serait faux.

## 1.3 Sous-traitants ultérieurs

Liste tenue dans `docs/security/DPA.md` §« Sous-traitants ultérieurs » :
Render (hébergement), Upstash (Redis), Firebase (push/stockage mobile), plus le
fournisseur d'e-mail configuré. **Règle du dépôt** : tout nouveau sous-traitant
impose une mise à jour du DPA et une information du client.

## 1.4 Auto-hébergement

La plateforme est **auto-hébergeable** : `docker-compose.yml` fournit l'API, un
PostgreSQL/PostGIS 16 et un Redis ; `DEVELOPMENT.md` documente le démarrage. Un
client qui refuse tout hébergement tiers peut héberger chez lui, dans son pays,
sous sa propre responsabilité de sécurité physique.

**Ce que cela change pour un RSSI** : le modèle de localisation n'est pas imposé.
Un groupe qui exige que ses données de paie ne quittent pas son datacenter peut
l'obtenir — au prix de l'exploitation.

## 1.5 Isolation des environnements

| Environnement | Comptes | Base | Données |
|---|---|---|---|
| Dev / recette | Comptes Render/Vercel/Neon distincts | Neon dev (`eu-west-2`) | Fictives |
| Production | Comptes distincts (`ibrahimkoubaye`, org Neon dédiée) | Neon prod (`eu-central-1`) | Réelles (bêta) |

`deploy/prod-stacks.json` porte la règle : **une bascule de stack prod ne reseed
jamais, ne reset jamais, ne change jamais de base**. La promotion en production
passe par un tag git validé (`vX.Y.Z`), pas par un push sur `main`.

## 1.6 Disponibilité et redondance

⚠️ **Point d'honnêteté, et il est important.** La production tourne aujourd'hui
sur des **offres gratuites** (Render `plan: free`, Neon free). Conséquences
réelles, documentées dans le dépôt :

- Render endort une instance gratuite après inactivité : le premier appel après
  une pause est lent ;
- la production a déjà été **suspendue pour dépassement de quota** du 2026-09-28
  au 2026-10-01 (`docs/ops/PROD_STACK_ROTATION.md` §1) ;
- il n'y a **pas de SLA** sur une offre gratuite.

**Ce qu'on répond** : « L'infrastructure actuelle est dimensionnée pour la recette
et la bêta, pas pour un engagement de service. Un pilote en production tourne sur
un plan payant avec SLA, provisionné avant le démarrage — c'est une condition du
pilote, pas une option. » Un pilote signé sur l'infrastructure gratuite actuelle
serait un incident programmé.

## 1.7 Ce que le client peut vérifier lui-même

- Les en-têtes de sécurité de l'API (`X-Content-Type-Options`, `X-Frame-Options`,
  HSTS) sont observables sur toute réponse — `SecurityHeaders.php`.
- Les endpoints de santé (`/api/v1/health`) sont publics et renvoient 503 si la
  base tombe.
- Le code est dans un dépôt Git : l'architecture est lisible, pas seulement
  déclarée.

---

# Section 2 — Chiffrement

## 2.1 En transit

| Surface | Mécanisme | Preuve |
|---|---|---|
| API ↔ clients | HTTPS/TLS obligatoire | `SecurityHeaders.php` (HSTS sur requêtes HTTPS) |
| API ↔ base de données | TLS exigé hors local/test | `api/config/database.php` l. 110 : `'sslmode' => env('DB_SSLMODE', ... 'require')` |
| Base locale (dev) | TLS non disponible, `prefer` | `docker-compose.yml` l. 40-42, commentaire explicite |
| Sauvegardes | TLS vers le stockage S3-compatible | `database-backup.yml` |

**Détail qui compte** : le `sslmode` par défaut est `require` **hors**
`local`/`testing`. Une configuration de production qui oublierait la variable
reste donc en TLS — le défaut est sûr, pas permissif.

## 2.2 Au repos — chiffrement applicatif

Le chiffrement au repos des données sensibles est **applicatif**, pas seulement
délégué au disque de l'hébergeur. Chiffrement **AES-256-CBC** avec la clé
applicative (`api/config/app.php` l. 139-141).

| Donnée | Mécanisme | Preuve |
|---|---|---|
| IBAN / compte bancaire employé | cast `encrypted` | `Employee.php` l. 245-246 |
| Identifiant national | cast `encrypted` | `Employee.php` l. 247 |
| Métadonnées de documents de paie | cast `encrypted:array` + backfill idempotent | `docs/security/DATA_AT_REST.md` |
| Templates biométriques | cast `encrypted` | `BiometricEnrollment.php` l. 73 |
| Identifiants fiscaux comptables | cast `encrypted` | `AccountingContact.php` l. 68 |
| Secrets SSO (certificat IdP, client secret) | `Crypt::encryptString` | `SSOService.php` l. 20, 100-110 |
| Jetons SCIM (à venir) | même mécanisme | `PREREQUIS_P0.md` §5.2 |

**Ce qui n'est pas chiffré au niveau applicatif, et pourquoi** — c'est écrit dans
`docs/security/DATA_AT_REST.md` et c'est une décision, pas un oubli :

| Donnée | Raison | Mitigation |
|---|---|---|
| `salary_structures.base_salary` | Requis pour les agrégations et le calcul de paie ; le chiffrement casserait les index et les benchmarks | RBAC restreint, `throttle:payroll-sensitive`, journal d'audit |
| `pay_slips.*` (brut/net) | Requis pour exports et recalculs | Accès restreint RBAC + audit |
| `payroll_runs.*` | Totaux agrégés, pas de détail individuel | — |

**Ce qu'on répond** : « Les identifiants bancaires, les identifiants nationaux, les
templates biométriques et les secrets d'authentification sont chiffrés au niveau
applicatif, en AES-256, avec une clé qui ne vit pas dans la base. Les montants de
paie sont en clair dans la base, protégés par le contrôle d'accès et le journal
d'audit — c'est un choix assumé pour que le moteur de paie reste calculable, et il
est documenté. » Un RSSI acceptera cette réponse ; il n'acceptera pas qu'on lui
dise « tout est chiffré » et qu'il découvre le contraire.

## 2.3 Au repos — chiffrement de l'infrastructure

| Couche | Mécanisme | Preuve |
|---|---|---|
| Disque de la base | Chiffrement côté hébergeur (Neon) | `DATA_AT_REST.md` |
| Sauvegardes | SSE AES-256 côté S3 + option `age` applicative | `docs/ops/DR.md` §3.1 |
| Secrets d'infrastructure | GitHub Secrets / variables Render (`sync: false`) | `render.yaml`, workflows |

## 2.4 Gestion et rotation des clés

| Clé | Où elle vit | Rotation |
|---|---|---|
| `APP_KEY` (chiffrement applicatif) | Variable d'environnement, hors dépôt | ⚠️ **non documentée** — voir §4 |
| Secrets IdP (certificat, client secret) | Base, chiffrés par `APP_KEY` | À la main, par tenant |
| Secrets d'infrastructure | GitHub Secrets / Render | Runbook `docs/ops/JETONS_ROTATION_RUNBOOK.md` |
| Clés de sauvegarde `age` | GitHub Secrets | Runbook dédié |

**Le point faible, dit franchement** : la rotation de `APP_KEY` n'est pas
documentée. Or `APP_KEY` chiffre les IBAN, les identifiants nationaux et les
secrets SSO : la perdre rend ces données illisibles, la faire tourner sans
re-chiffrement les rend illisibles aussi. C'est un écart réel, il est en §4, et
il doit être traité avant un pilote — pas après.

## 2.5 Ce qu'on ne prétend pas

- Pas de **chiffrement par tenant** (une clé par entreprise). C'est identifié dans
  `DATA_AT_REST.md` comme une évolution à évaluer « quand un client l'exigera ».
  Un groupe qui exige une clé qui lui soit propre n'est pas servi aujourd'hui.
- Pas de **HSM** ni de gestion de clés externalisée (KMS). La clé est une variable
  d'environnement protégée, pas une clé matérielle.

---

# Section 3 — Authentification et accès

## 3.1 Mécanismes d'authentification

| Surface | Mécanisme | Preuve |
|---|---|---|
| Web (dashboard) | Session cookie stateful (Sanctum) | `docs/security/AUTH_SYSTEM.md` |
| Mobile (Flutter) | Bearer token Sanctum | idem |
| Bornes / IoT (ZKTeco) | `device_token` lié à un `device_code` | idem |
| API | Sanctum, expiration 720 min (12 h) | `api/config/sanctum.php` l. 30 |
| Appareils de pointage | Expiration 43 200 min (30 j) | `api/config/sanctum.php` l. 33 |

**Durées de vie** : un jeton API standard expire en 12 heures ; un jeton
d'appareil de pointage en 30 jours (contrainte matérielle : une borne ne se
ré-authentifie pas facilement). La distinction est explicite dans la configuration,
pas accidentelle.

## 3.2 MFA / 2FA

**TOTP complet, pas un placeholder.** `TwoFactorAuthService.php` :

- enrôlement par QR (`otpauth://`), confirmation par premier code ;
- **8 codes de récupération** hachés en base, usage unique ;
- challenge à usage unique, TTL **300 s** ;
- anti-brute-force : **5 essais par challenge**, **10 essais par compte sur
  15 minutes** (correctif #6538 — le bucket par IP seul était contournable en
  rotant les IP) ;
- « remember device » : cookie signé HMAC, 30 jours, `HttpOnly`/`Secure`/`SameSite`.

**Politique par tenant** : `CompanySetting.mfa_required_roles` — un compte dont le
rôle est listé et qui n'a pas activé la 2FA est **bloqué au login** (`403
TWO_FACTOR_REQUIRED`). Ce n'est pas un rappel, c'est un refus.

**Ce qu'on répond** : « La 2FA TOTP est disponible pour tous les comptes, et un
client peut l'imposer par rôle. Elle n'est pas obligatoire par défaut — c'est un
choix de déploiement, pas une limite technique. »

## 3.3 Politique de mot de passe

`api/app/Shared/Rules/PasswordPolicy.php` :

- **minimum 12 caractères** ;
- au moins un chiffre (`Password::min(12)->numbers()`) ;
- **liste noire de mots de passe courants** (`NotCommonPassword`) — ajoutée parce
  que `password123` et `azerty123` passaient l'ancienne règle `min(8)->numbers()`.

**Ce qu'on ne fait pas** : pas de complexité imposée (majuscule + symbole). La
longueur et la liste noire valent mieux que la complexité, qui pousse à
`Password1!` et à un post-it.

## 3.4 SSO fédéré

| Protocole | État | Preuve |
|---|---|---|
| **OIDC** | ✅ **livré** — validation signature JWKS, `iss`/`aud`/`exp`/`nonce` | `OidcFlowService.php`, `OidcIdTokenValidator.php` |
| **SAML 2.0** | ❌ **non livré** — validation refusée explicitement | `SSOService.php` l. 31-34, `handleSAMLResponse()` l. 173-187 |

**Ce qu'on répond, mot pour mot** : « OIDC est disponible et validé. SAML 2.0
n'est pas livré : la connexion est refusée explicitement plutôt que d'accepter une
assertion non vérifiée. La cible est [date du brief `PREREQUIS_P0.md` §2.5]. En
attendant, OIDC et la 2FA couvrent le besoin d'identité fédérée pour un IdP qui
parle OIDC. »

**Le détail qui rassure un RSSI** : le code **refuse** au lieu de retourner un
succès vide. L'ancien stub retournait un succès sans valider l'assertion — c'était
une fausse garantie de sécurité, corrigée (commentaire `SSOService.php` l. 181-183).
Un fournisseur qui préfère un refus explicite à un faux succès est un fournisseur
qui comprend le sujet.

## 3.5 Contrôle d'accès (RBAC)

| Élément | Réalisation | Preuve |
|---|---|---|
| Rôles employé | `role` : `manager` / `employee` | `2026_04_01_000101_create_employees_table.php` l. 43 |
| Rôles manager | `manager_role` : `principal`, `rh`, `dept`, `comptable`, `superviseur` (+ `marketing`) | même migration l. 44, + contrainte CHECK |
| Politiques | **238 fichiers `*Policy.php`** | `api/app/**/Policies/` |
| Middleware de rôle | `api.manager:principal`, `EnsureModuleGrantMiddleware` | `api/routes/modules/sso.php`, `api/app/Http/Middleware/` |
| Rôles plateforme | Séparés des rôles tenant | `docs/security/PLATFORM_INTERNAL_ROLES.md` |

**Séparation clé** : les rôles **plateforme** (super-admin, support) sont distincts
des rôles **tenant**. Un super-admin plateforme n'est pas un manager d'entreprise,
et les surfaces sont séparées (`EnsurePlatformPermissionMiddleware`,
`EnsurePlatformMfaEnrolled`).

## 3.6 Comptes de service et jetons

| Type | Portée | Contrôle |
|---|---|---|
| Jeton API utilisateur | Un utilisateur, un tenant | Expiration 12 h, abilities tenant |
| Jeton d'appareil | Une borne, endpoints restreints | 30 j, lié à `device_code` |
| Jeton SCIM (à venir) | Un tenant, scope `scim:provision` | `PREREQUIS_P0.md` §5.2 |
| Clés d'infrastructure | CI/CD | GitHub Secrets, jamais dans le dépôt |

**Garde anti-secret** : scan CI (TruffleHog, Semgrep) + convention anti-secret
(#1614), documentée dans `DATA_AT_REST.md` §« Décisions » point 3.

## 3.7 Isolation des sessions et des requêtes

- **Cookies** : `Secure` par défaut (`SESSION_SECURE_COOKIE`, corrigé #9345),
  `HttpOnly` par défaut, `SameSite` configuré.
- **En-têtes de sécurité** sur toute réponse : `X-Content-Type-Options: nosniff`,
  `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`,
  `Cross-Origin-Resource-Policy: same-site`, `Cross-Origin-Opener-Policy:
  same-origin`, HSTS sur HTTPS, CSP minimale sur les réponses non-HTML.
- **Throttling** : `throttle:api`, `throttle:api-plan`, `throttle:10,1` sur les
  callbacks SSO publics, `throttle:payroll-sensitive` sur les endpoints de paie.

## 3.8 Revue d'accès

⚠️ **Écart réel** : il n'existe pas de **revue d'accès périodique formalisée**
(« qui a accès à quoi, et cet accès est-il toujours justifié »). Les rôles sont
correctement appliqués à l'exécution, mais personne ne passe en revue les
attributions à intervalle régulier. C'est en §4.

## 3.9 Journalisation des accès

Chaque tentative de connexion, réussie ou échouée, est journalisée avec IP et
appareil (`AUTH_SYSTEM.md`). Les refus SSO sont journalisés avec leur motif
(`auth.sso.saml.denied`). **La limite** : ce journal est modifiable — c'est
exactement ce que corrige le prérequis « audit immuable » (`PREREQUIS_P0.md` §4).

---

# Section 4 — Écarts connus (la page qu'un RSSI lit en premier)

| # | Écart | Réalité | Ce qu'on répond | Cible |
|---|---|---|---|---|
| 1 | **SAML 2.0** | Non livré, refus explicite | « Non livré. OIDC et 2FA disponibles. Cible : voir brief P0. » | 4-6 sem. |
| 2 | **Audit immuable** | Journal applicatif modifiable | « Journal complet ; piste inaltérable en cours. » | 3-4 sem. |
| 3 | **SCIM 2.0** | Absent | « Provisioning manuel documenté ; SCIM en cours. » | 3-4 sem. |
| 4 | **Multi-entités** | Absent | « Une entité par tenant aujourd'hui ; consolidation en cours. » | 8-10 sem. |
| 5 | **Rotation de `APP_KEY`** | Non documentée | « Procédure en cours de formalisation. » | **avant pilote** |
| 6 | **Revue d'accès périodique** | Non formalisée | « À formaliser. » | avant pilote |
| 7 | **SLA / plan payant** | Production sur offres gratuites | « Le pilote tourne sur un plan payant avec SLA, provisionné avant démarrage. » | **condition du pilote** |
| 8 | **SOC 2 / ISO 27001** | Aucune certification | « Non certifié. La certification n'est pas au programme 2026. » | pas au programme |
| 9 | **Région des sauvegardes** | Backblaze B2, région à confirmer | « À confirmer et documenter contractuellement. » | avant pilote |
| 10 | **Sous-traitants e-mail / push / paiement** | Fournisseurs non nommés dans ce dossier | « Nommés dans le DPA du compte concerné. » | avant pilote |
| 11 | **Chiffrement par tenant** | Non disponible | « Chiffrement applicatif global ; clé par tenant non disponible. » | à la demande |
| 12 | **Test de charge 1 000+** | Non mesuré au-delà de quelques centaines | « Test de charge à faire avant le pilote, pas pendant. » | avant pilote |
| 13 | **Politique de rétention par type** | Partielle (audit 36 mois, documents) | « À formaliser par type de donnée. » | avant pilote |

**Règle de ce tableau** : chaque ligne porte une **cible** ou la mention « pas au
programme ». Une case vide se lirait comme un mensonge par omission.

## Ce qui est solide, et qu'il faut dire aussi

Un dossier qui ne liste que des manques n'est pas plus crédible qu'un dossier qui
ne liste que des forces. Ce qui est réellement en place :

- **Isolation multi-tenant fail-closed** : `BelongsToCompany` lève
  `TenantContextMissingException` plutôt que de retourner des données non scopées ;
  **31 tests d'isolation** dédiés ; garde CI `check-without-global-scope.sh` en
  ratchet.
- **2FA TOTP complète** avec anti-brute-force et politique par tenant.
- **Chiffrement applicatif AES-256** des données les plus sensibles, avec
  inventaire documenté et exceptions assumées.
- **238 politiques d'autorisation**, séparation rôles plateforme / tenant.
- **89 workflows CI**, dont analyse de dépendances et scan de secrets.
- **Refus explicite plutôt que faux succès** sur SAML — le réflexe de sécurité est
  bon, même quand la fonctionnalité manque.
- **Contrat OpenAPI de 2 003 chemins** : la surface d'API est documentée, donc
  auditable.

---

## Annexe — Méthode et périmètre

**Date de mesure :** 2026-12-03.
**Périmètre :** dépôt `kitokoh/leopardo-hr`, branche `main` au commit `067b32a7`.
**Méthode :** lecture du code et de la configuration du dépôt. Aucune
vérification par test d'intrusion, aucun audit externe, aucune revue par un tiers.

**Ce que ce document ne couvre pas :** la sécurité physique des datacenters des
hébergeurs, la sécurité des postes de travail de l'équipe, les processus RH
internes, et les sections 4 à 8 du plan (`PLAN_DOSSIER.md` §1).

**Prochaine étape :** sections 5 (isolation) et 7 (développement sécurisé), qui
s'appuient sur du code et de la CI déjà existants et ne dépendent d'aucun
chantier. La section 4 (audit) attend la livraison de l'audit immuable.
