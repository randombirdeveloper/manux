# Backend REST API Product Requirements

## 1. Overview
The forum platform provides a comprehensive RESTful API under `/api/v1` and `/api/v2`. The API serves mobile applications, frontend SPA clients, and automated integrations. Responses conform to JSON and RFC 7807 problem details for structured error handling.

- Base URL: `http://localhost:8080`
- API Root: `/api/v1`
- Content Type: `application/json`
- Authentication Header: `Authorization: Bearer <token>`

---

## 2. Authentication & Authorization (RBAC)

### 2.1 Public Authentication Endpoints
- **Endpoint**: `POST /api/v1/auth/login`
  - **Payload**: `{"email": "admin@forum.local", "password": "admin123"}`
  - **Success (200)**: Returns user object and `token` (Personal Access Token).
  - **Invalid Credentials (401)**: Returns error message when email or password is incorrect.
  - **Empty Payload (422/400)**: Returns validation error when required fields are missing.
- **Endpoint**: `POST /api/v1/auth/register`
  - **Payload**: `{"username": "testuser", "email": "test@forum.local", "password": "securepassword"}`
  - **Success (201)**: Creates user and returns token.
  - **Validation Error (422/400)**: Rejects duplicate email or missing fields.

### 2.2 Authenticated Profile & Token Verification
- **Endpoint**: `GET /api/v1/auth/me`
  - **Headers**: `Authorization: Bearer <valid_token>`
  - **Success (200)**: Returns profile details for the authenticated user (`id`, `username`, `email`, `role_id`).
  - **Unauthorized (401)**: Returns 401 when Authorization header is omitted or token is invalid.
- **Endpoint**: `POST /api/v1/auth/revoke-token`
  - **Headers**: `Authorization: Bearer <valid_token>`
  - **Success (200)**: Revokes the current token.

### 2.3 Role-Based Access Control (RBAC)
- **Endpoint**: `GET /api/v1/admin/audit-logs`
  - **Headers**: `Authorization: Bearer <admin_token>`
  - **Success (200)**: Returns audit log records when the user has `system.admin_access` permission.
  - **Forbidden (403)**: Non-admin users receiving 403 Forbidden.
  - **Unauthorized (401)**: Unauthenticated requests receiving 401 Unauthorized.

---

## 3. Public Informational & Discovery Endpoints

- **Endpoint**: `GET /api/v2/version`
  - **Success (200)**: Returns API version, framework release, and system metadata.
- **Endpoint**: `GET /api/docs/spec`
  - **Success (200)**: Returns OpenAPI / Swagger JSON specification.
- **Endpoint**: `GET /api/v1/categories`
  - **Success (200)**: Returns an array of visible forum categories with `id`, `name`, `slug`, `description`.
- **Endpoint**: `GET /api/v1/categories/{id}`
  - **Success (200)**: Returns category details for an existing ID.
  - **Not Found (404)**: Returns 404 for non-existent category IDs.
- **Endpoint**: `GET /api/v1/tags`
  - **Success (200)**: Returns active tag list.
- **Endpoint**: `GET /api/v1/threads`
  - **Success (200)**: Returns paginated list of forum threads.
- **Endpoint**: `GET /api/v1/badges`
  - **Success (200)**: Returns system badges and achievements.
- **Endpoint**: `GET /api/v1/emojis`
  - **Success (200)**: Returns available custom emojis.

---

## 4. Resource Mutations & Validation Rules

### 4.1 Threads Management
- **Endpoint**: `POST /api/v1/threads`
  - **Headers**: `Authorization: Bearer <token>`, `Content-Type: application/json`
  - **Payload**: `{"category_id": 1, "title": "Discussion Title", "content": "Detailed discussion content"}`
  - **Success (201)**: Returns created thread record.
  - **Validation Error (422/400)**: Returns error when title or content is empty.
  - **Unauthorized (401)**: Returns 401 when Authorization header is missing.
- **Endpoint**: `PUT /api/v1/threads/{id}`
  - **Headers**: `Authorization: Bearer <token>`
  - **Payload**: `{"title": "Updated Title"}`
  - **Success (200)**: Updates thread.
- **Endpoint**: `DELETE /api/v1/threads/{id}`
  - **Headers**: `Authorization: Bearer <token>`
  - **Success (200/204)**: Deletes thread.

### 4.2 Posts / Replies
- **Endpoint**: `POST /api/v1/threads/{threadId}/posts`
  - **Headers**: `Authorization: Bearer <token>`
  - **Payload**: `{"content": "Reply message"}`
  - **Success (201)**: Creates reply under the thread.
  - **Validation Error (422)**: Rejects empty reply content.

---

## 5. Server Stability & Error Handling
- The server must never emit raw uncaught PHP Fatal/Unhandled 500 errors.
- Errors must be returned as valid JSON formatted according to RFC 7807 (`application/problem+json` or `application/json`).
- Non-existent routes (`GET /api/v1/nonexistent-route`) must return structured 404 JSON.
