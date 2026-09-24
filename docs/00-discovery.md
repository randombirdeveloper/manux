# Faz 0: Keşif ve Envanter Raporu (Discovery & Inventory)

Bu rapor, Manux Forum projesinin mevcut durumunu, dizin yapısını, bağımlılık envanterini, gerçek giriş noktalarını, istek-yanıt yaşam döngüsünü ve başlangıç test/statik analiz metriklerini doğrulanmış kanıtlarla ortaya koyar.

---

## 1. Başlangıç Durumu ve Karşılaştırma Tabanı

| Parametre | Değer / Durum | Doğrulama Yöntemi |
|---|---|---|
| **Git Taban Commit** | `a7cc03d4` (*feat(designer): enhance small elements drag-and-drop...*) | `git log -n 1 --oneline` |
| **Çalışma Ağacı** | Temiz / İzole çalışma kopyası | `git status` |
| **PHP Çalışma Ortamı** | PHP 8.5.10 (cli) (built: Sep 4 2026, Zend Engine v4.5.10, OPcache aktif) | `php -v` |
| **Proje PHP Hedefi** | PHP >= 8.3 (Platform uyumluluğu: `8.3.0`) | `composer.json` -> `require.php` |
| **Composer** | 2.x (.phar via `.tools/composer.phar`) | `php .tools/composer.phar --version` |
| **Node.js & npm** | Node.js v26.8.1 / npm v11.x | `node -v` |
| **Test Runner (PHP)** | PHPUnit 10.5.64 | `php vendor/bin/phpunit --version` |
| **Test Runner (JS)** | Vitest 4.1.11 / Playwright 1.49.1 / jsdom 25.0.1 | `npx vitest --version` |
| **Statik Analiz** | PHPStan 2.2.9 | `php vendor/bin/phpstan --version` |
| **CSS Derleyici** | Tailwind CSS v3.4.17 (JIT Mode) | `npx tailwindcss --version` |
| **Paketleyici (Bundler)** | Vite 8.3.0 / Rolldown CLI | `vite --version` |

---

## 2. Dizin ve Bağımlılık Envanteri

```text
forumm/
├── app/
│   ├── Adapters/                  # Framework ile mevcut ürün arasındaki geçiş katmanı (AppBootCoordinator, AppExtensionStateStore)
│   ├── Auth/                      # Kimlik doğrulama, JWT, oturum, OAuth2 yöneticileri
│   ├── Console/                   # CLI komutları, zamanlanmış görevler ve Kernel
│   ├── Core/                      # Çekirdek Container, ConfigLoader, Router, Pipeline, View
│   ├── Cqrs/                      # CommandBus, QueryBus ve handler'lar
│   ├── Database/                  # EntityManager, Migration Runner, Seeder motoru
│   ├── Domain/                    # Entity, Value Object, Repository arayüzleri, Domain Events
│   ├── Events/                    # Event Dispatcher ve Event Subscriber'lar
│   ├── Exceptions/                # RFC 7807 Problem Details hata sınıfları
│   ├── Gamification/              # Rozet ve itibar motoru (BadgeEngine, Reputation)
│   ├── Http/                      # PSR-7 Request/Response, Router, Controller'lar ve PSR-15 Middleware'ler
│   ├── I18n/                      # Çoklu dil çeviri motoru (Translator, LocaleManager)
│   ├── Infrastructure/            # PDO veritabanı sürücüleri, Redis adaptörleri, Dış API istemcileri
│   ├── Logging/                   # PSR-3 uyumlu Structured Logger
│   ├── Moderation/                # Spam filtresi, raporlama, küfür/kelime denetimi
│   ├── Modules/                   # 8 Core Modül (Discovery, Engagement, Experience, Forum, IdentityAccess, Messaging, Moderation, Operations)
│   ├── Outbox/                    # Güvenilir asenkron olay işleyici (Transactional Outbox Pattern)
│   ├── Plugins/                   # 53 Eklenti (Her biri extension.json manifesti taşır)
│   ├── Search/                    # Meilisearch ve SQL Fulltext arama adaptörleri
│   ├── Security/                  # Rate limiter, CSRF koruması, Honeypot, XSS Sanitizer
│   └── View/                      # ViewRegistry, Shell bileşenleri, HTML Helper'lar
├── bin/                           # Konsol ve operasyonel CLI betikleri (console, migrate, backup, sql-audit)
├── config/                        # Sistem yapılandırma dosyaları (app, auth, database, extensions, security vb.)
├── database/
│   ├── migrations/                # 129 adet sıralı veritabanı migrasyon dosyası
│   └── seeders/                   # Veritabanı başlangıç ve test veri sağlayıcıları
├── docs/                          # Teknik dokümantasyon, OpenAPI 3.0 yaml ve mimari kılavuzlar
├── framework/
│   ├── src/                       # Ürün bağımsız framework çekirdeği (Container, Engine, Contracts, Adapters)
│   └── phpunit.xml                # Framework bağımsız test paketi konfigürasyonu
├── lang/                          # i18n sözlükleri (en, tr, de)
├── public/                        # Web kök dizini (index.php, derlenmiş statik varlıklar, OpenAPI JSON)
├── storage/                       # Önbellek, loglar, geçici dosyalar ve veritabanı dosyaları
├── tests/                         # Birim, Entegrasyon, Özellik ve Frontend (Vitest) test paketleri
└── themes/
    └── default/                   # 182 adet PHP şablonu, SCSS/CSS ve JavaScript varlıkları
```

