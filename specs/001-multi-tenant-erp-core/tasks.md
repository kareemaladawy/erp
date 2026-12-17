---
description: "Task list template for feature implementation"
---

# Tasks: Multi-Tenant ERP Core (Finance, Inventory, Supply Chain)

**Input**: Design documents from `/specs/001-multi-tenant-erp-core/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md

**Tests**: Included. The project constitution's Testing Standards principle
(NON-NEGOTIABLE) requires tests written before implementation, so every user
story phase below includes Pest test tasks that MUST be written and
confirmed failing before the corresponding implementation tasks.

**Organization**: Tasks are grouped by user story (from `spec.md`) to enable
independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1–US4)
- Each task names an exact file path. Constrained fields are cited as
  `data-model.md § Entity.field` rather than restated.

## Path Conventions

Single Laravel monolith per `plan.md`'s Project Structure: `app/`,
`database/migrations/`, `routes/`, `tests/` at the repository root.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Project initialization per `plan.md` Technical Context and `research.md`

- [X] T001 Create new Laravel 13.x project at repository root using the official Laravel installer (`laravel new .` targeting PHP 8.3+), per `plan.md` Technical Context and user-directed tooling choice
- [X] T002 Install `laravel/sanctum`, `pestphp/pest`, `pestphp/pest-plugin-laravel`, `laravel/pint`, `larastan/larastan` via Composer per `research.md` §3, §6, §7
- [X] T003 [P] Configure `pint.json` (PSR-12 style) at repository root per `research.md` §7
- [X] T004 [P] Configure `phpstan.neon` for Larastan at repository root per `research.md` §7
- [X] T005 [P] Configure Laravel Sail (`docker-compose.yml`) with PostgreSQL 16+ and Redis 7+ services per `plan.md` Technical Context (Storage, Target Platform)
- [X] T006 [P] Set `.env.example` with `DB_CONNECTION=pgsql`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis` per `research.md` §4
- [X] T007 Configure CI pipeline (`.github/workflows/ci.yml` or equivalent) running `php artisan test` → `pint --test` → `phpstan analyse`, in that order, per `plan.md` Constitution Check (Development Workflow & Quality Gates) and blocking merge on `composer audit` findings per constitution Security principle

**Checkpoint**: Project boots, connects to PostgreSQL/Redis, CI pipeline is wired.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core tenancy infrastructure that every user story depends on

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T008 Create `tenants` migration in `database/migrations/` — `data-model.md § Tenant.status` (enum: active, suspended)
- [X] T009 Create `tenant_memberships` migration in `database/migrations/` with unique constraint on (`tenant_id`, `user_id`) and `data-model.md § TenantMembership.role` (enum), `§ TenantMembership.is_active` (default true)
- [X] T010 ~~Add unique index on `users.email`~~ — not needed: the Laravel skeleton's default `0001_01_01_000000_create_users_table.php` already declares `email` unique (`data-model.md § User.email`); no new migration created
- [X] T011 [P] Implement `Tenant` model in `app/Models/Tenant.php` with relationships to TenantMembership and all tenant-owned entities
- [X] T012 [P] Implement `TenantMembership` model in `app/Models/TenantMembership.php`; the (`tenant_id`, `user_id`) uniqueness is enforced by the DB constraint (T009) and will be re-validated in the `InviteMembershipRequest` form request (T024) as the application-layer defense-in-depth check
- [X] T013 Implement `TenantScope` global scope in `app/Models/Scopes/TenantScope.php`, applied to every tenant-owned model, scoping all queries to the currently resolved tenant per `research.md` §2 (depends on T008, T011)
- [X] T014 Implement `ResolveTenant` middleware in `app/Http/Middleware/ResolveTenant.php` that binds the current tenant from the authenticated user's active `TenantMembership` (rejecting requests where `is_active = false`) per `data-model.md § TenantMembership.is_active` validation rule and Edge Cases (depends on T012, T013)
- [X] T015 Register `ResolveTenant` middleware on the `/api/v1` route group in `routes/api.php` (depends on T014)
- [X] T016 [P] Configure Redis cache, session, and queue drivers in `config/cache.php`, `config/session.php`, `config/queue.php` per `research.md` §4 — already Redis-ready by default in the Laravel skeleton; wired via `.env`/`.env.example` (T006)
- [X] T017 [P] Add an `AuditableTrait` in `app/Models/Concerns/AuditableTrait.php` that records `performed_by_user_id`/`created_by_user_id` on create, applied to tenant-owned models, per constitution FR-006 (audit logging)
- [X] T018 Implement a base `TenantOwnedModel` abstract class in `app/Models/Concerns/BelongsToTenant.php` applying `TenantScope` and a `tenant_id` mass-assignment guard, for all tenant-owned models to use (depends on T013)

