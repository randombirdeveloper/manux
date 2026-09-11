# Changelog

## [2026-09-11] URL ve tarih yönetimi planı — kapsam tamamlama (sürüm 2)

- Planın altı URL kombinasyonu, bağımlı tarih seçenekleri, admin istek/hata sözleşmeleri ve yalnız tarih/yalnız URL değişiminde bağımsız legacy geçişi tamamlandı.
- Tenant/worker revision etkinleştirmesi, tema pathname bağımlılıkları, 12 somut uygulama işi ve 301 cache'i sonrası döngüsüz geri alma koşulları eklendi.
- Yalnız plan ve hafıza kayıtları güncellendi; uygulama kodu/aktif ayar/veritabanı değiştirilmedi, test/build çalıştırılmadı.

## [2026-09-11] Yönetilebilir URL dili ve tarih gösterimi planı

- `docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md`: arayüzü izleyen veya sabit URL dili, bağımsız dil öneki, yerel/sabit/sayısal tarih biçimleri, bölge ve saat dilimi seçenekleri planlandı.
- Yönetim paneli önizlemesi, tenant kapsamlı revizyonlu kayıt, eski URL alias'ları, SEO/cache uyumu, merkezi tarih servisi ve doğrulama/geri alma koşulları tanımlandı.
- Yalnız dokümantasyon hazırlandı; uygulama kodu, aktif ayarlar ve veritabanı değiştirilmedi. Test/build çalıştırılmadı.

## [2026-09-11] Konu detayında standart forum istatistikleri

- Sayfanın altındaki özel kompakt görünüm kaldırıldı; normal şablon ve Page Builder, diğer forum sayfalarıyla aynı `ForumStatsComponent` global görünümünü kullanır. Eski kayıtlı `compact` değeri de standart görünüme düşer; veritabanı düzeni değiştirilmez.

## [2026-09-11] Konu detay görünümü ve üye kartı düzeltmesi

- Başlık, durum rozetleri ve konu içi arama semantik tema sınıflarıyla yenilendi; konu sayfasının header, içerik ve footer hizası 1248 px genişlikte birleştirildi.
- Kilit bildirimi amber zemin, dairesel ikon ve yavaş opaklık animasyonuyla badge görünümüne geçti; azaltılmış hareket tercihinde animasyon kapatılır.
- Mesaj listesinin üstüne Yatay (yan yana) / Dikey (alt alta) seçicisi eklendi. Tercih tenant, tema ve kullanıcı ayrımıyla tarayıcıda saklanır; yönetici override ayarı korunur. Dar ekranda mesaj okunabilirliği için iki düzen de dikey akışa uyarlanır.
- Üye kartının Page Builder yolunda eksik olması giderildi. Klavye, hover, mobil modal odak yönetimi ve HTMX temizliği düzeltildi; konumlandırma CSP stil kaydını kullanır. Doğrulanmış açma sözleşmesi olmayan sosyal eylemler gösterilmez.
- Doğrulama: ayrı SQLite fixture üzerinde 8 Playwright testi, 9 Vitest testi, ilgili PHP testleri ve PHPStan. Tam PHP koşusu ve kalan eski snapshot farklarının ayrıntıları `tests/artifacts/thread-refresh/validation.md` dosyasındadır.

## [2026-09-10] Ortak forum kart standardı, dengeli boşluk sistemi, katlanabilir bölümler ve tam genişlikli arama

- **Ortak Kart Standardı (`.forum-card`, `.panel`)**:
  - Tema rengine uygun zemin (`--color-surface`), ince çerçeve (`--color-border`) ve 12 px köşe yuvarlaklığı (`--radius-card, 12px`).
  - En az 44 px yükseklikte başlık satırı (solda ikon ve bölüm adı; sağda sayaç, görünüm kontrolleri ve aç/kapat butonu).
  - Başlık ile içerik arasında ince ayırıcı; kapanmış kartta (`.panel--collapsed`) yalnız başlık satırı görünür ve altındaki fazladan boşluklar (`padding-bottom: 0 !important; border-bottom: none;`) sıfırlanır.
  - Konu satırları tek dış kart içerisinde ayırıcılarla listelenir, mükerrer kalın çerçeveler kaldırıldı.
- **Kompakt Breadcrumb Kartı**:
  - Sayfa içerik genişliğinde, kendi zemin ve çerçevesi olan kompakt bir kart (`.breadcrumb-bar.forum-card.w-full`) olarak yapılandırıldı.
  - Masaüstünde 12 px dikey / 20 px yatay, mobilde 8 px dikey / 16px yatay padding; 16 px masaüstü / 12 px mobil alt margin uygulandı.
  - `Ana Sayfa › Duyurular & Güncellemeler` ve `Ana Sayfa › Tartışmalar` zinciri sunuldu; mevcut sayfa bağlantısız ve `aria-current="page"` olarak işaretlendi.
  - İç içe container kaynaklı girinti kaldırıldı; breadcrumb, sayfa başlığı ve içerik kartlarının dış kenarları tam hizada buluştu.
- **Boşluk Sistemi Standartlaştırması**:
  - Üst menüden ilk karta mesafe: 24 px masaüstü / 16 px mobil.
  - Breadcrumb ile başlık kartı arası: 16 px masaüstü / 12 px mobil.
  - Diğer kartlar arası mesafe: 24 px masaüstü / 16 px mobil.
  - İçerik kartı iç boşluğu (padding): 24 px masaüstü / 16 px mobil.
  - Başlık–içerik aralığı (kart içi): 16 px masaüstü / 12 px mobil.
  - Son kart ile footer arası: 24 px masaüstü / 20 px mobil.
  - Kart margin’i ile container padding’inin çakışması (`.site-main > .site-container { padding-top: 0 !important; padding-bottom: 0 !important; }`) önlendi.
