# VIDÉOS — INDEX DU PROGRAMME

Pour le tournage et le montage, ouvrir l’édition révisée correspondant au film. Les lecteurs autonomes fonctionnent après téléchargement du HTML depuis GitHub. Ils suivent les plans au timecode et proposent un cadre seul pour la future conversion.

[Télécharger les 117 vidéos MP4 de préproduction](VIDEOS_MP4.md), par film ou en une archive.

| Programme | Scripts de montage | Animatiques |
|---|---|---|
| Production suite, formats sociaux, activation et partenaires | [53 scripts](SCRIPTS_MONTAGE.md) | [Lecteur](ANIMATIQUES_VIDEOS.html) |
| Campagne marketing VID-01 à VID-38 | [38 scripts](../../../marketing/SCRIPTS_MONTAGE.md) | [Lecteur](../../../marketing/ANIMATIQUES_VIDEOS.html) |
| Briefs de distribution par canal | [17 scripts](../../../DISTRIBUTION/VIDEOS/SCRIPTS_MONTAGE.md) | [Lecteur](../../../DISTRIBUTION/VIDEOS/ANIMATIQUES_VIDEOS.html) |
| Vitrines grand public SURF-00 à SURF-08 | [9 scripts](../../../DISTRIBUTION/PLAN_DISTRIBUTION_VITRINES_GRAND_PUBLIC.md) | [Lecteur 9:16](../../../DISTRIBUTION/ANIMATIQUES_VITRINES_GRAND_PUBLIC.html) |

Les neuf MP4 SURF du catalogue daté du 12 décembre 2026 sont des prévisualisations antérieures aux identités grand public révisées. Ne pas les publier comme versions finales; consulter l’avertissement et les scripts à jour dans [VIDEOS_MP4.md](VIDEOS_MP4.md) avant tout montage.

Pour les films de vente et de démonstration, **Leopardo** reste la marque professionnelle. Dès qu’un plan montre une vitrine grand public, le nom et l’identité de cette vitrine doivent apparaître : Zeat, Tijaroq, Rouvana, Daryli, Gvoyage, Pharmax, Rimaya, Khedma ou le portail Leopardo Découvrir. La règle complète et les noms provisoires sont dans [POSITIONNEMENT_VIDEO.md](../../../marketing/POSITIONNEMENT_VIDEO.md).

Les documents suivants donnent le contexte, les publics, les prompts et les détails de tournage. En cas d’écart, suivre l’édition de montage pour l’accroche, les cartons et les conditions de démonstration.

Les angles révisés sont maintenus dans [angles.tsv](../../../marketing/animatiques/angles.tsv). Régénérer les lecteurs et les scripts de montage avec `node docs/marketing/animatiques/build.mjs` depuis la racine du dépôt. Ajouter `--check` pour vérifier que les fichiers publiés sont synchronisés.

Pour reproduire les MP4, exécuter `node docs/marketing/animatiques/render.mjs <dossier-sortie>` depuis la racine du dépôt avec Node.js, Edge et FFmpeg. Ajouter l’identifiant après le dossier pour rendre un seul film. Le rendu peut reprendre les fichiers terminés d’une même édition. Utiliser un nouveau dossier après modification des animatiques.

| Document | Rôle | Quand l'ouvrir |
|---|---|---|
| **[`SCRIPTS_VIDEOS_SUITE.md`](SCRIPTS_VIDEOS_SUITE.md)** | Programme complet : présenter, vendre et promouvoir la suite sur **tous** les projets (marque, démo, vente, verticales, confiance, activation, partenaires) | Production, tournage, brief agence |
| **[`SCRIPTS_VIDEOS_COURTES.md`](SCRIPTS_VIDEOS_COURTES.md)** | 8 formats sociaux de 5 s (9:16) pour TikTok / Reels / Shorts | Publication sociale |
| **[`STORYBOARD_B1_JOURNEE_LEOPARDO.md`](STORYBOARD_B1_JOURNEE_LEOPARDO.md)** | Storyboard détaillé plan par plan de la vidéo B1 « Une journée avec Leopardo » (2 min 30) : séquences, voix off, shot list, montage, déclinaisons | Tournage de B1 |

---

## Ce que couvre le programme

| Étage | Vidéos | Durées |
|---|---|---|
| **A — Marque** | A1 manifeste, A2 spot | 90 s, 30 s |
| **B — Démonstration** | B1 journée, B2 tour complet, B3 un métier un écran | 2:30, 4:00, 60 s |
| **C — Vente** | C1 coût du désordre, C2 ×4 personas, C3 ×6 objections | 60 s, 45 s, 30 s |
| **D — Verticales** | D1 → D15 (restauration, retail, hôtellerie, pharmacie, santé, école, station, VTC, livraison, voyage, agriculture, bibliothèque, cagnottes, flotte, cabinet comptable) | 30 s |
| **E — Confiance** | E1 données & RGPD, E2 hors-ligne, E3 ouvert / API | 60 s, 45 s, 45 s |
| **F — Social** | F9 → F14 (compléments aux 8 formats existants) | 5 s |
| **G — Activation** | G1 espace en 3 min, G2 import équipe, G3 premier bulletin | 3 min, 2 min, 4 min |
| **H — Partenaires** | H1 devenir partenaire, H2 intégrer | 90 s, 2 min |

**Total : 53 formats**, avec 4 variantes C2, 6 variantes C3, 15 verticales et 14 formats sociaux. La campagne VID suit sa propre numérotation. Les formats d’activation et de partenariat restent liés aux parcours et canaux effectivement disponibles.

---

## Trois règles à ne pas contourner

1. **Catégorie** — Leopardo est une **suite métier** (*business suite*). Jamais « logiciel RH ». Voir `docs/REFERENTIEL_PRODUIT/POSITIONNEMENT_SUITE_METIER.md`.
2. **Écran réel** — Chaque plan produit est une captation de l'application livrée. Une fonction non livrée ne figure pas au storyboard.
3. **Chiffres** — Aucun chiffre de performance sans mesure réelle, datée et sourcée à l'écran.

---

## Ordre de tournage

Capter **une seule fois** un jeu de données complet et cohérent (TechCorp DZ, 3 établissements, 120 collaborateurs, 1 mois d'activité), puis en dériver tous les plans produit. Cela évite que les chiffres visibles se contredisent d'une vidéo à l'autre.

Voir §10 du programme pour le séquencement en 6 vagues.
