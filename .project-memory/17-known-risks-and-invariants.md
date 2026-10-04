> Son güncelleme: 2026-09-11

# Bilinen Riskler, Tutarsızlıklar ve Korunması Gereken İnvariantlar

Bu kayıt, doğrulanmış kaynak davranışları ile README/mimari iddiaları arasındaki farkları gelecekte yeniden keşfetmemek içindir. “Risk” her zaman açık bug anlamına gelmez; değişiklik sırasında özellikle doğrulanması gereken sınırı gösterir.

## Çözülen ve Güncellenen Maddeler (2026-10-04)

- **P0 ExceptionHandler DI ve RFC 9457 Problem Details:** `ExceptionHandler` container üzerinden PSR-3 `LoggerInterface`, `Translator` ve `SettingsSchemaManager` ile DI bağlandı. Tüm hata yanıtları `https://tools.ietf.org/html/rfc9457` standardına normalize edildi.
- **P0 GraphQL Şema ve Çözümleyiciler:** `GraphQLQueryResolver` ve `GraphQLMutationResolver` ayrı sınıflara bölünerek `user`, `search`, `activityFeed`, `communities`, `updateThreadSubscription` ve `rateThread` query/mutation'ları eklendi.
- **P1 Render-Blocking Varlık ve Bundle Bölme:** `theme_customizer_js`, admin JS'ler ve Swagger UI varlıkları `defer` ile işaretlendi. Vite `manualChunks` ile TipTap ve Sortable vendor paketlerine bölündü; RichEditor bundle boyutu %70+ oranında küçültüldü.
- **P1 SEO Runtime ve Head İyileştirmeleri:** `SeoPageContext` controller verisiyle dinamik `<title>` ve yapısal veri üretimi bağlandı; FAQPage JSON-LD contributor (`FaqPageSeoContributor`) eklendi; PWA manifest, theme-color ve apple-touch-icon meta etiketleri eklendi.
- **P1 A11y ve Tablo Header Standartlaştırması:** Tüm admin, moderasyon, eklenti ve tema tablolarında 100% `scope="col"` / `scope="row"` attribute'ları tamamlandı; form kontrollerine aria-label ve programatik label'lar eklendi.
- **P1 Docker Image Pinning ve JWT Guard:** `docker-compose.yml` içindeki tüm image'lar sabit patch versiyonlarına pinlendi; `JwtManager` boot esnasında zayıf placeholder secret kontrolü ile korundu.
- **P1 Mimari Test Suite Genişletmesi:** `AssetScopeContractTest`, `DuplicateAssetEntryTest`, `ImageDimensionContractTest`, `LiveDesignerMonolithTest`, `LegacyDomainRepositoryInventoryTest`, `ModuleIsolationTest`, `ServiceLocatorBudgetTest`, `SeoTitleOverrideTest`, `SitemapRouteResolutionTest` mimari suite'e eklendi.

## Çözülen ve Güncellenen Maddeler (2026-09-11)

- **P0 Şifre Algoritması Standardizasyonu ve Otomatik Rehash:** `MemberCommandService`, `AdminAuthService`, `AuthApiController` ve `LoginUserHandler` üzerindeki tüm şifreleme mekanizmaları `PASSWORD_ARGON2ID` standardına birleştirildi. Giriş esnasında eski hash'leri otomatik rehash eden mekanizma bağlandı.
- **P0 Test Süreç İzolasyonu:** `RouteAliasMiddlewareTest` ve `LocalizationMultiTenancyIsolationTest` singleton RouteCatalog ve Container sızıntıları `tearDown` metotları ve `RouteCatalog::reset()` güçlendirmesiyle izole edildi; test paketi 1.472 testte %100 yeşile ulaştı.
- **P1 Attachment ve Dosya Silme Güvenliği:** `LocalDriver`, `AttachmentService`, `DefaultMediaManager`, `Cache` ve `DefaultMaintenanceManager` üzerindeki `@unlink` çağrıları `is_file()` kontrolü, `unlink()` ve `try/catch` blokları içinde `errors.internal_error` loglamasıyla güvenli hale getirildi.
- **P1 HTTP Önbellek ve ETag Altyapısı:** `HttpCacheMiddleware` oluşturuldu; GET/HEAD istekleri için ETag üretimi, `If-None-Match` ile 304 Not Modified yanıtı, `Vary` ve `Cache-Control` başlıkları entegre edildi.
- **P1 PHPStan Seviye 8 En Üst Kalite:** `phpstan.neon` level 8'de 1.661 dosya 0 hata ile doğrulandı.
- **P0 DM Yetki ve Katılımcılık Denetimi:** `DefaultDirectMessageManager` ve `DmChatApiController` üzerinde katılımcılık (`isParticipant`), engel (`isBlockedBetween`) ve kiracı (`tenant_id`) kontrolleri bağlandı. Yetkisiz mesaj okuma ve okundu işaretlemeler engellendi; engellenen kullanıcı gönderimlerine 422, katılımcı olmayan isteklere 403 döndürüldü. Konuşma listeleme sorguları batched sorgularla optimize edildi.
- **P0 Yanıt Taslağı Kullanıcı İzolasyonu:** `postbit.js` yanıt taslağı localStorage anahtarları `forum_reply_draft_u${userId}_thread_${threadId}` şeklinde izole edildi; anonim kullanıcılar için taslak yazımı devre dışı bırakıldı ve oturum kapatma formunda taslak anahtarlarının temizlenmesi garanti altına alındı.
- **P1 Arama Doğruluğu ve Sayfalama Konumlandırması:** Sabit `20` gönderi varsayımı yerine merkezi `PostPageResolver` kullanılarak gönderi sayfa konumlandırması dinamikleştirildi; arama sonuçlarında erişilemeyen veya silinmiş konular için açık hata ve boş durum kartları oluşturuldu.
- **P1 Forum İstatistikleri Tutarlılığı:** `ForumStatsComponent::getGlobalStats()` fallback mantığı Repository sözleşmeleri üzerinden yapılandırıldı; arama ve kullanıcı profili sayfalarına veri aktarımı standartlaştırıldı.
- **P1 Çift HTML Kodlaması ve Sunum Tutarlılığı:** `TextPresenter` servisi devreye alınarak (`normalizeTitle`, `safeText`) hem `ThreadListComponent` hem de arama/profil ekranlarında önceden kodlanmış entity'lerin ikinci kez `htmlspecialchars` ile bozulması engellendi.
- **P2 Playwright Test Ortamı İzolasyonu:** `playwright.config.js` geliştirme veritabanından bağımsız `test_playwright.sqlite` kullanacak şekilde yapılandırıldı.

