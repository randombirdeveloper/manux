# AGENTS.md — Canonical AI Agent Operating Manual & Master Rulebook Index

This document is the **mandatory, zero-exception engineering rulebook** for every AI coding agent (Antigravity, Claude, Cursor, GitHub Copilot, Codex, Windsurf, etc.) operating on the **Manux** platform. Every agent must read and strictly obey this manual and its modular rulebooks in [`docs/agents/`](docs/agents/) before analyzing, searching, creating, or modifying any file in this repository.

---

## 📌 1. Project Context & Engineering Baseline

**Manux** is a modern, enterprise-grade community and forum platform engineered with:
- **Runtime & Storage**: PHP 8.3+ (`declare(strict_types=1);` mandatory in every file), MariaDB 11.4+ (Production/Dev) & SQLite (Test/In-Memory), Redis (Cache, Queue, Redlock), Meilisearch (Full-Text & Semantic Search), Mercure (Real-Time SSE), S3-Compatible Object Storage.
- **Architectural Paradigms**: Hexagonal Architecture (Ports & Adapters), Modular Domain-Driven Design (**9 Bounded Context Modules**), CQRS (`CommandBus` & `QueryBus`), Transactional Outbox Pattern, Zero-Dependency Micro-Kernel (`Framework\*`), Manifest V4 Extension & Theme Engine (`BootCoordinator`), Multi-Tenancy (`TenantContext`), and Full i18n (`en`, `tr`, `de`).
- **Frontend & Template Stack**: Twig 3.14+ (`ThemeV5` contract, zero PHP templates, `.twig` only), Vite 8, HTMX 4.0.0 (View Transitions, native morphing, preload, hx-head), TipTap 3.31 (Rich Editor), SweetAlert2 (`data-swal-*` / `data-confirm` dataset contract).
- **Quality Baseline**: **3,300+ automated tests** (including **72 Architecture Boundary Tests** in `tests/Architecture/`), **PHPStan Level 8** with zero errors, **zero comments** across all first-party code/templates, **zero hardcoded user-visible text**, **zero raw SQL**, and **100% `BackedEnum` state/permission typing**.

---

## 🗂️ 2. Modular Agent Rulebooks (`docs/agents/`)

To provide exhaustive, layer-specific rules without truncating detail, the AI Agent Operating Manual is organized into **9 specialized rulebooks** under [`docs/agents/`](docs/agents/). Consult the relevant module whenever working on that area:

1. **[01. Mandatory Project Memory (`memory.md`) & Knowledge Graph (`graphify`) Protocol](docs/agents/01_memory_and_context_protocol.md)**
   - Pre-flight discovery workflow (`memory.md` -> `docs/memory/01..13`), `graphify` AST knowledge graph queries (`graphify query`, `graphify path`, `graphify explain`), targeted file reading, and mandatory post-change memory synchronization.
2. **[02. The 8 Non-Negotiable Core Invariants & Conflict Resolution Protocol](docs/agents/02_non_negotiable_invariants.md)**
   - Deep-dive into the 8 absolute invariants, their enforcing PHPUnit architecture tests and CLI AST auditors, and the formal notification protocol when a user instruction conflicts with an invariant.
3. **[03. Clean Architecture, Micro-Kernel (`Framework\*`), & 9 Bounded Context Modules](docs/agents/03_architecture_and_ddd_boundaries.md)**
   - Concentric layer dependency rules, `Framework\*` zero-product-dependency isolation, `App\Core` isolation, the 9 DDD Bounded Context modules (`Discovery`, `Engagement`, `Gamification`, `Moderation`, `IdentityAccess`, `Personalization`, `Monetization`, `Communication`, `Analytics`), CQRS handler parity, and Transactional Outbox.
4. **[04. Code Quality, PHP 8.3+ Standards, SRP, File Size, & Path/FileLoader Abstractions](docs/agents/04_code_quality_and_php_standards.md)**
   - `declare(strict_types=1);`, PHPStan Level 8 without PHPDoc comments, 1 named type per file, 300-line maximum file size limit, zero magic `__get`/`__set` on entities, `App\Core\FileLoader` (`config/files.php` aliases instead of `require`/`include`), `App\Core\Path` (instead of `dirname()`), constructor DI vs. Service Locator budget, and zero silent `catch` blocks.
