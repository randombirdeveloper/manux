# Changelog

All notable changes to this project are documented in this file.

## [2.1.0] - Comprehensive Admin Rearchitecture & Security Hardening (2026-09-02)

### Security & i18n
- Strict CSP header hardening in `config/security.php`: eliminated `unsafe-inline` and `unsafe-eval` from script and style directives.
- Created `AdminCsrfFormContractTest` and `AdminDomXssProtectionTest` architecture quality gates.
- Resolved DOM-XSS and unescaped `innerHTML` / `document.write` patterns in JavaScript files (`admin.js`, `admin-topics.js`, `table-bulk.js`).
- Localized hardcoded strings in FormBuilder, templates, and JavaScript modules; synchronized translation keys across `en`, `tr`, `de` with 100% parity.
- Added hidden CSRF fields (`csrf_field()`) across all POST/PUT/PATCH/DELETE mutation forms in Admin views.
- Removed all production comment tokens (`//`, `#`, `/* */`, `<!-- -->`) from PHP, JS, CSS, and HTML templates.

### Clean Architecture & SOLID Components
- Introduced `AdminResponder` for clean, decoupled HTTP responses (`html`, `json`, `redirect`, `validation`).
- Enforced strict dependency injection in controllers without inline fallback constructors or `app()` service locator calls.
- Refactored `TableBuilder` and `FormBuilder` into small, single-responsibility components (`TableColumn`, `TableRenderer`, `FormField`, `FieldRenderer`, `BulkActionHandler`).
- Unified CSS framework tokens under `#E0233F` flat primary color across `resources` and `themes`.
- Implemented real server-side pagination, bounded SQL queries, and zero N+1 query patterns across list controllers.

### Testing & Quality Gates
- Expanded Architecture test suite to 58 automated tests with 3,579 assertions (100% pass rate).
- Passed full PHPUnit test suite: 937 tests, 7,524 assertions (100% pass rate).
- Passed PHPStan Level 8 static analysis with 0 errors across 742 codebase files (`[OK] No errors`).

## [2.0.0] - Modern Architecture & Comprehensive Refactor

### Testing & Infrastructure
- Migrated 72 unit and integration test files to `PHPUnit\Framework\TestCase`.
- Converted all 683 raw `assert()` statements to native PHPUnit assertions (`assertSame`, `assertTrue`, `assertFalse`, `assertNotNull`, `assertStringContainsString`).
- Connected test runner directly to `vendor/bin/phpunit` with assertions enabled.
- Fixed SQLite `:memory:` connection handling and eliminated runtime DDL.

### Security
- Eliminated `role_id <= 3` hardcoded admin vulnerability in `AdminAuthMiddleware` and `AdminAuthController`.
- Replaced numeric role checks with explicit RBAC permission checking (`admin.access`) and route registry permissions.
- Secured CSRF middleware by requiring token verification via `JwtManager` and `PersonalAccessToken::verifyToken()` before accepting Bearer headers.
- Replaced default passwords in seeders and added protection against password overwrites on subsequent runs.

### Router & HTTP Layer
- Upgraded `Router::dispatchHandler` to use reflection-based parameter resolution supporting typed arguments (`int $id`, `string $slug`, `Psr7Request`).
- Implemented RFC-compliant HTTP 405 Method Not Allowed handling with `Allow` header and structured JSON error envelope.
- Fixed `routes/route_registry.php` flattening logic so public routes and aliases are correctly parsed.

### Database & Migrations
- Added migration `032_add_reputation_to_users_table.php` (`reputation INT NOT NULL DEFAULT 0`).
- Added migration `033_add_content_to_threads_table.php` (`content TEXT NULL`).
- Added migration `034_reconcile_roles_columns.php` (`code`, `is_system`, `is_default`, `badge`).
- Added migration `035_create_post_revisions_table.php` (`post_revisions` schema).
- Added migration `036_reconcile_personal_access_tokens_table.php` (`user_id`, `token_hash`, `abilities_json`, `expires_at`, `revoked_at`).
- Added migration `037_reconcile_conversation_messages_table.php` (`sender_id`, `message`, `is_read`).
- Added migration `038_add_reconciled_indexes.php` (indexes on `conversation_messages`, `audit_logs`, `reports`, `personal_access_tokens`).
- Unified and made `DatabaseSeeder.php` and `database/seed.php` fully idempotent.

### Clean Architecture & Code Quality
- Separated all multi-class files into individual PSR-4 compliant files (`Entity.php`, `PrimaryKey.php`, `Column.php`, `Version.php`, `SoftDeletable.php`, `AndSpecification.php`, `OrSpecification.php`, `NotSpecification.php`).
- Removed duplicate PsrInterfaces declarations in favor of official vendor packages.
- Strict typing (`declare(strict_types=1);`) across all PHP files.

### Admin CRUD Modules (Zero Modal / Dedicated Pages)
- Upgraded Categories module: dedicated `index.php`, `add.php`, `edit.php` (eliminated modal and inline onclick).
- Upgraded Topics module: dedicated `index.php`, `add.php`, `edit.php` with lock, unlock, delete, bulk actions.
- Upgraded Members module: dedicated `index.php`, `add.php`, `edit.php` with dynamic role code lookup, ban, unban, delete, bulk actions.
- Upgraded Roles module: standardized `add.php` and `edit.php` with system role deletion guard.
- Upgraded Plugins module: dedicated `index.php`, `add.php`, `edit.php` with toggle and uninstall.
- Upgraded Themes module: dedicated `index.php`, `add.php`, `edit.php` with customize, preset, and activate.
- Upgraded Languages module: dedicated `index.php`, `add.php`, `edit.php` with dynamic scanning and default locale switching.
- Upgraded Contact & Social modules: added store controllers and routes.
- Upgraded Private Messages module: eliminated N+1 query and added dedicated inspection page.
- Created Backups module: dedicated `index.php`, `add.php` with download and delete.
- Created Badges module: dedicated `index.php`, `add.php`, `edit.php`.
- Created Tags module: dedicated `index.php`, `add.php`, `edit.php`.
- Created Moderation Queue module: dedicated `index.php`, `edit.php` with resolve and dismiss.
- Created Audit Logs module: dedicated `index.php`, `view.php` with JSON change viewer.

### Backend Integrations & Resiliency
- Worker loop with signal handling (`SIGTERM`, `SIGINT`), backoff retry, retry failed job and purge failed jobs.
- Added SMTP mailer with TLS and AUTH LOGIN.
- Added SendMailJob and DispatchWebhookJob queue jobs.
- Enhanced OAuthProvider with PKCE and real HTTP token/user fetch.
- Enhanced GraphQLController with query complexity limits and introspection.
- Synchronized translation catalogs across `lang/en/`, `lang/tr/`, and `lang/de/`.
