# Implementation Plan: Multi-Tenant ERP Core (Finance, Inventory, Supply Chain)

**Branch**: `001-multi-tenant-erp-core` | **Date**: 2026-12-16 | **Spec**: [spec.md](./spec.md)

**Note**: This template is filled in by the `/speckit-plan` command; its definition describes the execution workflow.

## Summary

Deliver a multi-tenant ERP foundation covering tenant onboarding & isolated
access, inventory/warehouse tracking, core financial record-keeping, and
procurement/supply chain, as specified in `spec.md`. Technical approach: a
single Laravel monolith on PHP 8.3+, backed by PostgreSQL for durable
relational data and Redis for cache, session, and queue workloads, with
tenant isolation enforced at the data-access layer (global scope + tenant
middleware) rather than via separate databases, and Laravel's
policy/gate system enforcing role-based permissions within each tenant.

## Technical Context

**Language/Version**: PHP 8.3+ (minimum supported by Laravel 13.x)

**Primary Dependencies**: Laravel 13.x (latest stable framework release),
Laravel Sanctum (session/token auth), Laravel's built-in authorization
(Gates/Policies) for role-based permissions, Pest for testing, Laravel Pint
for code style, Larastan (PHPStan for Laravel) for static analysis

**Storage**: PostgreSQL 16+ (primary relational store for all tenant,
finance, inventory, and procurement data); Redis 7+ (cache, session driver,
and queue backend for background jobs)

**Testing**: Pest (feature tests per user story, unit tests for domain
logic such as balance calculations and stock quantity rules), written
before implementation per the project constitution's Testing Standards

**Target Platform**: Linux server, containerized (Docker/Laravel Sail for
local development), deployed behind a standard web/application server
(PHP-FPM + Nginx or equivalent)

**Project Type**: Web application — single Laravel monolith serving
server-rendered views and/or a JSON API consumed by a frontend, with all
four user stories (tenancy, inventory, finance, procurement) implemented as
modules within one codebase

**Performance Goals**: p95 response time under 300ms for standard CRUD and
listing operations under typical tenant load; background/batch operations
(e.g., bulk imports, month-end style aggregations) MUST run as queued jobs
rather than blocking requests

**Constraints**: Tenant data isolation MUST be enforced at the
data-access layer for every query (no code path may bypass tenant
scoping); all monetary calculations MUST avoid floating-point rounding
error (use integer minor-units or a decimal-safe type); all writes MUST be
attributable to a user and timestamped for audit per the constitution

**Scale/Scope**: Initial target of dozens of tenants, each with tens of
users, scaling the data model (10 key entities) and four prioritized user
stories without requiring architectural changes to reach hundreds of
tenants

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle / Standard | Requirement | How this plan satisfies it | Status |
|---|---|---|---|
| I. Code Quality | Reviewed merges, zero new lint/static-analysis warnings, documented public interfaces | Laravel Pint enforces style; Larastan runs in CI; PRs require review before merge; API/contract docs live in `contracts/` | PASS |
| II. Testing Standards (NON-NEGOTIABLE) | Tests written before/alongside implementation; regression test per bug fix; unit tests for business logic, integration tests for cross-module flows; CI blocks on failing/skipped tests | Pest feature tests per user story (tenancy isolation, inventory movements, invoice/payment balancing, PO receipt-to-stock) written first; unit tests for balance and stock-quantity invariants; CI gate on test suite | PASS |
| III. Scalability | Independent scaling by load pattern; no N+1 queries; async for long-running work; stated expected scale | Redis-backed queue for bulk/batch operations; eager loading conventions enforced via code review + Larastan rules; stateless app tier behind Redis sessions/queues allows horizontal scaling; scale stated above | PASS |
| IV. Security | Validate all boundary inputs; enforce authn/z at every service boundary; no secrets in source; encrypt sensitive data; dependency vulnerability hygiene | Form Request validation on all inputs; Policies/Gates checked in every controller action (not client-side only); tenant scope enforced server-side on every query; `.env`-based secrets via hosting secrets manager; Laravel encrypted casts for sensitive fields; `composer audit` in CI | PASS |
| V. Maintainability | Clear naming over cleverness; versioned contracts with migration path; externalized config; recorded tech debt | Standard Laravel module layout (Models/Services/Policies/Http) keeps responsibilities explicit; API versioned under `/api/v1`; all config via `.env`/config files, not hardcoded; debt tracked via issue tracker, not silent | PASS |
| Technology & Architecture Standards | Well-defined interfaces between modules; reversible migrations; versioned shared libraries; infra as code | Modules (Tenancy, Inventory, Finance, Procurement) interact through service classes/events, not direct cross-module table access; every migration ships with an `up`/`down`; infra defined via Docker/Sail config in repo | PASS |
| Development Workflow & Quality Gates | tests → lint/static analysis → review → CI, in order; PRs link spec/issue | CI pipeline runs Pest → Pint → Larastan; PR template links back to `specs/001-multi-tenant-erp-core/` | PASS |

