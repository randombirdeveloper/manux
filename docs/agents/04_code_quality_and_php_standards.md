# 04. Code Quality, PHP 8.3+ Standards, SRP, File Size, & Path/FileLoader Abstractions

All PHP source files in Manux must adhere to strict type safety, structural modularity, and platform abstraction rules enforced by PHPStan Level 8, PHP-CS-Fixer, and PHPUnit architecture tests.

---

## 1. Strict Types & PHPStan Level 8

1. **`declare(strict_types=1);` Is Mandatory**:
   - Every first-party PHP file in `app/`, `framework/`, `config/`, `routes/`, `database/`, `bin/`, `scripts/`, and `tests/` must begin with:
     ```php
     <?php

     declare(strict_types=1);
     ```
   - Enforced by: `tests/Architecture/StrictTypesCoverageTest.php` and `tests/Architecture/ProductDependencyBoundaryTest.php`.
2. **PHPStan Level 8 Zero-Error Standard**:
   - Every property, method parameter, and return type must have an explicit PHP 8.3+ type declaration (`int`, `string`, `bool`, `array`, `?User`, `int|string`, `void`, `never`, etc.).
   - Avoid untyped `mixed` unless interacting with dynamic container/serialization boundaries, and always narrow `mixed` types using `is_array()`, `is_string()`, `is_int()`, or `instanceof` before usage.
   - Verify with: `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` (or `make phpstan`).
   - Remember Invariant 2: **Do not use PHPDoc comments (`/** @var ... */`)** to appease PHPStan! Because all comment tokens (`/** */`, `//`) are forbidden by `NoFirstPartyCommentsTest`, you must satisfy PHPStan Level 8 using native PHP 8.3+ type hints, `assert()`, `instanceof` checks, type-guard conditions (`is_string()`, `is_array()`), and well-typed helper methods.

---

## 2. Single Responsibility Principle (SRP) & 300-Line File Limit

1. **At Most One Named Type Per PHP File**:
   - Every production PHP file may declare at most **one** `class`, `interface`, `trait`, or `enum`.
   - Never place helper classes, DTOs, or exceptions inside the same file as another class.
   - Enforced by: `tests/Architecture/LayerDependencyAndExceptionPolicyTest::testProductionPhpFilesDeclareAtMostOneNamedType`.
2. **Maximum 300 Lines Per File (`FileSizeLimitTest`)**:
   - No first-party source file may exceed **300 lines**.
   - If a class grows toward 250–300 lines, decompose it immediately into focused collaborator services, strategy classes, presenter classes, hydrators, or query builders.
   - Enforced by: `tests/Architecture/FileSizeLimitTest.php`.
3. **No Magic `__get` or `__set` on Entities (`EntityMagicMethodPolicyTest`)**:
   - Domain Entities must declare explicit typed properties or explicit getter/domain behavior methods. Using `__get()` or `__set()` magic methods on entities is forbidden.
   - Enforced by: `tests/Architecture/EntityMagicMethodPolicyTest.php`.

---

## 3. File Loading (`FileLoader`) & Filesystem Path (`Path`) Abstractions

### 3.1 Zero Direct `require` / `include` Statements (`NoRequireStatementTest`)
- **Rule**: Direct usage of `require`, `require_once`, `include`, or `include_once` in `app/`, `themes/`, `config/`, `routes/`, or `tests/` is **strictly forbidden**.
- **How to Load Files**:
  1. Register the canonical file alias in `config/files.php` (if not already present).
  2. Load the file using `App\Core\FileLoader`:
     ```php
     use App\Core\FileLoader;

     $data = FileLoader::load('config.sidebar.content_and_members');
     ```
- **Enforced by**: `tests/Architecture/NoRequireStatementTest.php`.

### 3.2 Zero Hardcoded Paths or `dirname()` Traversals (`NoHardcodedPathsTest`)
- **Rule**: Never construct filesystem paths using `dirname(__DIR__, ...)`, `__DIR__ . '/../../...'`, or hardcoded directory strings inside `app/` or `config/`.
- **How to Resolve Paths**:
  Always use `App\Core\Path` helper methods:
  - `Path::base(string $subpath = ''): string` — Repository root directory
  - `Path::app(string $subpath = ''): string` — `app/` directory
  - `Path::config(string $subpath = ''): string` — `config/` directory
  - `Path::storage(string $subpath = ''): string` — `storage/` directory
  - `Path::public(string $subpath = ''): string` — `public/` directory
  - `Path::themes(string $subpath = ''): string` — `themes/` directory
  - `Path::resources(string $subpath = ''): string` — `resources/` directory
  - `Path::database(string $subpath = ''): string` — `database/` directory
  - `Path::lang(string $subpath = ''): string` — `lang/` directory
