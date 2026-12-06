<div align="center">
  <h1>Manux</h1>
  <p>
    <strong>Modular manga, manhwa, and anime community platform built on DDD, Hexagonal Architecture, CQRS, and Twig V5 + HTMX.</strong><br />
    <sub>9 bounded contexts, 66+ declarative extensions, Transactional Outbox, Mercure SSE, and zero-raw-SQL domain core.</sub>
  </p>

  <br />

  <p align="center">
    <a href="#technology-stack"><img src="https://img.shields.io/badge/PHP_8.3%2B_%7C_8.4-0F172A?style=for-the-badge&logo=php&logoColor=818CF8" alt="PHP 8.3+ and 8.4" height="24" /></a>&nbsp;<a href="#modern-frontend-and-ux-stack"><img src="https://img.shields.io/badge/HTMX_%2B_Twig_V5-0F172A?style=for-the-badge&logo=htmx&logoColor=38BDF8" alt="HTMX and Twig V5" height="24" /></a>&nbsp;<a href="#quick-start"><img src="https://img.shields.io/badge/Docker_Ready-0F172A?style=for-the-badge&logo=docker&logoColor=60A5FA" alt="Docker Ready" height="24" /></a>&nbsp;<a href="#testing-and-quality-assurance"><img src="https://img.shields.io/badge/PHPStan_Level_8-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMzREMzk5IiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cGF0aCBkPSJNMTIgMjJzOC00IDgtMTBWNWwtOC0zLTggM3Y3YzAgNiA4IDEwIDggMTB6Ii8%2BPHBhdGggZD0ibTkgMTIgMiAyIDQtNCIvPjwvc3ZnPg%3D%3D" alt="PHPStan Level 8" height="24" /></a>&nbsp;<a href="#testing-and-quality-assurance"><img src="https://img.shields.io/badge/3%2C300%2B_Tests-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMkRENEJGIiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cG9seWxpbmUgcG9pbnRzPSIyMCA2IDkgMTcgNCAxMiIvPjwvc3ZnPg%3D%3D" alt="3,300+ Tests Passing" height="24" /></a>&nbsp;<a href="#license"><img src="https://img.shields.io/badge/MIT_License-0F172A?style=for-the-badge&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjQTc4QkZBIiBzdHJva2Utd2lkdGg9IjIuMiIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIj48cGF0aCBkPSJNMjEgOGEyIDIgMCAwIDAtMS0xLjczbC03LTRhMiAyIDAgMCAwLTIgMGwtNyA0QTIgMiAwIDAgMCAzIDh2OGEyIDIgMCAwIDAgMSAxLjczbDcgNGEyIDIgMCAwIDAgMiAwbDctNEEyIDIgMCAwIDAgMjEgMTZaIi8%2BPHBhdGggZD0ibTMuMyA3IDguNyA1IDguNy01TTEyIDIyVjEyIi8%2BPC9zdmc%2B" alt="MIT License" height="24" /></a>
  </p>

  <br />

  <p>
    <sub>
      <a href="#overview">Overview</a> &nbsp;·&nbsp;
      <a href="#visual-showcase">Showcase</a> &nbsp;·&nbsp;
      <a href="#system-architecture">Architecture</a> &nbsp;·&nbsp;
      <a href="#featured-plugins">Plugins</a> &nbsp;·&nbsp;
      <a href="#quick-start">Quick Start</a> &nbsp;·&nbsp;
      <a href="#testing-and-quality-assurance">Testing</a> &nbsp;·&nbsp;
      <a href="#license">License</a>
    </sub>
  </p>
</div>

<br />

<p align="center">
  <img src="docs/screenshots/homepage.png" alt="Manux Community Discussion Hub and Category Stream" width="96%" />
</p>

---

## Overview

**Manux** is engineered for high-traffic manga, manhwa, and anime community hubs, discussion networks, and multi-tenant portals.

