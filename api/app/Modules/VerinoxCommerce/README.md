# Verinox Commerce and customer accounts

This module owns Verinox customer-account membership and the first authenticated support-ticket slice. Verinox customer accounts are **not** Leopardo employer companies/tenants; queries use the public Verinox account and membership tables.

## Account contracts

- `GET /api/v1/verinox/customer-accounts` returns only active accounts with an active membership for the authenticated public user.
- `POST /api/v1/verinox/customer-accounts` lets an authenticated public user create an account for themself only after their email is verified. The owner membership, active account, TRY currency and audit event are committed together; `Idempotency-Key` protects retries. It does not create an order or charge.
- `GET /api/v1/verinox/customer-accounts/{account}` checks the same membership and returns 404 for an unknown, suspended or inaccessible account.
- Operator `GET /api/v1/platform/verinox/customer-accounts` requires MFA and `verinox.accounts.view`.
- Operator `POST /api/v1/platform/verinox/customer-accounts` requires MFA, `verinox.accounts.manage` and `Idempotency-Key`. It creates an active TRY account and attaches one existing active identity with verified email as `owner` in a transaction. It creates no identity and sends no invitation.
- Operator `PATCH /api/v1/platform/verinox/customer-accounts/{account}/status` suspends/reactivates with a required reason, row lock and transactional audit. PostgreSQL constrains the status to `active|suspended`.

## Membership invitations

- `POST /api/v1/verinox/customer-accounts/{account}/invitations` is restricted to an active account owner and requires an `Idempotency-Key`, a verified owner identity, and `VERINOX_ACCOUNT_INVITATIONS_ENABLED=true`. A transaction locks the account and owner membership; a PostgreSQL advisory lock serializes invitations to the same normalized address.
- Invitation delivery is queued after the transaction to the encrypted `emails` queue. The table stores an HMAC of the normalized address, encrypted recipient address, and a password hash of the one-time code. The code is never in a URL; expiry is 20 minutes, the attempt ceiling is five, and sends are limited to five per hour per inviter and per recipient/account with a one-minute cooldown. The inviter's global counter is serialized in PostgreSQL so parallel requests cannot exceed the cap. Active existing memberships are not downgraded.
- `GET /api/v1/verinox/account-invitations` lists only unexpired invitations matching the signed-in, verified identity's address HMAC. `POST /api/v1/verinox/account-invitations/{invitation}/accept` requires the authenticated user to be active, not deletion-pending, email-verified and an exact address-HMAC match. Successful acceptance creates a `member` membership transactionally and audits the event.
- An active owner can list pending invitations and active membership identities at `GET /api/v1/verinox/customer-accounts/{account}/invitations`; this response includes member e-mail addresses and is owner-only. `DELETE /api/v1/verinox/customer-accounts/{account}/invitations/{invitation}` revokes a pending invitation only, requires an idempotency key and an audited reason, and cannot revoke an accepted membership.
- `member` is deliberately read-only for now. It can read its account summary but cannot create support tickets, manage members, order or operate services. An active owner can revoke an accepted member's access with an idempotency key and reason; the account and membership are locked, the owner role cannot be removed, and the action is audited. Owner transfer and role changes remain unavailable until their separate audited contract is defined.
- API and portal feature flags both default to false. The API validates the Verinox sender and panel URL before queuing mail. When disabled, the owner can still inspect/revoke pending invitations and an invited user cannot accept a code.
- `verinox:purge-account-invitations` is scheduled every 15 minutes on one scheduler node. It deletes expired, accepted and revoked invitation rows (including encrypted recipient addresses); invitation history remains in audit metadata without the recipient address or code.

## Customer data export

- `POST /api/v1/verinox/my-data-export` is authenticated and throttled. It requires `current_password` and verifies it against the account password hash before returning a private, non-cacheable JSON attachment from a PostgreSQL repeatable-read transaction. The audit record contains only counts and format version. The customer portal BFF also enforces same-origin POST and never exposes the bearer token.
- The export includes the caller's Verinox identity fields, their account membership records, invitation records (the recipient address only for invitations they sent), tickets they opened, and only message bodies they authored. Invitation codes/hashes, access tokens, other people's message bodies, unrelated Leopardo tenants, and unimplemented orders/payments/invoices/services are excluded.
- The export is a Verinox data slice, not a statutory completeness declaration for all connected products. Each future product BC must add its own scoped records and tests before the portal describes the overall export as complete.

## Support contracts

- Customer routes live under `/api/v1/verinox/customer-accounts/{account}/support-tickets` and require `auth:user_api`. Only an active `owner` membership on an active account may list, create, view, reply or close a ticket. The account UUID is a locator, never authorization.
- `POST` creation requires a subject, allowlisted category, first message and `Idempotency-Key`. Reply and close mutations also require a key. Every write re-locks the account and membership before changing data; ticket reads are scoped to the account and active status.
- Idempotency scopes may contain a user ID plus the account and ticket UUIDs. The public `idempotency_keys.scope` column is therefore 160 characters; do not shorten it without checking stored scope lengths.
- Ticket states are `open|pending|resolved|closed`; categories are `general|billing|domain|hosting|technical|account|other`. Customer replies reopen non-closed tickets; closed tickets cannot be replied to by the customer.
- `GET /api/v1/platform/verinox/support-tickets` and its detail route require MFA and `verinox.support.manage`. The platform Support role receives this permission, separately from account management. The list is paginated (default 25, maximum 100) and can filter by status. Replies are idempotent; status/priority triage requires a reason. Operator reads and writes are audited.
- Ticket subjects and message bodies use Laravel's encrypted model cast. Mutation/idempotency response bodies contain only ticket ID/status so plaintext is not duplicated into `public.idempotency_keys`; audit metadata excludes ticket text.
- Messages are text-only. An operator reply writes a generic, deduplicated in-app notification to the ticket creator through the shared `PublicClientNotifier` contract after the ticket transaction commits; ticket text is not copied into the notification. For a verified customer address, the platform also queues an encrypted, generic email linking to the account portal; it does not include ticket content. Email transport and worker delivery have not been validated in a real environment. The web and mobile customer inboxes can list/read notifications and open the ticket thread; ticket reads and replies are re-authorized by the API against the active account membership. Attachments, guest PIN lookup and SLA automation are not implemented. The web and mobile surfaces provide manual refresh.
- A customer can use `GET/PATCH /api/v1/verinox/notification-preferences` to read or opt out of support-reply email and WhatsApp separately. WhatsApp requires a verified phone, explicit consent and an active platform connector; marketing consent remains separate from transactional support alerts. Real SMS and WhatsApp delivery are still unverified.

Before calling this BC production-ready, run cross-account and revoked-membership tests, PostgreSQL migration/replay, concurrent idempotency tests, encrypted-at-rest assertions, operator permission tests and web accessibility checks. Test/build/deploy remain deferred until the development scope is complete.