- **Sayfa Başlığı ve Aç/Kapat Yönetimi**:
  - Kategori başlığındaki klasör ikonu 44×44 px ikon alanına (`.category-header__icon-box`) alındı; başlık ve açıklama aynı kartta toplandı, "+ Yeni konu" butonu sağda yer alıp dar ekranda (<= 640px) 12 px boşlukla alt satıra geçecek şekilde esnetildi.
  - İçerik kartları (Kategoriler, Sabit konular, Tartışma listesi, Forum istatistikleri, Duyuru ve Üye özeti) bağlam ve widget kimliğine duyarlı (`collapse_${contextKey}_${widgetId}`) aç/kapat butonlarına kavuşturuldu; bir kategorideki tercih diğerini etkilemez.
  - Butonlarda `aria-expanded`, `aria-controls`, `aria-label` ("Bölümü daralt" / "Bölümü genişlet") ve klavye erişilebilirliği sağlandı; gizlenen gövdeler (`hidden`, `display: none !important`) klavyeyle odaklanamaz.
  - Boş sabit konu varsa bölüm gizlenir; tartışma yoksa boş durum mesajı kartın gövdesinde kalır.
- **Tam Genişlikli Arama ve Ayrıştırılmış Doğrulama**:
  - Kategori sayfasındaki 8/4 grid ve sağ sütun (`col-cat-sidebar`) kaldırılarak arama kartı başlığın altında tam genişliğe (span 12) alındı.
  - 16 px yazı boyutu, 48 px input ve buton yüksekliği; mobilde (<= 480px) buton inputun altına tam genişlikte yerleşir.
  - Arama alanına metin girildiğinde erişilebilir temizle butonu (`.search-card__clear-btn`) belirir; temizleme sonrası odak inputta kalır.
  - Boş arama gönderiminde istek engellenir, `aria-invalid="true"` set edilir, input odaklanır ve çevrilmiş uyarı SweetAlert2 toast bildirimiyle gösterilir; genel form içi flex satırını bozan inline hata yerleşimi devre dışı bırakıldı.
- **Test ve Kalite Güvencesi**:
  - E2E Playwright testleri (`category-detail.spec.js`, `thread-list.spec.js`) 320, 390, 587, 768, 1024, 1440 ve 1920 px genişliklerde, 0 px yatay taşma (reflow) ile doğrulandı.
  - PHPStan seviye 5 (0 hata), Architecture testleri (Zero comments kuralı ve çeviri snapshot paritesi), Vitest frontend testleri ve PHPUnit testleri %100 yeşil tamamlandı.

## [2026-09-10] Breadcrumb ve sayfa başlığı: ortak hiza, sadeleştirme ve boşluk yönetimi

- **Gri Bandın Kaldırılması ve Sayfa Zemini**: `.breadcrumb-bar` üzerindeki gri arka plan ve alt çizgi kaldırılarak sayfanın doğal zeminine oturtuldu. `ev ikonu · Ana Sayfa › Tartışmalar` akışı sağlandı; Ana Sayfa tıklanabilir linke, Tartışmalar ise `aria-current="page"` aktif elemanına kavuşturuldu.
- **Yatay Hiza ve Çift Container Temizliği**: `BreadcrumbComponent` içerisindeki mükerrer `<div class="site-container">` kaldırılarak breadcrumb, sayfa başlığı ("Tartışmalar"), arama araç çubuğu ve konu panelinin tam olarak aynı sol çizgide (desktop 32px, mobile 16px) başlaması sağlandı.
- **Boşlukların Tek Düzenden Yönetimi**: Navbar → breadcrumb (24px desktop / 16px mobil), breadcrumb → başlık satırı (16px desktop / 12px mobil), başlık → araç çubuğu (24px desktop / 20px mobil) ve başlık → konu sayısı rozeti (12px desktop / 8px mobil) mesafeleri tek elden hizalandı; margin çakışmaları giderildi.
- **Başlık, Sakin Rozet ve 44px Buton**: Konu sayısı rozeti sakin ve nötr bir tasarıma geçirildi; "+ Yeni konu" butonuna en az 44 px yükseklik verilerek dikeyde ortalandı ve dar ekranda başlığı sıkıştırmadan 12 px boşlukla alt satıra geçmesi sağlandı.
- **Tipografi ve İki Çıktı Uyumu**: Metinler 13 px normal ağırlığa, mevcut sayfa 500 font-weight'e getirildi; küçük nötr oklar ve FontAwesome ev ikonu ortalandı. `BreadcrumbComponent` ile `partials/breadcrumbs.php` çıktıları ortaklaştırıldı.

## [2026-09-10] Tartışmalar sayfası: ferah tasarım ve Tekli / İkili görünüm

- **Tam Genişlikli Yerleşim (1440 px)**: 8/4 bölünmüş ve sağ tarafı boş arama sütunu olan eski düzen kaldırıldı; `DatabasePageLayoutRepository` varsayılan `threads_index` düzeni tek sütuna (span 12) alındı.
- **Tek Panel Tasarımı (`.discussion-panel`)**: Ayrı kutu çerçeveleri, kırmızı çevre çizgileri ve hover sırasındaki zıplama hareketleri kaldırılarak ince ayırıcılarla ayrılmış, 12 px yuvarlatılmış tek dış çerçeve içinde ferah liste yapısı uygulandı.
- **Tekli / İkili Görünüm Geçişi (`threads_view_mode`)**: Masaüstünde kullanıcının tek sütun veya iki sütunlu ızgaraya anında geçiş yapabilmesi sağlandı; tercih tarayıcı `localStorage`'ında saklandı ve sayfa yenilemelerinde korundu. 1024 px altında görünüm seçici gizlenerek otomatik tek sütuna geçildi.
- **Gelişmiş Araç Çubuğu (`.threads-toolbar`)**: "Forumda ara..." yer tutuculu `/search` formu, Sıralama ("En yeni", "En eski", "En çok görüntülenen"), Durum ("Tümü", "Sabitlenmiş", "Çözülmüş", "Kilitli") ve Önek filtreleri tek satırda birleştirildi; mobilde erişilebilir filtre aç/kapa butonu sağlandı.
- **Bileşen Uyumluluğu**: `ThreadListComponent` için `presentation=discussion-index` seçeneği eklendi; Page Builder ve HTMX kısmi yanıtlarında tam liste şablonu birliği sağlandı.
- **Çoklu Dil & Doğrulama**: TR/EN/DE katalogları güncellendi (`translation_snapshot.json` senkronize edildi); Playwright E2E testleri (320px–1920px), PHPUnit (1367 test), PHPStan ve Vitest testleri %100 yeşil tamamlandı.

