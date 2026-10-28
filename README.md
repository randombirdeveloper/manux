# Mangaforum (Manux Enterprise Framework)

[![PHP Version](https://img.shields.io/badge/PHP-8.3%2B%20%7C%208.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Architecture](https://img.shields.io/badge/Architecture-Hexagonal%20%2F%20DDD%20%2F%20CQRS-blue)](docs/memory/01_architecture.md)
[![Quality Gate](https://img.shields.io/badge/PHPStan-Level%208%20(0%20errors)-brightgreen)](phpstan.neon)
[![Test Suite](https://img.shields.io/badge/Tests-3%2C300%2B%20Passed-success)](tests/)
[![Docker Ready](https://img.shields.io/badge/Docker-Ready-2496ED?logo=docker&logoColor=white)](docker-compose.yml)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![i18n](https://img.shields.io/badge/i18n-EN%20%7C%20TR%20%7C%20DE-orange)](lang/)

Enterprise-grade, high-performance, modular PHP Forum Framework built on **Domain-Driven Design (DDD)**, **Hexagonal Architecture (Ports & Adapters)**, **CQRS (Command Query Responsibility Segregation)**, **Transactional Outbox Pattern**, **Multi-tenancy**, and **Twig V5 / HTMX** reactive presentation.

---

## 🌟 Executive Overview

**Mangaforum (Manux)** is designed for modern, high-traffic discussion platforms, manga & anime community portals, content networks, and enterprise community hubs.

Unlike legacy forum engines, Mangaforum enforces strict architectural boundaries:
- **Zero Raw SQL & Direct PDO in Domain/Application**: 100% type-safe `EntityManager`, `QueryBuilder`, and port abstractions.
- **Strict Invariants**: Zero comments, zero hardcoded user-facing strings (multilingual dictionary keys across English, Turkish, and German), and zero magic strings via standard `BackedEnum` usage.
- **High Concurrency & Resilience**: Redis caching, Redlock distributed locking, circuit breakers, asynchronous event queues via Transactional Outbox, and cursor-based (`KeysetCursor`) pagination.

---

## 📸 Visual Showcase

### Community Discussion Hub & Category Stream
![Forum Homepage](docs/screenshots/homepage.png)

### Administration Control Center
| Administration Dashboard & Metric Overview | Admin Security Wall & Theme Customizer |
| :---: | :---: |
| ![Admin Dashboard](docs/screenshots/admin-dashboard.png) | ![Admin Login Wall](docs/screenshots/admin.png) |

---

## 🏛️ System Architecture

### 1. Hexagonal Core & 9 Bounded Context Modules

The application core is divided into 9 self-contained DDD Bounded Contexts under `app/Modules/`, decoupled through typed ports and contracts:

| Bounded Context | Responsibilities & Capabilities |
| :--- | :--- |
| **Discovery** | Full-text search (Meilisearch & SQL fallback), algorithmic discovery feed, personalized feeds, saved searches, topic feature indexing. |
| **Engagement** | Post reactions, up/down voting, bookmarks, subscriptions, quests, daily streaks, community clubs, and reputation rewards. |
| **Gamification** | Experience points (XP), tiered level progression, automated milestone badges, leaderboards, and reputation shop. |
| **Moderation** | AI-driven spam/toxicity screening, quarantine queues, report resolution, appeal workflows, and audit logging. |
| **IdentityAccess** | Multi-tenancy (`TenantContext`), RBAC permissions, WebAuthn / Passkeys, OAuth 2.0 (Discord, Google), 2FA, session security. |
| **Personalization** | Twig V5 theme customization, visual page builder, user preferences, custom profile fields, and layout documents. |
| **Monetization** | Tiered memberships, VIP perks, subscription plans, donation tracking, and Extension Marketplace integration. |
| **Communication** | Real-time SSE (Mercure Hub), direct private messaging (DM), system announcements, and responsive email templating. |
| **Operations & Analytics** | Transactional Outbox dispatching, Prometheus `/metrics`, health probes (`/healthz`, `/readyz`), and automated backup routines. |

### 2. CQRS & Transactional Outbox

- **Write Pipeline (`CommandBus`)**: Validated Command DTOs dispatched to strict single-responsibility Command Handlers.
- **Read Pipeline (`QueryBus`)**: Optimized read-model queries with eager loading and keyset cursor pagination to prevent N+1 queries.
- **Transactional Outbox**: Events generated during command execution are atomically persisted to `outbox_events` and processed asynchronously by queue workers without distributed transaction failure risks.

### 3. Dynamic Extension Platform

- **Manifest V3 / V4 Ecosystem**: 66+ built-in and platform extensions loaded via declarative `extension.json` manifests.
- **Topological Boot Ordering**: `BootCoordinator` resolves dependencies, capabilities (`database`, `routes`, `views`, `translations`, `admin_routes`, `ai`, `network`), and registers modular service providers.
- **Isolated Extension Marketplace (`services/marketplace`)**: Dedicated service with MariaDB catalog, S3/MinIO artifact storage, Ed25519 signature verification, and CycloneDX SBOM provenance.

---

## 🎨 Modern Frontend & UX Stack

- **Twig V5 Template Engine**: Strict layout isolation, zero PHP script execution in views, zero inline CSS/JS, and strict CSP compliance.
- **HTMX 2.0 + Idiomorph**: Seamless SPA transitions, instant thread hydration, inline editing, and live polling without page reloads.
- **TipTap 3.31 Editor**: Modern rich text editor supporting Markdown, user mentions, image uploads, task lists, code blocks, and table manipulation.
- **SweetAlert2 Contract**: Dynamic modals, toasts, and confirmation dialogues driven declaratively by HTML5 dataset attributes (`data-swal-*`, `data-confirm`).
- **Responsive BEM Design**: Mobile-first CSS architecture with CSS variables/tokens, WCAG 2.2 AA accessibility standards, and zero horizontal viewport overflow across all breakpoints (320px to 4K).

---

## 🧩 Featured Plugins & Capabilities

- **AI Assistant (`AiAssistantPlugin`)**: Automated thread summarization and smart tag generation supporting OpenAI, Claude, DeepSeek, and Ollama.
- **AI Shield & Moderator (`AiModeratorPlugin`)**: Automated toxic content detection and quarantine routing.
- **Anime & Manga Sync (`AniListPlugin` & `KitsuPlugin`)**: GraphQL API integration for manga/anime search and user list synchronization.
- **Anime Emotes & GIFs (`AnimeEmotesPlugin`)**: Interactive emoji, sticker, and reaction GIF picker popover.
- **Versus Arena (`VersusPlugin`)**: Interactive character and series matchup voting battles.
- **Passkey / WebAuthn (`PasskeyPlugin`)**: Passwordless biometric authentication.
- **Adult Content Protection (`AdultContentPlugin`)**: Age verification (+18) and blur gating.
- **Attachment & Media Manager (`AttachmentPlugin`)**: AVIF/WebP image processing, presets, and CDN storage.

---

## 📋 Technology Stack & Prerequisites

- **Language Runtime**: PHP 8.3+ or PHP 8.4+ (CLI & PHP-FPM)
- **Primary Database**: MariaDB 11.4+ (Production / Development)
- **Test Database**: SQLite 3 (In-Memory & File-based)
- **Cache & Queue**: Redis 7.4+ (Caching, Redlock, Outbox Queue)
- **Web Server**: Nginx 1.27+ (or Apache with `mod_rewrite`)
- **Real-time Engine**: Mercure Hub (SSE)
- **Search Engine**: Meilisearch (with fallback to SQL full-text)
- **Node.js**: 20+ & npm (Asset compilation with Vite 8)

---

## 🚀 Quick Start

### Option 1: Docker Compose (Recommended)

1. Clone repository and initialize environment:

```bash
git clone https://github.com/randombirdeveloper/mangaforum.git
cd mangaforum
cp .env.example .env
```

2. Start Docker containers (PHP 8.4, Nginx, MariaDB 11.4, Redis 7.4):

```bash
docker compose up -d --build
```

3. Run migrations and database seeder:

```bash
docker compose exec app php bin/console db:migrate
docker compose exec app php bin/console db:seed
```

4. Access the application:
- Forum Front: [http://localhost:8080](http://localhost:8080)
- Admin Panel: [http://localhost:8080/admin](http://localhost:8080/admin)
- Health Check: [http://localhost:8080/healthz](http://localhost:8080/healthz)

### Option 2: Local Development Setup

1. Install PHP & Node dependencies:

```bash
composer install
npm install
npm run build
```

2. Run database setup:

```bash
php bin/console db:migrate
php bin/console db:seed
```

3. Launch local development server:

```bash
make dev
# or: php -S 0.0.0.0:8000 -t public/
```

---

## 🛠️ Developer Tooling & Makefile

The project includes built-in automation commands:

```bash
make test           # Run full PHPUnit test suite (3,300+ tests)
make migrate        # Run pending database migrations
make seed           # Seed initial development data
make check          # Run full quality gates (PHPStan, PHPUnit, Linters, Audits)
make phpstan        # Run PHPStan static analysis (Level 8)
make test-js        # Run Vitest frontend unit tests
make cs             # Fix coding standard violations (php-cs-fixer)
make cs-check       # Verify coding standard compliance
make theme-compile  # Compile production theme CSS
make quality-report # Generate comprehensive architecture quality report
make package        # Build standalone distribution archive
```

---

## 🧪 Testing & Quality Assurance

Mangaforum maintains strict automated quality gates:

```bash
# Run PHPUnit test suites
vendor/bin/phpunit

# Run specific test suites
vendor/bin/phpunit --testsuite Architecture
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit --testsuite Feature
vendor/bin/phpunit --testsuite Integration
vendor/bin/phpunit --testsuite Extensions

# Run Frontend Vitest suite
npm run test:unit

# Run Playwright E2E tests
npm run test:e2e
```

### Architectural Verification Standards
- **Zero Comment Rule**: Verified by `php bin/strip-comments.php --check`.
- **Zero Hardcoded Text**: Verified by `php bin/audit-unlocalized-text.php --strict`.
- **Zero Raw SQL**: Verified by `php bin/sql-audit.php --check`.
- **Max 300 Lines per File**: Verified by `FileSizeLimitTest`.
- **Strict Types**: Every file contains `declare(strict_types=1);`.

---

## 📁 Directory Structure

```text
├── app/
│   ├── Adapters/          # Infrastructure adapters (Routing, Twig, Extensions)
│   ├── Application/       # Application services, contracts, and DTOs
│   ├── Auth/              # RBAC engine, policies, OAuth, tokens
│   ├── Core/              # Bootstrap coordinator, container, path utilities
│   ├── Cqrs/              # Command & Query buses, handlers, and commands
│   ├── Database/          # UnitOfWork, QueryBuilder, EntityReader
│   ├── Domain/            # BackedEnums, domain entities, value objects
│   ├── Http/              # PSR-7 / PSR-15 controllers, middlewares, responders
│   ├── Modules/           # 9 DDD Bounded Context modules
│   ├── Plugins/           # 45+ internal plugins and extension handlers
│   └── View/              # View composers, theme compiler, layout components
├── bin/                   # Console binary (bin/console, manux) and audit scripts
├── config/                # Modular configuration files
├── database/
│   ├── migrations/        # 180+ versioned database migrations
│   └── seeders/           # Realistic demo and community seeders
├── docs/
│   ├── memory/            # 13 modular architectural memory indexes
│   ├── openapi.yaml       # REST API OpenAPI v3 specification
│   └── graphql/           # GraphQL schema definitions
├── extensions/            # Platform and official modular extensions
├── framework/             # Zero-dependency micro-kernel engine
├── lang/                  # i18n dictionaries (en, tr, de)
├── public/                # Document root (index.php, static assets, uploads)
├── resources/             # Source assets (SCSS/CSS, JavaScript, admin modules)
├── services/
│   └── marketplace/       # Independent Extension Marketplace microservice
├── tests/                 # Architecture, Unit, Feature, Integration, Performance tests
└── themes/
    └── default/           # Modern Twig V5 default theme
```

---

## 🔒 Security & Disclosure

If you discover a security vulnerability within Mangaforum, please submit a report through GitHub Security Advisories or contact the core maintainers. Vulnerabilities are addressed with the highest priority following coordinated disclosure practices.

---

## 📄 License

Mangaforum is open-source software licensed under the [MIT License](LICENSE).
