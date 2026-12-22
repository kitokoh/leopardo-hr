# Verinox and monorepo audit — 22 December 2026

## Verdict

The frontend separation and shared modular backend are a sound direction. The
project is **not ready to replace the currently reachable Verinox panel yet**:
the documented client and operator subdomains do not resolve, commerce is not
implemented, and real support-notification delivery is unverified. These are
tracked as concrete issues below; no production deployment was started.

Keep one Laravel API for now. The Verinox frontends are independent web/mobile
surfaces, but there is no current operational requirement that justifies a
second API or database. Verinox-specific account and commerce rules belong in
`api/app/Modules/VerinoxCommerce/`; identity, permissions, billing, payments,
and connectors remain owned by their existing modules and exposed through
contracts.

## What was checked

- `https://www.verinox.com.tr/panel` opened as a customer panel. Its navigation
  exposes service management, billing, support, purchases, notifications,
  account settings, and other customer tools. The visible account had an
  identity/e-mail/phone verification gate before orders. Its empty service,
  invoice, and domain lists are account-specific and do not prove those
  capabilities are globally unavailable.
- DNS lookup resolved `www.verinox.com.tr`, but not
  `panel.verinox.com.tr` or `ops.verinox.com.tr`. The operator origin could not
  be opened. The CI workflow and application docs already expect these two
  subdomains, so DNS/hosting and the live panel route are out of sync.
- The code has three separate Verinox workspaces: public site, customer
  console, and operator console. The operator console currently documents and
  exposes account administration and support; domain, hosting, server, backup,
  payment, and invoice operations remain explicitly unavailable.
- `front/admin-dashboard` has platform profile editing, password recovery, and
  Google/Microsoft sign-in paths. The platform and tenant connector screens
  also exist, including SMTP and WhatsApp configuration. Provider delivery
  still depends on credentials and workers; the Verinox support path is queued
  but its real SMTP/WhatsApp delivery has not been verified.
- The Verinox mobile customer and operator apps exist and CI builds debug
  artifacts. Store/Firebase projects and release signing were excluded from
  issue #10578; release distribution is still outstanding.
- Only PR #10662 is open. At the start of this audit it had 43 successful and
  16 skipped checks, but required review was still outstanding. The new
  migration/test and architecture documentation in this branch require a fresh
  CI run before its status can be called green again.
- Three remote Verinox branch refs have no open PR and are far behind `main`:
  `feature/verinox-connectors-surfaces` (72 behind / 7 ahead),
  `feature/verinox-marketing-kit` (84 / 2), and
  `feature/verinox-mobile-apps` (84 / 6). Their trees differ from current
  `main`; the mobile branch, for example, removes screens that exist in the
  current tree. They must not be merged directly. Issue #10670 tracks a safe
  commit-by-commit reconciliation.

## Done or implemented, with limits

| Area | Current result | Remaining limit |
| --- | --- | --- |
| Frontend separation | Three independent Verinox web workspaces, with separate customer and operator mobile apps | New client/operator production origins are not reachable yet |
| Platform admin identity | Name/e-mail profile update, forgotten-password flow, Google and Microsoft sign-in paths | Provider setup and delivery must be checked in the deployed environment |
| Platform and tenant connectors | Admin and tenant surfaces can configure connectors, including communication channels | A saved connector does not prove delivery; worker/provider acceptance is unverified |
| Customer support | Customer/operator text tickets, access checks, audit, preferences, and queued notifications | Real delivery and operational service levels remain unverified |
| Product catalogue | Public pages show a reference catalogue without claiming live availability | Prices are not server-authoritative; checkout is not implemented |
| Verinox mobile | Customer and operator Flutter apps and debug CI | Signed store/Firebase distribution is not configured |

The closed pricing issue #10588 records the intended first free year, annual
billing from year two, and a lifetime option to evaluate. It does not mean that
pricing, payment collection, or lifetime entitlement has shipped. The actual
financial and contract rules still need a decision and implementation.

## Remaining work and order

1. **Repair the current API defect:** issue #10663 is open for Verinox
   idempotency scopes longer than the old 60-character column. This branch adds
   a safe widening migration and an HTTP regression test.
2. **Close the code review:** PR #10662 needs the new CI run and required review
   before merge. Merging would trigger configured surface workflows; deployment
   remains deferred under the active coordination instruction.
3. **Make the split live:** #10664 covers the panel/operator DNS, hosting
   origins, legacy `/panel` transition, and production smoke checks.
4. **Decide the money model, then build it:** #10665 defines SaaS pricing,
   renewal, lifetime scope, seller/tax rules, and recurring provider charges.
   #10666 then implements platform subscription collection, tenant receiving
   accounts, and customer checkout using Billing/Payments contracts.
5. **Prove notifications:** #10667 covers end-to-end e-mail/WhatsApp delivery,
   consent, provider responses, retries, and controlled verification.
6. **Keep the monorepo boundaries from drifting:** the onboarding map is in
   `FRONTEND_BOUNDARIES.md`; #10668 adds CI enforcement for cross-workspace
   imports and manifest/deployment-map drift.
7. **Prepare native distribution:** #10669 records the Firebase, signing, and
   store work left outside the debug-app task.
8. **Reconcile stale branches safely:** #10670 establishes which commits were
   already replaced and which, if any, should be recreated on a fresh branch.

The separate open issues #10645 (Zeat/Gvoyage browser acceptance) and #10646
(VDS rollback by digest) are already tracked and owned in the parallel
coordination work; this audit does not take over their worktrees or trigger a
deployment.

## Related architecture and capability documents

- [Frontend boundaries](FRONTEND_BOUNDARIES.md)
- [Verinox capability matrix](VERINOX_CAPABILITY_MATRIX.md)
- [Verinox development plan](VERINOX_DEVELOPMENT_PLAN.md)
- [VerinoxCommerce API module](../../api/app/Modules/VerinoxCommerce/README.md)
