# Verinox operator console

Separate operator surface for `ops.verinox.com.tr`; it does not share sessions or cookie scope with the customer console. Login uses the platform super-admin API, requires an already active MFA factor, and stores the API bearer token only in a host-only `HttpOnly`, `SameSite=Strict` cookie.

The console exposes a read-only customer-account directory behind the dedicated `verinox.accounts.view` API permission. Laravel audits each successful directory read in the shared audit log; the browser never receives the platform bearer token. A platform super-admin identity alone is not the authorization check—the API enforces the permission on every request. Domain, hosting, compute, backup, payment, invoice, support and destructive account operations remain disabled until their owner BCs ship their own contracts, permissions, audit events and tests. All routes are `noindex`; robots disallows the site.
