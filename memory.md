# memory.md — Proje Hafızası

## 2026-09-15 — Profil Avatar Katmanı, URL Üretimi, HTMX 403/404 Gezinme ve Ekran İdempotensi Düzeltmesi

Kullanıcının talimatı doğrultusunda profil katmanlama, URL oluşturma, HTMX hata yönetimi ve idempotent ekran başlatma geliştirmeleri katı kurallarla (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, TR/EN/DE dil paritesi) tamamlanmıştır:
- **Avatar Katman Sırası ve Yükleme Katmanı (`themes/default/assets/css/pages.css`)**:
  - `.profile-cover` için `isolation: isolate; z-index: 1;`, `.profile-header` için `z-index: 5;`, `.profile-avatar-wrap` için `z-index: 6;` ve `position: relative;` tanımlandı; kapak karartmasının avatarın üst bölümüne taşması önlendi.
  - Avatar yükleme katmanı (`.profile-avatar-upload-overlay`) varsayılanda `opacity: 0; pointer-events: none;` ile gizlendi; yalnızca `:hover`, `:focus` ve `:focus-within` durumlarında `opacity: 1; pointer-events: auto;` ile görünür kılındı.
- **Konu ve Gönderi URL Çözümlemesi (`app/Services/ThreadUrlGenerator.php`)**:
  - Slug sonundaki kimlik ile gerçek konu kimliğinin uyuşmadığı (ör. slug ID'si 13 fakat konu ID'si 15 olduğu) durumlar otomatik tespit edildi; `ThreadSlugService::generate($title, $id)` ile kanonik ve geçerli URL yeniden üretildi.
  - Gönderi çapa bağlantıları (`#post-{$postId}`) ve sorgu parametreleri korundu.
  - `tests/Unit/Services/ThreadUrlGeneratorTest.php` birim testi eklendi.
- **HTMX 403/404 Boosted Gezinme ve Ağ Hata Yönetimi (`themes/default/assets/js/core/app.js`, `resources/assets/js/htmx-extensions.js`)**:
  - `htmx:beforeSwap` dinleyicisine 403 (Erişim Engellendi) ve 404 (Sayfa Bulunamadı) durumları için boosted gezinmelerde DOM takasını (`detail.shouldSwap = true`, `detail.isError = false`) zorlama ve tarayıcı adres çubuğunu `window.history.pushState` ile eşitleme davranışı eklendi.
  - Ağ hatalarında (offline, zaman aşımı, 500) `#spa-progress-bar` resetlendi ve SweetAlert2 hata bildirimi bağlandı.
  - `tests/Frontend/spa-progress-bar.test.js` altında 3 yeni test eklendi.
- **İdempotent Ekran Başlatma (`themes/default/assets/js/profile-social.js`, `themes/default/assets/js/user-settings.js`)**:
  - `initProfileSocial(scope = document)` ve `initUserSettings(scope = document)` fonksiyonları `window` nesnesine bağlandı.
  - Olay dinleyicileri `data-bound="1"` özniteliği ile sarmalanarak çifte bağlanma engellendi.
  - Başlatma mekanizmaları `DOMContentLoaded`, `htmx:afterSwap`, `htmx:afterSettle` ve `htmx:historyRestore` olaylarına bağlandı.
  - `tests/Frontend/profile-social.test.js` ve `tests/Frontend/user-settings.test.js` testleri güncellendi.
- **Derleme ve Doğrulama**:
  - `npm run build` ile CSS, tema paketleri ve manifest güncellendi.
  - Vitest: 27 dosya, 152 test %100 yeşil.
  - PHPUnit: 2029 test, 19235 assertion %100 yeşil.
  - Mimari: 118 test, 5970 assertion %100 yeşil.

## 2026-09-14 — 500 Dahili Sunucu Hatası Sayfasında Kopyalama, Parçacık (Particles) ve Tema Düzenleyicisi Düzeltmesi

Kullanıcının ilettiği 500 dahili hata sayfasında kopyalama ve parçacık efektinin çalışmaması sorunu ve ilişkili bileşenler katı kalite ve mimari standartları (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, TR/EN/DE dil desteği) korunarak giderilmiştir:
- **Kök Neden 1 — Kopyalama Butonlarının Tıklamayı Yakalayamaması (`error-page.js`)**:
  - `admin-theme-bootstrap.js` açılışta `document.documentElement` etiketine `data-theme-accent="crimson"` özniteliğini eklemektedir. `error-page.js` içinde yer alan `document.querySelectorAll('[data-theme-accent]')` seçicisi `button` yerine `<html>` kök etiketini de bir buton gibi seçiyor ve üzerine `e.stopPropagation()` içeren bir tıklama dinleyicisi bağlıyordu.
  - Sayfa üzerindeki herhangi bir yere (hata kopyalama butonu, stack trace kopyalama butonu veya zaman damgası/durum kartları) tıklandığında, olay `HTML` etiketine ulaştığı anda yayılım durduruluyor ve `document` üzerindeki dinleyiciler asla tetiklenmiyordu. Ayrıca `updateAccentColors` fonksiyonu `<html>` etiketini de aksan butonu sanarak üzerine `ring-2 ring-white` ekliyordu.
  - Seçiciler `button[data-theme-accent]` ve `button[data-theme-mode]` olarak spesifik hale getirildi. `#btn-copy-error`, `#btn-copy-trace` ve `[data-copyable-card]` elemanlarına doğrudan dinleyiciler eklenerek güvenli hale getirildi; kopyalama geri bildirimleri (ikon yeşil onay işareti, buton metni "Kopyalandı!", kart `is-copied` arka planı) sağlandı.
- **Kök Neden 2 — Alt Kartlarda Hover'da Kopyalama İkonunun Görünmemesi ve Üst Butonların Taşması (`500.php`, `error-page.css`, `error-page.js`)**:
  - **Alt Bilgi Kartları (`error-info-card`)**: `card-copy-icon` üzerinde bulunan `opacity-0` utility sınıfı ve çakışan stiller temizlendi. `error-page.css` içinde `.error-info-card:hover .card-copy-icon` ve `.error-info-card.is-copied .card-copy-icon` için `opacity: 1 !important; transform: scale(1); pointer-events: auto; color: currentColor;` tanımlandı. Normal durumdaki `.card-icon` ise hoverda `opacity: 0 !important; transform: scale(0.7);` ile gizlendi. JS `triggerCardFeedback` fonksiyonunun kopyalama sonrasında `opacity-0` sınıfını geri eklemesi engellendi; tıklamada `fa-check` ve zümrüt yeşili geri bildirimi sağlandı.
  - **Üst Kopyalama Butonları (`#btn-copy-error`, `#btn-copy-trace`)**: `.btn` sınıfının `gap: 0.5rem` (8px) kuralı ile ikondaki `mr-1` (4px) kuralının çifte boşluk (12px) yaratarak metnin taşmasına sebep olması giderildi. İkonlardan `mr-1` kaldırıldı; butonlar için `gap: 5px !important;`, `padding: 5px 12px !important;`, `white-space: nowrap !important;`, `font-size: 11px !important;` ve `border-radius: 6px !important;` tanımlanarak hem karanlık hem aydınlık modda kompakt rozet görünümü sağlandı.
- **Kök Neden 3 — Parçacık Efektinin (Particles Canvas) Görünmemesi/Aksaklığı (`error-page.css`, `error-page.js`)**:
  - `error-page.css` içinde `#particles-canvas` için CSS kuralı bulunmadığından, Tailwind CDN'siz ortamlarda canvas statik akışta kalıyor, 1080px yer kaplayıp kartı aşağı itiyor ve arkaplanda görünmüyordu.
  - `error-page.css` içine `#particles-canvas` için `position: fixed; top: 0; left: 0; right: 0; bottom: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0;` kuralları eklendi.
  - Kartı ekranın ortasına alan `.error-page-wrapper` (`min-height: 100vh; display: flex; align-items: center; justify-content: center; z-index: 1;`) ve `.hidden` (`display: none !important;`) sınıfları tanımlandı.
  - Parçacık motoruna responsive yeniden boyutlandırma, mobil dokunma (`touchmove`, `touchend`) desteği ve 5 aksan rengi (`crimson`, `emerald`, `indigo`, `amber`, `cyan`) için dinamik RGB çözümleyicisi eklendi.
- **Kök Neden 4 — Tema Düzenleyicisi ve Kapatma Butonu (`error-page.css`, `error-page.js`)**:
  - `[data-theme-customizer-close]` butonunun id araması yerine doğru öznitelikle seçilmesi sağlandı.
  - `#theme-customizer-toggle` ve `#theme-customizer-panel` için `z-index: 50` ve sabit konumlandırma tanımlanarak kart wrapper'ının buton tıklamalarını engellemesi önlendi.
  - `cyan` aksanı `error-page.css` ve `error-page.js` içine dahil edildi.
  - Varlıklar `php bin/build-assets.php` ile derlendi ve manifest güncellendi.
