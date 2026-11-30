# Qualification des leads — grille, score, SLA

> **Statut :** actif depuis #10066 (2026-12-01).
> **Portée :** leads d'acquisition capturés par les formulaires publics
> (`marketing_leads`, base `public`), avant transfert éventuel vers le CRM
> tenant (`crm_leads`).
> **Code :** `api/app/Modules/Marketing/Domain/Services/LeadQualificationScorer.php`,
> `api/app/Modules/Marketing/Application/Actions/CaptureMarketingLead.php`,
> `api/app/Modules/Marketing/Interfaces/Console/Commands/CheckLeadSlaCommand.php`.

## Pourquoi ce document existe

L'audit de qualification du 2026-12-01 a constaté que l'infrastructure de
capture était solide — persistance durable avec fast-path, anti-spam à trois
signaux, pipeline à cinq états — mais qu'**aucun modèle de qualification
n'existait**. Le pipeline disait *où en est* un lead, jamais *s'il vaut la
peine* d'être travaillé. Le champ `crm_leads.score` existait en base avec
`default(0)` et **aucune logique ne le calculait** : un champ manuel, donc
inutilisé.

Conséquence concrète : un groupe de 5 000 salariés et une boutique de trois
personnes atterrissaient dans la même file, avec le même essai self-serve.

## 1. Grille de qualification (0-100)

Six critères, tous déclarés par le prospect dans le formulaire. Aucune
inférence, aucun modèle statistique : deux appels avec les mêmes entrées
rendent le même score, et chaque point est explicable au commercial qui lit
la fiche.

| Critère | Poids max | Valeurs et points | Justification |
|---|---|---|---|
| **Effectif** | 30 | `1-10` 0 · `11-50` 4 · `51-200` 10 · `201-500` 18 · `501-1000` 24 · `1001-5000` 28 · `5000+` 30 | La cible entreprise commence à 500 salariés ; en dessous, le self-serve suffit. |
| **Entités juridiques** | 20 | `1` 0 · `2-5` 10 · `6-20` 16 · `20+` 20 | Consolider la paie de six sociétés n'est pas le même produit qu'un pointage de boutique : c'est le besoin qui déclenche un achat groupe. |
| **Rôle du contact** | 20 | `cfo` 20 · `daf` 20 · `founder` 16 · `manager` 10 · `operations` 8 · `hr` 6 · `other` 0 | `REPOSITIONNEMENT_2026.md` l. 124 : « on entre par le DAF, jamais par la DRH ». La DRH est l'utilisateur, pas le déclencheur d'achat. |
| **Secteur / verticale** | 15 | verticales packagées 15 · `construction`/`logistics` 10 · `other` 0 | Une verticale packagée se déploie sans projet d'intégration. |
| **Outil actuel** | 10 | `legacy_onprem` 10 · `competitor_ending` 10 · `competitor` 6 · `spreadsheets` 4 · `none` 0 | Un outil en fin de contrat crée une échéance réelle ; « aucun outil » veut dire qu'il faut d'abord convaincre. |
| **Échéance** | 5 | `immediate` 5 · `quarter` 4 · `year` 2 · `none` 0 | Un projet daté se travaille ; « un jour » ne se travaille pas. |

### Bandes de lecture

| Bande | Score | Aiguillage |
|---|---|---|
| `hot` | ≥ 70 | Cycle entreprise : rappel sous 24 h ouvrées, qualification téléphonique, pilote payant. |
| `warm` | 40-69 | Nurturing actif : séquence e-mail, démo collective, réévaluation à 30 jours. |
| `cold` | < 40 | Self-serve : essai libre, aucune sollicitation individuelle. |

**Le score ne change jamais le statut du lead.** C'est un signal d'aiguillage,
pas une transition de pipeline : un score élevé sur un lead `rejected` reste
un score élevé, c'est le statut qui dit où en est la relation.

### Leads non évaluables

Un lead `newsletter` n'a pas de formulaire de qualification. Son score reste
`NULL` en base — et non `0`, qui se lirait comme « mauvais lead ». `NULL` dit
« on ne sait rien », ce qui est exactement l'information utile.

## 2. Champs de formulaire

