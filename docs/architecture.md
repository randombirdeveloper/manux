# System Architecture & Technical Specifications

## 1. Architectural Style & Design Principles
- **Hexagonal / Clean Architecture & Domain-Driven Design (DDD)**: Domain models, entities, and business invariants are decoupled from frameworks and low-level databases.
- **Single Responsibility & 1 Type Per File**: Every class, interface, enum, and attribute resides in its own PSR-4 file.
- **Strict Typing**: All source files declare `strict_types=1`.
- **Zero Raw Asserts & Native Testing**: Test suite uses native `PHPUnit\Framework\TestCase` assertions.
- **Zero Hardcoded Strings**: Full internationalization via standard translation catalogs (`lang/en/`, `lang/tr/`, `lang/de/`).
- **Idempotent Migrations & Seeders**: Database migrations and seed scripts are atomic and idempotent.

## 2. Layers & Directory Responsibilities
- `app/Domain/`: Core business entities, value objects, domain specifications, and repository interfaces.
- `app/Database/`: PDO connection abstraction, lightweight custom ORM EntityManager, database migrations, and transaction manager.
- `app/Http/`: PSR-7 Request/Response implementations, reflection-based parameterized Router, HTTP controllers, and PSR-15 middlewares.
- `app/Security/`: RBAC Engine, personal access tokens, JWT tokens, CSRF protection, password hashing (Argon2id), audit logging.
- `app/Queue/`: Database-backed asynchronous queue, job abstraction, exponential backoff, worker loop with graceful termination.
- `app/Notifications/`: Email delivery, SMTP client with TLS authentication, templated messages.
- `app/View/`: Template rendering engine, layout management, UI components, TableBuilder, FormBuilder.
- `themes/`: User-facing and administrative view templates.
- `public/`: Public web entry point (`index.php`), compiled assets, clean dataset-driven JavaScript modules.
- `lang/`: Localized translation files organized by namespace.

## 3. Security Hardening
- **Authentication & RBAC**: Role-based access control based on granular permissions (`admin.access`, `thread.create`, etc.).
- **CSRF Protection**: Token validation on all state-changing HTTP requests with valid Bearer token validation for API routes.
- **HTTP Security Headers**: Strict Content-Security-Policy (CSP), X-Frame-Options (DENY/SAMEORIGIN), X-Content-Type-Options (nosniff), HSTS.
- **Rate Limiting**: IP and user-based throttling across global and sensitive endpoints.
