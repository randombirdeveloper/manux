> Son güncelleme: 2026-10-10

# Hafıza Güncelleme Geçmişi

## [2026-10-10] WhatsApp Tarzı Mobil Sohbet Arayüzü, Sekmeli Navigasyon, Konsol Hata Giderimleri ve Çoklu Dil Paritesi

- **WhatsApp Tarzı Mobil Sohbet Deneyimi ve Sekmeli Arayüz**:
  - Mobil ekranlarda (<= 768px) WhatsApp benzeri edge-to-edge (100dvh) düzen, üst filtre sekmeleri (`dm-tabs-nav`: Tümü, Okunmamış, Yeni Sohbet) ve Floating Action Button (`#dm-fab-new-chat`).
  - Tıklanan sohbete sayfa yenilenmeksizin (SPA) dinamik geçiş, okunmamış rozetinin anında güncellenmesi, URL `?c={id}` senkronizasyonu ve SSE gerçek zamanlı mesajlaşma akışına bağlanma.
  - Geri butonu (`#dm-back-btn`) ve donanım/tarayıcı `popstate` desteğiyle sohbet listesine pürüzsüz dönüş ve URL temizliği.
  - Aktif sohbet durumunda `.mobile-bottom-bar` gizlenerek mesaj composer'ının ekran altında engelsiz kalması ve güvenli alan (`env(safe-area-inset-bottom)`) entegrasyonu.
  - Bildirim çekmecesi `%3Aid` router kodlama hatası (`NotificationDrawerApi.js`) ve avatar 404 hatası (`public/assets/avatars/`) giderildi.
  - `dm_tab_all`, `dm_tab_unread`, `dm_tab_new` çeviri anahtarları TR, EN ve DE sözlüklerine eklenerek `translation_snapshot.json` senkronize edildi.
  - `tests/Frontend/dm-whatsapp-responsive.test.js` eklendi; Vitest (118 test dosyası, 681 test %100 yeşil) ve PHPUnit DirectMessage (26 test, 125 assertions %100 yeşil) doğrulandı. Sıfır yorum ve temiz mimari standartları eksiksiz korundu.

## [2026-10-10] Telif Uyumlu Tipografi (SIL OFL 1.1), Lazy Middleware Pipeline, Şablon Eklenti İzolasyonu ve Hibrit Yanıt Sıralaması

- SIL Open Font License 1.1 uyumlu Inter Variable, Outfit Variable ve JetBrains Mono Variable font dosyaları yerel olarak eklendi (Latin & Latin-Extended / TR-DE karakter desteği).
- `themes/default/assets/css/fonts.css` sıfır yorum satırı, swap display ve zero-CLS metrik fallbacks (`size-adjust`, `ascent-override`) ile güncellendi.
- `themes/default/partials/head.php` içine font önyükleme (`<link rel="preload">`) `asset()` yardımcı fonksiyonuyla entegre edildi.
- `themes/default/assets/js/core/app.js` kart tıklamalarında tam sayfa yenileme yerine `window.htmx.ajax` çağrısına geçilerek SPA durumu korundu.
- `App\Http\LazyMiddleware` geliştirilerek middleware sınıflarının pipeline çağrısına kadar ertelenmesi (lazy instantiation) sağlandı; `PipelineFactory` güncellendi ve `tests/Unit/Core/PipelineFactoryTest.php` eklendi.
- Şablonlardaki somut eklenti bağımlılıkları (`SpoilerPlugin::isAttached()`) kaldırılarak `ThemeHookEngine::renderHook()` ve `plugin_active()` sözleşmelerine bağlandı.
- `PluginHookDispatcher` ve `Hook` sınıflarına eklenti çökmesini izole eden Circuit Breaker eklendi; `tests/Unit/HookCircuitBreakerTest.php` eklendi.
- `DiscussionQueryService` içinde yanıt sıralaması (`ThreadSortMode::REPLIES`) `calc_reply_count` alt sorgusu ve standart `QueryBuilder->orderBy` ile mimari `RawSqlAllowlistTest` kurallarına tam uyumlu hale getirildi.
- PHPStan Level 8 (3.284 dosya 0 hata), Vitest (117 dosya, 676 test %100), PHPUnit Parallel Runner (8 görev %100 yeşil) eksiksiz doğrulandı.

- Extension kurulum, güncelleme, rollback ve yedek geri yükleme yolları ortak ZIP doğrulama ve güvenli girdi-temelli çıkarma mekanizmasına alındı.
- ZIP Slip, sembolik bağ, yasak yürütülebilir uzantı, dosya sayısı, boyut ve sıkıştırma oranı kontrolleri eklendi.
- Marketplace doğrulaması yalnızca extension contract v3 kabul edecek şekilde sıkılaştırıldı; bilinmeyen capability bildirimleri ve süreç çalıştırma çağrıları reddediliyor.
- Migration arşiv çıkarıcısında TAR/GZip için doğrudan extract API kullanımı kaldırıldı; traversal, bağlantı ve boyut kontrolleriyle güvenli kopyalama uygulandı.
- CORS varsayılanı fail-closed hale getirildi.
- PHPStan, yorum, inline asset ve i18n denetimleri değişiklikler sonrasında temiz doğrulandı.

## [2026-10-05 / 2026-10-06] Forum Çekirdeği İzolasyonu, Manifest v2 ve Atomik Mimari Dönüşümü Tamamlandı

