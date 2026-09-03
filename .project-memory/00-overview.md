> Son güncelleme: 2026-09-01

# Genel Bakış

Manux, çok kiracılı (multi-tenant), çok dilli bir forum uygulamasıdır. Forum/kategori/konu/ileti akışına; RBAC, moderasyon, bildirim, medya, arama, yönetim paneli ve isteğe bağlı eklentileri ekler. HTTP katmanı kendi PSR-7/PSR-15 uyumlu router ve middleware zincirini kullanır; iş kuralları Domain, CQRS ve repository/adapter katmanlarına ayrılmıştır.

Web arayüzü `themes/default/` PHP şablonlarından üretilir. REST API çoğunlukla `/api/v1`, sürüm kontrolü için `/api/v2` ve yeni `/api/v3` alanlarını; ayrıca GraphQL, health/readiness/metrics uçlarını sunar. Rotanın gerçek kaynağı `routes/route_registry.php`'dir.

## Teknoloji yığını

| Alan | Teknoloji |
|---|---|
| Dil/çalışma zamanı | PHP >=8.3, `strict_types=1`, Composer PSR-4 (`App\\`, `Plugins\\`) |
| Mimari | DDD, hexagonal/ports-adapters, CQRS, Outbox, repository pattern |
| HTTP | Şirket içi `Router`, `Psr7Request/Response`, `Pipeline`; PSR HTTP/Container/Event/Cache/Log paketleri |
| Veri | MariaDB 11 (varsayılan), testte SQLite/memory PDO; custom `EntityManager`/metadata |
| Asenkron | Sync, file veya Redis kuyruk; worker ve failed-job kayıtları |
| Önbellek | Redis veya dosya; PSR-6 havuzu |
| Arama/realtime/storage | Meilisearch (SQL fallback), Mercure, S3-uyumlu depolama/MinIO |
| Sunum | PHP templates, Vite tema yapılandırması, Tailwind CSS 3.4.17, vanilla JS |
| Test/kalite | PHPUnit 10.5, PHPStan 2.2, PHP-CS-Fixer 3.40; özel test runner |

## Giriş noktaları ve çalıştırma

| Amaç | Dosya/komut |
|---|---|
| HTTP uygulaması | `public/index.php` → `bootstrap/app.php` → `App\\Core\\App` |
| Rotalar | `routes/route_registry.php`; kayıt kodu `routes/web.php`, `routes/api.php` |
| CLI | `bin/console` → `App\\Console\\Kernel` |
| Varlık derleme | `npm run build` veya `php bin/build-assets.php`; tema için `make theme-compile` |
| Yerel sunucu | `make dev` (`php -S 0.0.0.0:8000 -t public/`) |
| Migrasyon/seed | `make migrate`, `make seed` |
| Test | `php tests/runner.php` veya `make test`; `make check` şu an test hedefidir |
| Konteynerler | `docker-compose.yml`: PHP, Nginx, MariaDB, Redis, Meilisearch, MinIO, Mercure, Mailpit ve kuyruk worker |

## Konfigürasyon ve ortam değişkenleri

Konfigürasyon dosyaları `config/*.php`, başlangıç sağlayıcıları `config/providers.php`, opsiyonel çalışma zamanı dosyası `.env`dir. Başlıca anahtarlar: `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`; `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`; `CACHE_DRIVER`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`; `QUEUE_DRIVER`; `SEARCH_DRIVER`, `SEARCH_FALLBACK_TO_SQL`, `MEILISEARCH_HOST`, `MEILISEARCH_KEY`; `FILESYSTEM_DRIVER`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_ALLOW_INSECURE`; `BROADCAST_DRIVER`, `MERCURE_*`; `MAIL_*`; `CORS_ALLOWED_ORIGINS`; `TENANCY_ENABLED`; `GRAPHQL_ENABLED`; `OAUTH_ENABLED`; `DEMO_MODE`; `LOG_CHANNEL`, `LOG_LEVEL`.

## Hızlı bağlam

- Container servis bağlarını sağlayıcılarla kurar; `IntegrationServiceProvider` uygulama sözleşmelerini altyapı adapter'larına bağlar.
- `PluginManager`, eklenti yaşam döngüsünü, migration'larını, eklenti rota ve hook'larını yönetir.
- Kaynakta 717 PHP dosyası, 713 uygulama tipi + 1 harici örnek plugin tipi ve 233 test dosyası tespit edilmiştir. Ayrıntılı navigasyon için `08`–`17` numaralı hafıza dosyalarına bakın; `vendor`, `.git`, derleme ve çalışma zamanı verileri analiz dışıdır.
