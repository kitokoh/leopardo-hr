# Plateformes de référencement

> Où inscrire la solution pour gagner en visibilité organique. Chaque ligne porte son état :
> **fait** (fiche rédigée) · **à faire** (décidée) · **publié** (en ligne, avec URL).
>
> Les kits de soumission détaillés (champs exacts, captures, prérequis) sont dans
> `docs/GOTO_MARKET/platform-submissions/`. Les UTM canoniques sont dans
> `docs/GOTO_MARKET/CONVENTION_UTM.md`.
>
> **Règle** : une ligne n'est `publié` que si la colonne URL est remplie.

## Annuaires open source

| Plateforme | Type | Statut | URL de la fiche | Date | Owner |
|---|---|---|---|---|---|
| GitHub (topics, social preview) | dépôt | publié | https://github.com/kitokoh/leopardo-hr | 2026-12-03 | Oui |
| AlternativeTo | annuaire | à faire | — | — | Oui |
| OpenAlternative | annuaire | à faire | — | — | Oui |
| LibHunt | annuaire | à faire | — | — | Oui |
| awesome-selfhosted | liste GitHub | à faire | — | — | Oui |
| selfh.st | annuaire | à faire | — | — | Oui |
| StackShare | annuaire | à faire | — | — | Oui |
| FOSS Hub | annuaire | à faire | — | — | Oui |
| SourceForge | annuaire | à faire | — | — | Oui |
| SaaSHub | annuaire | à faire | — | — | Oui |

## Listings B2B

| Plateforme | Type | Statut | URL de la fiche | Date | Owner |
|---|---|---|---|---|---|
| Capterra | avis B2B | à faire | — | — | Humain |
| GetApp | avis B2B | à faire | — | — | Humain |
| G2 | avis B2B | à faire | — | — | Humain |
| Crunchbase | base entreprises | à faire | — | — | Humain |
| F6S | startups | à faire | — | — | Humain |
| VC4A | startups Afrique | à faire | — | — | Humain |
| Wellfound | startups | à faire | — | — | Humain |
| BetaList | pré-lancement | à faire | — | — | Humain |

## Lancement & communautés

| Plateforme | Type | Statut | URL | Date | Owner |
|---|---|---|---|---|---|
| Product Hunt | lancement | à faire | — | — | Humain |
| Hacker News (Show HN) | communauté | à faire | — | — | Oui |
| Reddit (r/selfhosted, r/opensource, r/smallbusiness) | communauté | à faire | — | — | Oui |
| dev.to | publication technique | à faire | — | — | Oui |
| Hashnode | publication technique | à faire | — | — | Oui |
| YouTube | vidéo | à faire | — | — | Humain |
| LinkedIn (page + profil fondateur) | social | à faire | — | — | Humain |
| X/Twitter | social | à faire | — | — | Humain |
| TikTok / Reels / Shorts (9:16) | vidéo courte | à faire | — | — | Humain |
| Facebook / WhatsApp (communautés DZ/MA/TN, SN/CI) | communautés | à faire | — | — | Humain |

## Pages de la vitrine

| Plateforme | Type | Statut | URL | Date | Owner |
|---|---|---|---|---|---|
| Page vitrine — alternatives | SEO d'interception | à faire | — | — | Oui |
| Page vitrine — comparatifs « vs » | SEO d'interception | à faire | — | — | Oui |
| Blog vitrine — réactivation | contenu | à faire | — | — | Oui |

## Règle de correspondance avec `SUIVI.md`

Ce fichier et `SUIVI.md` §2 décrivent **les mêmes canaux** et ne peuvent pas diverger :

- **toute plateforme listée ici a une ligne dans `SUIVI.md` §2**, et inversement ;
- une plateforme présente dans un seul des deux registres est un **défaut**, pas un oubli
  mineur : elle est soit une action sans fiche, soit une fiche sans action, et dans les deux
  cas elle sort du suivi sans que personne ne le voie ;
- le statut de référence est celui de `SUIVI.md` (registre d'état unique) ; cette page porte
  le **type** de plateforme et le **kit de soumission** associé.

**Vérifié à chaque PR, pas à la main** (#10158) : `scripts/distribution-status.py`
compare les deux registres et sort en erreur au premier écart. La vérification
tourne dans le job CI `distribution-status` (`guards-fast.yml`), sur toute PR qui
touche `docs/`.

État au 2026-12-03 : 31 plateformes ici, 35 lignes self-serve dans `SUIVI.md` §2
(plusieurs lignes de `SUIVI.md` partagent une plateforme — deux vidéos YouTube, deux
communautés Facebook/WhatsApp, trois pages de vitrine). Les libellés qui diffèrent
légitimement sont résolus par une table d'alias explicite dans le script
(`GitHub awesome-selfhosted` → `awesome-selfhosted`, `TikTok/Reels` →
`TikTok/Reels/Shorts`, les trois pages de vitrine → `Vitrine`).

## Priorité de publication

1. **GitHub** — la fiche est la destination de tous les autres liens ; elle doit être propre
   avant toute campagne.
2. **Annuaires open source** — coût faible, trafic qualifié, durée de vie longue.
3. **Listings B2B** — demandent des avis clients réels ; ne pas publier avant d'avoir des
   utilisateurs qui peuvent témoigner.
4. **Product Hunt / HN** — one-shot ; à réserver au moment où la vitrine est stable.
