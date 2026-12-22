# Leopardo Web Workspaces

`front/web` contient l'application Next.js parapluie `src/` et des workspaces
indépendants pour les vitrines de marque et Verinox. Le détail des audiences,
des règles d'import et des propriétaires est dans
[les frontières frontend dans l'architecture du dépôt](../../ARCHITECTURE.md#frontend-boundaries-in-the-monorepo).
La commande `npm run dev` démarre seulement l'application parapluie sur le port
3000; pour une marque, choisir explicitement son workspace.

`src/` n'est pas un package partagé. Les huit vitrines de marque utilisent
encore quelques chemins historiques de cette app; leurs exceptions sont listées
dans `dev-hub/governance/frontend-workspace-registry.json` et vérifiées par
`python dev-hub/tools/check-frontend-workspace-boundaries.py`. Ne créez pas de
dépendance envers le `src/` privé d'un autre workspace. Les workspaces Verinox
gardent leurs routes, sessions et origines propres.

## Required build-time environment variables

The production build **fails fast** without these two variables — they are not
optional defaults (issues #7963, #3452/#4600):

- `NEXT_PUBLIC_API_URL` — public base URL of the API consumed by the browser
  (SDK, forms, checkout). There is no hard-coded remote fallback: a production
  build without it aborts instead of shipping a frontend pointed at the wrong
  backend.
- `NEXT_PUBLIC_SITE_URL` — brand domain used for canonicals, `sitemap.xml`,
  JSON-LD and hreflang alternates. `DEFAULT_SITE_URL` (`leopardo-rh.com`) is
  NXDOMAIN, so a production build without it aborts rather than emitting
  canonicals to a dead domain.

Local development defaults to `http://localhost:8000/api/v1` for the API and
`http://localhost:3000` for the site URL.

Create a local env file when you want an explicit override:

```bash
cp .env.local.example .env.local
```

## Getting started

```bash
npm install
npm run dev
```

Open [http://localhost:3000](http://localhost:3000).

## Useful commands

```bash
npm run dev
npm run lint
npm run build
```

## Independent Verinox workspaces

Each surface is a separate Next.js workspace and deployable unit. Run commands from front/web after npm ci.

### Démarrage local complet

Depuis `front/web`, lancez les trois surfaces ensemble :

```sh
npm ci
npm run dev:verinox
```

La vitrine écoute sur `http://localhost:3020`, l’espace client sur `http://localhost:3021` et l’espace opérateur sur `http://localhost:3022`. Les serveurs restent limités à la machine locale. La commande attend l’API Docker sur `http://localhost:8000/api/v1`; définissez `VERINOX_API_URL` dans le terminal pour viser une autre API. `Ctrl+C` arrête les trois surfaces. Le contact public, les invitations et le changement d’adresse e-mail restent fermés par défaut.

### Verinox public web

#### Verinox public website

Application publique déployée séparément du workspace parapluie, mais gérée
comme workspace Node dans `front/web/package-lock.json`. Le nom de domaine de
production attendu est `www.verinox.com.tr`; la configuration de déploiement
garde `front/web/verinox-app` comme racine d'application et installe les
workspaces depuis `front/web`.

## Commandes

Depuis `front/web` :

```sh
npm ci
npm run dev --workspace=verinox-public-web
npm run build --workspace=verinox-public-web
npm run typecheck --workspace=verinox-public-web
```

Le smoke HTTP du workspace est maintenu dans `scripts/smoke-routes.mjs`; il couvre les pages éditoriales, institutionnelles et catalogue, la route de contact BFF, le sitemap, robots et les redirections des anciens slugs. À exécuter après la phase de développement complète.

## Catalogue public

La navigation produit distingue Domain, Hosting, Sunucu, E-posta, SSL et Kurumsal. Les pages canoniques `/domain-sorgulama`, `/domain/domain-fiyatlari`, `/hosting/web-hosting`, `/sunucu/vds-sunucu` et `/e-posta/kurumsal-e-posta` reprennent la structure et les offres de référence du site Verinox. Les offres observées sont centralisées dans `src/content/catalog.ts` avec date de relevé et réserves sur prix, stock et renouvellement. Aucun CTA ne lance une fausse recherche, commande ou réservation : la disponibilité de domaine n’est pas connectée et les demandes produit vont au contact commercial. Avant d’activer le commerce, raccorder les prix autoritatifs, la TVA, les contrats et le prestataire dans les modules de commande documentés.

## Configuration

- `VERINOX_PUBLIC_URL` fixe l’origine canonique (défaut `https://www.verinox.com.tr`).
- `VERINOX_PUBLIC_ORIGIN` est l’origine exacte acceptée pour les mutations du BFF (défaut local `http://localhost:3020`; obligatoire en production).
- `VERINOX_CONSOLE_URL` pointe vers l’espace client (défaut `https://panel.verinox.com.tr`).
- `VERINOX_API_URL` est l’URL de base de l’API Laravel se terminant par `/api/v1`.
- `VERINOX_MARKETING_LEAD_TOKEN` est un secret serveur-à-serveur qui doit correspondre au secret d’ingestion Marketing configuré dans l’API. Il n’est jamais rendu au navigateur. Sans API ou secret, le formulaire de contact répond `503` et n’accepte rien.
- `VERINOX_CONTACT_FORM_ENABLED` reste à `false` tant que le texte juridique/consentement et le routage réel des demandes n’ont pas été validés; le BFF refuse les envois sauf valeur exacte `true`.

Le formulaire conserve une clé UUID stable tant que le contenu soumis n’est pas modifié. Le BFF transmet cet identifiant comme `external_id`; l’API Marketing l’utilise comme identifiant d’événement afin qu’une retransmission du même envoi ne crée pas de lead en double. Modifier un champ crée une nouvelle soumission logique.

## État fonctionnel

Le site public expose maintenant les parcours de services, blog, base d’aide, annonces et pages d’entreprise du sitemap historique. Les entrées articles et d’aide sont rédigées comme conseils généraux; elles ne prétendent pas décrire des menus fournisseur non vérifiés. La notice de maintenance de novembre 2026 reste une archive `noindex`. La disponibilité de domaine, le checkout et le provisioning ne sont pas activés avant raccordement des fournisseurs et preuve de leurs contrats. Les textes confidentialité/conditions restent des brouillons `noindex` à valider avec les flux réels et le conseil juridique. Les routes éditoriales historiques sont rendues directement; les anciennes familles de services sont redirigées vers les pages canoniques.


### Verinox customer console

#### Verinox customer portal

Separate Next.js workspace for `panel.verinox.com.tr`. This application uses the existing Leopardo public-user login endpoint through a server-side backend-for-frontend (BFF). The API access token is stored only in a host-only, `HttpOnly`, `SameSite=Strict` cookie and is never returned to browser JavaScript.

## Development

From `front/web`:

```sh
npm ci
npm run dev --workspace=verinox-console-web
```

Configure `VERINOX_API_URL` to the trusted Laravel API base ending in `/api/v1` and `VERINOX_CONSOLE_ORIGIN` to the exact panel origin. Production rejects non-HTTPS API URLs. Login and logout mutations require the exact `Origin` header; credentials and API tokens are not logged.

The portal server-side `VERINOX_EMAIL_CHANGE_ENABLED` flag and the API flag of the same name must both be enabled for the email-change UI and API flow. Keep both false until the Verinox sender and encrypted `emails` queue worker are ready.

An account owner can invite a teammate from the account detail page when both the portal and API `VERINOX_ACCOUNT_INVITATIONS_ENABLED` flags are enabled. The API stores an HMAC of the normalized recipient address, encrypts the address needed for mail delivery, stores only a password hash of the eight-digit code, and puts the invitation mail on the encrypted `emails` queue. The invitation expires in 20 minutes, allows five code attempts, and limits sends to five per hour with a one-minute cooldown. Accepting requires an active authenticated identity with a verified email matching the invitation; only then is a read-only `member` membership created. The code is entered in the signed-in invitation inbox and never appears in a URL. Invitation creation and acceptance use idempotency keys. Keep both flags false until the Verinox sender and encrypted queue worker are operational. Member role changes, removal and ownership transfer are not exposed.

Authenticated users can update their first name, last name and preferred language at `/hesap/profil`, change their password, and revoke sessions on all devices at `/hesap/guvenlik`. Email change at `/hesap/profil` requires the current password and an eight-digit code sent to the new address; after verification the API revokes every session/reset token and queues a security notice to the old address. `VERINOX_EMAIL_CHANGE_ENABLED` defaults to `false` until the verified sender and `emails` worker are ready. Account deletion remains unavailable in this Verinox portal until its legal, retention and recovery consequences are approved. A separate public-user recovery flow uses `/parola-yardim` and `/sifre-sifirla`; it is not the employee password-reset flow. Recovery tokens are random, stored only as SHA-256 hashes alongside the user ID (the address is not duplicated), expire after 60 minutes, are consumed once, and reset invalidates all existing sessions and other outstanding reset links. The API purges expired token hashes daily. The token never appears in a URL: the e-mail opens the panel and presents the code separately, preventing disclosure through browser history, access logs, Referer headers or link-tracking URLs. The queued mail payload is encrypted by Laravel. Configure `VERINOX_CONSOLE_URL`, `VERINOX_MAIL_FROM_ADDRESS` and a working `emails` queue/worker on the API so identity e-mails use the dedicated Verinox sender. These actions go through same-origin BFF routes. The BFF keeps the API bearer token in the host-only `HttpOnly` cookie, limits request bodies where applicable, forwards only allowlisted fields, and returns generic upstream errors.

New customers register at `/kayit`. The Verinox-specific API sends an eight-digit code and does not create a user or issue a session until the code is verified and the customer sets a password meeting the shared password policy. Existing unverified public identities can prove email control and set a password; their profile names are not overwritten, and all prior tokens/reset requests are revoked. Existing verified identities receive the same generic response and should use login/password recovery. The pending row stores a keyed HMAC of the normalized e-mail, encrypted names, a hashed code, a 20-minute expiry, a five-attempt limit and a five-send/hour limit; it does not store the password or plaintext e-mail. Responses are anti-enumerating and have a minimum duration; resend is rate-limited. The code is sent by a `ShouldBeEncrypted` queued mailable from `VERINOX_MAIL_FROM_ADDRESS` to the `emails` queue. `VERINOX_CUSTOMER_REGISTRATION_ENABLED` defaults to `false`; keep it off until a verified Verinox sender/worker and approved terms/privacy pages are ready. The generic `/user/register` contract remains unchanged. Expired pending registrations are purged daily. Queue delivery still requires a configured mail transport and worker; no test or live mail has been run in the development phase.

## Authorization boundary

The screen authenticates the Leopardo public-user identity, then reads customer accounts from `GET /api/v1/verinox/customer-accounts`. Laravel returns only active accounts with an active membership for the authenticated user. A detail lookup also requires active membership and returns the same 404 for unknown and inaccessible accounts. The `verinox_customer_accounts` and membership tables are separate from Leopardo employer tenants; a browser-supplied account or tenant ID never grants access.

After email-verified registration or login, a customer with no linked account can create their own Verinox account from `/hesap`. `POST /api/v1/verinox/customer-accounts` derives the owner from the authenticated user, rechecks active status and verified e-mail under a row lock, and creates account, `owner` membership and audit event atomically with an `Idempotency-Key`. It defaults currency to TRY and creates no order, service or payment. The operator creation flow remains available for assisted onboarding.

This tranche proves account membership isolation only. Domain, hosting, order, invoice, support and server resources remain unavailable until their owning BCs expose membership-scoped contracts and tests. No provider operation is implied by the account list.

The account list links to `/hesap/{account}`. The detail page requests the account from the API again for every server render; the API applies the same active membership check and returns an indistinguishable 404 for unknown or inaccessible accounts. The account UUID is a locator only, never an authorization token. The detail page currently shows account identity, the member's role and currency; it does not imply access to domains, orders or infrastructure.

Account owners can open and follow support conversations from the account detail page. The API scopes every list, detail, reply and close operation to the active owner membership and active account, locks that membership again during writes, and uses a stable `Idempotency-Key` for ticket creation and message/close mutations. Ticket subjects and messages are encrypted with Laravel's encrypted model cast; plaintext is returned only to an authorized account owner or a platform operator with the dedicated support permission. Mutation replay bodies contain only ticket ID/status, so encrypted text is not copied into the idempotency store. Reads and writes create audit events without ticket text or misattributing a public identity as an employee. An operator reply creates a generic in-app notification after the ticket transaction commits. For customers with a verified address, it also queues a generic encrypted email through the platform SMTP connector when configured; neither channel includes the ticket subject or message. Real SMTP and worker delivery still need operational validation. Tickets accept text only: attachments, unauthenticated PIN lookups and SLA automation are not implemented. Both consoles require manual refresh. Operators process the queue in the separate admin console at `/support`; each triage requires a reason and is audited.

Account owners can invite a colleague from the account detail page when both server-side `VERINOX_ACCOUNT_INVITATIONS_ENABLED` flags are true. Invitation mail contains a short-lived one-time code, not a bearer link. The recipient signs in with the same verified email address and enters that code in the invitation inbox on `/hesap`. A new membership is read-only, can see the account summary, and cannot open support tickets or administer members. Owners can see active member identities, revoke unaccepted invitations and remove an accepted member; invitation management remains available while the invite feature flag is off. Invitation sends are capped at five per hour globally per inviter and five per hour per recipient/account, with a one-minute resend cooldown. Invite/revoke/accept use idempotency keys; each BFF body is capped at 1 KiB and the access token stays in the host-only cookie. Do not enable the flags until the encrypted `emails` worker, sender address and HTTPS panel URL have been verified. Ownership transfer and role changes are not available.

The security page offers a Verinox-specific JSON export. It requires the current password and uses a same-origin POST BFF for `/api/v1/verinox/my-data-export`, a repeatable-read snapshot, `no-store` response headers, and an audit event with counts only. It contains the signed-in user's account membership records, invitation details (recipient email only for invitations they sent), tickets they opened and their own authored messages. It omits verification codes, access tokens, other people's message content, Leopardo tenant data and commerce records because those records are not implemented. This is not yet a complete export across future order, payment, invoice or provider BCs; extend the export contract whenever those data owners ship.

All routes are `noindex` and `robots.txt` disallows crawling. Do not attach this application to the public website deployment or share its cookie scope with the operator console.


### Verinox operator console

#### Verinox operator console

Separate operator surface for `ops.verinox.com.tr`; it does not share sessions or cookie scope with the customer console. Login uses the platform super-admin API, requires an already active MFA factor, and stores the API bearer token only in a host-only `HttpOnly`, `SameSite=Strict` cookie.

The console exposes a customer-account directory behind the dedicated `verinox.accounts.view` API permission. Account creation is separately gated by `verinox.accounts.manage`, active MFA and a required `Idempotency-Key`; Laravel creates the account and attaches one already active Verinox identity with a verified e-mail as `owner` in one transaction, then audits the action. It does not create identities or send invitations. Suspension and reactivation use the same manage permission and MFA boundary, require an 8–500 character operator reason, serialize the status transition with a row lock, and record old/new status, actor, account reference and reason in the audit log. The account status check in the customer API prevents suspended accounts from being listed or opened. The `/support` queue is separately gated by `verinox.support.manage` and MFA; the platform Support role receives this permission without receiving Verinox account-management rights. Replies and triage are idempotent; triage requires a reason and is audited. Customer and operator consoles exchange text-only messages encrypted at rest in Laravel. Replies generate an in-app notification and queue a generic encrypted email through the platform SMTP connector for verified customer addresses; actual SMTP/worker delivery remains unverified. Attachments and SLA automation are not implemented, and both consoles require manual refresh. Mutation replay bodies contain only ticket ID/status, not message content. The browser never receives the platform bearer token. A platform super-admin identity alone is not the authorization check—the API enforces the permission on every request. Operator membership administration/role changes, domain, hosting, compute, backup, payment, invoice and destructive account operations remain unavailable until their owner BCs ship their own contracts, permissions, audit events and tests. All routes are `noindex`; robots disallows the site.

The support queue forwards a validated status filter and bounded pagination through the same-origin BFF. The API remains the source of truth for page size, status, access and result ordering; the browser never receives the operator bearer token. The UI refreshes the current queue page after a reply or triage, and renders the API's `current_page`, `last_page` and `total` metadata.