**Checkpoint**: Tenant isolation, audit trail, and caching infrastructure are in place — user story implementation can now begin.

---

## Phase 3: User Story 1 - Tenant Onboarding & Isolated Access (Priority: P1) 🎯 MVP

**Goal**: A new company can be provisioned as an isolated tenant; its
administrator can invite/manage users; no user ever sees another tenant's
data.

**Independent Test**: Provision two tenants, confirm a user in Tenant A
cannot see, list, or access any record belonging to Tenant B, and that
deactivating a membership blocks further access immediately.

### Tests for User Story 1 ⚠️

> Write these tests FIRST; confirm they FAIL before implementation.

- [X] T019 [P] [US1] Feature test: registering a new tenant creates an isolated workspace with its admin as first member, in `tests/Feature/Tenancy/RegisterTenantTest.php`
- [X] T020 [P] [US1] Feature test: cross-tenant data isolation — a user in Tenant A cannot list or fetch Tenant B's records, in `tests/Feature/Tenancy/TenantIsolationTest.php`
- [X] T021 [P] [US1] Feature test: admin invites a user with a role and that user can log in with only the permitted actions, in `tests/Feature/Tenancy/InviteMembershipTest.php`
- [X] T022 [P] [US1] Feature test: deactivating a membership blocks the very next request from that user, in `tests/Feature/Tenancy/DeactivateMembershipTest.php`

### Implementation for User Story 1

- [X] T023 [US1] Implement `POST /api/v1/tenants` in `app/Http/Controllers/Tenancy/TenantController.php` with a `RegisterTenantRequest` form request, creating the Tenant and its first `admin` membership per `contracts/tenancy.md` (depends on T019 failing, T011, T012)
- [X] T024 [US1] Implement `POST /api/v1/memberships` (invite) in `app/Http/Controllers/Tenancy/MembershipController.php` with an `InviteMembershipRequest` validating `data-model.md § TenantMembership.role` per `contracts/tenancy.md` (depends on T021 failing)
- [X] T025 [US1] Implement `PATCH /api/v1/memberships/{id}` (role change / deactivate) in the same controller, validating `data-model.md § TenantMembership.is_active` per `contracts/tenancy.md` (depends on T022 failing, T024)
- [X] T026 [US1] Implement `GET /api/v1/memberships` listing in the same controller, relying on `TenantScope` (T013) to exclude other tenants' memberships (depends on T020 failing)
- [X] T027 [US1] Implement `MembershipPolicy` in `app/Policies/MembershipPolicy.php` restricting invite/role-change/deactivate actions to the `admin` role (depends on T024, T025)
- [X] T028 [US1] Wire `TenantController` and `MembershipController` routes in `routes/api.php` under the tenant-scoped group (depends on T015, T023–T026)

**Checkpoint**: User Story 1 is fully functional and independently testable — tenant isolation, invitation, and access revocation all work.

---

## Phase 4: User Story 2 - Inventory & Warehouse Tracking (Priority: P2)

**Goal**: Track stock items and on-hand quantity per warehouse, with
receipts, issues, and transfers correctly adjusting quantities.

