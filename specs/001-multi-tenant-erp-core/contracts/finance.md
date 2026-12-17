# Finance Contract (User Story 3)

## `POST /api/v1/accounts` — Create a chart-of-accounts entry

**Auth**: role `admin` or `accountant`. (FR-014)

Request:
```json
{ "name": "Accounts Receivable", "type": "asset" }
```

Response `201`: account with `balance_minor_units: 0`.

## `GET /api/v1/accounts/{id}` — View balance

**Auth**: role `admin`, `accountant`, or `viewer`. `balance_minor_units`
is always the sum of posted ledger entries (FR-018); never independently
editable.

## `POST /api/v1/invoices` — Issue a customer invoice or supplier bill

**Auth**: role `admin` or `accountant`. (FR-015)

Request:
```json
{ "direction": "receivable", "counterparty_name": "Big Customer Inc", "total_amount_minor_units": 150000 }
```

Response `201`: invoice with `status: "outstanding"`,
`outstanding_amount_minor_units` equal to the total. A balanced set of
`LedgerEntry` rows is created in the same transaction (debit/credit
accounts determined by `direction`), satisfying FR-017.

## `POST /api/v1/invoices/{id}/payments` — Record a payment

**Auth**: role `admin` or `accountant`. (FR-016)

Request:
```json
{ "amount_minor_units": 50000 }
```

Response `201`: payment, with the invoice's updated
`outstanding_amount_minor_units` and `status`:
```json
{
  "id": 40,
  "amount_minor_units": 50000,
  "invoice": {
    "id": 12, "direction": "receivable", "counterparty_name": "Big Customer Inc",
    "total_amount_minor_units": 150000, "outstanding_amount_minor_units": 100000,
    "status": "partially_paid"
  }
}
```

Response `422` (overpayment): returned when `amount_minor_units` exceeds
the invoice's current outstanding amount; body includes
`outstanding_amount_minor_units` so the client can report the correct
figure (Acceptance Scenario 4 of User Story 3).

## `GET /api/v1/invoices/{id}` — View outstanding balance

**Auth**: role `admin`, `accountant`, or `viewer`.
