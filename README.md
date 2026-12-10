<div align="center">

# Leopardo

### The business suite for field-based companies

Leopardo is the business suite for field-based companies — HR & payroll, attendance, leave, CRM, accounting and operations, on web, mobile and kiosks.

[![CI/CD](https://img.shields.io/github/actions/workflow/status/kitokoh/leopardo-hr/tests.yml?branch=main&style=for-the-badge&logo=github&label=CI%2FCD)](https://github.com/kitokoh/leopardo-hr/actions)
[![Coverage gate](https://img.shields.io/github/actions/workflow/status/kitokoh/leopardo-hr/coverage-gate.yml?branch=main&style=for-the-badge&logo=php&label=Coverage%20gate)](https://github.com/kitokoh/leopardo-hr/actions/workflows/coverage-gate.yml)
[![Release](https://img.shields.io/github/v/release/kitokoh/leopardo-hr?sort=semver&style=for-the-badge&logo=github&label=Release)](https://github.com/kitokoh/leopardo-hr/releases/latest)
[![License: MIT](https://img.shields.io/github/license/kitokoh/leopardo-hr?style=for-the-badge&label=License)](LICENSE)
[![Security](https://img.shields.io/badge/security-security--first-brightgreen?style=for-the-badge)](SECURITY.md)

**HR & Payroll · Workforce · Accounting · Customer CRM · Marketing · Vertical Solutions · Mobile · Open API**

[Product site](https://kitokoh.github.io/leopardo-hr) · [Local dev portal](LOCAL_DEV.html) · [Documentation](docs/README.md) · [Architecture](ARCHITECTURE.md) · [API](api/openapi.yaml) · [Distribution](docs/DISTRIBUTION/README.md) · [Contributing](CONTRIBUTING.md) · [Security](SECURITY.md)

</div>

![Leopardo — suite métier pour les opérations des entreprises de terrain](assets/branding/og-banner.png)

---

## What is Leopardo?

Leopardo is the **business suite for field-based companies** — one platform for people, sites, schedules, customers and operational processes across multiple locations, in the cloud or self-hosted.

Its historical foundation is HR and payroll: employee records, attendance, leave, documents, payroll preparation and workforce operations. The suite extends that foundation with accounting, customer relationship management, marketing integrations, an API ecosystem — and **tenant-activable vertical solutions** for sector-specific operations (travel agencies, restaurants and delivery, fuel stations, schools, healthcare, pharmacies, retail, hospitality, VTC, farm, international trade, made-to-order production).

The suite is organized in three layers:

1. **Platform core** — identity, tenant isolation, authorization, feature flags and audit.
2. **Shared business modules** — HR, attendance, payroll, accounting, customer CRM, marketing, notifications and documents.
3. **Vertical solutions** — sector packs activated per tenant on top of the shared modules, each declaring its required modules, permissions and maturity.

The objective is not to force every company into one monolithic workflow. Leopardo provides a shared security, identity, tenant and integration foundation while each business capability remains isolated in its own bounded context.

> **One suite. Several business domains. Explicit boundaries. Secure tenant isolation.**

## Why Leopardo?

Growing companies often coordinate HR, attendance, payroll, customer follow-up and operational communication through disconnected spreadsheets, messaging applications and local tools. Leopardo brings the most important workflows together while keeping the platform modular enough to evolve safely.

| Need | Leopardo capability |
| :--- | :--- |
| Manage employees and contracts | HR records, onboarding, documents, roles and self-service. |
| Coordinate field teams | Mobile attendance, GPS-aware workflows, schedules, approvals and kiosk paths. |
| Prepare payroll | Multi-country payroll rules, validation workflows, payslips and audit trails. |
| Manage company finances | Accounting documents, journals, currencies, VAT and payment-related workflows. |
| Manage customers | Tenant-scoped accounts, contacts, leads, opportunities, activities and tasks. |
| Activate customer marketing | Segments, consent, campaigns and official channel adapters. |
| Run a sector-specific operation | Tenant-activable vertical solutions (pilot): travel agencies, restaurants & delivery, fuel stations, schools, healthcare, pharmacies, retail, hospitality, VTC, farm, international trade and made-to-order production. |
| Integrate existing systems | OpenAPI contracts, SDKs, webhooks and explicit domain events. |
| Operate securely | Multi-tenant isolation, RBAC, audit, secret scanning and security testing. |

## Product map

Leopardo is a suite, not a single undifferentiated application. Each module has a clear owner, data boundary and maturity level.

| Domain | Product surface | Maturity | Responsibility |
| :--- | :--- | :--- | :--- |
| **HR** | Web, mobile and admin | Core | Employees, contracts, onboarding, documents, leave and HR workflows. |
| **Payroll** | Web and accounting/RH workflows | Core / evolving | Payroll preparation, country rules, validation and compliant outputs. |
| **Attendance & Workforce** | Mobile, web, kiosk and edge | Core / evolving | Attendance, schedules, sites, GPS-aware and biometric paths. |
| **Accounting** | Admin and finance workspaces | Evolving | Documents, journals, currencies, VAT, payments and reports. |
| **Customer CRM** | Client workspaces and tenant API | Delivered | Customer accounts, contacts, leads, opportunities, activities and tasks. |
| **Customer Marketing** | Client workspaces and channel API | Delivered | Segments, consent, campaigns, email/SMS and official WhatsApp integration. |
| **Platform Administration** | Leopardo admin | Core | Platform configuration, tenant lifecycle, support and commercial operations. |
| **Commercial CRM** | Leopardo admin only | Existing / evolving | Leopardo’s own acquisition, trials, onboarding and customer conversion pipeline. |
| **Vertical solutions** | Tenant-activable sector packs | Pilot | Travel agencies, restaurants & delivery, fuel stations, schools, healthcare, pharmacies, retail, hospitality, VTC, farm, international trade and made-to-order production — see below. |
| **Mobile suite** | Flutter apps | Core / evolving | Employee, manager, HR, marketing, platform administration, plus sector apps (restaurant, retail, pharmacy, travel, mobility, careers, hospitality, trade, cameras, accounting, public surface). The **Production** producer workspace (work orders, assigned tasks, quality and material status) and **Farm OS** field workspace live in `leopardo_core` and are surfaced by the manager app. |
| **Desktop clients** | Future targeted clients | Planned | Only justified desktop workflows such as intensive accounting or kiosk operation. |

### Vertical solutions — sector packs on a shared foundation

Beyond the shared modules, Leopardo ships **vertical solutions**: configuration packs a tenant can activate to run a sector-specific operation. A solution never replaces the shared modules — it composes them and adds its own bounded context. Solutions are registered in a server-side, fail-closed catalogue and activated per tenant through feature flags.

| Solution | Sector | Maturity | Scope |
| :--- | :--- | :--- | :--- |
| **Travel agency** | Passenger transport and travel | Pilot | Network (stations, offices, lines), trips, fares, bookings, tickets, check-in and manager reports. |
| **Restaurant & delivery** | Food service | Pilot | Branches, menus, POS and kitchen flows, stock and COGS, delivery workflows. |
| **Fuel station** | Fuel retail | Pilot | Stations, pumps, shifts, stock and sales operations. |
| **EduManager** | Education | Pilot | Campuses, classes, enrollment and school operations. |
| **HealthManager** | Healthcare | Pilot | Hospitals and private clinics: patients, appointments, hospitalizations and care billing. |
| **Pharmacy** | Pharmacy | Pilot | Product catalogue, batch-tracked stock, purchasing, counter sales and prescription register. |
| **Retail** | Generic retail seller | Pilot | Products, categories, stock levels, online storefront and payment reconciliation. |
| **HospitalityManager** | Hotels and rentals | Pilot | Establishments, inventory, reservations, leases and rents. |
| **VTC** | Ride hailing and taxi | Pilot | Ride booking and nearest-driver dispatch on the shared geospatial core. |
| **Farm OS** | Agriculture | Pilot | Farms and plots, crop cycles and work calendars, inputs and harvests. |
| **International Trade OS** | Import/export and domestic B2B | Pilot | Sourcing, RFQ, offers, orders, transport, landed costs and documents. |
| **Production** | Made-to-order manufacturing | Pilot | Order intake (public space or staff), work orders and assigned tasks, supplier material purchasing, blocking quality control, hand-off to delivery. |

Companies outside these sectors simply run the horizontal modules (HR, attendance, payroll, accounting, CRM and more). The onboarding interview maps a declared sector to the matching solution — or to the horizontal toolset.

### What is actually in the repository

The table above describes product intent. The inventory below is measured on the code, not on the roadmap — every number can be re-derived with the command next to it.

<!-- BEGIN GENERATED README METRICS -->

| Measured item | Count | How to verify |
| :--- | ---: | :--- |
| Backend DDD modules (`api/app/Modules/*`) | 45 | `ls api/app/Modules \| wc -l` |
| Module route files (`api/routes/modules/*.php`) | 55 | `ls api/routes/modules \| wc -l` |
| OpenAPI paths | 2,085 | `grep -c '^  /' api/openapi.yaml` |
| Tenant migrations | 547 | `ls api/database/migrations/tenant \| wc -l` |
| Backend test files (`*Test.php`) | 1,589 | `find api/tests -name '*Test.php' \| wc -l` |
| Flutter packages (`melos.yaml`) | 21 | `grep -c '^  - front/mobile_apps/' melos.yaml` |
| CI workflows (`.github/workflows/*.yml`) | 89 | `ls .github/workflows/*.yml \| wc -l` |
| Governance and quality guards (`dev-hub/tools/*.sh`) | 156 | `ls dev-hub/tools/*.sh \| wc -l` |
| Documentation files (`docs/**/*.md`) | 1,307 | `find docs -name '*.md' \| wc -l` |

> Table **regenerated from disk** by `dev-hub/tools/generate-readme-metrics.py` (same model as `docs/ARCHITECTURE_STATUS.md`, #9801). Do not edit it by hand: the CI fails when the committed table diverges from disk.
>
> Commands are shown for a manual spot check; the script is the authority. A metric is only listed here if it needs no running application. For the registered route count, boot the API: `php artisan route:list --json | jq length`.

<!-- END GENERATED README METRICS -->

These figures move with every merge. The table above is regenerated from disk and the CI fails when it diverges — do not hand-edit it, and do not copy its numbers into a dated sentence.

### Module registry — the 36 declared modules

`api/app/Core/Feature/Domain/ModuleRegistry.php` is the single source of truth for what a tenant can activate. It declares 36 entries, each with a `kind`:

- **`solution`** (tenant-activable vertical, fail-closed feature flag): `fuel_station`, `restaurant`, `restaurantmanager`, `edumanager`, `healthmanager`, `travelagency`, `pharmacy`, `fundraising`, `retail`, `hospitality`, `vtc`, `farm_os`, `trade`, `production`, plus `ai_cloud_allowed` (AI cloud egress consent).
- **`horizontal_tool`** (lives in `metadata.modules`, no platform flag): `cameras`, `training`, `accounting`, `crm`, `company_showcase`, `employees`, `attendance`, `absences`, `contracts`, `payroll`, `reports`, `marketing`.
- **`module`** (platform-level capability): `rh`, `finance`, `muhasebe`, `leo_ai`, `communication`, `fleet`, `delivery`, `b2b_catalog`, `geo`.

A module absent from this registry cannot be activated at provisioning: `SolutionActivator` is fail-closed. Adding a vertical therefore requires four registrations — the manifest, `config/feature-flags.php`, `Company::KNOWN_MODULES` and this registry — plus a `CODEOWNERS` line for its bounded context.

### Two CRM contexts — deliberately separate

Leopardo has two CRM contexts that evolve in parallel:

```text
Leopardo Platform Administration
└── Commercial CRM
    ├── MarketingLead
    ├── acquisition pipeline
    ├── trials and onboarding
    └── conversion into a Leopardo customer tenant

Customer Workspace
└── Customer CRM
    ├── customer accounts and contacts
    ├── tenant leads and opportunities
    ├── activities and tasks
    ├── customer marketing
    └── WhatsApp/email/SMS integrations
```

The **commercial CRM belongs to the Leopardo platform administration layer**. The **customer CRM belongs to each customer’s workspace and tenant API**. Their tables, routes, permissions and business rules are not interchangeable.

---

## Core capabilities

### HR and payroll

Leopardo provides a foundation for employee lifecycle management, contracts, onboarding, leave, documents, attendance and payroll preparation. Payroll rules are treated as regulated domain logic: calculations require versioned inputs, validation, traceability and tests rather than opaque business logic inside controllers.

### Workforce and attendance

Field teams can use native mobile applications, GPS-aware attendance workflows and kiosk/edge paths. The platform is designed for multi-site organizations where attendance, schedules and approvals must remain linked to the right company and operational context.

### Accounting

The accounting domain includes documents, currencies, journals, VAT-oriented reporting, payment workflows and reconciliation capabilities. Accounting is a separate bounded context from Payroll and CRM; integrations are made through contracts and audited events rather than direct table access.

### Customer CRM

The customer CRM is designed for each tenant’s own commercial operations. It includes accounts, contacts, leads, pipelines, opportunities, activities, tasks, ownership, imports, exports, dashboards and data quality controls.

The CRM is tenant-scoped by design. A customer tenant cannot access the Leopardo commercial CRM, and one customer tenant cannot access another customer tenant.

### Customer marketing and communications

The marketing context connects to the customer CRM through explicit IDs and versioned events. It can manage segments, campaigns, templates, consent and delivery state. WhatsApp is designed around the official Business/Cloud API or an approved BSP, with signed webhooks, durable inbox storage, idempotent consumers, rate limits and dead-letter handling.

No channel integration is allowed to bypass consent, tenant policies, secret management or audit requirements.

---

## Architecture

Leopardo uses a **modular monolith with Domain-Driven Design**. This keeps deployment and local development manageable while enforcing boundaries that can later support separate services where there is a real operational reason.

```mermaid
graph TB
    subgraph Clients[Client surfaces]
        Web[Customer and platform web workspaces]
        Mobile[Flutter mobile suite]
        Kiosk[Web kiosk and edge paths]
        Desktop[Future targeted desktop clients]
    end

    subgraph Gateway[Secure API gateway]
        Auth[Identity, RBAC, SSO and tenant context]
        API[Laravel API and OpenAPI contracts]
    end

    subgraph Domains[Bounded contexts]
        Platform[Platform administration and commercial CRM]
        HR[HR and employee lifecycle]
        Workforce[Attendance and workforce]
        Payroll[Payroll]
        Accounting[Accounting]
        CRM[Customer CRM]
        Marketing[Customer marketing and channels]
        Verticals["Vertical solutions — travel, restaurant, fuel, education (pilot)"]
    end

    subgraph Infrastructure[Shared infrastructure]
        DB[(PostgreSQL tenant-aware data)]
        Queue[Durable queues and workers]
        Cache[Redis or file fallback]
        Storage[S3-compatible storage]
        Audit[Audit and observability]
    end

    Web & Mobile & Kiosk & Desktop --> Auth
    Auth --> API
    API --> Platform & HR & Workforce & Payroll & Accounting & CRM & Marketing & Verticals
    HR --> Payroll
    CRM --> Marketing
    Verticals -. compose shared modules .-> Workforce
    Platform -. tenant activation contract .-> CRM
    Platform & HR & Workforce & Payroll & Accounting & CRM & Marketing & Verticals --> DB
    Domains --> Queue & Cache & Storage & Audit
```

### Technical stack

| Layer | Technology |
| :--- | :--- |
| Backend | PHP 8.4, Laravel 12, modular monolith and REST/OpenAPI. |
| Database | PostgreSQL 16 with tenant schema isolation and logical isolation. |
| Queues | Laravel queue abstractions, database-backed fallback and worker supervision. |
| Cache/session | Redis when available, with a documented fallback strategy. |
| Web | Next.js/React and Vue 3 surfaces already present in the repository. |
| Mobile | Flutter and Dart with shared core packages. |
| Desktop | Not enabled globally; Flutter Desktop is the primary candidate for justified workflows. |
| Storage | S3-compatible object storage for controlled documents and exports. |
| Quality | PHPUnit, Playwright, Flutter analysis/tests, PHPStan, OpenAPI checks and security scanners. |

### Data boundaries

Each domain owns its models and rules. Shared code is limited to true platform capabilities such as identity, tenant context, validation primitives, contracts, notifications, audit and observability.

The following boundaries are intentional:

- CRM does not calculate payroll.
- Payroll does not read CRM tables directly.
- Accounting does not become a shared utility folder for all financial logic.
- The commercial CRM does not become the customer CRM.
- Customer marketing does not send messages without consent and channel policy.
- Client applications never connect directly to PostgreSQL.
- Desktop and mobile clients consume the API; they do not duplicate authoritative business rules.

Full details are available in [ARCHITECTURE.md](ARCHITECTURE.md), the [C4 architecture](docs/architecture/C4_ARCHITECTURE.md), the [multi-tenancy guide](docs/architecture/MULTITENANCY.md) and the [ADR index](docs/architecture/adr/).

---

## Security and data protection

Security is a design constraint for every module, not a release-stage checklist. Leopardo combines tenant context, logical scopes, Policies, RBAC, audit, protected secrets and automated analysis.

The security model includes:

- server-derived tenant context rather than client-supplied tenant authority;
- PostgreSQL schema/search-path isolation plus logical `company_id` checks;
- cross-tenant negative tests for reads, writes, jobs, caches, exports and webhooks;
- strict request validation, allowlisted filters and bounded payloads;
- encrypted or minimized sensitive data and masked logs;
- signed webhook verification and replay protection;
- expiring export URLs and controlled file handling;
- CodeQL (including Semgrep rules), secret scanning, dependency audit and OWASP ZAP workflows;
- a private responsible disclosure process in [SECURITY.md](SECURITY.md).

> Security controls reduce risk; they do not replace operational review, backups, monitoring and responsible deployment.

Read the [security policy](SECURITY.md), [authentication documentation](docs/security/AUTH_SYSTEM.md), [RBAC matrix](docs/security/RBAC_SYSTEM.md) and [multi-tenant architecture](docs/architecture/MULTITENANCY.md) before changing authentication, tenant, payroll, payment, webhook or export code.

---

## Project status

Leopardo is an active and evolving project. The repository contains production-oriented foundations, but not every module has the same maturity. Check the relevant specification and pilot status before using a domain for a critical production workflow.

| Status | Meaning |
| :--- | :--- |
| **Core** | Existing capability with dedicated tests and operational ownership. |
| **Evolving** | Existing capability receiving stabilization, convergence or feature work. |
| **Planned** | Architecture and issues prepared; implementation is not yet complete. |
| **Pilot** | Enabled for selected tenants or workflows with explicit monitoring and rollback. |

Current project metrics are **measured, not written**: [`docs/ARCHITECTURE_STATUS.md`](docs/ARCHITECTURE_STATUS.md) is generated from disk by `dev-hub/tools/generate-architecture-status.py`, and the CI fails when the committed file diverges. Read the counts there instead of copying them into long-lived marketing claims — a hand-written count is wrong from the next commit.

The counts live in the generated table above (`What is actually in the repository`) and in [`docs/ARCHITECTURE_STATUS.md`](docs/ARCHITECTURE_STATUS.md). Both are regenerated by a script and checked by the CI. Do not restate them here: a hand-written count is wrong from the next merge.

---

## Live ecosystem

The project currently uses a low-cost, resilient deployment approach. Availability and URLs may change; consult [deployment URLs](docs/ops/DEPLOYMENT_URLS.md) before integrating.

| Surface | Access | Role |
| :--- | :--- | :--- |
| API backend | [gestionemployerbackend.onrender.com](https://gestionemployerbackend.onrender.com) | Laravel API and tenant services. |
| Corporate web | [gestionemployer-backend.vercel.app](https://gestionemployer-backend.vercel.app) — **unavailable** (HTTP 402 `DEPLOYMENT_DISABLED`, 2026-12-04, #10182) | Public/product web surface. |
| Platform admin | [leo-admin.pages.dev](https://leo-admin.pages.dev) | Leopardo platform administration and commercial CRM. |
| Mobile suite | [Mobile documentation](docs/mobile/README.md) | Employee, Manager, HR, Marketing and Platform Admin apps. |
| Product site | [kitokoh.github.io/leopardo-hr](https://kitokoh.github.io/leopardo-hr) | Static project and product landing page. |
| Public app (Couloir 16) | `/decouvrir`, `/activites`, `/profil`, `/conversations` on the corporate web surface | Consumer-facing channel. Orchestrates BC Identité, BC-13 and Shared/Discovery; it is **not** a vertical or a horizontal. See [coverage audit](docs/design/COULOIR16_AUDIT_COUVERTURE_GITHUB.md). |

Queue and cache behavior is described in [deployment documentation](docs/deployment/DEPLOYMENT_GUIDE.md) and [architecture documentation](ARCHITECTURE.md). Do not assume that a free-tier environment has production-grade availability for a customer deployment.

---

## Quick start

### Requirements

Install Git, Docker Compose, PHP 8.4, Composer, Node.js and Flutter if you intend to work on the corresponding surfaces. The backend and database are the primary starting point.

> **PostGIS is required.** The backend enables the `postgis` extension during
> migration (geospatial core, `geography(Point, 4326)` columns and `ST_*`
> functions). A plain `postgres:16` image does **not** ship it and the migration
> will fail. Use the `postgis/postgis:16-3.5-alpine` image (as `docker-compose.yml`
> does) or install `postgresql-16-postgis-3` on a host PostgreSQL. See
> [DEVELOPMENT.md](DEVELOPMENT.md#prerequisites).

### Run locally

```bash
git clone https://github.com/kitokoh/leopardo-hr.git
cd leopardo-hr

# 1. Environment file — required: the migration fails without APP_KEY
cp api/.env.example api/.env

# 2. Services (PostGIS image, Redis, API)
docker compose up -d --build postgres redis api

# 3. Dependencies + application key
docker compose exec api composer install --no-interaction --prefer-dist
docker compose exec api php artisan key:generate --force

# 4. Restart the API — `php artisan serve` does not re-read .env (#1591)
docker compose restart api

# 5. Migrations (public + shared_tenants schemas) and demo seed
docker compose exec api php artisan leopardo:migrate --seed --demo
```

Then check `http://localhost:8000/api/v1/health` — it must answer `{"status":"ok"}`.

> The same sequence is available as `make install`. The canonical, CI-tested
> version of these steps lives in [docs/QUICKSTART.md](docs/QUICKSTART.md).

Then follow the [development guide](DEVELOPMENT.md) for environment variables, frontend commands, mobile setup, tests and troubleshooting.

> Never use production credentials in local development. Copy `.env.example` where available, keep secrets outside Git and verify the active tenant context in local tests.

### Standalone B2B workspace app

[`apps/leopardo-suite`](apps/leopardo-suite/README.txt) is a self-contained web application for a B2B company manager, their staff and their clients (dashboard, clients, projects, tasks, invoicing, expenses, time, leave, support, documents). It runs on Node.js alone — no PHP, no Docker, no native build:

```bash
cd apps/leopardo-suite
npm install && npm run seed && npm start   # http://localhost:3000
```

### Standalone B2C storefront app

[`apps/leopardo-boutique`](apps/leopardo-boutique/README.txt) is a self-contained web application for a B2C business manager, their staff and their consumer customers (public storefront, catalogue, orders, stock, promotions, loyalty, support). It runs on Node.js alone — no PHP, no Docker, no native build:

```bash
cd apps/leopardo-boutique
npm install && npm run seed && npm start   # http://localhost:3000
```

---

## API and integrations

The API is the shared contract for web, mobile, desktop and external integrations. The source OpenAPI document is available at [`api/openapi.yaml`](api/openapi.yaml), with additional references in [`docs/api/API_REFERENCE.md`](docs/api/API_REFERENCE.md), [`postman/`](postman/) and [`dev-hub/`](dev-hub/).

API changes must include:

1. strict request validation and stable error responses;
2. authentication, authorization and tenant tests;
3. OpenAPI updates and route/contract parity checks;
4. idempotency for retryable mutations and external events;
5. audit and changelog updates where behavior changes;
6. migration collision checks when database files change;
7. performance evidence for lists, exports, dashboards and timelines.

For WhatsApp, payment providers and other inbound integrations, the endpoint must persist an authenticated event durably before acknowledging successful receipt. Processing happens asynchronously and must be idempotent.

---

## Repository map

```text
leopardo-hr/
├── api/                 Laravel backend and domain modules
├── front/               Web, mobile and future desktop surfaces
├── shared/              Shared contracts, design system and tooling
├── edge/                Edge and kiosk-related components
├── docs/                Architecture, security, specifications and runbooks
├── dev-hub/             Quality gates, scripts and engineering tools
├── assets/              Product visuals and documentation assets
├── postman/             API collections
└── examples/            Integration and usage examples
```

Important entry points:

| Topic | Document |
| :--- | :--- |
| Platform architecture | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Multi-tenancy | [docs/architecture/MULTITENANCY.md](docs/architecture/MULTITENANCY.md) |
| Security | [SECURITY.md](SECURITY.md) and [docs/security/SECURITY.md](docs/security/SECURITY.md) |
| API | [api/openapi.yaml](api/openapi.yaml) and [docs/api/API_REFERENCE.md](docs/api/API_REFERENCE.md) |
| Development | [DEVELOPMENT.md](DEVELOPMENT.md) |
| Contributing | [CONTRIBUTING.md](CONTRIBUTING.md) |
| Specs | [docs/specifications/README.md](docs/specifications/README.md) |
| Testing | [docs/testing/TESTING.md](docs/testing/TESTING.md) |
| Operations | [GitHub Issues](https://github.com/kitokoh/leopardo-hr/issues) and [docs/ops/DEPLOYMENT_URLS.md](docs/ops/DEPLOYMENT_URLS.md) (historical: [docs/archive/PILOTAGE.md](docs/archive/PILOTAGE.md)) |
| Mobile | [docs/mobile/README.md](docs/mobile/README.md) |
| Kiosk | [docs/kiosk/README.md](docs/kiosk/README.md) |

---

## Roadmap

The roadmap is deliberately staged to protect reliability while the platform expands.

### Foundation

- Stabilize `main`, CI and deployment observability.
- Keep tenant isolation fail-closed across every endpoint, job, cache, export and webhook.
- Maintain Payroll and Accounting golden tests.
- Keep the commercial CRM in the platform admin and evolve it independently.

### Customer CRM V0

- Deliver the tenant-scoped CRM module and API.
- Add accounts, contacts, leads, pipelines, opportunities, activities and tasks.
- Add strict validation, Policies, audit, import preview and cross-tenant tests.
- Provide a minimal client workspace without changing the platform admin CRM.

### Customer CRM V1

- Add conversion, deduplication, dashboards, consent, segments and campaigns.
- Add official WhatsApp Business, email and additional channel adapters.
- Add durable inbox/outbox, idempotency, queues, rate limits and dead letters.
- Add mobile field workflows and a reversible tenant pilot.

### Platform evolution

- Continue commercial CRM acquisition, trial, onboarding and customer lifecycle features.
- Add public API ecosystem and integrations only after contract governance is reliable.
- Evaluate desktop clients only where measured usage justifies them.
- Expand countries and modules from validated operational evidence, not from feature count alone.

See the [CRM programme](docs/specifications/MODULE_CRM_INTERNE_CLIENT.md), [V0/V1 SQL and integration plan](docs/specifications/PLAN-V0-V1-CRM-CLIENT-SQL-INTEGRATIONS.md) and [refactoring roadmap](docs/architecture/refactoring/ROADMAP-BACKLOG-REFACTORING.md).

---

## Contributing

Before starting significant work, read [`AGENTS.md`](AGENTS.md) and [`.specify/constitution.md`](.specify/constitution.md). Leopardo uses a spec-driven workflow:

```text
specify → clarify → plan → analyze → tasks → implement
```

Every significant change needs a focused issue, a clear owner, a unique branch, tests and a reviewable pull request. Do not implement the same issue on multiple branches. Database work must pass migration collision guards. Security, tenant and payroll changes require negative tests and explicit review.

Please read [CONTRIBUTING.md](CONTRIBUTING.md), follow the [Code of Conduct](CODE_OF_CONDUCT.md) and use [SECURITY.md](SECURITY.md) for private vulnerability reports.

### Governance & protocols

The project is governed by an opposable protocol corpus (market validation, onboarding,
presentation/showcase, issue handling by experience level, design, desktop distribution,
dev/prod architecture): see [`docs/PROTOCOLES/`](docs/PROTOCOLES/README.md) and its
[`REGISTRE_PROTOCOLES`](docs/PROTOCOLES/REGISTRE_PROTOCOLES.md), reviewed at the end of every month.

---

## License

Leopardo is released under the [MIT License](LICENSE). It can be self-hosted or adapted into a managed service, subject to the responsibilities described in the security, deployment and operational documentation.

<div align="center">

**Leopardo — one business suite for people, finance, customers and field operations.**

[Star the repository](https://github.com/kitokoh/leopardo-hr) · [Explore the documentation](docs/README.md) · [Join the project](CONTRIBUTING.md)

</div>
