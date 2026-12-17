# Inventory Contract (User Story 2)

## `POST /api/v1/stock-items` — Create a stock item

**Auth**: role `admin` or `inventory_manager`. (FR-007)

Request:
```json
{ "code": "SKU-001", "description": "Widget", "unit_of_measure": "each", "low_stock_threshold": 10 }
```

Response `201`: item with `on_hand_total: 0`.

## `GET /api/v1/stock-items` / `GET /api/v1/stock-items/{id}`

**Auth**: any active role. Includes computed `on_hand_total` and
per-warehouse breakdown; flags `low_stock: true` when below threshold
(FR-012).

## `POST /api/v1/warehouses` — Create a warehouse

**Auth**: role `admin` or `inventory_manager`. (FR-008)

## `POST /api/v1/stock-movements` — Record a movement

**Auth**: role `admin` or `inventory_manager`. (FR-010)

Request (receipt):
```json
{ "type": "receipt", "stock_item_id": 1, "to_warehouse_id": 2, "quantity": 50 }
```

Request (issue):
```json
{ "type": "issue", "stock_item_id": 1, "from_warehouse_id": 2, "quantity": 5 }
```

Request (transfer):
```json
{ "type": "transfer", "stock_item_id": 1, "from_warehouse_id": 2, "to_warehouse_id": 3, "quantity": 5 }
```

Response `201`: the created movement and the affected location(s)' new
on-hand quantities.

Response `422` (insufficient stock): returned when an `issue` or the
outgoing leg of a `transfer` would take on-hand quantity below zero
(FR-011); body includes `available_quantity` so the client can report it.

## `DELETE /api/v1/stock-items/{id}` — Deactivate (not delete) a stock item

**Auth**: role `admin` or `inventory_manager`. If the item has movement
history, this endpoint deactivates it (`is_active: false`) rather than
deleting it (FR-013); deactivated items are excluded from selection on
new Purchase Orders but remain valid on already-open ones.
