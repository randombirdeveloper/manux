# agents.md — Yapay Zeka Çalışma Kuralları

Bu dosya, bu proje üzerinde çalışacak her yapay zeka ajanının (Antigravity, Claude, Cursor, Copilot vb.) her görevden önce okuması ve eksiksiz uyması zorunlu kural setidir.

---

## 📌 Proje Bağlamı Özeti
Enterprise Dockerized PHP Forum Framework, PHP 8.3+ ile geliştirilen, CQRS, Hexagonal/DDD, Outbox Pattern, Multi-tenancy ve i18n prensiplerini uygulayan kurumsal bir forum framework'üdür. Projede 3.300+ test kapsayıcılığı, PHPStan Level 8 sıfır hata ve sıfır yorum satırı / sıfır hardcoded metin standartı yürürlüktedir.

---

## 🧠 ZORUNLU BAŞLANGIÇ PROTOKOLÜ: Proje Hafızası (`memory.md`)

**Herhangi bir işleme, dosya aramasına, kod analizine veya değişikliğe başlamadan önce [`memory.md`](file:///home/syrox/Masa%C3%BCst%C3%BC/forumm/memory.md) dosyasının (Proje Hafızası) kontrol edilmesi ŞARTTIR.**

1. **Önce Hafızaya Bak (`memory.md`)**: Projeyi her seferinde baştan sona tekrar taramak **yasaktır**. İlgili modül, katman, sınıf, servis, repository, controller, CLI komutu, veritabanı tablosu, rota, eklenti (plugin) veya tema şablonunun yerini ve sorumluluğunu öğrenmek için önce `memory.md` dosyasına bakılacaktır.
2. **Hedef Odaklı Dosya Okuma**: `memory.md` üzerinden hedef dosyalar tespit edildikten sonra yalnızca üzerinde çalışılacak veya doğrudan etkilenen kaynak dosyalar açılacaktır.
3. **Hafıza Güncelliğini Koruma**: Projeye yeni bir sınıf, enum, rota, migrasyon, eklenti veya şablon eklendiğinde ya da silindiğinde/taşındığında `memory.md` içindeki ilgili bölüm güncellenerek proje hafızasının her zaman %100 doğru kalması sağlanacaktır.

---

## ⛔ KESİN KURALLAR (Tüm Kod Tabanına Uygulanır, İstisna Yoktur)

1. **Her işlemden önce `memory.md` kontrol edilecek.** Proje hafızasına bakılmadan rastgele dizin taraması veya mimari varsayım yapılmayacaktır.

2. **Yorum satırı yasak.** Üretilen hiçbir kod dosyasında `//`, `#`, `/* */`, `/** */` veya şablon yorumu (`{# #}`, `<!-- -->`) bulunmayacak (`NoFirstPartyCommentsTest`, `php bin/strip-comments.php --check`). Kod kendi kendini açıklayacak şekilde yazılacak: anlamlı fonksiyon/değişken isimleri, küçük ve tek sorumluluklu fonksiyonlar. Açıklama gerekiyorsa bu, kodun kötü yazıldığının işaretidir — kodu yeniden düzenle, yorum ekleme.

3. **Hardcoded metin kesinlikle yasak.** Kullanıcıya gösterilen (veya loglanan/dışa açık) hiçbir string doğrudan kod içine gömülmeyecek (`NoUserVisibleHardcodedTextTest`, `php bin/audit-unlocalized-text.php --strict`). Her metin, projenin i18n/çeviri sistemi üzerinden anahtar (key) ile çağrılacak. Yeni bir ekran/bileşen eklenirken önce ilgili dil dosyalarına (`en`, `tr`, `de`) anahtar eklenecek, sonra kodda o anahtar kullanılacak. Placeholder, hata mesajı, buton yazısı, tooltip, aria-label dahil istisnasız her metin bu kurala tabidir.

4. **Raw SQL ve doğrudan PDO kullanımı kesinlikle yasak.** Controller, Handler, Service, Domain veya Plugin sınıflarında ham SQL sorguları (`SELECT`, `INSERT`, `UPDATE`, `DELETE`, `PDO::query`, `PDO::prepare`, `PDO::exec`) yazılması kesinlikle yasaktır (`RawSqlAllowlistTest`, `php bin/sql-audit.php --check`). Tüm veritabanı işlemleri `EntityManager`, `QueryBuilder`, `Criteria` ve modül `RepositoryInterface` soyutlamaları üzerinden tip güvenli şekilde yapılacaktır.

5. **Sabit ifadeler (Magic Strings / Numbers) yerine `BackedEnum` kullanımı zorunludur.** Kod içinde `"pending"`, `"banned"`, `"active"`, `"suspended"`, `"approved"`, `"rejected"`, `"draft"`, `"published"` gibi sabit durum/tip/yetki string'leri veya sihirli sayılar kullanılması kesinlikle yasaktır (`EnumUsageArchitectureTest`, `PermissionEnumUsageArchitectureTest`). Tüm durumlar, roller, izinler, moderasyon aksiyonları, sıralama tipleri ve modlar için `app/Domain/Enums/` veya ilgili modülün `Domain/Enums/` dizinindeki `BackedEnum` (`UserStatus::BANNED`, `ModerationStatus::Pending`, `PublicationScheduleStatus::PENDING`, `PermissionKey`, `SystemCapability` vb.) sınıfları kullanılacaktır. İhtiyaç duyulan bir sabit kümesi yoksa önce `BackedEnum` oluşturulacaktır.

6. **Temiz mimari (Clean Architecture & Hexagonal DDD) korunacak.** Katmanlar arası bağımlılık kuralına kesinlikle uyulacak: iç katmanlar (Domain / Application) dış katmanları (UI, HTTP, Framework, Veritabanı) bilmeyecek (`CoreIsolationBoundaryTest`, `LayerDependencyAndExceptionPolicyTest`, `ModuleIsolationTest`). Bağımlılıklar her zaman dışarıdan içeriye doğru akacak ve modüller arası sınırlar yalnızca tanımlı Port/Contract arayüzleri üzerinden geçilecektir.

7. **Başarı, hata ve onay mesajlarında SweetAlert2 ve HTML5 Dataset kullanımı zorunludur.** Kullanıcıya gösterilen tüm bildirimler, uyarılar ve silme/işlem onayları SweetAlert2 ve HTML5 `dataset` (`data-swal-*`, `data-confirm`) öznitelikleri üzerinden dinamik olarak verilecektir (`SweetAlertDatasetContractTest`). Tarayıcının varsayılan `alert()`, `confirm()`, `prompt()` fonksiyonları veya statik HTML alert kutuları kesinlikle kullanılmayacaktır.

8. **Bu kurallar birbiriyle çelişse bile (örn. "hızlıca test için hardcode edeyim" veya "hızlıca raw SQL atayım") esneme yapılmayacak; doğru yol biraz uzun sürse bile izlenecek.**

---

## 📐 Kod Kalitesi ve Yazma Standartları

- **Strict Types & PHPStan Level 8**: Her PHP dosyasının başında `declare(strict_types=1);` yer alacak (`StrictTypesCoverageTest`), tüm özellik, parametre ve dönüş tipleri açıkça tanımlanacak ve PHPStan Level 8 analizinden sıfır hata ile geçecektir.
- **Tek Sorumluluk ve Boyut Sınırı (SRP & Max 300 Satır)**:
  - Bir PHP dosyasında yalnızca tek bir sınıf, arayüz, trait veya enum bulunacaktır.
  - Hiçbir kaynak dosya 300 satırı aşmayacaktır (`FileSizeLimitTest`). Büyüyen sınıflar alt servislere, stratejilere veya trait/bileşenlere ayrıştırılacaktır.
- **Dosya ve Yükleme Soyutlaması (`Path` & `FileLoader`)**:
  - Kod içinde doğrudan `require`, `require_once`, `include`, `include_once` kullanılması yasaktır (`NoRequireStatementTest`). Dosya yüklemeleri `App\Core\FileLoader` ve `config/files.php` kayıtları üzerinden yapılacaktır.
  - Hardcoded dizin yolları yerine `App\Core\Path` (`Path::base()`, `Path::app()`, `Path::storage()` vb.) kullanılacaktır (`NoHardcodedPathsTest`).
- **Veritabanı Performansı, N+1 Önleme ve Cursor Sayfalama**:
  - Döngü içinde veritabanı sorgusu (N+1) çalıştırılması yasaktır; toplu yükleme (batch/eager loading) kullanılacaktır (`PerformanceQueryCountTest`).
  - `OFFSET` tabanlı sayfalama yerine `KeysetCursor` / cursor tabanlı sayfalama kullanılacaktır (`NoOffsetPaginationTest`).
- **CSP, Inline Asset Yasağı ve Twig V5 Şablon İzolasyonu**:
  - Şablonlarda (`.twig`) veya JS kodlarında inline `style="..."`, `<style>`, `<script>` veya `on*` event attribute'ları kullanılması yasaktır (`NoDynamicStyleTest`, `php bin/audit-inline-assets.php --check`).
  - Şablonlarda doğrudan somut eklenti sınıfı çağrıları (`Plugin::isAttached()`) yasaktır; `plugin_active()` ve tema hook/slot mekanizmaları kullanılacaktır (`NoHardcodedPluginConditionTest`, `ThemeV5BoundaryTest`).
- **Hata Yönetimi ve Güvenlik**:
  - Boş veya sessiz `catch (\Throwable $e) {}` blokları kesinlikle yasaktır (`SilentCatchPolicyTest`). Hatalar anlamlı Domain/Application istisnalarına dönüştürülmeli veya yapılandırılmış `Logger` ile kaydedilmelidir.
  - Yıkıcı işlemler (`DELETE`, `POST`, `PUT`, `PATCH`) asla `GET` rotası üzerinden yapılmayacak (`DestructiveRouteMethodContractTest`), tüm formlarda CSRF koruması (`AdminCsrfFormContractTest`) ve rota izin kontrolleri (`AdminRoutePermissionCoverageTest`) eksiksiz olacaktır.
- **İsimlendirme Kuralları**:
  - Sınıflar, Arayüzler, Trait'ler ve Enum'lar: `PascalCase` (örn. `ThreadRepositoryInterface`, `CreateThreadHandler`, `UserStatus`).
  - Enum Case'leri: `PascalCase` veya proje standardına uygun `UPPER_SNAKE_CASE` (`BackedEnum` değerleri veritabanı/kontrat uyumlu).
  - Metotlar ve Değişkenler: `camelCase` (örn. `getUserById`, `activeStatus`).
  - Veritabanı Tabloları ve Sütunları: `snake_case` (örn. `thread_subscriptions`, `created_at`).
  - Translation Anahtarları: `snake_case` ve nokta notasyonu (örn. `validation.required`, `messages.welcome`).

---

## 🔄 Yeni Kod Eklerken veya Değişiklik Yaparken İzlenecek Adımlar

1. **Proje Hafızası Kontrolü (`memory.md`)**: İşleme başlamadan önce `memory.md` dosyasını oku; ilgili modül, sınıf, enum, rota ve veritabanı şemasını tespit et.
2. **Katman ve Modül Tespiti**: Özelliğin hangi modüle (`Forum`, `IdentityAccess`, `Engagement`, `Moderation`, `Messaging`, `Discovery`, `Experience`, `Operations`, `Migration`) ve hangi katmana (`Domain`, `Application`, `Infrastructure`, `Http`) ait olduğunu belirle.
3. **BackedEnum ve Domain Modellemesi**: Durum, tip, rol veya yetki gibi sabit ifadeler gerekiyorsa `"pending"`, `"banned"` gibi string'ler yazmak yerine ilgili `BackedEnum` sınıfını oluştur veya mevcut olanı kullan.
4. **Dil Anahtarı Ekleme (i18n)**: Kodda veya şablonda kullanılacak tüm metinler için önce `en`, `tr` ve `de` dil dosyalarına karşılık gelen anahtarları ekle.
5. **Repository & CQRS Kodlaması**: Veri erişimini Raw SQL yazmadan `EntityManager` / `QueryBuilder` / `RepositoryInterface` üzerinden kurgula; Command/Query ve Handler sınıflarını yaz ve `CqrsServiceProvider` içine kaydet.
6. **HTTP Controller, Rota ve İzin Kaydı**: Controller sınıfını, rota kaydını (`config/files.php` + modül rota dosyası) ve `PermissionKey` / `SystemCapability` enum izinlerini tanımla.
7. **Kalite Kapıları ve Test Doğrulaması**: Birim, entegrasyon ve mimari testleri çalıştır (`make check`, PHPStan Level 8, `strip-comments`, `sql-audit`, `audit-unlocalized-text`).
8. **Proje Hafızasını Güncelle (`memory.md`)**: Eklenen/değişen/silinen sınıf, rota, tablo veya enum bilgilerini `memory.md` dosyasına işle.

---

## 🚫 Yasaklanan Pratikler Listesi

- İşleme başlamadan önce `memory.md` dosyasına bakmadan tüm projeyi rastgele taramak.
- Koda veya şablonlara açıklama satırı (`//`, `#`, `/* */`, `{# #}`, `<!-- -->`) eklemek.
- String ifadeleri doğrudan değişkene, fonksiyona veya şablona hardcoded olarak gömmek.
- Raw SQL (`SELECT ...`, `INSERT ...`, `$pdo->query(...)`, `$pdo->prepare(...)`) yazmak.
- `"pending"`, `"banned"`, `"active"`, `"approved"`, `"rejected"` gibi sabit durum/tip/izin ifadelerini string literal olarak kullanmak (yerine `BackedEnum` kullanılmalıdır).
- Domain sınıfları içinde HTTP isteği (`Psr7Request`), veritabanı sürücüsü (`PDO`) veya dış çerçeve bağımlılığı bulundurmak.
- 300 satırı aşan birleştirilmiş devasa sınıflar (God object) yazmak.
- Doğrudan `require` / `include` kullanmak veya hardcoded dosya yolu yazmak.
- Hata durumlarını silent catch (`try { ... } catch (\Throwable $e) {}`) ile yutmak.
- Inline CSS (`style="..."`) veya inline JS (`onclick="..."`, `<script>`) yazmak.

---

## 🚨 Çelişkili İstek Alındığında Yapılacak İşlem

Eğer kullanıcı veya başka bir yönlendirme, yukarıdaki "KESİN KURALLAR" ile çelişen bir talepte bulunursa (örneğin: *"Hızlıca kod içine Türkçe bir hata mesajı yaz, i18n dosyasını uğraşma"*, *"Buraya açıklama satırı ekle"*, *"Raw SQL sorgusu yaz"* veya *"Enum açma, doğrudan 'banned' string'i kontrol et"*):

1. **AI isteği uygulamayı reddetmeyecek**, ancak işlemi yapmadan önce veya işlem yanıtında durumu kullanıcıya açıkça bildirecektir.
2. **Bildirim Formatı**: *"Geliştirme kuralı gereği [hardcoded metin / yorum satırı / raw SQL / sabit string literal] kullanımı kısıtlanmıştır. İşlem [i18n mimarisine / yorumsuz kod kuralına / Repository-QueryBuilder soyutlamasına / BackedEnum standardına] uygun olarak gerçekleştirilmiştir."*
3. İşlem her zaman projenin mimari standartlarına uygun olarak doğru şekilde tamamlanacaktır.

