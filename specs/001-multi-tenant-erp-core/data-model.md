# Phase 1 Data Model: Multi-Tenant ERP Core

**Feature**: [spec.md](./spec.md) | **Plan**: [plan.md](./plan.md) | **Research**: [research.md](./research.md)

All tenant-owned entities carry a `tenant_id` foreign key and are reachable
only through the tenant-scoped global scope described in `research.md` §2.
Monetary fields are stored as integer minor-units per `research.md` §5.

## Tenant

Represents a company/organization using the system. Root of all isolation.

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string | |
| status | enum: active, suspended | Suspended tenants' users cannot log in |
| created_at / updated_at | timestamp | |

**Relationships**: has many Users (via membership), StockItems, Warehouses,
Accounts, Invoices, Suppliers, PurchaseOrders.

## User

A person who can log in. Not itself tenant-scoped (one login identity can
hold separate memberships in multiple tenants), but all *access* is through
a membership.

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| name | string | |
| email | string, unique | Unique per login identity, not per tenant |
| password | hashed string | |
| created_at / updated_at | timestamp | |

**Relationships**: has many TenantMemberships.

## TenantMembership

Join entity between User and Tenant; carries the role(s) and active status
for that user within that tenant. Satisfies FR-002, FR-005, and the
Assumptions note that the same email is a distinct membership per tenant.

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| user_id | bigint, FK → User | |
| role | enum: admin, accountant, inventory_manager, procurement_manager, viewer | |
| is_active | boolean | default true; set false to deactivate (FR-005) |
| created_at / updated_at | timestamp | |

**Validation rules**:
- Unique on (`tenant_id`, `user_id`).
- `is_active = false` MUST immediately block all tenant-scoped actions for
  that membership (checked per-request, not only at login — Edge Cases).

**State transitions**: active → inactive (deactivation); inactive → active
(reactivation by an administrator).

## StockItem

A trackable good (FR-007).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| code | string | Unique within tenant |
| description | string | |
| unit_of_measure | string | e.g., "each", "kg" |
| low_stock_threshold | integer, nullable | FR-012 |
| is_active | boolean | default true; deactivate instead of delete when history exists (FR-013) |
| created_at / updated_at | timestamp | |

**Validation rules**:
- `code` unique per tenant.
- Cannot be hard-deleted if any StockMovement or PurchaseOrderLine
  references it (FR-013); deactivate instead.
- Deactivated items MUST NOT be selectable on new PurchaseOrders (Edge
  Cases), but remain valid on existing open orders.

## Warehouse

A stock-holding location (FR-008).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| name | string | |
| is_active | boolean | default true |
| created_at / updated_at | timestamp | |

## StockMovement

An immutable record of a change in on-hand quantity (FR-010).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| stock_item_id | bigint, FK → StockItem | |
| type | enum: receipt, issue, transfer | |
| quantity | integer | Always positive; direction implied by `type` and location fields |
| from_warehouse_id | bigint, FK → Warehouse, nullable | Null for pure receipts |
| to_warehouse_id | bigint, FK → Warehouse, nullable | Null for pure issues |
| source_reference | string, nullable | e.g., "PO-123 line 1" for receipts tied to procurement |
| performed_by_user_id | bigint, FK → User | FR-010, audit (FR-006) |
| created_at | timestamp | Movements are immutable; no `updated_at` edits |

**Validation rules**:
- `issue` and the outgoing leg of `transfer` MUST NOT reduce the source
  location's on-hand quantity below zero (FR-011).
- `receipt` requires `to_warehouse_id`; `issue` requires
  `from_warehouse_id`; `transfer` requires both.

**Derived value**: on-hand quantity per (StockItem, Warehouse) is computed
as the sum of applicable movement quantities; it is not a separately
editable field, to guarantee it always reconciles with movement history
(SC-003).

## Account

A chart-of-accounts entry (FR-014).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| name | string | |
| type | enum: asset, liability, equity, revenue, expense | |
| is_active | boolean | default true; deactivate instead of delete when history exists (FR-019) |
| created_at / updated_at | timestamp | |

