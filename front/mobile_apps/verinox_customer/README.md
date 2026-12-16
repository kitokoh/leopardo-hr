# Verinox Customer (mobile)

Application Flutter Android/iOS du portail client Verinox. L'identité mobile est indépendante de Leopardo (`com.verinox.verinox_customer`).

## Parcours présents

- Connexion par identité `user_api` et stockage du jeton dans le coffre sécurisé de l'appareil.
- Inscription par code e-mail ; aucun jeton n'est créé avant la vérification de l'adresse.
- Consultation des comptes Verinox auxquels l'identité est membre, création idempotente d'un espace et tickets de support.
- Les autorisations d'adhésion et l'isolation restent vérifiées par l'API à chaque requête.

Les commandes, paiements, domaines, hébergement, factures, préférences WhatsApp et suivi du provisioning attendent l'implémentation de leurs capacités backend. L'app ne simule pas ces états.

## Exécution locale

Depuis ce dossier :

```sh
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Pour iOS Simulator, utiliser `http://127.0.0.1:8000/api/v1`. Toute configuration release doit fournir `API_BASE_URL` explicitement.

L'APK débogage est construit et analysé par la CI mobile. La distribution store/Firebase est en attente de la création des clients Firebase propres à Verinox et de leurs identifiants de signature.
