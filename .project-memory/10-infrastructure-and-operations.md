> Son güncelleme: 2026-09-01

# Altyapı ve Operasyon Ayrıntıları

## Konfigürasyon haritası

| Dosya | Sahip olduğu çalışma zamanı davranışı |
|---|---|
| `config/app.php` | Uygulama adı/ortam/debug/URL/key, UTC ve varsayılan-fallback locale |
| `config/api.php` | API v1 prefix/rate limit, deprecation ve v2 meta bilgisi |
| `config/auth.php` | JWT HS256 TTL ve session guard, password reset expiry/throttle |
| `config/broadcasting.php` | Mercure driver, URL, public URL, JWT secret, insecure anahtarı |
| `config/cache.php` | Redis veya file cache; Redis host/port/password |
| `config/cors.php` | Origin, HTTP method/header, exposed header ve credential kuralları |
| `config/database.php` | MariaDB/SQLite bağlantısı, utf8mb4 ve varsayılan bağlantı |
| `config/filesystems.php` | Local veya S3-compatible disk, AWS/endpoint ayarları |
| `config/graphql.php` | GraphQL etkinlik bayrağı |
| `config/logging.php` | File log kanalı, yol ve seviye |
| `config/mail.php` | Disabled/SMTP mail driver ve gönderici ayarları |
| `config/media.php` | Maksimum upload, uzantı allowlist ve thumbnail ölçüleri |
| `config/notifications.php` | Mail/database/broadcast notification kanalları |
| `config/queue.php` | Sync/Redis queue, allowlist job sınıfları, failed-job tablosu |
| `config/search.php` | SQL/Meilisearch seçimi ve fallback davranışı |
| `config/security.php` | Rate-limit, CSRF ve CSP/HTTP header değerleri |
| `config/tenancy.php` | Tenant header, default tenant ve domain mapping |
| `config/providers.php` | Başlangıçta kaydedilen dokuz service provider |

## Bağlayıcılar ve adapter sınırı

| Port/sözleşme alanı | Production bağlanımı |
|---|---|
| Repository portları | `DatabaseServiceProvider` → `EntityManager*Repository` ve EntityManager |
| Yetkilendirme/OAuth | `AuthServiceProvider` → `RbacEngine`, `EntityManagerPrincipalAuthorization`, OAuth resolver/account linker |
| HTTP/S3 | `IntegrationServiceProvider` → `CurlHttpClient`, local veya `S3CompatibleDriver` |
| Search | `SearchServiceProvider` → `SearchManager` + Meilisearch/SQL fallback |
| Queue | `QueueServiceProvider` → sync/file/Redis queue, PHP serializer, heartbeat |
| Broadcast | `BroadcastServiceProvider` → `BroadcastManager`/Mercure ya da disabled publisher |
| Mail/log/monitor | İlgili provider'lar → SMTP driver, PSR logger, `SystemReadinessProbe` |
| Uygulama servis portları | `IntegrationServiceProvider` → media, backup, firewall, maintenance, AI moderation, similar topic, chatbot, web push, realtime, rich editor, DM, theme marketplace |

## Queue ve arka plan işler

| Job | İşlev |
|---|---|
| `DeliverWebhookJob` | Webhook teslimatını yürütür. |
| `DispatchWebhookJob` | Webhook dağıtımını başlatır. |
| `GenerateSitemapJob` | Sitemap üretir. |
| `IndexThreadInSearchJob` | Konuyu arama indeksine gönderir. |
| `ProcessMediaUploadJob` | Medya işleme/thumbnail akışını yürütür. |
| `SendEmailNotificationJob` | Bildirim e-postası gönderir. |
| `SendMailJob` | Genel e-posta gönderir. |

`Worker`, `work()` döngüsü veya `processNextJob()` ile çalışır; başarısız işleri kaydeder, retry/purge sunar ve heartbeat yazar. Serializer, `config/queue.php` allowlist'i dışında sınıf yüklememelidir.

## CLI komut yüzeyi

| Komut | İş |
|---|---|
| `make:controller`, `make:entity`, `make:migration`, `make:plugin` | Kaynak iskeleti üretir. |
| `plugin:manage` | Eklenti yaşam döngüsü yönetimi. |
| `db:migrate`, `db:rollback`, `db:schema-inspect`, `db:seed` | Veritabanı işletimi ve şema denetimi. |
| `cache:clear` | Cache temizler. |
| `queue:work`, `queue:retry` | Kuyruk tüketir/başarısız işi yeniden dener. |
| `search:reindex` | Arama indeksini yeniden kurar. |
| `backup:run` | Yedek alır. |
| `layout:export`, `layout:import` | Page-builder düzenlerini taşır. |
| `theme:compile` | Aktif tema CSS'sini derler. |
| `generate:apidocs` | OpenAPI dokümantasyonunu üretir. |

Komut girişi `bin/console`dur; `--lang=<locale>` CLI çeviri dilini değiştirir.

## Konteyner/topoloji

`docker-compose.yml`: `app` (PHP), `web` (Nginx:8080), `queue_worker`, `mariadb` (3306), `redis` (6379), `meilisearch` (7700), `minio` (9000/9001), `mercure` (3000), `mailpit` (8025/1025) ve `phpmyadmin` (8081). Uygulama/worker aynı çalışma ağacını volume olarak bağlar; app MariaDB ve Redis healthcheck'lerine bağlıdır.

## Operasyon riskleri

- Üretimde `APP_DEBUG=false`, güçlü `APP_KEY`/DB/Mercure/Meilisearch sırları ve güvenli CORS/HTTPS değerleri şarttır.
- Docker tanımındaki `latest` imajları (phpMyAdmin/MinIO) tekrarlanabilir dağıtımı zayıflatır.
- MariaDB, Redis, Meilisearch, MinIO, Mercure ve Mailpit gerçek servis bağımlılıklarıdır; unit testler bunları doğrudan kullanmamalıdır.
