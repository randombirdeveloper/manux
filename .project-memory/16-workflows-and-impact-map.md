> Son güncelleme: 2026-09-02

# Uçtan Uca İş Akışları ve Değişiklik Etki Haritası

## 1. Genel HTTP yaşam döngüsü

`public/index.php` → `bootstrap/app.php` → config/provider kayıtları → `Router` → global `Pipeline` → route middleware'leri → controller/closure → HTML veya PSR-7 JSON response.

- Global sıra: error handling, request ID, locale, security headers, demo mode, CSRF, rate limit.
- API sıra eki: API auth (gerekiyorsa), tenant context, permission middleware.
- Web permission metadata'sı `RoutePermissionMiddleware` nesnesine çevrilir.
- Hata yolu `ErrorHandlingMiddleware`/`GlobalErrorHandler`/`ExceptionHandler` üzerinden lokalize HTML veya Problem Details döndürür.

## 2. Forum ana sayfası

`forum.index` → `ForumController::index()` → `ThreadDataProvider(limit=10)` + `CategoryDataProvider` → `PageBuilderRenderer::renderLayout('home')` → aktif home layout/component registry → HTML response.

Değişiklik etkisi: Thread/Category entity veya repository → data provider → builder component → tema CSS/JS → `WebRoutingAndControllersTest`, `PageBuilderAndDataBindingTest`, `PerformanceQueryCountTest`.

## 3. Konu görüntüleme ve web üzerinden oluşturma

- Görüntüleme: `threads.show` → `ThreadWebController::show()` → Thread bul → views artır/save → Post listesini sırala → `themes/default/threads/show.php`.
- Oluşturma: `threads.create` kategori/prefix listelerini render eder; `threads.store` form verisini doğrular, HTML escape eder, slug üretir, prefix auto-lock/auto-pin uygular, Thread'i doğrudan persist/flush eder ve detay sayfasına yönlendirir.
- Yanıt: `posts.store` Thread varlığını kontrol eder, Post'u doğrudan persist eder ve konuya yönlendirir.

Önemli ayrım: web controller akışı CQRS `CreateThreadHandler`/`CreatePostHandler`ı kullanmaz. Web akışında `user_id=1` sabittir; CQRS akışı ise command'deki gerçek kullanıcıyı, validator'ı, locked-thread kuralını ve outbox event'ini kullanır. Bu iki yazma yolu davranışsal olarak eşdeğer değildir.

## 4. CQRS konu/ileti yazma akışı

- `CommandBus::dispatch(CreateThreadCommand)` → `CreateThreadHandler` → Validator → Thread + ilk Post → `ThreadCreatedEvent` → `OutboxDispatcher` → OutboxMessage.
- `CreatePostHandler` içerik/thread doğrular; bulunmayan Thread için `NotFoundException`, kilitli Thread için `ForbiddenException` üretir.
- Outbox processor mesajları dağıtıp processed/failed durumunu günceller; webhook/search gibi devam işleri Queue'ya aktarılabilir.

Etki dosyaları: `app/Cqrs/Commands/Create*`, `Domain/Entities/{Thread,Post,OutboxMessage}`, `Events/ThreadCreatedEvent`, `Cqrs/Outbox/*`, queue jobs. Testler: `CqrsAndOutbox*`, `QueueJobsTest`, `DomainEventsTest`.

## 5. Web kimlik doğrulama

- Login: email ile User bul → `password_verify` → session `user_id`, `username`, `role` → forum yönlendirmesi.
- Register: zorunlu alanlar + benzersiz email → ayarlardan default role → User kaydı (`PASSWORD_BCRYPT`) → session aç → forum yönlendirmesi.
- Logout: üç session anahtarını temizler.
- 2FA, honeypot ve OAuth ayrı eklenti/middleware/controller akışlarıdır; temel web login controller'ı bunları kendi içinde yürütmez.

Etki: `AuthWebController`, User/Role, SettingsSchemaManager, session/RBAC middleware, login/register temaları ve `WebAuthControllerTest`, `AuthFlowTest`, `AuthRbacPolicyTest`.

## 6. API principal ve izin akışı

Request → `ApiAuthMiddleware` bearer/JWT/PAT doğrulama → principal request attribute'ları → `TenantContextMiddleware` → `ApiPermissionMiddleware` → `PrincipalAuthorizationInterface` → `EntityManagerPrincipalAuthorization` → role/permission veya token scope sonucu → API controller.

- Sadece imzanın doğrulanması principal varlığı olmadan yeterli değildir.
- Personal access token abilities/scope, rota permission'ını kapsamalıdır; wildcard desteklenir.
- Tenant header/domain çözümü `TenantResolver`/tenant middleware sınırıdır; IDOR kontrolleri tenant ve sahiplik bilgisine dayanır.

Testler: `ApiPrincipalAndScopeSecurityTest`, `ApiMutationAuthenticationTest`, `CrossTenantIdorMatrixTest`, `GranularPermissionsTest`.

## 7. OAuth hesap bağlama

`AuthOAuthWebController::redirect(provider)` → resolver → state + PKCE verifier/challenge session'a yazılır → provider authorize URL. Callback state/provider'ı doğrular → code ile profil alır → `OAuthAccountLinker` user/OAuthIdentity bağını kurar → başarılı oturum veya lokalize hata.