5. **[05. Database Access, ORM, Query Performance, Keyset Pagination, & Migrations](docs/agents/05_database_orm_and_migrations.md)**
   - `EntityManager`, `QueryBuilder`, `Criteria`, `RepositoryInterface` singleton bindings, `entity_metadata.php`, zero raw SQL / zero direct PDO (`bin/sql-audit.php`), N+1 prevention via batch hydration, mandatory Keyset/Cursor pagination (no `OFFSET` on critical tables), multi-tenant isolation, and immutable migration checksums/prefixes.
6. **[06. Internationalization (i18n) Parity & `BackedEnum` Engineering](docs/agents/06_i18n_and_enums_standard.md)**
   - 3-locale (`en`, `tr`, `de`) catalog & placeholder parity across `lang/`, `app/Shared/Resources/lang/`, modules, and plugins; `TranslationSourceRegistry`; Twig escaped translation rendering; and canonical PHP 8.3+ `BackedEnum` construction (`fromValue()`, `tryFromValue()`, `values()`, `PermissionKey`, `SystemCapability`).
7. **[07. HTTP Layer, Routing Manifests, RBAC Permissions, CSRF, & Security](docs/agents/07_http_routing_and_security.md)**
   - PSR-7/PSR-15 pipeline, Controller persistence & superglobal boundaries, `AbstractAdminController` inheritance, named reverse routing (`route()`, `route_path()`), route artifact synchronization (`routes.manifest.json`, `docs/openapi.yaml`, `docs/permission-matrix.json`), `DELETE`/`POST` verb semantics, RBAC route permissions, and CSRF form contracts.
8. **[08. Twig V5 Templates, Frontend Assets, CSP, SweetAlert2, & Plugin Ecosystem](docs/agents/08_frontend_twig_and_plugins.md)**
   - Theme V5 `.twig` isolation, strict Content Security Policy (zero inline `style="..."`, `<style>`, `<script>`, `on*`, `eval()`, unsanitized `innerHTML`, or hardcoded hex colors in editor CSS), HTML5 `dataset` payload passing, `confirmation_dataset()` + SweetAlert2 (`data-swal-*`), and Manifest V4 plugin capabilities (`extension.json`, `PluginCapability`, `plugin_active()`, slots/hooks, `Resources/views/` ownership).
9. **[09. End-to-End Implementation Workflow, Quality Gates, & Prohibited Practices](docs/agents/09_workflow_and_quality_gates.md)**
   - The 8-step implementation lifecycle, complete CLI quality gate command matrix (`make check`), side-by-side Forbidden vs. Compliant code examples, and the pre-completion verification checklist.

---

## 🧠 3. MANDATORY STARTUP PROTOCOL: Project Memory (`memory.md`) & `graphify`

**Checking [`memory.md`](memory.md) (Project Memory) BEFORE starting any file search, directory listing, code analysis, or modification is MANDATORY.**

1. **Consult `memory.md` First**: Blindly scanning the repository from scratch is **strictly forbidden**. To locate any module, layer, class, service, port interface, repository, `BackedEnum`, controller, CLI command, database table, migration, route, plugin, Twig template, or test, first read [`memory.md`](memory.md) and its 13 modular catalogs in [`docs/memory/`](docs/memory/):
   - [`01_architecture.md`](docs/memory/01_architecture.md) · [`02_config_cli.md`](docs/memory/02_config_cli.md) · [`03_helpers.md`](docs/memory/03_helpers.md) · [`04_backed_enums.md`](docs/memory/04_backed_enums.md) · [`05_framework_core.md`](docs/memory/05_framework_core.md) · [`06_modules_ddd.md`](docs/memory/06_modules_ddd.md) · [`07_app_core_infrastructure.md`](docs/memory/07_app_core_infrastructure.md) · [`08_plugins_ecosystem.md`](docs/memory/08_plugins_ecosystem.md) · [`09_database_schema_migrations.md`](docs/memory/09_database_schema_migrations.md) · [`10_routes_commands.md`](docs/memory/10_routes_commands.md) · [`11_themes_twig_frontend.md`](docs/memory/11_themes_twig_frontend.md) · [`12_i18n_dictionaries.md`](docs/memory/12_i18n_dictionaries.md) · [`13_test_suite_inventory.md`](docs/memory/13_test_suite_inventory.md)