**Derived value**: balance (minor-units) is computed as the sum of all
LedgerEntry amounts posted to the account, never stored as an
independently mutable field, to guarantee debits-equal-credits (FR-017,
SC-004).

## LedgerEntry

A single posting line, always created in balanced pairs/sets by the
operation that produces it (invoice issuance, bill issuance, payment).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| account_id | bigint, FK → Account | |
| amount_minor_units | bigint | Positive = debit, negative = credit (or separate debit/credit columns, implementation choice) |
| reference_type / reference_id | polymorphic | Points to the Invoice, Bill, or Payment that created this entry |
| created_at | timestamp | Immutable |

**Validation rules**:
- Entries are only ever created as part of a larger transaction that
  inserts a balanced set (sum of amounts = 0) — enforced in the Finance
  service layer, not left to callers.

## Invoice (customer) / Bill (supplier)

A record of an amount owed to or by the company (FR-015). Modeled as one
entity with a `direction` to avoid duplicating near-identical structure.

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| direction | enum: receivable (customer invoice), payable (supplier bill) | |
| counterparty_name | string | Customer or supplier name/reference |
| total_amount_minor_units | bigint | |
| outstanding_amount_minor_units | bigint | Decreases as Payments are applied |
| status | enum: outstanding, partially_paid, paid | |
| created_at / updated_at | timestamp | |

**Validation rules**:
- `outstanding_amount_minor_units` starts equal to
  `total_amount_minor_units` and MUST NOT be reduced below zero (FR-016).
- `status` is derived from the outstanding amount (outstanding > 0 and
  unpaid → "outstanding"; 0 < paid < total → "partially_paid"; outstanding
  = 0 → "paid").

**State transitions**: outstanding → partially_paid → paid (monotonic;
no transition back to a higher-outstanding state in v1, since payment
reversal is out of scope).

## Payment

Money applied against an Invoice/Bill (FR-016).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| invoice_id | bigint, FK → Invoice | |
| amount_minor_units | bigint | MUST NOT exceed the invoice's outstanding amount at time of recording |
| recorded_by_user_id | bigint, FK → User | audit (FR-006) |
| created_at | timestamp | Immutable |

## Supplier

A vendor (FR-020).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| name | string | |
| is_active | boolean | default true |
| created_at / updated_at | timestamp | |

## PurchaseOrder

An order raised against a Supplier (FR-021).

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| tenant_id | bigint, FK → Tenant | |
| supplier_id | bigint, FK → Supplier | |
| status | enum: open, partially_received, closed | FR-025 |
| total_amount_minor_units | bigint | Sum of line totals |
| created_by_user_id | bigint, FK → User | audit |
| created_at / updated_at | timestamp | |

**State transitions**: open → partially_received (some but not all lines
fully received) → closed (all lines fully received, or explicitly closed
by a user per Edge Cases on deactivated items). Status is derived from
line-level receipt state, not independently settable.

## PurchaseOrderLine

| Field | Type | Notes |
|---|---|---|
| id | bigint, PK | |
| purchase_order_id | bigint, FK → PurchaseOrder | |
| stock_item_id | bigint, FK → StockItem | |
| ordered_quantity | integer | |
| received_quantity | integer | default 0; increases as receipts are recorded |
| destination_warehouse_id | bigint, FK → Warehouse | Where received stock lands |
| unit_price_minor_units | bigint | |

**Validation rules**:
- `received_quantity` MUST NOT exceed `ordered_quantity` (FR-024); a
  receipt attempting to do so is rejected.
- Recording a receipt here MUST, in the same transaction, create a
  `StockMovement` of type `receipt` for the matching quantity and location
  (FR-023), keeping inventory and procurement consistent.

## Entity Relationship Summary

```text
Tenant ──< TenantMembership >── User
Tenant ──< StockItem
Tenant ──< Warehouse
StockItem ──< StockMovement >── Warehouse (from/to)
Tenant ──< Account ──< LedgerEntry
Tenant ──< Invoice ──< Payment
Tenant ──< Supplier ──< PurchaseOrder ──< PurchaseOrderLine >── StockItem
PurchaseOrderLine receipt ──> creates ──> StockMovement
```
