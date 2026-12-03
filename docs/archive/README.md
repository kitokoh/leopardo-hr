# 📦 ARCHIVE — LEOPARDO RH

Contenu **non actif** conservé pour traçabilité. Rien ici ne doit être utilisé
comme référence opérationnelle : la source de vérité est le reste du repo
(`AGENTS.md`, `PILOTAGE.md`, `docs/`, GitHub Issues).

Règle d'archivage (issue #1729) : à chaque release, ce qui sort de `CHANGELOG.md`
et ce qui n'est plus référencé est déplacé ici — ou supprimé (l'historique git
conserve tout).

## Contenu

| Dossier | Contenu | Statut |
|---|---|---|
| `PLAN_ACTION/` | Ancien processus de planification (72 plans clos, 2025 → 2026-07) | Seuls les fichiers encore référencés (AGENTS.md, docs sécurité) sont conservés ; les autres plans sont supprimés — récupérables via l'historique git (`git log -- docs/PLAN_ACTION/`). |
| `PLAN_ACTION2/` | Ancien backlog du processus multi-agents (avant bascule GitHub Issues, PA2-OPS-008 #1279) | Intégral, référence de traçabilité — le dossier racine `docs/PLAN_ACTION2/` (réduit à un README de redirection) a été supprimé le 2026-09-20 (#7843). |
| `PHASE_8_VITRINE_2026-07-18/` | Rapports de complétion de la restructuration initiale de la vitrine (implémentation du 2026-07-18) — `PROJECT_COMPLETION_SUMMARY.md`, `PHASE_8_COMPLETION.md`, `DEPLOYMENT_AND_MONITORING_SUMMARY.md` | Déplacés depuis `docs/` le 2026-08-29 (nettoyage doc) — chacun se déclarait déjà "rapport historique figé" décrivant des workflows CI/CD (`test.yml`/`lint.yml`/`build.yml`, domaine `leopardo.com`) qui n'ont jamais existé sous ces noms dans ce repo. Pour l'état réel, voir `PILOTAGE.md` et `.github/workflows/README.md`. |
| `audits/` | Rapports de session clos déplacés le 2026-12-03 pour tenir le budget documentaire (#9981) : `LOT2_2026_08_20.md` (lot i18n #2755, terminé) et `AUDIT_NEO_2026-08-08.md` (audit du 2026-08-08, dont le seul point ouvert cité — #1472 — a été résolu le 2026-08-10). | Aucun des deux n'avait de lien entrant dans le dépôt. Bannière « non maintenu » en tête de chaque fichier. |

## Recherche d'un fichier supprimé

```bash
git log --all --oneline -- 'docs/archive/PLAN_ACTION/*' | head
git show <sha>:docs/archive/PLAN_ACTION/<fichier>.md
```