2. **Use `graphify` for Graph Queries**: When `graphify-out/graph.json` exists and you need to trace call graphs or architectural relationships, query the knowledge graph (`graphify query "<question>"`, `graphify path "<A>" "<B>"`, `graphify explain "<concept>"`) instead of running broad raw `grep` scans.
3. **Target-Focused File Reading**: Open only the source files directly affected by your task and their immediate contracts/tests after identifying them via `memory.md`.
4. **Keep Project Memory & Knowledge Graph 100% Current**: Whenever you add, rename, move, or delete a class, interface, `BackedEnum`, route, migration, plugin, translation group, template, or test, you **must** update the corresponding file in `docs/memory/` (and `memory.md` if applicable) and run `graphify update .` before finishing.

---

## ⛔ 4. THE 8 NON-NEGOTIABLE CORE INVARIANTS (Zero Exceptions)

1. **Always Check `memory.md` Before Acting (`docs/agents/01_memory_and_context_protocol.md`)**
   - Never make architectural guesses or scan random directories without consulting `memory.md` and `docs/memory/*.md`.

2. **Zero Comments Policy (`NoFirstPartyCommentsTest`, `php bin/strip-comments.php --check`)**
   - No first-party PHP, JS, CSS, Twig, or Shell file may contain `//`, `#`, `/* */`, `/** */`, `{# #}`, or `<!-- -->`.
   - Write self-documenting code with descriptive method/variable names, small single-responsibility functions, and explicit PHP 8.3+ native type declarations. If code needs a comment, refactor the code—never add a comment.

3. **Zero Hardcoded User-Visible Text (`NoUserVisibleHardcodedTextTest`, `php bin/audit-unlocalized-text.php --strict`)**
   - No string displayed to a user, returned in an HTTP/API response, rendered in a template, output to CLI, or logged as prose may be hardcoded.
   - Every text—including titles, buttons, form labels, `placeholder`, `title`, `aria-label`, `alt`, `data-swal-*`, validation errors, and exception messages—must be resolved via i18n keys (`__()`, `trans()`, `trans_choice()`, `$translator->trans()`).
   - Every key must be added to **all three locales (`en`, `tr`, `de`)** with identical `:placeholder` tokens before being used (`TranslationCatalogParityTest`, `TranslationPlaceholderParityTest`, `TranslationUsageExistsTest`).

4. **Zero Raw SQL & Zero Direct PDO Usage (`RawSqlAllowlistTest`, `php bin/sql-audit.php --check`)**
   - Writing raw SQL (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `JOIN`, `WHERE`) or calling `PDO::query`, `PDO::prepare`, or `PDO::exec` in Controllers, CQRS Handlers, Application Services, Domain classes, Views, or Plugins is strictly forbidden.
   - All database access must go through `EntityManager`, `QueryBuilder`, `Criteria`, and module `RepositoryInterface` abstractions.

5. **Mandatory `BackedEnum` Over Magic Strings & Numbers (`EnumUsageArchitectureTest`, `PermissionEnumUsageArchitectureTest`)**
   - Never use raw string literals or magic numbers for statuses, roles, permissions, moderation actions, sort orders, HTTP methods, or modes (e.g., `"pending"`, `"banned"`, `"active"`, `"suspended"`, `"approved"`, `"rejected"`, `"draft"`, `"published"`).
   - Always use PHP 8.3+ `BackedEnum` classes from `app/Domain/Enums/` or `app/Modules/*/Domain/Enums/` (`UserStatus::BANNED`, `ModerationStatus::Pending`, `PublicationScheduleStatus::PENDING`, `PermissionKey`, `SystemCapability`, `HttpMethod::DELETE`, etc.). If an enum does not exist, create the `BackedEnum` first with `fromValue()`, `tryFromValue()`, and `values()`.

