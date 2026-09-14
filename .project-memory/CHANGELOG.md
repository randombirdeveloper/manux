> Son güncelleme: 2026-09-14

# Hafıza Güncelleme Geçmişi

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
