# Brief technique — les 4 chantiers de code des prérequis P0

> **Statut :** brief de conception. Le chantier 3 (audit immuable) est **livré** (#10156) ; les trois autres restent à ouvrir.
> **Date :** 2026-12-03 · **Référence :** `PLAN_DISTRIBUTION.md` §2 et §3 (phase P0).
> **Public :** équipe technique. Ce document dit *quoi construire*, *où*, *comment on
> prouve que c'est construit*, et *combien de temps ça prend*. Il ne remplace pas les
> issues : chaque lot ci-dessous devient une issue à l'ouverture du chantier.
>
> **Règle de lecture.** Chaque prérequis porte un **état vérifié dans le code au
> 2026-12-03**, pas une intention. Un état « absent » est un fait mesuré, pas un
> jugement. Les estimations sont des estimations : elles sont données en semaines
> d'ingénieur, pas en dates de livraison.
>
> ⚠️ **4 chantiers de code ≠ 4 prérequis bloquants.** Ce document couvre les quatre
> prérequis qui demandent du code. La règle de blocage du plan porte sur **sept**
> lignes (`SUIVI.md` §1.1) : les trois autres — dossier de sécurité complet,
> référentiel de paie DZ validé par un conseil local, test de charge 1 000+ — ne
> sont pas des chantiers de code et sont suivis au même registre. Le tableau de
> bord mesure les sept (`distribution-status.py`, aujourd'hui **1/7**).

## 0. Pourquoi ces quatre-là, et pas d'autres

`PLAN_DISTRIBUTION.md` §2 déclare ces quatre chantiers bloquants avant le premier appel
commercial. Le raisonnement est le même pour les quatre : **un pilote perdu sur une
revue DSI ferme le segment**, et le segment ne se rouvre pas avec le même compte.

| Prérequis | Ce qu'il débloque | Ce qui se passe sans lui |
|---|---|---|
| SAML 2.0 | La revue d'architecture du DSI | Le DSI refuse l'outil : pas de SSO fédéré = pas d'identité maîtrisée |
| Multi-entités | Le besoin n° 1 du DAF | Une paie par entité, un total groupe : impossible à produire |
| Audit immuable | Le besoin n° 3, aussi critique que la paie | Le RSSI ne peut pas répondre « qui a modifié ce bulletin, et quand » |
| SCIM 2.0 | L'exploitation à 500-5 000 salariés | Arrivées/départs manuels : le DSI compte les heures |

Le **dossier de sécurité** est le cinquième prérequis du plan, mais il n'est pas un
chantier de code : il est traité dans `DOSSIER_SECURITE.md`.

## 1. État mesuré au 2026-12-03

| # | Prérequis | État | Preuve dans le dépôt |
|---|---|---|---|
| 1 | SAML 2.0 | ❌ **absent** | `api/app/Core/Auth/Infrastructure/Services/SSO/SSOService.php` l. 31-34 : `VALIDATION_AVAILABLE_BY_PROVIDER = ['oidc' => true, 'saml' => false]` ; `handleSAMLResponse()` l. 173-187 lève `SSOValidationNotImplementedException` |
| 2 | Multi-entités | ❌ **absent** | `api/database/migrations/public/2026_04_01_000002_create_companies_table.php` : aucune colonne de rattachement (`parent_company_id`, `group_id`) ; aucun modèle d'entité juridique dans `api/app/Modules` |
| 3 | Audit immuable | ✅ **livré** (#10156) | `2026_12_03_000100_10156_add_append_only_triggers_to_audit_logs.php` : triggers `BEFORE UPDATE OR DELETE` et `BEFORE TRUNCATE` sur `audit_logs`, exception de rétention RGPD par drapeau de session `app.audit_purge` (`auditLogRetentionOverride()`). Tests : `api/tests/Feature/Security/AuditLogImmutabilityTest.php` |
| 4 | SCIM 2.0 | ❌ **absent** | 0 occurrence de `scim` dans `api/app` (recherche insensible à la casse) |

**Ce qui existe déjà et qu'il ne faut pas reconstruire** — c'est la partie qui rend
l'estimation crédible :

- **OIDC est complet** : `OidcFlowService.php` + `OidcIdTokenValidator.php`
  (validation signature JWKS, `iss`/`aud`/`exp`/`nonce`). Le chemin SAML doit
  réutiliser la même structure de service, pas en inventer une.
- **La configuration SSO est déjà persistée et chiffrée** : table
  `company_sso_configs`, champs `certificate` et `client_secret` chiffrés via
  `Crypt::encryptString` (`SSOService.php` l. 20, 100-110).
- **Les routes SSO existent** : `api/routes/modules/sso.php` —
  `POST /sso/saml/{companyId}/callback` est déjà routé, throttlé (`throttle:10,1`)
  et validé en UUID. Il ne manque que le corps du handler.
- **L'isolation tenant est solide** : `BelongsToCompany` (global scope + fail-closed
  `TenantContextMissingException`), 31 tests d'isolation dédiés, garde CI
  `check-without-global-scope.sh`. Le multi-entités se construit **au-dessus** de ce
  modèle, jamais à côté.
- **Le journal d'audit a 90 writers** et une purge par tenant
  (`audit:purge`, rétention `CompanySetting.audit_retention_months`, défaut 36 mois).
  L'immutabilité s'ajoute à ce journal, elle ne le remplace pas.

## 2. Prérequis 1 — SAML 2.0 (Entra ID + ADFS)

### 2.1 Décision de conception

**Bibliothèque : `onelogin/php-saml`** (celle que le commentaire de
`SSOService.php` l. 26 nomme déjà). Pas d'implémentation maison de la validation
d'assertion : la signature XML, la canonicalisation et la protection contre les
attaques par signature wrapping sont exactement le genre de code qu'on ne réécrit
pas.

**Point d'entrée unique.** `handleSAMLResponse()` reste le seul chemin. Il ne
retourne plus une exception : il valide, puis délègue à la même fabrique de jeton
que `OidcFlowService` (`AuthService::login` → abilities tenant). Un seul endroit
délivre un token, quel que soit le fournisseur.

**Ce qu'on valide, dans cet ordre** (chaque étape est un test) :

1. **Signature** de la `Response` ou de l'`Assertion` avec le certificat IdP stocké
   (`company_sso_configs.certificate`, déjà chiffré au repos).
2. **Destination** = URL ACS attendue pour ce `companyId` (anti-relay).
3. **`InResponseTo`** = l'ID de la requête émise (anti-replay). Impose de stocker
   l'ID de requête : cache avec TTL 5 min, clé `saml:req:{companyId}:{id}`.
4. **Conditions** : `NotBefore` / `NotOnOrAfter` avec une tolérance d'horloge
   **≤ 120 s** (documentée, pas implicite).
5. **Audience** = `EntityID` du SP pour ce tenant.
6. **`NameID`** → résolution de l'employé, **scopée au tenant** (`BelongsToCompany`
   s'applique : une assertion d'un tenant ne peut pas authentifier dans un autre).

**Ce qu'on refuse explicitement** : assertion non signée, signature sur un élément
non référencé, `NameID` inconnu, `NameID` connu mais dans un autre tenant, réponse
rejouée. Chaque refus est journalisé dans `audit_logs` (action `auth.sso.saml.denied`)
avec le motif — c'est ce que le RSSI demandera.

### 2.2 Configuration par tenant

La table `company_sso_configs` existe. Champs SAML à ajouter (migration additive) :

| Colonne | Type | Rôle |
|---|---|---|
| `idp_entity_id` | string(255) | `EntityID` de l'IdP |
| `idp_sso_url` | string(500) | Endpoint SSO de l'IdP |
| `idp_slo_url` | string(500) nullable | Logout (optionnel en v1) |
| `sp_entity_id` | string(255) | `EntityID` du SP, généré |
| `acs_url` | string(500) | URL ACS, générée et affichée au client |
| `name_id_format` | string(100) | `emailAddress` par défaut |
| `attribute_map` | jsonb | correspondance attributs IdP → champs employé |
| `want_assertions_signed` | boolean | défaut `true` |

`certificate` et `client_secret` restent dans `SENSITIVE_FIELDS` : rien de nouveau
à chiffrer, le mécanisme existe.

### 2.3 Endpoints

| Méthode | Route | État |
|---|---|---|
| `GET` | `/sso/providers` | existe |
| `POST` | `/sso/saml/{companyId}/callback` | **routé, handler à écrire** |
| `GET` | `/sso/status` | existe |
| `POST` | `/sso/configure` | existe — accepter les champs SAML |
| `DELETE` | `/sso/disable` | existe |
| `GET` | `/sso/saml/{companyId}/metadata` | **à ajouter** — XML de métadonnées SP, ce que le DSI colle dans Entra ID |

L'endpoint `metadata` n'est pas un confort : sans lui, l'administrateur du client
saisit à la main une URL ACS et un EntityID, et se trompe une fois sur deux.

### 2.4 Tests d'acceptation

- Assertion valide Entra ID → token Sanctum, abilities tenant correctes.
- Assertion valide ADFS → idem (les deux IdP sont dans le périmètre, pas un seul).
- Signature invalide → 401, `audit_logs` porte `auth.sso.saml.denied`.
- Assertion rejouée (même `InResponseTo`) → 401.
- Assertion expirée (`NotOnOrAfter` dépassé de 5 min) → 401.
- Assertion d'un tenant A présentée sur l'URL du tenant B → 401, **et** aucune
  ligne créée dans le tenant B.
- `NameID` inconnu → 401 avec un message qui ne révèle pas l'existence du compte.
- Test de non-régression : OIDC continue de fonctionner (le chemin partagé ne doit
  pas casser l'existant).

### 2.5 Estimation et dépendances

**4 à 6 semaines** : 2 sem. intégration + configuration, 2 sem. validation et
durcissement, 1-2 sem. tests croisés avec un vrai Entra ID et un vrai ADFS (le
tenant de test est un prérequis matériel, à demander dès le jour 1).

**Dépendance bloquante :** un tenant Entra ID et un ADFS de test. Sans eux, on
livre du code non prouvé — et un SSO non prouvé ne passe pas une revue.

## 3. Prérequis 2 — Multi-entités (groupe → entité → établissement)

### 3.1 Le problème réel

Aujourd'hui `companies` **est** le tenant **et** l'entité juridique. Un groupe de
5 entités = 5 tenants séparés, sans lien. Conséquences concrètes :

- pas de consolidation : le DAF additionne 5 exports à la main ;
- pas de vue groupe : aucun rôle ne voit plusieurs entités ;
- pas de paie consolidée : chaque entité calcule seule ;
- un salarié qui change d'entité change de compte.

**Ce qu'il ne faut pas faire** : créer un « tenant parent » qui contient les
autres. Ça casserait `BelongsToCompany`, les 31 tests d'isolation et la garde
`check-without-global-scope.sh`. Le modèle doit rester **plat** : chaque entité
reste un tenant à part entière, et une **relation** les relie.

### 3.2 Modèle retenu

Trois niveaux, deux tables nouvelles, zéro changement au modèle d'isolation :

```
group (nouveau, schéma public)
  └── group_entity (nouveau, schéma public)  ── 1:1 ──> companies (existant)
        └── sites (existant, tenant)          ── établissement
```

| Table | Schéma | Colonnes clés |
|---|---|---|
| `groups` | `public` | `id` uuid, `name`, `slug` unique, `country`, `currency`, `created_at` |
| `group_entities` | `public` | `id` uuid, `group_id` → `groups`, `company_id` → `companies` **unique**, `legal_name`, `registration_number`, `country`, `consolidation_method` (`full`/`equity`), `ownership_pct`, `active_from` |

**Pourquoi `group_entities` et pas une colonne `group_id` sur `companies`** : la
relation porte des attributs (méthode de consolidation, pourcentage de
détention, date d'entrée) qui n'ont rien à faire sur le tenant. Et une entité peut
sortir du groupe sans être supprimée : `active_from` / `active_to` gardent
l'historique, ce qu'un `group_id` nullable ne fait pas.

**`companies` n'est pas modifiée.** C'est la garantie que l'isolation existante
n'est pas touchée.

### 3.3 Rôles et accès

Un rôle **groupe** nouveau, distinct des rôles tenant :

| Rôle | Portée | Voit |
|---|---|---|
| `group_admin` | groupe | toutes les entités du groupe, en lecture + configuration |
| `group_cfo` | groupe | consolidation paie et effectifs, **lecture seule** sur les entités |
| rôles existants | une entité | inchangés |

**Règle dure :** un rôle groupe **ne donne jamais** le droit d'écrire dans une
entité. La consolidation est une lecture agrégée ; l'écriture reste locale. C'est
ce qui rend le modèle acceptable par un RSSI : le `group_cfo` ne peut pas modifier
un bulletin, il peut seulement le totaliser.

**Mécanisme d'accès** : un `group_admin` s'authentifie sur son entité de
rattachement, et le contexte groupe est résolu par `group_entities` — jamais par un
`search_path` élargi. La lecture multi-entités passe par un service dédié
(`GroupConsolidationService`) qui itère `TenantManager::withinTenant()` entité par
entité. **Aucune requête ne traverse deux tenants d'un coup.**

### 3.4 Consolidation paie

Le besoin n° 1 du DAF. Sortie attendue : un état par entité **et** un total
groupe, sur une période, avec la devise de chaque entité et la conversion.

| Élément | Règle |
|---|---|
| Périmètre | entités `active` à la date de la période |
| Devises | total par devise **et** total converti (taux daté, source à figer) |
| Méthode | `full` = 100 % ; `equity` = quote-part `ownership_pct` |
| Éliminations | prêts et avances inter-entités, à traiter en v2 (documenté comme limite) |
| Traçabilité | chaque consolidation génère une ligne `audit_logs` (`payroll.consolidate`) avec le périmètre exact |

**Limite assumée en v1** : pas d'élimination inter-entités, pas de retraitement
IAS 19. Un groupe qui exige un consolidation statutaire complète n'est pas la
cible du pilote — le pilote porte sur **une** entité.

### 3.5 Tests d'acceptation

- Un `group_cfo` voit les totaux de 3 entités, et **aucune** ligne de détail
  nominative d'une entité où il n'a pas de rôle tenant.
- Un `group_cfo` qui tente un `PATCH` sur un bulletin → 403.
- Un utilisateur d'une entité hors groupe ne voit rien du groupe.
- Consolidation de 3 entités, 2 devises → total par devise + total converti,
  vérifié au centime contre un calcul manuel.
- Une entité sortie du groupe (`active_to` passé) n'apparaît plus dans la
  consolidation de la période suivante, mais reste dans l'historique.
- Les 31 tests d'isolation existants passent **sans modification** — c'est le
  critère qui prouve que le modèle plat est respecté.

### 3.6 Estimation et dépendances

**8 à 10 semaines** : 2 sem. schéma et modèles, 3 sem. rôles et résolution de
contexte, 3 sem. consolidation et devises, 2 sem. tests et durcissement.

**Dépendance :** la définition de la devise de consolidation et de la source des
taux de change est une décision **produit**, pas technique. À trancher avant la
semaine 3, sinon le lot 3 se bloque.

## 4. Prérequis 3 — Audit immuable (piste append-only)

> **État au 2026-12-03 : couches 1 et 2 livrées (#10156). Couche 3 non livrée.**
>
> Ce qui est en place : `REVOKE UPDATE/DELETE/TRUNCATE FROM PUBLIC` (best-effort)
> et les triggers `BEFORE UPDATE OR DELETE` / `BEFORE TRUNCATE` sur `audit_logs`,
> avec l'exception de rétention RGPD par drapeau de session `app.audit_purge`
> (`auditLogRetentionOverride()`). Vérifié sur PostgreSQL 15 réel.
>
> Ce qui reste : la **couche 3** (chaînage `prev_hash`/`row_hash`/`sequence_no` et
> `audit:verify-chain`). Elle ne bloque pas la revue DSI — les couches 1 et 2
> répondent à « peut-on modifier le journal ? » par non — mais elle répond à
> « comment le prouvez-vous si quelqu'un a restauré un dump ancien ? ». À ouvrir
> comme chantier distinct avant la première revue technique d'un groupe.

### 4.1 Le problème réel

`audit_logs` existe et 90 fichiers y écrivent. Mais **rien n'empêche de la
modifier** : le propriétaire de la table, une migration, ou un `UPDATE` direct en
SQL peuvent réécrire l'histoire. Un journal qu'on peut réécrire n'est pas une
preuve — et c'est exactement la question du RSSI : « comment savez-vous que ce
n'est pas modifié ? ».

### 4.2 Le précédent à réutiliser

`tax_rate_change_log` a déjà résolu ce problème (issue #1927,
`2026_08_14_000011_add_append_only_trigger_to_tax_rate_change_log.php`) :
`REVOKE UPDATE/DELETE` + trigger `BEFORE UPDATE OR DELETE` qui lève `P0001`.
**On applique le même patron à `audit_logs`**, pas un mécanisme nouveau.

### 4.3 Conception

**Trois couches, parce qu'une seule ne suffit pas :**

| Couche | Mécanisme | Ce qu'elle arrête |
|---|---|---|
| 1. Privilèges | `REVOKE UPDATE, DELETE ON audit_logs FROM PUBLIC` et du rôle applicatif | L'écriture accidentelle par le code |
| 2. Trigger | `BEFORE UPDATE OR DELETE ... RAISE EXCEPTION` | Le propriétaire de la table, un `GRANT` futur, un `psql` manuel |
| 3. Chaînage | `prev_hash` + `row_hash` (SHA-256 sur les colonnes + `prev_hash`) | La réécriture **cohérente** : modifier une ligne casse toute la chaîne suivante |

La couche 3 est celle qui répond vraiment à « comment le prouvez-vous ». Les
couches 1 et 2 empêchent la modification ; la couche 3 la **détecte** si elle a
eu lieu hors du contrôle applicatif (restauration d'un dump ancien, accès DBA).

**Colonnes à ajouter** (migration additive, nullable pour l'historique) :

| Colonne | Type | Rôle |
|---|---|---|
| `prev_hash` | char(64) nullable | hash de la ligne précédente du tenant |
| `row_hash` | char(64) nullable | SHA-256(`prev_hash` ‖ colonnes normalisées) |
| `sequence_no` | bigint nullable | ordre strict par tenant, unique par `company_id` |

**Le calcul du hash est fait par un trigger `BEFORE INSERT`**, pas par le code
applicatif : 90 writers ne peuvent pas être corrigés un par un, et un writer
oublié casserait la chaîne. Le trigger lit la dernière ligne du tenant
(`ORDER BY sequence_no DESC LIMIT 1`), calcule, insère. Coût : un index sur
`(company_id, sequence_no)`.

**Vérification** : commande `audit:verify-chain [--company=] [--from=] [--to=]`
qui recalcule la chaîne et sort en erreur à la première rupture, avec la ligne
fautive. C'est cette commande que le RSSI lance devant vous.

**Purge et immuabilité.** `audit:purge` supprime des lignes : c'est incompatible
avec un trigger `BEFORE DELETE`. Deux options, à trancher :

- **retenu** : la purge devient une **archivage** — les lignes sortent vers une
  table `audit_logs_archive` (même trigger, même chaîne) et la ligne d'origine est
  supprimée par un rôle dédié qui contourne le trigger (`ALTER TABLE ... DISABLE
  TRIGGER` dans une transaction, journalisé). Complexe.
- **plus simple, recommandé** : la purge n'efface plus, elle **anonymise** les
  champs personnels (`old_values`, `new_values`, `ip_address`, `user_agent`) et
  conserve la ligne et son hash. La chaîne reste vérifiable, la rétention RGPD est
  respectée sur les données personnelles, et l'immuabilité de la piste est
  préservée. **C'est la seule option qui tient les deux contraintes à la fois.**

### 4.4 Tests d'acceptation

- `UPDATE audit_logs SET action='x'` → erreur `P0001`.
- `DELETE FROM audit_logs` → erreur `P0001`.
- Insertion normale → `row_hash` et `prev_hash` cohérents, `sequence_no` strictement
  croissant par tenant.
- Modification d'une ligne **après avoir désactivé le trigger** (simulation d'un
  accès DBA) → `audit:verify-chain` échoue et nomme la ligne.
- Deux tenants : les chaînes sont **indépendantes** (le `prev_hash` d'un tenant ne
  référence jamais l'autre).
- `audit:purge` en mode anonymisation → les champs personnels sont vidés, la ligne
  et le hash restent, `verify-chain` passe toujours.
- Insertion concurrente sur le même tenant → pas de collision de `sequence_no`
  (contrainte unique + retry, à tester sous charge).

### 4.5 Estimation et dépendances

**3 à 4 semaines** : 1 sem. migration et trigger, 1 sem. chaînage et commande de
vérification, 1 sem. refonte de la purge, 1 sem. tests de concurrence.

**Dépendance :** la décision « anonymiser plutôt que supprimer » est juridique
autant que technique — elle doit être validée par la personne qui porte le RGPD
avant d'écrire la migration.

## 5. Prérequis 4 — SCIM 2.0 (provisioning)

### 5.1 Le problème réel

À 500-5 000 salariés, les arrivées et départs ne se saisissent pas à la main. Le
DSI attend que son IdP (Entra ID, Okta) crée, met à jour et **désactive** les
comptes automatiquement. Sans SCIM, chaque départ est un compte à fermer à la
main — et un compte oublié est un incident de sécurité.

### 5.2 Conception

**SCIM 2.0 (RFC 7643/7644), sous-ensemble strict.** On n'implémente pas tout le
standard : on implémente ce qu'Entra ID et Okta utilisent réellement.

| Ressource | Endpoints | Opérations |
|---|---|---|
| `User` | `/scim/v2/Users` | `GET` (liste + filtre), `GET /{id}`, `POST`, `PATCH`, `DELETE` |
| `Group` | `/scim/v2/Groups` | `GET`, `POST`, `PATCH`, `DELETE` — mappé sur les équipes/départements |

**Authentification** : Bearer token par tenant, stocké chiffré (même mécanisme que
`client_secret`), avec un scope `scim:provision`. Un token SCIM ne donne **aucun**
autre droit.

**Mapping `User` → `employees`** :

| SCIM | Employé | Règle |
|---|---|---|
| `userName` | `email` | identifiant unique, contrainte globale existante |
| `name.givenName` / `familyName` | `first_name` / `last_name` | |
| `active` | `is_active` | **`false` = désactivation immédiate**, pas suppression |
| `externalId` | `scim_external_id` (nouveau) | clé d'idempotence de l'IdP |
| `groups` | équipes / départements | via `Group` |

**Désactivation ≠ suppression.** Un `DELETE` SCIM met `active = false` et révoque
les tokens. La suppression physique reste une opération RH manuelle, tracée. Un
provisioning qui supprime des employés sur un `DELETE` d'IdP est un incident qui
attend son heure.

**Idempotence.** `externalId` est la clé : un `POST` rejoué avec le même
`externalId` met à jour au lieu de créer un doublon. C'est ce qui rend la
resynchronisation sûre.

**Isolation.** Le token SCIM est lié à **un** tenant. Un token du tenant A qui
appelle `/scim/v2/Users` ne voit que les employés de A — `BelongsToCompany`
s'applique, et le test le prouve.

### 5.3 Tests d'acceptation

- `POST /Users` avec `externalId` neuf → employé créé, `201`, `Location` correct.
- `POST` rejoué avec le même `externalId` → mise à jour, pas de doublon.
- `PATCH` `active: false` → employé désactivé, tokens révoqués, connexion refusée.
- `DELETE` → désactivation, **pas** de suppression physique.
- `GET /Users?filter=userName eq "x"` → un seul résultat, format SCIM correct.
- Token du tenant A → ne voit aucun employé de B (test d'isolation dédié).
- Token sans scope `scim:provision` → 403.
- Pagination (`startIndex`, `count`) et `totalResults` corrects sur 1 000 employés.
- Test d'intégration réel avec le provisionneur Entra ID (le seul qui prouve
  quelque chose).

### 5.4 Estimation et dépendances

**3 à 4 semaines** : 1 sem. ressources et mapping, 1 sem. auth et isolation,
1 sem. PATCH et idempotence, 1 sem. tests avec un vrai IdP.

**Dépendance :** un tenant Entra ID avec le provisioning SCIM activé (le même que
pour SAML, à demander ensemble).

## 6. Séquence et chemin critique

Les quatre lots ne sont pas indépendants. L'ordre qui minimise le risque :

| Semaine | Lot | Pourquoi cet ordre |
|---|---|---|
| 1-6 | **SAML** | Débloque la revue DSI ; réutilise l'infrastructure SSO existante |
| 1-4 | **Audit immuable** (en parallèle) | Indépendant du reste, et le dossier de sécurité §4 en dépend |
| 5-14 | **Multi-entités** | Le plus long ; démarre quand SAML est stabilisé |
| 11-14 | **SCIM** (en parallèle de la fin du multi-entités) | Dépend de SAML (même IdP de test) |

**Chemin critique : multi-entités (10 semaines).** C'est lui qui fixe la date de
sortie de la phase P0, pas SAML. Le plan annonce 4-5 mois : c'est cohérent avec
cette séquence à deux ingénieurs, avec une marge.

**Ce qui peut faire glisser** : l'accès aux tenants de test Entra ID et ADFS. Sans
eux, SAML et SCIM ne sont pas prouvés, et un prérequis non prouvé n'est pas vert.
**À demander en semaine 1, pas en semaine 5.**

## 7. Définition de « vert »

Un prérequis n'est pas vert parce que le code est mergé. Il est vert quand :

1. les tests d'acceptation de sa section passent en CI ;
2. il a été exercé **contre un vrai IdP** (SAML, SCIM) ou **sur un vrai groupe de
   test** (multi-entités) ;
3. la ligne correspondante de `SUIVI.md` passe de `bloqué` à `fait`, avec l'URL de
   la PR comme preuve ;
4. `distribution-status.py --check` affiche un prérequis vert de plus.

Tant que ces quatre conditions ne sont pas réunies, la prospection reste fermée
(`PLAN_DISTRIBUTION.md` §2). Un prérequis « presque fini » n'ouvre rien.

## 8. Ce qu'on ne fait pas dans ce chantier

- **Pas de refonte du modèle tenant.** `BelongsToCompany` et le schéma partagé
  (ADR-0028) restent tels quels. Le multi-entités est une relation, pas un nouveau
  modèle d'isolation.
- **Pas de SSO « générique ».** Deux IdP nommés (Entra ID, ADFS) et c'est tout. Un
  support « tous les IdP » est un support d'aucun.
- **Pas de SCIM complet.** Le sous-ensemble qu'Entra ID et Okta utilisent, prouvé,
  vaut mieux que la RFC entière non testée.
- **Pas de nouvelle bibliothèque d'audit.** Le patron `tax_rate_change_log` existe
  et fonctionne : on le réutilise.
- **Pas de promesse de date publique** avant que le lot correspondant ne soit vert.