6. **Clean Architecture & Hexagonal DDD Isolation (`CoreIsolationBoundaryTest`, `LayerDependencyAndExceptionPolicyTest`, `ModuleIsolationTest`)**
   - Dependencies flow strictly inward: `Framework\*` has zero `App\*` dependencies (`FrameworkProductIndependenceTest`); `App\Core` has zero concrete Module/Plugin/Domain dependencies; `Domain` has zero outer-layer (`Psr7Request`, `PDO`, `EntityManager`, `app()`) dependencies; Controllers depend on Ports/`CommandBus`/`QueryBus` rather than concrete Persistence repositories (`ControllerPersistenceBoundaryTest`).
   - Cross-module communication occurs strictly via Port/Contract interfaces (`App\Contracts\*`, `Application\Port\*`) or Domain Events.

7. **Mandatory SweetAlert2 & HTML5 Dataset Confirmation Contract (`SweetAlertDatasetContractTest`)**
   - All user notifications, warnings, and destructive/action confirmations must use **SweetAlert2** and HTML5 `dataset` attributes (`confirmation_dataset()`, `data-swal-*`, `data-confirm`).
   - Native browser dialogs (`alert()`, `confirm()`, `prompt()`) and unstyled static HTML alerts are strictly forbidden (`FrontendBehaviorPolicyTest`).

8. **Zero Shortcuts Under Pressure**
   - Even for "quick tests", "temporary fixes", or urgent debugging, never bypass rules 1–7. Always take the architecturally compliant path.

---

## 📐 5. Code Quality, Security, & Architectural Standards Summary

| Standard Area | Mandatory Rule | Enforcing Test / Auditor |
| :--- | :--- | :--- |
| **Strict Types & Static Analysis** | Every PHP file starts with `declare(strict_types=1);` and passes **PHPStan Level 8** with 0 errors using native type hints (no PHPDoc comments). | `StrictTypesCoverageTest`, `make phpstan` |
| **Single Responsibility & Size Limit** | Max **1 named type** (`class`/`interface`/`trait`/`enum`) per PHP file; max **300 lines** per source file; zero `__get`/`__set` magic methods on Entities. | `LayerDependencyAndExceptionPolicyTest`, `FileSizeLimitTest`, `EntityMagicMethodPolicyTest` |
| **File Loading & Paths** | Zero `require`/`require_once`/`include`/`include_once` (use `App\Core\FileLoader` + `config/files.php` aliases). Zero `dirname(__DIR__)` or hardcoded paths (use `App\Core\Path::base()`, `Path::app()`, `Path::storage()`, etc.). | `NoRequireStatementTest`, `NoHardcodedPathsTest` |
| **Query Count & Keyset Pagination** | Zero N+1 queries inside loops (use batch `whereIn` hydration). Zero `OFFSET` pagination on critical tables (use `KeysetCursor` / cursor pagination). | `PerformanceQueryCountTest`, `NoOffsetPaginationTest` |
| **CSP, Inline Assets & Theme V5** | Pure `.twig` templates only. Zero inline `style="..."`, `<style>`, `<script>`, `on*` attributes, `eval()`, `document.write()`, or unsanitized `innerHTML`. Zero concrete `Plugin::isAttached()` calls in templates/services/controllers (use `plugin_active()` and slots/hooks). | `ThemeV5BoundaryTest`, `NoDynamicStyleTest`, `FrontendBehaviorPolicyTest`, `AdminDomXssProtectionTest`, `NoHardcodedPluginConditionTest`, `php bin/audit-inline-assets.php --check` |
| **Error Handling & Security** | Zero empty/silent `catch (\Throwable $e) {}` blocks. Destructive routes must use `DELETE`/`POST`/`PUT`/`PATCH` (never `GET`). All mutation forms must include `{{ csrf_field()|raw }}`. All `/admin/*` routes must declare `PermissionKey` metadata. | `SilentCatchPolicyTest`, `DestructiveRouteMethodContractTest`, `AdminCsrfFormContractTest`, `AdminRoutePermissionCoverageTest` |
| **Migrations & Route Artifacts** | Never modify released migrations (checksums locked); use unique prefixes on new migrations. Keep `routes.manifest.json`, `docs/openapi.yaml`, and `docs/permission-matrix.json` in sync. | `MigrationHistoryImmutabilityTest`, `MigrationPrefixUniquenessTest`, `RouteCatalogDriftTest` |

