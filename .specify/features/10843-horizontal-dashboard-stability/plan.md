# Plan technique — dashboard horizontal fiable (#10843)

## Architecture

- API HR : `TrainingController::indexSessions` utilise `withCount` filtré sur les inscriptions non annulées, garde la collection non chargée et fixe un ordre `start_date DESC, id DESC` avant pagination.
- Dashboard : les pages Contrats et Formation valident la forme des réponses et les métadonnées de page avant mise à jour de l’état; le chargement complémentaire fusionne par ID.
- Rapports : un module pur projette les champs utiles et sérialise les formats CSV localisés; les appels HTTP restent dans les pages existantes.
- Cohérence : la garde compare les sources API, web et dashboard dans le job rapide existant.

## Vérification

- Tests Jest du dashboard pour pagination, reprise après erreur, forme invalide, exports, PDF et parcours transverses.
- Test Laravel ciblé pour tri stable, pagination, comptage des statuts annulés et absence de collection eager-loaded.
- Validation OpenAPI, garde horizontale, TypeScript et lint dashboard.
- Vérification CI sur le SHA de PR puis sur le commit réellement fusionné; aucun déploiement.

## Risques maîtrisés

- Une mutation concurrente des données entre pages peut changer le contenu serveur; l’interface déduplique par ID et refuse des métadonnées incohérentes.
- Les indicateurs locaux des contrats restent explicitement marqués comme partiels tant qu’il reste des pages à charger.
- Les en-têtes CSV contiennent uniquement les champs autorisés, pas le salaire ou les clauses des contrats.
