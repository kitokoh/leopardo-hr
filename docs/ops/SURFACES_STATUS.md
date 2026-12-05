# Statut des surfaces front — décision requise

> **Document de décision, pas de constat.** Créé par l'audit distribution du
> 2026-12-04. Il ne tranche rien : il rend la question visible et chiffrée, pour
> qu'elle soit tranchée explicitement plutôt que par inertie.
>
> **Pourquoi ce document existe** : six surfaces front coexistent dans le
> monorepo, avec des niveaux d'activité qui diffèrent de deux ordres de grandeur.
> Chacune consomme des minutes CI et de la surface de maintenance. Aucune
> décision écrite ne dit lesquelles sont maintenues, gelées ou archivées — donc
> toutes sont traitées comme maintenues, y compris celles qui ne bougent
> presque plus.

## Mesures (30 jours, 2026-11-04 → 2026-12-04)

| Surface | Commits 30 j | Dernier commit | CI dédiée | Minutes CI / 30 j |
|---|---:|---|---|---:|
| `front/web` | 100+ | 2026-12-04 | `web-marketing-ci.yml` | — |
| `front/mobile_apps` | 100+ | 2026-12-04 | `mobile-apps-ci.yml` | — |
| `front/admin-dashboard` | 74 | 2026-12-04 | `web-ci.yml` | — |
| `front/web-offline` | 10 | 2026-12-04 | `web-offline-ci.yml` | 105 |
| `front/zkteco-kiosk` | 3 | 2026-12-01 | `kiosk-ci.yml` | 58 |
| `front/mobile_expo` | 3 | 2026-12-03 | **aucune** | 0 |

Les trois premières sont clairement actives. Les trois dernières posent question.

## Le cas `front/mobile_expo` — le plus coûteux

C'est la seule surface **sans CI dédiée**, et c'est précisément celle qui
concentre **60 des 61 alertes Dependabot** (46 high, 2 critical). L'absence de
CI et l'absence de couverture Dependabot ont la même cause : la surface n'est
déclarée nulle part. Le correctif `dependabot.yml` de cette branche comble la
seconde moitié ; la première reste ouverte.

## Décision à prendre, par surface

Pour chacune des trois surfaces à faible activité, choisir **une** option et
l'écrire ici :

- **maintenue** → garde sa CI, ses dépendances à jour, et figure dans le README
  comme surface supportée ;
- **gelée** → CI réduite à `workflow_dispatch`, dépendances figées, mention
  explicite « gelé, pas de support » dans le README ;
- **archivée** → sortie du monorepo (dépôt séparé ou suppression).

| Surface | Décision | Date | Par |
|---|---|---|---|
| `front/zkteco-kiosk` | _à trancher_ | | |
| `front/web-offline` | _à trancher_ | | |
| `front/mobile_expo` | _à trancher_ | | |

## Pourquoi ce n'est pas tranché dans cette branche

Une décision de ce type est **produit**, pas technique : elle dépend de ce que
l'équipe veut supporter commercialement. La prendre dans une branche d'audit
reviendrait à décider à la place des propriétaires du produit. Le coût de
l'inaction est en revanche mesurable et documenté ci-dessus.