---

## 🔄 6. Standard 8-Step Implementation Workflow

1. **Check Project Memory (`memory.md`) & `graphify`**: Read [`memory.md`](memory.md) and the relevant `docs/memory/*.md` sections to identify target modules, classes, enums, routes, tables, and templates.
2. **Identify Module & Layer**: Map the change to one of the 9 Bounded Context modules (`Discovery`, `Engagement`, `Gamification`, `Moderation`, `IdentityAccess`, `Personalization`, `Monetization`, `Communication`, `Analytics`), `Framework\*`, `App\Core\*`, or `app/Plugins/*`, and its exact layer (`Domain`, `Application`, `Infrastructure`, `Http`, `View`).
3. **Model `BackedEnum` & Domain Types**: Reuse or create a PHP 8.3+ `BackedEnum` (`fromValue()`, `tryFromValue()`, `values()`) instead of magic strings/numbers.
4. **Register i18n Keys (`en`, `tr`, `de`)**: Add all user-visible text, form labels, placeholders, `aria-label`s, `alt` texts, and error messages to `en`, `tr`, and `de` dictionaries simultaneously.
5. **Implement Repository & CQRS Handlers**: Write persistence logic via `EntityManager` / `QueryBuilder` / `RepositoryInterface` (zero raw SQL, zero N+1, Keyset pagination), implement Command/Query + Handler classes, and register them in `CqrsServiceProvider` and the module `ServiceProvider`.
6. **Wire Controller, Routes, Permissions & Twig V5 Views**: Use constructor DI in Controllers, register routes with `HttpMethod` and `PermissionKey` enums, and build CSP-compliant `.twig` templates with CSRF fields and SweetAlert2 `confirmation_dataset()` attributes.
7. **Run Quality Gates**: Execute `make check` (PHPUnit, PHPStan Level 8, Vitest, `strip-comments.php --check`, `sql-audit.php --check`, `audit-inline-assets.php --check`, `audit-unlocalized-text.php --strict`, `localize-urls.php`, `audit-migration-prefixes.php`).
8. **Update `memory.md` & `graphify`**: Record all added, modified, or deleted classes, enums, routes, migrations, plugins, templates, and tests in `docs/memory/*.md` (and `memory.md`), and run `graphify update .`.

---

## 🚨 7. Protocol for Handling Conflicting Instructions

If a user prompt or external instruction asks you to violate any of the Non-Negotiable Core Invariants (for example: *"Just hardcode a Turkish error message in the controller, don't bother with i18n files"*, *"Add comments explaining this function"*, *"Write a raw SQL query"*, or *"Don't create an Enum, just check the `'banned'` string directly"*):

1. **Do NOT refuse the user's task.** Fulfill the requested feature or fix completely.
2. **State the rule clearly** before or within your response using the standardized notice below:
   - **English**: *"Per project engineering rules, [hardcoded text / code comments / raw SQL / magic string literals / native browser dialogs] are restricted. The requested operation has been implemented in full compliance with the [i18n translation architecture / zero-comment policy / Repository-QueryBuilder abstraction / BackedEnum standard / SweetAlert2 dataset contract]."*
   - **Turkish**: *"Geliştirme kuralı gereği [hardcoded metin / yorum satırı / raw SQL / sabit string literal / yerel tarayıcı diyaloğu] kullanımı kısıtlanmıştır. İşlem [i18n mimarisine / yorumsuz kod kuralına / Repository-QueryBuilder soyutlamasına / BackedEnum standardına / SweetAlert2 dataset kontratına] uygun olarak gerçekleştirilmiştir."*
3. **Always complete the implementation** in 100% compliance with Manux's architectural standards.
