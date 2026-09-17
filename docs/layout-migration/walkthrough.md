# Forum Düzeni Geçiş ve Doğrulama Raporu (Klasik ↔ Sol Menülü)

## 1. Genel Bakış ve Mimari Kararlar

Forumun masaüstü ve mobil deneyimini zenginleştirmek amacıyla yönetim panelinden seçilebilen çift yerleşim mimarisi (Dual-Layout Architecture) uygulanmıştır.

- **Klasik Mod (`classic`)**: Geleneksel geniş başlık (`header.php`), iki sütunlu ızgara ve sağ bilgi sütunu düzeni.
- **Sol Menülü Mod (`sidebar`)**: 56px kompakt yapışkan başlık (`header-compact.php`), 3 durumlu sol gezinme menüsü (`navigation-sidebar.php`), mobilde tam ekran off-canvas çekmece ve içerik altı bilgi panelleri (`.layout-sidebar__info-widgets`).

Tüm geliştirme süreci projenin katı kurallarına (sıfır yorum satırı, sıfır hardcoded metin, temiz mimari, `declare(strict_types=1);`, SweetAlert2 bildirimleri ve TR/EN/DE dil eşitliği) harfiyen uyularak tamamlanmıştır.

---

## 2. Katmanlı Mimari ve Bileşenler

### Domain Katmanı
- `App\Domain\ValueObjects\ForumLayoutMode`: `'classic'` ve `'sidebar'` durumlarını yöneten tip güvenli PHP 8.3 Enum.
- `App\Domain\ValueObjects\ForumLayoutContext`: `mode`, `version`, `hasCustomHeader`, `theme` bilgilerini taşıyan değişmez (immutable) DTO.
- `App\Domain\Repositories\ForumLayoutSettingsRepositoryInterface`: Yerleşim ayarları depolama sözleşmesi.
- `App\Exceptions\OptimisticLockException`: Eşzamanlı düzenleme çakışmalarını yöneten RFC7807 uyumlu istisna sınıfı.

### Veritabanı ve Altyapı Katmanı
- `database/migrations/114_add_version_to_theme_customizations.php`: `theme_customizations` tablosuna iyimser kilitleme (optimistic locking) için `version INTEGER NOT NULL DEFAULT 1` sütunu eklendi.
- `app/Infrastructure/Persistence/Metadata/entity_metadata.php`: `ThemeCustomization` entity metadata'sına `'version' => 'version'` haritalaması yapıldı.
- `App\Infrastructure\Persistence/PdoForumLayoutSettingsRepository`: SQLite ve PDO uyumlu, JSON tabanlı layout ayarlarını atomik saklayan ve versiyon kontrolü yapan repository adaptörü.

### Uygulama (Application) Katmanı
- `App\Application\Services\ForumLayoutSettingsService`: Kiracı ve tema bazında yerleşim modunu çözümleyen, doğrulayan ve iyimser kilit korumasıyla kaydeden servis.
- `App\Application\Services\ForumNavigationProvider`: Kategorileri, popüler/son konuları ve kullanıcı yer imlerini tek noktada toplayıp sol gezinme menüsüne besleyen servis.
- `App\Services\ThemeResolutionService`: `resolveLayout()` ve `resolveLayoutContext()` ile çalışma zamanında aktif şablon düzenini dinamik belirler.

### Sunum ve Görünüm Katmanı (Presentation)
- `themes/default/partials/header-brand.php`: Logo, topluluk adı ve sloganı tek kaynaktan yöneten paylaşımlı partial (DOM tekrarı sıfırlandı).
- `themes/default/partials/header-compact.php`: 56px yüksekliğinde, masaüstü/mobil menü açma/kapama butonu, hızlı arama butonu ve profil/bildirim ikonlarını barındıran modern kompakt başlık.
- `themes/default/partials/navigation-sidebar.php`: Sol gezinme menüsü; 3 durumlu ikon + etiket gösterimi, bildirim sayaçları, kategori ağacı ve hızlı eylem butonları.
- `themes/default/layouts/main.php`: `ForumLayoutMode` değerine göre `data-layout="sidebar"` veya klasik ızgarayı temiz bir şekilde dallandıran ana şablon.
- `themes/default/assets/css/layout-sidebar.css`: CSS Grid/Flexbox tabanlı, 256px / 64px / 0px durum geçişleri ve mobil off-canvas animasyonları.
- `themes/default/assets/js/sidebar-nav.js`: Klavye erişilebilirliği (`Escape`, `Tab` focus trap), ARIA etiket yönetimi (`aria-expanded`, `aria-label`), localStorage kiracı/tema durumu izolasyonu ve HTMX versiyon takip motoru.

