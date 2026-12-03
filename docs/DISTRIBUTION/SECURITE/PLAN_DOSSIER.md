# Plan du dossier de sécurité

> **Pourquoi ce document existe.** `PLAN_DISTRIBUTION.md` §2 liste le dossier de sécurité
> comme prérequis bloquant : « il est demandé avant tout pilote, pas après ». C'est le
> document qu'un RSSI ouvre en premier, et celui qui décide si la revue technique a lieu.
>
> **Ce qu'il doit être** : un document **honnête**. Un dossier qui cache ses manques se fait
> démonter en revue, et la revue est perdue. Un dossier qui dit « pas encore livré, voici la
> date » garde la conversation ouverte.
>
> **État au 2026-12-03** : **sections 1 à 3 rédigées** dans
> [`DOSSIER_SECURITE.md`](DOSSIER_SECURITE.md) (v0.1, daté). Ce fichier reste le
> plan de constitution des sections 4 à 8. Les sections 1-3 sont celles qui
> débloquent la conversation avec un RSSI : elles sont livrées, les autres non.

## 1. Structure (60 questions type, 8 sections)

| Section | Questions | Contenu attendu | Source interne |
|---|---|---|---|
| 1. Hébergement et localisation | 8 | Où tournent les données, quel cloud, quelles régions, sous-traitants, transferts hors UE | `docs/ops/`, infra |
| 2. Chiffrement | 6 | Au repos, en transit, gestion des clés, rotation | Code + infra |
| 3. Authentification et accès | 10 | MFA, SSO, politique de mot de passe, RBAC, comptes de service, revue d'accès | `SSOService.php`, modules Auth |
| 4. Journalisation et audit | 8 | Quels événements, rétention, immuabilité, accès aux journaux | **Manque : audit immuable** |
| 5. Isolation des données (multi-tenant) | 7 | Modèle d'isolation, tests d'étanchéité, fuite entre tenants | Code + tests |
| 6. Sauvegarde et continuité | 6 | Fréquence, RPO/RTO, tests de restauration, plan de reprise | Infra |
| 7. Développement sécurisé | 8 | Revue de code, dépendances, SAST/DAST, gestion des vulnérabilités, délais de correction | CI (89 workflows) |
| 8. Conformité et sous-traitance | 7 | RGPD, DPA, sous-traitants, notification d'incident, certifications | **Manque : SOC 2 / ISO 27001** |

## 2. Ce qu'on peut répondre aujourd'hui, et ce qu'on ne peut pas

C'est la partie qui fait la différence entre un dossier utile et un dossier de façade.

### Répondable avec preuve

| Sujet | Réponse | Preuve |
|---|---|---|
| Isolation multi-tenant | Modèle par tenant, `tenant_id` sur les tables métier | Code + tests d'étanchéité |
| RBAC | Rôles et permissions par module | Modules Auth |
| Chiffrement en transit | TLS sur toutes les surfaces | Infra |
| Développement sécurisé | 89 workflows CI, dont analyse de dépendances | `.github/workflows/` |
| API documentée | Contrat OpenAPI, 2 003 chemins | `api/openapi.yaml` |
| Auto-hébergement | Possible : le client peut héberger chez lui | Docs déploiement |

### Non répondable au 2026-12-02 — à dire tel quel

| Sujet | Réalité | Ce qu'on répond |
|---|---|---|
| **SSO SAML 2.0** | `SSOService.php` déclare `'saml' => false` | « Non livré. Cible : [date]. En attendant : OIDC et MFA. » |
| **Audit immuable** | Journal applicatif, pas de piste append-only | « Journal applicatif disponible ; piste inaltérable en cours. Cible : [date]. » |
| **SCIM 2.0** | 0 occurrence dans le code | « Provisioning manuel documenté ; SCIM en cours. » |
| **SOC 2 / ISO 27001** | Aucune certification | « Non certifié. Voici nos pratiques ; la certification n'est pas au programme 2026. » |
| **Test de charge 1 000+** | Non mesuré au-delà de quelques centaines | « Test de charge à faire avant le pilote, pas pendant. » |
| **Politique de rétention** | Non formalisée par type de donnée | « À formaliser. » |

> **Règle** : chaque ligne « non répondable » porte une **date cible** ou la mention
> « pas au programme ». Une case vide se lit comme un mensonge par omission.

## 3. Ordre de constitution

| Étape | Contenu | Dépend de | Durée |
|---|---|---|---|
| 1 | Sections 1, 2, 6 (hébergement, chiffrement, sauvegarde) — les plus factuelles | Infra | 1 sem. |
| 2 | Sections 3, 5 (auth, isolation) — s'appuient sur le code existant | Code | 1 sem. |
| 3 | Section 7 (dev sécurisé) — extraire des 89 workflows | CI | 3 j |
| 4 | Section 4 (audit) — **après** livraison de l'audit immuable | P0 | — |
| 5 | Section 8 (conformité) — DPA, sous-traitants, RGPD | Juridique | 1 sem. |
| 6 | Relecture par un tiers (avocat ou consultant sécurité) | Étapes 1-5 | 1 sem. |

**Ne pas attendre la section 4 pour envoyer les sections 1-3.** Un RSSI préfère un dossier
partiel daté à un dossier complet en retard — et les sections 1-3 sont celles qui débloquent
la conversation.

## 4. Format de livraison

- **PDF daté**, avec un numéro de version (`v0.1`, `v0.2`…) et la date de mise à jour en
  pied de page. Un dossier non daté est un dossier qu'on ne peut pas citer.
- **Un tableau « écarts connus »** en annexe, identique à la §2 ci-dessus. C'est la page que
  le RSSI lira en premier.
- **Sous NDA** si le client le demande — mais le contenu des sections 1-3 n'a rien de
  confidentiel : le retenir donne l'impression qu'on cache quelque chose.

## 5. Ce qui ne va pas dans ce dossier

- Des captures d'écran de l'interface : ce n'est pas de la sécurité.
- Des affirmations sans preuve (« nous appliquons les meilleures pratiques »).
- Des certifications « en cours » sans date : « en cours » sans échéance ne veut rien dire.
- Le nom de clients sans autorisation écrite.
