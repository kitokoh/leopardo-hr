# Stratégie d'acquisition — marketing à chaud et marketing à froid

> **Statut :** actif depuis la mission du 2026-12-06 (issue #10360).
> **Objet :** attirer des clients qui viennent **d'eux-mêmes** par les canaux
> d'acquisition — réseaux sociaux en premier, puis SEO, annuaires, communautés,
> partenaires — et convertir ceux qui sont déjà chauds.
>
> **Articulation :** ce document décide **quels canaux et quels messages**. La
> cadence de partage est dans [`PLAN_PARTAGE_ET_SUIVI.md`](PLAN_PARTAGE_ET_SUIVI.md)
> §3. Les UTM sont dans [`CONVENTION_UTM.md`](../GOTO_MARKET/CONVENTION_UTM.md).
> La qualification d'un lead est dans [`QUALIFICATION_LEADS.md`](../GOTO_MARKET/QUALIFICATION_LEADS.md).

## 0. La distinction qui structure tout

| | Marketing à froid | Marketing à chaud |
|---|---|---|
| **Qui** | quelqu'un qui ne nous connaît pas | quelqu'un qui a déjà un signal d'intérêt |
| **Comment il arrive** | il nous trouve (recherche, réseau social, annuaire) | il a répondu, demandé une démo, essayé le produit |
| **Ce qu'on lui doit** | un contenu qui répond à sa question | une réponse rapide et une proposition |
| **Ce qu'on ne fait pas** | lui envoyer un message commercial | le laisser refroidir |
| **Mesure** | portée, clics, coût par lead | délai de réponse, taux de qualification |

**La frontière est un score, pas une impression.** Un lead devient `chaud` à
partir du score défini dans `QUALIFICATION_LEADS.md` (seuil `hot` = 70). En
dessous, il reste `froid` ou `tiède` et reçoit du contenu, pas un commercial.

**Pourquoi cette frontière est vitale :** le défaut classique est de traiter un
lead froid comme un lead chaud — on lui envoie une séquence de vente, il ne
répond pas, et on conclut que « le canal ne marche pas ». Le canal marchait ; le
traitement était faux.

## 1. Le principe : faire venir, pas interrompre

Leopardo n'a pas de budget publicitaire. Cela impose une discipline :

- **on ne paie pas l'attention, on la mérite** — un contenu utile est trouvé,
  une publicité est subie ;
- **on ne cible pas « les PME »** — on cible une marque et un problème
  (`MARQUES_ET_IDENTITES.md` §6) ;
- **on ne mesure pas la portée, on mesure la conversation** — 20 posts et 0
  conversation est un échec (`SUIVI.md` §3).

## 2. Marketing à froid — les canaux

### 2.1 Réseaux sociaux (canal principal)

| Réseau | Rôle | Format | Ce qu'on y met | Ce qu'on n'y met pas |
|---|---|---|---|---|
| **LinkedIn** | crédibilité B2B, atteint le DAF et le DRH | post texte + carrousel + vidéo | positionnement, cas d'usage, décisions d'architecture | offres d'emploi déguisées, promesses de conformité |
| **YouTube** | preuve produit, référence durable | film pilier 3-8 min par verticale | démonstration réelle, parcours complet | montage publicitaire sans produit |
| **TikTok / Reels / Shorts** | notoriété terrain, 9:16 | 15-45 s | le pointage en 20 secondes, le geste métier | contenu corporate |
| **X / Twitter** | audience technique, open source | thread | décisions d'architecture, choix assumés | fil promotionnel |
| **GitHub** | le produit est le contenu | README, topics, releases | le dépôt lui-même | — |

**Pourquoi LinkedIn d'abord :** c'est le seul réseau où le DAF et le DRH d'un
groupe sont joignables sans achat de média, et où un contenu technique est lu
comme une compétence, pas comme une publicité.

**Pourquoi TikTok/Reels :** le pointage terrain est un geste visuel. Une vidéo
de 20 secondes qui montre un salarié pointer depuis un chantier fait plus
qu'un paragraphe — et c'est le seul format qui atteint l'encadrant de terrain,
pas seulement le siège.

### 2.2 SEO et vitrine

| Levier | Page | Intention visée |
|---|---|---|
| Page verticale | une par marque (`MARQUES_ET_IDENTITES.md`) | « logiciel de [métier] » |
| Comparatif « vs » | une par concurrent principal | « [concurrent] alternative » |
| Page « alternatives » | une par catégorie | « alternative à [outil] » |
| Blog | cas d'usage, méthode | « comment faire [tâche] » |
| Documentation publique | API, guides | « API [fonction] » |

**Règle :** une page SEO qui promet une fonctionnalité non livrée est un piège
— elle attire un lead qui ne convertira pas et qui laissera un avis négatif.
Chaque page ne promet que ce qui est `livré` dans
`docs/ARCHITECTURE_STATUS.md`.

### 2.3 Annuaires et plateformes

Les annuaires open source et les places de marché B2B sont un canal **à faible
coût et à longue traîne** : ils ne produisent pas de volume, mais ils produisent
des leads qui arrivent avec une intention déjà formée.

| Famille | Exemples | Owner |
|---|---|---|
| Annuaires open source | AlternativeTo, OpenAlternative, LibHunt, awesome-selfhosted, selfh.st | Oui |
| Développeurs | StackShare, GitHub topics | Oui |
| Avis B2B | Capterra, GetApp, G2 | Humain |
| Startups | Crunchbase, F6S, VC4A, Wellfound, BetaList | Humain |

La liste complète et l'état de chaque fiche sont dans
[`REFERENCEMENT/PLATEFORMES.md`](REFERENCEMENT/PLATEFORMES.md) — **source
unique**, ne pas recopier ici.

### 2.4 Communautés

| Communauté | Cible | Règle |
|---|---|---|
| Groupes Facebook / WhatsApp DZ, MA, TN | dirigeants de PME | on répond, on ne diffuse pas |
| Groupes Facebook / WhatsApp SN, CI | dirigeants de PME | idem |
| r/selfhosted, r/opensource, r/smallbusiness | technique, auto-hébergement | apporter une réponse, pas un lien |
| Hacker News (Show HN) | technique | une fois, avec un vrai produit |

**Règle de communauté :** on n'entre pas dans un groupe pour poster un lien. On
entre pour répondre à une question, et le lien vient s'il répond. Un groupe où
l'on a spammé est un canal fermé définitivement.

### 2.5 Partenaires et revendeurs

| Type | Ce qu'il apporte | Modèle |
|---|---|---|
| Cabinet comptable | accès à des dizaines de PME | commission ou apport d'affaires |
| Intégrateur / ESN | déploiement, confiance locale | marge sur le projet |
| Éditeur complémentaire | co-vente (paie + caisse) | intégration + lead partagé |

`[hypothèse]` — aucun partenariat signé au 2026-12-06.

### 2.6 La matrice marque × canal × marché

C'est la seule table qu'un opérateur exécute sans réfléchir : pour chaque
marque, le canal par lequel on la pousse, les marchés dans l'ordre, et le
`utm_source` qui rend le résultat attribuable.

Les noms de la table sont ceux des vitrines grand public. Quand le canal vise
un professionnel (LinkedIn, outbound DAF ou partenaire), le contenu vend
l'abonnement de la suite **Leopardo** et montre la marque verticale comme
bénéfice côté clients finaux. Quand le canal vise des consommateurs (SEO local,
TikTok/Reels), le nom de la vitrine est la marque principale affichée. Les noms
restent des propositions de travail jusqu'à leur validation juridique.

**Les `utm_source` de cette table ne sont pas recopiés à la main.** Ils sont
dérivés de `BRAND_LINE_ATTRIBUTION` dans
`front/web/src/modules/public-surfaces/kernel/domain/brand-line.ts`, et
`dev-hub/tools/check-distribution-brands.py` échoue si un `source` du code
manque ici, ou si un `source` cité ici n'existe pas dans le code (issue #10370).
Un tableau recopié à la main dérive au premier renommage ; celui-ci ne le peut
pas.

| Marque | `utm_source` | Canal principal | Canal secondaire | Marchés, dans l'ordre | Format de départ |
|---|---|---|---|---|---|
| **Zeat** | `leopardo-restaurants` | LinkedIn | TikTok / Reels | DZ, MA, TN, FR, BE | carrousel « le planning d'un service » + Reel pointage cuisine |
| **Tijaroq** | `leopardo-marche` | SEO | LinkedIn | DZ, MA, SN, CI | page « logiciel de caisse supérette » + post inventaire |
| **Rouvana** | `leopardo-sejours` | LinkedIn | YouTube | MA, TN, TR | post « la saison et les extras » + démo planning saisonnier |
| **Daryli** | `leopardo-entreprises` | LinkedIn | Outbound DAF | tous, DZ/MA/FR d'abord | post « devis, chantiers, paie » + séquence nominative |
| **Gvoyage** | `leopardo-voyages` | SEO | Communautés d'agences | DZ, MA, TN | page « réservations et commissions » |
| **Pharmax** | `leopardo-pharmax` | SEO | LinkedIn | DZ, MA, TN | page « gardes et planning d'officine » |
| **Rimaya** | `leopardo-mobilite` | TikTok / Reels | Communautés | DZ, MA, SN, CI | Reel « la course et le chauffeur » |
| **Khedma** | `leopardo-carrieres` | SEO | LinkedIn | tous | page « offres et candidatures » (trafic organique par nature) |
| **Leopardo Découvrir** | `leopardo-decouvrir` | GitHub | X, annuaires open source | international (`en`) | README, topics, release, Show HN |

**Pourquoi le hub n'a pas les mêmes canaux :** les huit marques spécialisées
ont chacune une vitrine grand public; l'acquisition de leurs abonnements
professionnels reste portée par Leopardo. Le hub multi-vertical sert d'entrée
aux utilisateurs qui n'ont pas encore choisi de marque. La communication
corporate de Leopardo garde ses propres canaux produit et open source.

**La vue inverse — un canal, plusieurs marques.** Un opérateur qui part du canal
et non de la marque a besoin de cette lecture :

| Canal | Marques qui l'utilisent | Ce qui les sépare |
|---|---|---|
| LinkedIn | Restaurants, Marché, Séjours, Entreprises, Pharmacies, Emploi | le `utm_source` du lien, jamais le compte |
| SEO | Marché, Billets, Pharmacies, Emploi | une page par marque, un domaine par marque |
| TikTok / Reels | Restaurants, Mobilité | le geste métier montré |
| YouTube | Séjours | le film pilier par verticale |
| GitHub, X, annuaires | Découvrir | le dépôt lui-même |
| Outbound DAF | Entreprises | la séquence nominative |
| Communautés | Billets, Mobilité | la réponse apportée, pas le lien |

**Les quatre règles d'exécution :**

1. **Un post = une marque = un `source`.** Un contenu qui parle de deux marques
   n'est attribuable à aucune : on le coupe en deux, ou on l'attribue à la
   marque dont il porte le problème.
2. **Un canal héberge plusieurs marques ; c'est le `source` qui les sépare, pas
   le compte.** Créer un compte LinkedIn par marque multiplierait le coût sans
   améliorer la mesure — et un compte vide est un signal négatif.
3. **Le marché décide la locale, pas la marque.** La même marque, le même
   message, la même page : seule la langue change (`INTERNATIONAL.md` §3.2).
   C'est ce qui rend l'ouverture d'un marché à coût marginal quasi nul.
4. **On n'ouvre le canal secondaire d'une marque que quand son canal principal
   est en cadence.** Deux canaux à moitié tenus valent moins qu'un seul tenu —
   et `SUIVI.md` §3 mesure la conversation, pas la couverture.

**Ce que cette matrice ne décide pas :** la cadence (c'est
`PLAN_PARTAGE_ET_SUIVI.md` §3), le budget (il est nul, §7), et le prix par
marché (`INTERNATIONAL.md` §5.1).

## 3. Marketing à chaud — les canaux

### 3.1 La séquence à chaud

Un lead chaud ne reçoit **jamais** l'essai 14 jours : il reçoit le pilote
(`QUALIFICATION_LEADS.md`). La séquence est :

| Étape | Délai | Contenu | Objectif |
|---|---|---|---|
| 1. Accusé de réception | < 24 h ouvrées | réponse personnelle, pas un template | prouver qu'il y a quelqu'un |
| 2. Qualification | < 48 h | 3 questions : entités, consolidation, échéance | qualifier ou disqualifier |
| 3. Proposition | < 5 jours | une page : ce qu'on ferait sur **une** entité, 12 semaines, un prix | proposer le pilote |
| 4. Revue technique | selon agenda | DSI + DAF, dossier de sécurité en main | lever le blocage |
| 5. Signature | — | contrat de pilote | engager |

**Le SLA de 24 h est mesuré** (`marketing:leads-sla-check`), et il est un
indicateur de `SUIVI.md` §3 : « Leads `hot` non rappelés sous 24 h ouvrées = 0 ».

### 3.2 Ce qui rend un lead chaud

| Signal | Poids | Ce qu'il déclenche |
|---|---|---|
| Demande de démo explicite | fort | appel sous 24 h |
| Réponse à un message outbound | fort | qualification |
| Essai créé et utilisé > 3 jours | moyen | appel de découverte |
| Téléchargement d'un document technique | moyen | contenu de suivi |
| Simple visite de page | faible | contenu, pas d'appel |

**Règle :** un lead qui n'a fait que visiter une page n'est pas chaud. L'appeler
est le meilleur moyen de le perdre.

### 3.3 La boucle froid → chaud

```
Contenu (froid)
   └─> visite avec UTM
        └─> signal (essai, formulaire, réponse)
             └─> score ≥ 70  ──> séquence à chaud
                  └─> score < 70 ──> contenu de nurturing
```

**Ce qui casse la boucle :** un contenu qui ne porte pas d'UTM. Sans UTM, on ne
sait pas quel contenu a produit le signal, donc on ne peut pas en produire plus.

## 4. Attribution et UTM

Chaque lien sortant porte :

| Paramètre | Valeur | Source |
|---|---|---|
| `utm_source` | la marque (`leopardo-restaurants`, …) | `brand-line.ts` |
| `utm_medium` | `social`, `organic`, `referral`, `email`, `cpc` | `CONVENTION_UTM.md` |
| `utm_campaign` | la campagne datée | `CONVENTION_UTM.md` |
| `utm_content` | le format (vidéo, post, page) | `CONVENTION_UTM.md` |

**Interdit :** un lien sans `utm_source`. Un lien avec le `source` d'une autre
marque. Un `utm_campaign` réutilisé d'une campagne précédente.

## 4.1 La matrice marque × canal × marché

C'est la table qu'un opérateur exécute sans réfléchir : **quelle marque, sur quel
canal, dans quel marché, avec quel `utm_source`**. Les `utm_source` ne sont pas
recopiés à la main — ils sont **dérivés de `brand-line.ts`**
(`BRAND_LINE_ATTRIBUTION[*].source`) et vérifiés par
`dev-hub/tools/check-distribution-brands.py` : un `utm_source` de cette table qui
ne correspond à aucune marque du code fait échouer la garde.

### Les canaux, par code court

| Code | Canal | Section |
|---|---|---|
| `LI` | LinkedIn | §2.1 |
| `YT` | YouTube | §2.1 |
| `TT` | TikTok / Reels | §2.1 |
| `X` | X | §2.1 |
| `SEO` | SEO et vitrine | §2.2 |
| `ANN` | Annuaires et plateformes | §2.3 |
| `COM` | Communautés | §2.4 |
| `PAR` | Partenaires et revendeurs | §2.5 |
| `DAF` | Outbound DAF (à chaud) | §3.1 |

### La matrice

`●` = canal principal de la marque · `○` = canal secondaire · vide = non utilisé.

| Marque | `utm_source` | Marchés (ordre de vente §4.3) | LI | YT | TT | X | SEO | ANN | COM | PAR | DAF |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Leopardo Découvrir (tout-en-un) | `leopardo-decouvrir` | DZ → MA/TN → FR/BE → SN/CI → TR → Golfe | ○ | ● | ● | ○ | ● | ● | ○ | ○ | |
| Zeat | `leopardo-restaurants` | DZ, MA, TN, FR/BE | ● | ● | ● | ○ | ● | ● | ● | ○ | ○ |
| Tijaroq | `leopardo-marche` | DZ, MA, TN, SN/CI | ○ | ● | ● | | ● | ● | ● | ○ | |
| Rouvana | `leopardo-sejours` | MA, TN, FR/BE, TR | ● | ● | ● | ○ | ● | ● | ○ | ● | |
| Daryli | `leopardo-entreprises` | DZ, MA, TN, FR/BE, Golfe | ● | ○ | | ○ | ● | ○ | | ● | ● |
| Gvoyage | `leopardo-voyages` | DZ, MA, TN, FR/BE, TR | ○ | ● | ● | | ● | ● | ○ | ● | |
| Pharmax | `leopardo-pharmax` | DZ, MA, TN, SN/CI | ● | ○ | | | ● | ● | ● | ○ | ○ |
| Rimaya | `leopardo-mobilite` | DZ, MA, TN, SN/CI | ○ | ● | ● | | ● | ● | ● | ○ | |
| Khedma | `leopardo-carrieres` | DZ, MA, TN, FR/BE, SN/CI | ● | ○ | ● | | ● | ● | ● | ○ | |

**Comment lire une ligne :** « Zeat, au Maghreb, se prospecte sur
LinkedIn et dans les communautés de restaurateurs, avec
`utm_source=leopardo-restaurants` ». Rien à décider.

### La règle d'exclusivité de source

1. **Un lien porte le `utm_source` de la marque qui le publie**, jamais celui
   d'une autre. Un post Tijaroq qui pointe vers la vitrine Restaurants
   porte `leopardo-marche` : c'est le canal qui a produit le clic qui compte.
2. **Deux marques ne partagent jamais un `utm_source`** — l'invariant est déjà
   vérifié dans le code (`assertBrandLine`), et la garde le re-vérifie sur ce
   document.
3. **Un marché absent de la colonne « Marchés » d'une marque n'est pas
   prospecté par cette marque.** Ouvrir un marché pour une marque est une
   décision explicite : on ajoute le marché à la ligne, on ne « teste » pas en
   silence.
4. **La marque tout-en-un ne remplace aucune marque spécialisée** : elle sert
   d'étalon de mesure (§0), pas de canal de repli.

## 5. KPI par canal

| Canal | KPI principal | KPI secondaire | Seuil d'alerte |
|---|---|---|---|
| LinkedIn | conversations qualifiées | taux de clic | 0 conversation sur 6 semaines |
| YouTube | clics vers la vitrine | taux de complétion | complétion < 25 % |
| TikTok/Reels | clics vers la vitrine | partages | 0 clic sur 20 vidéos |
| X | clics vers le dépôt | impressions | — |
| SEO | clics organiques | position moyenne | 0 clic sur une page après 3 mois |
| Annuaires | clics référents | leads créés | fiche publiée sans clic sur 3 mois |
| Communautés | messages entrants | — | un groupe fermé = canal perdu |
| Outbound DAF | conversations qualifiées | taux de réponse | réponse < 10 % |
| Partenaires | leads apportés | — | 0 lead sur 2 trimestres |

**Règle de lecture :** un canal qui n'atteint pas son seuil sur **deux** périodes
consécutives est arrêté, et son temps est réalloué
(`PLAN_PARTAGE_ET_SUIVI.md` §5.3).

## 6. Ce qu'on ne fait pas, et pourquoi

| Interdit | Raison |
|---|---|
| Acheter des listes d'e-mails | illégal (RGPD), et un lead acheté ne convertit pas |
| Envoyer une séquence de masse | dix comptes, dix messages différents — `PLAN_DISTRIBUTION.md` §3 |
| Prospecter la DRH avant le DAF | la DRH est l'utilisateur, pas le déclencheur d'achat |
| Promettre l'essai 14 jours à une cible entreprise | le produit d'appel est le pilote payant |
| Publier un chiffre d'adoption sans date de mesure | `METRIQUES_VITRINE.md` |
| Promettre une conformité validée | référentiels de paie en statut `pilot` |
| Spammer une communauté | ferme le canal définitivement |

## 7. Le budget d'acquisition

`[hypothèse]` — aucun budget média n'est alloué au 2026-12-06. Le plan repose
sur du **temps**, pas de l'argent :

| Poste | Coût | Remarque |
|---|---|---|
| Production de contenu | temps (Oui) | vidéos, articles, pages |
| Outils (analytics, scheduling) | `[à mesurer]` | à garder sous quelques dizaines d'euros/mois |
| Média payant | 0 € | hors plan tant que le CAC organique n'est pas mesuré |
| Événements | 0 € | à reconsidérer après 2 références |

**Le seul investissement qui compte est le temps de production de contenu.** Un
budget média sans produit prouvé achète des clics qui ne convertissent pas.