### 2.1. Uzantı Envanteri (61 Adet `extension.json`)

1. **Çekirdek Modüller (8 Adet):**
   - `app/Modules/Discovery/extension.json`
   - `app/Modules/Engagement/extension.json`
   - `app/Modules/Experience/extension.json`
   - `app/Modules/Forum/extension.json`
   - `app/Modules/IdentityAccess/extension.json`
   - `app/Modules/Messaging/extension.json`
   - `app/Modules/Moderation/extension.json`
   - `app/Modules/Operations/extension.json`

2. **İsteğe Bağlı Eklentiler (53 Adet):**
   - `AdultContentPlugin`, `AiAssistantPlugin`, `AiModeratorPlugin`, `AnalyticsDashboardPlugin`, `AnnouncementPlugin`, `AntiSpamPlugin`, `AttachmentPlugin`, `BadgePlugin`, `BlogPlugin`, `BookmarksPlugin`, `DataSaverPlugin`, `DirectMessagePlugin`, `DiscordTelegramNotifierPlugin`, `DiscoveryFeedPlugin`, `ForumOverviewPlugin`, `HoneypotAuthPlugin`, `KnowledgeBasePlugin`, `LiveInteractionsPlugin`, `MailTesterPlugin`, `MediaLibraryPlugin`, `MentionPlugin`, `MultiLanguageContentPlugin`, `MyAnimeListPlugin`, `NewsletterPlugin`, `OAuthPlugins`, `PageBuilderPlugin`, `PollPlugin`, `ProfileDecorationPlugin`, `ProfileVisitorsPlugin`, `PwaPlugin`, `ReactionsPlugin`, `RealtimeLiveStreamPlugin`, `ReputationContentConcealPlugin`, `ReputationStorePlugin`, `RichEditorPlugin`, `SavedSearchPlugin`, `SecurityEnhancementsPlugin`, `SimilarTopicDetectorPlugin`, `SiteSeoPlugin`, `SocialMediaPlugin`, `SocialRelationsPlugin`, `SpaNavigationPlugin`, `SpoilerPlugin`, `SpotlightPlugin`, `ThreadSeoPlugin`, `ThreadSubscriptionsPlugin`, `TopicDraftPlugin`, `TopicTemplatesPlugin`, `TwoFactorAuthPlugin`, `UserBlockPlugin`, `WarningSystemPlugin`, `WebhookPlugin`, `WebPushPlugin`.

### 2.2. Tema Şablon Envanteri (182 Adet PHP Dosyası)

- **Admin Şablonları (83 Adet):** `themes/default/admin/**` altında toplanmış; yönetim paneli, eklenti yöneticisi, moderasyon kuyruğu, yetki matrisi, ayarlar, veritabanı araçları ve tema tasarımcısı sayfaları.
- **Kullanıcı ve Forum Şablonları (99 Adet):** `themes/default/**` altında; forum ana sayfası, kategori görünümü, konu detay, kullanıcı profili, özel mesajlar, auth (giriş/kayıt/2FA/şifremi unuttum), bildirimler, layout'lar ve partial bileşenler.

---

## 3. Gerçek Giriş Noktaları (Entrypoints)

### 3.1. HTTP Web Girişi (`public/index.php`)
- **İşleyiş:**
  1. `APP_START_TIME` sabitini başlatır.
  2. Composer autoloader (`vendor/autoload.php`) yükler.
  3. `\App\Core\FileLoader::requireOnce('bootstrap.app')` çağrısı ile uygulamayı hazırlar.
  4. `Psr7Request::fromGlobals()` ile HTTP isteğini nesneye dönüştürür.
  5. `$app->handle($request)` ile middleware pipeline ve router üzerinden isteği işler.
  6. `$response->send()` ile HTTP durum kodu, başlıkları ve gövdesini istemciye basar.

### 3.2. CLI Komut Satırı Girişi (`bin/console`)
- **İşleyiş:**
  1. `.env` dosyasını ayrıştırır ve ortam değişkenlerini ayarlar.
  2. `new \App\Core\Container()` ile yeni bir container oluşturur.
  3. `config/providers.php` içindeki provider'ları sırayla `register()` ve `boot()` eder.
  4. `(new \App\Console\Kernel($container))->handle($argv)` ile komut çalıştırma döngüsünü tetikler.

