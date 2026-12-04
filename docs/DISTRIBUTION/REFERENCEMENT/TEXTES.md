# Textes de référencement

> Textes prêts à coller, **par plateforme**. Ne pas copier-coller d'une plateforme à l'autre :
> les limites de caractères et les règles diffèrent, et un texte trop long est tronqué au milieu
> d'une phrase.
>
> **Contraintes** : pitch canonique et promesses interdites dans
> `docs/REFERENTIEL_PRODUIT/MESSAGE.md` ; aucun chiffre sans date de mesure
> (`METRIQUES_VITRINE.md`). Les `[A COMPLETER]` sont des emplacements, pas du contenu.
>
> **Deux jeux de textes, un seul produit.** Depuis l'ADR-GTM-001 (2026-12-01), la cible
> principale est le **groupe multi-entités 500-5 000 salariés** et le produit d'appel est le
> **pilote payant 12 semaines**. Les textes de la §1 sont ceux des surfaces qui parlent à cette
> cible. Les textes de la §2 sont le **canal secondaire self-serve** (annuaires open source,
> PME entrante) : ils gardent l'essai 14 jours, et c'est légitime **là seulement**.
>
> ⚠️ **Ce qui a changé le 2026-12-02.** La version précédente de ce fichier ne contenait que
> les textes self-serve, avec « PME de 5 à 250 employés » comme cible et l'essai 14 jours comme
> promesse — y compris pour les fiches B2B (Capterra, G2) et Product Hunt, qui sont des surfaces
> où un groupe se renseigne. Un DAF qui lisait la fiche G2 y trouvait une promesse qui ne
> correspond pas à ce qu'on lui vend. Les deux jeux sont désormais séparés.

## Éléments communs

