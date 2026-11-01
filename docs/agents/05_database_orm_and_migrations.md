# 05. Database Access, ORM, Query Performance, Keyset Pagination, & Migrations

Manux uses a custom, type-safe ORM and query abstraction layer (`App\Database\ORM\EntityManager`, `App\Database\Query\QueryBuilder`, `App\Database\Criteria`) supporting MariaDB 11.4+ in production/development and SQLite (`:memory:` / file) in automated tests.

---

## 1. Zero Raw SQL & Zero Direct PDO Policy (`RawSqlAllowlistTest`)

- **Strict Prohibition**:
  - Never write raw SQL strings (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `JOIN`, `WHERE`, `GROUP BY`, `ORDER BY`, `LIMIT`) in Controllers, CQRS Handlers, Application Services, Domain classes, View templates, or Plugins.
  - Never inject or call `\PDO` (`$pdo->prepare()`, `$pdo->query()`, `$pdo->exec()`) outside the allowlisted database driver internals.
- **How `bin/sql-audit.php` Enforces This**:
  - `php bin/sql-audit.php --check` (and `tests/Architecture/RawSqlAllowlistTest.php`) parses the AST of all PHP files in the repository and fails immediately if any class outside the core database engine allowlist contains SQL keywords or direct PDO calls.

---

## 2. Persistence Architecture: Repositories, `EntityManager`, & `QueryBuilder`

### 2.1 Repository Pattern & IoC Bindings (`RepositoryBindingCoverageTest`)
1. **Define the Contract**: Place the repository interface in `app/Modules/<Module>/Domain/Repositories/<Entity>RepositoryInterface.php` (or `app/Domain/Repositories/`).
2. **Implement the Concrete Repository**: Place the implementation in `app/Modules/<Module>/Infrastructure/Persistence/<Entity>Repository.php` (or `app/Infrastructure/Persistence/`).
3. **Register Singleton Binding**: Every canonical module repository interface must be bound as a singleton in its module `ServiceProvider` or `DatabaseServiceProvider` (enforced by `tests/Architecture/RepositoryBindingCoverageTest.php`).
4. **ORM Metadata Registration**: Map entities, table names, primary keys, columns, and relations in `entity_metadata.php` (registered in `config/files.php` and loaded via `FileLoader`).

### 2.2 Using `EntityManager` & `QueryBuilder`
Inside concrete `Repository` classes, interact with the database exclusively through `EntityManager` and `QueryBuilder`:
```php
<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\ORM\EntityManager;
use App\Domain\Enums\ThreadStatus;
use App\Modules\Engagement\Domain\Entities\Thread;
use App\Modules\Engagement\Domain\Repositories\ThreadRepositoryInterface;

final class ThreadRepository implements ThreadRepositoryInterface
{
    public function __construct(
        private readonly EntityManager $entityManager
    ) {
    }

    public function findActiveByCategory(int $categoryId, int $limit = 20): array
    {
        return $this->entityManager
            ->createQueryBuilder(Thread::class)
            ->where('category_id', '=', $categoryId)
            ->where('status', '=', ThreadStatus::PUBLISHED->value)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get();
    }
}
```

---

## 3. N+1 Query Prevention & Batch Loading (`PerformanceQueryCountTest`)

- **Rule**: Executing database queries inside a `foreach`, `for`, or `while` loop (the N+1 query anti-pattern) is **strictly forbidden**.
- **Mandatory Batch Resolution**:
  - When rendering lists of threads, posts, categories, notifications, or feed cards, collect all foreign keys (e.g., `$userIds`, `$categoryIds`, `$threadIds`) first, fetch the related records in a **single batch query** (`whereIn('id', $userIds)`), and map them in memory by ID.
- **Enforced by**: `tests/Architecture/PerformanceQueryCountTest.php`:
  - `testCategoryAndThreadBatchRetrievalHasBoundedQueries`
  - `testThreadDetailPostBatchHasBoundedAuthorLookup`
  - `testThreadListReplyAndLastPostBatchResolutionHasStrictQueryBounds`

---

## 4. Mandatory Keyset / Cursor Pagination (`NoOffsetPaginationTest`)

- **Rule**: `OFFSET`-based pagination (`->offset(...)`, `OFFSET :offset`) is **strictly forbidden** on critical high-volume tables (`threads`, `posts`, `notifications`, `audit_logs`, `feed_session_items`, `conversation_messages`, etc.).
- **How to Paginate**:
  - Use **Keyset / Cursor Pagination** (`KeysetCursor`, `FeedCursorService`, `where('id', '<', $cursorId)` or composite `(created_at, id)` keyset comparisons) to guarantee $O(1)$ index seek performance regardless of page depth.
- **Enforced by**: `tests/Architecture/NoOffsetPaginationTest.php` (`testCriticalTablesDoNotUseOffsetPaginationInQueries`).

---

## 5. Multi-Tenant Data & Cache Isolation (`TenantIsolationArchitectureTest`)

- Manux supports multi-tenancy (`config/tenancy.php`, `TenantContext`, `TenantResolver`).
- **Database Isolation**: Tenant-scoped tables and queries must respect the active `TenantContext` (`tenant_id` scoping) so data never leaks across tenants.
- **Cache Isolation**: Cache keys and tags must always include the active tenant scope (`TenantCacheIsolationTest::testDifferentTenantsProduceDistinctKeys`, `testCategoryTreeKeysIncludeTenantScope`).

---

## 6. Database Migrations & Schema Immutability

All database migrations live in `database/migrations/` (or module/plugin `Migrations/` directories) and are governed by two strict architecture tests:

1. **Migration History Immutability (`MigrationHistoryImmutabilityTest`)**:
   - **Never edit or delete an already-released migration file** in `database/migrations/`. Released migration SHA-256 checksums are locked in the migration manifest (`testReleasedMigrationChecksumsMatchManifest`).
   - To alter an existing table or column, always create a **new** migration file.
2. **Unique Migration Prefix (`MigrationPrefixUniquenessTest`)**:
   - Every new migration file in `database/migrations/` must have a **strictly unique numeric/timestamp prefix** that does not collide with any existing migration prefix.
   - Verify with: `php bin/audit-migration-prefixes.php` (or `make migration-audit`).
3. **Cross-Driver Compatibility (MariaDB & SQLite)**:
   - Because unit/integration tests run on SQLite (`:memory:`) while production runs on MariaDB 11.4+, all migrations must use the schema builder / driver-agnostic DDL abstractions in `App\Database\Migrations\Migration` rather than engine-specific syntax.
4. **Update Project Memory**:
   - Whenever a migration is added, record the new file and its columns in [`docs/memory/09_database_schema_migrations.md`](../memory/09_database_schema_migrations.md).