- **Test ve Doğrulama**:
  - `tests/Integration/ErrorPageFixesTest.php`: 6 test, 35 assertion %100 yeşil.
  - `tests/E2E/error-page-fixes.spec.js`: Playwright ile headless Chromium üzerinde 3/3 test (kart hover ikon opaklığı, buton boşluk ve taşma kontrolü dahil) %100 yeşil.
  - Vitest: 26 dosya, 143 test %100 yeşil.
  - Architecture: 118 test, 5794 assertion %100 yeşil.

## 2026-09-14 — Overview ve Kullanıcı Menüsü Gezinme Bağlantıları ile Forum İstatistikleri Genişlik Düzeltmesi

Kullanıcının ilettiği üç hata ve gezinme/yerleşim aksaklığı katı kalite ve mimari standartları (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, TR/EN/DE dil desteği) korunarak giderilmiştir:
- **Sorun 1 — Overview Bağlantılarının Yönlendirmemesi (`topic_row.php`, `reply_row.php`, `shell.php`, `member_row.php`, `totals.php`)**: `head.php` içindeki global `<body hx-boost="true">` özniteliği ve overview bileşeninin periyodik `hx-get` auto-refresh yapısı nedeniyle, konu başlıklarına, yanıtlara, kategori etiketlerine, üye adlarına ve "Yeni Konu" butonuna tıklandığında HTMX isteği yakalayıp bileşen içine gömmeye çalışıyordu. İlgili tüm bağlantı ve butonlara `hx-boost="false"` özniteliği eklendi; URL fallback fonksiyonları (`site_url` / `route`) güvenli hale getirildi.
- **Sorun 2 — Kullanıcı Açılır Menüsünün (Dropdown) Yönlendirmemesi (`header-nav.php`, `header-compact.php`, `header-mobile-menu.php`)**: Oturum açıldığında sağ üstteki kullanıcı menüsü öğeleri (Profil, Ayarlar, Bildirimler, Yer İmleri, Abonelikler) HTMX boosting nedeniyle tetiklenemiyor, menü `htmx:afterSwap` ile anında kapanıyordu. Klasik başlık, kompakt sol menü başlığı ve mobil çekmece menüsündeki tüm kullanıcı menü bağlantılarına `hx-boost="false"` eklendi.
- **Sorun 3 — Forum İstatistiklerinin Bazı Sayfalarda Daralması (`layout-sidebar.css`, `forum.css`, `community.css`, `threads/show.php`, `DatabasePageLayoutRepository.php`)**:
  - `layout-sidebar.css` üzerinde `.layout-sidebar__info-widgets .site-statistics-section` ve `.site-container` için `max-width: 100% !important; padding: 0 !important;` geçersiz kılmaları eklendi; sol menü yerleşiminde istatistik bileşeninin çifte padding ve dar container ile sıkışması önlendi.
  - `forum.css` ve `community.css` içindeki `.statistics-grid` çakışması `display: grid; repeat(2, minmax(0, 1fr))` (mobil) ve `repeat(4, minmax(0, 1fr))` (geniş ekran) ile birleştirildi; `.statistics-grid--cols-2` desteği sağlandı.
  - `.site-shell:has(.thread-header-card)` altında `--container-max: 1248px` tanımının istatistikleri daraltması engellendi (`.site-statistics-section .site-container { max-width: 1440px !important; }`).
  - `threads/show.php` içinde `thread-detail__stats` bileşeni 1248px'lik konu detay akışından çıkarılarak bağımsız tam genişlikli `site-container` içine taşındı; `DatabasePageLayoutRepository` üzerinde `col-thread-stats` span 12 olarak tanımlandı.
- **Test ve Doğrulama**:
  - `tests/Integration/NavigationAndLayoutFixesTest.php`: 9 test, 35 assertion %100 yeşil.
  - `tests/E2E/navigation-and-layout-fixes.spec.js`: Playwright ile headless Chromium üzerinde 3/3 test %100 yeşil.
  - Vitest: 26 dosya, 143 test %100 yeşil.
  - PHPUnit: 1946 test, 18511 assertion %100 yeşil.
  - Architecture: 118 test, 5794 assertion %100 yeşil.
  - Tema varlıkları Vite ile yeniden derlendi (`npm run build:theme`, `php bin/build-assets.php`).

## 2026-09-14 — Debug Toolbar Renk Şeması ve Sidebar F5 Yükleme Animasyonu İyileştirmesi

Kullanıcının iki talebi katı kalite standartları (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari) korunarak tamamlandı:
- **Debug Toolbar Renk Şeması Uyumu (`debug-toolbar.css`)**: Eski jenerik mavi/camgöbeği (`#38bdf8`) tonları, temanın aktif renk şeması değişkenleriyle (`--color-primary`, `--brand-primary`, `--brand-border`, `--brand-shadow`, `--color-primary-subtle`) değiştirildi. Tetikleyici düğme böcek ikonu, sorgu rozeti (`--info`/`--primary`), panel böcek ikonu, panel üst kenarlığı (`border-top: 2px solid var(--color-primary)`), kapatma düğmesi üzerine gelme rengi ve odak halkaları birincil renge uyarlandı. Aydınlık ve karanlık mod ile tüm tema aksanlarında (`crimson`, `emerald`, `indigo`, `amber`, `cyan`) tam uyum sağlandı.
- **Sidebar F5 Yükleme ve Genişleyip Daralma Animasyonu Düzeltmesi (`layout-sidebar.css`, `sidebar-nav.js`, `main.php`, `navigation-sidebar.php`, `header-compact.php`)**:
  - **Sunucu Taraflı Durum ve Sıfır Layout Shift (Cookie & SSR)**: Menü durumu `localStorage` ile birlikte `sidebar_state` çerezine (`max-age=31536000; SameSite=Lax`) yazıldı. `main.php` ve `navigation-sidebar.php` şablonları sunucu tarafında çerezi okuyarak `data-sidebar-state` değerini doğrudan HTML çıktısına (`full`, `icons` veya `closed`) yansıttı; `header-compact.php` üzerindeki gezinme düğmesinin `aria-expanded` ve çok dilli `aria-label`/`data-label-*` öznitelikleri ilk render'da senkronize edildi.
  - **Yükleme Esnasında Geçişleri Devre Dışı Bırakma**: `layout-sidebar.css` üzerinde `.layout-sidebar__nav` genişlik geçişi yalnızca `.layout-sidebar.is-ready` sınıfı varken etkinleştirildi; `.layout-sidebar:not(.is-ready) .layout-sidebar__nav` ve `.layout-sidebar.no-transition` için `transition: none !important` tanımlandı.
  - **İstemci Başlatma**: `sidebar-nav.js` içinde sayfa açılışında kayıtlı durum uygulandıktan sonra `requestAnimationFrame` ile `.is-ready` sınıfı eklendi. Böylece sayfa F5 ile yenilendiğinde menü genişleyip daralmadan doğrudan son boyutunda açılır; kullanıcı butona bastığında ise 0.22s akıcı animasyon çalışır.
- **Test ve Doğrulama**:
  - Vitest: 26 dosya, 143 test %100 yeşil (`sidebar-nav.test.js` ve `debug-toolbar.test.js`).
  - PHPUnit: Architecture (118/118 test, 5794 assertion) ve `ForumLayoutSettingsTest` (10/10 test) %100 yeşil.
  - Playwright E2E: `layout-switch.spec.js` ve yeni `sidebar-f5-debug.spec.js` (7 test %100 yeşil). F5 sonrası menü genişliği anında 64px ve debug araç çubuğu birincil renkleri görsel ekran görüntüleriyle (`debug_primary_verified.png`, `debug_light_primary_verified.png`, `sidebar_icons_reloaded.png`) doğrulandı.

## 2026-09-14 — Debug Toolbar Açılır Panele Dönüştürüldü (StyleLoader, Vite ve HTMX Entegrasyonu)