**Independent Test**: Create a stock item and warehouse, record a receipt,
confirm on-hand quantity increases correctly; attempt an over-issue and
confirm it is rejected.

### Tests for User Story 2 ⚠️

- [X] T029 [P] [US2] Feature test: creating a stock item starts at zero on-hand quantity, in `tests/Feature/Inventory/StockItemTest.php`
- [X] T030 [P] [US2] Feature test: recording a receipt increases on-hand quantity at the destination warehouse, in `tests/Feature/Inventory/StockMovementReceiptTest.php`
- [X] T031 [P] [US2] Feature test: a transfer decreases the source and increases the destination warehouse quantity, in `tests/Feature/Inventory/StockMovementTransferTest.php`
- [X] T032 [P] [US2] Feature test: an issue exceeding on-hand quantity is rejected with the available quantity reported, in `tests/Feature/Inventory/InsufficientStockTest.php`
- [X] T033 [P] [US2] Feature test: total on-hand quantity below the item's low-stock threshold flags the item, in `tests/Feature/Inventory/LowStockTest.php`
- [X] T034 [P] [US2] Unit test: on-hand quantity invariant always equals the sum of applicable movements, in `tests/Unit/Inventory/StockQuantityInvariantTest.php`

### Implementation for User Story 2

- [X] T035 [P] [US2] Create `stock_items` migration in `database/migrations/` — unique `code` per tenant, `data-model.md § StockItem.low_stock_threshold` (nullable), `§ StockItem.is_active`
- [X] T036 [P] [US2] Create `warehouses` migration in `database/migrations/` per `data-model.md § Warehouse`
- [X] T037 [US2] Create `stock_movements` migration in `database/migrations/` with `data-model.md § StockMovement.type` (enum), `§ StockMovement.quantity` (always positive), `§ StockMovement.from_warehouse_id`/`to_warehouse_id` nullability rules (depends on T035, T036)
- [X] T038 [P] [US2] Implement `StockItem` model in `app/Models/StockItem.php` using `BelongsToTenant` (T018) (depends on T035)
- [X] T039 [P] [US2] Implement `Warehouse` model in `app/Models/Warehouse.php` using `BelongsToTenant` (depends on T036)
- [X] T040 [US2] Implement `StockMovement` model in `app/Models/StockMovement.php`, immutable (no update path) (depends on T037, T038, T039)
- [X] T041 [US2] Implement `InventoryService::recordMovement()` in `app/Services/Inventory/InventoryService.php` enforcing `data-model.md § StockMovement` validation rules (no negative on-hand) and computing per-location on-hand quantity (depends on T040, T029–T034 failing)
- [X] T042 [US2] Implement `POST /api/v1/stock-items` in `app/Http/Controllers/Inventory/StockItemController.php` per `contracts/inventory.md` (depends on T038)
- [X] T043 [US2] Implement `GET /api/v1/stock-items` and `GET /api/v1/stock-items/{id}` with computed `on_hand_total` and `low_stock` flag per `data-model.md § StockItem.low_stock_threshold` (depends on T041)
- [X] T044 [US2] Implement `POST /api/v1/warehouses` in `app/Http/Controllers/Inventory/WarehouseController.php` (depends on T039)
- [X] T045 [US2] Implement `POST /api/v1/stock-movements` in `app/Http/Controllers/Inventory/StockMovementController.php` using `InventoryService`, returning `422` with `available_quantity` on insufficient stock per `contracts/inventory.md` (depends on T041)
- [X] T046 [US2] Implement `DELETE /api/v1/stock-items/{id}` to deactivate (not delete) when movement history exists, per `data-model.md § StockItem.is_active` (depends on T042)
- [X] T047 [US2] Implement `InventoryPolicy` in `app/Policies/InventoryPolicy.php` restricting write actions to `admin`/`inventory_manager` roles (depends on T042, T044, T045, T046)
- [X] T048 [US2] Wire inventory routes in `routes/api.php` under the tenant-scoped group (depends on T042–T046)

