# Verinox operator console

Separate operator surface for `ops.verinox.com.tr`; it does not share sessions or cookie scope with the customer console. Login uses the platform super-admin API, requires an already active MFA factor, and stores the API bearer token only in a host-only `HttpOnly`, `SameSite=Strict` cookie.

The console intentionally exposes no Verinox customer or infrastructure data yet. A platform super-admin identity alone is not a Verinox permission. Operations stay disabled until dedicated API permissions, audit events, and service contracts exist. All routes are `noindex`; robots disallows the site.