- **Zero Raw SQL in Domain/Application:** 100% type-safe `EntityManager`, `QueryBuilder`, and port abstractions.
- **Strict Architectural Invariants:** Zero code comments, zero hardcoded user-facing strings (full English, Turkish, and German dictionaries), and zero magic strings via `BackedEnum`.
- **High Concurrency &amp; Resilience:** Redis caching, Redlock distributed locking, circuit breakers, asynchronous event delivery via Transactional Outbox, and keyset cursor pagination (`KeysetCursor`).

---

## Visual Showcase

<table>
  <tr>
    <td align="center" width="50%">
      <a href="docs/screenshots/admin-dashboard.png"><img src="docs/screenshots/admin-dashboard.png" alt="Administration Dashboard and Metric Overview" width="100%" /></a><br />
      <strong>Administration Dashboard &amp; Metrics</strong><br />
      <sub>Live telemetry, extension management &amp; moderation controls</sub>
    </td>
    <td align="center" width="50%">
      <a href="docs/screenshots/admin.png"><img src="docs/screenshots/admin.png" alt="Admin Security Wall and Theme Customizer" width="100%" /></a><br />
      <strong>Admin Security Wall &amp; Theme Customizer</strong><br />
      <sub>Hardened admin authentication &amp; Twig V5 personalization</sub>
    </td>
  </tr>
</table>

---

## System Architecture

### 9 DDD Bounded Contexts (`app/Modules/`)

| Bounded Context | Responsibilities &amp; Capabilities |
| :--- | :--- |
| **Discovery** | Full-text search (Meilisearch + SQL fallback), algorithmic &amp; personalized feeds, saved searches, topic indexing |
| **Engagement** | Reactions, voting, bookmarks, subscriptions, quests, daily streaks, community clubs, reputation rewards |
| **Gamification** | Experience points (XP), tiered levels, automated milestone badges, leaderboards, and reputation shop |
| **Moderation** | AI spam/toxicity screening, quarantine queues, report resolution, appeals, and audit logs |
| **IdentityAccess** | Multi-tenancy (`TenantContext`), RBAC permissions, WebAuthn / Passkeys, OAuth 2.0 (Discord, Google), 2FA |
| **Personalization** | Twig V5 theme customization, visual page builder, custom profile fields, and layout documents |
| **Monetization** | Tiered memberships, VIP perks, subscriptions, donations, and Extension Marketplace integration |
| **Communication** | Real-time SSE (Mercure Hub), direct messaging, system announcements, and email templating |
| **Operations &amp; Analytics** | Transactional Outbox dispatching, Prometheus `/metrics`, health probes (`/healthz`, `/readyz`), automated backups |

### CQRS, Transactional Outbox &amp; Extension Platform
- **Write &amp; Read Pipelines:** Validated Command DTOs through `CommandBus` and eager-loaded, keyset-paginated read models through `QueryBus`.
- **Transactional Outbox:** Domain events persist atomically to `outbox_events` and dispatch asynchronously via queue workers without distributed transaction risk.
- **Manifest V3/V4 Extension Ecosystem:** 66+ modular extensions resolved topologically by `BootCoordinator` alongside an isolated Extension Marketplace microservice (`services/marketplace`) with Ed25519 signature verification and CycloneDX SBOM provenance.

---

## Modern Frontend and UX Stack

- **Twig V5:** Strict layout isolation, zero PHP in views, zero inline CSS/JS, and strict Content Security Policy.
- **HTMX 2.0 + Idiomorph:** SPA-grade partial transitions, instant thread hydration, inline editing, and live polling without full page reloads.
- **TipTap 3.31:** Rich editor with Markdown, mentions, image uploads, task lists, code blocks, and tables.
- **SweetAlert2 Contract &amp; BEM CSS:** Declarative `data-swal-*` modals/toasts and mobile-first WCAG 2.2 AA styling across 320px–4K viewports.

---

## Featured Plugins

