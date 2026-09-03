# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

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
| **CspStyleRegistry & Dynamic CSSOM** | `style-src-attr 'none'` kısıtını ihlal etmeden dinamik stil uygulayabilmek için CSSStyleSheet rule ekleme mekanizması kullanıldı. |
| **Strict Application Use-Cases (CQRS)** | Controller'ların doğrudan veritabanı veya ORM işlemlerine sızmasını önlemek; iş kurallarını `CommandService` ve `QueryService` katmanlarında izole etmek. |
| **Sıfır Yorum & Sıfır Hardcoded Metin** | Kod okunabilirliğini ve i18n tam uyumluluğunu architecture testleriyle (`NoFirstPartyCommentsTest`, `NoUserVisibleHardcodedTextTest`) otomatize etmek. |

---

## 📅 Son Güncelleme
- **Tarih**: 2026-09-03
- **Not**: 2026-Q3 Özellik ve Geliştirme Yol Haritası (Sprint 0 - Sprint 5) kapsamındaki tüm iş paketleri uygulandı ve doğrulandı. PHPStan Seviye 8 (872 dosya, 0 hata), Mimari Test Süiti (100 test, 4.534 assertion), Tam Test Süiti (1.190 test, 12.781 assertion, 0 hata, 0 failure) %100 yeşile çekildi. 7 yeni migration (073–079), SEO/Atom feed, Bildirim Merkezi, Q&A / Anket kuralları, 2FA kurtarma kodları/cihaz oturum yönetimi ve Liderlik Tablosu / Oyunlaştırma altyapısı eksiksiz devreye alındı.
