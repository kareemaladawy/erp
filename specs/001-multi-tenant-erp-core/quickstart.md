# Quickstart: Multi-Tenant ERP Core

**Feature**: [spec.md](./spec.md) | **Plan**: [plan.md](./plan.md) | **Data model**: [data-model.md](./data-model.md) | **Contracts**: [contracts/README.md](./contracts/README.md)

This guide validates that the four user stories work end-to-end. It
assumes the implementation phase (`/speckit-tasks` → `/speckit-implement`)
has produced a running Laravel application per `plan.md`.

## Prerequisites

- PHP 8.3+, Composer
- Docker (for Laravel Sail, bundling PostgreSQL 16+ and Redis 7+) — or a
  local PostgreSQL 16+ and Redis 7+ installation
- Node.js (only if the frontend build step requires it)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# Start PostgreSQL + Redis (via Sail) or point .env at existing instances
./vendor/bin/sail up -d

./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed   # baseline roles / demo data for manual testing
```

## Automated validation (primary check)

```bash
./vendor/bin/sail artisan test
```

Expect the full Pest suite to pass, including the per-story feature tests
described in `tasks.md`:

- `tests/Feature/Tenancy/*` — tenant isolation (User Story 1)
- `tests/Feature/Inventory/*` — stock movements and thresholds (User Story 2)
- `tests/Feature/Finance/*` — invoices, payments, balance invariants (User Story 3)
- `tests/Feature/Procurement/*` — purchase orders and receipts (User Story 4)

## Manual end-to-end walkthrough

Each step references the contract it exercises.

1. **Tenant onboarding** ([tenancy.md](./contracts/tenancy.md)):
   `POST /api/v1/tenants` with a new company and admin — confirm `201`
   and that you can log in as that admin.
2. **Cross-tenant isolation check**: repeat step 1 to create a second
   tenant. As Tenant A's admin, attempt `GET /api/v1/stock-items` and
   confirm only Tenant A's items are ever returned, even after Tenant B
   has created its own.
3. **Inventory** ([inventory.md](./contracts/inventory.md)): create a
   stock item and a warehouse, record a `receipt` movement, confirm
   `on_hand_total` increases; attempt an `issue` larger than on-hand and
   confirm a `422` with `available_quantity`.
4. **Finance** ([finance.md](./contracts/finance.md)): create an
   `asset`/`revenue` account pair, issue an invoice, record a partial
   payment, confirm `outstanding_amount_minor_units` and `status` update
   correctly, and confirm an overpayment attempt returns `422`.
5. **Procurement** ([procurement.md](./contracts/procurement.md)):
   create a supplier, raise a purchase order against the stock item from
   step 3, record a partial receipt, and confirm both the order's
   `status` becomes `partially_received` and the warehouse's on-hand
   quantity increased by the received amount; record the remaining
   receipt and confirm `status` becomes `closed`.

## Expected outcomes (traceable to Success Criteria)

- Steps 1–2 demonstrate SC-001 and SC-002 (fast onboarding, zero
  cross-tenant leakage).
- Step 3 demonstrates SC-003 (on-hand quantities match recorded movements).
- Step 4 demonstrates SC-004 (debits equal credits after any transaction
  sequence).
- Step 5 demonstrates SC-005 (purchase-order-to-inventory flow completes
  quickly and correctly).
