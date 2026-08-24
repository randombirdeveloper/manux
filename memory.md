# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Gelişmiş Tema Özelleştirici, CSS Design System, Hazır Blok Şablonları, Dinamik Form Oluşturucu Bileşenleri, SEO Meta Enjektörü, CLI İçe/Dışa Aktarma Komutları ve GraphQL Mutation Desteği** sunar.

---

## ✅ Tamamlanan Özellikler ve Modüller
- **Etki Alanı (Domain) ve Katmanlı Mimarı**: `RepositoryInterface`, entity sınıfları (`Thread`, `Post`, `User`, `Category`, `Tag`, `Badge`, `Vote`, `Bookmark`, `ThreadSubscription`, `ConversationMessage` vb.) ve Value Object'ler (`Email`, `Slug`).
- **Görsel Sayfa Oluşturucu (Visual Page Builder)**: WordPress Elementor benzeri hiyerarşik (Section -> Row -> Column -> Widget) JSON layout motoru (`PageBuilderEngine`, `LayoutManager`, `PageBuilderRenderer`), revizyon takibi, sürükle-bırak JavaScript motoru (`DragDropEngine`) ve 21+ sürüklenip bırakılabilir UI/Form bileşeni.
- **Form Oluşturucu & SEO Meta Bileşenleri**: `InputComponent`, `ButtonComponent` ile dinamik form oluşturucu, `SeoMetaComponent` ile otomatik JSON-LD ve OpenGraph injection.
- **Hazır Blok Şablonları (Block Templates)**: `TemplateRegistry`, `HeroSectionTemplate`, `FeaturesGridTemplate` ile hazır bölüm şablonları.
- **CLI İçe ve Dışa Aktarma Komutları**: `ExportLayoutCommand` (`layout:export`) ve `ImportLayoutCommand` (`layout:import`) ile JSON formatında sayfa aktarımı.
- **Özel WYSIWYG Editör**: Çerçeve bağımsız, zengin metin biçimlendirme araç çubuğu sunan `CustomWysiwygEditor` bileşeni.
- **Gelişmiş Tema Motoru ve Özelleştirici**: `ThemeManager`, `ThemeCustomizer`, DB tabanlı renk/font özelleştirme (`theme_customizations`), dinamik CSS değişkeni üretimi ve dark/light tema desteği.
- **CSS Design System & Token Mimarisi**: Design Tokens (`tokens.css`), Reset (`base.css`), Bileşenler (`components.css`), Responsive Grid (`layout.css`), Animasyonlar (`animations.css`) ve Utility sınıfları (`utilities.css`).
- **REST ve GraphQL API**: Versiyonlanmış REST uç noktaları (`/api/v1`, `/api/v2`), Page Builder & Customizer API endpoint'leri ve GraphQL mutation'ları (`savePageLayout`, `updateThemeCustomization`).
- **Çoklu Dil (i18n) Sistemi**: İngilizce (`en`), Türkçe (`tr`) ve Almanca (`de`) dil desteği, dinamik yerel tespiti, sayfa oluşturucu, bileşen ve CLI çeviri sözlükleri (`builder.php`, `components.php`, `cli.php`).
- **Güvenlik ve Dayanıklılık (Resilience)**: Circuit Breaker, Redlock dağıtık kilit, Rate Limiting, Honeypot antispam koruması, CSRF koruması, Audit Logger ve RFC7807 problem detayları hata yönetimi.
- **Oyunlaştırma ve Moderasyon**: Puan tabanlı itibar motoru, otomatik `BadgeEngine`, `ProfanityFilter` sövgü filtresi, `ModerationEngine` ve rapor yönetim sistemi.
- **Medya İşleme**: Otomatik görsel boyutlandırma, kırpma ve önizleme üreten `ImageProcessor` ve `UploadApiController`.
- **Veritabanı ve Migrasyonlar**: `theme_customizations`, `page_layouts` ve `layout_revisions` dahil 26 adet veritabanı tablosunu kapsayan geri alınabilir migrasyon yapısı.
- **Test ve Geliştirici Araçları**: 183+ başarılı birim ve entegrasyon testi, `Makefile` otomasyon komutları ve OpenAPI 3.0 dokümantasyonu (`docs/openapi.yaml`).

---

## 🚧 Şu An Üzerinde Çalışılan İş
- Visual Page Builder & Advanced Theme Engine modüllerinin tüm aşamaları (AC-AM) eksiksiz tamamlandı, testler doğrulandı.

---

## 🛠️ Bilinen Sorunlar ve Teknik Borç
- **Doctrine / Custom ORM İlişkisi**: Projedeki ORM katmanı şu anda custom `EntityManager` ile yürütülmektedir; Doctrine adlandırması kullanılan repository'ler gelecekte tam Doctrine paketine çevrilmeye hazırdır.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Hexagonal / DDD Katmanlaması** | İş kurallarını (domain) framework, veritabanı ve HTTP katmanlarından tamamen ayırarak kodun sürdürülebilirliğini ve test edilebilirliğini sağlamak. |
| **Outbox Pattern İle Olay İşleme** | Domain event'lerin veritabanı işlemiyle aynı transaction içinde kaydedilip asenkron işlenmesini sağlayarak veri tutarsızlığı ve kuyruk çökmesi risklerini önlemek. |
| **Sıfır Hardcoded Metin Prensibi** | Tüm kullanıcı arayüzü, log ve hata mesajlarının `lang/` altındaki i18n anahtarlarından okunarak çoklu dil genişletilebilirliğini garanti altına almak. |
| **Sıfır Yorum Satırı Standartı** | Yorum satırlarının güncelliğini yitirmesini engellemek, geliştiricileri temiz, kendini açıklayan ve küçük fonksiyonlu kod yazmaya zorlamak. |
| **Vanilla JS Web Component / ES Module Mimarisi** | Frontend bağımlılık karmaşasını ve bundler zorunluluğunu ortadan kaldırarak PHP-first felsefesiyle %100 uyumlu, yüksek performanslı sürükle-bırak sayfa oluşturucu sunmak. |
| **SQLite Memory & File İzolasyonu** | Test paketinin her senaryoda bağımsız çalışmasını temin etmek ve harici veritabanı bağımlılığını ortadan kaldırarak anlık test çalıştırmak. |

---

## 📋 Sıradaki Adımlar / Yapılacaklar Listesi
- [ ] Yeni eklenecek üçüncü parti temaların `theme.json` standartlarına uygun zenginleştirilmesi.
- [ ] Geliştirme ortamı için Docker Compose orkestrasyon senaryolarının optimize edilmesi.

---

## 📅 Son Güncelleme
- **Tarih**: 2026-08-24
- **Not**: Visual Page Builder, Form Builder Bileşenleri, Dynamic SEO Meta Injector, Custom WYSIWYG Editör, Tema Özelleştirici, Hazır Blok Şablonları, CLI İçe/Dışa Aktarma ve GraphQL Mutation desteği tamamlandı. Test süiti 183/183 geçiyor.