## [2026-09-10] Ana sayfa tasarım geliştirme uygulaması (Faz 1 - 7)

- **Faz 1 (Yerleşim ve Page Builder Uyumu)**: Varsayılan ana sayfa masaüstünde ~70/30 iki sütunlu düzene alındı; `forum-overview` tartışmaları ana sütunun en üstüne, `category-list` altına taşındı; yan sütuna duyuru ve üye özeti yerleştirildi. Page Builder renderer ve overview deduplication mekanizmalarıyla çift widget üretimi engellendi.
- **Faz 2 (Karşılama ve Katılım Eylemleri)**: Giriş yapan üyeler için tek satırlık kompakt karşılama kartı (`hero-card--member`) ve "+ Yeni konu" butonu; misafirler için sade başlık ve "Topluluğa katıl" birincil CTA'sı uygulandı.
- **Faz 3 (Tartışma Sekmeleri ve Konu Satırları)**: "Yeni", "Aktif", "Popüler" sekmeleri eklendi; `DatabaseOverviewQueryPort::fetchActiveTopics` ile son aktiviteye göre tekil konular listelendi. Konu satırlarında iki satırlık başlık kırpma, belirgin yanıt rozetleri ve deterministik WCAG AA uyumlu 6 renkli avatar paleti (`overview-avatar--palette-1..6`) sunuldu.
- **Faz 4 (Kategori, Duyuru, Üyeler ve İstatistik)**: Kategori kartları iç içe kutulardan arındırılarak ince ayırıcılarla sadeleştirildi; duyuru bileşenine erişilebilir `data-announcement-toggle` genişletmesi eklendi; üye bileşeni "Topluluk üyeleri" başlığıyla mobilde tek sıraya alındı ve `data-members-toggle` eklendi; istatistikler mobilde 2x2 kompakt grid düzenine geçirildi.
- **Faz 5 (Görsel Sistem, Tipografi ve Metinler)**: `--text-dark-dim` değeri `#8896ab` yapılarak ikincil metin kontrastı WCAG AA (>= 4.5:1) düzeyine yükseltildi; Türkçe çoğul uyumsuzlukları ("2 kategoriler" yerine "2 kategori") düzeltildi ve TR/EN/DE katalogları senkronize edildi.
- **Faz 6 (Footer ve Son Mobil Düzenlemeler)**: Mobilde marka açıklaması ve hızlı bağlantılar kompaktlaştırıldı; bülten formu ve dil seçimi taşmadan dikey alan tasarrufu sağlandı; liderlik tablosu yatay taşmaya karşı korundu.
- **Faz 7 (Doğrulama ve Teslim)**: Playwright E2E testleri (320px - 1920px), PHPUnit (1366 test, 14054 assertions), PHPStan seviye 5 ve Vitest %100 yeşil; mobil sayfa yüksekliği 3299 px'den 2889 px'e indirildi (410 px tasarruf), ilk konuya erişim 625.7 px'den 594.7 px'e çekildi; CSS gzip 23.60 kB ile 50 kB bütçesi korundu.

## [2026-09-10] Ana sayfa tasarım planı

- Mevcut çalışma `08c2eb2` başlangıç commit’i ile kaydedildi; `scratch/` ve `tests/artifacts/` yerelde bırakıldı.
- `docs/roadmap/ana-sayfa-tasarim-plani.md`: kabul edilen sekiz öneri, altı uygulama aşaması ve doğrulama/teslim aşaması olarak dosyalar ve kabul ölçütleriyle planlandı.
- Kayıtlı Page Builder düzeni, Overview aktif konu tekilleştirmesi, üye verisinin anlamı ve geri alma yolu plana dahil edildi.
- Bu aşamada uygulama kodu değiştirilmedi; test paketleri yeniden çalıştırılmadı.

All notable changes to this project are documented in this file.

## [2.9.0] - Modernized Semantic Theme System, Tailwind-Independent Forum Rendering, and Asset Pipeline (2026-09-09)

### Theme Architecture & Tailwind Independence (P0/P1)
- **Zero Tailwind Runtime Dependency for Public Forum**: Refactored the default forum theme from Tailwind utility dependencies to a modular, semantic design system adhering to CSS cascade layers (`reset, tokens, base, vendor, layout, components, pages, overrides`). Enforced `[hidden], .hidden { display: none !important; }` to prevent element jumping when Tailwind is blocked.
- **StyleLoader Scope Segregation**: Fixed `StyleLoader` to strictly decouple forum assets from admin assets. In `forum` scope, Tailwind CSS and Tailwind CDN scripts are never enqueued or rendered in either debug or production mode.
- **Semantic CSS System**: Added `themes/default/assets/css/forum.css` and `themes/default/assets/css/pages.css` providing semantic classes (`.category-grid`, `.category-card`, `.thread-card`, `.pinned-thread-card`, `.site-statistics-section`, `.search-box-form`, `.overview-*`, `.profile-*`, `.leaderboard-*`).
- **Responsive & Reflow Compliance (P0)**: Eliminated document-level horizontal overflow across 320px, 390px, 768px, 1024px, 1440px, and 1920px viewports (verified with automated Playwright reflow tests).
- **Accessible Touch Target Sizing**: Updated mobile navigation toggle and interactive controls to satisfy the 44x44px minimum touch target recommendation (WCAG 2.2 AA).