- **Dinamik Manifest v2 & Çekirdek İzolasyonu**:
  - `BootCoordinator`, `DeclarativeContributionLoader`, `DeclarativeRouteMapper`, `ExtensionProviderRegistrar` servisleri `< 300` satır sınırlarına uyularak ayrıştırıldı.
  - Manifest v2 `resources.routes` dinamik yükleyicisi duck-typing ile `App\` bağımlılıklarından arındırıldı; `ContributionAggregator` rota deduplication mekanizmasıyla mükerrer tanımlar zararsızlaştırıldı.
  - `RouteContributionMapper` public mutation izin listesiyle unauthenticated API rotaları (`/api/v1/auth/guest-nickname`, vb.) 401/403 hatalarından arındırıldı.
- **RBAC, Super Admin & Yaşam Döngüsü Senkronizasyonu**:
  - `RbacEngine` ve `SuperAdminGuard` super admin root capability ve yetkilendirmesi tekilleştirildi.
  - `PluginManager` statik/dinamik yaşam döngüsü senkronizasyonu tamamlanarak döngüsel bağımlılık (circular dependency) çözüldü.
- **Doğrulanan Kalite Kapıları**:
  - PHPUnit Suite: 3.305 test, 69.340 assertion %100 YEŞİL (0 failure, 0 error).
  - Architecture Suite: 187 / 187 test, 46.612 assertion %100 YEŞİL.
  - PHPStan: 3.094 dosya 0 HATA (`[OK] No errors`).
  - Vitest: 100 test dosyası, 582 test %100 YEŞİL.
  - `npm run build`: Vite & asset pipeline %100 BAŞARILI.
  - `declare(strict_types=1);`, sıfır yorum satırı (`NoFirstPartyCommentsTest`) ve tam çoklu dil (i18n) korundu.

## [2026-10-04] Dinamik Çekirdek, Extension Runtime, SOLID/MVC, Component, PageSpeed ve SEO Dönüşümü

- **Dinamik Çekirdek & Extension Runtime**:
  - Framework ve bootstrap çekirdeğinden tüm statik eklenti/modül bağımlılıkları arındırıldı; extension'lar yalnızca declarative manifest ve typed provider sözleşmeleri üzerinden bağlanıyor.
  - Extension durumunun tek otoritesi veritabanı (`extension_states` tablosu / `ExtensionStateStoreInterface`) haline getirildi; snapshot önbellek doğrulanmış cache olarak konumlandırıldı.
  - `ManifestHydrator`, `ExtensionStateResolver`, `ContributionInstallerRegistry`, `DeclarativeContributionLoader`, `ContributionAggregator` ve `BootPlanService` ile tekilleştirilmiş ve çatışmasız eklenti yükleme pipeline'ı kuruldu.
- **Temiz Mimari, SOLID & PSR-12 İzolasyonu**:
  - `ConnectionLockManager` ile `Connection.php` kilitleme mantığı izole edildi.
  - `HasSelectClauses` concern'i ile `QueryBuilder.php` parçalandı.
  - `Psr7Stream` ile `Psr7Request.php` içerisindeki anonim sınıf çıkarıldı.
  - `FeedBlogDetailsFetcher` ile `FeedContentHydrator.php` blog sorguları soyutlandı.
  - `LayoutLegacySectionConverter` ile `LayoutDocumentV3.php` legacy dönüşümleri ayrıştırıldı.
  - `RichEditorLabelsProvider` ile `RichEditorComponent.php` i18n anahtar yönetimi temizlendi.
- **Kalite & Standart Denetimleri**:
  - **Dosya Boyutu Limiti**: Tüm PHP kaynak dosyaları <= 300 satır (`FileSizeLimitTest` %100 yeşil).
  - **Sıfır Yorum**: 5.455 dosya denetlendi, 0 yorum satırı (`strip-comments-check`).
  - **Sıfır Hardcoded Metin**: 6.154 çeviri anahtarı üzerinden TR/EN/DE tam i18n (`unlocalized-text-check`).
  - **Sıfır Inline Varlık & SQL İhlali**: `inline-assets-check` ve `sql-audit` %100 temiz.
  - **PHPStan Seviye 8**: 0 hata ile doğrulandı.
  - **PHPUnit Test Paketi**: Architecture (187 test), Unit, Feature, Integration, Performance %100 yeşil (3.301 test, 68.988+ assertion).
  - **Vitest Frontend Paketi**: 100 dosya, 582 test %100 yeşil.

## [2026-10-03] Kapsamlı Geliştirme ve Olgunlaştırma: Eklenti Migrasyon Sözleşmesi, Veritabanı Mutex İzolasyonu ve Paralel Test Doğrulaması

- **Eklenti Migrasyon Sözleşmesi (`MigrationContributorInterface`)**:
  - Tüm 14 eklenti ServiceProvider sınıfı `\Framework\Contracts\Extension\MigrationContributorInterface` uygulayacak şekilde standartlaştırıldı.
  - HTTP istek döngüsünde runtime migration tetikleyicisi tamamen kaldırılarak `bin/console extension:migrate` CLI pipeline'ına bağlandı.
- **Veritabanı Mutex ve Eşzamanlılık İzolasyonu (`App\Database\Connection`)**:
  - `acquireLock` ve `releaseLock` kilit anahtarları veritabanı adı (`database`) ile kapsamlandırılarak paralel test ve çok kiracılı ortamlardaki mutex çakışmaları sıfırlandı.
- **Güvenli Yedekleme ve Teknik SEO İyileştirmeleri**:
  - `BackupVerificationService` katı hata yakalama ve şema sağlama toplamı doğrulamasıyla donatıldı.
  - `CanonicalUrlBuilder` sorgu parametresi arındırma ve `IndexabilityPolicy` arama rotası `noindex,follow` politikasını uyguladı.
- **Test ve Kalite Doğrulaması**:
  - PHPUnit: 5 test paketi (Architecture, Performance, Unit, Feature, Integration) paralel koşumda %100 yeşil tamamlandı.
  - PHPStan: Seviye 8 (Level 8) 2.917 dosyada 0 hata ile doğrulandı.
  - Vitest: 100 dosya, 582 test %100 yeşil.
  - `agents.md` ve `skills.md` kuralları (%100 sıfır yorum satırı, %100 i18n/sıfır hardcoded metin, max 300 satır/dosya) eksiksiz uygulandı.

## [2026-09-17] Genel Tasarım ve UX Geliştirme Yol Haritası, Overview Sekme Gezinmesi, Header Mimarisi ve Avatar Kararı

- **Genel Tasarım ve UX Yol Haritası (`docs/roadmap/genel-tasarim-ve-ux-gelistirme-plani.md`)**:
  - Forum genel tasarımı, duyarlılık, erişilebilirlik ve arayüz sözleşmelerini tek bir çatı altında toplayan kapsamlı geliştirme planı belgelendi.
  - Açık olan çekirdek izolasyonu ve dinamik modül mimarisi (`cekirdek-izolasyonu-dinamik-uzanti-solid-plani.md`) ayrı kapsamda korundu.
- **Topluluk Üyeleri ve Avatar Kararı (`community.css`, `ActiveMembersComponent.php`)**:
  - Baş harf avatarlarının ve mevcut avatar adedinin korunması kararlaştırıldı; yapay avatar azaltma ve 6 avatar sınırı önerileri kaldırıldı.
  - Dar ekranlarda avatarların gizlenmek veya kaydırılmak yerine yeni satırlara esnek geçişi (`flex-wrap: wrap; gap: 8px;`) sağlandı.
  - Baş harf avatarları için WCAG AA 4.5:1 kontrastı, klavye odağı ve erişilebilir profil bağlantıları güvenceye alındı.
- **Forum Overview Sekme Gezinmesi (`tabs.php`, `shell.php`, `overview.js`, `tabs.css`)**:
  - Bileşen iç genişliğine göre dinamik görünür sekme sayısı ve grup kaydırma okları (`data-overview-nav="prev|next"`) entegre edildi.
  - Ok tıklamalarının seçili sekmeyi ve HTMX yenileme hedefini değiştirmemesi sağlandı.
  - Bütün sekmeler sığdığında okların gizlenmesi ve alanın eşit dağıtılması (`flex: 1 1 0%`) uygulandı.
- **Header Mimarisi ve Tek Satır Menü (`header-nav.php`, `header.css`, `forum.css`)**:
  - 4 açık bölge oluşturuldu: `[Logo]` `[Esnek Arama (180–360px)]` `[Tek Satır Navigasyon]` `[Tema & Kullanıcı Araçları]`.
  - Menü bağlantılarına `white-space: nowrap !important; flex-shrink: 0; min-height: 44px;` uygulanarak "Ana Sayfa" ve "Liderlik Tablosu"nun alt satıra düşmesi engellendi.
  - Alt kategori şeridi (`.mini-header`) tek satır yatay kaydırılabilir hale getirildi ve "+ Yeni Konu" butonu sağda sabitlendi.
  - Konu detayına özel CSS yamaları temizlenerek ortak `header.css` içine taşındı.
- **Test ve Doğrulama**:
  - PHPUnit: 2,196 test, 22,065 assertion %100 yeşil (`ActiveMembersComponentTest.php` 5 test).
  - Vitest: 30 dosya, 173 test %100 yeşil (`community-members.test.js` eklendi).
  - Playwright: `navigation-and-layout-fixes.spec.js` ve `layout-switch.spec.js` %100 yeşil.
  - Vite & Tailwind: CSS/JS paketleri hatasız derlendi.
  - agents.md kuralları (%100 sıfır yorum satırı, %100 i18n/sıfır hardcoded metin) eksiksiz korundu.

## [2026-09-16] Çekirdek Yalıtımı (Core Isolation), Dinamik Modül/Eklenti Mimarisi ve SOLID Dönüşümü

- **Çekirdek Katmanı Yalıtımı (`app/Core`, `bootstrap/app.php`)**:
  - `app/Core/Routing/Contracts/RouteLocalizationPolicyInterface.php`, `RouteLocalizationPolicyProviderInterface.php` ve `RouteParameterTransformerInterface.php` çekirdek sözleşmeleri eklendi.
  - `LocalizedPathResolver.php` içerisindeki somut `Operations` modülü, `LocalizationPolicy` entity'si, `UserRepositoryInterface` ve `UserSlugService` bağımlılıkları tamamen kaldırılarak arayüzler üzerinden soyutlandı.
  - `RouteRegistrar.php`, `RouteCatalog.php` ve `ViewResolver.php` içerisindeki somut `\App\Plugins\PluginManager::class` referansları kaldırılarak `FeatureAvailabilityInterface` üzerinden soyutlandı.
  - `bootstrap/app.php` içerisindeki somut `PluginManager` çağrısı `FeatureAvailabilityInterface` sözleşmesi üzerinden sorgulanır hale getirildi.
  - `app/Core` ve `bootstrap/app.php` altında `App\Modules`, `App\Plugins` ve `App\Domain` referansları sıfırlandı (AST/Regex ile doğrulandı).
- **Dinamik Modül Keşfi ve Otonom Yaşam Döngüsü (`FeatureDiscoverer.php`, `FeatureRegistry.php`)**:
  - `FeatureDiscoverer.php` güçlendirilerek `app/Modules/*` altındaki tüm sağlayıcıları zero-config ile otomatik keşfedecek mekanizma eklendi.
  - `FeatureRegistry::registerFeatures(Container $container)` metodu eklenerek keşfedilen tüm modül ve eklentilerin otonom olarak container'a kaydolması sağlandı.
- **Monolitik Tanrı Sağlayıcının Dağıtılması (`DatabaseServiceProvider.php`)**:
  - `DatabaseServiceProvider.php` içindeki 8 modülün repository binding'leri ilgili modüllerin kendi `ServiceProvider` sınıflarına (`ForumServiceProvider`, `IdentityAccessServiceProvider`, `EngagementServiceProvider`, `MessagingServiceProvider`, `ExperienceServiceProvider`, `OperationsServiceProvider`, `ModerationServiceProvider`, `DiscoveryServiceProvider`) taşındı.
  - `DatabaseServiceProvider` doğrudan somut modül sağlayıcıları yerine `FeatureRegistry::getDefaultInstance()->registerFeatures($this->container)` çağrısı ile tamamen modül-bağımsız hale getirildi.
- **Mimari Güvence Testleri (`tests/Architecture`)**:
  - `CoreIsolationBoundaryTest.php`: `app/Core` ve `bootstrap/app.php` dizinlerinin modül/eklenti/domain bağımsızlığını denetler.
  - `ModuleAutonomyArchitectureTest.php`: Tüm modüllerin geçerli `ServiceProvider` ve `FeatureManifest` sunduğunu ve `DatabaseServiceProvider`'ın modülleri doğrudan başlatmadığını denetler.
- **Test ve Doğrulama**:
  - PHPUnit: 2,153 test, 21,932 assertion %100 yeşil (0 hata, 0 regresyon).
  - Mimari: 127 test, 6,905 assertion %100 yeşil.
  - agents.md kuralları (%100 sıfır yorum satırı, %100 i18n/sıfır hardcoded metin) eksiksiz uygulandı.

## [2026-09-15] Profil Avatar Katmanı, URL Üretimi, HTMX 403/404 Gezinme ve Ekran İdempotensi Düzeltmesi

- **Avatar Katman Sırası ve Yükleme Katmanı (`themes/default/assets/css/pages.css`)**:
  - `.profile-cover` için `isolation: isolate; z-index: 1;`, `.profile-header` için `z-index: 5;`, `.profile-avatar-wrap` için `z-index: 6;` ve `position: relative;` tanımlandı.
  - `.profile-avatar-upload-overlay` varsayılanda `opacity: 0; pointer-events: none;` ile gizlendi; `:hover`, `:focus`, `:focus-within` durumlarında `opacity: 1; pointer-events: auto;` ile görünür kılındı.
- **Konu ve Gönderi URL Çözümlemesi (`app/Services/ThreadUrlGenerator.php`)**:
  - Slug sonundaki kimlik ile gerçek konu kimliğinin uyuşmadığı durumlarda `ThreadSlugService::generate($title, $id)` ile URL'in yeniden üretilmesi sağlandı; anchor ve query korunumu sağlandı.
  - `tests/Unit/Services/ThreadUrlGeneratorTest.php` birim testi eklendi.
- **HTMX 403/404 Boosted Gezinme ve Ağ Hata Yönetimi (`themes/default/assets/js/core/app.js`, `resources/assets/js/htmx-extensions.js`)**:
  - `htmx:beforeSwap` dinleyicisinde 403 ve 404 boosted geçişlerde DOM takasını onaylayıp `window.history.pushState` ile adres çubuğunu senkronize eden mantık eklendi.
  - Ağ hatalarında `#spa-progress-bar` sıfırlanıp SweetAlert2 hata bildirimi bağlandı.
  - `tests/Frontend/spa-progress-bar.test.js` altında 3 yeni test eklendi.
- **İdempotent Ekran Başlatma (`profile-social.js`, `user-settings.js`)**:
  - `initProfileSocial` ve `initUserSettings` fonksiyonları `window` nesnesine taşındı.
  - Olay dinleyicileri `data-bound="1"` ile mükerrer bağlanmaya karşı korundu.
  - `DOMContentLoaded`, `htmx:afterSwap`, `htmx:afterSettle` ve `htmx:historyRestore` olaylarına bağlandı.
  - Vitest testleri (`profile-social.test.js`, `user-settings.test.js`) idempotent akışlar için genişletildi.
- **Derleme ve Doğrulama**:
  - `npm run build` ile tema CSS ve JS varlıkları derlendi.
  - Vitest: 27 dosya, 152 test %100 yeşil.
  - PHPUnit: 2029 test, 19235 assertion %100 yeşil.
  - Mimari: 118 test, 5970 assertion %100 yeşil.

## [2026-09-14] 500 Dahili Sunucu Hatası Sayfasında Kopyalama, Parçacık (Particles) ve Tema Düzenleyicisi Düzeltmesi

- **Kopyalama İşlevinin Çalışmaması (`error-page.js`)**:
  - Kök `<html>` etiketine `admin-theme-bootstrap.js` tarafından eklenen `data-theme-accent="crimson"` özniteliği nedeniyle, `document.querySelectorAll('[data-theme-accent]')` seçicisi `<html>` elemanını yakalayıp üzerine `e.stopPropagation()` içeren bir `click` dinleyicisi bağlıyordu. Bu durum, sayfadaki herhangi bir tıklamanın `document` düzeyindeki kopyalama olay dinleyicilerine ulaşmasını tamamen engelliyordu.
  - Dinleyiciler ve vurgu güncelleyici `button[data-theme-accent]` ve `button[data-theme-mode]` olarak filtrelendi; `<html>` etiketine tıklama dinleyicisi ve `ring-2 ring-white` eklenmesi engellendi.
  - `#btn-copy-error`, `#btn-copy-trace` ve `[data-copyable-card]` elemanlarına doğrudan olay dinleyicileri bağlandı; yetki veya HTTPS olmayan ortamlarda kusursuz pano kopyalaması (`navigator.clipboard` ve `document.execCommand('copy')` fallback'i) sağlandı; kopyalama geri bildirimi (ikon yeşil tik, buton metni "Kopyalandı!", kart `is-copied`) aktif edildi.
- **Kartlarda Kopyalama İkonunun Görünmemesi ve Buton Taşması Düzeltmesi (`500.php`, `error-page.css`, `error-page.js`)**:
  - **Alt Bilgi Kartları (`error-info-card`)**: HTML şablonundaki `card-copy-icon` üzerinde bulunan `opacity-0` utility sınıfı ve çakışan inline stiller kaldırıldı. `error-page.css` içinde `.error-info-card:hover .card-copy-icon` ve `.error-info-card.is-copied .card-copy-icon` için `opacity: 1 !important; transform: scale(1); pointer-events: auto; color: currentColor;` tanımlandı. Normal durumdaki `.card-icon` ise hoverda `opacity: 0 !important; transform: scale(0.7);` ile gizlendi. JS `triggerCardFeedback` fonksiyonunun kopyalama sonrasında `opacity-0` sınıfını geri enjekte etmesi önlendi; tıklamada `fa-check` ve zümrüt yeşili geri bildirimi sağlandı.
  - **Üst Kopyalama Butonları (`#btn-copy-error`, `#btn-copy-trace`)**: `.btn` sınıfının `gap: 0.5rem` (8px) kuralı ile ikondaki `mr-1` (4px) kuralının çifte boşluk (12px) yaratarak metnin taşmasına sebep olması giderildi. İkonlardan `mr-1` kaldırıldı; butonlar için `gap: 5px !important;`, `padding: 5px 12px !important;`, `white-space: nowrap !important;`, `font-size: 11px !important;` ve `border-radius: 6px !important;` tanımlanarak hem karanlık hem aydınlık modda kompakt rozet görünümü sağlandı.
- **Parçacık Efektinin (Particles Canvas) Görünmemesi/Çalışmaması (`error-page.css`, `error-page.js`)**:
  - `error-page.css` içinde `#particles-canvas` için stil tanımlanmadığından, Tailwind CDN'in bulunmadığı durumlarda canvas statik akışta kalıp 1080px boş alan kaplıyor ve kartın arkasına geçemiyordu.
  - `error-page.css` içine `#particles-canvas` için `position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0;` kuralları eklendi.
  - `.error-page-wrapper` (`min-height: 100vh; display: flex; align-items: center; justify-content: center; z-index: 1;`) ve `.hidden` (`display: none !important;`) sınıfları tanımlandı.
  - `error-page.js` parçacık motoruna responsive yeniden boyutlandırma, mobil dokunma (`touchmove`, `touchend`) desteği ve tüm aksan renkleri (`crimson`, `emerald`, `indigo`, `amber`, `cyan`) için dinamik RGB renk çözümlemesi eklendi.
- **Tema Düzenleyicisi ve Aksan Renkleri (`error-page.css`, `error-page.js`)**:
  - Kapatma butonunun `[data-theme-customizer-close]` seçicisi düzeltildi.
  - `#theme-customizer-toggle` ve `#theme-customizer-panel` için `z-index: 50` ve sabit konumlandırma tanımlanarak kart wrapper'ı tarafından tıklamaların kesilmesi önlendi.
  - `cyan` aksanı `error-page.css` ve `error-page.js` içine dahil edildi.
  - Varlıklar `php bin/build-assets.php` ile yeniden derlendi.
- **Test ve Doğrulama**:
  - `tests/Integration/ErrorPageFixesTest.php`: 6 test, 35 assertion %100 yeşil.
  - `tests/E2E/error-page-fixes.spec.js`: Playwright ile headless Chromium üzerinde 3/3 test (kart hover ikon opaklığı, buton boşluk ve taşma kontrolü dahil) %100 yeşil.
  - Vitest: 26 dosya, 143 test %100 yeşil.
  - Architecture: 118 test, 5794 assertion %100 yeşil.
  - Sıfır yorum ve tam çok dilli yerelleştirme kuralı uygulandı.

- **Overview Bağlantılarının Yönlendirmemesi (`topic_row.php`, `reply_row.php`, `shell.php`, `member_row.php`, `totals.php`)**:
  - Global `body[hx-boost="true"]` ve overview shell'in `hx-get` auto-refresh mekanizması nedeniyle, tıklanan konu başlıkları, yanıtlar, kategoriler, üyeler ve "Yeni Konu" butonunun HTMX tarafından yakalanıp panel içine gömülmesi engellendi.
  - İlgili tüm bağlantılara `hx-boost="false"` eklendi; URL fallback fonksiyonları (`site_url` / `route`) güvenli hale getirildi.
- **Kullanıcı Açılır Menüsünün (Dropdown) Yönlendirmemesi (`header-nav.php`, `header-compact.php`, `header-mobile-menu.php`)**:
  - Profil, Ayarlar, Bildirimler, Yer İmleri, Abonelikler bağlantılarına `hx-boost="false"` eklendi.
  - Açılır menü kapsayıcısına `hx-boost="false"` tanımlanarak HTMX müdahalesi ve menünün yönlenmeden kapanma sorunu çözüldü.
- **Forum İstatistiklerinin Daralması (`layout-sidebar.css`, `forum.css`, `community.css`, `threads/show.php`, `DatabasePageLayoutRepository.php`)**:
  - `layout-sidebar.css`: `.layout-sidebar__info-widgets .site-statistics-section` ve `.site-container` için `max-width: 100% !important; padding: 0 !important; margin: 0 !important;` tanımlandı; çifte padding ve dar container sıkışması giderildi.
  - `forum.css` & `community.css`: `.statistics-grid` flex yapısından çıkarılarak modern CSS Grid (`display: grid`, 2 sütun mobil, 4 sütun masaüstü, `.statistics-grid--cols-2`) ile tekleştirildi.
  - `threads/show.php`: Konu detay sayfasındaki istatistikler 1248px'lik konu detay akışından çıkarılarak bağımsız tam genişlikli `site-container` içine yerleştirildi; `.site-shell:has(.thread-header-card) .site-statistics-section .site-container` ile 1440px genişlik korundu.
- **Test ve Doğrulama**:
  - `tests/Integration/NavigationAndLayoutFixesTest.php`: 9 test, 35 assertion %100 yeşil.
  - `tests/E2E/navigation-and-layout-fixes.spec.js`: Playwright ile 3/3 test %100 yeşil.
  - Vitest: 26 dosya, 143 test %100 yeşil.
  - PHPUnit: 1946 test, 18511 assertion %100 yeşil.
  - Architecture: 118 test, 5794 assertion %100 yeşil.
  - Varlık derlemesi Vite (`npm run build:theme`) ve PHP varlık derleyicisi (`php bin/build-assets.php`) ile 0 hata ile tamamlandı.

## [2026-09-14] Debug Toolbar Renk Şeması Uyumu ve Sidebar F5 Geçiş Animasyonu Düzeltmesi

- **Debug Toolbar Renk Şeması Uyumu (`debug-toolbar.css`)**:
  - Jenerik mavi ve camgöbeği (`#38bdf8`) tonları temizlenerek temanın aktif CSS değişkenleriyle (`--color-primary`, `--brand-primary`, `--brand-border`, `--brand-shadow`, `--color-primary-subtle`) değiştirildi.
  - Tetikleyici düğme böcek simgesi, sorgu sayaç rozetleri (`--info`/`--primary`), panel başlık böcek simgesi, panel üst vurgu kenarlığı (`border-top: 2px solid var(--color-primary)`), kapatma butonu hover efekti ve odak halkaları birincil renkle entegre edildi.
  - Açık ve koyu tema modları ile `crimson`, `emerald`, `indigo`, `amber`, `cyan` aksan renklerinin tümüyle kusursuz dinamik uyum sağlandı.
- **Sidebar F5 Yükleme Animasyonunun Düzeltilmesi (`layout-sidebar.css`, `sidebar-nav.js`, `main.php`, `navigation-sidebar.php`, `header-compact.php`)**:
  - **Sunucu Taraflı Çerez & SSR Desteği**: Menü durumu hem `localStorage` hem de `sidebar_state` çerezi (`max-age=31536000; SameSite=Lax`) ile senkronize edildi. `main.php` ve `navigation-sidebar.php` ilk HTML çıktısında doğrudan `data-sidebar-state` özniteliğini (`full`, `icons` veya `closed`) oluşturacak şekilde güncellendi; `header-compact.php` butonunun `aria-expanded` ve çok dilli `aria-label` / `data-label-*` değerleri sunucu tarafında hazırlandı.
  - **Yükleme Sırasında Geçişlerin Engellenmesi**: `layout-sidebar.css` üzerinde `.layout-sidebar__nav` genişlik geçişi yalnızca `.layout-sidebar.is-ready` sınıfı mevcut olduğunda etkinleştirildi. Sayfa henüz yüklenirken (`:not(.is-ready)`) ve `.no-transition` durumunda `transition: none !important` kuralı uygulandı.
  - **İstemci Başlatma Senkronizasyonu**: `sidebar-nav.js` içinde `applyDesktopState()` çalıştıktan sonra `requestAnimationFrame` ile `.is-ready` sınıfı eklendi. Böylece sayfa yenilendiğinde (F5) menü 256px'ten 64px'e küçülme animasyonu yapmadan doğrudan 64px olarak boyanır; kullanıcı butona bastığında ise 0.22s akıcı animasyon çalışır.
- **Test ve Doğrulama**:
  - Vitest: 26 dosya, 143 test %100 yeşil (`sidebar-nav.test.js` ve `debug-toolbar.test.js`).
  - PHPUnit: Architecture (118/118 test, 5794 assertion) ve `ForumLayoutSettingsTest` (10/10 test) %100 yeşil.
  - Playwright E2E: `layout-switch.spec.js` ve `sidebar-f5-debug.spec.js` (7/7 test %100 yeşil); ekran görüntüleriyle (`debug_primary_verified.png`, `debug_light_primary_verified.png`, `sidebar_icons_reloaded.png`) görsel olarak doğrulandı.

## [2026-09-14] Debug Toolbar'ı Açılır Panele Dönüştürme (StyleLoader, Vite, HTMX)

- Debug toolbar yatay sabit alt şerit yerine sağ alt köşede yüzen hap biçimli kompakt "Debug" tetikleyici düğmesi ve tıklandığında açılan kaydırılabilir panel (~360px) olarak yeniden tasarlandı.
- `StyleLoader.php`: Kapsam değişimlerinde (`loadDefaults('auth')`, `loadDefaults('forum')`) middleware ve eklentiler tarafından eklenen paylaşımlı varlıkların silinmesi engellendi. Registry'ye `debug_toolbar_css` ve `debug_toolbar_js` (`type="module"`) eklendi; `enqueueDebugToolbar()` yardımcısı tanımlandı.
- `DebugToolbarMiddleware.php`: Etkinlik şartı `APP_ENV` ∈ `['local', 'development', 'testing']` ve `APP_DEBUG=true` olarak tekleştirildi. `</body>` etiketi bulunmayan yanıtlara (HTMX parçaları, AJAX, JSON) HTML ekleme davranışı kaldırıldı. `X-Debug-Toolbar` JSON başlığı (`duration`, `peak_memory`, `query_count`, `query_duration`, `slow_query_count`, `n_plus_one_count`, `method`, `path`, `is_poll`) ve `Cache-Control: private, no-cache, no-store, must-revalidate` eklendi. Worker güvenliği için `QueryProfiler::reset()` ve `finally` ile durum koruma sağlandı.
- `HttpCacheMiddleware.php`: `debug_toolbar_active` özniteliği veya `X-Debug-Toolbar` başlığı tespit edildiğinde doğrudan `markPrivateNoStore` uygulanarak ETag/304 atlandı.
- `themes/default/partials/debug-toolbar.php`: Başlangıçta `hidden` olan kök kapsayıcı, `aria-expanded` ve `aria-controls` destekli tetikleyici düğme ve düzenli metrik satırları içeren açılır panel şablonu oluşturuldu.
- `themes/default/assets/css/debug-toolbar.css`: Tema yüzey/kenarlık/vurgu token'ları, `z-index: 950`, `.has-mobile-bottom-bar` dinamik mobil payı ve açık mod uyumu sağlandı; `auth.css` içindeki eski toolbar kuralları temizlendi.
- `themes/default/assets/js/debug-toolbar.js`: Korunmuş `sessionStorage` (`try/catch`), odak dönüşü (`triggerBtn.focus()`), `Escape` ve `×` ile kapatma; `htmx:afterOnLoad` ile canlı metrik güncellemesi (arka plan polling istekleri hariç tutularak).
- `themes/default/vite.config.mjs`: Rollup girdilerine `'debug-toolbar-style'` ve `'debug-toolbar'` eklendi, hash'li varlıklar derlendi ve manifest'e kaydedildi.
- Testler: `StyleLoaderTest` (12 test, 90 assertion), `DebugToolbarMiddlewareTest` (7 test, 33 assertion), Vitest `debug-toolbar.test.js` (9 test), Architecture testleri (118 test, 5794 assertion), Unit/Integration süiti (1663 test) ve Playwright tarayıcı testi %100 başarıyla tamamlandı.

## [2026-09-14] Default Tema Giriş ve Kayıt Tasarımının Düzeltilmesi (StyleLoader ve Vite)

- Giriş (`/login`) ve kayıt (`/register`) sayfalarındaki CSS sınıf uyumsuzlukları giderildi, BEM isimlendirme standartına tam uyumlu `auth.css` yeniden yazıldı.
- `auth.css` içine optimum 460px kart genişliği, 48px input/buton yüksekliği, 20px köşe yarıçapı, Outfit/Inter tipografisi ve tokens.css entegrasyonu uygulandı.
- `StyleLoader.php` registry'sine `theme_tokens`, `theme_auth_css`, `theme_auth_js` (`type="module"`) eklendi; `loadDefaults('auth')` kapsamı ile tokens.css ve auth varlıklarının sıralı yüklenmesi sağlandı.
- `themes/default/layouts/auth.php` sabit etiketlerden StyleLoader mekanizmasına taşındı.
- `themes/default/vite.config.mjs` rollupOptions girdilerine `auth-style` ve `auth` eklenerek Vite derlemesi ve manifest entegrasyonu tamamlandı.
- `auth.js` içindeki tema geçişi `ThemeManager` ile senkronize edildi.
- `StyleLoaderTest` içine `testAuthScopeLoadsCorrectAssets` ve `testEnqueueAuthHelper` birim testleri eklendi; 1936 PHP testi ve 132 JS testi %100 başarıyla doğrulandı.

## [2026-09-13] Klasik ve Sol Menülü Forum Yerleşimi (Dual-Layout Architecture)

- Yönetim panelinden seçilebilen Klasik ve Sol Menülü yerleşim mimarisi tamamlandı.
- `ForumLayoutMode` enum, `ForumLayoutContext` DTO, `ForumLayoutSettingsRepositoryInterface`, `PdoForumLayoutSettingsRepository`, `ForumLayoutSettingsService` ve `OptimisticLockException` eklendi.
- Ayrı revizyon takibi için `ForumLayoutRevision` entity'si, `ForumLayoutRevisionRepositoryInterface` arayüzü, `PdoForumLayoutRevisionRepository` sınıfı ve `database/migrations/115_create_forum_layout_revisions_table.php` migrasyonu eklendi; `theme_customizations.version` ve `114_add_version_to_theme_customizations.php` doğrulandı.
- 56px kompakt yapışkan başlık (`header-compact.php`) ve paylaşımlı `header-brand.php` oluşturuldu; `layout-sidebar.css` ile Flexbox/Grid düzeni kuruldu.
- `ForumNavigationProvider` servisi ve `navigation-sidebar.php` partial'ı eklendi; `sidebar-nav.js` ile masaüstünde 3 durumlu gezinme (256px / 64px / 0px), localStorage kiracı/tema izolasyonu, mobilde klavye erişilebilir (Escape, Tab focus trap) off-canvas çekmece sağlandı; depolama erişim hatalarına karşı dayanıklılık ve ekran yeniden boyutlandırma test edildi.
- Page Builder uyumu için `SidebarLayoutAdapter` geliştirildi; veritabanı şablonuna dokunulmadan çalışma zamanında sağ sütun widget'ları içerik alanının altına taşındı.
- Yönetim paneli rotaları (`admin.themes.layout`, `admin.themes.layout.update`, `admin.themes.layout.preview`), `AdminThemeController` metotları, görsel kart önizlemeli ve revizyon geçmişi tablolu `themes/default/admin/themes/layout.php` şablonu ve `SidebarConfig` bağlantısı eklendi.
- Genişletilmiş Canlı Önizleme: `ThemeResolutionService::resolveLayout` ve `resolveLayoutContext` üzerinde önizleme çözümü, doğrudan forum sayfasında yapışkan önizleme bildirim şeridi (`.layout-preview-banner`) ve önizlemeden çıkış/kaydetme aksiyonları sağlandı.
- `HtmxMiddleware` üzerinden `X-Layout-Version` yanıt başlığı ve sürüm değiştiğinde istemci tarafında otomatik sayfa yenileme sağlandı.
- TR/EN/DE dil dosyalarına `theme.layout_selector` (önizleme, revizyon ve mod metinleri dahil) ve `theme.sidebar_nav` anahtarları eksiksiz eklendi.
- 25 backend birim/entegrasyon testi (109 assertion), 10 Vitest frontend testi (%100 yeşil) ve Playwright `tests/E2E/layout-switch.spec.js` senaryoları ile doğrulandı.

## [2026-09-12] Overview responsive sekmeleri ve arama iyileştirme planı

- `docs/roadmap/overview-responsive-ve-arama-iyilestirme-plani.md` eklendi. Overview için bileşen genişliğine göre 2/3 görünür sekme, önceki/sonraki okları, dokunma/klavye ve HTMX yaşam döngüsü; arama için semantic görünüm, query/kapsam/filtre/sıralama, sayfalama, görünürlük ve mesaj hedefleri planlandı.
- Kaynak bulguları: mobil Overview sekmelerini sıkıştıran flex kuralı; Tailwind yüklenmeyen forumda utility sınıflarına bağımlı arama şablonu; `total_pages` / `totalPages` uyuşmazlığı; bazı genel arama sonuçlarında tekil ek sorgular.
- Yerel 390/768 px gözleminde arama input'u 206px, başlık kartı padding'i 0px çıktı. Bu bir başlangıç gözlemidir; yeni uygulama/test/build kanıtı değildir. 10 iş paketi, kabul matrisi ve rollback sözleşmesi eklendi; uygulama kodu ve ayarlar değiştirilmedi.

## [2026-09-12] Kullanılmayan CSS preload isteklerinin kaldırılması

- `themes/default/partials/head.php` içindeki `tokens.css` ve `layout.css` preload satırları kaldırıldı. Bu kaynaklar Vite ana stil paketine zaten dahil; ayrı URL istekleri tüketilmiyordu. Kritik stil dosyasının mevcut preload/stylesheet yüklemesi korundu.
- Doğrulama: PHP lint, `npm run build` ve AssetManifestAndCspTest (4 test, 230 assertion) geçti. `http://localhost:8080/` üzerinde Chromium kontrolünde HTTP 200, ana stylesheet yüklü, tokens/layout için ayrı istek yok ve load sonrasındaki 6,5 saniyede preload uyarısı yok. Tam PHP/JS/E2E süitleri çalıştırılmadı.

## [2026-09-12] DevTools startTime hatası ve global hata bastırmanın kaldırılması

- Kullanıcının `VM*:2:19429 / reportAllChanges` ve `:2:5652 / n.timeout` izi, [GoogleChrome/web-vitals #792](https://github.com/GoogleChrome/web-vitals/issues/792) kaydıyla eşleşiyor. Proje bakımcısı sorunun DevTools'ta olduğunu ve Chrome 153'te düzeltildiğini bildiriyor; npm paketini değiştirmek DevTools'un gömülü kodunu güncellemez.
- `resources/assets/js/theme-customizer.js` ve public uyumluluk kopyasından global timer/onerror sarmalayıcıları, `vitals.js` içinden mesaj metnine göre hatayı gizleyen dinleyici kaldırıldı. Hata olayları iptal edilmiyor; tema ve ölçüm davranışları korunuyor.
- Web Vitals testleri boş entries ile INP bildirimi, tekil başlatma ve hata görünürlüğünü kapsıyor. Yeni `theme-customizer-runtime.test.js`, kaynak/public betiklerinin timer ve hata dinleyicilerine dokunmadığını doğruluyor.
- Doğrulama: tam JS koşusu 64 test geçti; public kopyayı da kapsayan son hedefli koşu 12 test geçti. `npm run build` ve AssetManifestAndCspTest (4 test, 230 assertion) başarılı. Chromium 153.0.8010.12 izole gerçek web-vitals/tema smoke kontrolünde pageerror yok, timer kimlikleri korundu. Kullanıcının DevTools oturumu veya bütün forum E2E akışı yeniden üretilmedi; tam PHP/PHPStan çalıştırılmadı.

## [2026-09-12] Altyapı, performans ve kullanılabilirlik planı

- `docs/roadmap/altyapi-performans-ve-kullanilabilirlik-plani.md` 16 iş paketiyle eklendi. Mevcut kodun tekrar yazılması yerine gerçek HTTP/tarayıcı ölçümü, üretim artifact'i, kuyruk teslimatı, TTL/tenant izolasyonu, arama N+1 ve günlük kullanım akışları önceliklendirildi.
- Kaynak incelemesinde HTTP cache'in render sonrasında ETag hesapladığı, Redis kuyruğunun LPOP kullandığı, arama sonuçlarının bazı dallarında sonuç başına sorgu bulunduğu görüldü. Canlı ortam doğrulanmadı.
- Eski performans raporları güncel üretim ölçümü sayılmadı. Dokümantasyon eki dışındaki eski kaynak snapshot'ı yenilenmedi; uygulama ve test/build değişikliği yok.

## [2026-09-11] URL/tarih planı sürüm 2 bütünlük tamamlaması

- `docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` 18 bölüme genişletildi: ayar birleşimleri, admin sözleşmeleri, tema/eklenti entegrasyonu, bağımsız legacy geçişi, worker revizyonları, uygulama işleri ve geri alma sınırları tamamlandı.
- Kök CHANGELOG/memory ve kısmi dokümantasyon hash eki güncellendi. Uygulama veya veri değişikliği yok; yeni test/build sonucu yok.

## [2026-09-11] URL dili ve tarih gösterimi yönetim planı

- `docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` eklendi: mevcut resolver/locale/ayar/tarih kaynaklarına dayalı yönetim ekranı, bağımsız URL ve tarih politikaları, tenant revizyonları, alias ve SEO geçişi, test ve geri alma planı.
- Kök CHANGELOG ve memory kaydı güncellendi; manifestte yalnız bu dokümantasyon değişikliğinin hash eki tutulur, eski kaynak snapshot'ı yenilenmiş sayılmaz.
- Uygulama kodu, aktif ayarlar, veritabanı ve Page Builder düzeni değişmedi. Yeni test/build çalıştırılmadı.

## [2026-09-10] Ana sayfa tasarım planı

- Mevcut çalışma `08c2eb2` başlangıç commit’i ile kaydedildi; `scratch/` ve `tests/artifacts/` yerelde bırakıldı.
- `docs/roadmap/ana-sayfa-tasarim-plani.md`: kabul edilen sekiz öneri, altı uygulama aşaması ve doğrulama/teslim aşaması olarak dosyalar ve kabul ölçütleriyle planlandı.
- Kayıtlı Page Builder düzeni, Overview aktif konu tekilleştirmesi, üye verisinin anlamı ve geri alma yolu plana dahil edildi.
- Bu aşamada uygulama kodu değiştirilmedi; test paketleri yeniden çalıştırılmadı.

## [2026-09-09 02:35 +03] TEMA MODERNİZASYONU VE TAILWIND BAĞIMSIZLIĞI (V2.9.0)

- Default tema Tailwind çalışma zamanı bağımlılığından arındırıldı; semantic CSS katmanları (`tokens`, `base`, `layout`, `components`, `pages`) tam oturtuldu.
- `StyleLoader` forum kapsamında Tailwind ve Tailwind CDN enqueuing/rendering engellendi.
- Mobil taşma (320px, 390px) tamamen giderildi; dokunma kontrolleri 44x44px standardına yükseltildi.
- Giriş, kayıt, profil gizliliği (misafirde e-posta ve tercih formu gizleme), mini-header ve anket bileşeni işlevselleştirildi.
- Varlık derleme boru hattı (`npm run build`, `vite`, `bin/build-assets.php`) atomik manifest ve SHA-384 bütünlük özetleriyle sabitlendi.
- Test doğrulaması: 1.354 PHPUnit testi (%100 yeşil), 1.628 dosya PHPStan Level 8 (0 hata), 9 Vitest testi, 28 Playwright E2E testi (%100 yeşil).


## [2026-09-01 19:44 +03] İLK TAM TARAMA

- Taranan dosya sayısı: 1.316 kaynak, yapılandırma, tema, dil, test ve dokümantasyon dosyası (`vendor`, `.git`, `node_modules`, derleme/çalışma çıktıları hariç).
- Oluşturulan hafıza dosyaları: `00-overview.md`, `01-folder-structure.md`, `02-modules-and-classes.md`, `03-functions.md`, `04-features.md`, `05-plugins-integrations.md`, `06-testcases.md`, `07-dependencies.md`, `CHANGELOG.md`.
- Envanter: 716 PHP kaynak dosyası, 713 tip bildirimi ve 231 test dosyası.

## [2026-09-01 20:22 +03] DERİN TAM ENVANTER

- Tam yeniden tarama: 1.319 kapsama dahil dosya, 717 PHP kaynak dosyası, 713 tip bildirimi, 295 isimli rota ve 233 test dosyası.
- Eklenen hafıza dosyaları: `08-runtime-and-routing.md`, `09-domain-data-cqrs.md`, `10-infrastructure-and-operations.md`, `11-extensions-and-presentation.md`, `13-code-index.md`, `14-test-index.md`.
- Güncellenen hafıza dosyaları: `00-overview.md`, `06-testcases.md`, `13-code-index.md`, `CHANGELOG.md`.
- Özet: Başlatma/DI, rota sözleşmesi, entity alanları, CQRS/migration geçmişi, eklenti-tema yüzeyi, altyapı/CLI ve test metodları ayrıntılı indekslere ayrıldı.

## [2026-09-01 20:45 +03] İLERİ SEVİYE HAFIZA GENİŞLETMESİ

- Kapsam: 1.319 dosya; 717 PHP dosyası; 713 uygulama tipi + 1 harici plugin; 295 rota; 233 test dosyası.
- Eklenen hafıza: `README.md`, `12-class-relationships.md`, `15-database-schema.md`, `16-workflows-and-impact-map.md`, `17-known-risks-and-invariants.md`, `18-source-manifest.md`, `19-contracts-settings-and-glossary.md`.
- Şema doğrulaması: geçici SQLite üzerinde 64 migration başarıyla uygulandı; 52 tablo ve 14 bağımsız indeks kaydedildi.
- Test doğrulaması: 905 test/7.286 assertion; failure/error yok; 31 risky, 3 warning, 5 deprecation, 4 skipped; exit code 1.
- Manifest: Kapsamdaki 1.319 dosyanın boyut ve SHA-256 değeri snapshot olarak kaydedildi.

## [2026-09-03 19:10 +03] FAZ 0 SABİTLEME VE MODÜLER MONOLİT BAŞLANGICI

- Çalışma ağacı envanterlendi; tüm yerel değişiklikler, yeni özellikler ve testler korundu.
- `073-079` ve `080-085` arasındaki migrasyonlar fresh/upgrade/rollback testlerinden geçirilerek `database/migration-checksums.php` manifestosuna kilitlendi.
- `StreakService` ve `DeterministicClock` saat soyutlaması (`ClockInterface`) ile deterministic ve seviye 8 uyumlu hale getirildi.
- Test paketi doğrulandı: 299 dosya, 1.201 test, 12.888 assertion, %100 yeşil (Exit Code 0), 5 kasıtlı atlama.

## [2026-09-04 18:00 +03] HAM SQL VE REPOSITORY SINIRLARININ MERKEZİLEŞTİRİLMESİ

- `EntityStoreInterface`, `Connection` ve doğrudan `PDO` erişimleri `Application`, `CQRS`, `Http`, `View` ve `Plugins` katmanlarından tamamen arındırıldı.
- `SettingsSchemaManager`, `DefaultInstantSearchProvider`, `DefaultSpotlightSearchProvider`, `ThemeCustomizer`, `LayoutManager`, `CategoryDataProvider`, `ThreadDataProvider` doğrudan persistence/SQL bağımlılıklarından kurtarılarak kanonik domain repository'lerine bağlandı.
- `DatabaseServiceProvider` altında tüm modül domain repository'leri tek merkezde singleton olarak bağlandı ve `RepositoryBindingCoverageTest` ile garantiye alındı.
- Katman izolasyonları `ArchitectureBoundaryPolicyTest` ve ham SQL kısıtlamaları `RawSqlAllowlistTest` mimari testleriyle koruma altına alındı.
- Test paketi güncellendi ve doğrulandı: **1.250 test, 13.093 assertion, 0 failure, 0 error, %100 yeşil (Exit Code 0)**.

## [2026-09-08 13:15 +03] FAZ 1-7 TEMA MOTORU, VERİ BÜTÜNLÜĞÜ VE MİMARİ DOĞRULAMA

- P0 Güvenlik & Veri Bütünlüğü: CSRF istisnaları sıkılaştırıldı; `UserThemePreferenceApiController` ve `TranslationOverrideApiController` DI, veri doğrulama ve sürüm kilitlemesi ile refactor edildi.
- Migrasyonlar 091-095 (scope, translation overrides, user theme preferences, page layouts v2, popular categories) şema ve entity sözleşmelerine bağlandı.
- Ortak Görsel Sistem: `tokens.css`, `ui-framework.css` ve Tailwind sınıfları açık/koyu modlar ve 5 vurgu rengi (`crimson`, `emerald`, `indigo`, `amber`, `cyan`) ile senkronize edildi.
- Forum & Konu İyileştirmeleri: Konu içi yanıt sayfalaması (sayfa başı 20 yanıt) ve toplu yazar çözümlemesi CQRS sınırlarını ihlal etmeden tamamlandı; yanıt alıntı, çözüm ve durum rozetleri zenginleştirildi.
- Yönetim Paneli: Bildirim bağlantısı doğrudan Bildirim Merkezi'ne yönlendirildi; popüler kategori yönetimi dinamik şema ile eklendi; SweetAlert2 bildirimleri entegre edildi.
- Dil & Uluslararasılaştırma: TR, EN ve DE çeviri katalogları eksiksiz eşitlendi; test anlık görüntüleri güncellendi.
- Doğrulama & Testler: **1.304 PHPUnit testi, 13.749 assertion, %100 yeşil (Exit code 0)**; Vitest testleri tam yeşil; PHPStan Seviye 8 uyumlu.

## [2026-09-08 16:00 +03] FAZ 1-9 KAPSAMLI MODERNİZASYON VE HATA GİDERİMİ

- P0 Sayfa Kırıcı Hatalar: `themes/default/partials/thread_prefix.php` eksik şablonu oluşturuldu; `data-prefix-bg`, `data-prefix-color` öznitelikleri, i18n çevirileri ve katı tiplerle donatıldı.
- P1 Kategori Sayfalama ve Filtreleme: `CategoryWebController` sayfa, önek filtresi ve `threads_per_page` ayarını işleyecek şekilde güncellendi; `categories/show.php` şablonuna sayfalama bağlantıları ve önek filtre hapları eklendi.
- P1 Konu Detayı ve Sayaç Doğruluğu: `ThreadWebController::show()` yanıt sayısını sayfa içi iletilerden bağımsız olarak `$totalReplies` ile hesaplayacak şekilde ayrıştırıldı; `themes/default/threads/show.php` güncellendi.
- P1 Performans ve N+1 Giderimi: Konu detayı yazar çözümlemesi döngü içi tekil sorgulardan tek toplu SQL `IN (...)` sorgusuna (`findBy(['id' => $authorIds])`) dönüştürüldü; `postbit.php` içindeki şablon içi repository çağrısı ve loglama kaldırıldı.
- P1 Mimari Sınırlar ve DI: `UserThemePreferenceApiController` ve `TranslationOverrideApiController` doğrudan persistence sınıfı oluşturmaktan arındırılarak arayüz enjeksiyonuna bağlandı; `CategoryApiController` ve `AdminRoleController` içindeki sessiz `catch` blokları düzeltildi; `SettingsSchemaManager` için `get()` ve `set()` metodları tanımlandı.
- P1 Migrasyon Manifestosu: `database/migration-checksums.php` dosyasına `090`-`095` migrasyonlarının SHA-256 sağlama toplamları eklendi ve `MigrationHistoryImmutabilityTest` ile doğrulandı.
- P1 Asset Boru Hattı: `resources/assets/js/header.js` kanonik asset boru hattına alındı; `npm run build` ile derlenip `manifest.json` içine dahil edildi.
- P2 Ortak Tasarım Tokenları: `themes/default/assets/css/tokens.css` ve `resources/assets/css/admin-tokens.css` arasındaki vurgu paletleri (`crimson`, `emerald`, `indigo`, `amber`, `cyan`) ve `data-theme-accent` seçicileri eşitlendi; `admin.css` değişken kullanımına uyarlandı.
- P2 Şablon Standartları ve Yorum Temizliği: `themes/default/threads/create.php`, `edit.php`, `categories/show.php` ve `partials/footer.php` dosyalarındaki tüm HTML yorumları (`<!-- -->`) temizlendi; `FrontendBehaviorPolicyTest` tüm `themes/default/` dizinini tarayacak şekilde genişletildi.
- P2 Bildirimler ve SweetAlert2: Bülten formu başarı/hata geri bildirimleri SweetAlert2 toast ve dataset (`data-swal-*`) mekanizmasına geçirildi; `app.js` ve `theme-customizer.js` içindeki boş `catch` blokları güvenli uyarılara dönüştürüldü.
- P1/P2 CI ve E2E Testleri: `.github/workflows/ci.yml` iş akışına Playwright testi eklendi; `tests/E2E/pages/admin-customizer.spec.js` gerçek oturum, tema modu kaydetme, yenileme, sıfırlama ve mobil duyarlılık senaryolarıyla zenginleştirildi (6 test, %100 başarılı).
- Yeni Entegrasyon Testi: `tests/Integration/CategoryWebControllerTest.php` eklendi; 404 durumu, sayfalama ve önek filtreleme davranışları doğrulandı.
- Nihai Kalite Doğrulaması: **1.307 PHPUnit testi (13.765 assertion, 0 hata, 0 başarısızlık)**; PHPStan Seviye 8 (1.615 dosya, 0 hata); Vitest (9 test); Playwright (7 test); asset derlemesi tam yeşil.

## [2026-09-08 17:00 +03] FAZ 1-9 NİHAİ KAPSAMLI DENETİM VE DOĞRULAMA (FULL SWEEP)

- P0/P1 Eksiksiz Çözümleme: `ThreadWebController::index` için `sort` (`recent`, `oldest`, `views`), `status` (`locked`, `pinned`, `solved`) filtreleri controller/query/repository boyunca bağlandı; sayfalama bağlantılarında filtrelerin korunması sağlandı.
- P1 Konu İçi Çözüm İletisi ve Sayfalar Arası Zıplama: Konu içindeki çözüm iletisinin hangi sayfada yer aldığı dinamik olarak hesaplanarak `$solutionJumpUrl` üzerinden hedeflenen sayfaya ve `#post-{id}` çapasına doğrudan zıplama desteği getirildi.
- P1 Dinamik Postbit Düzeni: Kullanıcının kayıtlı tercihlerinden (`UserThemePreferenceRepositoryInterface`) `postbit_layout` (`horizontal`/`vertical`) dinamik okunarak şablona bağlandı.
- P1 Form Durumunun Korunması (Old Input): Konu oluşturma hatasında `oldTitle`, `oldContent`, `oldCategoryId`, `oldPrefixId` değerlerinin form alanlarına otomatik doldurulması sağlandı; boş yanıt denetimi ve son mesaja dinamik sayfalama yönlendirmesi eklendi.
- P1 Router & E2E Çevre İzolasyonu: Built-in PHP server için `server.php` router script'i eklendi; Playwright ortamında SQLite veritabanı değişkeninin CLI ortamında güvenle korunması sağlandı.
- E2E Genişletmesi: Playwright test kapsamı 17/17 teste genişletildi (`tests/E2E/pages/admin-customizer.spec.js` ve `tests/E2E/manifest-coverage.spec.js`), tüm testler %100 başarılı oldu.
- PHPStan Seviye 8 Tam Kapsam: 1.617 dosyanın tamamında 0 hata (`[OK] No errors`).
- PHPUnit Tam Paket: **1.307 test, 13.803 assertion, 0 hata, 0 başarısızlık (%100 yeşil)**.
- Kaynak Manifestosu ve Hafıza: `18-source-manifest.md` 2.492 dosya ve güncel SHA-256 sağlama toplamları ile baştan sona güncellendi.

## [2026-09-08 19:00 +03] PLAN VE MİMARİ DENETİM EKSİKLERİNİN KAPATILMASI (AUDIT CLOSURE)

- P1 Önek Sözleşmesi ve PHPStan Seviye 8: `ThreadPrefixRepositoryInterface::findForCategory(int $categoryId, ?int $roleId = null)` imzası veritabanı implementasyonuyla eşitlendi; `ThreadWebController` içindeki gereksiz `method_exists` ve tür kontrolleri temizlenerek 1.617 dosya üzerinde PHPStan Seviye 8 sıfır hata ile doğrulandı.
- P1 Attachment Güvenliği & Mimari Standartlar: `AttachmentService::deleteAttachment` dosya silme başarısızlıklarını bastırmak yerine i18n anahtarı üzerinden loglar hale getirildi; kod tabanı yorum satırı ve hardcoded metin denetimlerinden (NoUserVisibleHardcodedTextTest) %100 başarıyla geçti.
- P1 Playwright Gerçek Sayfa Kapsamı: `tests/E2E/pages/admin-customizer.spec.js` sahte sayfa yerine gerçek forum DOM'u (`/`) üzerinde tema paneli, mod değişimi ve sıfırlama işlevlerini doğrulayacak şekilde genişletildi (18 test tam yeşil).
- Nihai Doğrulama: **1.310 PHPUnit testi (13.825 assertion, 0 hata, 0 başarısızlık)**; Vitest (9 test); Playwright (18 test); Asset build manifest senkronizasyonu; `18-source-manifest.md` güncellendi.

## [2026-09-08 20:00 +03] PLAN VE MİMARİ DENETİM BULGULARININ TAM GİDERİLMESİ (FINAL AUDIT REMEDIATION)

- P1 Konu İçeriği ve İlk İleti Senkronizasyonu: `CreateThreadHandler` ve `UpdateThreadHandler` kanonik içerik kaynağı olarak post repository ile entegre edildi. Konu düzenlendiğinde ilk `Post.content` ile `Thread.content` atomik olarak senkronize edildi.
- P1 İçerik Bütünlüğü ve Güvenli Saklama: `CreateThreadHandler` ve `UpdateThreadHandler` içindeki yıkıcı regex filtreleri (`/--/`, `DROP TABLE`) ve erken `htmlspecialchars` temizlendi; meşru SQL/kod örnekleri, `A & B` ve `<div>` ifadeleri bozulmadan saklanır hale getirildi.
- P1 Yönetim Paneli Gerçek Sistem Sağlığı: `DashboardQueryService` içine veritabanı, önbellek pingleme, disk alanı ve arama motoru kontrolü yapan `getHealthStatus(): array` eklendi; `system_health.php` şablonundaki sabit `100%` göstergeleri dinamik metriklerle değiştirildi.
- P1 Tema Tercihleri ve Yarış Durumu: `theme-customizer.js` sıfırlama eylemi iki ayrı istek yerine tek bir atomik `PUT /api/v1/user/theme-preferences` isteğine bağlandı. Yönetim paneli tercihleri `admin_theme_mode` ve `admin_theme_accent` anahtarlarıyla foruma müdahale etmeyecek şekilde ayrıştırıldı.
- P1 Reaksiyon Arayüzü ve Sunucu Senkronizasyonu: `postbit.js` yerel sayaç artırıp azaltmak yerine sunucunun döndürdüğü `summary.reactions` ve `summary.user_reaction` verisini esas alacak şekilde RESTful PUT/DELETE ile güncellendi; `401/403/422/429/500` hataları için SweetAlert2 toast bildirimleri entegre edildi.
- P1 Gerçek SQL Sorgu Sayımı: `tests/Architecture/PerformanceQueryCountTest.php` gerçek PDO statement ve query infazlarını sayan `CountingPdo` / `CountingPdoStatement` ile baştan yazılarak kategori, konu ve yanıt toplu sorgularında O(1) query sınırları (`<= 1` sorgu) kesin doğrulandı.
- P1 CI ve E2E Kapsam Bütünlüğü: `.github/workflows/ci.yml` yalnızca 2 dosya yerine tüm Playwright test paketini çalıştıracak şekilde güncellendi; `forum-flow.spec.js` ve `thread-view.spec.js` içindeki sessiz `if (count > 0)` atlamaları gerçek DOM elemanı iddialarıyla (`expect(...)`) sıkılaştırıldı (18 test tam yeşil).
- P1/P2 Kalite ve Uyumluluk Doğrulaması: **1.313 PHPUnit testi (13.869 assertion, 0 hata, 0 başarısızlık)**; PHPStan Seviye 8 (1.617 dosya, 0 hata); Vitest (9 test); Playwright (18 test); Asset build manifest senkronizasyonu.

## [2026-09-08 22:45 +03] FAZ 1-9 SON KAPSAMLI DENETİM VE EKSİK KAPATMA (GOAL CLOSURE)

- P1 Dashboard Sistem Sağlığı Dinamik Adaptör İsimleri & i18n Eşitliği: `DashboardQueryService` içindeki sabit metinler (`Local Disk`, `SQL Fallback`) yerine yapılandırılmış servis adaptörleri (`storage_adapter`, `search_adapter`) dinamik çözümlendi; `storage_adapter` ve `search_adapter` anahtarları `admin.php` TR/EN/DE kataloglarına eklendi, snapshot (`translation_snapshot.json`) güncellendi ve `FeatureSnapshotParityTest` (3/3) doğrulandı.
- P1 API Hardcoded İçerik Temizliği: `ThreadApiController` içinde kalan sabit `'Thread discussion content'` kaldırıldı; boş gövde durumunda doğrulama hatası döndürülmesi veya mevcut konu içeriğinin korunması sağlandı, `NoUserVisibleHardcodedTextTest` mimari testi korundu.
- P1 Kararlı İleti Sıralaması: `EntityManagerPostRepository::findByThread` metodunda aynı zaman damgalı iletiler için `['created_at' => 'ASC', 'id' => 'ASC']` ile id bazlı ikincil sıralama sağlandı.
- P1 Konu ve Kategori Erişim Matrisi Güçlendirmesi: `ThreadWebController` ve `CategoryWebController` içine `PrincipalAuthorizationInterface` enjekte edilerek özel konular (`is_private`) ve pasif kategoriler (`is_active = false`) için yetkisiz kullanıcılara 403 erişim engeli ve liste filtreleme garantisi getirildi.
- P1 Konu Kronolojik İleti Numaralandırması: İlk sayfada çözüm iletisini listenin en başına taşıyan `usort` sıralaması kaldırılarak soru iletisinin doğal `#1` numarası korundu; çözüm keşfi sayfa üstü özet kartı (`#solution-summary`) ve `$solutionJumpUrl` bağlantısıyla sağlandı.
- P1 Zengin Metin, Markdown ve BBCode Alıntı Formatlayıcı: `MarkdownEditorFormatter` çok satırlı kod blokları, standart `<code>` inline kod, yazar etiketli `[quote="author"]` ve anonim `[quote]` blokları, güvenli markdown linkleri ve XSS filtrelemesiyle zenginleştirildi; `MarkdownEditorFormatterTest` (11 test) ve `RichEditorTest` %100 doğrulandı.
- P1 Tema Customizer ve Buton Seçici İzolasyonu: `admin-theme-customizer.js` içindeki `data-theme-accent` dinleyicisinin `<html>` kök etiketini yakalayarak sıfırlama butonunu bloke etmesi `button[data-theme-accent]` ile çözümlendi; tema sıfırlama eylemi Playwright E2E ortamında test edilip doğrulandı.
- P1 Asset Boru Hattı ve Script Enqueue: `StyleLoader` içine `postbit.js` (`theme_postbit_js`) script kaydı ve defer özniteliği eklendi; istemci tarafı reaksiyon REST senkronizasyonu ve alıntı ekleme canlı DOM'a bağlandı.
- P1 Güvenlik ve Yetki Entegrasyon Testleri: `ThreadWebControllerFlowTest` (13 test), `CategoryWebControllerTest` (5 test) ve `AccessMatrixBoundaryTest` (6 test) özel konu ve pasif kategori erişim sınırlarını doğrulayacak şekilde genişletildi.
- Nihai Kalite Doğrulaması: **1.339 PHPUnit testi (13.925 assertion, 0 hata, 0 başarısızlık)**; PHPStan Seviye 8 (1.617 dosya, 0 hata); Vitest (9 test); Playwright (19 test); 32 Mimari test (111 test, 4.873 assertion); sıfır yorum kuralı tam uyumlu.
