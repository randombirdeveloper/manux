> Son güncelleme: 2026-09-01

# Modüller ve Sınıflar

Bu dosya, 713 bildirimin tamamını tek tek tekrar etmek yerine proje akışını belirleyen tipleri ve adlandırma kalıplarını indeksler. Ayrıntı gerektiğinde önce ilgili klasördeki eş-adlı `Interface`, `Default*`, `*Handler` ve test dosyasını açın.

| Class/Modül | Dosya yolu | Sorumluluk | Önemli bağımlılıklar / metodlar |
|---|---|---|---|
| `App` | `app/Core/App.php` | HTTP isteğini router ve global pipeline üzerinden yürütür. | `handle(request)`, Container, `Pipeline`, `Router`, `Translator` |
| `Container` | `app/Core/Container.php` | Reflection tabanlı DI/singleton çözümleme. | `bind`, `singleton`, `instance`, `get`; service provider bağları |
| `Config` / `ServiceProvider` | `app/Core/` | Config yükleme ve provider altyapısı. | `config/*.php`, `app/Providers/*` |
| `FeatureRegistry` / `FeatureDiscoverer` | `app/Core/Features/` | Sıfır-konfigürasyon dinamik modül ve eklenti keşfi ve otonom kayıt. | `discover`, `registerFeatures`, `getManifests`, `getProvider` |
| Çekirdek Yönlendirme Sözleşmeleri | `app/Core/Routing/Contracts/` | Dil politikası ve parametre dönüşüm arayüzleri. | `RouteLocalizationPolicyInterface`, `RouteParameterTransformerInterface` |
| Otonom Modüller | `app/Modules/<Ad>/` | Otonom modül sınırları (`Forum`, `IdentityAccess`, `Engagement`, `Messaging`, `Experience`, `Operations`, `Moderation`, `Discovery`). | `*ServiceProvider`, `FeatureProviderInterface`, `manifest()` |
| `Router` | `app/Http/Router.php` | HTTP metodu/path eşleştirme, middleware ve reflection ile argüman bağlama. | `get/post/put/delete/patch`, `handle`, `dispatchHandler`; route registry |
| PSR-7 tipleri | `app/Http/Psr7*.php` | Request/response/URI adaptasyonu. | Router ve tüm controller'lar |
| Middleware zinciri | `app/Http/Middlewares/*.php` | Hata, request ID, locale, güvenlik başlıkları, CSRF, limit, auth, tenant ve idempotency uygular. | `Pipeline`; `MiddlewareInterface` |
| Web controller'ları | `app/Http/Controllers/Web/*.php` | Forum, konu, kategori, profil, oturum/OAuth ve page-builder HTML akışları. | `TemplateEngine`, CQRS, repository/EntityManager |
| Admin controller'ları | `app/Http/Controllers/Admin/*.php` | Yönetim ekranlarının CRUD, bulk-action ve ayar akışları. | RBAC middleware, `TableBuilder`, `FormBuilder`, tema admin şablonları |
| API controller'ları | `app/Http/Controllers/Api/{V1,V2,V3}/*.php` | JSON API kaynakları; V1 kapsamlı, V2 sürüm bilgisi, V3 taban/konu akışı. | `ApiAuthMiddleware`, `ApiPermissionMiddleware`, `ApiVersionMiddleware` |
| Sistem uçları | `HealthController`, `MetricsController`, `SwaggerUiController`, `GraphQLController` | Health/readiness/metrics, OpenAPI UI ve GraphQL isteği. | `app/Http/Controllers/`, `app/GraphQL/` |
| `EntityManager` | `app/Database/EntityManager.php` | Custom ORM: persist, identity map, hydrate, sorgu ve transaction. | `persist/remove/flush/find/findBy/transactional`; `Connection`, entity metadata |
| DB altyapısı | `app/Database/{Connection,MigrationRunner,MigrationDatabase,Schema/*}.php` | PDO/MariaDB/SQLite erişimi, migration ve şema DSL'i. | `database/migrations/`; `MemoryPdo*` test desteği |
| Domain entity'leri | `app/Domain/Entities/*.php` | Forumun kalıcı iş nesneleri. | User, Role/Permission, Category, Thread/Post, Poll, Tag, Vote, Bookmark, Conversation, Notification, Report, Webhook, Audit/Outbox, tema/ayar varlıkları |
| Value object/enum/specification | `app/Domain/{ValueObjects,Enums,Specifications}/` | E-posta/slug/içerik/reputation doğrulamaları; durum/rozet/sosyal enumları; spam/aktiflik birleşik kuralları. | Entity'ler, validation, moderation |
| Repository portları | `app/Domain/Repositories/*.php` | Kalıcı erişim sözleşmeleri. | `RepositoryInterface` uzantıları; Infrastructure adapter'ları |
| `EntityManager*Repository` | `app/Infrastructure/Persistence/` | Repository portlarını custom ORM ile uygular. | User, Thread, Post, Role, Category, Tag, Vote, Token vb.; `EntityManager` |
| `CommandBus` / `QueryBus` | `app/Cqrs/{CommandBus,QueryBus}.php` | Komut işleyiciyi çağırır; komut audit kaydı yapabilir. | `register`, `dispatch` / `ask`; Container, EntityStore |
| CQRS command handlers | `app/Cqrs/Commands/**` | Badge, category, conversation, post/thread, role, settings, tag, token, vote/bookmark/subscription/prefix değişiklikleri. | Eş-adlı command, repository/EntityManager, Outbox |
| CQRS queries/outbox | `app/Cqrs/{Queries,Outbox,Projections}/` | Liste/detay sorguları, olayların güvenilir dışa aktarımı ve thread projection. | `OutboxDispatcher`, `OutboxProcessor` |
| `PluginManager` | `app/Plugins/PluginManager.php` | Eklentileri kaydeder, aktiflik/attach/detach, migration, rota ve action/filter hook'larını yönetir. | `PluginInterface`, `registerPlugin`, `bootPlugins`, `toggle`, `addAction/applyFilters` |
| Eklentiler | `app/Plugins/<Ad>Plugin/` | Ayrı özellik paketleri: ek, rozet, DM, newsletter, OAuth, anket, profil, SEO, 2FA, web-push, webhook vb. | PluginManager, route registry, theme slots/hooks |
| `TemplateEngine` / `ThemeManager` | `app/View/{TemplateEngine,ThemeManager,ThemeCustomizer}.php` | Tema seçimi, PHP görünümü render etme ve özelleştirme. | `render`, `themes/default/` |
| UI komponent/builder | `app/View/{Components,PageBuilder,DataBinding,Theme}/` | Yeniden kullanılabilir HTML, dinamik sayfa düzeni, veri bağlama, tema paket/market/derleme/hook işlemleri. | `ComponentRegistry`, `PageBuilderEngine`, `LayoutManager` |
| `Queue` / `Worker` | `app/Queue/` | Sync/file/Redis işler, retry ve failed jobs; heartbeat üretir. | `Worker::work/processNextJob`, `Job`, `PhpJobSerializer`, `DeliverWebhookJob` vb. |
| Arama | `app/Search/` | Meilisearch indeks/sorgu; SQL fallback ve normalize işlemi. | `SearchManager`, `MeilisearchDriver`, `SearchNormalizer` |
| Realtime/notification | `app/{Realtime,Notifications}/` | Mercure yayınları, presence/channel yetkisi, mail/database/broadcast/web-push bildirimleri. | `BroadcastManager`, `MercureDriver`, `NotificationManager` |
| Güvenlik | `app/Security/` | Session/JWT destekleri, XSS/SQL/path/upload koruması, audit, GDPR, honeypot, IDOR ve rate limit. | `SlidingWindowRateLimiter`, `AuditLogger`, `XssFilter` |
| Harici adapter servisleri | `app/Infrastructure/Services/` | Application Contracts için default implementasyonlar. | Search, media, backup, firewall, audit, realtime, rich editor, web-push, chatbot/AI vb. |
| Sağlayıcılar | `app/Providers/*.php` | Database, queue, search, auth, mail, logging, realtime/monitoring ve integration binding'lerini kurar. | `config/providers.php` |
| `Translator` | `app/I18n/Translator.php` | en/tr/de kataloglarını, placeholder ve çoğulları çözer. | `__`, `trans`, `trans_choice`; `lang/` |

## Kritik ilişki akışı

`public/index.php` → `bootstrap/app.php` → provider'lar/Container → `routes/route_registry.php` → Router + middleware → controller → CQRS veya repository portu → Infrastructure adapter/EntityManager → DB/outbox/queue → template/API response.

## Alan envanteri

- `Domain/Entities`: 34 çekirdek varlık; kullanıcı/rol/izin, forum içeriği, etkileşim, mesajlaşma, denetim, token ve tema/ayar modelleri.
- `Cqrs`: 81 tip; create/update/delete/toggle komutları ile okuma sorgularını ayırır.
- `Http`: 105 tip; 40+ admin controller, 25+ V1 API controller, web controller'ları ve middleware'ler.
- `Plugins`: 31 eklenti kökü; eklentiye ait controller/service/entity sayıları bu toplamın dışındaki destek tipleridir.