Les champs sont validés côté API (`StoreMarketingLeadRequest`) **et** côté
client (`demoFormSchema`), avec les mêmes valeurs autorisées : un score ne
doit jamais être calculé sur une valeur hors barème.

| Champ | Valeurs | Ajouté par #10066 |
|---|---|---|
| `employees` | `1-10`, `11-50`, `51-200`, `201-500`, `501-1000`, `1001-5000`, `5000+` | Oui — les tranches s'arrêtaient à `500+` |
| `legal_entities` | `1`, `2-5`, `6-20`, `20+` | Oui |
| `role` | `founder`, `manager`, `hr`, `operations`, `cfo`, `daf`, `other` | Oui — `cfo`/`daf` manquaient |
| `sector` | 12 verticales + `other` | Oui |
| `current_tool` | `legacy_onprem`, `competitor_ending`, `competitor`, `spreadsheets`, `none` | Oui |
| `deadline` | `immediate`, `quarter`, `year`, `none` | Oui |

## 3. Responsable et motif de perte

| Colonne | Type | Rôle |
|---|---|---|
| `owner_id` | `uuid` nullable | Responsable du rappel. UUID d'utilisateur plateforme : un lead d'acquisition n'appartient à aucun tenant, donc pas de FK vers `employees`. |
| `disqualified_reason` | `varchar(40)` nullable | Motif de perte, whitelisté dans `MarketingLead::DISQUALIFICATION_REASONS`. |
| `qualification_score` | `smallint` nullable | Score 0-100 calculé à la capture. |
| `sla_due_at` | `timestamptz` nullable | Échéance de premier contact. |

### Motifs de perte

`price` · `missing_feature` · `no_budget` · `timing` · `competitor` ·
`no_response` · `out_of_scope` · `duplicate`

La liste est **fermée**, comme `status`. Une valeur libre produirait autant de
catégories que de leads et rendrait les agrégats inexploitables — or c'est
précisément l'agrégat (« on perd sur quoi ? ») qui manquait.

## 4. SLA de premier contact

**Engagement : 24 heures ouvrées.** Un lead capturé le vendredi soir échoit le
lundi soir, pas le samedi.

L'échéance est **stockée** (`sla_due_at`) et non recalculée à chaque passage :
l'alerte reste stable même si la règle change plus tard, et un lead ancien
garde l'échéance qui lui avait été promise.

### Commande

```bash
php artisan marketing:leads-sla-check          # tableau lisible
php artisan marketing:leads-sla-check --json   # sortie machine
```

La commande **n'écrit rien** : un SLA dépassé est une information pour
l'équipe, pas une transition de statut — c'est un humain qui appelle, pas une
commande. Elle sort en code non nul quand des leads sont en retard, pour que
le job planifié passe au rouge et que l'alerte ne soit pas noyée dans un log
vert. Elle journalise aussi un `Log::warning` : un cron dont la sortie n'est
lue par personne ne protège personne.

### Limites assumées

- **Jours fériés non modélisés.** Le calcul saute samedi et dimanche, pas les
  fériés. Une boucle heure par heure serait plus juste, mais coûterait 24
  itérations par lead pour un gain nul : le SLA est un signal d'alerte, pas
  un contrat à la minute.
- **Pas de réassignation automatique.** Un lead sans `owner_id` reste sans
  responsable : la commande le signale (`non assigné`) mais ne décide pas à
  qui l'attribuer. L'attribution est une décision d'équipe.

## 5. Ce qui reste à faire

- **Planification effective** de `marketing:leads-sla-check` : la commande
  existe et est testée, mais son entrée dans le cron de production est une
  décision d'exploitation (voir `queue-supervision.yml` pour le modèle).
- **Interface d'assignation** dans le pipeline admin : `owner_id` est
  persisté et exposé, mais aucun écran ne permet encore de l'éditer.
- **Recalcul rétroactif** des leads antérieurs à #10066 : ils gardent
  `qualification_score = NULL`. Un backfill serait possible
  (`LeadQualificationScorer::score($lead->payload)`), mais il réécrirait des
  scores sur des payloads qui n'ont pas les nouveaux champs — donc des scores
  artificiellement bas. À faire seulement si le besoin est réel.
