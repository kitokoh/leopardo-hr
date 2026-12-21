# Images et retour arrière API sur le VDS

Le script de livraison utilise le digest explicite reçu de la CI. Le mode de compatibilité accepte encore un tag GHCR : il prend uniquement le digest indiqué par **ce** pull et refuse de continuer si l'image immuable n'est pas locale. Les services et le marqueur de release utilisent alors ce digest, jamais le tag.

Avant de tirer le candidat, le script identifie la release saine précédente. Il utilise le digest du marqueur quand il correspond à l'image du conteneur sain ; sinon il prend le seul digest du bon dépôt porté par l'identifiant immuable du conteneur. Un ancien marqueur de tag n'est jamais interrogé au registre. Sans conteneur sain, un marqueur de digest écrit par un déploiement précédent peut être utilisé avec le numéro de release du répertoire actif. Si un ancien déploiement existe mais ne donne pas de référence sûre, la livraison s'arrête avant la migration. Le retour de l'API restaure aussi son APP_VERSION d'origine.

Test hors VDS, sans Docker réel : `bash infra/vps/scripts/test-release-image.sh`. Les fixtures couvrent les sorties de pull invalides, l'absence d'image et un marqueur qui ne correspond pas à l'image en cours.

**Limite :** le mode tag ne lie pas encore directement le SHA Git au digest du manifeste de publication. La CI doit transmettre le digest faisant autorité plutôt que reconstruire ou republier le même tag. Ce contrôle n'est ni une recette de rollback Docker isolée ni une preuve d'un rollback en production. Aucun rollback de schéma n'est effectué automatiquement.
