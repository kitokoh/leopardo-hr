# Suivi de distribution — registre d'état unique

> **Règle de vérité** : une action n'est `publié` que si la colonne `URL` est remplie.
> `fait` = produite mais pas diffusée. `à faire` = décidée, pas commencée.
> `bloqué` = décidée mais interdite par un prérequis non livré (voir §1).
> `abandonné` = décidée puis écartée, avec sa raison.
>
> Les compteurs sont mesurés par `scripts/distribution-status.py` — ne pas les saisir à la main.
>
> Statuts autorisés : `à faire` · `fait` · `publié` · `bloqué` · `abandonné`
>
> **Deux volets, un seul registre.** Depuis l'ADR-GTM-001 (2026-12-01), la stratégie de
> référence est le cycle entreprise (`PLAN_DISTRIBUTION.md`). Le volet **A — entreprise**
> porte la stratégie ; le volet **B — self-serve** est le canal secondaire délimité. Un
> tableau unique qui mélangeait les deux laissait croire que 30 fiches d'annuaire valaient
> un plan de vente : c'est exactement ce que l'audit du 2026-12-01 a corrigé.

---

## 1. Volet A — Entreprise (stratégie principale)

Cible : groupe multi-entités 500-5 000 salariés. Entrée par le **DAF**. Produit d'appel :
**pilote payant 12 semaines**, jamais l'essai 14 jours.

### 1.1 P0 — Prérequis bloquants

Tant que ces lignes ne sont pas `fait`, **aucune action de P2 n'est lancée** : un pilote
brûlé sur une revue DSI ferme le segment. État vérifié dans le code le **2026-12-02**.

Les quatre chantiers de code portent une issue de référence dans la colonne `URL` : c'est
là que vit l'avancement, cette ligne ne fait que refléter son état. Une ligne repasse à
`fait` quand l'issue est fermée par un merge sur `main`, jamais sur simple déclaration
(la règle anti-« ghost close » de `.github/workflows/issue-governance-guard.yml`).

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| SSO SAML 2.0 (Entra ID + ADFS) | entreprise | prérequis | contrôle | DSI | bloqué | https://github.com/kitokoh/leopardo-hr/issues/10151 | 2026-12-02 | Oui | `SSOService.php` l. 33 : `'saml' => false` — brief : `SECURITE/PREREQUIS_P0.md` §2 |
| Multi-entités (groupe → entité → établissement) | entreprise | prérequis | paie | DAF | bloqué | https://github.com/kitokoh/leopardo-hr/issues/10152 | 2026-12-02 | Oui | Aucun modèle d'entité juridique dans `api/app/Modules` — brief : `SECURITE/PREREQUIS_P0.md` §3 |
| Audit immuable (piste append-only) | entreprise | prérequis | contrôle | RSSI | fait | https://github.com/kitokoh/leopardo-hr/issues/10153 | 2026-12-03 | Oui | Triggers `BEFORE UPDATE OR DELETE` + `BEFORE TRUNCATE` sur `audit_logs` (#10156) ; purge RGPD via `auditLogRetentionOverride()` — brief : `SECURITE/PREREQUIS_P0.md` §4 |
| SCIM 2.0 (provisioning) | entreprise | prérequis | contrôle | DSI | bloqué | https://github.com/kitokoh/leopardo-hr/issues/10154 | 2026-12-02 | Oui | 0 occurrence de `scim` dans `api/app` — brief : `SECURITE/PREREQUIS_P0.md` §5 |
| Dossier de sécurité (60 questions type) | entreprise | prérequis | contrôle | RSSI | à faire | — | 2026-12-03 | Humain | Sections 1-3 rédigées : `SECURITE/DOSSIER_SECURITE.md` ; plan : `SECURITE/PLAN_DOSSIER.md` |
| Validation du référentiel de paie DZ par un conseil local | entreprise | prérequis | paie | DAF | à faire | — | — | Humain | Référentiels en statut `pilot` |
| Test de charge 1 000+ salariés | entreprise | prérequis | pointage | DSI | à faire | — | — | Oui | Charge non mesurée au-delà de quelques centaines |

### 1.2 P1 — Ciblage

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Grille de sélection des comptes (5 critères) | entreprise | ciblage | produit | CRM | fait | — | 2026-12-02 | Oui | `PLAN_DISTRIBUTION.md` §3 (P1) |
| Liste nominative de 10 groupes (hors dépôt public) | entreprise | ciblage | produit | CRM | à faire | — | — | Humain | Vit dans le CRM, `owner_id` renseigné |
| Cartographie DAF / DSI par compte | entreprise | ciblage | produit | CRM | à faire | — | — | Humain | — |

