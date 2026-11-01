# 07. HTTP Layer, Routing Manifests, RBAC Permissions, CSRF, & Security

Manux uses a PSR-7 (`Psr7Request`, `Psr7Response`) and PSR-15 Middleware pipeline (`App\Http\HttpKernel`, `Framework\Adapter\Http\StandardPipeline`, `StandardRouter`) with strict architectural boundaries on Controllers, Routes, RBAC Permissions, and Security headers.

---

## 1. HTTP Controller Boundaries & Rules

### 1.1 Zero Persistence Dependency (`ControllerPersistenceBoundaryTest`)
- Controllers must **never** import or inject `EntityManager`, `QueryBuilder`, `PDO`, or concrete `Infrastructure\Persistence\*Repository` classes.
- Controllers must delegate all reads and writes to `CommandBus`, `QueryBus`, Application Services (`*Service`), or Application Ports (`*PortInterface`).

### 1.2 Zero Direct Superglobal Access (`AdminControllerBoundaryTest`)
- Controllers must **never** read or mutate `$_GET`, `$_POST`, `$_REQUEST`, `$_FILES`, `$_COOKIE`, `$_SERVER`, or `$_SESSION` directly.
- Always read request data from the PSR-7 `ServerRequestInterface` / `Psr7Request` (`$request->getParsedBody()`, `$request->getQueryParams()`, `$request->getUploadedFiles()`, `$request->getAttribute(...)`) and session data via `SessionPort` / `SessionInterface`.

### 1.3 Strict Constructor Injection & Admin Controller Inheritance (`AdminSystemControllerBoundaryTest`)
- All dependencies in a Controller must be injected via `public function __construct(...)` with explicit types.
- Never instantiate fallback services inside a constructor (`$this->service = $service ?? new ConcreteService()` is forbidden by `ProductionAdapterPolicyTest::testControllersDoNotConstructFallbackServices`).
- Admin controllers must extend `AbstractAdminController` and use `AdminResponder` and `TranslatorInterface` in accordance with `AdminControllerBoundaryTest` and `AdminSystemControllerBoundaryTest`.

---

## 2. Routing Architecture & Catalog Parity (`RouteCatalogDriftTest`)

### 2.1 Where Routes Are Defined
Consult [`docs/memory/10_routes_commands.md`](../memory/10_routes_commands.md) before adding or modifying any route:
- **Module Routes**: `app/Modules/<Module>/Infrastructure/Http/Routes/{web,api}.php`
- **Plugin Routes**: `app/Plugins/<Plugin>/Infrastructure/Http/Routes/{web,api}.php`
- **Core Route Entry Points**: `routes/web.php`, `routes/api.php`, `routes/route_registry.php` (registered in `config/files.php`).

### 2.2 Canonical Route Naming & Reverse Routing (`RouteRegistryContractTest`)
- Every route must have a unique, canonical route name (e.g., `admin.badges.store`, `forum.threads.show`, `api.v2.threads.index`).
- **Zero Hardcoded URLs**: Never hardcode URL paths (like `'/admin/badges'` or `'/threads/' . $slug`) in PHP controllers, services, or Twig templates.
  - Use `route('route.name', $params)`, `route_path('route.name', $params)`, `thread_url($thread)`, `admin_url('...')`, or `endpoint_url('...')`.
  - Enforced by: `php bin/localize-urls.php --app-only --web-only`, `RouteRegistryContractTest`, and `RouteReferenceIntegrityTest`.

### 2.3 Synchronizing Route Artifacts (`RouteCatalogDriftTest` & `FeatureSnapshotParityTest`)
Manux maintains compiled route artifacts that are verified against live route registrations by `RouteCatalogDriftTest` and `FeatureSnapshotParityTest`:
- `routes.manifest.json` (root manifest of all Web & API routes)
- `docs/openapi.yaml` (OpenAPI 3.0 specification)
- `docs/permission-matrix.json` (route permission & auth matrix)
- `docs/inventory/api_endpoints_v1_v2_v3.json`

Whenever you add, modify, or delete a route:
1. Run `php bin/console routes:verify` (or the inventory/manifest sync command) to verify parity.
2. Run `vendor/bin/phpunit tests/Architecture/RouteCatalogDriftTest.php tests/Architecture/RouteRegistryContractTest.php tests/Architecture/FeatureSnapshotParityTest.php`.
3. Update [`docs/memory/10_routes_commands.md`](../memory/10_routes_commands.md).

---

## 3. HTTP Verb Semantics & Destructive Route Policy (`DestructiveRouteMethodContractTest`)

- **Rule**: State-mutating or destructive operations (create, update, delete, toggle, restore, purge, revoke, ban) must **never** be exposed via `HttpMethod::GET`.
  - Destructive admin/resource deletion routes must use `DELETE` semantics (`DestructiveRouteMethodContractTest::testDestructiveAdminRoutesUseDeleteSemantics`).
  - Creation and action triggers must use `POST`, `PUT`, or `PATCH`.
  - Always reference HTTP methods via `App\Domain\Enums\HttpMethod` (`HttpMethod::GET`, `HttpMethod::POST`, `HttpMethod::PUT`, `HttpMethod::PATCH`, `HttpMethod::DELETE`).

---

## 4. RBAC Permissions, Admin Coverage, & CSRF Protection

### 4.1 Admin Route Permission Metadata (`AdminRoutePermissionCoverageTest`)
- Every protected admin route (`/admin/*`) **must** declare explicit resource permission metadata using `PermissionKey` / `SystemCapability` enums (`AdminRoutePermissionCoverageTest::testEveryProtectedAdminRouteHasResourcePermissionMetadata`).
- Every sidebar navigation target in `config/sidebar/content_and_members.php` and `config/sidebar/appearance_and_system.php` must resolve to a valid, canonical, permission-protected route (`AdminNavigationContractTest::testEveryNavigationTargetIsCanonicalReadableAndPermissionProtected`).

### 4.2 Mandatory CSRF Protection (`AdminCsrfFormContractTest`)
- Every HTML `<form>` that performs a mutation (`method="POST"`, `PUT`, `PATCH`, `DELETE`) in admin and forum templates must include the CSRF hidden field:
  ```twig
  {{ csrf_field()|raw }}
  ```
- Every AJAX / HTMX / SweetAlert2 mutation request must include the CSRF token via `csrf_token()` or `confirmation_dataset()`.
- Enforced by: `tests/Architecture/AdminCsrfFormContractTest.php` and `tests/Architecture/FrontendBehaviorPolicyTest.php` (`testAdminMutationFormsContainCsrfFields`).

### 4.3 Authentication & Token Security
- Legacy session flags without a valid authenticated Principal cannot enter the admin panel (`AdminSessionFlagCannotBypassPermissionTest`).
- Personal Access Tokens (PAT) are validated against route permission scopes (`ApiPrincipalAndScopeSecurityTest`).
- Open redirects on login `return_to` parameters are prevented via `AuthHelper::sanitizeReturnTo()` (`AuthHelperTest`).