### Component Modernization & Data Presentation (P1)
- **Consistent Enriched Topic Presentation**: Standardized `ThreadListComponent`, `ForumController`, and `ThreadDataProvider` to utilize `ThreadListEnricher` with batch queries for author resolution, reply counts, prefixes, and last post info. Replaced misleading hardcoded "Yönetici" / 0 reply fallbacks with `admin.common.unknown_author`.
- **Guest Profile Privacy**: Separated public profile details from personal preferences in `themes/default/user/profile.php`. Email addresses, avatar upload controls, and personal preference forms are strictly restricted to the profile owner (`$isSelf`).
- **Unconfigured Widget Suppression**: Updated `PollWidgetComponent` and `PageBuilder` to suppress unconfigured widgets with empty questions or absent data, preventing broken or placeholder content from rendering.
- **Frontend Translation Context**: Corrected login screen, header, and mini-header translation keys from admin namespaces to dedicated frontend namespaces (`theme.header.popular_categories`, `theme.sidebar.welcome_member`, `threads.create_new`).
- **P0 Leaderboard Route Resolution**: Fixed canonical port DI resolution in `GamificationDIServiceProvider` and `LeaderboardController` ensuring `/leaderboard` cleanly renders with the main theme layout.

### Asset Pipeline & Build Optimization (P2)
- **Atomic Asset Manifest Replacement**: Refactored `bin/build-assets.php` to strictly honor `--dry-run` without creating directories or writing files. Manifests are updated atomically using temporary file renaming (`rename()`).
- **Unified Vite Theme Build**: Added multi-entry Vite build (`app.js`, `header.js`, `postbit.js`, `style.css`) producing hashed bundles with SHA-384 integrity and SHA-256 hashes recorded in `themes/default/manifest.json`.
- **CSS Budget Compliance**: Compiled and minified forum CSS gzip size is 14.96 kB, well below the 50 kB performance budget.
- **Zero Comments & Strict Clean Architecture**: Verified 100% adherence to `agents.md` zero comments (`//`, `#`, `/* */`) rule across all modified PHP and JS files.

### Quality Gates & Verification
- **PHPUnit**: 1,354 tests, 13,987 assertions, 0 failures, 0 errors (%100 green).
- **PHPStan**: Level 8 clean across 1,628 codebase files (`[OK] No errors`).
- **Vitest**: 9 frontend unit tests passing (%100 green).
- **Playwright**: 28 end-to-end user journeys passing on real Chromium instances (%100 green).

## [2.8.1] - Access Boundary Matrix, Content Sanitization Guard, and Event Delegation (2026-09-08)

### Security & Access Control
- **Access Boundary Matrix Test**: Created `tests/Integration/Security/AccessMatrixBoundaryTest.php` covering permission boundaries across guest, member, moderator, and admin roles (enforcing `thread.edit_any`, `thread.pin`, and `thread.lock`).
- **Search SQL Fallback Data Leak Prevention**: Hardened `SearchManager::searchSqlFallback` to exclude sensitive user credentials (`password_hash`, `two_factor_secret`) from search payloads.

### Functional Defect Resolution & Data Integrity
- **Thread & First Post Content Synchronization (P1)**: Resolved dual-storage inconsistency where editing a thread previously updated only `threads.content` while leaving the first `posts.content` unchanged. Integrated `PostRepositoryInterface` into `UpdateThreadHandler` to atomically sync the opening post.
- **Form State Retention on Validation Errors**: Updated `themes/default/threads/edit.php` to retain `$oldTitle`, `$oldCategoryId`, and `$oldContent` upon validation failure, preventing user input loss.
- **Real-Time Admin Health Metrics (P1)**: Updated `system_health.php` with real-time audit timestamp (`checked_at`), active/inactive status labels, and dynamic database and queue probes.
- **Theme Customizer Race Condition & Admin Isolation (P1)**: Isolated admin theme customizer keys (`admin_theme_mode`, `admin_theme_accent`) in `admin-theme-customizer.js` to ensure admin styling never mutates public forum preferences.
- **Postbit Event Delegation & Concurrency Lock**: Refactored `postbit.js` with document-level event delegation and request in-flight locks (`btn.dataset.loading`), ensuring dynamic SPA/HTMX posts receive reaction handlers and rapid clicks are handled idempotently.

### Performance & Architectural Testing
- **Bounded Author Lookup SQL Counting**: Augmented `PerformanceQueryCountTest` with explicit query count assertions (`assertLessThanOrEqual(1, CountingPdo::$queryCount)`) for bulk author resolution.
- **E2E Spec Parity & Strict Assertions**: Upgraded `manifest-coverage.spec.js` to verify HTTP non-500 status on all manifest routes. Removed conditional passes (`if (count > 0)`) in `admin-customizer.spec.js` with strict element visibility assertions.

### Quality Gates & Verification
- **PHPUnit**: 1,317 tests, 13,881 assertions, 0 failures, 0 errors (%100 green).
- **PHPStan**: Level 8 clean across 1,617 codebase files (`[OK] No errors`).
- **Vitest**: 9 frontend unit tests passing.
- **Playwright**: 18 end-to-end user journeys passing on real Chromium instances.

## [2.8.0] - Audit Remediation, Content Integrity, Real-Time System Health, and Bound Performance Gates (2026-09-08)

### Functional Defect Resolution & Data Integrity
- **Thread & First Post Content Synchronization (P1)**: Resolved dual-storage inconsistency where editing a thread previously updated only `threads.content` while leaving the first `posts.content` unchanged. Integrated `PostRepositoryInterface` into `UpdateThreadHandler` to atomically sync the opening post.
- **Content Integrity & Formatting (P1)**: Removed destructive regex filtering (`/--/`, `DROP TABLE`) and premature HTML escaping from `CreateThreadHandler` and `UpdateThreadHandler`. Preserved raw code blocks, SQL snippets, and special characters (`A & B`, `<div>`).
- **Real-Time Admin Health Metrics (P1)**: Replaced hardcoded `100%` and static statuses in `system_health.php` with dynamic health probes in `DashboardQueryService` (evaluating database connectivity, cache ping, storage disk health, and search engine availability).
- **Theme Customizer Race Condition & Admin Isolation (P1)**: Replaced concurrent dual PUT requests on reset with a single atomic endpoint payload in `theme-customizer.js`. Isolated admin theme customization to `admin_theme_mode` and `admin_theme_accent` in `localStorage` to prevent bleed-through into forum preferences.
- **Post Reaction State Synchronization (P1)**: Refactored `postbit.js` reaction handling to use RESTful PUT/DELETE, directly updating client counters from the server's authoritative `summary.reactions`. Added SweetAlert2 toast error feedback for 401, 403, 422, 429, and 500 responses.

