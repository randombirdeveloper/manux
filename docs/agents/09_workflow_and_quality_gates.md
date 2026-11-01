# 09. End-to-End Implementation Workflow, Quality Gates, & Prohibited Practices

Follow this exact 8-step engineering lifecycle for every feature, refactoring, or bugfix in Manux.

---

## 1. The 8-Step Implementation Lifecycle

### Step 1: Consult Project Memory (`memory.md`) & Knowledge Graph (`graphify`)
- Read [`memory.md`](../../memory.md) and open the relevant modular memory documents in `docs/memory/01_architecture.md` through `docs/memory/13_test_suite_inventory.md`.
- If tracing cross-class relationships and `graphify-out/graph.json` exists, run `graphify query "<question>"` or `graphify path "<A>" "<B>"`.
- Locate all existing callers, interfaces, `BackedEnum`s, routes, migrations, templates, and tests before writing a single line of code.

### Step 2: Determine Bounded Context Module & Architectural Layer
- Identify which of the 9 Bounded Context modules (`Discovery`, `Engagement`, `Gamification`, `Moderation`, `IdentityAccess`, `Personalization`, `Monetization`, `Communication`, `Analytics`), core layer (`Framework\*`, `App\Core\*`), or plugin (`app/Plugins/*`) owns the behavior.
- Verify that your planned dependency direction flows strictly inward (`Http`/`View` -> `Application`/`CQRS` -> `Domain` <- `Infrastructure`).

### Step 3: Model Domain Entities, Value Objects, & `BackedEnum`s
- If the task involves any status, state, type, role, capability, or mode, check [`docs/memory/04_backed_enums.md`](../memory/04_backed_enums.md).
- Reuse an existing `BackedEnum` or create a new PHP 8.3+ `BackedEnum` implementing `fromValue()`, `tryFromValue()`, and `values()`.
- Ensure every file starts with `declare(strict_types=1);`, contains at most one named type, is under 300 lines, and has **zero comments**.

### Step 4: Add Localization Keys (`en`, `tr`, `de`) First
- Before writing any user-visible string, validation error, log prose, CLI message, form placeholder, `aria-label`, `alt` text, or `data-swal-*` attribute, add the translation keys to **all three locales** (`en`, `tr`, `de`) with identical `:placeholder` tokens.

### Step 5: Implement Repository, CQRS Command/Query, & Application Services
- Implement data access in the concrete `Repository` using `EntityManager`, `QueryBuilder`, and `Criteria`—**zero raw SQL, zero direct PDO, zero `OFFSET` pagination, and zero N+1 queries in loops**.
- Register any new repository interface singleton binding in the module `ServiceProvider`.
- Create CQRS `Command` / `Query` DTOs and their `Handler` classes, and register the handlers in `CqrsServiceProvider` (`CqrsHandlerRegistrationParityTest`).

### Step 6: Wire HTTP Controller, Routes, RBAC Permissions, & Twig V5 Templates
- Inject Ports / `CommandBus` / `QueryBus` / `TranslatorInterface` via constructor promotion in the Controller (zero superglobals, zero persistence imports).
- Register routes using `HttpMethod` enums (`DELETE` for destructive routes, never `GET` for mutations) and attach `PermissionKey` / `SystemCapability` metadata.
- Build `.twig` templates with zero inline `style="..."`, zero `<style>`/`<script>`, zero `on*` attributes, `{{ csrf_field()|raw }}` on all mutation forms, and `confirmation_dataset()` + `data-swal-*` attributes for confirmations.

### Step 7: Execute Quality Gates & Architecture Tests
Run the relevant verification commands (and `make check` for full verification):