- **Enforced by**: `tests/Architecture/NoHardcodedPathsTest.php`.

---

## 4. Dependency Injection vs. Service Locator Budget

- **Constructor Injection by Default**:
  - All Controllers, CQRS Handlers, Application Services, Event Subscribers, and Infrastructure Adapters must receive their dependencies via explicit `public function __construct(...)` constructor promotion.
  - Never construct fallback infrastructure services inline inside a controller constructor (`new SomeService()` inside `__construct` is forbidden by `ProductionAdapterPolicyTest::testControllersDoNotConstructFallbackServices` and `AdminControllerBoundaryTest`).
- **Strict Service Locator Budget (`ServiceLocatorBudgetTest`)**:
  - Calling `app()` or `Container::getInstance()` inside `Domain` layers is **strictly zero-tolerance** (`testDomainLayersHaveZeroServiceLocatorCalls`).
  - Across the entire application, total Service Locator calls are capped by a strict ceiling (`testTotalServiceLocatorCallsWithinBudget`). Never add new `app(...)` calls in classes that can use constructor injection.

---

## 5. Exception Policy & Zero Silent Catch Blocks (`SilentCatchPolicyTest`)

- **Rule**: Empty `catch (\Throwable $e) {}` blocks or catch blocks that swallow exceptions without logging, rethrowing, or returning a meaningful domain/fallback state are **strictly forbidden**.
- **Compliant Error Handling Patterns**:
  1. **Domain / Application Validation**: Throw typed exceptions (e.g., `ValidationException`, `DomainException`, `ResourceNotFoundException`, `UnauthorizedException`, `PluginCapabilityException`) carrying localized i18n message keys (`$this->translator->trans('errors.not_found')`).
  2. **Infrastructure / External Adapter Resilience**: Catch specific exceptions (`\PDOException`, `\RuntimeException`, `\Throwable`), record structured context via `LoggerInterface::error()` or `AuditLogger`, and either rethrow a domain-specific exception or return a well-defined typed fallback DTO/status enum.
- **Enforced by**: `tests/Architecture/SilentCatchPolicyTest.php` and `tests/Architecture/LayerDependencyAndExceptionPolicyTest.php`.

---

## 6. Canonical Naming Conventions Matrix

| Artifact Type | Case Convention | Examples |
| :--- | :--- | :--- |
| **Classes, Interfaces, Traits, Enums** | `PascalCase` | `ThreadRepositoryInterface`, `CreateThreadHandler`, `UserStatus` |
| **Interfaces** | Suffix with `Interface` (or `*PortInterface`) | `FeedQueryPortInterface`, `CacheInterface`, `ThreadRepositoryInterface` |
| **CQRS Commands & Queries** | `<Verb><Noun>Command` / `<Verb><Noun>Query` | `CreateThreadCommand`, `GetThreadDetailQuery` |
| **CQRS Handlers** | `<CommandOrQueryName>Handler` | `CreateThreadHandler`, `GetThreadDetailHandler` |
| **BackedEnum Cases** | `UPPER_SNAKE_CASE` (or `PascalCase` per module convention) | `UserStatus::BANNED`, `OutboxStatus::DEAD_LETTER`, `HttpMethod::DELETE` |
| **Methods & Functions (Class)** | `camelCase` | `getUserById()`, `calculateScore()`, `isExtensionActive()` |
| **Global Helper Functions** | `snake_case` | `route_path()`, `plugin_active()`, `confirmation_dataset()` |
| **Variables & Properties** | `camelCase` (DTO/Entity DB-mapped fields may use `snake_case` where established) | `$activeStatus`, `$threadRepository`, `$currentLocale` |
| **Database Tables & Columns** | `snake_case` | `thread_subscriptions`, `conversation_messages`, `created_at` |
| **Route Names** | `snake_case` with dot hierarchy | `forum.threads.show`, `admin.categories.delete`, `api.v1.threads.index` |
| **i18n Translation Keys** | `snake_case` with dot hierarchy (`<domain>.<section>.<key>`) | `validation.required`, `admin.categories.created_success`, `errors.forbidden` |
| **Twig Templates** | `snake_case.twig` | `themes/default/admin/categories/partials/form.twig` |
| **Frontend CSS Classes** | `kebab-case` (BEM / utility token driven) | `.thread-card`, `.admin-sidebar__item`, `.is-active` |
