# Verinox Operations (mobile)

Application Flutter Android/iOS d'administration Verinox, isolée de l'application d'administration Leopardo (`com.verinox.verinox_admin`).

## Parcours présents

- Connexion super-admin avec MFA obligatoire ; le jeton est conservé dans le coffre sécurisé de l'appareil.
- Consultation de l'annuaire client et de la file de support Verinox.
- Lecture et réponse aux tickets avec clé d'idempotence. L'API impose permission, MFA, audit et contrôle d'accès ; l'app ne confère aucun droit.

La gestion des membres, des connecteurs, des paiements/remboursements, de la facturation et du provisioning client n'est pas encore intégrée à cette app mobile. Ces fonctions restent dans les surfaces plateforme existantes ou attendent leurs parcours backend.

## Exécution locale

Depuis ce dossier :

```sh
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Pour iOS Simulator, utiliser `http://127.0.0.1:8000/api/v1`. Toute configuration release doit fournir `API_BASE_URL` explicitement.

La CI analyse et compile l'APK de débogage. La distribution store/Firebase attend la création des clients Firebase propres à Verinox, la signature et les secrets de distribution.
