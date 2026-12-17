# Phase 0 Research: Multi-Tenant ERP Core

**Feature**: [spec.md](./spec.md) | **Plan**: [plan.md](./plan.md)

All items below were determined from the user-specified stack (Laravel 13.x,
PostgreSQL, Redis) plus the feature spec's functional and constitutional
requirements. No `NEEDS CLARIFICATION` markers remain.

## 1. Framework & language version

- **Decision**: Laravel 13.x (latest stable major release) on PHP 8.3+.
- **Rationale**: User explicitly requested "the latest version of PHP
  Laravel framework." Laravel 13 is the current stable major as of this
  plan and requires PHP 8.3+, which also gives access to modern PHP
  type-safety features (readonly properties, enums) useful for modeling
  entity states (e.g., purchase order status, account type).
- **Alternatives considered**: Pinning to Laravel 12 (prior LTS-style
  release) was considered for longer community familiarity, but rejected
  since the user asked for "latest" and Laravel 13 is the current stable
  release with active support.

## 2. Multi-tenancy strategy

- **Decision**: Single shared PostgreSQL database with a `tenant_id`
  column on every tenant-owned table, enforced via an Eloquent global
  scope applied through a `ResolveTenant` middleware that binds the
  current tenant for the request lifecycle. All Eloquent queries for
  tenant-owned models pass through this scope; there is no code path that
  queries tenant-owned tables without it.
- **Rationale**: Meets FR-001–FR-003 (isolated tenant workspace, no
  cross-tenant visibility) while keeping operational complexity low for
  the stated initial scale (dozens of tenants, tens of users each) —
  consistent with the constitution's Scalability and Maintainability
  principles (start simple, avoid premature infrastructure complexity).
  A single database also keeps migrations, backups, and reporting
  straightforward.
- **Alternatives considered**: (a) Database-per-tenant — stronger
  physical isolation but materially higher operational complexity
  (per-tenant migrations, connection management) not justified at the
  stated scale; revisit if a future tenant requires contractual/regulatory
  physical data separation. (b) Schema-per-tenant (PostgreSQL schemas) —
  a middle ground, rejected for v1 as it still multiplies migration and
  connection-pooling complexity without a concrete driver requiring it
  now. (c) Third-party multi-tenancy packages (e.g., `stancl/tenancy`) —
  rejected to keep the tenant-scoping mechanism simple, auditable, and
  fully owned by the team, per Security principle IV ("every service
  boundary" must enforce isolation in code the team can directly verify).

## 3. Authentication & authorization

- **Decision**: Laravel's built-in session-based authentication for the
  web UI, Laravel Sanctum for any token-based API access, and Laravel
  Policies/Gates for role-based permission checks (FR-004), evaluated
  server-side on every action.
- **Rationale**: Native to Laravel, well-audited, avoids introducing a
  third authentication stack. Policies map directly to the spec's
  per-tenant roles (Administrator, Accountant, Inventory Manager,
  Procurement Manager, Viewer) without needing a custom permissions
  engine for v1.
- **Alternatives considered**: A general-purpose permissions package
  (e.g., `spatie/laravel-permission`) was considered; deferred unless
  role/permission complexity grows beyond the fixed role set assumed in
  `spec.md`'s Assumptions section, to avoid unnecessary dependency weight
  (Maintainability principle).

## 4. Caching, sessions, and background work

- **Decision**: Redis as the cache driver, session driver, and queue
  connection.
- **Rationale**: User explicitly requested Redis caching. Using the same
  Redis instance for sessions and queues (Laravel's native drivers) avoids
  introducing additional infrastructure, and satisfies the Scalability
  principle's requirement that long-running/bulk operations (e.g., bulk
  stock imports, batch receipt processing) run as background queued jobs
  rather than blocking requests.
- **Alternatives considered**: Database-backed queue driver — rejected
  as a long-term choice since it does not scale as well under concurrent
  job load; acceptable only as a local-dev fallback if Redis is
  unavailable.

## 5. Financial correctness (avoiding rounding errors)

- **Decision**: Store all monetary amounts as integer minor-units (e.g.,
  cents) in PostgreSQL `bigint` columns, converting to/from decimal
  display format only at the presentation boundary.
- **Rationale**: FR-017 and SC-004 require that total debits always equal
  total credits after any transaction sequence; floating-point arithmetic
  risks cumulative rounding drift. Integer minor-units with explicit
  conversion is a standard, dependency-free approach that satisfies the
  constitution's Code Quality principle (no hidden cleverness) and avoids
  the complexity of a full money-value-object library for v1.
- **Alternatives considered**: PHP decimal/BCMath-based value objects —
  more precise for multi-currency math, but rejected for v1 since
  `spec.md`'s Assumptions explicitly scope out multi-currency; integer
  minor-units are simpler and sufficient for single-currency bookkeeping.

## 6. Testing approach

- **Decision**: Pest as the test framework (feature tests per user story;
  unit tests for stock-quantity and ledger-balance invariants), run in CI
  before lint/static analysis, per the constitution's mandatory
  test-first workflow.
- **Rationale**: Pest is Laravel's modern default test tooling, offers
  expressive syntax well suited to the Given/When/Then acceptance
  scenarios already written in `spec.md`, and integrates with Laravel's
  testing helpers (model factories, database transactions per test).
- **Alternatives considered**: Plain PHPUnit — equally capable
  technically, but Pest's syntax maps more directly to the spec's
  acceptance-scenario phrasing, easing traceability from spec to test.

## 7. Static analysis & code style

- **Decision**: Laravel Pint for code style (PSR-12-based) and Larastan
  (PHPStan for Laravel) for static analysis, both run in CI as required by
  the constitution's Code Quality principle and Development Workflow
  gate.
- **Rationale**: Both are the de facto standard tools in the Laravel
  ecosystem and require no custom configuration to start enforcing
  consistent style and type-safety.
- **Alternatives considered**: None seriously considered; these are the
  standard choices for this framework.
