# Multi-Tenant ERP Core

[![CI](https://github.com/kareemaladawy/erp/actions/workflows/ci.yml/badge.svg)](https://github.com/kareemaladawy/erp/actions/workflows/ci.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PostgreSQL 16](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![Redis 7](https://img.shields.io/badge/Redis-7-DC382D?logo=redis&logoColor=white)

A multi-tenant ERP backend (REST API) for **Finance, Inventory and Procurement**. Many companies share one deployment, and each company only ever sees and changes its own data.

Built with **PHP 8.4 · Laravel 13 · PostgreSQL 16 · Redis 7 · Laravel Sanctum · Pest · Docker (Sail) · GitHub Actions**.

> The project is API-only: there is no frontend yet. A Postman collection is included for exploring the API.

---

## Features

| Module | What it does |
| --- | --- |
| **Tenancy & Access** | Self-service company registration, token login and logout, inviting members, and changing roles or deactivating members. Five roles: Admin, Accountant, Inventory Manager, Procurement Manager and Viewer. |
| **Inventory** | Stock items, warehouses, and stock movements (receipt, issue, transfer). Issues that would take stock below zero are rejected. Low-stock alerts run as a queued job. |
| **Finance** | Chart of accounts, receivable invoices and payable bills, and payments. Every posting creates balanced double-entry ledger entries. Overpayments are rejected. |
| **Procurement** | Suppliers, multi-line purchase orders, and goods receipts that update inventory and the order status (`partially_received` → `closed`) in one step. |

## Design highlights

- **Tenant isolation by default.** The `BelongsToTenant` trait adds a global `TenantScope` to every tenant-owned model and sets `tenant_id` automatically on create. The `EnsureOwnership` middleware also checks that every model loaded from the URL, and each parent/child pair, belongs to the current tenant. Records belonging to another tenant return **404, never 403**, so the API never reveals whether a record exists.
- **Double-entry ledger.** Invoices and payments always post equal debit and credit legs, and the code refuses to write unbalanced entries. Money is stored as integer minor units. Account balances and on-hand stock are **calculated from ledger entries and stock movements, never stored**, so they cannot drift out of sync.
- **Safe under concurrency.** Stock movements, payments and receipts run in database transactions with row locks (`SELECT … FOR UPDATE`), taken in a fixed order, so concurrent requests cannot oversell stock, overpay an invoice or over-receive a purchase order.
- **Idempotent writes.** Money and stock writes accept an `Idempotency-Key` header (Stripe-style): a retry with the same key replays the original response for 24 hours, reusing a key with a different body is rejected, and a duplicate that arrives while the first request is still running gets `409`. Without a key, an identical request repeated within a few seconds is treated as a double-click.
- **Tenant-aware cache.** The Redis read-through cache uses versioned keys that are invalidated after the transaction commits. It has stampede protection (an atomic lock plus a double-check) and randomly varied TTLs, so cached keys don't all expire at once.
- **Layered architecture.** Requests flow Controller → Form Request → Service → Repository → Model, and data moves between layers as typed DTOs. Authorization is declared per route using policies; controllers and services never authorize.
- **Operational basics.** Separate rate limits for login, registration, sensitive writes and general API traffic. Every request gets a correlation ID, logs are structured JSON with tenant and user context, an audit trail records the acting user on every create and update, records are deactivated rather than deleted, and a `/health` endpoint checks the database and Redis.

### Request pipeline

```text
auth:sanctum → ResolveTenant → EnsureOwnership → can:<policy> → [EnsureIdempotency + throttle] → Controller
```

`ResolveTenant` finds the tenant from the user's active membership. The client never supplies a tenant ID to choose which company's data to read. Users with several memberships can pick one of their own companies with the `X-Tenant-ID` header. A deactivated user or a suspended tenant is rejected on the very next request.

## Project layout

```text
app/
├── Http/Controllers/   # Thin controllers, grouped by module
├── Http/Middleware/    # ResolveTenant, EnsureOwnership, EnsureIdempotency, correlation ID, request logging
├── Http/Requests/      # Validation
├── Services/           # Business rules and transactions (Finance, Inventory, Procurement, Tenancy, Identity)
├── Repositories/       # Database queries
├── DTOs/               # Typed data passed between layers
├── Models/             # Eloquent models + BelongsToTenant / Auditable traits
├── Policies/           # Role-based authorization
├── Jobs/               # Queued jobs (low-stock check)
└── Enums/              # Roles, statuses, error codes, system accounts
specs/001-multi-tenant-erp-core/   # Spec, data model, research notes, API contracts, Postman collection
tests/                             # Pest unit + feature tests
```

## Getting started

Requirements: Docker (for Laravel Sail), or PHP 8.4+, Composer, PostgreSQL 16+ and Redis 7+ installed locally.

```bash
composer install
cp .env.example .env
php artisan key:generate

./vendor/bin/sail up -d          # PostgreSQL + Redis + app
./vendor/bin/sail artisan migrate
```

A queue worker is needed for low-stock alerts:

```bash
./vendor/bin/sail artisan queue:work
```

## API

All endpoints are under `/api/v1` and use a Sanctum bearer token.

| Area | Endpoints |
| --- | --- |
| Auth | `POST /tenants` (register a company), `POST /auth/login`, `POST /auth/logout` |
| Memberships | `GET`, `POST /memberships`; `PATCH /memberships/{id}` |
| Inventory | `GET`, `POST /stock-items`; `GET`, `DELETE /stock-items/{id}`; `POST /warehouses`; `POST /stock-movements` |
| Finance | `POST /accounts`; `GET`, `DELETE /accounts/{id}`; `POST /invoices`; `GET /invoices/{id}`; `POST /invoices/{id}/payments` |
| Procurement | `POST /suppliers`; `DELETE /suppliers/{id}`; `POST /purchase-orders`; `GET /purchase-orders/{id}`; `POST /purchase-orders/{id}/lines/{line}/receipts` |
| Ops | `GET /api/health` |

- **List endpoints** accept allowlisted filters (`?filter[field][op]=value`), sorting (`?sort=-created_at`) and pagination (`?page`, `?per_page`, up to 100).
- **Errors** share one envelope with a stable `error.code` and a `correlation_id`.

Full request and response contracts are in [specs/001-multi-tenant-erp-core/contracts](specs/001-multi-tenant-erp-core/contracts/README.md). Import [the Postman collection](specs/001-multi-tenant-erp-core/contracts/erp-api.postman_collection.json) together with [the local environment](specs/001-multi-tenant-erp-core/contracts/erp-local.postman_environment.json) to try the API.

## Testing and quality

```bash
./vendor/bin/sail artisan test      # Pest unit + feature tests
./vendor/bin/pint                   # Code style
./vendor/bin/phpstan analyse        # Static analysis (Larastan)
```

The feature tests cover the important ways things can fail: cross-tenant access, role checks, insufficient stock, overpayment, over-receipt, idempotent replays, and ledger balance.

**CI** ([.github/workflows/ci.yml](.github/workflows/ci.yml)) runs on every push and pull request:

1. Dependency security audit, Pint and Larastan.
2. Migrations and the full test suite against real PostgreSQL and Redis services.
3. A production build: a `--no-dev` install, `artisan optimize`, and frontend assets.

## How it was built

The project was built spec-first. Requirements, user stories, the data model, research decisions and API contracts were written before the code, and all of them are in [specs/001-multi-tenant-erp-core](specs/001-multi-tenant-erp-core/). Code comments refer back to these documents (for example `FR-016` or `research.md §2`).