**Checkpoint**: User Stories 1 AND 2 both work independently.

---

## Phase 5: User Story 3 - Core Financial Record-Keeping (Priority: P3)

**Goal**: Maintain a chart of accounts, issue invoices/bills, record
payments, and keep account balances always consistent (debits = credits).

**Independent Test**: Create a chart of accounts, issue a customer invoice,
record a payment, confirm the outstanding balance and account balances
update correctly, and that overpayment is rejected.

### Tests for User Story 3 ⚠️

- [X] T049 [P] [US3] Feature test: creating an account starts with a zero balance, in `tests/Feature/Finance/AccountTest.php`
- [X] T050 [P] [US3] Feature test: issuing an invoice creates a balanced ledger entry set and updates the receivable account balance, in `tests/Feature/Finance/InvoiceTest.php`
- [X] T051 [P] [US3] Feature test: recording a payment reduces the invoice's outstanding balance and increases the cash account balance, in `tests/Feature/Finance/PaymentTest.php`
- [X] T052 [P] [US3] Feature test: a payment exceeding the outstanding balance is rejected with the correct outstanding amount reported, in `tests/Feature/Finance/OverpaymentTest.php`
- [X] T053 [P] [US3] Unit test: after any sequence of transactions, total debits equal total credits across all ledger entries, in `tests/Unit/Finance/LedgerBalanceInvariantTest.php`

### Implementation for User Story 3

- [X] T054 [P] [US3] Create `accounts` migration in `database/migrations/` — `data-model.md § Account.type` (enum), `§ Account.is_active`
- [X] T055 [P] [US3] Create `ledger_entries` migration in `database/migrations/` — polymorphic `reference_type`/`reference_id` per `data-model.md § LedgerEntry` (depends on T054)
- [X] T056 [US3] Create `invoices` migration in `database/migrations/` — `data-model.md § Invoice.direction`, `§ Invoice.outstanding_amount_minor_units` (starts equal to total, never below zero), `§ Invoice.status` (derived) (depends on T054)
- [X] T057 [US3] Create `payments` migration in `database/migrations/` — `data-model.md § Payment.amount_minor_units` (depends on T056)
- [X] T058 [P] [US3] Implement `Account` model in `app/Models/Account.php` with a computed `balance_minor_units` accessor summing its `LedgerEntry` rows (depends on T054)
- [X] T059 [P] [US3] Implement `LedgerEntry` model in `app/Models/LedgerEntry.php`, immutable, per `data-model.md § LedgerEntry` (depends on T055, T058)
- [X] T060 [US3] Implement `Invoice` model in `app/Models/Invoice.php` with `status` derived from `outstanding_amount_minor_units` per `data-model.md § Invoice.status` state transitions (depends on T056)
- [X] T061 [US3] Implement `Payment` model in `app/Models/Payment.php`, immutable (depends on T057, T060)
- [X] T062 [US3] Implement `FinanceService::issueInvoice()` and `FinanceService::recordPayment()` in `app/Services/Finance/FinanceService.php`, posting balanced `LedgerEntry` sets and enforcing `data-model.md § Invoice.outstanding_amount_minor_units` and `§ LedgerEntry` validation rules (depends on T059, T061, T049–T053 failing)
- [X] T063 [US3] Implement `POST /api/v1/accounts` in `app/Http/Controllers/Finance/AccountController.php` per `contracts/finance.md` (depends on T058)
- [X] T064 [US3] Implement `GET /api/v1/accounts/{id}` returning the computed balance (depends on T063)
- [X] T065 [US3] Implement `POST /api/v1/invoices` in `app/Http/Controllers/Finance/InvoiceController.php` using `FinanceService::issueInvoice()` per `contracts/finance.md` (depends on T062)
- [X] T066 [US3] Implement `POST /api/v1/invoices/{id}/payments` using `FinanceService::recordPayment()`, returning `422` on overpayment per `contracts/finance.md` (depends on T062, T065)
- [X] T067 [US3] Implement `GET /api/v1/invoices/{id}` (depends on T065)
- [X] T068 [US3] Implement `FinancePolicy` in `app/Policies/FinancePolicy.php` restricting write actions to `admin`/`accountant` roles (depends on T063, T065, T066)
- [X] T069 [US3] Wire finance routes in `routes/api.php` under the tenant-scoped group (depends on T063–T067)