<table>
  <tr>
    <td width="50%" valign="top">
      <ul>
        <li><strong>AI Assistant (`AiAssistantPlugin`):</strong> Thread summarization and smart tagging (OpenAI, Claude, DeepSeek, Ollama)</li>
        <li><strong>AI Moderator (`AiModeratorPlugin`):</strong> Automated toxicity screening and quarantine routing</li>
        <li><strong>AniList &amp; Kitsu Sync (`AniListPlugin`, `KitsuPlugin`):</strong> GraphQL anime/manga search and user list sync</li>
        <li><strong>Anime Emotes &amp; GIFs (`AnimeEmotesPlugin`):</strong> Interactive emoji, sticker, and reaction GIF picker</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <ul>
        <li><strong>Versus Arena (`VersusPlugin`):</strong> Interactive character and series matchup voting battles</li>
        <li><strong>Passkeys (`PasskeyPlugin`):</strong> Passwordless WebAuthn biometric sign-in</li>
        <li><strong>Adult Content Guard (`AdultContentPlugin`):</strong> +18 age verification and blur gating</li>
        <li><strong>Media Manager (`AttachmentPlugin`):</strong> AVIF/WebP image processing, presets, and CDN storage</li>
      </ul>
    </td>
  </tr>
</table>

---

## Technology Stack

- **Backend:** PHP 8.3+ / 8.4 (CLI &amp; PHP-FPM) · MariaDB 11.4+ · SQLite 3 (tests) · Redis 7.4+ (cache, Redlock, queues)
- **Web &amp; Realtime:** Nginx 1.27+ · Mercure Hub (SSE) · Meilisearch (with SQL fallback)
- **Frontend Build:** Node.js 20+ · Vite 8 · Vitest · Playwright

---

## Quick Start

### Option 1: Docker Compose (Recommended)

```bash
git clone https://github.com/randombirdeveloper/manux.git
cd manux
cp .env.example .env
docker compose up -d --build
docker compose exec app php bin/console db:migrate
docker compose exec app php bin/console db:seed
```

- Forum: `http://localhost:8080` · Admin Panel: `http://localhost:8080/admin` · Health Probe: `http://localhost:8080/healthz`

### Option 2: Local Development

```bash
composer install && npm install && npm run build
php bin/console db:migrate && php bin/console db:seed
make dev
```

---

## Testing and Quality Assurance

```bash
make check          # Full quality gate: PHPStan Level 8, PHPUnit, linters & audits
make test           # PHPUnit suite (3,300+ tests: Architecture, Unit, Feature, Integration, Extensions)
make test-js        # Vitest frontend unit tests
npm run test:e2e    # Playwright end-to-end browser tests
```

<details>
  <summary><strong>Architectural Invariants &amp; Directory Structure</strong></summary>

- **Zero Comment Rule:** `php bin/strip-comments.php --check`
- **Zero Hardcoded Text:** `php bin/audit-unlocalized-text.php --strict` (EN / TR / DE)
- **Zero Raw SQL:** `php bin/sql-audit.php --check`
- **Max 300 Lines per File:** `FileSizeLimitTest` · `declare(strict_types=1);` everywhere

```text
├── app/                   # Adapters, Application, Auth, Core, Cqrs, Database, Domain, Http, 9 Modules, 45+ Plugins, View
├── bin/                   # Console CLI (bin/console, manux) and compliance audit scripts
├── config/                # Modular configuration files
├── database/              # 180+ versioned migrations and realistic seeders
├── docs/                  # 13 architectural memory indexes, OpenAPI v3 & GraphQL schemas
├── extensions/            # 66+ platform and official extensions
├── framework/             # Zero-dependency micro-kernel
├── lang/                  # i18n dictionaries (en, tr, de)
├── public/ & resources/   # Document root and Vite 8 SCSS/JS assets
├── services/marketplace/  # Isolated Extension Marketplace microservice
├── tests/                 # 3,300+ PHPUnit, Vitest, and Playwright suites
└── themes/default/        # Twig V5 default theme
```

</details>

---

## Security &amp; Disclosure

Please report security vulnerabilities via GitHub Security Advisories or by contacting the maintainer directly.

---

## License

Released under the [MIT License](LICENSE).
