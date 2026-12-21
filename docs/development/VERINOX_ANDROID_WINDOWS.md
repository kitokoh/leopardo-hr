# Environnement Android Windows — Verinox

## Charger les outils dans PowerShell

Le projet cherche les outils dans `tools` à côté du checkout. Pour une autre installation, définir `VERINOX_TOOLS_ROOT` avant de charger le script :

```powershell
# À lancer depuis la racine du dépôt
. .\scripts\dev\use-verinox-android-env.ps1

# Vérifier Java et Flutter
java -version
flutter doctor -v
```

Le script règle `JAVA_HOME`, `ANDROID_HOME`, `ANDROID_SDK_ROOT`, le cache Gradle partagé et le `PATH` de la session courante. Il ne modifie pas le PATH système. Chaque développeur peut installer les outils sous son propre dossier `tools` ou définir `VERINOX_TOOLS_ROOT` vers un dossier partagé accessible.

## Versions vérifiées sur Windows

- JDK Eclipse Temurin `17.0.21.1+2`.
- Android SDK Command-line Tools `22.0`.
- SDK Platform `android-37.0`, Build Tools `37.0.0`, platform-tools `37.0.3`.
- NDK `28.2.13676358` et CMake `3.22.1`; Gradle a aussi installé les platforms 34, 35, 36 et Build Tools 36 pour les plugins présents.
- Flutter `3.50.2`, Dart `3.14.2`.

Les archives officielles ont été contrôlées par SHA-256 avant extraction :

| Outil | Source officielle | SHA-256 |
| --- | --- | --- |
| JDK 17 Temurin | [Eclipse Adoptium](https://github.com/adoptium/temurin17-binaries/releases/download/jdk-17.0.21.1%2B2/OpenJDK17U-jdk_x64_windows_hotspot_17.0.21.1_2.zip) | `eafba0944f777abdc74d5aad16049c9b5a1275b6ce99e2939ba9f7f3e6f08c87` |
| Android Command-line Tools | [Google Android Developers](https://dl.google.com/android/repository/commandlinetools-win-15859902_latest.zip) | `90ae805d20434428bffcb699c290860f19bb5f66a67e6b330067e3de801fb04a` |

Installer les paquets de base, puis accepter les licences présentées pour ces paquets :

```powershell
sdkmanager --sdk_root="$env:ANDROID_HOME" --install `
  'platforms;android-37.0' `
  'build-tools;37.0.0' `
  'platform-tools' `
  'ndk;28.2.13676358' `
  'cmake;3.22.1'
```

Flutter peut encore afficher que des licences d’autres paquets optionnels ne sont pas acceptées. Les builds Verinox vérifiés n’utilisent que les paquets ci-dessus et leurs dépendances. Un émulateur ou un téléphone reste nécessaire pour un test d’installation et de parcours sur appareil.

## Résultats Verinox du 21 décembre 2026

`flutter analyze --no-pub` et `flutter test --no-pub` passent pour client et admin. Les deux APK debug ont aussi été compilés :

| App | Application ID | Min/target SDK | Taille APK debug | Résultat |
| --- | --- | --- | ---: | --- |
| Client | `com.verinox.verinox_customer` | 26 / 36 | 203 233 510 octets | Build réussi, APK multi-ABI |
| Admin | `com.verinox.verinox_admin` | 26 / 36 | 128 125 464 octets | Build réussi, APK multi-ABI |

Les fichiers restent dans les dossiers `build` ignorés par Git. Ils sont signés pour debug et ne peuvent pas être envoyés aux stores. Le drapeau Flutter `--target-platform android-arm64` n’a pas supprimé les bibliothèques `armeabi-v7a` et `x86_64` de cet APK; utiliser `--split-per-abi` pour produire des APK séparés.

## Signature de distribution

Les builds `assembleRelease` et `bundleRelease` utilisent une keystore fournie par l’environnement; ils échouent clairement si les quatre variables ci-dessous sont absentes ou si le fichier keystore n’existe pas. Aucun secret ni keystore ne doit être commité.

```text
VERINOX_ANDROID_KEYSTORE_PATH
VERINOX_ANDROID_KEYSTORE_PASSWORD
VERINOX_ANDROID_KEY_ALIAS
VERINOX_ANDROID_KEY_PASSWORD
```

Le contrôle `:app:verifyReleaseSigning` a été exécuté sans credentials et a échoué avec le message prévu. Les builds de distribution, l’installation sur appareil, l’enregistrement Firebase/App Distribution et le build iOS sur macOS restent à faire.

### Générer un artefact signé depuis GitHub Actions

Le workflow manuel [Verinox - Android release artifact](../../.github/workflows/verinox-android-release-build.yml) construit les Android App Bundles (`.aab`) signés du client et de l’admin. Il exige une URL HTTPS d’API et les secrets de dépôt suivants :

```text
VERINOX_ANDROID_KEYSTORE_BASE64
VERINOX_ANDROID_KEYSTORE_PASSWORD
VERINOX_ANDROID_KEY_ALIAS
VERINOX_ANDROID_KEY_PASSWORD
```

La keystore est reconstruite dans le dossier temporaire du runner, son alias est vérifié, puis le `.aab` est contrôlé et remis comme artefact GitHub avec son SHA-256. Ce workflow ne publie ni sur Firebase, ni sur Google Play et ne déclenche aucun déploiement. Il n’a pas encore été exécuté : aucun secret de signature Verinox n’a été fourni dans ce dépôt.