**Checkpoint**: User Stories 1, 2, AND 3 all work independently.

---

## Phase 6: User Story 4 - Procurement & Supply Chain (Priority: P4)

**Goal**: Record suppliers, raise purchase orders, and record receipts that
automatically increase inventory.

**Independent Test**: Create a supplier, raise a purchase order, record a
full or partial receipt, and confirm the order status and warehouse stock
levels update correctly, with over-receipt rejected.

### Tests for User Story 4 ⚠️

- [X] T070 [P] [US4] Feature test: creating a supplier makes it selectable on purchase orders, in `tests/Feature/Procurement/SupplierTest.php`
- [X] T071 [P] [US4] Feature test: raising a purchase order with line items computes the correct total and starts "Open", in `tests/Feature/Procurement/PurchaseOrderTest.php`
- [X] T072 [P] [US4] Feature test: a full receipt marks the line "Received", increases warehouse stock, and closes the order once all lines are received, in `tests/Feature/Procurement/FullReceiptTest.php`
- [X] T073 [P] [US4] Feature test: a partial receipt marks the line "Partially Received", increases stock by only the received quantity, and keeps the order "Open", in `tests/Feature/Procurement/PartialReceiptTest.php`
- [X] T074 [P] [US4] Feature test: receiving more than the remaining ordered quantity is rejected with the remaining quantity reported, in `tests/Feature/Procurement/OverReceiptTest.php`
- [X] T075 [P] [US4] Feature test: a deactivated stock item cannot be selected on a new purchase order but remains valid on an already-open one, in `tests/Feature/Procurement/DeactivatedItemTest.php`

### Implementation for User Story 4

- [X] T076 [P] [US4] Create `suppliers` migration in `database/migrations/` per `data-model.md § Supplier`
- [X] T077 [US4] Create `purchase_orders` migration in `database/migrations/` — `data-model.md § PurchaseOrder.status` (enum, derived from lines) (depends on T076)
- [X] T078 [US4] Create `purchase_order_lines` migration in `database/migrations/` — `data-model.md § PurchaseOrderLine.ordered_quantity`, `§ PurchaseOrderLine.received_quantity` (must not exceed ordered), `§ PurchaseOrderLine.destination_warehouse_id` (depends on T077, T035, T036)
- [X] T079 [P] [US4] Implement `Supplier` model in `app/Models/Supplier.php` using `BelongsToTenant` (depends on T076)
- [X] T080 [US4] Implement `PurchaseOrder` model in `app/Models/PurchaseOrder.php` with `status` derived from its lines per `data-model.md § PurchaseOrder` state transitions (depends on T077, T079)
- [X] T081 [US4] Implement `PurchaseOrderLine` model in `app/Models/PurchaseOrderLine.php` (depends on T078, T080)
- [X] T082 [US4] Implement `ProcurementService::createPurchaseOrder()` and `ProcurementService::recordReceipt()` in `app/Services/Procurement/ProcurementService.php`, enforcing `data-model.md § PurchaseOrderLine.received_quantity` validation rule and invoking `InventoryService::recordMovement()` (T041) to create the matching `StockMovement` within the same transaction, recomputing `PurchaseOrder.status` (depends on T041, T081, T070–T075 failing)
- [X] T083 [US4] Implement `POST /api/v1/suppliers` in `app/Http/Controllers/Procurement/SupplierController.php` per `contracts/procurement.md` (depends on T079)
- [X] T084 [US4] Implement `POST /api/v1/purchase-orders` in `app/Http/Controllers/Procurement/PurchaseOrderController.php` using `ProcurementService::createPurchaseOrder()`, rejecting deactivated stock items per Edge Cases (depends on T082)
- [X] T085 [US4] Implement `GET /api/v1/purchase-orders/{id}` (depends on T084)
- [X] T086 [US4] Implement `POST /api/v1/purchase-orders/{id}/lines/{lineId}/receipts` using `ProcurementService::recordReceipt()`, returning `422` with `remaining_quantity` on over-receipt per `contracts/procurement.md` (depends on T082, T084)
- [X] T087 [US4] Implement `ProcurementPolicy` in `app/Policies/ProcurementPolicy.php` restricting write actions to `admin`/`procurement_manager` roles (depends on T083, T084, T086)
- [X] T088 [US4] Wire procurement routes in `routes/api.php` under the tenant-scoped group (depends on T083–T086)

