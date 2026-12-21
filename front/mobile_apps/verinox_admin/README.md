# Verinox Operations authentication

The operator app supports password + MFA, Google sign-in, Microsoft Entra ID sign-in, and single-use email password recovery. SSO never creates an operator account: the verified provider email must match an existing active `super_admin`. Enrolled operators must still complete platform MFA.

## Google

Create OAuth clients for this app’s Android and iOS identifiers, and a Web client ID for the server-audience ID token. Enter the web, Android, and iOS IDs in **Super-admin → Connecteurs → Connexion des opérateurs**. The app fetches these public settings from the API at sign-in. Environment values below remain a fallback for local development:

```powershell
flutter run `
  --dart-define=GOOGLE_WEB_CLIENT_ID=<web-client-id> `
  --dart-define=GOOGLE_IOS_CLIENT_ID=<ios-client-id>
```

The button stays disabled when the Web client ID is absent. Never put a Google client secret in the app.

## Microsoft Entra ID

Register the operator app as a public client in Entra ID. Use a single tenant. Configure the API with `MICROSOFT_PLATFORM_CLIENT_ID` and `MICROSOFT_PLATFORM_TENANT_ID`; the mobile client ID must match the API value.

For Android, register package `com.verinox.verinox_admin` and both debug and release signing hashes in Entra. Enter the registered Android redirect URI in **Super-admin → Connecteurs → Connexion des opérateurs**. The app receives the client ID, tenant ID, and redirect URI from the API. Set `VERINOX_MSAL_SIGNATURE_HASH` in the build environment to the active build’s Base64 signature hash; the Android intent filter depends on the app signature and still requires a rebuild when that hash changes:

```powershell
flutter run `
  --dart-define=MICROSOFT_PLATFORM_CLIENT_ID=<application-client-id> `
  --dart-define=MICROSOFT_PLATFORM_TENANT_ID=<directory-tenant-id> `
  --dart-define=MICROSOFT_ANDROID_REDIRECT_URI=<registered-android-redirect-uri>
```

For iOS, register the bundle identifier `com.verinox.verinox_admin` and enter the exact redirect URI shown in Entra in the same integration form. The app receives that URI and the client/tenant IDs from the API. The Google iOS client also requires its reversed client ID as a URL scheme in `ios/Runner/Info.plist`; this native URL scheme must match the Google console registration and requires a new app build if it changes.

```powershell
flutter run `
  --dart-define=MICROSOFT_PLATFORM_CLIENT_ID=<application-client-id> `
  --dart-define=MICROSOFT_PLATFORM_TENANT_ID=<directory-tenant-id> `
  --dart-define=MICROSOFT_IOS_REDIRECT_URI=<registered-ios-redirect-uri>
```

The Microsoft button stays disabled until all platform values are present. The server verifies token signature, issuer, audience, expiry, and tenant before matching the operator account. The app contains no Microsoft client secret.

## Email recovery

The API queues an encrypted, single-use recovery code to the configured mail transport. Configure the normal mail transport and run the `emails` queue worker. Requests return the same response for known and unknown operator addresses; codes expire after 15 minutes and successful reset revokes all active operator API tokens.
