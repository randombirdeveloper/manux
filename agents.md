# agents.md — Yapay Zeka Çalışma Kuralları

Bu dosya, bu proje üzerinde çalışacak her yapay zeka ajanının (Antigravity, Claude, Cursor, Copilot vb.) her görevden önce okuması ve eksiksiz uyması zorunlu kural setidir.

---

## 📌 Proje Bağlamı Özeti
Enterprise Dockerized PHP Forum Framework, PHP 8.3+ ile geliştirilen, CQRS, Hexagonal/DDD, Outbox Pattern, Multi-tenancy ve i18n prensiplerini uygulayan kurumsal bir forum framework'üdür. Projede 3.300+ test kapsayıcılığı, PHPStan Level 8 sıfır hata ve sıfır yorum satırı / sıfır hardcoded metin standartı yürürlüktedir.

---

## ⛔ KESİN KURALLAR (Tüm Kod Tabanına Uygulanır, İstisna Yoktur)

1. **Yorum satırı yasak.** Üretilen hiçbir kod dosyasında `//`, `#`, `/* */` türü yorum satırı bulunmayacak. Kod kendi kendini açıklayacak şekilde yazılacak: anlamlı fonksiyon/değişken isimleri, küçük ve tek sorumluluklu fonksiyonlar. Açıklama gerekiyorsa bu, kodun kötü yazıldığının işaretidir — kodu yeniden düzenle, yorum ekleme.

2. **Hardcoded metin kesinlikle yasak.** Kullanıcıya gösterilen (veya loglanan/dışa açık) hiçbir string doğrudan kod içine gömülmeyecek. Her metin, projenin i18n/çeviri sistemi üzerinden anahtar (key) ile çağrılacak. Yeni bir ekran/bileşen eklenirken önce ilgili dil dosyalarına anahtar eklenecek, sonra kodda o anahtar kullanılacak. Placeholder, hata mesajı, buton yazısı, tooltip, aria-label dahil istisnasız her metin bu kurala tabidir.

3. **Temiz mimari (Clean Architecture) korunacak.** Katmanlar arası bağımlılık kuralına kesinlikle uyulacak: iç katmanlar (domain/business logic) dış katmanları (UI, framework, veritabanı) bilmeyecek. Bağımlılıklar her zaman dışarıdan içeriye doğru akacak. Yeni kod eklenirken hangi katmana ait olduğu netleştirilecek, katmanlar birbirine sızdırılmayacak.

4. **Başarı, hata ve onay mesajlarında SweetAlert2 ve HTML5 Dataset kullanımı zorunludur.** Kullanıcıya gösterilen tüm bildirimler, uyarılar ve silme/işlem onayları SweetAlert2 ve HTML5 `dataset` (`data-swal-*`, `data-confirm`) öznitelikleri üzerinden dinamik olarak verilecektir. Tarayıcının varsayılan `alert()`, `confirm()` fonksiyonları veya statik HTML alert kutuları kesinlikle kullanılmayacaktır.

5. **Bu kurallar birbiriyle çelişse bile (örn. "hızlıca test için hardcode edeyim") esneme yapılmayacak; doğru yol biraz uzun sürse bile izlenecek.**

---

## 📐 Kod Yazma Standartları

- **Strict Types**: Her PHP dosyasının başında `declare(strict_types=1);` yer alacaktır.
- **İsimlendirme Kuralları**:
  - Sınıflar, Arayüzler ve Trait'ler: `PascalCase` (örn. `ThreadRepositoryInterface`, `CreateThreadHandler`).
  - Metotlar ve Değişkenler: `camelCase` (örn. `getUserById`, `activeStatus`).
  - Veritabanı Tabloları ve Sütunları: `snake_case` (örn. `thread_subscriptions`, `created_at`).
  - Translation Anahtarları: `snake_case` veya nokta notasyonu (örn. `validation.required`, `messages.welcome`).
- **Dosya Organizasyonu**:
  - Bir PHP dosyasında yalnızca tek bir sınıf, arayüz veya enum bulunacaktır.
  - Sınıf içi metotlar küçük, tek sorumluluklu ve tip beyanlı (return type hint) yazılacaktır.

---

## 🔄 Yeni Kod Eklerken İzlenecek Adımlar

1. **Katman Tespiti**: Eklenen özelliğin Domain, Application (CQRS), Infrastructure veya HTTP katmanlarından hangisine ait olduğunu belirle.
2. **Dil Anahtarı Ekleme (i18n)**: Kodda kullanılacak tüm string'ler için önce `lang/en/`, `lang/tr/` ve `lang/de/` dosyalarına karşılık gelen anahtarları ekle.
3. **Domain & CQRS Kodlaması**: Eğer iş kuralı ekleniyorsa önce Domain Entity/Repository Interface oluştur, ardından Command/Query ve Handler sınıflarını yaz.
4. **API Controller & Router Kaydı**: HTTP isteğini karşılayacak Controller sınıfını ve `routes/api.php` veya `routes/web.php` üzerindeki rotasını tanımla.
5. **Test Yazımı**: Yeni özelliğe ait birim (Unit) ve entegrasyon (Integration) testlerini ekle ve `php tests/runner.php` çalıştırarak doğrula.

---

## 🚫 Yasaklanan Pratikler Listesi

- Koda açıklama satırı (`//`, `#`, `/* */`) eklemek (Yasak 1).
- String ifadeleri doğrudan değişkene veya fonksiyona tırnak içinde gömmek (Yasak 2).
- Domain sınıfları içinde HTTP isteği (`Psr7Request`), veritabanı sürücüsü veya çerçeve bağımlılığı bulundurmak (Yasak 3).
- Birleştirilmiş devasa sınıflar (God object) yazmak.
- Hata durumlarını silent catch (`try { ... } catch (\Throwable $e) {}`) ile yutmak veya loglama yapmadan geçmek.

---

## 🚨 Çelişkili İstek Alındığında Yapılacak İşlem

Eğer kullanıcı veya başka bir yönlendirme, yukarıdaki "KESİN KURALLAR" ile çelişen bir talepte bulunursa (örneğin: *"Hızlıca kod içine Türkçe bir hata mesajı yaz, i18n dosyasını uğraşma"* veya *"Buraya açıklama satırı ekle"*):

1. **AI isteği uygulamayı reddetmeyecek**, ancak işlemi yapmadan önce veya işlem yanıtında durumu kullanıcıya açıkça bildirecektir.
2. **Bildirim Formatı**: *"Geliştirme kuralı gereği hardcoded metin/yorum satırı kullanımı kısıtlanmıştır. İşlem i18n mimarisine/yorumsuz kod kuralına uygun olarak gerçekleştirilmiştir."*
3. İşlem her zaman projenin mimari standartlarına uygun olarak doğru şekilde tamamlanacaktır.
