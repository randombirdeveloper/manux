# 01. Mandatory Project Memory (`memory.md`) & Knowledge Graph (`graphify`) Protocol

Every AI coding agent operating in the **Manux** repository must execute this protocol **before** performing any file search, directory traversal, code analysis, architectural assumption, or file modification, and **after** completing any structural change.

---

## 1. Why Blind Repository Scanning Is Strictly Prohibited

Manux is a large-scale modular platform containing:
- **9 Bounded Context DDD Modules** (`app/Modules/*`)
- **66+ Built-in & Platform Extensions/Plugins** (`app/Plugins/*`, `extensions/*`)
- **Zero-Dependency Framework Micro-Kernel** (`framework/src/*`)
- **720+ HTTP Routes**, **180+ Database Migrations**, **780+ Twig V5 Templates**, and **3,300+ Automated Tests**

Scanning the entire filesystem with broad `grep` or directory listings wastes context window capacity, introduces latency, and leads to architectural mistakes (such as duplicating an existing `BackedEnum`, helper, port interface, or service).

---

## 2. Step-by-Step Pre-Flight Discovery Protocol

### Step 1: Read the Canonical Memory Entry Point (`memory.md`)
Always begin by inspecting [`memory.md`](../../memory.md) at the repository root. It serves as the master index to the 13 modular memory documents located in `docs/memory/`:

| Section | File Path | Contents & Scope |
| :--- | :--- | :--- |
| **01** | [`docs/memory/01_architecture.md`](../memory/01_architecture.md) | Tech stack (PHP 8.3+, MariaDB 11.4+, SQLite, Redis, Meilisearch, Mercure), Hexagonal/DDD/CQRS/Outbox patterns, HTTP & CLI runtime lifecycle, CI quality gates. |
| **02** | [`docs/memory/02_config_cli.md`](../memory/02_config_cli.md) | Root files (`composer.json`, `Makefile`, `phpstan.neon`, `phpunit.xml`), `config/*.php` keys, `bootstrap/*`, `bin/*` AST auditors, `scripts/*`, `docker/*`, `docs/*`. |
| **03** | [`docs/memory/03_helpers.md`](../memory/03_helpers.md) | All global helper functions in `app/helpers.php` and `app/Support/Helpers/{core,form_components,i18n,routing,security,view,view_components}.php` with full signatures. |
| **04** | [`docs/memory/04_backed_enums.md`](../memory/04_backed_enums.md) | Complete catalog of PHP 8.3+ `BackedEnum` classes (`app/Domain/Enums/*`, module enums, framework enums), case values, and helper methods. |
| **05** | [`docs/memory/05_framework_core.md`](../memory/05_framework_core.md) | Zero-dependency `Framework\*` micro-kernel: `Container`, `BootCoordinator`, `StandardRouter`, `StandardPipeline`, Manifest V3/V4 parser, extension state stores. |
| **06** | [`docs/memory/06_modules_ddd.md`](../memory/06_modules_ddd.md) | All 9 Bounded Context modules (`Discovery`, `Engagement`, `Gamification`, `Moderation`, `IdentityAccess`, `Personalization`, `Monetization`, `Communication`, `Analytics`): Ports, Services, Entities, Repositories, Controllers, DTOs. |
| **07** | [`docs/memory/07_app_core_infrastructure.md`](../memory/07_app_core_infrastructure.md) | Non-module `app/` layers: `Adapters`, `Api`, `Auth`, `Cache`, `Console`, `Contracts`, `Core`, `Cqrs`, `Database`, `Domain`, `Events`, `Exceptions`, `Http`, `I18n`, `Infrastructure`, `Logging`, `Mail`, `Moderation`, `Outbox`, `Privacy`, `Queue`, `Realtime`, `Resilience`, `Search`, `Security`, `Seo`, `Services`, `Shared`, `Support`, `Tenancy`, `Validation`, `View`. |
| **08** | [`docs/memory/08_plugins_ecosystem.md`](../memory/08_plugins_ecosystem.md) | Plugin core (`CapabilityEnforcer`, `PluginCapability`, `PluginHookDispatcher`), 45 built-in plugins (`app/Plugins/*`), `extensions/{platform,official,local}/*`, and `services/marketplace/*`. |
| **09** | [`docs/memory/09_database_schema_migrations.md`](../memory/09_database_schema_migrations.md) | Database tables, columns, ORM metadata mappings, 183 migration files (`database/migrations/*.php`), and seeders (`database/seeders/*`). |
| **10** | [`docs/memory/10_routes_commands.md`](../memory/10_routes_commands.md) | Complete CLI command map (`CoreCommandMap`) and all 721 HTTP Web/API routes (`routes.manifest.json`) with route names, scopes, and required permission keys. |
| **11** | [`docs/memory/11_themes_twig_frontend.md`](../memory/11_themes_twig_frontend.md) | Default theme Twig V5 templates (`themes/default/**/*.twig`), frontend JS/CSS modules (`resources/*`, `public/*`), and UI components. |
| **12** | [`docs/memory/12_i18n_dictionaries.md`](../memory/12_i18n_dictionaries.md) | Root translation dictionaries (`lang/{en,tr,de}/*.php`), `TranslationSourceRegistry` groups, shared dictionaries, and module/plugin translation files. |
| **13** | [`docs/memory/13_test_suite_inventory.md`](../memory/13_test_suite_inventory.md) | All test files across `tests/{Architecture,Unit,Feature,Integration,Performance,Regression,Frontend,E2E}` and the exact test methods they execute. |