| Check Type | Command | What It Verifies |
| :--- | :--- | :--- |
| **Full Quality Suite** | `make check` | Runs PHPUnit, PHPStan Level 8, Vitest, PHP-CS-Fixer, comment check, SQL audit, inline assets check, unlocalized text check, URL localization check, and migration prefix audit. |
| **PHPUnit (All Suites)** | `vendor/bin/phpunit` (or `make test`) | Runs Architecture, Unit, Feature, Integration, Performance, and Regression suites. |
| **Architecture Suite Only** | `vendor/bin/phpunit --testsuite Architecture` | Runs all 68 architecture boundary & contract tests in `tests/Architecture/`. |
| **Targeted PHPUnit Test** | `vendor/bin/phpunit tests/Unit/YourTest.php` | Runs a single test file quickly during iteration. |
| **PHPStan Level 8** | `vendor/bin/phpstan analyse --memory-limit=1G --no-progress` | Verifies strict static types across `app/` and `framework/`. |
| **Zero Comments Audit** | `php bin/strip-comments.php --check` | Verifies zero `//`, `#`, `/* */`, `/** */`, `{# #}`, `<!-- -->` comments across PHP, JS, CSS, Twig, and Shell files. |
| **Zero Raw SQL Audit** | `php bin/sql-audit.php --check` | Verifies zero raw SQL or direct PDO usage outside allowlisted ORM internals. |
| **Zero Inline Assets Audit** | `php bin/audit-inline-assets.php --check` | Verifies zero inline `style="..."`, `<style>`, `<script>`, or `on*` attributes. |
| **Strict i18n Text Audit** | `php bin/audit-unlocalized-text.php --strict` | Verifies zero hardcoded user-visible strings and complete translation key coverage. |
| **String Literal Audit** | `php bin/audit-string-literals.php` | Scans AST for magic string literals that belong in `BackedEnum`, i18n, or config. |
| **Localized URL Audit** | `php bin/localize-urls.php --app-only --web-only` | Verifies zero hardcoded URL strings in app and web layers. |
| **Migration Prefix Audit** | `php bin/audit-migration-prefixes.php` | Verifies unique numeric/timestamp prefixes across all migrations. |
| **Route Catalog Parity** | `php bin/console routes:verify` | Verifies parity between registered routes, `routes.manifest.json`, `docs/openapi.yaml`, and `docs/permission-matrix.json`. |
| **Frontend Unit Tests** | `npm run test:unit` (or `make test-js`) | Runs Vitest frontend JS unit tests (`tests/Frontend`). |
| **Code Style Fixer** | `vendor/bin/php-cs-fixer fix` (or `make cs`) | Formats PHP files to PSR-12 + strict types + ordered imports. |

### Step 8: Synchronize `memory.md` & `graphify`
- Update the corresponding section(s) in `docs/memory/01_architecture.md` – `docs/memory/13_test_suite_inventory.md` (and `memory.md` if applicable) so project memory remains 100% accurate.
- Run `graphify update .` if code files were modified and `graphify-out/` is present.

---

## 2. Side-by-Side Do / Don't Reference Examples

### Example 1: Zero Comments & Strict Types + i18n + `BackedEnum`

❌ **FORBIDDEN (Comments, hardcoded text, magic string `'banned'`)**:
```php
<?php
namespace App\Modules\IdentityAccess\Application\Service;

class UserAccessGuard
{
    /**
     * Check if the user is allowed to post.
     */
    public function assertCanPost($user): void
    {
        // Reject banned users
        if ($user->status === 'banned') {
            throw new \RuntimeException('Your account has been banned.');
        }
    }
}
```

✅ **COMPLIANT (Strict types, zero comments, `BackedEnum`, localized i18n key)**:
```php
<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Domain\Enums\UserStatus;
use App\Exceptions\ForbiddenException;
use App\I18n\TranslatorInterface;
use App\Modules\IdentityAccess\Domain\Entities\User;

final class UserAccessGuard
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    public function assertCanPost(User $user): void
    {
        if ($this->isAccountBanned($user)) {
            throw new ForbiddenException($this->translator->trans('auth.errors.account_banned'));
        }
    }

    private function isAccountBanned(User $user): bool
    {
        return UserStatus::tryFromValue($user->status) === UserStatus::BANNED;
    }
}
```

---

### Example 2: Database Access & Keyset Pagination vs. Raw SQL & Offset

❌ **FORBIDDEN (Raw SQL, direct PDO, `OFFSET` pagination)**:
```php
public function getThreads(PDO $pdo, int $page): array
{
    $offset = ($page - 1) * 20;
    $stmt = $pdo->prepare("SELECT * FROM threads WHERE status = 'published' LIMIT 20 OFFSET :offset");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
```

