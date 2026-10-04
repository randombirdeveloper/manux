# Enterprise Dockerized PHP Forum Framework

Enterprise-grade, highly customizable PHP Forum Framework built with **DDD (Domain-Driven Design)**, **Hexagonal Architecture (Ports & Adapters)**, **CQRS (Command Query Responsibility Segregation)**, **Outbox Pattern**, **Multi-tenancy**, and **Multilingual (i18n)** support.

---

## 🚀 Key Architectural Features

- **Hexagonal / DDD Architecture**: Strict separation of Domain Entities/Events from Infrastructure Persistence & HTTP Controllers.
- **CQRS & Outbox Pattern**: Decoupled Command and Query buses with reliable asynchronous outbox event processing.
- **Multilingual System (i18n)**: Native translation engine with fallback support across English (`en`), Turkish (`tr`), and German (`de`).
- **REST & GraphQL API**: Complete RESTful API (`/api/v1`, `/api/v2`, `/api/v3`) and schema-driven GraphQL endpoint (`/graphql`).
- **Resilience & Security**: Circuit Breaker, Redlock Distributed Locking, Rate Limiting, Honeypot Anti-Spam, and Security Headers middleware.
- **Gamification & Moderation**: Reputation calculation engine, milestone badge awarding (`BadgeEngine`), profanity filter, and user report resolution.
- **Media & File Processing**: Built-in `ImageProcessor` supporting AVIF/WebP/PNG/JPG for automatic thumbnail generation and optimization.

---

## 🛠️ Quick Start & Developer Tooling

### Using Makefile

```bash
make install     # Install dependencies, run database migrations and seeder
make test        # Run full PHP test suite (3,200+ tests across Architecture, Unit, Feature, Integration)
make migrate     # Execute database migrations
make seed        # Populate database with realistic test data
make dev         # Launch local development server on http://localhost:8080
make check       # Execute linters, PHPStan (Level 8) and full test suite
```

---

## 📊 Test Suite & Verification

The framework includes comprehensive test coverage across all architectural layers with zero comments and zero hardcoded string invariants:

```bash
php tests/runner.php --parallel
# or
vendor/bin/phpunit
```

```text
--------------------------------------------------
Test Results: 3,200+ Passed, 0 Failed
- Architecture Suite (160+ tests)
- Contract & Regression Suites
- Unit, Feature, and Integration Suites
--------------------------------------------------
```

---

## 📖 API Documentation

- **OpenAPI v3.0 Specification**: Located at [`docs/openapi.yaml`](docs/openapi.yaml).
- **GraphQL Endpoint**: `POST /graphql` (SDL: `docs/graphql/schema.graphql`)
- **Health & Monitoring**:
  - `GET /healthz` — Liveness probe
  - `GET /readyz` — Readiness probe
  - `GET /metrics` — Prometheus metrics collector
