# Verinox customer portal

Separate Next.js workspace for `panel.verinox.com.tr`. This application uses the existing Leopardo public-user login endpoint through a server-side backend-for-frontend (BFF). The API access token is stored only in a host-only, `HttpOnly`, `SameSite=Strict` cookie and is never returned to browser JavaScript.

## Development

From `front/web`:

```sh
npm ci
npm run dev --workspace=verinox-console-web
```

Configure `VERINOX_API_URL` to the trusted Laravel API base ending in `/api/v1` and `VERINOX_CONSOLE_ORIGIN` to the exact panel origin. Production rejects non-HTTPS API URLs. Login and logout mutations require the exact `Origin` header; credentials and API tokens are not logged.

## Authorization boundary

The screen authenticates the Leopardo public-user identity, then reads customer accounts from `GET /api/v1/verinox/customer-accounts`. Laravel returns only active accounts with an active membership for the authenticated user. A detail lookup also requires active membership and returns the same 404 for unknown and inaccessible accounts. The `verinox_customer_accounts` and membership tables are separate from Leopardo employer tenants; a browser-supplied account or tenant ID never grants access.

This tranche proves account membership isolation only. Domain, hosting, order, invoice, support and server resources remain unavailable until their owning BCs expose membership-scoped contracts and tests. No provider operation is implied by the account list.

The account list links to `/hesap/{account}`. The detail page requests the account from the API again for every server render; the API applies the same active membership check and returns an indistinguishable 404 for unknown or inaccessible accounts. The account UUID is a locator only, never an authorization token. The detail page currently shows account identity, the member's role and currency; it does not imply access to domains, orders or infrastructure.

All routes are `noindex` and `robots.txt` disallows crawling. Do not attach this application to the public website deployment or share its cookie scope with the operator console.