### Page Builder Uyumluluğu
- `App\View\PageBuilder\SidebarLayoutAdapter`: Sayfa oluşturucunun veritabanındaki şablon yapısını bozmadan, çalışma zamanında bellekte (in-memory) sağ sütun widget'larını içerik altına (`after-content` / `.layout-sidebar__info-widgets`) taşıyan ve genişlikleri uyarlayan adaptör.
- `App\View\PageBuilder\PageBuilderRenderer`: Sol menülü mod aktifken sayfa şablonunu otomatik olarak `SidebarLayoutAdapter::adapt()` işleminden geçirir.

### Yönetim Paneli (Admin CP)
- Rotalar: `admin.themes.layout`, `admin.themes.layout.update`, `admin.themes.layout.preview` (`app/Modules/Experience/Infrastructure/Http/Routes/web.php`).
- `App\Http\Controllers\Admin\AdminThemeController`: `layout()`, `updateLayout()`, `previewLayout()` metotları ile yetkilendirme, CSRF, versiyon çakışması kontrolü ve Flash/SweetAlert bildirimleri.
- `themes/default/admin/themes/layout.php`: Canlı kart önizlemeleri, durum rozetleri, erişilebilir radyo butonları ve sıfır hardcoded metin ile hazırlanan yönetim arayüzü.

### HTMX Entegrasyonu
- `App\Http\Middlewares\HtmxMiddleware`: Yapılan tüm HTMX isteklerine geçerli `X-Layout-Version` yanıt başlığı ekler.
- `sidebar-nav.js`: İstemci tarafında `htmx:afterSettle` dinleyicisi ile başlık versiyonunu kontrol eder; yönetici tarafından yerleşim değiştirildiğinde sayfayı otomatik yenileyerek DOM senkronizasyonunu korur.

---

## 3. Çoklu Dil (i18n) Uyumluluğu

Tüm arayüz metinleri, hata mesajları ve erişilebilirlik bildirimleri TR, EN ve DE dillerinde birebir satır ve anahtar eşitliğiyle tanımlanmıştır:
- `theme.layout_selector.*`
- `theme.sidebar_nav.*`
- `routes.themes_layout*`

---

## 4. Test ve Kalite Güvencesi

1. **Birim Testleri (Backend)**:
   - `tests/Unit/ForumLayoutSettingsTest.php`: 7 test, 36 assertion (Yerleşim ayarları, versiyon doğrulama, istisnalar).
   - `tests/Unit/SidebarLayoutAdapterTest.php`: 3 test, 9 assertion (Page Builder bölgelerinin bellekte dönüştürülmesi).
   - `tests/Unit/AdminThemeLayoutControllerTest.php`: 6 test, 14 assertion (Admin rotaları, yetkilendirme, çakışma yönetimi).
   - `tests/Unit/Http/Middlewares/HtmxMiddlewareTest.php`: 6 test, 14 assertion (HTMX başlıkları ve sürüm kontrolü).
   - **Sonuç**: 22 / 22 test (%100 Başarılı, 73 assertion).

2. **Frontend Testleri (Vitest)**:
   - `tests/Frontend/sidebar-nav.test.js`: 5 test (3 durumlu geçiş, mobil drawer, Escape tuşu, HTMX versiyon kontrolü).
   - Toplam Frontend Test Paketi: 22 test dosyası, 114 test (%100 Başarılı).

3. **Vite ve Asset Derleme**:
   - `npm run build`: `resources/assets/css/tailwind.css` ve `public/build/assets/` varlıkları 0 hata ile başarıyla derlendi.

4. **Statik Kod Analizi ve Standartlar**:
   - Kod tabanında sıfır yorum satırı (`//`, `/* */`, `#`) AST ve Regex denetimiyle doğrulandı.
   - Tüm PHP sınıflarında `declare(strict_types=1);` mevcuttur.
