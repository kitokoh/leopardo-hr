# Frontend boundaries in the Leopardo monorepo

This guide is the first stop for choosing a frontend, API module, or owner. The
repository stays a monorepo; each product surface keeps a clear runtime and
business boundary inside it.

## Choose the surface by audience

| Audience | Web entry point | Mobile entry point | Owns |
| --- | --- | --- | --- |
| Public visitors and prospective customers | `front/web/<brand>-app/` workspaces | `front/mobile_apps/leopardo_public/` where a public mobile flow exists | Brand, public content, discovery, SEO, lead capture |
| Leopardo customer company and its staff | `front/dashboard/` | Product apps under `front/mobile_apps/` such as employee, manager, HR, accounting, and vertical apps | Tenant-scoped work: people, operations, reports, and settings |
| Leopardo platform operators | `front/admin-dashboard/` | `front/mobile_apps/leopardo_platform_admin/` | Platform tenants, identities, platform connectors, and operator controls |
| Verinox public visitors | `front/web/verinox-app/` (`verinox-public-web`) | — | Public Verinox marketing and product catalogue |
| Verinox customer account members | `front/web/verinox-console-app/` (`verinox-console-web`) | `front/mobile_apps/verinox_customer/` | Verinox account, support, preferences, and customer self-service |
| Verinox platform operators | `front/web/verinox-admin-app/` (`verinox-admin-web`) | `front/mobile_apps/verinox_admin/` | Verinox account administration and support operations |
| Offline attendance and edge devices | `front/web-offline/`, `front/zkteco-kiosk/`, `edge/` | Device-specific clients under `front/mobile_apps/` | Local/offline operations and device integration |

`front/web/src/` is the root Next.js application. It is the umbrella experience
and compatibility surface. It is not a shared component library and it is not
the entry point for a brand workspace. The eight Leopardo vertical workspaces and
three Verinox workspaces under `front/web/` each have their own `package.json`, routes,
build, start command, and deployment selection. Use the workspace name when
running or changing one of them.

## Frontend dependency rules

1. A surface owns its routes, page composition, browser session, and user-facing
   language. Keep private UI and API adapters inside that surface.
2. Do not import another app's `src/`, route handlers, session helpers, or
   components. If code is truly shared, extract a named package with an explicit
   API, owner, and tests; do not make the umbrella app an implicit dependency.
3. Link between brands and surfaces with configured URLs. The Verinox public,
   customer, and operator origins are `www.verinox.com.tr`,
   `panel.verinox.com.tr`, and `ops.verinox.com.tr`; never share their cookies.
4. The browser calls the owning app's same-origin BFF where one exists. Secrets,
   API bearer tokens, provider credentials, and authorization decisions stay on
   the server. A hidden menu item is not an access control.
5. Every app-specific change must pass that workspace's typecheck/build/smoke
   and the workflow that deploys that surface. A root `front/web` build is not
   proof that every workspace builds.

## Backend boundary and the Verinox decision

`api/` is the shared Laravel modular monolith. Product rules belong to their
owner module under `api/app/Modules/`; identity, platform access, tenant
context, billing, payments, and connectors remain owned by their existing
modules. `api/openapi.yaml` is the external API contract. A frontend must not
reach around an API contract to another module's tables.

Verinox currently belongs in `api/app/Modules/VerinoxCommerce/` and uses the
shared API for platform identity, MFA, permissions, notifications, and future
Billing/Payments integrations. Keep this as a module in the shared backend for
now. Separate public/customer/operator frontends do not by themselves justify a
second API or database. Consider a Verinox service only when a reviewed
requirement proves independent security or data residency, independent release
and on-call ownership, or scale that cannot be met inside the module. Until
then, add explicit module contracts and tests rather than duplicating identity,
payments, or connector behavior.

Commerce capabilities are deliberately not inferred from the storefront:
customer checkout, service provisioning, provider-backed domain/hosting/VDS,
payment collection/refunds, and payout destinations remain unimplemented until
the Billing, Payments, and provider contracts in
[`VERINOX_CAPABILITY_MATRIX.md`](VERINOX_CAPABILITY_MATRIX.md) are delivered.
The catalogue is not an authoritative price source.

## Local commands

From `front/web/`, install once with `npm ci`, then use an explicit workspace:

```sh
npm run dev --workspace=verinox-public-web
npm run dev --workspace=verinox-console-web
npm run dev --workspace=verinox-admin-web
npm run typecheck --workspaces --if-present
```

The three Verinox apps run together with `npm run dev:verinox` on ports 3020,
3021, and 3022. From the repository root, `npm run web:dev` still starts the
umbrella app on port 3000; it does not start every workspace.

For platform administration, use `npm run admin:dev`. For an authenticated
customer-company workspace, use the `front/dashboard/` scripts. Mobile package
commands and app identities are listed in `front/mobile_apps/README.md`.

## Change checklist

- Name the audience and the owning app/module in the issue and pull request.
- Keep app-to-app imports out; use configured origins for navigation and API
  contracts for data.
- Update this map, `CODEOWNERS`, deployment path filters, and relevant local
  commands when a surface is added, removed, renamed, or changes audience.
- Test the affected app and its API contract; do not claim a user journey from a
  passing compile or an unrelated health endpoint.