### Performance & Architectural Testing
- **Real PDO Query Counting (P1)**: Completely rewrote `PerformanceQueryCountTest` with `CountingPdo` and `CountingPdoStatement` (leveraging `PDO::ATTR_STATEMENT_CLASS`). Strictly verified O(1) query upper bounds (`<= 1` queries) for batch category retrieval, thread listing, author lookup, reply counts, and last post resolution.
- **E2E Test Scope & Assertion Rigor (P1)**: Expanded `.github/workflows/ci.yml` to execute the entire Playwright test suite rather than an isolated subset. Replaced conditional `if (count > 0)` passes with strict DOM element expectations across `forum-flow.spec.js` and `thread-view.spec.js`.

### Quality Gates & Verification
- **PHPUnit**: 1,313 tests, 13,869 assertions, 0 failures, 0 errors (%100 green).
- **PHPStan**: Level 8 clean across 1,617 codebase files (`[OK] No errors`).
- **Vitest**: 9 frontend unit tests passing.
- **Playwright**: 18 end-to-end user journeys passing on real Chromium instances.

## [2.7.0] - Comprehensive Modernization, End-to-End Test Automation, and Clean Architecture Stabilization (2026-09-08)

### Core Functional & P0/P1 Fixes
- Added missing `themes/default/partials/thread_prefix.php` component with localized accessibility, dynamic data attributes, and fallback handling.
- Implemented category and thread list pagination, filtering by sort order (`recent`, `oldest`, `views`) and thread status (`locked`, `pinned`, `solved`), preserving query params across links.
- Fixed thread reply count calculation to show the true total replies (`$totalReplies`) independently of current pagination slice.
- Implemented cross-page solution detection (`$solutionJumpUrl`) to redirect to the exact page and `#post-{id}` anchor containing the marked solution.
- Implemented dynamic postbit layout resolution (`horizontal`/`vertical`) based on persistent user theme preferences.
- Added form input retention (`oldTitle`, `oldContent`, `oldCategoryId`, `oldPrefixId`) on thread validation failures and dynamic anchor jump on new reply creation.

### Performance & Architectural Boundaries
- Completely eliminated N+1 author queries in `ThreadWebController` and `CategoryWebController` via bulk author resolution (`findBy(['id' => $authorIds])`).
- Removed all direct repository lookups and logging from presentation templates (`postbit.php`, `sidebar.php`, `forum-statistics.php`).
- Refactored `UserThemePreferenceApiController` and `TranslationOverrideApiController` to inject interfaces instead of instantiating concrete persistence classes.
- Ensured zero use of global `app()` container fallbacks in web controllers, adhering to strict constructor dependency injection.

### Theme, UX & Design System
- Synchronized default forum theme (`app.js`) and theme customizer (`theme-customizer.js`) to support `light`, `dark`, `auto`, and `system` modes while preserving user-selected accent palettes.
- Enhanced newsletter form submission feedback using SweetAlert2 toasts and dataset attributes.
- Eliminated all HTML comments from presentation templates across `themes/default/`.

### End-to-End Automation & Quality Gates
- Added built-in PHP server router script (`server.php`) and configured Playwright webServer environment for isolated testing.
- Expanded Playwright E2E suite to 17 tests covering admin theme customization, mobile viewports, resets, and manifest coverage.
- Updated database migration checksums for migrations `090` through `095` in `database/migration-checksums.php`.
- Maintained **PHPStan Level 8 clean status (1,617 files, 0 errors)**.
- Achieved **100% pass rate in PHPUnit (1,307 tests, 13,803 assertions)** and **Vitest (9 tests)**.

## [2.6.0] - Theme Engine, Data Integrity, Experience Modernization and Full Architecture Parity (2026-09-08)

### Security & Data Integrity
- Hardened CSRF exceptions and bounded web authentication flows.
- Refactored `UserThemePreferenceApiController` and `TranslationOverrideApiController` with explicit dependency injection, input validation, and optimistic locking consistency.
- Applied migrations `091` through `095` covering theme scopes, translation overrides, user theme preferences, page layout schema v2, and category popularity indicators.

### Experience & Unified Design System
- Unified CSS design tokens, dark and light modes, accent color palettes (`crimson`, `emerald`, `indigo`, `amber`, `cyan`), and UI framework classes across default forum and admin themes.
- Standardized theme customization with bidirectional storage synchronization and SweetAlert2 notifications.
- Enhanced header navigation, popular category shortcuts, search input, and responsive mobile behavior.

### Forum & Thread Experience
- Implemented efficient reply pagination (`page`, `perPage = 20`) with batch author pre-loading in `ThreadWebController::show` without global `app()` container bypasses.
- Refactored thread view with reply offsets, quote/solution interactions, and status indicators (pinned, locked, solved).
- Hardened reaction and quote frontend interactions with CSRF meta token fallbacks and SweetAlert2 alerts.

### Administration & Management
- Integrated popular category management with database persistence and ordering.
- Corrected notification targets in admin header navigation to route to the central notification dashboard.
- Verified role and permission guards across all administrative management endpoints.

### Quality, Architecture & Internationalization
- Synchronized translation catalogs across English, Turkish, and German with snapshot verification.
- Achieved **PHPStan Level 8 with 0 errors** across all 1,614 codebase files (`phpstan analyse --memory-limit=1G`).
- Passed **1,304 PHPUnit tests and 13,749 assertions** with zero failures (100% pass rate).
- Passed all **109 Architecture tests** covering boundary enforcement, comment bans, and snapshot parity.
- Passed all **9 Vitest frontend unit tests** across admin customizer, live interactions, and HTMX extensions.
- Completely eliminated raw SQL/PDO from templates via `ForumStatisticsService` and decoupled persistence infrastructure with `RepositoryFactory`.
- Implemented full multi-page thread list pagination on `ThreadWebController::index` and `threads/index.php`.
- Optimized `postbit.php` eliminating redundant N+1 author queries when batch loaded.
- Hardened accessibility with `@media (prefers-reduced-motion: reduce)`, `#main-content` skip link, ARIA landmarks, and Escape key dismissal across dropdowns and mobile menus.
- Hardened E2E Playwright test assertions against false positives on unauthorized admin routes.
- Verified strict architecture compliance: zero first-party comments, zero hardcoded strings, strict typing, and CQRS persistence boundary adherence.

