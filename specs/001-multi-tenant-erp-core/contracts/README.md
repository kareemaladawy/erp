# API Contracts: Multi-Tenant ERP Core

All endpoints are versioned under `/api/v1` and require an authenticated
session or Sanctum token. Every request is resolved to a tenant via the
`ResolveTenant` middleware (`research.md` §2); no endpoint accepts a
tenant identifier as a client-supplied parameter — it is always derived
from the authenticated user's active membership, to prevent cross-tenant
access by parameter tampering.

Standard conventions used across all contracts below:

- **Auth**: every endpoint requires an authenticated user with an active
  `TenantMembership` (FR-003, FR-005); the required `role` is noted per
  endpoint.
- **Login**: `POST /api/v1/auth/login` (`email`, `password`, `device_name`)
  returns a Sanctum bearer token (`token`, `expires_at`);
  `POST /api/v1/auth/logout` revokes it. Login is rate limited per
  email+IP and per IP; unknown emails and wrong passwords are
  indistinguishable (same response, same hashing cost).
- **Errors**: every non-2xx response uses one envelope:
  `{ "error": { "code": "INSUFFICIENT_STOCK", "message": "...", "details": {...} }, "correlation_id": "..." }`.
  `error.code` is stable (see `App\Enums\ErrorCode`) and is the reference
  clients use for localization; `message` is an English fallback.
  Validation errors use `VALIDATION_FAILED` with `details.fields`.
  `401` unauthenticated, `403` role lacks permission / no active
  membership, `404` resource not found or not visible to this tenant
  (cross-tenant records are `404`, never `403`), `409` identical request
  still in progress, `422` validation or business rule, `429` rate limited.
- **Pagination & filtering**: list endpoints accept
  `?filter[field]=value`, `?filter[field][op]=value` (`eq`, `neq`, `gt`,
  `gte`, `lt`, `lte`, `in`, `contains`), `?sort=-created_at,code`,
  `?page=` and `?per_page=` (max 100). Only allowlisted fields/operators
  are accepted. Response: `data`, `meta.current_page`, `meta.per_page`,
  `meta.last_page`, `meta.total`.
- **Idempotency**: money/stock writes (stock movements, invoices,
  payments, purchase orders, receipts) accept an `Idempotency-Key`
  header; a retry with the same key replays the original response
  (`Idempotent-Replayed: true`) for 24h. Without a key, an identical body
  repeated within a few seconds is treated as a double-submit.
- **Tracing**: every response carries `X-Correlation-ID` (the caller's,
  if supplied).
- **Health**: `GET /api/health` pings the database and Redis; `200` when
  all are up, `503` otherwise.
- **Money**: all amounts are transmitted as integer minor-units (e.g.,
  `1050` = $10.50), per `research.md` §5.

See the per-module contract files for endpoint-level detail:

- [tenancy.md](./tenancy.md) — User Story 1
- [inventory.md](./inventory.md) — User Story 2
- [finance.md](./finance.md) — User Story 3
- [procurement.md](./procurement.md) — User Story 4
