# Stratégie de distribution — la distribution naturelle

> **Statut :** actif · **Version :** 1 · **Date :** 2026-12-02 · **Issue :** #10120
> **Propriétaire :** Marketing / QA
> **Source de vérité de ce document :** `docs/marketing/strategie-distribution.json`
> (le site est régénéré par `build_marketing.py` ; ce Markdown en est l'export lisible).

---

## 1. Le problème que ce document résout

L'espace « GH » savait **écrire des films**. Il ne savait pas **distribuer la solution**.

Un film sans canal est un actif qui ne travaille pas. Et un canal qui exige qu'un
commercial se déplace n'est pas un canal : c'est un rendez-vous. Or la contrainte
réelle de Leopardo est simple :

- **aucune force de vente** ne peut couvrir 21 pays ni 16 verticales ;
- **aucun déplacement** ne peut précéder l'usage : la personne doit pouvoir
  essayer, comprendre et adopter **seule**, depuis un navigateur ;
- **aucune langue unique** ne peut servir un marché international.

La distribution doit donc être **naturelle** : elle se produit là où les gens
passent déjà leur temps (recherche, annuaires, réseaux, places de marché,
communautés), elle est **auto-servie** (inscription → essai → usage, sans humain
dans la boucle), et elle est **internationale par construction** (4 locales,
paiement local, hébergement au choix).

> **Règle de vérité** : une action n'est `publié` que si elle porte une **URL**.
> Sans URL, elle est `fait` (produite, pas diffusée). Voir `SUIVI.md`.

---

## 2. Les trois piliers

### Pilier A — Découvrabilité (être trouvé sans publicité)

La personne qui cherche « paie multi-pays », « pointage hors-ligne » ou
« logiciel restaurant » doit **tomber sur Leopardo** sans qu'on l'appelle.

| Levier | Mécanisme | Preuve attendue |
|---|---|---|
| Référencement organique | pages produit par verticale, comparatifs « vs », alternatives | position + clics mesurés |
| Annuaires open source | AlternativeTo, OpenAlternative, LibHunt, awesome-selfhosted, selfh.st | fiche en ligne (URL) |
| Places de marché | GitHub, Product Hunt, G2/Capterra (B2B) | fiche en ligne (URL) |
| Contenu vidéo | 38 scripts → YouTube, LinkedIn, TikTok/Reels, Shorts | vidéo publiée (URL) |

### Pilier B — Auto-service (essayer et adopter sans humain)

C'est le cœur de la distribution naturelle. Le parcours existe déjà dans le code
et **a été vérifié le 2026-12-02** :

```
POST /api/v1/trial/signup   → 200  (code de vérification envoyé)
POST /api/v1/trial/verify   → 201  (tenant + manager + essai 14 jours créés)
GET  /api/v1/me/balance     → 200  (jeton accepté, solde d'essai lisible)
```

Aucun commercial, aucun e-mail manuel : le prospect crée son espace, reçoit son
jeton, et commence. Le parcours est **le produit de distribution** : tout le
reste (vidéos, annuaires, SEO) pointe vers lui.

| Étape | Ce qui doit être vrai | État |
|---|---|---|
| Découverte | une page publique par verticale + un CTA d'essai | à mesurer |
| Inscription | `POST /trial/signup` sans carte bancaire | ✅ vérifié 2026-12-02 |
| Vérification | `POST /trial/verify` provisionne le tenant | ✅ vérifié 2026-12-02 |
| Premier usage | tableau de bord accessible avec le jeton | ✅ vérifié 2026-12-02 |
| Passage au payant | paiement en ligne (Stripe / Chargily) | à mesurer |

### Pilier C — International par construction

| Dimension | Mécanisme | État |
|---|---|---|
| Langue | 4 locales produit (fr, en, tr, ar), arabe en RTL | ✅ `shared/i18n/locales/` |
| Paie | moteur multi-pays (21 pays résolus) | ✅ moteur ; règles en pilote |
| Paiement | Stripe (international) + Chargily (Maghreb) | ✅ webhooks présents |
| Hébergement | auto-hébergement MIT (Docker, Render) ou SaaS | ✅ documenté |
| Fuseau / devise | par tenant | ✅ |

**Ce que « international » ne veut pas dire** : pas de promesse de conformité
légale par pays. Les référentiels de paie sont en **statut pilote** — c'est écrit
dans `MESSAGE.md` et c'est une promesse interdite à contourner.

---

## 3. Le parcours de distribution naturelle (la boucle)

```
   ┌──────────────────────────────────────────────────────────────┐
   │  1. DÉCOUVRIR   recherche / annuaire / vidéo / réseau        │
   │        ↓                                                     │
   │  2. ESSAYER     /trial/signup → /trial/verify (14 j, 0 €)    │
   │        ↓                                                     │
   │  3. ADOPTER     ajout d'employés, pointage, première paie    │
   │        ↓                                                     │
   │  4. PAYER       Stripe / Chargily, self-serve                │
   │        ↓                                                     │
   │  5. RELAYER     partage, avis, référence → retour en 1.      │
   └──────────────────────────────────────────────────────────────┘
```

Chaque flèche est **mesurable** et **sans humain**. Un humain n'intervient que
pour les comptes grands groupes (cycle entreprise, `PLAN_DISTRIBUTION.md`), qui
restent un canal **secondaire** et distinct.

---

## 4. Ce que la distribution naturelle n'est pas

| Ce n'est pas | Pourquoi |
|---|---|
| Une campagne publicitaire payante | elle achète l'attention, elle ne la capte pas « naturellement » |
| Une prospection téléphonique | elle exige un humain et ne passe pas à l'échelle internationale |
| Un déplacement commercial | il contredit la contrainte de coût et de couverture |
| Une promesse de « conformité validée » | promesse interdite (`MESSAGE.md`) |
| Un chiffre d'adoption inventé | aucun chiffre public sans date de mesure |

---

## 5. Indicateurs (mesurés, jamais saisis)

| Indicateur | Où il se mesure | Fréquence |
|---|---|---|
| Essais créés | table `trial_provisionings` (statut `provisioned`) | hebdomadaire |
| Taux de vérification | `verify` / `signup` | hebdomadaire |
| Activation (1er employé ajouté) | événements funnel `/funnel/events` | hebdomadaire |
| Conversion payante | abonnements actifs | mensuelle |
| Portée par canal | UTM (`CONVENTION_UTM.md`) | mensuelle |

> Aucun de ces chiffres n'est publié dans ce document tant qu'il n'a pas été
> **mesuré et daté**. C'est la règle de `METRIQUES_VITRINE.md`.

---

## 6. Articulation avec les autres documents

| Question | Où aller |
|---|---|
| Quel est le pitch ? Quelles promesses sont interdites ? | `docs/REFERENTIEL_PRODUIT/MESSAGE.md` |
| Quels canaux, avec quels UTM ? | `docs/GOTO_MARKET/REGISTRE_CANAUX.md` |
| Quel est le plan entreprise (grands comptes) ? | `docs/DISTRIBUTION/PLAN_DISTRIBUTION.md` |
| Qu'est-ce qui est fait / à faire / publié ? | `SUIVI.md` (espace GH) |
| Quel script vidéo pour quelle cible ? | `VIDEOS/` et `scripts/` (espace GH) |
| Quel prompt IA pour générer la vidéo ? | bas de chaque page de script |