**Checkpoint**: All four user stories are independently functional.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Improvements that affect multiple user stories

- [X] T089 [P] Add `composer audit` as a required CI step (fails build on critical/high vulnerabilities) per constitution Security principle (depends on T007)
- [X] T090 [P] Add idempotency handling (reject duplicate rapid-resubmission of the same movement/payment/receipt action) per spec.md Edge Cases, in `app/Http/Middleware/PreventDuplicateSubmission.php`
- [X] T091 [P] Add unit tests for concurrent-update safety on Invoice/Account balances (optimistic locking or DB-level row locking) in `tests/Unit/Finance/ConcurrentPaymentTest.php` per spec.md Edge Cases
- [X] T092 Run full `quickstart.md` manual validation walkthrough end-to-end and record results
- [X] T093 Verify each Success Criterion (SC-001–SC-006 in `spec.md`) against the implemented system and document evidence
- [X] T094 [P] Add API contract documentation links from `routes/api.php` comments to `specs/001-multi-tenant-erp-core/contracts/` per constitution Code Quality principle (documented public interfaces)
- [X] T095 Final Pint + Larastan clean-up pass across `app/`, confirming zero new warnings per constitution Code Quality principle

---

## Phase 8: Convergence

- [ ] T096 Extend the audit trail to cover update and delete (not just create) and apply it to every tenant-owned model (`Tenant`, `TenantMembership`, `StockItem`, `Warehouse`, `Account`, `Invoice`, `Supplier`, `PurchaseOrderLine`, in addition to the three models already covered) per FR-006 (partial)
- [ ] T097 Add a deactivate endpoint for `Account` (e.g. `DELETE /api/v1/accounts/{id}`) that sets `is_active=false` instead of deleting, gated by `FinancePolicy`, with a corresponding feature test, per FR-019 (partial)
- [ ] T098 Add a deactivate endpoint for `Supplier` (e.g. `DELETE /api/v1/suppliers/{id}`) that sets `is_active=false` instead of deleting, gated by `ProcurementPolicy`, with a corresponding feature test, per spec.md Edge Cases (partial)
- [ ] T099 Execute the `quickstart.md` manual walkthrough (or formally map each step to its covering automated test) and verify SC-001–SC-005 against the running system, recording the results in `specs/001-multi-tenant-erp-core/validation-evidence.md` per T092/T093 (partial)
- [ ] T100 Replace the default `DatabaseSeeder` stub with a seeder that creates a demo tenant, an admin membership, and baseline sample data so `quickstart.md`'s `php artisan db:seed` step is runnable as documented, per plan.md/quickstart.md (partial)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately.
- **Foundational (Phase 2)**: Depends on Setup completion (T001–T007) — BLOCKS all user stories.
- **User Stories (Phase 3–6)**: All depend on Foundational phase completion (T008–T018).
  - US1 (Phase 3) has no dependency on US2–US4.
  - US2 (Phase 4) has no dependency on US1, US3, or US4.
  - US3 (Phase 5) has no dependency on US1, US2, or US4.
  - US4 (Phase 6) depends on US2's `InventoryService` (T041) to post stock movements on receipt, but is otherwise independent of US1 and US3 at the data level (tenant/auth plumbing from Foundational is shared, not story-specific).
