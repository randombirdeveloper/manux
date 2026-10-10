# Security, Stress, and Resilience Product Requirements

## 1. Overview
This specification defines the security invariants, boundary constraints, concurrency guarantees, and resilience behaviors of the forum platform's REST API and core application services.

---

## 2. Access Control & Authorization (BOLA / IDOR & Mass Assignment)

### 2.1 BOLA / IDOR Protection
- **Requirement**: Users must only be allowed to modify or delete resources that they own, unless they hold specific administrative or moderation privileges.
- **Resource Rules**:
  - `PUT /api/v1/posts/{id}`: Updating a post owned by User B using User A's token must be rejected with `403 Forbidden`.
  - `DELETE /api/v1/posts/{id}`: Deleting a post owned by User B using User A's token must be rejected with `403 Forbidden`.
  - `GET /api/v1/conversations/{id}/messages`: Accessing private conversation messages not belonging to the authenticated user must be rejected with `403 Forbidden`.
  - `POST /api/v1/conversations/mark-all-read`: Marking conversations read must ONLY affect conversations where the authenticated user is creator/participant, never global messages.

### 2.2 Mass Assignment & Parameter Tampering
- **Requirement**: Protected administrative flags must NOT be modifiable by unprivileged users during standard update operations.
- **Protected Fields**:
  - `is_pinned`: Only moderators with `thread.pin` permission may pin threads.
  - `is_locked`: Only moderators with `thread.lock` permission may lock threads.
  - `role_id` / `role`: User role cannot be changed via profile or thread mutations.
  - `reputation` / `balance`: Points cannot be injected via update payloads.

---

## 3. Concurrency, Race Conditions & Idempotency

### 3.1 Idempotency
- **Requirement**: When mutations provide an `Idempotency-Key` header, subsequent identical requests must return cached responses without duplicating side effects.
- **Header**: `Idempotency-Key: <unique_uuid>`
- **Response**: Returns `X-Cache-Hit: Idempotency` on duplicate submissions.

### 3.2 Concurrency & Double Spending Protection
- **Requirement**: Simultaneous parallel requests attempting to spend finite balances (such as reputation store purchases) must be serialized via database locking (`SELECT ... FOR UPDATE`) or atomic balance checks.
- **Behavior**: Exactly one purchase succeeds if balance is sufficient for single item; subsequent parallel requests must fail with `422 Validation Error` or `400 Bad Request` once balance is exhausted.

---

## 4. Boundary Values, Stress & Payload Integrity

### 4.1 String & Numeric Boundaries
- **String Boundaries**: Strings exceeding schema limits (e.g. 10,000+ characters) must trigger validation errors (`422 Unprocessable Entity`) rather than database truncation or buffer crashes.
- **Numeric Boundaries**: Negative IDs (`-1`), zero (`0`), and extreme integers must be rejected or gracefully mapped to `404 Not Found` / `422 Validation Error` without PHP type errors or uncaught exceptions.

### 4.2 Pagination Protection
- **Parameters**: `limit`, `page`.
- **Constraint**: `limit` must be strictly clamped (maximum 100) and negative values or `NaN` must fall back to default values without causing memory exhaustion.

### 4.3 File Upload Security
- **Target**: `POST /api/v1/uploads`.
- **Enforcement**:
  - Reject dangerous extensions (`.php`, `.sh`, `.exe`, etc.) even in multi-part extensions (e.g. `test.php.jpg`).
  - Enforce binary header inspection against declared MIME types.
  - Enforce max size limit (10MB) with `422` or `413 Payload Too Large`.

---

## 5. Network Resilience & Error Handling
- Server must return RFC 7807 problem details JSON for all error statuses.
- Unhandled PHP Fatal Errors (500) must be captured by `GlobalErrorHandler` and returned as structured JSON.
- Expired or revoked sessions must return clean `401 Unauthorized` for API consumers without causing redirect loops.
