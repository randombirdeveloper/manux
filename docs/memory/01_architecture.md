# 1. Sistem Mimarisi, Çalışma Zamanı (Runtime) Akışı ve Kalite Kapıları


### 1.1 Teknoloji Yığını ve Temel Prensipler
- **Dil ve Çalışma Zamanı**: PHP 8.3+ (`declare(strict_types=1);` tüm dosyalarda zorunlu), MariaDB 11.4+ (Prod/Dev) & SQLite (Test/Memory), Redis (Önbellek, Kuyruk, Redlock), Meilisearch (Tam metin arama), Mercure (Gerçek zamanlı SSE), S3 Uyumlu Depolama.
- **Mimari Desenler**: Hexagonal Architecture (Ports & Adapters), Modüler DDD (9 Bounded Context Modülü), CQRS (`CommandBus` & `QueryBus`), Transactional Outbox Pattern, Manifest v3/v4 Eklenti & Tema Sistemi (`Framework\Engine\BootCoordinator`), Multi-Tenancy (`TenantContext` & `TenantResolver`), Çoklu Dil (`en`, `tr`, `de`).
- **Şablon ve Frontend**: Twig 3.14+ (`ThemeV5` motoru, sıfır PHP şablonu, yalnızca `.twig`), Vite 8, HTMX 4.0.0 (View Transitions, yerleşik morph, preload, hx-head), TipTap 3.31 (Zengin metin editörü), SweetAlert2 (`data-swal-*` / `data-confirm` dataset tabanlı bildirimler).

### 1.2 HTTP ve CLI Çalışma Zamanı (Runtime) Yaşam Döngüsü
1. **HTTP Giriş (`public/index.php` / `server.php`)**:
   - `bootstrap/app.php` üzerinden `App\Core\Bootstrap\ApplicationBootstrap::createHttpKernel()` çağrılır.
   - `App\Adapters\Extension\AppBootCoordinatorFactory` ile `Framework\Engine\BootCoordinator` başlatılır; `extensions/platform`, `app/Modules`, `app/Plugins`, `extensions/official`, `extensions/local` ve `themes` manifestleri (`extension.json`) keşfedilir, topolojik bağımlılık sırasına göre sıralanır (`SnapshotCacheService` ile önbelleklenir) ve `ServiceProvider` sınıfları kaydedilir.
   - `App\Http\HttpKernel` gelen isteği `Psr7Request` olarak alır, `PipelineFactory` ve `LazyMiddleware` aracılığıyla PSR-15 middleware zincirinden (`Early` -> `Routing` -> `Auth` -> `Handler`) geçirir ve `Router` üzerinden ilgili Controller veya CQRS Handler'a yönlendirir.
2. **CLI Giriş (`bin/console`, `bin/manux`, `manux`)**:
   - `ApplicationBootstrap::createConsoleKernel()` ile `App\Console\Kernel` ve `App\Console\CoreCommandMap` yüklenir.

---
