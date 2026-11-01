# 03. Clean Architecture, Micro-Kernel (`Framework\*`), & 9 Bounded Context Modules

Manux enforces a strict **Hexagonal (Ports & Adapters) + Modular Domain-Driven Design (DDD) + CQRS + Transactional Outbox** architecture. Every layer and module boundary is continuously verified by PHPUnit architecture tests in `tests/Architecture/`.

---

## 1. Concentric Layer Topology & Dependency Direction

Dependencies flow **strictly inward** toward the Domain center. Outer layers depend on inner layers via interfaces (Ports); inner layers never know about outer layers (Adapters).

```text
+-------------------------------------------------------------------------+
| Outer Adapters: HTTP Controllers, CLI Commands, Twig V5 Views, Plugins   |
|   +-----------------------------------------------------------------+   |
|   | Infrastructure Layer: ORM Repositories, Redis, Meilisearch, S3  |   |
|   |   +---------------------------------------------------------+   |   |
|   |   | Application / CQRS Layer: Command/Query Handlers, Ports |   |   |
|   |   |   +-------------------------------------------------+   |   |   |
|   |   |   | Domain Layer: Entities, Value Objects, Enums,   |   |   |   |
|   |   |   | Domain Events, Repository Interfaces            |   |   |   |
|   |   |   +-------------------------------------------------+   |   |   |
|   |   +---------------------------------------------------------+   |   |
|   +-----------------------------------------------------------------+   |
+-------------------------------------------------------------------------+
```

### Layer-by-Layer Rules & Enforcing Tests

| Layer | Namespace / Directory | Allowed Dependencies | Forbidden Dependencies | Enforcing Architecture Tests |
| :--- | :--- | :--- | :--- | :--- |
| **Framework Micro-Kernel** | `Framework\*` (`framework/src/`) | PSR interfaces (`Psr\*`), PHP standard library, `Framework\*` | `App\*`, global `app()`, `Container::getInstance()`, comments | `FrameworkProductIndependenceTest`, `ProductDependencyBoundaryTest` |
| **Application Core** | `App\Core\*` (`app/Core/`) | `Framework\*`, `Psr\*`, `App\Contracts\*` | `App\Modules\*`, `App\Plugins\*`, `App\Domain\*` | `CoreIsolationBoundaryTest` |
| **Domain Layer** | `App\Domain\*`, `App\Modules\*\Domain\*` | PHP scalars/objects, Domain Value Objects, Domain `BackedEnum`s, Domain Events, Port/Repository Interfaces | `Psr\Http\*`, `PDO`, `EntityManager`, `App\Infrastructure\*`, `App\Http\*`, Service Locator (`app()`) | `LayerDependencyAndExceptionPolicyTest`, `ArchitectureBoundaryPolicyTest`, `ModuleIsolationTest`, `ServiceLocatorBudgetTest`, `EntityMagicMethodPolicyTest` |
| **Application & CQRS Layer** | `App\Cqrs\*`, `App\Modules\*\Application\*`, `App\Services\*` | Domain Entities/Enums/Events, `RepositoryInterface`s, Application Ports (`*PortInterface`), `CommandBus`, `QueryBus` | `App\Infrastructure\*` persistence classes, `PDO`, concrete Plugins (`*Plugin::isAttached()`) | `ArchitectureBoundaryPolicyTest`, `NoHardcodedPluginConditionTest`, `CqrsHandlerRegistrationParityTest` |
| **Infrastructure Layer** | `App\Infrastructure\*`, `App\Database\*`, `App\Modules\*\Infrastructure\*` | Domain & Application Interfaces, `EntityManager`, `QueryBuilder`, Redis/Mail/Search clients | Concrete Plugins (`*Plugin::isAttached()`), Raw SQL outside allowlist | `RawSqlAllowlistTest`, `RepositoryBindingCoverageTest`, `NoHardcodedPluginConditionTest` |
| **HTTP Presentation Layer** | `App\Http\*`, `App\Modules\*\Http\*`, `App\Modules\*\Controllers\*` | `CommandBus`, `QueryBus`, Application Services/Ports, DTOs, `TranslatorInterface`, `Psr7Request`/`Psr7Response` | Direct `EntityManager`/`PDO`, concrete `Infrastructure\Persistence\*` repositories, `$_GET`/`$_POST`/`$_SESSION` superglobals, inline fallback construction | `ControllerPersistenceBoundaryTest`, `AdminControllerBoundaryTest`, `AdminSystemControllerBoundaryTest`, `WebCqrsBoundaryTest`, `ProductionAdapterPolicyTest` |
| **View / Theme V5 Layer** | `themes/default/**/*.twig`, `app/View\*` | Twig runtime helpers (`trans`, `route`, `asset`, `render_slot`, `plugin_active`), View Models/Arrays | Direct Repository or DB queries, concrete Plugin class calls, inline `<style>`/`<script>`/`style="..."` | `ViewLayerIsolationTest`, `ThemeV5BoundaryTest`, `NoHardcodedPluginConditionTest`, `NoDynamicStyleTest` |