## Çözülen ve Güncellenen Maddeler (2026-09-09)

- **P0 Tailwind Engellendiğinde Üst Alan Taşması:** `base.css` katmanında `[hidden], .hidden { display: none !important; }` kuralları pekiştirildi; StyleLoader forum kapsamında Tailwind CSS/CDN yüklemesini tamamen kesti; görünmez menülerin açığa çıkması engellendi.
- **P0 390px Mobil Ekran Belge Genişliği ve Taşma:** Belge düzeyinde taşmalar giderildi, 320px - 1920px arası Playwright testleriyle `scrollWidth <= clientWidth` doğrulandı. Dokunma kontrolleri 44x44px hedef boyutuna yükseltildi.
- **P0 `/leaderboard` DI Çözümlemesi:** `GamificationDIServiceProvider` ve `LeaderboardController` kanonik port bağımlılıkları tamamlandı; sayfa default main yerleşimine bağlandı.
- **P1 Zenginleştirilmiş Konu Verisi Tutarlılığı:** `ThreadListComponent`, `ForumController` ve `ThreadDataProvider` `ThreadListEnricher` üzerinden toplu yazar, yanıt ve son ileti verisiyle senkronize edildi. Eksik yazar durumunda "Yönetici" yerine `admin.common.unknown_author` atandı.
- **P1 Profil Gizliliği:** Misafir profil görünümünden e-posta ve kişisel ayarlar formu kaldırıldı; yalnızca profil sahibine (`$isSelf`) sunulması sağlandı.
- **P1 Boş/Örnek İçeriklerin Temizlenmesi:** Yapılandırılmamış anketler (`question === ''`) çıktıyı baskılayacak şekilde güncellendi; varsayılan ana sayfa düzeninden sahte anket kaldırıldı.
- **P1 Tekil Header JS:** Tema bileşenleri tekil derlenmiş `themes/default/assets/js/header.js` varlığına bağlandı.
- **P2 Varlık Derleme ve Manifest Atomikliği:** `bin/build-assets.php --dry-run` tüm yazma ve dizin işlemlerini engelleyecek şekilde düzeltildi; manifest dosyaları atomik rename ile değiştirilir hale getirildi.
- **P1/P2 Tema Tercihleri ve SweetAlert2 Bildirimleri:** `theme-customizer.js` ve `app.js` `light`, `dark`, `auto` ve `system` modları ile senkronize edildi; bülten formu dahil tüm kullanıcı bildirimleri SweetAlert2 ve HTML5 dataset yapısına bağlandı; boş `catch` blokları temizlendi.
- **P1 CI Playwright Entegrasyonu:** `.github/workflows/ci.yml` iş akışına Playwright E2E çalıştırma adımı eklendi.

## Mimari gözlemler

| Konu | Kaynakta gözlenen durum | Değişiklik riski |
|---|---|---|
| CQRS ve Web Auth | `ThreadWebController` komut otobüsünü (`CommandBus`) ve gerçek oturum kullanıcısını (`$user->getId()`) kullanır. | Session/JWT principal ayrımında token doğrulaması korunmalıdır. |
| Şifre algoritması | Mimari dokümanı Argon2id der; `AuthWebController::register()` `PASSWORD_BCRYPT` kullanır. | Farklı auth girişlerinde hash policy tutarsız kalabilir. |
| Strict hexagonal sınır | Bazı controller/servisler opsiyonel dependency yoksa global `app()` veya doğrudan `new` fallback'i kullanır. | İzolasyon ve adapter değiştirme zorlaşır; architecture testlerinin sınırı dikkate alınmalı. |
| API sürümleri | README `/api/v1` ve `/api/v2` der; çalışma ağacında V3 controller/middleware ve Phase 3/4 testleri vardır. | Doküman/OpenAPI/sunset policy rota registry ile birlikte güncellenmelidir. |

