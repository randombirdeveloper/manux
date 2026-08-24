# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Kurumsal Çoklu Tema Mimarisi, Global Error Handler, Fatal Interceptor ve SQLite Kilit Dayanıklılığı** sunar.

---

## ✅ Tamamlanan Özellikler ve Modüller
- **Kapsamlı Bug ve Güvenlik Denetimi & Düzeltmeler (2026-08-24)**:
  - **Redlock Fatal Error & State Fix**: `$memoryLocks` değişken adı hatası düzeltildi ve sınıf seviyesinde paylaşımlı statik kilitleme sağlandı.
  - **Güvenli Serialization**: Tüm `unserialize()` çağrıları `allowed_classes` parametresi ile PHP Object Injection (RCE) saldırılarına karşı korumaya alındı.
  - **JWT & OAuth Güvenliği**: JwtManager içerisindeki hardcoded secret kaldırıldı ve `APP_JWT_SECRET` konfigürasyonuna bağlandı. OAuth provider credential'ları dinamikleştirildi.
  - **CORS & Güvenlik Header'ları**: Wildcard `*` kaldırılıp konfigürasyondan okunarak origin eşleştirmesi yapıldı.
  - **Kalıcı Şifre Sıfırlama**: In-memory password reset token'ları `027_create_password_resets_table.php` migrasyonu ile veritabanına taşındı.
  - **Temiz Mimari & Sorumluluk İzolasyonu**: CQRS `CommandBus` üzerindeki `$_SERVER['REMOTE_ADDR']` bağımlılığı temizlendi. `HealthController` mock sonuçlar yerine gerçek veritabanı ve arama bağlantılarını doğrulayacak şekilde güncellendi. `ThreadPolicy` sihirli sayıları `Role` sabitlerine taşındı.
  - **Sıfır Yorum Satırı Standartı**: `app/` altındaki tüm 307 PHP dosyasındaki 104 adet yorum satırı (`//`, `/* */`) tamamen temizlendi.
  - **Tam i18n Uyumluğu**: CLI komut çıktıları ve hata mesajları İngilizce (`en`), Türkçe (`tr`) ve Almanca (`de`) çeviri sözlüklerine taşındı.
- **Etki Alanı (Domain) ve Katmanlı Mimarı**: `RepositoryInterface`, entity sınıfları (`Thread`, `Post`, `User`, `Category`, `Tag`, `Badge`, `Vote`, `Bookmark`, `ThreadSubscription`, `ConversationMessage` vb.) ve Value Object'ler (`Email`, `Slug`).
- **Global Error Handler & Domain Exception Architecture**:
  - `GlobalErrorHandler`: Yakalanmamış PHP hata/uyarıları, exception'ları ve `register_shutdown_function` ile fatal error'ları yakalayan merkezi yönetici.
  - Özel Domain İstisna Sınıfları (`AppException`, `HttpException`, `NotFoundException`, `ValidationException`, `UnauthorizedException`, `ForbiddenException`, `RateLimitExceededException`, `PersistenceException`).
  - API uç noktaları için RFC 7807 `Problem Details` JSON formatında yanıt, web gezintisi için kurumsal dark tema hata sayfası.
  - `ErrorHandlingMiddleware`: HTTP Pipeline en başında tüm exception'ları yakalayıp `X-Request-ID` correlation ID ile loglama ve dönüştürme.
  - `ConnectionRetryHandler`: SQLite `SQLITE_BUSY` veritabanı kilitlenme hatalarında 3 defaya kadar üssel bekleme (exponential backoff) ile sorgu otomatik yeniden deneme mekanizması.
- **Görsel Sayfa Oluşturucu (Visual Page Builder)**: WordPress Elementor benzeri hiyerarşik (Section -> Row -> Column -> Widget) JSON layout motoru (`PageBuilderEngine`, `LayoutManager`, `PageBuilderRenderer`), revizyon takibi, sürükle-bırak JavaScript motoru (`DragDropEngine`) ve 21+ sürüklenip bırakılabilir UI/Form bileşeni.
- **Kurumsal Çoklu Tema Mimarisi (Enterprise Multi-Theme Engine)**:
  - `ThemeInheritanceResolver`: Parent/Child tema kalıtımı ve şablon arama zinciri (Cascade).
  - `ThemeAssetEnqueuer`: CSS/JS script ve stil yükleme kuyruğu, sürüm yönetimi ve Vite bağımlılığı.
  - `ThemePresetManager`: Renk ve font paleti önayarları (`cyberpunk`, `nord`, `emerald`, `default_dark`, `default_light`).
  - `ThemeHookEngine`: Şablon içi dinamik hook ve eklenti aksiyonu enjeksiyonu (`@hook('before_header')`).
  - `ThemePackageInstaller`: ZIP tema paketleri yükleyicisi ve `theme.json` bildirim doğrulayıcısı.
  - `ThemeMarketplaceClient`: Üçüncü parti tema mağazasından keşif ve paket indirme.
  - `ThemeLicensingEngine`: Ücretli temalar için lisans anahtarı doğrulama.
  - `ThemeCompiler`: HSL token'larını sıkıştırıp üretim `.min.css` üreten derleyici motor.