---

## 2. The Zero-Dependency Framework Micro-Kernel (`framework/src/`)

Located in `framework/src/` under the `Framework\*` namespace, the micro-kernel manages container bindings, extension discovery, manifest validation (`framework/schemas/extension-schema-v4.json`), topological dependency sorting, and lifecycle booting:
- **`Framework\Engine\BootCoordinator`**: Discovers extensions across `extensions/platform`, `app/Modules`, `app/Plugins`, `extensions/official`, `extensions/local`, and `themes`, validates `extension.json` manifests, resolves dependencies via `DependencyGraphResolver`, caches runtime snapshots via `SnapshotCacheService`, and boots `ExtensionProviderInterface` implementations.
- **Strict Rule**: Never import any `App\*` class inside `framework/src/`, never call the global `app()` helper inside `framework/src/`, and never call `Container::getInstance()` inside `Framework\Engine\*`.

---

## 3. The 9 Bounded Context DDD Modules (`app/Modules/*`)

All core business domains are organized into 9 autonomous Bounded Context modules under `app/Modules/`:

| # | Module Name | Directory | Extension ID | Core Domain Responsibility |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **Discovery** | `app/Modules/Discovery` | `discovery` | Full-text & semantic search (`Meilisearch` / `SQL`), personalized Discovery Feed, candidate scoring/interleaving, saved searches, Clubs, Knowledge Base guides. |
| 2 | **Engagement** | `app/Modules/Engagement` | `engagement` | Forum categories, discussion threads, posts/replies, polls, reactions, bookmarks, subscriptions, tags, drafts, and scheduled publications. |
| 3 | **Gamification** | `app/Modules/Gamification` | `gamification` | Reputation points, user levels/XP, badges, achievements, streaks, leaderboards, quests, and seasonal rewards. |
| 4 | **Moderation** | `app/Modules/Moderation` | `moderation` | Content reports, moderation queue, user warnings, bans/suspensions, profanity filters, spam shield, and moderator audit logs. |
| 5 | **IdentityAccess** | `app/Modules/IdentityAccess` | `identity_access` | Authentication (Session, JWT, OAuth, WebAuthn Passkeys), 2FA/TOTP, registration flows, password policy, RBAC roles & permissions, Personal Access Tokens, and user profiles. |
| 6 | **Personalization** | `app/Modules/Personalization` | `personalization` | User preferences, custom themes/appearance presets, avatar frames, profile banners/gradients, custom lists, and UI layout customization. |
| 7 | **Monetization** | `app/Modules/Monetization` | `monetization` | VIP memberships, subscriptions, payment gateways, invoices, virtual currency/wallet, ad placements, and creator tipping. |
| 8 | **Communication** | `app/Modules/Communication` | `communication` | Private conversations/direct messages, multi-channel notifications (`database`, `email`, `webpush`, `realtime` Mercure SSE), newsletters, announcements, and contact forms. |
| 9 | **Analytics** | `app/Modules/Analytics` | `analytics` | Forum telemetry, traffic/engagement metrics, funnel tracking, Prometheus metrics export, system health dashboards, and CSV/JSON reporting. |