## [2.5.0] - Forum Overview Plugin Implementation (2026-09-04)

### Forum Overview Plugin (`ForumOverviewPlugin`)
- Implemented comprehensive forum activity and statistics overview plugin for homepage and Page Builder catalog.
- Added 9 content blocks: Recent topics, Recent replies, Most replied topics, Most viewed topics, Online members, New members, Top posters, Highest reputation members, and Forum totals.
- Implemented two display modes: `tabs` (default with horizontal scrollbar-free mobile support) and `columns` (customizable disjoint left/right columns with ratios 50/50, 60/40, 40/60 and mobile ordering).
- Added multi-tenant settings stored in `forum_overview_settings` table with schema versioning and resilient JSON configuration.
- Extended Page Builder core:
  - Decoupled `PageBuilderEngine` to resolve container singleton `ComponentRegistry` instead of fixed registry.
  - Added owner-aware unregistration (`unregisterOwner`) to `ComponentRegistry` and `SlotRegistry`.
  - Added `layout.{slug}.lead` automatic slot injection after the first section (or root).
  - Implemented automatic slot suppression when `forum-overview` widget is manually placed in layout to prevent duplicate rendering.
- Added `ConfigurablePluginInterface` with `getSettingsRouteName()` and dynamic admin settings links.
- Full trilingual translation parity across English, Turkish, and German catalogs without missing keys or hardcoded text.
- Added full unit and integration test suites: `OverviewSettingsTest`, `OverviewComponentTest`, `OverviewAvatarProviderTest`, and `ForumOverviewIntegrationTest`.
- Clean architecture compliance: Zero comment tokens, strict typing (`declare(strict_types=1);`), PHPStan Level 8 clean, and 109 Architecture tests passing.

## [2.4.0] - Raw SQL and Repository Boundary Centralization (2026-09-04)

### Architecture & Persistence Isolation
- Completely eliminated `EntityStoreInterface`, `Connection`, and direct `PDO` dependencies from `Application`, `CQRS`, `Http\Controllers`, `View`, and `Plugins` service layers.
- Enforced centralized persistence via canonical module domain repository interfaces (`App\Modules\*\Domain\Repository\*RepositoryInterface`) bound as singletons in `DatabaseServiceProvider`.
- Centralized simple single-table operations through the core `EntityManager` ORM and isolated raw SQL queries into authorized infrastructure query adapters.
- Refactored `SettingsSchemaManager`, `DefaultInstantSearchProvider`, `DefaultSpotlightSearchProvider`, `ThemeCustomizer`, `LayoutManager`, `CategoryDataProvider`, and `ThreadDataProvider` to consume domain repository ports.
- Strengthened architectural policy tests:
  - `ArchitectureBoundaryPolicyTest`: Validates strict persistence isolation across services, CQRS handlers, controllers, and plugins.
  - `RawSqlAllowlistTest`: Enforces that only authorized infrastructure adapters and database migrations execute raw SQL.
  - `RepositoryBindingCoverageTest`: Validates that every canonical domain repository interface has a registered singleton instance in the DI container.
  - `SilentCatchPolicyTest` & `LayerDependencyAndExceptionPolicyTest`: Enforced logging and prevented silent exception swallowing across application services.
- Achieved **1,250 tests and 13,093 assertions** with a **100% pass rate** (0 failures, 0 errors, 4 deprecations, 5 intentional skips, exit code 0).

## [2.3.0] - Roadmap Implementation & Enterprise Feature Expansion (2026-09-03)

### Quality Gates, Performance & Reliability (Sprint 0)
- Reached **1,190 tests and 12,781 assertions** with a **100% pass rate** (exit code 0).
- PHPStan Level 8 verified across **872 files** with zero errors.
- Architecture test suite expanded to **100 tests and 4,534 assertions**.
- Implemented feature flag registry in `config/features.php` with safe degradation for GraphQL, Realtime, Theme Marketplace, and Licensing.
- Created `bin/backup-verify.php` and `bin/ROLLBACK.sh` disaster recovery verification and automated rollback procedures.
- Established performance query regression guards (`QueryCountRegressionTest`) and benchmark baseline manifest in `docs/performance/baseline-manifest.json`.
- Added migration idempotency test suite (`MigrationIdempotencyTest`).

### SEO, Social Metadata & Feeds (Sprint 1)
- Implemented `StructuredDataBuilder` generating JSON-LD `DiscussionForumPosting` with accepted answer annotations.
- Implemented `OpenGraphBuilder` for OpenGraph and Twitter Card metadata.
- Implemented `AtomFeedBuilder`, `FeedQueryService`, and `FeedController` with ETag and 304 Not Modified caching for `/feed`, `/feed/category/{slug}`, and `/feed/thread/{id}`.
- Added sitemap index sharding (`SitemapShardingTest`) and multi-locale hreflang link parity (`HreflangParityTest`).

### Notification Center & Realtime Hardening (Sprint 2)
- Added dedicated full-page Notification Center (`NotificationCenterController`, `NotificationQueryService`, `NotificationCommandService`) with filtering and batch mark-as-read.
- Added asynchronous email digest worker `SendDigestJob` with customizable frequencies (daily/weekly) and quiet hours.
- Applied migrations `073_add_digest_to_notification_preferences.php` and `074_add_group_key_to_notifications_table.php`.
- Hardened Mercure `ChannelAuthorizer` for private topic isolation and verified broadcast no-op when realtime is disabled.

