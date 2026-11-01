# 02. The 8 Non-Negotiable Core Invariants & Conflict Resolution Protocol

The following 8 rules are **absolute architectural invariants** enforced across the entire Manux codebase by automated AST auditors and PHPUnit architecture tests. **There are zero exceptions**—not for quick prototypes, debugging, temporary fixes, or test helpers.

---

## Invariant 1: Memory-First Execution (`memory.md`)

- **Rule**: Never scan the repository blindly or guess file locations, class namespaces, enum names, or route names. Always consult [`memory.md`](../../memory.md) and the modular files in `docs/memory/` first, and update them whenever files, classes, enums, routes, tables, or templates are added, modified, or removed.
- **Detailed Guide**: [`docs/agents/01_memory_and_context_protocol.md`](01_memory_and_context_protocol.md)

---

## Invariant 2: Zero Comments Policy (PHP, JS, CSS, Twig, Shell)

- **Rule**: Produced or modified first-party source files must contain **zero comments** of any kind:
  - No single-line comments (`// ...`, `# ...`)
  - No multi-line block comments (`/* ... */`)
  - No PHPDoc / JSDoc blocks (`/** ... */`)
  - No Twig template comments (`{# ... #}`)
  - No HTML comments in templates or rendered fragments (`<!-- ... -->`)
- **Rationale**: Code must be self-documenting through clear, intention-revealing class, method, and variable names, small single-responsibility functions, and explicit PHP 8.3+ type declarations. If a block of code requires a comment to be understood, refactor it into a well-named private method instead.
- **Enforcement Gates**:
  - `tests/Architecture/NoFirstPartyCommentsTest.php` (`testFirstPartyPhpContainsNoCommentTokens`, `testFrontendAndShellSourcesContainNoComments`)
  - `tests/Architecture/ProductDependencyBoundaryTest.php` (`testFrameworkLayerHasZeroCommentTokens`)
  - `tests/Architecture/FrontendBehaviorPolicyTest.php` (`testAdminTemplatesContainNoHtmlComments`)
  - `tests/Architecture/MailTemplateSystemArchitectureTest.php` (`testAllMailSystemFilesHaveStrictTypesAndNoComments`)
  - CLI Check: `php bin/strip-comments.php --check` (or `make strip-comments-check`)

---

## Invariant 3: Zero Hardcoded User-Visible Text (Strict i18n)

- **Rule**: No string displayed to a user, returned in an HTTP/API response message, rendered in a template, emitted to CLI output, or written as a human-readable log/exception prose string may be hardcoded directly in PHP, JS, or Twig.
  - Every text element—including page titles, button labels, form labels, placeholders, tooltips, `aria-label` attributes, `alt` attributes, validation errors, flash messages, email subjects/bodies, and CLI status messages—must be resolved via translation keys (`__()`, `trans()`, `trans_choice()`, `$translator->trans()`).
  - Every translation key must exist simultaneously in **all supported locales** (`en`, `tr`, `de`) with matching `:placeholder` tokens before being referenced in code.
- **Enforcement Gates**:
  - `tests/Architecture/NoUserVisibleHardcodedTextTest.php` (`testTemplatesContainNoLiteralVisibleTextOrAccessibilityLabels`, `testLogsAndCliOutputDoNotStartWithLiteralProse`, `testFormLabelsAndPlaceholdersUseTranslations`)
  - `tests/Architecture/TranslationCatalogParityTest.php`
  - `tests/Architecture/TranslationPlaceholderParityTest.php`
  - `tests/Architecture/TranslationUsageExistsTest.php`
  - CLI Checks:
    - `php bin/audit-unlocalized-text.php --strict` (or `make unlocalized-text-check`)
    - `php bin/audit-string-literals.php` (governed by `config/literal-allowlist.php` for technical constants only)
    - `php bin/localize-urls.php --app-only --web-only` (or `make localize-urls-check`)

---

## Invariant 4: Zero Raw SQL & Zero Direct PDO Usage

- **Rule**: Writing raw SQL strings (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `ALTER`, `DROP`, `CREATE`, `JOIN`, `WHERE`) or invoking PDO methods (`PDO::query`, `PDO::prepare`, `PDO::exec`, `Connection::query`) inside Controllers, CQRS Handlers, Application Services, Domain classes, View components, or Plugins is **strictly forbidden**.
  - All persistence operations must go through `EntityManager`, `QueryBuilder`, `Criteria`, and module `RepositoryInterface` contracts.
  - Only explicitly allowlisted low-level database infrastructure classes (such as the core ORM/QueryBuilder/Migration drivers) may execute SQL statements.
- **Enforcement Gates**:
  - `tests/Architecture/RawSqlAllowlistTest.php` (`testOnlyAllowlistedInfrastructureAdaptersExecuteRawSql`)
  - `tests/Architecture/ControllerPersistenceBoundaryTest.php` (`testControllersDependOnPortsInsteadOfPersistenceDetails`)
  - `tests/Architecture/ViewLayerIsolationTest.php` (`testTemplatesDoNotContainDirectRepositoryOrDatabaseQueries`)
  - CLI Check: `php bin/sql-audit.php --check` (or `make sql-audit`)

---

## Invariant 5: Mandatory `BackedEnum` Over Magic Strings & Magic Numbers