### Step 2: Query the Knowledge Graph (`graphify`) When Exploring Relationships
When `graphify-out/graph.json` is present and you need to trace call chains, dependency paths, or concept clusters across classes:
1. If `graphify-out/wiki/index.md` exists, navigate it before reading raw source files.
2. Use `graphify query "<question>"` (CLI) or `query_graph` (MCP) to retrieve a scoped subgraph.
3. Use `graphify path "<NodeA>" "<NodeB>"` / `shortest_path` to inspect architectural couplings between two symbols.
4. Use `graphify explain "<concept>"` / `get_node` to inspect a specific class or service node.
5. Read `graphify-out/GRAPH_REPORT.md` only for broad architectural reviews or when targeted queries do not surface sufficient context.

### Step 3: Targeted Source File Reading
Once the exact target files, interfaces, enums, and tests are identified via `memory.md` (and `graphify` if needed):
- Open **only** the source files being modified and their direct contracts/callers/tests.
- Verify method signatures, constructor dependencies, and existing `BackedEnum` imports before writing any code.

---

## 3. Mandatory Post-Change Synchronization Protocol

Whenever your task adds, renames, moves, or deletes any of the following artifacts, you **must** update the corresponding file in `docs/memory/` (and `memory.md` if top-level structure changes) before concluding the task:

1. **New or Modified `BackedEnum`**:
   - Update [`docs/memory/04_backed_enums.md`](../memory/04_backed_enums.md) with the FQCN, file path, backing type (`string` or `int`), case values, and public methods.
2. **New or Modified Global Helper Function**:
   - Update [`docs/memory/03_helpers.md`](../memory/03_helpers.md) with the function signature and purpose.
3. **New or Modified Module Class (Entity, Service, Port, Controller, DTO, Repository)**:
   - Update [`docs/memory/06_modules_ddd.md`](../memory/06_modules_ddd.md) under the respective Bounded Context module section.
4. **New or Modified Core/Infrastructure Class**:
   - Update [`docs/memory/07_app_core_infrastructure.md`](../memory/07_app_core_infrastructure.md) or [`docs/memory/05_framework_core.md`](../memory/05_framework_core.md).
5. **New or Modified Plugin / Extension**:
   - Update [`docs/memory/08_plugins_ecosystem.md`](../memory/08_plugins_ecosystem.md).
6. **New Database Migration, Table, or Seeder**:
   - Update [`docs/memory/09_database_schema_migrations.md`](../memory/09_database_schema_migrations.md).
7. **New or Modified HTTP Route or CLI Command**:
   - Update [`docs/memory/10_routes_commands.md`](../memory/10_routes_commands.md) and synchronize route artifacts (`routes.manifest.json`, `docs/openapi.yaml`, `docs/permission-matrix.json`).
8. **New or Modified Twig Template or Frontend Asset**:
   - Update [`docs/memory/11_themes_twig_frontend.md`](../memory/11_themes_twig_frontend.md).
9. **New Translation Dictionary Domain**:
   - Update [`docs/memory/12_i18n_dictionaries.md`](../memory/12_i18n_dictionaries.md).
10. **New or Modified Test Case**:
    - Update [`docs/memory/13_test_suite_inventory.md`](../memory/13_test_suite_inventory.md).
11. **Knowledge Graph Synchronization**:
    - After modifying code files in a session, run `graphify update .` so the AST knowledge graph in `graphify-out/` stays current.