### Q&A Mode & Advanced Poll Rules (Sprint 3)
- Added Q&A category mode with migration `075_add_qa_mode_to_categories_table.php`, single-solution invariants in `AcceptSolutionHandler`, and solved/unsolved filter support.
- Extended poll system via migration `076_extend_polls_table.php` with expiration deadlines, revote permissions, and result visibility controls in `PollApiController`.

### 2FA Recovery Codes & Session Management (Sprint 4)
- Implemented one-time hashed recovery codes via migration `077_create_two_factor_recovery_codes_table.php` and `RecoveryCodeService`.
- Added multi-device session tracking and remote revocation via migration `078_extend_user_security_sessions_table.php` and `UserSessionService`.

### Gamification & Public Leaderboard (Sprint 5)
- Implemented public leaderboard system with period filtering (`all_time`, `monthly`, `weekly`) via `LeaderboardQueryService` and `LeaderboardController`.
- Added public leaderboard opt-out via migration `079_add_leaderboard_opt_out_to_users_table.php`.
- Expanded reputation shop purchasing and daily quest progression tracking.

### Admin Theme Rendering
- Made light and dark mode changes idempotent and suppressed color transitions for the single render in which theme tokens change.
- Replaced broad class substring selectors with exact utility selectors to reduce full-page style matching work.
- Introduced subtle light-mode border tokens at 6%, 10%, and 15% opacity for dividers, standard surfaces, and emphasized controls.
- Added pressed-state semantics for theme, accent, and navigation controls and corrected header navigation mode persistence.
- Verified the complete PHP suite with 1,234 tests and 13,046 assertions; five environment-dependent tests remained skipped.

## [2.2.0] - Comprehensive Test Completion & Stability Plan (2026-09-03)

### Quality Gates & Test Infrastructure
- Reached **1,124 tests and 11,531 assertions** with a **100% pass rate** (0 errors, 0 failures, 0 warnings, 0 deprecations, exit code 0).
- Expanded Architecture test suite to 98 tests and 4,367 assertions.
- Fixed `TestExecutionFinishedSubscriber` registration in `TestIsolationExtension` and resolved SQLite temporary database file descriptor lifecycle issues in `TestDatabaseLifecycle`.
- Fixed PHP 8.4/8.5 deprecation warnings (`fputcsv` escape param and `curl_close` no-op).
- Built test support fakes in `tests/Support/`: `FakeEntityStore`, `FakeSessionAuthenticator`, `FakeAuthorization`, `FakeHttpClient`, `FakeBroadcastPublisher`, `DeterministicClock`, `RouteFixtureFactory`.
- CI pipeline in `.github/workflows/ci.yml` expanded with MariaDB, Redis, Meilisearch, Mercure, MinIO services and automated test gates.

### CQRS, Web & Auth Coverage
- Added unit tests for CQRS handlers: `UpdateThreadHandlerTest`, `DeleteThreadHandlerTest`, `RecordThreadViewHandlerTest`, `AcceptSolutionHandlerTest`, `CommandBusTest`, `UserRegistrationAndLoginHandlerTest`.
- Added end-to-end web controller flow integration tests in `ThreadWebControllerFlowTest`.
- Added unit tests for `WebAuthHelperTest`.
- Added `AdminBadgeCommandAndQueryServiceTest` covering badge CRUD, validation errors, and bulk operations.

### HTTP Middlewares, Domain & Route Matrix
- Added tests for `HtmxMiddlewareTest`, `SignedUrlMiddlewareTest`, and `TenantContextMiddlewareTest`.
- Added `DomainSpecificationsAndEventsTest` for composite specifications and domain event payloads.
- Added exhaustive `ExhaustiveRouteMatrixContractTest` covering all routes, including unreferenced and dynamic endpoints.

### Search, Media & Asynchronous Queue
- Added `DatabaseSearchFallbackTest` and `SearchManagerFallbackIntegrationTest` verifying search driver fallback to SQLite LIKE / Fulltext with metrics.
- Added `ImageProcessorIntegrationTest` and `ProcessMediaUploadJobIntegrationTest` for thumbnailing, variants, and signed URLs.

### Skeleton Plugins & Gradual TDD
- **Analytics Dashboard**: `AnalyticsDashboardIntegrationTest` for DAU/MAU, moderation response time, search miss tracking, and CSV/JSON export.
- **Reputation Store**: `ReputationStoreTest` covering daily quests, streaks, purchase atomicity, inventory badges/frames, and admin controllers.
- **PWA Plugin**: `PwaPluginTest` for lifecycle attachment, manifest endpoints, and offline service worker contracts.
- **Security Enhancements**: `SecurityEnhancementsIntegrationTest` for login anomaly detection, rate limiting, and remote session revocation.

### Disaster Recovery & Performance Quality Gates
- Built CLI tools `bin/backup.php` and `bin/restore.php` with disaster recovery integration test `DisasterRecoveryBackupRestoreTest` and runbook `docs/runbooks/backup-restore.md`.
- Added synthetic benchmark regression test `SyntheticDatasetPerformanceRegressionTest` enforcing p95 response time thresholds (Home <50ms, Thread <30ms, Search <100ms, Reply <80ms).

### Frontend & Browser Tests
- Configured Vitest and Playwright test scaffolding (`vitest.config.js`, `playwright.config.js`, `package.json` scripts).
- Created unit tests for `htmx-extensions.test.js` and `live-interactions.test.js`.
- Created Playwright E2E smoke tests in `tests/E2E/forum-flow.spec.js`.

## [2.1.0] - Comprehensive Admin Rearchitecture & Security Hardening (2026-09-02)

### Security & i18n
- Strict CSP header hardening in `config/security.php`: eliminated `unsafe-inline` and `unsafe-eval` from script and style directives.
- Created `AdminCsrfFormContractTest` and `AdminDomXssProtectionTest` architecture quality gates.
- Resolved DOM-XSS and unescaped `innerHTML` / `document.write` patterns in JavaScript files (`admin.js`, `admin-topics.js`, `table-bulk.js`).
- Localized hardcoded strings in FormBuilder, templates, and JavaScript modules; synchronized translation keys across `en`, `tr`, `de` with 100% parity.
- Added hidden CSRF fields (`csrf_field()`) across all POST/PUT/PATCH/DELETE mutation forms in Admin views.
- Removed all production comment tokens (`//`, `#`, `/* */`, `<!-- -->`) from PHP, JS, CSS, and HTML templates.

