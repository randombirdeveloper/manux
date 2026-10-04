> Son güncelleme: 2026-10-04

# Genel Bakış

Manux, çok kiracılı (multi-tenant), çok dilli bir forum framework'üdür. Forum/kategori/konu/ileti akışına; RBAC, moderasyon, bildirim, medya, arama, yönetim paneli ve eklenti ekosistemini ekler. HTTP katmanı kendi PSR-7/PSR-15 uyumlu router ve middleware zincirini kullanır; iş kuralları Domain, CQRS ve repository/adapter katmanlarına ayrılmıştır.

Web arayüzü `themes/default/` PHP şablonlarından üretilir. REST API `/api/v1`, `/api/v2` ve `/api/v3` alanlarını; ayrıca şema tabanlı GraphQL (`/graphql`), health/readiness/metrics uçlarını sunar. Rotanın gerçek kaynağı `routes/route_registry.php`'dir.

## Teknoloji yığını

| Alan | Teknoloji |
|---|---|
| Dil/çalışma zamanı | PHP >=8.3, `strict_types=1`, Composer PSR-4 (`App\\`, `Plugins\\`) |
| Mimari | DDD (8 modül), hexagonal/ports-adapters, CQRS, Outbox, repository pattern |
| HTTP | Şirket içi `Router`, `Psr7Request/Response`, `Pipeline`; RFC 9457 Problem Details; PSR HTTP/Container/Event/Cache/Log paketleri |
| Veri | MariaDB 11.4.5 (varsayılan), testte SQLite/memory PDO; custom `EntityManager`/metadata |
| Asenkron | Sync, file veya Redis kuyruk; worker ve failed-job kayıtları |
| Önbellek | Redis 7.4.2 veya dosya; PSR-6 / PSR-16 havuzu |
| Arama/realtime/storage | Meilisearch 1.6.2 (SQL fallback), Mercure 0.16.2, S3-uyumlu depolama/MinIO, AVIF/WebP desteği |
| Sunum | PHP templates, Vite tema yapılandırması (manualChunks split), vanilla JS, Design Tokens |
| Test/kalite | PHPUnit 10.5 (3,200+ test), PHPStan Level 8 (0 hata), Contract/Regression test suite, Comment Guard (0 yorum) |

## Giriş noktaları ve çalıştırma

| Amaç | Dosya/komut |
|---|---|
| HTTP uygulaması | `public/index.php` → `bootstrap/app.php` → `App\\Core\\App` |
| Rotalar | `routes/route_registry.php`; kayıt kodu `routes/web.php`, `routes/api.php` |
| CLI | `bin/console` → `App\\Console\\Kernel` |
| Varlık derleme | `npm run build` veya `php bin/build-assets.php`; `node scripts/build-tokens.js` |
| Yerel sunucu | `make dev` (`php -S 0.0.0.0:8000 -t public/`) |
| Migrasyon/seed | `make migrate`, `make seed` |
| Test | `php tests/runner.php --parallel` veya `make test`; `make check` tüm kalite kapıları |
| Konteynerler | `docker-compose.yml`: PHP, Nginx, MariaDB, Redis, Meilisearch, MinIO, Mercure, Mailpit ve kuyruk worker |

## Konfigürasyon ve ortam değişkenleri

Konfigürasyon dosyaları `config/*.php`, başlangıç sağlayıcıları `config/providers.php`, opsiyonel çalışma zamanı dosyası `.env`dir. Başlıca anahtarlar: `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY`, `JWT_SECRET`; `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`; `CACHE_DRIVER`, `REDIS_HOST`, `REDIS_PORT`, `REDIS_PASSWORD`; `QUEUE_DRIVER`; `SEARCH_DRIVER`, `SEARCH_FALLBACK_TO_SQL`, `MEILISEARCH_HOST`, `MEILISEARCH_KEY`; `FILESYSTEM_DRIVER`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_ALLOW_INSECURE`; `BROADCAST_DRIVER`, `MERCURE_*`; `MAIL_*`; `CORS_ALLOWED_ORIGINS`; `TENANCY_ENABLED`; `GRAPHQL_ENABLED`; `OAUTH_ENABLED`; `DEMO_MODE`; `LOG_CHANNEL`, `LOG_LEVEL`.

## Hızlı bağlam

- Container servis bağlarını sağlayıcılarla kurar; `IntegrationServiceProvider` ve `LegacyRepositoryAliasRegistrar` uygulama sözleşmelerini modüler domain repository'lerine bağlar.
- `PluginManager`, eklenti yaşam döngüsünü, migration'larını, eklenti rota ve hook'larını yönetir.
- Projede 8 DDD modülü (`Discovery`, `Engagement`, `Experience`, `Forum`, `IdentityAccess`, `Messaging`, `Moderation`, `Operations`), 66 eklenti ve 3,200+ test bulunmaktadır.