| Élément | Valeur |
|---|---|
| Nom | Leopardo |
| Catégorie | suite métier / business suite (décision #7428) |
| Catégories **interdites** | « logiciel RH », « HR SaaS », « Business OS », « Mobile-First Company OS » |
| Site | [A COMPLETER — URL canonique] |
| Dépôt | https://github.com/kitokoh/leopardo-hr |
| Message entreprise | « Une seule paie pour toutes vos entités, et la preuve des heures de chaque site. » |
| Message self-serve | « La suite métier des entreprises de terrain. » |

---

## 1. Textes — cible entreprise (stratégie principale)

### 1.1 GitHub (description + topics)

La fiche GitHub est la destination de tous les autres liens. Elle doit dire la même chose que
le plan, pas la même chose que la fiche annuaire.

**Description (max 350 caractères)**

```
Suite metier pour entreprises de terrain : RH et paie, pointage, absences, CRM,
comptabilite et operations. Web, mobile et bornes. Multi-tenant, API ouverte,
auto-hebergeable.
```

**Topics**

```
business-suite  erp  hr  payroll  attendance  crm  accounting  multi-tenant
laravel  vue  flutter  self-hosted  africa  enterprise
```

> `sme` est retiré des topics : il contredisait la cible du plan. `enterprise` le remplace.

### 1.2 Page pilote (surface de conversion entreprise)

**Titre**

```
Un pilote payant de 12 semaines, sur une entité, avec vos données
```

**Sous-titre**

```
Une seule paie pour toutes vos entités, et la preuve des heures de chaque site.
Le pilote porte sur une entité et un site : 150 à 400 salariés, 12 semaines,
critères de succès écrits avant de commencer.
```

**Les trois modules en avant (et seulement trois)**

```
- Paie multi-pays et multi-entités — un moteur, une paie par entité, un total groupe
- Pointage et preuve des heures — mobile, GPS, kiosque, hors-ligne
- Contrôle et conformité — audit, exports comptables, RBAC, SSO, hébergement maîtrisé
```

**Critères de succès du pilote (à afficher tels quels)**

```
- 3 paies consécutives sans erreur imputable à l'outil
- 100 % des heures du site prouvées
- Revue technique avec votre DSI avant signature
```

**Ce qu'on ne promet pas**

```
- Pas de conformité légale « validée » : les référentiels de paie sont en statut pilote
- Pas de SOC 2 ni ISO 27001 à ce jour
- Pas de déploiement groupe avant un pilote réussi sur une entité
```

> Ces trois lignes ne sont pas une précaution juridique : c'est ce qui fait qu'un DAF nous
> croit sur le reste. Un dossier de sécurité qui cache ses manques se fait démonter en revue.

### 1.3 Capterra / GetApp / G2 (fiches B2B)

**Points forts (3 puces, pas plus)**

```
- Une paie par entité juridique et un total groupe, dans un seul moteur
- Pointage terrain prouvable : mobile, GPS, kiosque biométrique, mode hors-ligne
- Contrôle et conformité : RBAC, SSO, exports comptables, auto-hébergement possible
```

**À qui ça s'adresse**

```
Groupes multi-entités de 500 à 5 000 salariés, à main-d'œuvre horaire :
distribution et retail multi-sites, BTP, agroalimentaire, santé privée,
transport et logistique, concessions.
```

**Ce qu'il faut savoir avant de demander une démo**

```
L'entrée se fait par un pilote payant de 12 semaines sur une entité, pas par un
essai libre. Le SSO SAML et la consolidation multi-entités sont en cours de
livraison : nous le disons avant la revue technique, pas après.
```

> ⚠️ Ne pas remplir la section « avis clients » avant d'avoir des clients qui peuvent
> réellement témoigner. Un avis inventé est une faute, pas un raccourci.

### 1.4 LinkedIn (page + profil fondateur)

**Accroche de page**

```
La suite métier des groupes multi-entités à main-d'œuvre horaire.
Une seule paie pour toutes vos entités, et la preuve des heures de chaque site.
```

**Post de positionnement (à publier une fois, puis à décliner)**

```
Un groupe de 1 000 salariés sur 6 entités et 3 pays paie aujourd'hui avec :
un ERP local pour la paie du pays d'origine, un tableur pour la consolidation,
un prestataire pour la deuxième paie, et des badgeuses dont personne n'exporte
les données proprement.

Trois systèmes, deux ressaisies, un audit annuel qui coûte une semaine.

Ce n'est pas un problème de logiciel RH. C'est un problème de paie consolidée
et de preuve des heures. C'est exactement ce qu'on adresse — et on commence par
une entité, pas par le groupe.
```

> Aucun chiffre client, aucun nom, aucune promesse de délai. Le post décrit une situation
> type, pas un résultat obtenu.

---

## 2. Textes — canal secondaire self-serve

Ces textes servent les annuaires open source et la PME qui arrive par recherche organique.
Ils ne doivent **jamais** être publiés sur une surface où un groupe se renseigne (§1.3).

### 2.1 AlternativeTo / OpenAlternative / LibHunt

**Description courte (max 200 caractères)**

```
Suite metier pour PME de terrain : RH, paie, pointage, absences, CRM et
comptabilite dans un seul outil. Web, mobile et bornes.
```

**Description longue**

```
Leopardo est une suite metier concue pour les entreprises de terrain — PME de
5 a 250 employes, equipes qui travaillent sur site plutot que devant un bureau.

Elle regroupe ce qui est habituellement disperse : gestion RH et paie, pointage
terrain, absences et conges, CRM, comptabilite et operations. Les equipes
travaillent depuis le web, le mobile ou une borne, sur les memes donnees.

Le produit est multi-tenant, expose une API documentee (OpenAPI) et peut etre
auto-heberge.

[A COMPLETER — ce qui distingue Leopardo pour votre marche, en une phrase]
```

### 2.2 Product Hunt

**Tagline (max 60 caractères)**

```
La suite metier des entreprises de terrain
```

**Description (max 260 caractères)**

```
RH, paie, pointage, absences, CRM et comptabilite dans un seul outil, concu pour
les equipes qui travaillent sur site. Web, mobile et bornes. API ouverte,
auto-hebergement possible.
```

> Product Hunt reste un one-shot de visibilité, pas une séquence de lancement
> (`PLAN_DISTRIBUTION.md` §5). L'essai 14 jours y est légitime : le trafic y est self-serve.

### 2.3 Hacker News (Show HN)

**Titre**

```
Show HN: Leopardo – business suite for field-based SMEs (open API, self-hostable)
```

**Corps**

```
We build a business suite for small companies whose teams work on site rather
than at a desk: HR and payroll, time tracking, leave, CRM, accounting.

The problem we kept running into: these companies run five or six disconnected
tools, and the field data (attendance, expenses) never reaches the back office
without manual re-entry.

Architecture notes: multi-tenant PostgreSQL, modular monolith (42 bounded
contexts), OpenAPI as the contract, MCP server exposing the tool contract to
external clients.

[A COMPLETER — what you want feedback on specifically]
```

### 2.4 dev.to / Hashnode

**Titre**

```
Pourquoi une suite metier plutot qu'un SaaS RH de plus
```

**Plan**

```
1. Le probleme reel : la donnee terrain n'arrive pas au back office
2. Ce qu'on a appris en migrant un monolithe plat vers 42 modules DDD
3. Le contrat d'outils : exposer une API a un agent sans lui donner les cles
4. Ce qu'on ne fait pas (et pourquoi)
```

> Article technique : renvoyer vers la vitrine en canonique, pas l'inverse.

---

## 3. Règles de rédaction

1. **Jamais de superlatif non prouvé** (« le meilleur », « n°1 »).
2. **Jamais de chiffre sans date de mesure** — et la date doit être dans le texte.
3. **Jamais de nom de client** sans autorisation écrite.
4. **Toujours la même catégorie** : « suite métier », jamais « logiciel RH ».
5. **Une promesse par surface, et elle dépend du segment** : pilote payant sur une surface
   entreprise, essai 14 jours sur une surface self-serve. Jamais les deux sur la même page.
6. **Les manques se disent** : SSO SAML, multi-entités et audit immuable ne sont pas livrés au
   2026-12-02. Un texte qui les laisse croire acquis sera démenti en revue technique.