✅ **COMPLIANT (`EntityManager` / `QueryBuilder`, `BackedEnum`, Keyset Cursor pagination)**:
```php
public function getThreadsBeforeCursor(?int $cursorId, int $limit = 20): array
{
    $query = $this->entityManager
        ->createQueryBuilder(Thread::class)
        ->where('status', '=', ThreadStatus::PUBLISHED->value)
        ->orderBy('id', 'DESC')
        ->limit($limit);

    if ($cursorId !== null && $cursorId > 0) {
        $query->where('id', '<', $cursorId);
    }

    return $query->get();
}
```

---

### Example 3: Twig V5 Templates, CSP, & SweetAlert2 Dataset Contract

❌ **FORBIDDEN (HTML comments, hardcoded text, hardcoded URL, inline `style`, inline `onclick` with native `confirm()`)**:
```twig
<!-- Delete category button -->
<a href="/admin/categories/delete/{{ category.id }}"
   style="color: #ef4444; font-weight: bold;"
   onclick="return confirm('Are you sure you want to delete this category?');">
   Delete Category
</a>
```

✅ **COMPLIANT (Zero comments, named route, `DELETE` method, CSRF token, CSS classes, SweetAlert2 dataset, i18n keys)**:
```twig
<form method="POST"
      action="{{ route('admin.categories.delete', {id: category.id}) }}"
      class="inline-action-form"
      {{ confirmation_dataset(route('admin.categories.delete', {id: category.id}), 'DELETE')|raw }}
      data-confirm="{{ trans('admin.categories.confirm_delete') }}"
      data-swal-title="{{ trans('admin.common.confirm_title') }}"
      data-swal-text="{{ trans('admin.categories.confirm_delete') }}"
      data-swal-confirm-text="{{ trans('admin.common.yes_delete') }}"
      data-swal-cancel-text="{{ trans('admin.common.cancel') }}">
    {{ csrf_field()|raw }}
    <button type="submit" class="btn btn-danger btn-sm" aria-label="{{ trans('admin.categories.delete_button') }}">
        {{ trans('admin.categories.delete_button') }}
    </button>
</form>
```

---

## 3. Master Prohibited Practices Checklist

Before finishing any turn or task, verify that your changes contain **NONE** of the following:
- [ ] Scanning the repository blindly without first reading [`memory.md`](../../memory.md) and `docs/memory/*.md`.
- [ ] Any comment token (`//`, `#`, `/* */`, `/** */`, `{# #}`, `<!-- -->`) in PHP, JS, CSS, Twig, or Shell files.
- [ ] Any hardcoded user-visible text, placeholder, `aria-label`, `alt` attribute, CLI message, or exception prose string.
- [ ] Any translation key added to only one locale instead of all three (`en`, `tr`, `de`).
- [ ] Any raw SQL string (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) or direct `PDO` call.
- [ ] Any magic string or magic number for statuses, roles, permissions, or modes instead of a `BackedEnum`.
- [ ] Any outer-layer dependency (`Psr7Request`, `PDO`, `EntityManager`, `app()`) inside a `Domain` class or `App\*` dependency inside `Framework\*`.
- [ ] Any PHP file missing `declare(strict_types=1);`, declaring more than 1 class/interface/trait/enum, or exceeding 300 lines.
- [ ] Any direct `require`, `require_once`, `include`, `include_once`, or `dirname(__DIR__)` path traversal instead of `FileLoader` and `Path`.
- [ ] Any database query inside a loop (N+1) or `OFFSET` pagination on critical tables instead of Keyset Cursor pagination.
- [ ] Any empty/silent `catch (\Throwable $e) {}` block.
- [ ] Any inline `style="..."`, `<style>`, inline `<script>`, `on*` event handler, `eval()`, `document.write()`, unsanitized `innerHTML`, or native `alert()`/`confirm()`/`prompt()`.
- [ ] Any hardcoded concrete plugin check (`Plugin::isAttached()`) in themes, controllers, or services instead of `plugin_active()` and slots/hooks.
- [ ] Any mutation route using `GET` or any mutation form missing `{{ csrf_field()|raw }}`.
- [ ] Forgetting to update `docs/memory/*.md` (and `memory.md`) after adding, moving, or removing files, classes, enums, routes, tables, or templates.