Debug toolbar yatay sabit alt şeritten, sağ altta kayan kompakt tetikleyici düğme ve açılır panele dönüştürüldü. Üç ana sorun ve tüm mimari gereksinimler giderildi:
- **StyleLoader Kapsam Koruma (`StyleLoader.php`)**: `loadDefaults('auth')` gibi kapsam değişikliklerinde middleware ve eklentiler tarafından eklenen paylaşımlı varlıkların silinmesi engellendi; sadece kapsam varsayılan varlıkları güncellenecek şekilde filtrelendi. Registry'ye `debug_toolbar_css` ve `debug_toolbar_js` (`type="module"`) eklendi, `enqueueDebugToolbar()` metodu tanımlandı.
- **Güvenli Parça & Ortam Kontrolü (`DebugToolbarMiddleware.php`)**: Toolbar yalnız `APP_ENV` ∈ `['local', 'development', 'testing']` VE `APP_DEBUG=true` iken etkinleştirildi; `</body>` etiketi bulunmayan yanıtlara (HTMX parçaları, AJAX, JSON vb.) HTML ekleme davranışı kaldırıldı. Yanıtlara `X-Debug-Toolbar` JSON başlığı (`duration`, `peak_memory`, `query_count`, `query_duration`, `slow_query_count`, `n_plus_one_count`, `method`, `path`, `is_poll`) ve `Cache-Control: private, no-cache, no-store, must-revalidate` eklendi. Uzun yaşayan worker güvenliği için `QueryProfiler::reset()` ve `finally` ile durum geri yükleme sağlandı.
- **Cache Middleware Tanıma (`HttpCacheMiddleware.php`)**: `$request->getAttribute('debug_toolbar_active', false) === true` veya `X-Debug-Toolbar` varlığında ETag/304 atlanarak `markPrivateNoStore` uygulandı.
- **Arayüz ve Tema Uyumu (`debug-toolbar.php`, `debug-toolbar.css`)**: Başlangıçta `hidden` olan kök kapsayıcı; sağ altta `z-index: 950` ile sabitlenen hap biçimli tetikleyici düğme (`#debug-toolbar-trigger`); tıklandığında açılan ~360px genişliğinde, taşmada kaydırılabilir panel (`#debug-toolbar-panel`). Mobil alt gezinme çubuğu olduğunda `.has-mobile-bottom-bar` ile dinamik `56px + safe-area` payı, auth sayfalarında sıfır gereksiz boşluk; `auth.css` içindeki eski toolbar geçici kuralları temizlendi.
- **Dayanıklı İstemci ve HTMX Senkronizasyonu (`debug-toolbar.js`)**: Korunmuş `sessionStorage` (`try/catch`), kapalıyken odak dönüşü (`triggerBtn.focus()`), `Escape` ve `×` ile kapatma, `aria-expanded` yönetimi; `htmx:afterOnLoad` ile `X-Debug-Toolbar` başlığından canlı metrik güncellemesi (polling istekleri hariç tutularak).
- **Vite ve Manifest (`vite.config.mjs`)**: Rollup girdilerine `'debug-toolbar-style'` ve `'debug-toolbar'` eklendi, hash'li varlıklar derlendi ve manifest'e kaydedildi.
- **Test ve Doğrulama**: `StyleLoaderTest` (12 test, 90 assertion %100 yeşil), `DebugToolbarMiddlewareTest` (7 test, 33 assertion %100 yeşil), Vitest `debug-toolbar.test.js` (9 test %100 yeşil; toplam 26 dosya, 141 test %100 yeşil), `tests/Architecture` (118 test, 5794 assertion %100 yeşil), Unit/Integration süiti (1663 test %100 yeşil) ve Playwright tarayıcı testiyle doğrulandı.

## 2026-09-14 — Default Tema Giriş ve Kayıt Tasarımı Düzeltildi (StyleLoader ve Vite Entegrasyonu)

Giriş (`/login`) ve kayıt (`/register`) sayfalarındaki CSS sınıf uyumsuzlukları, StyleLoader eksikliği ve token yüklenmeme sorunu katı kurallarla (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, StyleLoader mimarisi) giderilmiştir:
- **Eski Sınıf Taraması**: Kod tabanında `auth-page-shell`, `auth-card-standalone`, `auth-main-container`, `auth-card-title`, `auth-topbar-link` vb. eski sınıflar tarandı; bunların sadece eski `auth.css` dosyasında yer aldığı ve hiçbir harici bileşen veya şablon tarafından kullanılmadığı doğrulandı.
- **CSS BEM Yeniden Yazımı (`auth.css`)**: Şablonların BEM sınıflarıyla (`.auth-card__title`, `.auth-field__control`, `.auth-btn--primary`, `.auth-steps`, `.auth-summary`, `.auth-alert`) %100 uyumlu şekilde sıfırdan yazıldı. Kart genişliği masaüstünde optimum 460px (`max-width: 460px`), 48px input/buton yüksekliği, 20px köşe yarıçapı, Outfit/Inter tipografisi ve tokens.css entegrasyonu sağlandı.
- **StyleLoader Auth Kapsamı (`StyleLoader.php`)**: Registry'ye `theme_tokens`, `theme_auth_css`, `theme_auth_js` (`type="module"`) eklendi; `loadDefaults('auth')` kapsamı ile tokens.css, fontlar ve auth varlıklarının sıralı yüklenmesi sağlandı; admin/forum varlıkları izole edildi. `enqueueAuth()` metodu eklendi.
- **Auth Layout Geçişi (`themes/default/layouts/auth.php`)**: Sabit `<link>` ve `<script>` etiketleri StyleLoader çağrılarıyla değiştirildi; token'ların sayfaya ilk sırada dahil olması sağlandı.
- **Vite ve Manifest Entegrasyonu (`vite.config.mjs`)**: Rollup giriş noktalarına `'auth-style'` ve `'auth'` eklendi; derleme ile `public/build/assets/auth-style-*.css` ve `auth-*.js` hash'li paketleri oluşturuldu ve manifest dosyaları güncellendi.
- **ThemeManager Entegrasyonu (`auth.js`)**: Tema geçişi `window.ThemeManager` mevcut olduğunda onun API'sini kullanacak, olmadığında localStorage/cookie fallback'i ile çalışacak şekilde güncellendi.
- **Test ve Doğrulama**: `StyleLoaderTest` (10 test, 70 assertion %100 yeşil), Vitest `auth-flow.test.js` (25 dosya, 132 test %100 yeşil), tam PHPUnit paketi (1936 test, 18454 assertion 0 hata ile yeşil) ve Playwright DOM/hesaplanan stil testleriyle doğrulandı.

## 2026-09-13 — Klasik ve Sol Menülü Forum Yerleşimi (Dual-Layout Architecture) Tamamlandı

Yönetim panelinden tek tıkla seçilebilen, geleneksel forum görünümünü korurken modern dar başlıklı ve sol menülü bir gezinme sunan Çift Yerleşim (Dual-Layout) mimarisi katı kurallarla (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, TR/EN/DE dil eşitliği, SweetAlert2) tamamlanmıştır:
- **Domain & Depolama**: `ForumLayoutMode` enum, `ForumLayoutContext` DTO, `ForumLayoutSettingsRepositoryInterface`, `PdoForumLayoutSettingsRepository` ve `ForumLayoutSettingsService`. Çoklu yönetici çakışmalarını önlemek için `theme_customizations` tablosuna `version` sütunu (`database/migrations/114_add_version_to_theme_customizations.php`) ve `OptimisticLockException` eklendi.
- **Kompakt Başlık ve Flexbox/Grid Düzen**: Logo ve topluluk adını tekilleştiren `header-brand.php`, 56px yüksekliğinde yapışkan `header-compact.php` ve `themes/default/assets/css/layout-sidebar.css` stilleri.
- **Üç Durumlu Gezinme Menüsü**: `ForumNavigationProvider` servisi ve `navigation-sidebar.php`. `sidebar-nav.js` ile masaüstünde 3 durumlu döngü (`full` 256px -> `icons` 64px -> `closed` 0px), kiracı/tema izolasyonlu localStorage durumu, mobilde klavye erişilebilir (Escape, Tab focus trap) off-canvas çekmece.
- **Page Builder Uyumluluğu**: `SidebarLayoutAdapter` ile sağ sütun widget'larının veritabanı şablonu bozulmadan çalışma zamanında bellek üzerinde içerik alanının altına (`.layout-sidebar__info-widgets`) taşınması sağlandı.
- **Yönetim Paneli**: `AdminThemeController` altında `GET /admin/themes/layout` ve `POST /admin/themes/layout` uç noktaları; `themes/default/admin/themes/layout.php` görsel kart önizlemeli şablonu; `SidebarConfig` menü bağlantısı.
- **HTMX Senkronizasyonu**: `HtmxMiddleware` yanıtlarına `X-Layout-Version` eklendi; sürüm uyuşmazlığında istemci tarafında sayfayı otomatik yenileyen mekanizma kuruldu.
- **Test ve Doğrulama**: `ForumLayoutSettingsTest`, `SidebarLayoutAdapterTest`, `AdminThemeLayoutControllerTest`, `HtmxMiddlewareTest` (22 test, 73 assertion %100 yeşil), Vitest `sidebar-nav.test.js` (5 test %100 yeşil) ve Vite asset derlemesi 0 hata ile doğrulandı.

## 2026-09-12 — Overview ve arama planı