### 3.3. Arka Plan ve Operasyonel Girişler
- **`bin/backup.php` / `bin/restore.php`:** Veritabanı yedekleme ve kurtarma aracı.
- **`bin/build-assets.php`:** CSS/JS varlıklarının hash ve manifest eşleme derleyicisi.
- **`bin/sql-audit.php`:** Veritabanı şema ve SQL güvenlik denetim betiği.
- **`bin/migrate-sanitize.php`:** Veri sanitizasyon ve migrasyon yardımcısı.

---

## 4. İstek-Yanıt Yaşam Döngüsü (Request-Response Lifecycle)

Aşağıdaki Mermaid diyagramı, gelen bir HTTP isteğinin çekirdek sistemden geçerek istemciye yanıt olarak dönmesine kadar olan tam akışını göstermektedir:

```mermaid
sequenceDiagram
    autonumber
    actor Client as İstemci / Tarayıcı
    participant SAPI as PHP Web Server (SAPI)
    participant Entry as public/index.php
    participant Boot as bootstrap/app.php
    participant Container as IoC Container
    participant Pipeline as PSR-15 Middleware Pipeline
    participant Router as FastRoute / App Router
    participant Controller as Api / Web Controller
    participant CQRS as Command/Query Bus
    participant Domain as Domain & Repositories
    participant View as Template Engine / ViewModel
    participant Emitter as Psr7Response Emitter

    Client->>SAPI: HTTP Request (GET/POST/PUT/DELETE)
    SAPI->>Entry: index.php
    Entry->>Boot: bootstrap.app yükle
    Boot->>Container: Singleton & Binding Kayıtları
    Boot->>Boot: Extension & Provider Boot (AppBootCoordinator)
    Boot->>Pipeline: Middleware Zincirini Kur
    Boot-->>Entry: App ($app) Hazır
    Entry->>Entry: Psr7Request::fromGlobals()
    Entry->>Pipeline: $app->handle($request)
    
    loop Her Middleware İçin (PSR-15)
        Pipeline->>Pipeline: SecurityHeaders -> Csrf -> RateLimit -> AuthSession -> Locale
    end

    Pipeline->>Router: matchRoute($request)
    Router->>Controller: invokeAction($params, $request)
    Controller->>CQRS: Dispatch Command / Query
    CQRS->>Domain: Execute Business Logic & Persistence
    Domain-->>CQRS: Domain Result / Entity
    CQRS-->>Controller: DTO / Domain Model
    
    alt JSON API İsteği
        Controller-->>Pipeline: JsonResponse (RFC 7807 / 200 OK)
    else HTML Web İsteği
        Controller->>View: Render View(ViewModel, Template)
        View-->>Controller: HTML String
        Controller-->>Pipeline: HtmlResponse
    end

    Pipeline-->>Entry: Final Psr7Response
    Entry->>Emitter: $response->send()
    Emitter-->>Client: HTTP Headers & Body
```

---

## 5. Güvenlik Denetimleri (Security Audits)

| Araç | Komut | Gözlenen Sonuç | Durum |
|---|---|---|---|
| **Composer Audit** | `php .tools/composer.phar audit` | `No security vulnerability advisories found.` | **TEMİZ (0 Açık)** |
| **npm Audit** | `npm audit` | `found 0 vulnerabilities` | **TEMİZ (0 Açık)** |

---

## 6. Test ve Statik Analiz Başlangıç Tabanı

| Test Paketi / Araç | Kapsam | İstatistik | Sonuç | Notlar |
|---|---|---|---|---|
| **PHPUnit** | Unit, Integration, Feature, Contract | 2.473 test, 23.860 assertion | **BAŞARILI** (Süre: ~3dk 36sn) | 2 Deprecation, 1 Skipped. Sıfır hata. |
| **Vitest (Frontend)** | JS Unit, Components, DOM | 70 test dosyası, 385 test | **BAŞARILI** (Süre: 4.11sn) | JSDOM asenkron timer kaynaklı 1 yakalanmamış navigasyon istisnası loglandı, test suite geçti. |
| **PHPStan** | Çekirdek, Modüller, Eklentiler, View | 219 hata | **219 HATA MEVCUT** | Type narrowing, nullable coalesce, argüman sayısı uyuşmazlığı. |

---

## 7. Özet Değerlendirme

1. **Sağlam Test Güvenlik Ağı:** Proje 2.473 PHPUnit ve 385 JS testi ile çok güçlü bir karakterizasyon güvenlik ağına sahiptir.
2. **Mimari Ayrışma İhtiyacı:** Framework çekirdeği ile ürün kodları arasında çift yönlü bağımlılıklar ve çift provider/boot akışları bulunmaktadır.
3. **Statik Analiz Borcu:** 219 PHPStan hatası, özellikle PSR-11 container uyumsuzlukları ve router parametre farklılıklarından kaynaklanmaktadır.