### Clean Architecture & SOLID Components
- Introduced `AdminResponder` for clean, decoupled HTTP responses (`html`, `json`, `redirect`, `validation`).
- Enforced strict dependency injection in controllers without inline fallback constructors or `app()` service locator calls.
- Refactored `TableBuilder` and `FormBuilder` into small, single-responsibility components (`TableColumn`, `TableRenderer`, `FormField`, `FieldRenderer`, `BulkActionHandler`).
- Unified CSS framework tokens under `#E0233F` flat primary color across `resources` and `themes`.
- Implemented real server-side pagination, bounded SQL queries, and zero N+1 query patterns across list controllers.

### Testing & Quality Gates
- Expanded Architecture test suite to 58 automated tests with 3,579 assertions (100% pass rate).
- Passed full PHPUnit test suite: 937 tests, 7,524 assertions (100% pass rate).
- Passed PHPStan Level 8 static analysis with 0 errors across 742 codebase files (`[OK] No errors`).

## [2.0.0] - Modern Architecture & Comprehensive Refactor

### Testing & Infrastructure
- Migrated 72 unit and integration test files to `PHPUnit\Framework\TestCase`.
- Converted all 683 raw `assert()` statements to native PHPUnit assertions (`assertSame`, `assertTrue`, `assertFalse`, `assertNotNull`, `assertStringContainsString`).
- Connected test runner directly to `vendor/bin/phpunit` with assertions enabled.
- Fixed SQLite `:memory:` connection handling and eliminated runtime DDL.

### Security
- Eliminated `role_id <= 3` hardcoded admin vulnerability in `AdminAuthMiddleware` and `AdminAuthController`.
- Replaced numeric role checks with explicit RBAC permission checking (`admin.access`) and route registry permissions.
- Secured CSRF middleware by requiring token verification via `JwtManager` and `PersonalAccessToken::verifyToken()` before accepting Bearer headers.
- Replaced default passwords in seeders and added protection against password overwrites on subsequent runs.

### Router & HTTP Layer
- Upgraded `Router::dispatchHandler` to use reflection-based parameter resolution supporting typed arguments (`int $id`, `string $slug`, `Psr7Request`).
- Implemented RFC-compliant HTTP 405 Method Not Allowed handling with `Allow` header and structured JSON error envelope.
- Fixed `routes/route_registry.php` flattening logic so public routes and aliases are correctly parsed.

### Database & Migrations
- Added migration `032_add_reputation_to_users_table.php` (`reputation INT NOT NULL DEFAULT 0`).
- Added migration `033_add_content_to_threads_table.php` (`content TEXT NULL`).
- Added migration `034_reconcile_roles_columns.php` (`code`, `is_system`, `is_default`, `badge`).
- Added migration `035_create_post_revisions_table.php` (`post_revisions` schema).
- Added migration `036_reconcile_personal_access_tokens_table.php` (`user_id`, `token_hash`, `abilities_json`, `expires_at`, `revoked_at`).
- Added migration `037_reconcile_conversation_messages_table.php` (`sender_id`, `message`, `is_read`).
- Added migration `038_add_reconciled_indexes.php` (indexes on `conversation_messages`, `audit_logs`, `reports`, `personal_access_tokens`).
- Unified and made `DatabaseSeeder.php` and `database/seed.php` fully idempotent.

### Clean Architecture & Code Quality
- Separated all multi-class files into individual PSR-4 compliant files (`Entity.php`, `PrimaryKey.php`, `Column.php`, `Version.php`, `SoftDeletable.php`, `AndSpecification.php`, `OrSpecification.php`, `NotSpecification.php`).
- Removed duplicate PsrInterfaces declarations in favor of official vendor packages.
- Strict typing (`declare(strict_types=1);`) across all PHP files.

### Admin CRUD Modules (Zero Modal / Dedicated Pages)
- Upgraded Categories module: dedicated `index.php`, `add.php`, `edit.php` (eliminated modal and inline onclick).
- Upgraded Topics module: dedicated `index.php`, `add.php`, `edit.php` with lock, unlock, delete, bulk actions.
- Upgraded Members module: dedicated `index.php`, `add.php`, `edit.php` with dynamic role code lookup, ban, unban, delete, bulk actions.
- Upgraded Roles module: standardized `add.php` and `edit.php` with system role deletion guard.
- Upgraded Plugins module: dedicated `index.php`, `add.php`, `edit.php` with toggle and uninstall.
- Upgraded Themes module: dedicated `index.php`, `add.php`, `edit.php` with customize, preset, and activate.
- Upgraded Languages module: dedicated `index.php`, `add.php`, `edit.php` with dynamic scanning and default locale switching.
- Upgraded Contact & Social modules: added store controllers and routes.
- Upgraded Private Messages module: eliminated N+1 query and added dedicated inspection page.
- Created Backups module: dedicated `index.php`, `add.php` with download and delete.
- Created Badges module: dedicated `index.php`, `add.php`, `edit.php`.
- Created Tags module: dedicated `index.php`, `add.php`, `edit.php`.
- Created Moderation Queue module: dedicated `index.php`, `edit.php` with resolve and dismiss.
- Created Audit Logs module: dedicated `index.php`, `view.php` with JSON change viewer.

### Backend Integrations & Resiliency
- Worker loop with signal handling (`SIGTERM`, `SIGINT`), backoff retry, retry failed job and purge failed jobs.
- Added SMTP mailer with TLS and AUTH LOGIN.
- Added SendMailJob and DispatchWebhookJob queue jobs.
- Enhanced OAuthProvider with PKCE and real HTTP token/user fetch.
- Enhanced GraphQLController with query complexity limits and introspection.
- Synchronized translation catalogs across `lang/en/`, `lang/tr/`, and `lang/de/`.