`docs/roadmap/overview-responsive-ve-arama-iyilestirme-plani.md`: 2/3 sekmeli responsive Overview, görünür oklar ve arama görünümü/işlemleri için 10 iş paketi. Arama şablonundaki Tailwind bağımlılığı ve `total_pages` alan uyuşmazlığı kaynakta doğrulandı; düzeltme henüz uygulanmadı. Plan mevcut ana sayfa, altyapı ve dil/URL belgeleriyle bağlantılı; kaynak kodu ve kayıtlı düzenler bu görevde değiştirilmedi.

## 2026-09-12 — CSS preload düzeltmesi

Ana tema head'inde `tokens.css` ve `layout.css` ayrı preload edilmiyor; Vite ana CSS paketinden uygulanıyor. Yerel 8080 ana sayfasında tarayıcı kontrolü, build ve asset testleri başarılı. Sonraki optimizasyonlarda preload hedefi gerçekten tüketilen URL ile aynı olmalı; pakete gömülen CSS kaynakları ayrıca preload edilmemeli.

## 2026-09-12 — DevTools startTime teşhisi

VM/reportAllChanges hata izi GoogleChrome/web-vitals #792 ile eşleşiyor; bakımcı Chrome 153 düzeltmesini doğruluyor. Tema betiklerinde global timer/onerror değiştirme ve vitals hata iptali kaldırıldı. Yeni regresyonlar ve asset derlemesi başarılı; ayrıntılı komut/sonuç `.project-memory/CHANGELOG.md` kaydında. Kullanıcı tarayıcısı güncellenip yeniden başlatılmalı; yerel bağımlılık değişikliği DevTools'u düzeltmez.

## 2026-09-12 — Mobil Alt Gezinme Çubuğu Primary Renk ve Aktif Sayfa Vurgusu

Mobil alt gezinme çubuğunda (`mobile-bottom-bar`):
- Ortadaki yeni konu oluşturma düğmesi (FAB) indigo/mavi tonlardan arındırılarak temanın birincil (primary) gradyanına (`--color-primary-gradient`, `--brand-primary`, `--brand-shadow`) bağlandı.
- Aktif sayfa vurgulama mekanizması hem sunucu tarafı SSR (`mobile-bottom-bar.php`) hem de dinamik HTMX / tarayıcı geçmişi tarafında (`mobile-bottom-bar.js`) devreye alındı.
- Aktif öğeler birincil renk (`var(--color-primary)`), kalın yazı tipi, hafif ölçekleme ve üst kapsül göstergesi (`::after`) ile vurgulandı.
- `tests/Feature/MobileBottomBarTest.php` ve `tests/Frontend/mobile-bottom-bar.test.js` testleri eklendi; sıfır yorum satırı ve tam i18n kurallarına uyuldu.

## 2026-09-12 — Altyapı, performans ve kullanılabilirlik planlama kaydı

`docs/roadmap/altyapi-performans-ve-kullanilabilirlik-plani.md` eklendi. 16 iş paketi; başlangıç ölçümü, üretim kurulumu, kuyruk/cache doğruluğu, sorgular, tarayıcı yükü, arama/editör/bildirim/DM/admin kullanılabilirliği, test ve geri alma sözleşmesini içerir. Önceki tamamlanma kayıtları tarihsel bağlamdır; güncel akışa bağlanma, test ve ölçüm kanıtı iş bazında doğrulanacaktır. Bu görevde uygulama, veri ve aktif ayarlar değişmedi; yeni test/build çalıştırılmadı.

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 2026-09-12 — Altyapı, Optimizasyon, Kullanışlılık ve Gözlemlenebilirlik Devrimi (18 / 18 Görev) Tamamlandı

Kullanıcının talimatı doğrultusunda (`/goal`), projenin altyapısını, çalışma hızını, geliştirici deneyimini (DX) ve izlenebilirliğini artıran 18 ana mimari görev katı kurallara (sıfır yorum, sıfır hardcoded metin, temiz mimari, PHPStan Seviye 8, en/tr/de paritesi) tam uyumlu olarak tamamlanmıştır:

### 1. Faz A — Çekirdek Altyapı ve Çalışma Zamanı
- **A1 — DI Container Reflection & Parametre Önbelleği (`Container`)**:
  - Sınıf yapıcılarının (constructor) reflection analizleri ve parametre bağımlılıkları `Container::$reflectionCache` statik önbelleğinde saklanır; tekrarlı reflection maliyeti ortadan kaldırılmıştır.
- **A2 & C3 — Router Statik Rota Haritası O(1) (`Router` & `RouteCatalog`)**:
  - Statik rotalar dinamik regex motorundan ayrıştırılarak doğrudan O(1) PHP hash-map aramasında çalıştırılır. Rota derleme ve yerelleştirilmiş URL eşleme optimize edilmiştir.
- **A3 — CircuitBreaker Kalıcı Durumu (`CircuitBreaker`)**:
  - Servis devre kesici durumu (`CLOSED`, `OPEN`, `HALF_OPEN`) `Psr\SimpleCache\CacheInterface` üzerinde TTL ile kalıcı hale getirilmiştir. Durum değişimleri `MetricsCollector` sayaçlarına bağlanmıştır.
- **A4 — Yapılandırılmış JSON Loglama & Günlük Rotasyon (`JsonStreamHandler`)**:
  - `Logger::createJson()` fabrika metodu, `minLevel` filtreleme, ISO-8601 zaman damgası, `trace_id`, `correlation_id`, `tenant_id` ve günlük log dosyası rotasyonu (`rotateDaily`) sunar.
- **A5 — Queue Worker Graceful Shutdown (`Worker`)**:
  - `SIGTERM`/`SIGINT` sinyal dinleme ve bellek sınırı kontrolü (`memory_get_usage(true)`) ile çalışan işleri yarım bırakmadan kuyruğu güvenle durduran mekanizma devreye alınmıştır (`stop_grace_period: 30s`).

### 2. Faz B — Veritabanı, Önbellek ve Ağ Hızlandırma
- **B1 — HTTP Yanıt Önbellekleme (`HttpCacheMiddleware`)**:
  - Güvenli GET/HEAD yanıtları için ETag ve Cache-Control başlıkları üretilir; istemciden gelen `If-None-Match` eşleştiğinde gövde transfer edilmeden `304 Not Modified` dönülür.