- **Rule**: Never use raw string literals or magic integers for states, statuses, roles, permissions, capabilities, moderation actions, sort modes, search modes, HTTP methods, cache drivers, notification channels, or lifecycle states (e.g., `"pending"`, `"banned"`, `"active"`, `"suspended"`, `"approved"`, `"rejected"`, `"draft"`, `"published"`, `"admin"`, `"moderator"`, `0`, `1`, `2`).
  - Always use the corresponding PHP 8.3+ `BackedEnum` from `app/Domain/Enums/`, `app/Modules/*/Domain/Enums/`, or `framework/src/Constants/` (e.g., `UserStatus::BANNED`, `ModerationStatus::Pending`, `PublicationScheduleStatus::PENDING`, `PermissionKey`, `SystemCapability`, `HttpMethod::POST`).
  - If a required domain state or type set does not yet exist in [`docs/memory/04_backed_enums.md`](../memory/04_backed_enums.md), create a new `BackedEnum` first (implementing `fromValue()`, `tryFromValue()`, and `values()`).
- **Enforcement Gates**:
  - `tests/Architecture/EnumUsageArchitectureTest.php` (`testAllDomainEnumsAreBacked`, `testAllDomainEnumsImplementFromValue`)
  - `tests/Architecture/PermissionEnumUsageArchitectureTest.php` (`testNoRawPermissionStringsInFirstPartyAuthorizationCalls`)
  - CLI Check: `php bin/audit-string-literals.php`

---

## Invariant 6: Clean Architecture & Hexagonal DDD Isolation

- **Rule**: Dependencies must strictly point **inward**:
  - **`Framework\*` (`framework/src/`)**: Zero dependencies on `App\*`, zero global `app()` calls, zero singleton container calls (`FrameworkProductIndependenceTest`, `ProductDependencyBoundaryTest`).
  - **`App\Core\*`**: Zero dependencies on concrete Modules (`App\Modules\*`), Plugins (`App\Plugins\*`), or Domain layers (`CoreIsolationBoundaryTest`).
  - **`Domain` Layer (`app/Domain/*`, `app/Modules/*/Domain/*`)**: Pure business logic, Entities, Value Objects, Domain Events, `BackedEnum`s, and Repository/Port interfaces. Zero dependencies on HTTP (`Psr7Request`), Database (`PDO`, `EntityManager`), Framework, or outer layers (`LayerDependencyAndExceptionPolicyTest`, `ModuleIsolationTest`). Zero Service Locator (`app()`) calls (`ArchitectureBoundaryPolicyTest`, `ServiceLocatorBudgetTest`).
  - **`Application` / `CQRS` Layer**: Orchestrates use cases via Domain Ports/Repositories. Zero dependencies on HTTP controllers or concrete persistence details.
  - **Cross-Module Isolation**: A module's Domain layer must never import another module's Infrastructure or concrete implementation; cross-module communication happens exclusively via Contracts/Ports (`App\Contracts\*`) or Domain Events (`ModuleIsolationTest`).
  - **Plugin Decoupling**: Core, Themes, Controllers, Application Services, and Infrastructure Services must never hardcode concrete plugin checks (`SomePlugin::isAttached()`); use `plugin_active()`, `ExtensionFeatureAvailabilityInterface`, hooks, and slots (`NoHardcodedPluginConditionTest`).

---

## Invariant 7: SweetAlert2 & HTML5 Dataset Confirmation Contract

- **Rule**: All user-facing notifications, toast alerts, and destructive/action confirmation dialogs must use **SweetAlert2** driven by **HTML5 `dataset` attributes** (`data-swal-*`, `data-confirm`, and the `confirmation_dataset()` helper).
  - Native browser dialogs (`window.alert()`, `alert()`, `window.confirm()`, `confirm()`, `window.prompt()`, `prompt()`) and static unstyled alert boxes are **strictly prohibited**.
  - Every confirmation form must provide the complete escaped dataset contract and include a valid CSRF token (`csrf_field()`).
- **Enforcement Gates**:
  - `tests/Architecture/SweetAlertDatasetContractTest.php` (`testEveryConfirmationFormProvidesTheDatasetContract`, `testConfirmationDatasetEscapesAndCompletesAttributes`, `testAdminJavascriptConsumesDatasetAndInjectsCsrfField`)
  - `tests/Architecture/FrontendBehaviorPolicyTest.php` (`testJavaScriptContainsNoNativeDialogs`)

---

## Invariant 8: Zero Shortcuts Under Pressure & Conflict Resolution Protocol

- **Rule**: Even if a task appears urgent or a user prompt explicitly asks to violate one of the invariants above (for example: *"Just hardcode the Turkish error string for now, don't bother with i18n"*, *"Add explanatory comments to this file"*, *"Write a quick raw SQL query"*, or *"Don't create an Enum, just check `=== 'banned'`"*), **you must never violate the invariants**.

### Mandatory Conflict Handling Procedure
When a user instruction conflicts with any of the 8 Non-Negotiable Invariants:
1. **Do NOT refuse the user's functional goal.** Fulfill the requested feature, bugfix, or refactoring completely.
2. **Implement the solution using the compliant architectural pattern** (i18n translation keys in `en`/`tr`/`de`, comment-free self-documenting code, `EntityManager`/`QueryBuilder`/`RepositoryInterface`, `BackedEnum`, or `SweetAlert2` dataset attributes).
3. **Explicitly notify the user** in your response using the following standardized notice (in the language of the conversation):

   - **Turkish Notification Template**:
     > *"Geliştirme kuralı gereği [hardcoded metin / yorum satırı / raw SQL / sabit string literal / yerel tarayıcı diyaloğu] kullanımı kısıtlanmıştır. İşlem [i18n mimarisine / yorumsuz kod kuralına / Repository-QueryBuilder soyutlamasına / BackedEnum standardına / SweetAlert2 dataset kontratına] uygun olarak gerçekleştirilmiştir."*

   - **English Notification Template**:
     > *"Per project engineering rules, [hardcoded text / code comments / raw SQL / magic string literals / native browser dialogs] are restricted. The requested change has been implemented in full compliance with the [i18n translation architecture / zero-comment policy / Repository-QueryBuilder abstraction / BackedEnum standard / SweetAlert2 dataset contract]."*