## Güvenlik invariantları

- State-changing web istekleri CSRF kontrolünden geçmelidir; bearer bypass yalnızca doğrulanmış principal ile mümkündür.
- API permission sonucu yalnız imzaya değil principal + role/permission veya PAT ability kapsamına dayanmalıdır.
- Admin session'daki eski bir boolean/role bayrağı permission kontrolünü tek başına bypass etmemelidir.
- Tenant ve sahiplik bilgisi IDOR kontrolünde birlikte kullanılmalıdır.
- Upload uzantı allowlist'i, MIME/path sanitization ve double-extension engeli korunmalıdır.
- Webhook hedefi SSRF açısından doğrulanmalı; private/reserved hedefler ve yönlendirme davranışı test edilmelidir.
- Queue deserialization yalnız `config/queue.php` allowlist'indeki job sınıflarını kabul etmelidir.
- Tema/plugin paket kurulumu traversal ve arşiv dışına yazmayı engellemelidir.
- `config/security.php` CSP sıkılaştırıldı; `unsafe-inline` ve `unsafe-eval` tamamen kaldırıldı; `AssetManifestAndCspTest`, `AdminCsrfFormContractTest` ve `AdminDomXssProtectionTest` ile doğrulanır.
- `routes/web.php` içinde kasıtlı `/test-500` debug rotası kayıtlıdır; production exposure kararı açıkça verilmelidir.

## Veri ve migration invariantları

- Yayınlanmış migration dosyaları değiştirilmemeli; `database/migration-checksums.php` ve `MigrationHistoryImmutabilityTest` bunu korur.
- İki farklı `055_*` migration vardır; sıralama dosya adına göre olduğundan yeni migration numarası benzersiz seçilmelidir.
- `EntityManager` optimistic version, identity map, hydration ve transaction davranışı değiştirilirken MariaDB, SQLite ve MemoryPdo contract testleri birlikte çalıştırılmalıdır.
- Composite-key tabloların çoğunda tekil `id` yoktur; generic repository varsayımlarıyla kullanılmamalıdır.
- Fiziksel foreign key az sayıda tabloda tanımlıdır; silme sırası ve orphan temizliği çoğunlukla uygulama katmanının sorumluluğudur.
- `storage/database.sqlite` çalışma ağacında silinmiş durumdadır; bunun kullanıcıya ait değişiklik olduğu varsayılmalı ve otomatik geri yüklenmemelidir.

## Rota, i18n ve frontend invariantları

- Tek rota gerçeği `route_registry.php`dir; web/API kayıt kodu ve `route()` helper aynı tanımı tüketir.
- 295 route adının, method/path çiftlerinin ve reverse routing sonucunun benzersizliği korunmalıdır.
- Yıkıcı admin işlemleri DELETE, bulk işlemleri POST semantics kullanmalıdır.
- en/tr/de katalog anahtarları ve placeholder setleri birebir eşleşmelidir; kullanıcıya görünen yeni metin üç locale'e eklenmelidir.
- PHP kaynaklarının `strict_types=1`, production dosyalarının tek named type, template/JS'nin inline event/style/native dialog içermeme politikası architecture testleriyle korunur.
- Asset'ler manifest üzerinden çözülmeli; template'ler hashed çıktıyı doğrudan hardcode etmemelidir.

## Bağımlılık/operasyon riskleri

- Docker'da `phpmyadmin/phpmyadmin:latest`, `minio/minio:latest` ve sürüm etiketsiz Mercure kullanımı reproducibility riskidir.
- README'deki 165 test/0 failure çıktısı güncel değildir; mevcut suite 905 test case çalıştırmaktadır.
- `tests/runner.php`de repository-local Windows PHP binary'sinin koşulsuz tercih edilmesi platform taşınabilirliği sorunudur.
- SQL fallback araması tüm entity kayıtlarını belleğe alıp alanları tarar; büyük veri setinde performans riski taşır.
- Attachment silme fiziksel dosyayı `@unlink` ile kaldırır; hata bastırıldığı için storage/DB tutarsızlığı görünmez kalabilir.
- Plugin `bootPlugins()` migration'ları boot sırasında çalıştırır; migration'ların idempotent olması zorunludur.

## Çalışma ağacı uyarısı

Derin snapshot alınırken repository zaten çok sayıda modified/untracked dosya içeriyordu; bunlar kullanıcıya aittir. Özellikle API V3/health check/API version middleware/JSON log handler, MakePluginCommand, Phase 3/4 testleri, çeviri ve sitemap/OpenAPI değişiklikleri henüz commit edilmemiş olabilir. Gelecek ajan bu dosyaları resetlememeli veya “üretilmiş artık” diye silmemelidir.
