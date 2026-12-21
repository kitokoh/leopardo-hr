# Accès au panneau d’administration Verinox

## Fonctionnalités

- Le profil plateforme permet de modifier le nom, l’adresse e-mail et le mot de passe. Le mot de passe actuel est demandé pour changer l’adresse e-mail.
- La récupération du mot de passe envoie un code à usage unique valable 15 minutes. La réponse de demande ne révèle pas si l’adresse existe. La réussite révoque les sessions existantes.
- La connexion Google et Microsoft n’ouvre une session que pour un compte opérateur déjà présent et actif. Elle ne crée pas de compte. La vérification MFA reste obligatoire lorsqu’elle est activée.
- Les parcours web et mobile utilisent les mêmes points d’accès `/platform/auth/*`.

## Configuration des fournisseurs

Les identifiants clients sont des valeurs publiques; ne placez jamais de secret OAuth dans le bundle web ou mobile. Après application de la migration `2026_12_21_000002_10659_create_platform_identity_provider_settings`, la configuration courante se fait dans **Super-admin → Connecteurs → Connexion des opérateurs**. Les valeurs sont chiffrées en base et les applications web/mobile les récupèrent depuis l’API.

### API

Les valeurs d’environnement restent disponibles comme solution de démarrage ou de secours :

```dotenv
GOOGLE_WEB_CLIENT_ID=<client-web-google>
GOOGLE_ANDROID_CLIENT_ID=<client-android-google>
GOOGLE_IOS_CLIENT_ID=<client-ios-google>
GOOGLE_IOS_REVERSED_CLIENT_ID=<schéma-url-inversé-google-ios>
MICROSOFT_PLATFORM_CLIENT_ID=<client-application-microsoft>
MICROSOFT_PLATFORM_TENANT_ID=<tenant-entra-guid>
MICROSOFT_WEB_REDIRECT_URI=<origine-du-panneau-web>
MICROSOFT_ANDROID_REDIRECT_URI=<uri-msal-android>
MICROSOFT_ANDROID_SIGNATURE_HASH=<empreinte-msal-android>
MICROSOFT_IOS_REDIRECT_URI=<uri-msal-ios>
```

Le client Google doit être autorisé comme audience web. Dans **Super-admin → Connecteurs → Connexion des opérateurs**, renseignez aussi l’URI web exacte déclarée dans Microsoft Entra; à défaut, le panneau utilise l’origine courante. L’API refuse Microsoft si l’audience ou le tenant ne correspondent pas. Le tenant Microsoft doit être son GUID.

### Panneau web

Les variables GitHub `GOOGLE_WEB_CLIENT_ID`, `MICROSOFT_PLATFORM_CLIENT_ID` et `MICROSOFT_PLATFORM_TENANT_ID` restent des replis de build si l’API n’est pas joignable à l’ouverture de la page de connexion.

Enregistrer l’origine exacte du panneau dans Google Identity Services. Pour Microsoft, enregistrer l’URI web définie dans Connecteurs comme redirection de type SPA. Si le champ est vide, MSAL utilise `window.location.origin`.

### Application mobile admin

Les identifiants Google et Microsoft et les URI de redirection mobile se renseignent dans la même section Connecteurs. Voir `front/mobile_apps/verinox_admin/README.md` pour les détails de publication. L’empreinte de signature Android MSAL et le schéma URL inversé Google iOS restent liés au binaire : une modification exige une nouvelle compilation de l’application mobile.

## Récupération du mot de passe

Appliquer la migration publique `2026_12_21_000001_10659_create_platform_password_reset_tokens`. Le code passe par le connecteur SMTP transactionnel actif de la section Connecteurs; sans ce connecteur actif, il utilise le transport mail serveur configuré. Le worker de file `emails` doit tourner. Le travail en file est chiffré et la réponse reste neutre pour éviter l’énumération des comptes.