No violations identified. **Complexity Tracking section is not needed for this plan.**

## Project Structure

### Documentation (this feature)

```text
specs/001-multi-tenant-erp-core/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
app/
├── Models/
│   ├── Tenant.php
│   ├── User.php
│   ├── Role.php
│   ├── StockItem.php
│   ├── Warehouse.php
│   ├── StockMovement.php
│   ├── Account.php
│   ├── Invoice.php
│   ├── Payment.php
│   ├── Supplier.php
│   └── PurchaseOrder.php (+ PurchaseOrderLine.php)
├── Http/
│   ├── Controllers/
│   │   ├── Tenancy/        # tenant registration, user invitation, membership
│   │   ├── Inventory/      # stock items, warehouses, movements
│   │   ├── Finance/        # chart of accounts, invoices/bills, payments
│   │   └── Procurement/    # suppliers, purchase orders, receipts
│   ├── Middleware/
│   │   └── ResolveTenant.php   # resolves current tenant, applies global scope
│   └── Requests/            # Form Request validation per action
├── Policies/                 # one policy per entity, role-based authorization
├── Services/
│   ├── Tenancy/
│   ├── Inventory/           # stock movement + low-stock logic
│   ├── Finance/             # ledger posting + balance invariants
│   └── Procurement/         # PO receipt → inventory update orchestration
├── Jobs/                     # queued jobs for bulk/async operations
└── Providers/

database/
├── migrations/               # one reversible migration per entity/change
├── factories/                # test data factories per entity
└── seeders/                  # baseline roles, demo tenant (dev/test only)

routes/
├── web.php
└── api.php                   # versioned under /api/v1

tests/
├── Feature/
│   ├── Tenancy/
│   ├── Inventory/
│   ├── Finance/
│   └── Procurement/
└── Unit/
    ├── Finance/               # balance/double-entry invariants
    └── Inventory/             # quantity invariants
```

**Structure Decision**: Single Laravel monolith (Option 1 style, adapted to
Laravel's standard `app/` conventions) rather than a separate frontend/backend
split or microservices. The four user stories map to four internal modules
(Tenancy, Inventory, Finance, Procurement) that share one codebase, one
database, and one deployment unit, communicating through service classes and
Eloquent relationships rather than network calls. This keeps the system
simple to operate at the stated initial scale (Scalability principle,
Simplicity/YAGNI) while still allowing each module's routes, controllers,
and tests to be organized and reviewed independently.

## Complexity Tracking

> No Constitution Check violations were identified; this section is
> intentionally left empty.

## Post-Design Constitution Re-Check

Re-evaluated after Phase 1 (`data-model.md`, `contracts/`, `quickstart.md`):
the integer-minor-units money model, immutable `StockMovement`/`LedgerEntry`
records, and tenant-scoped contracts (`research.md`, `data-model.md`,
`contracts/`) reinforce rather than weaken the Security, Scalability, and
Maintainability gates above. No new violations introduced; **Constitution
Check remains PASS**.