- **B2 — Veritabanı Sorgu Profiler & N+1 Tespiti (`QueryProfiler` & `ProfilingPdoStatement`)**:
  - PDO seviyesinde her sorgunun çalışma süresi ve parametreleri profillenir. 50ms üzerindeki yavaş sorgular ve N+1 sorgu kalıpları (tekrarlı SQL'ler) otomatik tespit edilir.
- **B3 — Frontend Critical CSS & Varlık Optimizasyonu**:
  - `themes/default/assets/css/critical.css` oluşturuldu; `head.php` içerisinde `<link rel="preload">` ve font preconnect direktifleri uygulandı. CSP ve satır içi stil yasaklarına tam uyum sağlandı.
- **B4 — OPcache Preloading & JIT Desteği (`config/preload.php`)**:
  - Çekirdek sınıflar ve arayüzler sunucu başlarken OPcache hafızasına pre-load edilir; Docker PHP imajında JIT (`opcache.jit=tracing`) aktif edildi.
- **B5 — Redis Pipeline & Batch Operasyonları (`RedisCacheDriver`)**:
  - `getMultiple()` için `mGet`, `setMultiple()` için Redis `pipeline()`, `deleteMultiple()` için `del(...$keys)` ve etiket temizleme (`flushTags`) için atomik Lua script kullanıldı.

### 3. Faz C — Uygulama Katmanı ve Şablon Motoru
- **C1 — Helpers Singleton Refaktörü (`app/helpers.php`)**:
  - `admin_prefix()`, `site_url()`, `theme_asset()` gibi sık çağrılan yardımcı fonksiyonlardaki tekrarlı `new SettingsSchemaManager()` ve `ThemeManager()` maliyetleri Container singleton'ına bağlandı.
- **C2 — HybridCacheManager İyileştirmesi**:
  - L1 bellek sınırı (500 anahtar) LRU tahliye mekanizması, stale-while-revalidate ve negatif önbellek desteği eklendi.
- **C4 — Şablon Render Hızlandırma (`ViewRenderer` & `TemplateEngine`)**:
  - Statik yol çözümleme önbelleği (`$pathCache`), şablon düzen (layout) önbelleği ve kısa kod (shortcode) içermeyen metinlerde regex atlama optimizasyonu yapıldı.
- **C5 — Bildirim Sistemi Hızlandırma (`NotificationApiController` & İndeksler)**:
  - Veritabanına `idx_notif_user_read_created` `(user_id, read_at, created_at)` composite indeksi eklendi; `countUnreadByUser()` saf SQL COUNT ile belleğe çekmeden çalışır hale getirildi; drawer için `since_id` diff filtreleme sağlandı.

### 4. Faz D — Kullanışlılık ve Geliştirici Deneyimi (DX)
- **D1 — Debug Toolbar (`DebugToolbarMiddleware` & `debug-toolbar.php`)**:
  - `APP_DEBUG=true` iken sayfa altında sabit duran, istek süresi, bellek, sorgular, yavaş sorgular, N+1 uyarıları, cache hit/miss ve rota bilgilerini gösteren toolbar oluşturuldu.
- **D2 — CLI debug:* Komut Paketi**:
  - `debug:routes`: Rotaları tablo halinde listeler.
  - `debug:container`: IoC binding ve singleton'ları raporlar.
  - `cache:stats`: Önbellek tanı ve hit/miss istatistiklerini döker.
  - `db:query-log`: Yavaş sorgu günlüğünü inceler.
  - `health:check`: Tüm bağımlı servislerin sağlığını terminalde denetler.
- **D3 — Sistem Sağlık Kontrolü Uç Noktası (`GET /api/health`)**:
  - `ReadinessProbeInterface` ve `HealthController` ile veritabanı, önbellek ve arama motoru gecikmelerini ölçen 200/503 durumlu JSON endpoint kuruldu; `docs/openapi.yaml` güncellendi.
- **D4 — Konfigürasyon Doğrulama Komutu (`config:validate`)**:
  - `.env` ve tüm `config/*.php` dosyalarının bütünlüğünü ve zorunlu parametrelerini doğrulayan CLI komutu eklendi.
- **D5 — Veritabanı Migrasyon Güvenlik Ağı (`migrate:dry-run`)**:
  - Bekleyen migrasyonları çalıştırmadan SQL çıktısını veren ve yıkıcı işlemleri (`DROP TABLE`, `DROP COLUMN`) tespit eden güvenlik komutu oluşturuldu.

### 5. Faz E — Gözlemlenebilirlik ve İzleme (Observability)
- **E1 — Redis Metrik Altyapısı (`MetricsCollector`)**:
  - Histogramlar, persentil hesaplamaları (p50, p90, p99), etiket (label) desteği, `MetricsCollector::timer()` yardımcısı ve Redis atomik `hIncrBy`/`hSet` entegrasyonu sağlandı.
- **E2 — Dağıtık İzleme (`TracingMiddleware`)**:
  - Her HTTP isteğine W3C `traceparent` veya `X-Trace-ID` / `X-Span-ID` başlıkları üzerinden 32-karakter trace ve 16-karakter span kimlikleri atanır; `Logger::setTraceId()` ve HTTP yanıt başlıklarına otomatik iletilir.
- **E3 — Kural Tabanlı Alarm Yöneticisi (`AlertManager` & `AlertRule`)**:
  - 5xx hata oranı (`high_error_rate`), kuyruk gecikmesi (`queue_lag`) ve bellek aşımı (`memory_usage`) kuralları; cooldown süresi; `FIRING` ve `RESOLVED` durum geçiş makinesi; çok dilli log/bildirim handler mimarisi tamamlandı.

### 6. Doğrulama ve Test Sonuçları
- **PHPUnit Mimari Testleri (`tests/Architecture`)**: 118 / 118 test başarılı (**5.166 assertion, 0 hata**).
- **PHPUnit Birim Testleri (`tests/Unit`)**: 639 / 639 test başarılı (**2.353 assertion, 0 hata**).
- **PHPUnit Entegrasyon Testleri (`tests/Integration`)**: 716 / 716 test başarılı (**6.952 assertion, 0 hata, 0 failure**).
- **PHPStan Statik Analizi**: 1.705 dosya üzerinde Seviye 8 (Level 8) ile **0 hata**.
- **Vitest Frontend Testleri**: 11 test dosyasında 48 testin tamamı başarılı.
- **Sıfır Yorum Prensibi**: PHP dosyalarında tek satırlık veya blok yorum bulunmamaktadır (AST denetimli).
- **Çok Dilli Eşitlik (i18n Parity)**: Tüm yeni anahtarlar `tr`, `en`, `de` dillerinde eksiksiz eklenmiş ve `translation_snapshot.json` senkronize edilmiştir.

---

## 2026-09-12 — Yerelleştirilmiş Rota Anahtarı ve Yönlendirme Mimarisi (Localized Key-Based Redirect Architecture) Tamamlandı

Kullanıcının isteği doğrultusunda, uygulamadaki tüm yönlendirmeler (`/admin`, `/admin/giris`, `/login`, `/admin/login`) ham URL'lerden arındırılarak merkezi rota anahtarları (`admin.path`, `admin.dashboard`, `admin.login`, `login`, `forum.index`) üzerinden çalışan, aktif dile göre yerelleştirilmiş sınıf tabanlı bir yapıya dönüştürülmüştür:
- **Dil Dosyaları ve Rota Yerelleştirme**:
  - `app/Shared/Resources/lang/{tr,en,de}/routes.php` dosyalarına `admin_login` ve `admin_login_post` anahtarları eklendi (`tr`: `/giris`, `en`: `/login`, `de`: `/anmelden`).
  - `route('admin.login', [], 'tr')` çağrısı `http://localhost:8080/admin/giris`, `'en'` çağrısı `http://localhost:8080/admin/login`, `'de'` çağrısı `http://localhost:8080/admin/anmelden` adresine çözümlenmektedir.
  - `RouteRegistrar`, tüm bu yerelleştirilmiş yolları `AdminAuthController::showLogin` metoduna dinamik olarak kaydeder.
- **Rota Kataloğu Alias Desteği (`RouteCatalog`)**:
  - `admin.path` -> `admin.dashboard`, `admin.home` -> `admin.dashboard`, `admin` -> `admin.dashboard`, `home` -> `forum.index`, `login.path` -> `login` alias haritası eklendi.
  - `RouteCatalog::has()` ve `resolveUrl()` metotları takma adları destekler. `route('admin.path')` doğrudan `admin.dashboard` URL'ini üretir.
- **Sınıf Tabanlı Yönlendirme (`RedirectResponse` & `Redirector`)**:
  - `App\Http\RedirectResponse`: `Psr7Response` türevi sınıf tabanlı yönlendirme nesnesi; rota anahtarlarını, parametreleri ve dilleri otomatik çözer.
  - `App\Http\Redirector`: Akıcı (fluent) `to()`, `route()`, `back()` metotları sunar.
  - Global `redirect(string $to, array $params = [], int $status = 302, ?string $locale = null): RedirectResponse` ve `redirector(): Redirector` fonksiyonları eklendi.
  - `admin_url(string $path = '')` fonksiyonu rota anahtarı duyarlı hale getirildi; boş çağrıldığında `route('admin.dashboard')`, parametreli çağrıldığında rota kataloğundaki `admin.*` rotasını çözer.
- **Controller & Middleware Entegrasyonu**:
  - `AdminResponder::redirect()` ve `AbstractAdminController::redirect()` metotları rota adı çözümleme yeteneğiyle güçlendirildi; `redirectRoute()` eklendi.
  - `AdminAuthMiddleware`: Yerelleştirilmiş tüm admin giriş yollarını (`/admin/login`, `/admin/giris`, `/admin/anmelden`) tanıyacak şekilde güncellendi ve yetkisiz yönlendirmeyi `redirect('admin.login')` ile aktif dildeki login URL'ine bağladı.
  - `BookmarksController`, `SubscriptionsController` ve header şablonlarındaki (`header-nav.php`, `header-mobile-menu.php`) ham URL'ler `route('login')` ve `route('admin.path')` ile refaktör edildi.
- **Doğrulama & Parite**:
  - PHPUnit: 1.521 test, 15.416 assertion, **0 hata, 0 başarısızlık**.
  - Mimari: 118 test, 5.155 assertion, **%100 yeşil**.
  - Parite Snapshots: `url_snapshot.json` ve `translation_snapshot.json` tam senkronize edildi.
  - PHPStan: Seviye 8 **0 hata**.
  - Vitest: 11 test dosyası, 48 test **%100 yeşil**.
  - Sıfır Yorum Kuralı: Tüm yeni ve değiştirilen dosyalarda AST token denetimi ile doğrulandı.

---

## 2026-09-12 — Sınıf Tabanlı Dosya Yükleyici (FileLoader) & Saf ORM / EntityManager Dönüşümü Tamamlandı

Kullanıcı talebi doğrultusunda manüel `require`/`include` ve `__DIR__` yol birleştirmeleri sınıf tabanlı dosya yükleme yapısına (`App\Core\FileLoader` ve `config/files.php`), doğrudan SQL CRUD sorguları ise `EntityStoreInterface` / `EntityManager` ORM yapısına dönüştürülmüştür:
- **Sınıf Tabanlı Dosya Yükleyici (`FileLoader` & `config/files.php`)**:
  - `config/files.php`: Çekirdek uygulama, rota tanımları, seeder, depolama yolları ve tema partial'ları için merkezi alias haritası oluşturuldu.
  - `App\Core\FileLoader`: `path()`, `load()`, `requireOnce()`, `include()`, `register()`, `has()` ve `all()` metotlarıyla tam sınıf tabanlı yükleme mekanizması sağlandı. `Path::base()` ile güvenli yol çözümlemesi yapıldı.
  - `App\View\ViewRenderer`: `capture()` ve `include()` metodları doğrudan alias isimleriyle (`ViewRenderer::include('theme.default.breadcrumbs')`) dosya yükleyecek şekilde entegre edildi.
  - Şablonlardaki Manüel `__DIR__` Temizliği: `themes/default/` dizinindeki tüm partial include çağrılarından `__DIR__` kaldırılarak `ViewRenderer::include('...')` yapısına geçirildi.
- **Saf ORM / EntityManager CRUD Dönüşümü**:
  - Entity Metadata Tescili: `app/Infrastructure/Persistence/Metadata/entity_metadata.php` dosyasına `UserFollow`, `UserFriendship`, `ProfileVisitor` ve `UserPrivacySetting` için tam tablo ve kolon şemaları eklendi.
  - Yeni ORM Depoları: `EntityManagerUserFollowRepository`, `EntityManagerUserFriendshipRepository`, `EntityManagerProfileVisitorRepository` ve `EntityManagerUserPrivacySettingRepository` saf `EntityStoreInterface` kullanılarak inşa edildi.
  - Geriye Dönük Uyumluluk (PDO Delegasyonu): `PdoUserFollowRepository`, `PdoUserFriendshipRepository`, `PdoProfileVisitorRepository` ve `PdoUserPrivacySettingRepository` sınıfları yeni ORM depolarından türetilerek tüm ham SQL CRUD kodları sıfırlandı.
  - Operasyonlar Modülü: `DatabaseLocalizationPolicyRepository` içindeki ham `UPDATE route_aliases` sorgusu `EntityStoreInterface::findBy` ve `save` ORM akışına geçirildi.
  - `RawSqlAllowlistTest`: İzin verilen ham SQL listesinden tüm bu depolar kaldırılarak mimari koruma sağlandı (0 istisna).
- **Doğrulama**:
  - PHPUnit: 1.515 test, 15.372 assertion, **0 hata, 0 başarısızlık**.
  - Mimari: 118 test, 5.155 assertion, **%100 yeşil**.
  - PHPStan: Seviye 8 **0 hata**.
  - Vitest: 11 test dosyası, 48 test **%100 yeşil**.
  - Sıfır Yorum Kuralı: Tüm yeni ve değiştirilen dosyalarda AST token denetimi ile doğrulandı.

---

## 2026-09-12 — Altyapı, Optimizasyon, Performans ve UX Devrimi (Faz 1 - Faz 4) Tamamlandı

Forum altyapı güçlendirme ve kullanıcı deneyimi yol haritası (Faz 1, Faz 2, Faz 3 ve Faz 4) Clean Architecture, katı tip güvenliği, sıfır yorum satırı ve üç dilli (`tr`, `en`, `de`) tam i18n paritesiyle tamamlanmıştır:
- **Faz 1 (Hızlı Kazanımlar — Rota & Konfigürasyon Derleme & İndeksler)**:
  - Rota derleme ve önbellekleme: `RouteCatalog::compileCache()`, `RouteCatalog::clearCache()`, `storage/framework/cache/routes.cache.php` derlenerek rota yükleme süresi <0.2ms seviyesine düşürüldü.
  - Konfigürasyon derleme ve önbellekleme: `ConfigLoader::compileCache()`, `ConfigLoader::clearCache()`, `storage/framework/cache/config.cache.php` ile tüm config dosyaları tek dizide birleştirildi.
  - CLI komutları: `bin/console route:cache`, `bin/console route:clear`, `bin/console config:cache`, `bin/console config:clear` eklendi ve `Kernel.php`'ye tescil edildi.
  - Veritabanı bileşik indeksleri: `101_add_advanced_performance_composite_indexes.php` migrasyonu (`threads (category_id, is_pinned, created_at)`, `posts (thread_id, created_at, id)`, `notifications (user_id, read_at, created_at)`, `profile_visitors (profile_user_id, visited_at)`, `user_friendships (requester_id, status, updated_at)`) uygulandı.
  - Kalıcı bağlantı & PDO optimizasyonu: `PDO::ATTR_PERSISTENT => false` (CLI/Memory güvenlikli) ve `PDO::ATTR_EMULATE_PREPARES => false` ile native prepared statement mimarisi aktifleştirildi.
- **Faz 2 (Çift Katmanlı Önbellek & Asenkron Motor)**:
  - Etiketli Redis/Hybrid önbellekleme: `CategoryDataProvider` üzerinde `categories` etiketiyle çift katmanlı önbellekleme, kategori ekleme/güncelleme/silme CQRS handler'larında anında etiket bazlı invalidation (`invalidateTags(['categories'])`).
  - Outbox Kuyruk İşçisi Daemon: `QueueWorkCommand` CLI komutu (`bin/console queue:work --once --sleep=2 --max-jobs=100 --max-seconds=60 --memory=128`) geliştirildi.
  - Profil sorguları mikro-önbelleklemesi: `UserWebController` üzerinde kullanıcı profil istatistik ve ilişki özetleri için 60s TTL micro-cache uygulandı; sosyal etkileşimlerde (`SocialApiController`) anında invalidation sağlandı.
- **Faz 3 (UX & Kullanışlılık Devrimi)**:
  - Spotlight komut paleti: `Cmd+K` / `Ctrl+K` kısayoluyla modal erişimi, hızlı konu ve kategori araması.
  - Optimistic UI butonları: `profile-social.js` içinde takip et/bırak, arkadaş ekle durumları için beklemesiz arayüz güncellemesi ve hata durumunda otomatik geri alma (rollback).
  - Shimmer İskelet Yükleyiciler: `skeleton.css` ve `skeleton-thread-list.php` bileşenleri.
  - Editör @mention tamamlama: `mention-autocomplete.js` ile zengin metin editöründe `@` yazıldığında anlık kullanıcı öneri listesi.
- **Faz 4 (Testler & Doğrulama)**:
  - PHPUnit: 1.510 test, 15.358 assertion, **0 hata, 0 başarısızlık, 0 deprecation**.
  - Mimari Test Süiti: 118 test, 5.155 assertion, **%100 yeşil**.
  - PHPStan: 1.664 dosyada Seviye 8 **0 hata**.
  - Vitest: 11 test dosyası, 48 test **%100 yeşil**.
  - Sıfır Yorum Kuralı: Tüm kaynak ve test dosyalarında AST token denetimi ile doğrulandı.

---

## 2026-09-11 — Faz 12, 13.1, 13.3, 14.1, 15.1, 15.2, 16.1 Tamamlandı

Forum geliştirme yol haritasının onaylanan yeni fazları başarıyla uygulanmış ve doğrulanmıştır:
- **Faz 12 (Kritik Düzeltmeler & Kural Uyumu)**: `postbit.js` ham metinleri HTML5 `data-*` özniteliklerine aktarıldı (`agents.md` Kural 2 tam uyumu). Yanıt toolbar format butonları (`bold`, `italic`, `code`, `link`, `quote`) bağlandı. Dosya yükleme input ID'si ve önizleme DOM-XSS sanitizasyonu sağlandı. PHP 8.4+ deprecation'ları sıfırlandı (3 -> 0).
- **Faz 16.1 (CI Pipeline Güçlendirme)**: GitHub Actions iş akışına mimari kurallar, i18n paritesi, migration idempotency, snapshot doğrulama, PHPStan ve Vitest adımları entegre edildi.
- **Faz 13.1 (Spotlight / Global Komut Paleti Cmd+K)**: Glassmorphism modal (`spotlight.css`, `spotlight-modal.js`, `spotlight-modal.php`), ok tuşlarıyla navigasyon, anlık kategori filtreleri ve header hızlı arama tetikleyicisi eklendi.
- **Faz 14.1 (Merkezi Görev Zamanlayıcısı `schedule:run`)**: `ScheduleRunCommand` oluşturuldu ve `Kernel.php`'ye kaydedildi. Periyodik görevler: otomatik yedekleme (`BackupManager`), sitemap yenileme (`SitemapGenerator`), süresi dolmuş oturum/2FA temizliği (`user_security_sessions`, `two_factor_recovery_codes`), outbox log temizliği (`OutboxRepositoryInterface::purgeProcessed`) ve digest e-posta işleri (`SendDigestJob`, `DigestTracker`).
- **Faz 15.1 & 15.2 (İyimser Güncellemeler & Kaynak Önyükleme)**: `topic-actions.js` içinde yer imi çıkarma, takip bırakma ve konu kaydetme eylemlerine anlık iyimser (optimistic) arayüz güncellemesi ve hata durumunda otomatik geri alma (rollback) eklendi. `head.php` içine Google Fonts ve CDN için `preconnect` ve `dns-prefetch` optimizasyonları eklendi.
- **Faz 13.3 (Gelişmiş Bildirim Çekmecesi - Slide-Over Drawer)**: Sağdan kayarak açılan modern glassmorphism bildirim çekmecesi (`notification-drawer.css`, `notification-drawer.js`, `notification-drawer.php`). Kategori sekmeleri (Tümü, Okunmamış, Yanıtlar, Bahsetmeler, Rozetler, Sistem), tek tıkla "Tümünü Okundu Say" optimistik eylemi ve anlık sayaç güncellemesi bağlandı. Çeviri paritesi (`en/tr/de`) sağlandı, `translation_snapshot.json` senkronize edildi.
- **Kalite Metrikleri**:
  - PHPUnit: 1.477 test, 14.701 assertion, **0 hata, 0 deprecation**.
  - Mimari: 118 test, 4.965 assertion, **%100 yeşil**.
  - PHPStan: 1.662 dosyada Seviye 8 **0 hata**.
  - Vitest: 9 test dosyası, 31 test **%100 yeşil**.

---

## 2026-09-11 — Kapsamlı Forum Geliştirme Eylem Planı (Faz 0 - Faz 11) Tamamlandı

Forum geliştirme yol haritasının 12 fazı (Faz 0 - Faz 11) Clean Architecture, katı tip güvenliği, sıfır yorum satırı, CSP/DOM-XSS koruması ve üç dilli (`tr`, `en`, `de`) tam i18n paritesiyle tamamlanmıştır.

1. **Faz 0 (Kural ve Mimari Uyumu)**: Yorum satırları ve inline script/style'lar temizlendi. Raw SQL allowlist güncellendi. Çeviri katalog paritesi (117/117) sağlandı.
2. **Faz 1 (Statik Analiz)**: PHPStan Seviye 5'te 1.660 dosya taranarak 0 hata ile sıfırlandı.
3. **Faz 2 (Dil, URL ve Tarih Sistemi)**: Yönetim panelinden ayarlanabilir yerelleştirme politikaları, ICU `IntlDateTimeFormatterAdapter`, `RouteAliasMiddleware` ve 301 SEO yönlendirmeleri devrede.
4. **Faz 3 (SEO & Feed)**: `StructuredDataBuilder` JSON-LD (DiscussionForumPosting, CollectionPage), `OpenGraphBuilder` ve 304 Not Modified ETag önbelleklemeli Atom/RSS feed uç noktaları.
5. **Faz 4 (Tasarım & UI/UX)**: Shimmer efektli `skeleton.css` iskelet yükleme, WCAG dokunma hedeflerine uyumlu mobil alt gezinme çubuğu (`mobile-bottom-bar`), tek tıkla kopyalama destekli kod blokları (`code-highlight.js`).
6. **Faz 5 (Q&A Modu & Anketler)**: Kategori bazlı `is_qa_mode` çözüldü desteği (`AcceptSolutionHandler`), çözüm kabulünde outbox itibar ödülü ve anket süre aşımı/mükerrer oy engelleri.
7. **Faz 6 (2FA & Oturum)**: Hash'li tek kullanımlık kurtarma kodlarının atomik tüketimi, rol bazlı 2FA zorunluluğu ve cihaz oturumu sonlandırma (`UserSessionController`).
8. **Faz 7 (Gamification & Liderlik)**: `LevelEngine` seviye/XP eşikleri, `BadgeEngine::progress` kazanım API'si ve opt-out korumalı haftalık/aylık liderlik tablosu.
9. **Faz 8 (Performans & Önbellek)**: SQLite WAL ve PRAGMA sertleştirmesi, etiket tabanlı L1/L2 önbellek invalidasyonu (`HybridCacheManager`).
10. **Faz 9 (Genişletilebilir Emoji Reaksiyonları)**: Dinamik, yapılandırılabilir ve enum'a bağımlı kalmayan reaksiyon sistemi (`ReactionType::isValid`, `PostReactionApiController::available`).
11. **Faz 10 (Çoklu LLM API & PWA Modu)**: OpenAI, Claude, Ollama ve DeepSeek (`DeepSeekProvider`) API sağlayıcı desteği; yönetim panelinden seçilebilir PWA modu ("Ana Ekrana Ekle" vs "Tamamen Çevrimdışı") ve Service Worker fetch stratejisi.
12. **Faz 11 (Multi-tenant İzolasyon)**: TenantContextMiddleware, Cross-tenant IDOR matrisi, doğrudan mesaj ve reaksiyon kiracı sınırları; tüm entegrasyon ve fixture testleri %100 yeşil.
- **Doğrulama**: 117 Mimari, 600 Birim, 91 Özellik, 650 Entegrasyon ve 9 Performans olmak üzere toplam 1.467 test ve PHPStan Seviye 5 sıfır hata ile geçmiştir.

## 2026-09-11 — URL dili ve tarih gösterimi planı

Plan sürüm 2'ye tamamlandı: altı URL kombinasyonu, admin endpoint ve hata durumları, URL/tarih için bağımsız legacy geçişi, tenant/worker revizyon yaşam döngüsü, 12 uygulama işi ve tarayıcıda cache'lenmiş 301 sonrası döngüsüz geri alma tanımlandı. Açık uygulama kutuları uygulamanın başlamadığını gösterir; bu güncelleme yalnız dokümantasyondur.

`docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` yönetim panelinden bağımsız URL dili, dil öneki, tarih yerelleştirmesi, bölge ve saat dilimi yönetimini tanımlar. Yeni kurulum önerisi arayüzü izleyen URL + tüm dillerde önek + yerel uzun tarihtir; mevcut kurulum otomatik değiştirilmez. Tenant politikası, revizyonlu önizleme/kayıt, eski adres alias'ları, SEO, merkezi ICU formatter ve geri alma kapsam dahilindedir. Bu kayıt yalnız planlamadır; uygulama kodu/aktif ayar/DB değişikliği ve yeni test/build sonucu yoktur.

## 2026-09-11 — DM Yetkilendirme, Arama Doğruluğu, İstatistik ve Sunum İyileştirmeleri

Kapsamlı kalite ve kullanıcı deneyimi yol haritası 6 ana aşamada tamamlandı:
1. **DM Yetki ve Katılımcılık Kontrolü**: `DefaultDirectMessageManager` ve `DmChatApiController` üzerinde katılımcılık (`isParticipant`), engelleme (`isBlockedBetween`) ve kiracı (`tenant_id`) izolasyon kontrolleri eklendi; yetkisiz erişimler 403, engelli mesaj gönderimleri 422 ile sınırlandırıldı. Konuşma listeleme sorguları N+1'den toplu (batch) sorguya geçirildi. Entegrasyon testleri `DmAuthorizationTest.php` ile doğrulandı.
2. **Kullanıcı Bazlı Taslak İzolasyonu**: `postbit.js` içindeki yerel taslak saklama anahtarı `forum_reply_draft_u${userId}_thread_${threadId}` olarak izole edildi; `<meta name="user-id">` şablon başlığına eklendi; çıkış yapıldığında oturum taslaklarının temizlenmesi sağlandı. Vitest `draft-isolation.test.js` ile doğrulandı.
3. **Arama Doğruluğu ve Mesaj Konumlandırma**: Sabit 20 gönderi varsayımı kaldırılarak ortak `PostPageResolver` servisi oluşturuldu; veritabanı ve web denetleyicisi dinamik sayfalama boyutuna bağlandı; yetkisiz konu ve arama hata durumları için açık şablon kartları ve çoklu dil anahtarları (`thread_not_accessible`, `search_failed`) eklendi.
4. **Standart Forum İstatistikleri**: `ForumStatsComponent::getGlobalStats()` fallback mantığı Repository sözleşmeleri üzerinden genişletildi; arama ve kullanıcı profili sayfalarına standart `forumStats` aktarıldı; `ForumStatsConsistencyTest.php` ile doğrulandı.
5. **Sunum Tutarlılığı**: `TextPresenter` servisi geliştirildi (`normalizeTitle`, `safeText`, `pluralize`, `formatMetricCount`); `ThreadListComponent` ve profil/arama şablonlarındaki çift HTML entity kodlaması önlendi; `TextPresenterTest.php` birim testleri tamamlandı.
6. **Arama ve Profil Tasarımı**: Arama sonuç kartları gönderi/konu rozetleri ve iyileştirilmiş kart hiyerarşisi ile zenginleştirildi; profil kapak yüksekliği kompaktlaştırıldı (110px), istatistik kartları görsel ikonlarla güçlendirildi. Playwright test veritabanı `test_playwright.sqlite` olarak izole edildi.

---

## 2026-09-11 — Konu detay arayüzü

Konu başlığı/arama, kilit badge'i ve postbit görünüm seçimi yenilendi. Üye kartının çalışmama nedeni, `threads/show.php` içinde bulunup aktif Page Builder render yolunda bulunmamasıydı; kart artık `PostListComponent` tarafından eklenir. Yatay/dikey seçim `postbit-layout.js` içinde, tenant/tema/kullanıcı anahtarıyla saklanır. Mobil kart native dialog ve klavye odak döngüsü kullanır; konumlandırma `CspStyleRegistry` üzerinden yapılır. Mevcut DM/engelleme altyapısının tamamlandığı iddia edilmez.

Güncel test ve ekran kanıtı: `tests/artifacts/thread-refresh/validation.md`. Bu çalışma kapsamlı yol haritasının tüm aşamalarını tamamlamaz.


## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Kurumsal Çoklu Tema Mimarisi, Global Error Handler, Fatal Interceptor ve SQLite Kilit Dayanıklılığı** sunar.

---

## ✅ Tamamlanan Özellikler ve Doğrulanmış Metrikler

1. **Güvenlik, CSP ve DOM-XSS Sıkılaştırma**:
   - `config/security.php` strict CSP politikasında (`style-src-attr 'none'`, `script-src` unsafe-inline/eval olmaksızın) %100 uyumluluk.
   - Runtime inline style (`element.style`/`cssText`) yerine `CspStyleRegistry` ve CSS değişken sınıfları kullanımı.
   - Custom select, popover, mesaj/bildirim ve arama ekranlarında `innerHTML` ve `insertAdjacentHTML` yerine güvenli DOM oluşturucular (`document.createElement`, `textContent`, `setAttribute`).

2. **Clean Architecture, CQRS ve Katı Controller DI**:
   - `app/Application/Admin/` katmanı altında `Members`, `Roles`, `Topics`, `Categories` için CommandService ve QueryService use-case sınıfları aktifleşti.
   - Controller'lardaki `app()` service locator ve nullable constructor fallback'leri temizlendi, katı DI uygulandı.
   - Yanıtlar `AdminResponder` ve `FlashMessageBag` üzerinden standartlaştırıldı.

3. **Frontend Modülerleştirme & Şablon Bölünmesi**:
   - Rozet tasarımcısı 6 bağımsız partial şablonuna (`designer_mode_selector`, `designer_preset_panel`, `designer_controls`, `designer_icon_picker`, `designer_html_editor`, `designer_preview`) bölündü.
   - CSS modülleri `admin-tokens.css`, `admin-layout.css`, `admin-forms.css`, `admin-tables.css`, `admin-uploads.css`, `admin-theme-customizer.css`, `admin-modules.css` olarak ayrıldı.

4. **Erişilebilirlik (A11y), Asset Purging & Koşullu Asset Yükleme**:
   - Custom select bileşenine ARIA combobox/listbox modeli (`role="combobox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant`) uygulandı.
   - `bin/build-assets.php` script'ine manifest referansı kalmayan eski hash'li dosyalar için `public/assets/dist/` güvenli purge ve `--dry-run` mekanizması eklendi.
   - `head.php` ve `scripts.php` üzerinden sayfa/rota bazlı (`$activeRoute`) koşullu asset enqueueing uygulandı.

5. **Gerçek Doğrulama Sonuçları**:
   - **PHP Lint**: Tüm PHP dosyaları 0 sözdizimi hatası ile doğrulandı.
   - **PHPStan Seviye 8**: `php -d memory_limit=1G vendor/bin/phpstan analyse` ile 844 dosya sıfır hata (`[OK] No errors`) ile tamamlandı.
   - **Mimari Test Süiti**: `vendor/bin/phpunit --testsuite Architecture` süiti **98 test ve 4.257 assertion** ile %100 yeşildir.
   - **Tam Test Süiti**: `php tests/runner.php` ile **979 test ve 8.360 assertion** %100 başarıyla tamamlanmıştır.
   - **Çeviri Katalog Eşitliği**: `en`, `tr` ve `de` dil dosyaları tam eşitliğe sahiptir.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Owner-Aware Registry & Detachment** | `ComponentRegistry` ve `SlotRegistry` yapılarına `ownerId` eklenerek dinamik eklenti bileşen ve slotlarının diğer eklentileri etkilemeden temiz bir şekilde detach edilebilmesi sağlandı. |
| **Page Builder Lead Slot De-duplication** | `PageBuilderRenderer` içinde manuel `forum-overview` widget'ı bulunan sayfalarda otomatik `layout.{slug}.lead` slotunun bastırılmasıyla çift render engellendi. |

---

## 2026-09-11 — 5 Aşamalı Uçtan Uca Geliştirme ve İyileştirme Planı (Tamamlandı)

Kapsamlı yol haritası ve kullanıcı direktifi doğrultusunda 5 aşama sıfır yorum satırı kuralı, tam çoklu dil desteği (en/tr/de) ve katı mimari standartlarla tamamlandı:
1. **DM Konuşmalarında Tenant İzolasyonu**: `DefaultDirectMessageManager` ve `DmChatApiController` üzerinde konuşma bulma/oluşturma ve mesaj alma işlemlerine `tenant_id` filtresi zorunlu kılındı. Veritabanı göçü `096_add_tenant_id_to_dm_tables.php` ile `dm_conversations` tablosuna `tenant_id` eklendi. `DmTenantIsolationTest.php` ile 5 test (%100 yeşil) doğrulandı.
2. **Arama Doğruluğu, Toplu Sıra Numarası ve Derin Bağlantı**: `SearchQueryPortInterface` ve `DatabaseSearchQueryPort` üzerinden yanıt gönderilerine doğrudan erişim sağlandı. `calculateBatchPostSequenceNumbers` metodu ile N+1 pencere fonksiyonu sorguları tek sorguya indirgendi. Sayfalama ve post içi derin bağlantı (`?page=X#post-Y`) entegre edildi. `SearchAccuracyTest.php` ve `QueryCountRegressionTest.php` ile doğrulandı.
3. **Üye Kartı (User Hover Card) & DM/Engelleme Entegrasyonu**: `user-hover-card.php` ve `user-hover-card.js` zenginleştirildi; JSDOM/Headless uyumlu native dialog koruması eklendi; `dm-chat-bridge.js` modülü ile DM ve engelleme tetikleyicileri bağlandı; eklenti aktiflik ve yetki kontrolleri şablona eklendi; Vitest `user-hover-card.test.js` (5 test) %100 geçti.
4. **Kaydedilen ve Takip Edilen Konular (Yer İmleri & Abonelikler)**: `BookmarkRepositoryInterface`, `SubscriptionRepositoryInterface`, `EntityManagerBookmarkRepository` ve `EntityManagerSubscriptionRepository` sınıflarına `count()` ve `findWithThreadsByUser()` eklendi (EntityStore üzerinden sıfır ham SQL ile); `BookmarksController` ve `SubscriptionsController` oluşturuldu; zengin arayüz şablonları (`themes/default/bookmarks/index.php` ve `themes/default/subscriptions/index.php`), AJAX eylem modülü `topic-actions.js`, çoklu dil çevirileri (`en`, `tr`, `de`) ve rota yapılandırmaları tamamlandı; `BookmarksAndSubscriptionsTest.php` (6 test) %100 geçti.
5. **Okuma Konumu (Read Position), Taslak İzolasyonu & Varlık Temizliği**:
   - `097_create_read_positions_table.php` göçü, `ReadPosition` varlığı, `ReadPositionRepositoryInterface` ve `EntityManagerReadPositionRepository` oluşturuldu (`tableUpsert` ile atomik ve geri kaymayan okuma konumu takibi).
   - `ThreadWebController::show` içinde kullanıcının okuma konumu otomatik güncellenir ve henüz okunmamış gönderiler için "İlk okunmamışa git" butonu ile `#post-X` derin bağlantısı ve gönderi kartında "Yeni" rozeti sunulur.
   - `postbit.js` taslak saklama anahtarı kiracı öneki (`forum_reply_draft_${tenantPrefix}u${userId}_thread_${threadId}`) ile izole edildi; `draft-isolation.test.js` (5 test) geçti.
   - `vite.config.js` yapılandırmasında `page-builder` girdisi korundu, `emptyOutDir: true` ile eski hash'li varlıklar güvenle temizlendi.
   - 117 Architecture testi (%100), 578 Unit testi (%100), 650 Integration testi (%100) ve 19 Frontend testi (%100) eksiksiz doğrulandı.

---

## 📅 Son Güncelleme
- **Tarih**: 2026-09-11
- **Not**: DM tenant ayrımı, arama doğruluğu & N+1 optimizasyonu, üye kartı DM/engelleme köprüsü, yer imleri & takip edilen konular, okuma konumu & tenant taslak izolasyonu ve Vite asset temizliği başarıyla tamamlandı.