- **Form Oluşturucu & SEO Meta Bileşenleri**: `InputComponent`, `ButtonComponent` ile dinamik form oluşturucu, `SeoMetaComponent` ile otomatik JSON-LD ve OpenGraph injection.
- **Hazır Blok Şablonları (Block Templates)**: `TemplateRegistry`, `HeroSectionTemplate`, `FeaturesGridTemplate` ile hazır bölüm şablonları.
- **CLI İçe ve Dışa Aktarma Komutları**: `ExportLayoutCommand` (`layout:export`), `ImportLayoutCommand` (`layout:import`) ve `CompileThemeCssCommand` (`theme:compile`) ile JSON formatında sayfa aktarımı ve stil derleme.
- **Özel WYSIWYG Editör**: Çerçeve bağımsız, zengin metin biçimlendirme araç çubuğu sunan `CustomWysiwygEditor` bileşeni.
- **REST ve GraphQL API**: Versiyonlanmış REST uç noktaları (`/api/v1`, `/api/v2`), Page Builder & Theme Engine API endpoint'leri (`/api/v1/theme/marketplace`, `/api/v1/theme/license/verify`, `/api/v1/theme/compile`, `/api/v1/theme/live-sync`).
- **Çoklu Dil (i18n) Sistemi**: İngilizce (`en`), Türkçe (`tr`) ve Almanca (`de`) dil desteği, dinamik yerel tespiti, sayfa oluşturucu, bileşen, tema, hata ve CLI çeviri sözlükleri (`builder.php`, `components.php`, `cli.php`, `theme.php`, `errors.php`).
- **Güvenlik ve Dayanıklılık (Resilience)**: Circuit Breaker, Redlock dağıtık kilit, Rate Limiting, Honeypot antispam koruması, CSRF koruması, Audit Logger ve RFC7807 problem detayları hata yönetimi.
- **Veritabanı ve Migrasyonlar**: `theme_customizations`, `page_layouts`, `layout_revisions` ve `password_resets` dahil 27 adet veritabanı tablosunu kapsayan geri alınabilir migrasyon yapısı.
- **Test ve Otomasyon Araçları**: 246 adet başarılı birim ve entegrasyon testi (%100 başarı oranı), `Makefile` otomasyon komutları (`make theme-compile`) ve OpenAPI 3.0 dokümantasyonu (`docs/openapi.yaml`).

---

## 🚧 Şu An Üzerinde Çalışılan İş
- Kapsamlı proje taraması, bug düzeltmeleri, güvenlik sertleştirme, yorum satırı temizliği ve i18n migrasyonu tamamlandı.

---

## 🛠️ Bilinen Sorunlar ve Teknik Borç
- **Doctrine / Custom ORM İlişkisi**: Projedeki ORM katmanı şu anda custom `EntityManager` ile yürütülmektedir; Doctrine adlandırması kullanılan repository'ler gelecekte tam Doctrine paketine çevrilmeye hazırdır.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Centralized Shutdown & Fatal Interceptor** | PHP fatal hatası veya bellek taşması durumlarında sunucu yollarının (path leak) dışarı sızmasını önlemek ve kullanıcıya kurumsal hata sayfası dönmek. |
| **Hexagonal / DDD Katmanlaması** | İş kurallarını (domain) framework, veritabanı ve HTTP katmanlarından tamamen ayırarak kodun sürdürülebilirliğini ve test edilebilirliğini sağlamak. |
| **Parent/Child Tema Kalıtımı** | Çocuk temaların sadece değiştirmek istedikleri şablonları barındırmasını sağlayarak kod tekrarını önlemek ve ana temadan güvenle güncellenebilirliği temin etmek. |
| **Sıfır Hardcoded Metin Prensibi** | Tüm kullanıcı arayüzü, log, CLI ve hata mesajlarının `lang/` altındaki i18n anahtarlarından okunarak çoklu dil genişletilebilirliğini garanti altına almak. |
| **Sıfır Yorum Satırı Standartı** | Yorum satırlarının güncelliğini yitirmesini engellemek, geliştiricileri temiz, kendini açıklayan ve küçük fonksiyonlu kod yazmaya zorlamak. |
| **SQLite Memory & File İzolasyonu** | Test paketinin her senaryoda bağımsız çalışmasını temin etmek ve harici veritabanı bağımlılığını ortadan kaldırarak anlık test çalıştırmak. |

---

## 📋 Sıradaki Adımlar / Yapılacaklar Listesi
- [ ] Yeni eklenecek üçüncü parti temaların `theme.json` standartlarına uygun zenginleştirilmesi.
- [ ] Geliştirme ortamı için Docker Compose orkestrasyon senaryolarının optimize edilmesi.

---

## 📅 Son Güncelleme
- **Tarih**: 2026-08-24
- **Not**: Kapsamlı bug taraması ve düzeltmeleri tamamlandı. 3 CRITICAL runtime bug, 5 CRITICAL güvenlik açığı, 8 HIGH mimari ihlal giderildi. 104 yorum satırı temizlendi ve tüm CLI mesajları i18n'e taşındı. Test süiti 246/246 geçiyor.