### Module Autonomy & Directory Anatomy
Every module under `app/Modules/<ModuleName>/` is a self-contained extension governed by `ModuleAutonomyArchitectureTest` and `ModuleIsolationTest`:
```text
app/Modules/<ModuleName>/
├── extension.json                        # Manifest V4 declaring id, capabilities, dependencies, providers
├── <ModuleName>ServiceProvider.php       # Implements FeatureProviderInterface (bindings, routes, views, lang)
├── Domain/
│   ├── Entities/                         # Pure domain entities (zero magic __get/__set)
│   ├── Enums/                            # Module-specific PHP 8.3+ BackedEnums
│   ├── Events/                           # Domain event DTOs
│   ├── Exceptions/                       # Domain-specific exceptions
│   ├── Repositories/                     # Repository interfaces (Ports)
│   └── ValueObjects/                     # Immutable value objects
├── Application/
│   ├── Commands/                         # CQRS Command DTOs & CommandHandlers
│   ├── Queries/                          # CQRS Query DTOs & QueryHandlers
│   ├── Port/                             # Outbound/Inbound Port interfaces
│   ├── Service/                          # Application use-case services
│   └── Subscriber/                       # Domain event subscribers
├── DTO/                                  # Request/Response data transfer objects
├── Infrastructure/
│   ├── Adapter/                          # Port adapter implementations
│   ├── Http/
│   │   ├── Controllers/                  # Web & API controllers
│   │   └── Routes/                       # web.php and api.php route definitions
│   ├── Metadata/
│   │   └── entity_metadata.php           # ORM table, column, and relation mappings
│   └── Persistence/                      # EntityManager/QueryBuilder repository implementations
└── Resources/
    ├── lang/{en,tr,de}/                  # Module localization dictionaries
    └── views/                            # Module Twig V5 templates
```

### Module Autonomy Rules
1. **ServiceProvider Registration (`ModuleAutonomyArchitectureTest`)**:
   - Every module directory in `app/Modules/*` must have its own `<ModuleName>ServiceProvider` registered via its `extension.json`.
   - `DatabaseServiceProvider` (or any core provider) must **never** directly instantiate module providers; `BootCoordinator` manages module lifecycle.
2. **Cross-Module Isolation (`ModuleIsolationTest`)**:
   - `App\Modules\<ModuleA>\Domain\*` must **never** import `App\Modules\<ModuleB>\Infrastructure\*` or `Framework\Adapter\Http\*`.
   - When Module A needs data or actions from Module B, define a Port interface in `App\Modules\<ModuleA>\Application\Port\*` or `App\Contracts\*` and bind the adapter in the ServiceProvider.

---

## 4. CQRS (`CommandBus` & `QueryBus`) & Transactional Outbox

### CQRS Rules
- **Write Operations (`CommandInterface` & `CommandHandlerInterface`)**:
  - State-mutating operations (creating threads, updating settings, banning users, casting votes) are modeled as immutable Command DTOs dispatched through `App\Cqrs\CommandBus`.
  - Every `CommandHandlerInterface` implementation must have a matching registration in `CqrsServiceProvider` (verified by `CqrsHandlerRegistrationParityTest::testAllCommandHandlersAreRegisteredInCommandBus`).
- **Read Operations (`QueryInterface` & `QueryHandlerInterface`)**:
  - Complex read operations are modeled as Query DTOs dispatched through `App\Cqrs\QueryBus`.
  - Every `QueryHandlerInterface` implementation must have a matching registration in `CqrsServiceProvider` (verified by `CqrsHandlerRegistrationParityTest::testAllQueryHandlersAreRegisteredInQueryBus`).
- **Web & API Controller CQRS Boundary (`WebCqrsBoundaryTest`)**:
  - Controllers such as `ThreadWebController` and `AuthWebController` must delegate write operations to Commands / Application Services and use `SessionPort` rather than manipulating persistence or session state directly.

### Transactional Outbox Pattern
- Whenever a domain state change must trigger asynchronous side effects (e.g., sending emails, pushing Mercure SSE events, updating Meilisearch indexes, dispatching webhooks), persist an `OutboxMessage` (with `OutboxStatus::PENDING`) in the same database transaction via `OutboxRepository` / `EntityManager`, rather than performing blocking network I/O inside the HTTP request transaction.