- **Polish (Phase 7)**: Depends on all four user stories being complete.

### Within Each User Story

- Tests MUST be written and failing before implementation tasks begin.
- Migrations → Models → Service layer → Controllers/endpoints → Policies → Route wiring.

### Parallel Opportunities

- All Setup tasks marked [P] (T003–T006) can run in parallel after T001–T002.
- Foundational tasks marked [P] (T011, T012, T016, T017) can run in parallel once their migration dependencies land.
- Once Foundational (Phase 2) completes, US1, US2, and US3 can be staffed and built in parallel; US4 can start in parallel too but its `ProcurementService` (T082) will block on US2's `InventoryService` (T041) landing first.
- All test tasks within a story marked [P] can run in parallel.
- All model/migration tasks within a story marked [P] (different files) can run in parallel.

---

## Parallel Example: User Story 2

```bash
# Launch all tests for User Story 2 together:
Task: "Feature test: creating a stock item starts at zero on-hand quantity, in tests/Feature/Inventory/StockItemTest.php"
Task: "Feature test: recording a receipt increases on-hand quantity, in tests/Feature/Inventory/StockMovementReceiptTest.php"
Task: "Feature test: a transfer decreases source and increases destination, in tests/Feature/Inventory/StockMovementTransferTest.php"
Task: "Feature test: an issue exceeding on-hand quantity is rejected, in tests/Feature/Inventory/InsufficientStockTest.php"
Task: "Feature test: low-stock threshold flags the item, in tests/Feature/Inventory/LowStockTest.php"

# Launch independent models for User Story 2 together:
Task: "Implement StockItem model in app/Models/StockItem.php"
Task: "Implement Warehouse model in app/Models/Warehouse.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup.
2. Complete Phase 2: Foundational (CRITICAL — blocks all stories).
3. Complete Phase 3: User Story 1 (tenant onboarding & isolated access).
4. **STOP and VALIDATE**: Run `tests/Feature/Tenancy/*` and the quickstart.md steps 1–2.
5. Deploy/demo if ready — a secure multi-tenant workspace is usable on its own.

### Incremental Delivery

1. Setup + Foundational → foundation ready.
2. Add User Story 1 → test independently → deploy/demo (MVP).
3. Add User Story 2 (Inventory) → test independently → deploy/demo.
4. Add User Story 3 (Finance) → test independently → deploy/demo.
5. Add User Story 4 (Procurement, depends on US2's InventoryService) → test independently → deploy/demo.
6. Finish with Phase 7 Polish.

### Parallel Team Strategy

With multiple developers:

1. Team completes Setup + Foundational together.
2. Once Foundational is done:
   - Developer A: User Story 1 (Tenancy)
   - Developer B: User Story 2 (Inventory) — prioritize finishing `InventoryService` (T041) early since US4 depends on it
   - Developer C: User Story 3 (Finance)
   - Developer D: User Story 4 (Procurement) — can start supplier/PO scaffolding (T076–T081) immediately, but `ProcurementService.recordReceipt()` (T082) waits on Developer B's T041
3. Stories complete and integrate independently; Phase 7 Polish runs once all four are done.

---

## Notes

- [P] tasks = different files, no dependencies.
- [Story] label maps task to specific user story for traceability.
- Each user story is independently completable and testable per its
  "Independent Test" description above.
- Verify tests fail before implementing (constitution Testing Standards,
  NON-NEGOTIABLE).
- Commit after each task or logical group.
- Stop at any checkpoint to validate a story independently.
- Constrained fields are cited to `data-model.md § Entity.field` rather
  than restated; do not duplicate those constraints in code comments.
