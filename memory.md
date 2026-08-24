# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Kurumsal Çoklu Tema Mimarisi, Tema Pazarı İstemcisi, Lisans Doğrulama Motoru, Üretim CSS Derleyicisi ve Makefile Otomasyon Komutları** sunar.

---

## ✅ Tamamlanan Özellikler ve Modüller
- **Etki Alanı (Domain) ve Katmanlı Mimarı**: `RepositoryInterface`, entity sınıfları (`Thread`, `Post`, `User`, `Category`, `Tag`, `Badge`, `Vote`, `Bookmark`, `ThreadSubscription`, `ConversationMessage` vb.) ve Value Object'ler (`Email`, `Slug`).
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
- **Çoklu Dil (i18n) Sistemi**: İngilizce (`en`), Türkçe (`tr`) ve Almanca (`de`) dil desteği, dinamik yerel tespiti, sayfa oluşturucu, bileşen, tema ve CLI çeviri sözlükleri (`builder.php`, `components.php`, `cli.php`, `theme.php`).
- **Güvenlik ve Dayanıklılık (Resilience)**: Circuit Breaker, Redlock dağıtık kilit, Rate Limiting, Honeypot antispam koruması, CSRF koruması, Audit Logger ve RFC7807 problem detayları hata yönetimi.
- **Veritabanı ve Migrasyonlar**: `theme_customizations`, `page_layouts` ve `layout_revisions` dahil 26 adet veritabanı tablosunu kapsayan geri alınabilir migrasyon yapısı.
- **Test ve Otomasyon Araçları**: 194+ başarılı birim ve entegrasyon testi, `Makefile` otomasyon komutları (`make theme-compile`) ve OpenAPI 3.0 dokümantasyonu (`docs/openapi.yaml`).

---

## 🚧 Şu An Üzerinde Çalışılan İş
- Visual Page Builder & Enterprise Multi-Theme Engine modüllerinin tüm aşamaları (AC-AP) eksiksiz tamamlandı, testler doğrulandı.

---

## 🛠️ Bilinen Sorunlar ve Teknik Borç
- **Doctrine / Custom ORM İlişkisi**: Projedeki ORM katmanı şu anda custom `EntityManager` ile yürütülmektedir; Doctrine adlandırması kullanılan repository'ler gelecekte tam Doctrine paketine çevrilmeye hazırdır.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Hexagonal / DDD Katmanlaması** | İş kurallarını (domain) framework, veritabanı ve HTTP katmanlarından tamamen ayırarak kodun sürdürülebilirliğini ve test edilebilirliğini sağlamak. |
| **Parent/Child Tema Kalıtımı** | Çocuk temaların sadece değiştirmek istedikleri şablonları barındırmasını sağlayarak kod tekrarını önlemek ve ana temadan güvenle güncellenebilirliği temin etmek. |
| **Sıfır Hardcoded Metin Prensibi** | Tüm kullanıcı arayüzü, log ve hata mesajlarının `lang/` altındaki i18n anahtarlarından okunarak çoklu dil genişletilebilirliğini garanti altına almak. |
| **Sıfır Yorum Satırı Standartı** | Yorum satırlarının güncelliğini yitirmesini engellemek, geliştiricileri temiz, kendini açıklayan ve küçük fonksiyonlu kod yazmaya zorlamak. |
| **SQLite Memory & File İzolasyonu** | Test paketinin her senaryoda bağımsız çalışmasını temin etmek ve harici veritabanı bağımlılığını ortadan kaldırarak anlık test çalıştırmak. |

---

## 📋 Sıradaki Adımlar / Yapılacaklar Listesi
- [ ] Yeni eklenecek üçüncü parti temaların `theme.json` standartlarına uygun zenginleştirilmesi.
- [ ] Geliştirme ortamı için Docker Compose orkestrasyon senaryolarının optimize edilmesi.

---

## 📅 Son Güncelleme
- **Tarih**: 2026-08-24
- **Not**: Enterprise Multi-Theme Engine ve Geliştirici Otomasyonu (CompileThemeCssCommand, Makefile komutları) tamamlandı. Test süiti 194/194 geçiyor.
