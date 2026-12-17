# Tenancy & Access Contract (User Story 1)

## `POST /api/v1/tenants` — Register a new tenant

**Auth**: unauthenticated (public signup) or an internal admin flow,
depending on go-to-market; creates the Tenant and its first
TenantMembership (role `admin`) for the registering user. (FR-001)

Request:
```json
{ "company_name": "Acme Co", "admin_name": "Jane Doe", "admin_email": "jane@acme.com", "password": "..." }
```

Response `201`:
```json
{ "tenant": { "id": 1, "name": "Acme Co", "status": "active" }, "user": { "id": 10, "email": "jane@acme.com" } }
```

## `POST /api/v1/memberships` — Invite a user to the current tenant

**Auth**: role `admin`. (FR-002)

Request:
```json
{ "email": "new.user@acme.com", "name": "New User", "role": "inventory_manager" }
```

Response `201`: the created membership, `is_active: true`.

## `PATCH /api/v1/memberships/{id}` — Change role or deactivate a user

**Auth**: role `admin`. (FR-005)

Request:
```json
{ "role": "viewer", "is_active": false }
```

Response `200`: updated membership. Deactivation MUST take effect on the
very next request from that user (Edge Cases) — enforced by checking
`is_active` on every authorized request, not only at login.

## `GET /api/v1/memberships` — List users in the current tenant

**Auth**: role `admin`. Returns only memberships for the caller's own
tenant (FR-003); never returns another tenant's users.