### 1.3 P2 — Outbound DAF

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Séquence outbound nominative (4 étapes) | entreprise | prospection | paie | DAF | fait | — | 2026-12-02 | Oui | `PLAN_DISTRIBUTION.md` §3 (P2) |
| 10 messages nominatifs (un par compte) | entreprise | prospection | paie | DAF | bloqué | — | — | Humain | Dépend de P0 et de la liste P1 |
| 3-5 conversations DAF qualifiées | entreprise | prospection | paie | DAF | bloqué | — | — | Humain | Dépend de P0 |

### 1.4 P3 — Démonstration

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Scénario de démo sur données client anonymisées | entreprise | démonstration | paie | DAF | à faire | — | — | Oui | — |
| Revue technique DSI (dossier de sécurité en main) | entreprise | démonstration | contrôle | DSI | bloqué | — | — | Humain | Dépend de P0 |

### 1.5 P4 — Pilote payant

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Contrat de pilote type (12 sem., 8-15 k€) | entreprise | pilote | paie | Achats | à faire | — | — | Humain | — |
| Critères de succès écrits (3 paies sans erreur, 100 % heures prouvées) | entreprise | pilote | paie | DAF | fait | — | 2026-12-02 | Oui | `PLAN_DISTRIBUTION.md` §3 |
| 1 pilote payant signé | entreprise | pilote | paie | DAF | bloqué | — | — | Humain | Dépend de P0-P3 |

### 1.6 P5 — Référence

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Étude de cas chiffrée (1 référence nommable) | entreprise | référence | paie | Marché | à faire | — | — | Humain | Après P4 |
| Deuxième groupe, secteur différent | entreprise | référence | paie | Marché | à faire | — | — | Humain | Après P5.1 |

---

## 2. Volet B — Self-serve (canal secondaire, délimité)

Sert les leads `cold` et `warm` arrivés par recherche organique. **Ne structure ni le
message ni l'organisation commerciale.** Un lead `hot` (score ≥ 70) ne reçoit jamais
l'essai : il reçoit le pilote payant (`QUALIFICATION_LEADS.md`).

| Action | Volet | Catégorie | Objet | Cible | Statut | URL | Date | Owner | Preuve |
|---|---|---|---|---|---|---|---|---|---|
| Fiche GitHub (topics, social preview) | self-serve | référencement | produit | GitHub | publié | https://github.com/kitokoh/leopardo-hr | 2026-12-03 | Oui | Description + 14 topics alignés sur `REFERENCEMENT/TEXTES.md` §1.1 (#10146) |
| Fiche AlternativeTo | self-serve | référencement | produit | AlternativeTo | à faire | — | — | Oui | — |
| Fiche OpenAlternative | self-serve | référencement | produit | OpenAlternative | à faire | — | — | Oui | — |
| Fiche LibHunt | self-serve | référencement | produit | LibHunt | à faire | — | — | Oui | — |
| Fiche awesome-selfhosted | self-serve | référencement | produit | GitHub awesome-selfhosted | à faire | — | — | Oui | — |
| Fiche selfh.st | self-serve | référencement | produit | selfh.st | à faire | — | — | Oui | — |
| Fiche StackShare | self-serve | référencement | produit | StackShare | à faire | — | — | Oui | — |
| Fiche FOSS Hub | self-serve | référencement | produit | FOSS Hub | à faire | — | — | Oui | — |
| Fiche SourceForge | self-serve | référencement | produit | SourceForge | à faire | — | — | Oui | — |
| Fiche SaaSHub | self-serve | référencement | produit | SaaSHub | à faire | — | — | Oui | — |
| Fiche Capterra | self-serve | référencement | produit | Capterra | à faire | — | — | Humain | — |
| Fiche GetApp | self-serve | référencement | produit | GetApp | à faire | — | — | Humain | — |
| Fiche G2 | self-serve | référencement | produit | G2 | à faire | — | — | Humain | — |
| Fiche Crunchbase | self-serve | référencement | produit | Crunchbase | à faire | — | — | Humain | — |
| Fiche F6S | self-serve | référencement | produit | F6S | à faire | — | — | Humain | — |
| Fiche VC4A | self-serve | référencement | produit | VC4A | à faire | — | — | Humain | — |
| Fiche Wellfound | self-serve | référencement | produit | Wellfound | à faire | — | — | Humain | — |
| Fiche BetaList | self-serve | référencement | produit | BetaList | à faire | — | — | Humain | — |
| Lancement Product Hunt | self-serve | publicité | produit | Product Hunt | à faire | — | — | Humain | — |
| Show HN | self-serve | faire connaître | produit | Hacker News | à faire | — | — | Oui | — |
| Fil r/selfhosted, r/opensource, r/smallbusiness | self-serve | faire connaître | produit | Reddit | à faire | — | — | Oui | — |
| Article dev.to (canonique vers la vitrine) | self-serve | faire connaître | produit | dev.to | à faire | — | — | Oui | — |
| Article Hashnode | self-serve | faire connaître | produit | Hashnode | à faire | — | — | Oui | — |
| Vidéo démonstration pointage | self-serve | démonstration | pointage | YouTube | à faire | — | — | Humain | — |
| Vidéo démonstration paie | self-serve | démonstration | paie | YouTube | à faire | — | — | Humain | — |
| Vidéo sensibilisation fracture numérique PME | self-serve | sensibilisation | produit | LinkedIn | à faire | — | — | Humain | — |
| Vidéo publicité noyau RH | self-serve | publicité | rh | LinkedIn | à faire | — | — | Humain | — |
| Vidéo courte (Reels) pointage terrain | self-serve | publicité | pointage | TikTok/Reels | à faire | — | — | Humain | — |
| Post LinkedIn — positionnement suite métier | self-serve | faire connaître | produit | LinkedIn | à faire | — | — | Humain | — |
| Thread X — pourquoi une suite et pas un SaaS RH | self-serve | faire connaître | produit | X/Twitter | à faire | — | — | Humain | — |
| Communautés FB/WhatsApp DZ/MA/TN | self-serve | faire connaître | produit | Facebook/WhatsApp | à faire | — | — | Humain | — |
| Communautés FB/WhatsApp SN/CI | self-serve | faire connaître | produit | Facebook/WhatsApp | à faire | — | — | Humain | — |
| Page vitrine — alternatives | self-serve | référencement | produit | Vitrine | à faire | — | — | Oui | — |
| Page vitrine — comparatifs « vs » | self-serve | référencement | produit | Vitrine | à faire | — | — | Oui | — |
| Blog vitrine — réactivation | self-serve | référencement | produit | Vitrine | à faire | — | — | Oui | — |

