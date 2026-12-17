# Procurement / Supply Chain Contract (User Story 4)

## `POST /api/v1/suppliers` — Create a supplier

**Auth**: role `admin` or `procurement_manager`. (FR-020)

## `POST /api/v1/purchase-orders` — Raise a purchase order

**Auth**: role `admin` or `procurement_manager`. (FR-021)

Request:
```json
{
  "supplier_id": 3,
  "lines": [
    { "stock_item_id": 1, "ordered_quantity": 100, "unit_price_minor_units": 500, "destination_warehouse_id": 2 }
  ]
}
```

Response `201`: purchase order with `status: "open"`,
`total_amount_minor_units` computed from lines, each line with
`received_quantity: 0`. Only active (non-deactivated) stock items may be
selected (Edge Cases).

## `GET /api/v1/purchase-orders/{id}` — View order and status

**Auth**: any active role. Returns `status` (`open` /
`partially_received` / `closed`, FR-025) derived from line receipt state.

## `POST /api/v1/purchase-orders/{id}/lines/{lineId}/receipts` — Record a receipt

**Auth**: role `admin` or `procurement_manager`. (FR-022, FR-023)

Request:
```json
{ "quantity": 60 }
```

Response `201`: updated line (`received_quantity` increased), the
purchase order's recalculated `status`, and the `StockMovement` created
for the receiving warehouse (inventory increases automatically in the
same transaction — FR-023):
```json
{
  "line": {
    "id": 21, "stock_item_id": 1, "ordered_quantity": 100, "received_quantity": 60,
    "unit_price_minor_units": 500, "destination_warehouse_id": 2
  },
  "purchase_order": { "id": 9, "status": "partially_received" },
  "stock_movement": { "id": 31, "type": "receipt", "quantity": 60, "from_warehouse_id": null, "to_warehouse_id": 2 }
}
```

Response `422` (over-receipt): returned when `quantity` exceeds the
line's remaining quantity (`ordered_quantity - received_quantity`,
FR-024); body includes `remaining_quantity`.
