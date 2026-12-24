# Test de retour arrière Docker Compose

Exécuter `bash infra/vps/scripts/test-compose-rollback.sh` depuis la racine
du dépôt, sur un moteur Docker de test avec Compose v2. Le test télécharge
deux images BusyBox publiques. Il ne publie aucun port et le service utilise
uniquement son interface de boucle locale.

Le premier démarrage mémorise le digest et la version du service sain.
Le deuxième démarre une autre image et provoque ensuite une panne de la
sonde. Le troisième doit retrouver exactement la première image et la
première version, même si le tag local désigne toujours la deuxième image.

Le journal doit comporter trois lignes `Healthy`. Comparer leurs digests
et leurs identifiants locaux. Toute divergence ou absence de panne attendue
fait échouer le test. À la sortie, le script supprime le projet temporaire
et son tag local. Les images publiques restent dans le cache Docker.

Ce test de recréation de service ne valide ni l’application réelle, ni les
migrations, ni la restauration de données. Il ne déploie aucune version.