Provider seçimi `DefaultOAuthProviderResolver`; Google/GitHub/Discord/Facebook ayar yönetimi `Plugins/OAuthPlugins`; etkinlik `OAUTH_ENABLED` ile korunur.

## 8. Admin CRUD ve RBAC

`/admin/*` → admin auth + route permission → `Admin*Controller` → Form/Table builder veya CQRS/repository → audit → `themes/default/admin/<alan>`.

- Liste ekranları çoğunlukla `TableBuilder` pagination/bulk action kullanır.
- Yıkıcı rotalar DELETE sözleşmesine uymalıdır; bulk aksiyonlar POST kullanır.
- Rota permission metadata'sı navigation target ve controller erişimiyle tutarlı olmalıdır.
- Role/permission değişikliği `AuthServiceProvider`, RBAC engine, principal authorization, admin middleware ve hem web hem API erişimini etkiler.

Testler: `AdminRoutePermissionCoverageTest`, `DestructiveRouteMethodContractTest`, `AdminNavigationContractTest`, `Admin*Test`, `GranularPermissionsTest`.

## 9. Plugin yaşam döngüsü

`IntegrationServiceProvider` → singleton `PluginManager` → `init()` → `loadPlugins()` ile 34 dahili plugin örneği → `registerPlugin()` ile container bağları → `bootPlugins()` ile plugin migration + boot. Rota kayıt aşamasında registry'deki `plugin` alanı aktifliğe göre filtrelenir.

Attach/detach/toggle; eklentinin opsiyonel `isAttached`, `attach`, `detach`, `registerRoutes` metodlarına dayanır. Action/filter hook'ları priority sırasıyla çalışır. Plugin değişikliği PluginManager, route registry, ilgili migration, tema slot/hook ve lifecycle testlerine dokunur.

## 10. Bildirim, realtime ve mail

Domain/uygulama olayı → `NotificationManager` → tercih kontrolü → database/mail/broadcast kanalları → SMTP/Mercure/WebPush adapter'ı veya queue job.

- Mail driver disabled/log/native/SMTP olabilir.
- Mercure kapalıysa disabled publisher veya fallback davranışı provider tarafından seçilir.
- Web push ve chatbot/bot bildirimi Application Contract → Default adapter → plugin sınırındadır.

Etki: `Notifications/`, `Realtime/`, `DefaultWebPushManager`, queue jobs, `config/{mail,notifications,broadcasting}.php` ve notification/realtime testleri.

## 11. Arama ve reindex

`SearchManager::search(index,query,limit)` → sağlıklı/etkin Meilisearch driver → sonuç boş veya driver kullanılamazsa ve izinliyse SQL fallback → Thread/Post/User/Category alanlarında case-insensitive tarama. Index akışı `index/indexBatch/indexThread`; CLI `search:reindex`; async akış `IndexThreadInSearchJob`.

Arama değişikliği `SearchServiceProvider`, config, normalizer, manager, Meilisearch adapter, SQL fallback entity alanları, admin search ve search testlerini birlikte etkiler.

## 12. Medya ve attachment

Upload API/plugin controller → dosya validation/sanitization → `AttachmentService`/`DefaultMediaManager` → local veya S3-compatible storage → `ImageProcessor`/async media job → Attachment entity. Download sayacı EntityManager veya doğrudan DB güncellemesiyle artırılır; delete hem fiziksel dosyayı hem entity'yi kaldırır.

Etki: upload limit/allowlist, filesystem driver, ImageProcessor, Attachment migration/entity, public upload erişimi, `FileUploadTest`, `ThemePackageInstallerSecurityTest`.

## 13. Tema ve page builder

Layout slug → `LayoutManager`/PageLayout repository → `PageBuilderRenderer` → `PageBuilderEngine` section → row → column → widget → `ComponentRegistry` → component render. Tema seçimi `ThemeManager`; PHP template çözümü `TemplateEngine`; asset URL/SRI `AssetManifest`; hook/slot ile plugin uzantıları eklenir.

Layout veri şeması veya component adı değişirse kayıtlı layout JSON'ları, revision/export/import, builder JS, tema şablonu ve PageBuilder/Theme testleri birlikte güncellenmelidir.

## 14. Migration ve seed

`bin/console db:migrate` → `MigrationRunner` → checksum/history → idempotent `up()` → migrations tablosu. `db:rollback` batch tersine çevirir. `db:seed` → `DatabaseSeeder`, varsayılan rol/permission/ayar ve örnek veri kurar.

Released migration değiştirilmemelidir; yeni şema değişikliği yeni migration ile yapılır. Entity property, metadata snapshot, repository sorguları, seed ve schema/test contract birlikte güncellenmelidir.

## Dosya türüne göre zorunlu hafıza güncellemesi

| Değişen alan | Güncellenecek hafıza |
|---|---|
| `routes/*`, controller veya middleware | `08`, `12`, `13`, `16`; ilgili test indeksi |
| Entity/repository/migration/seed | `09`, `12`, `13`, `15`, `16` |
| Provider/config/integration | `00`, `05`, `07`, `10`, `12` |
| Plugin | `04`, `05`, `11`, `12`, route ve schema indeksi |
| Tema/component/frontend asset | `01`, `04`, `11`, gerekirse `16` |
| Test | `06`, `14`, CHANGELOG |
| Public method veya constructor | `02` (kritikse), `12`, `13` |