---

## 3. Résultats — ce qui compte comme succès

Pas le nombre de publications : le nombre de **conversations qualifiées avec un DAF** puis
de **pilotes signés**. Une vague qui produit 20 posts et 0 conversation est un échec, et le
tableau de bord doit le montrer. Valeurs saisies à la main **uniquement** depuis le CRM ou
un contrat — jamais estimées.

| Métrique | Cible 6 mois | Valeur | Source | Mesuré le |
|---|---|---|---|---|
| Comptes ciblés nommés | 10 | 0 | CRM (`owner_id` renseigné) | 2026-12-02 |
| Conversations DAF qualifiées | 3-5 | 0 | CRM (statut `qualified`) | 2026-12-02 |
| Revues techniques DSI | 1-2 | 0 | CRM | 2026-12-02 |
| Pilotes payants signés | 1 | 0 | Contrat | 2026-12-02 |
| Leads `hot` non rappelés sous 24 h ouvrées | 0 | — | `marketing:leads-sla-check` | 2026-12-02 |
| Prérequis P0 verts | 7 | 1 | Ce registre §1.1 | 2026-12-03 |

---

## 4. Le plan de partage — où il vit

Ce registre dit **où en est chaque action**. Il ne dit pas **qui partage quoi,
quand, ni à quel indicateur on s'arrête** : c'est le rôle du plan de partage,
qui est un document distinct et qui ne contient aucun état.

| Question | Document | Nature |
|---|---|---|
| Qui partage quoi, quand, à quelle cadence ? | [`PLAN_PARTAGE_ET_SUIVI.md`](PLAN_PARTAGE_ET_SUIVI.md) | décide |
| Combien ça rapporte, combien ça coûte ? | [`BUSINESS_PLAN.md`](BUSINESS_PLAN.md) | décide |
| Sous quel nom et quel domaine ? | [`MARQUES_ET_IDENTITES.md`](MARQUES_ET_IDENTITES.md) | décide |
| Quels canaux, chaud ou froid ? | [`ACQUISITION.md`](ACQUISITION.md) | décide |
| Quels marchés, quels angles ? | [`INTERNATIONAL.md`](INTERNATIONAL.md) | décide |
| **Où en est chaque action ?** | **ce fichier** | **enregistre** |
| Les compteurs sont-ils cohérents ? | `scripts/distribution-status.py --check` | mesure |

**Règle de séparation :** une ligne de ce registre ne décrit jamais un plan, et
un plan ne contient jamais un état. Un plan qui enregistre son propre
avancement finit par se déclarer vert — c'est exactement le défaut que l'audit
du 2026-12-01 a corrigé sur les tableaux de bord saisis à la main.
