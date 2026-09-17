# Katkı ve Geliştirme Rehberi (Contributing Guide)

Bu belge, projeye katkı sunmak ve geliştirme standartlarına uyum sağlamak isteyen geliştiriciler için temel kuralları belirler.

---

## 1. Temel Geliştirme Kuralları (agents.md Uyumlu)

1. **Yorum Satırı Yasak**:
   - Üretilen hiçbir kaynak kod dosyasında (`.php`, `.js`, `.css`, `.blade.php`, `.html`) yorum satırı (`//`, `#`, `/* */`) bulunamaz.
   - Kod, anlamlı metot/değişken isimleri ve tek sorumluluk prensibiyle kendi kendini açıklayacaktır.

2. **Hardcoded Metin Yasak**:
   - Kullanıcıya gösterilen, loglanan veya dışa aktarılan hiçbir string koda gömülemez.
   - Tüm metinler `lang/en/`, `lang/tr/` ve `lang/de/` sözlüklerindeki anahtarlar üzerinden i18n motoru ile çağrılmalıdır.

3. **Temiz Mimari (Clean Architecture)**:
   - Domain katmanı dış katmanları (HTTP, veritabanı, framework) bilmez.
   - Bağımlılıklar içe doğru akar: `Http / Infrastructure -> Application (CQRS) -> Domain`.

4. **Kullanıcı Bildirimleri ve Diyaloglar**:
   - Tarayıcının varsayılan `alert()` veya `confirm()` fonksiyonları yasaktır.
   - Tüm kullanıcı etkileşimleri SweetAlert2 ve HTML5 `dataset` (`data-swal-*`, `data-confirm`) üzerinden yönetilir.

5. **PHP Kod Standartları**:
   - Her PHP dosyasının başında `declare(strict_types=1);` yer almalıdır.
   - Dosya başına tek bir tip (class, interface, trait veya enum) bulunmalıdır.
   - PHPStan Seviye 8 uyumluluğu zorunludur.

---

## 2. Git ve Commit Süreci

1. **Branch İsimlendirme**:
   - `feature/ozellik-adi`
   - `fix/hata-adi`
   - `refactor/bilesen-adi`

2. **Commit Mesajları**:
   - Conventional Commits standardı benimsenmiştir:
     - `feat: yeni ozellik aciklamasi`
     - `fix: hata duzeltme aciklamasi`
     - `refactor: kod iyilestirmesi`
     - `test: test paketi guncellemesi`

3. **Değişiklik Öncesi ve Sonrası Doğrulama**:
   - Testleri çalıştırma: `php tests/runner.php` veya `vendor/bin/phpunit`
   - Statik analiz: `composer phpstan` veya `vendor/bin/phpstan analyse --memory-limit=1G`
   - Mimari testleri: `vendor/bin/phpunit tests/Architecture`
