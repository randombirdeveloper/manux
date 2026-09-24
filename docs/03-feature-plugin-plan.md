# Faz 3: Özellik ve Eklenti Modernizasyon Planı (Feature & Plugin Plan)

Bu doküman; mevcut 61 eklenti/modülün (8 Core Modül + 53 Eklenti) çalışma durumunu ve şartnamede belirtilen 17 aday özelliğin mimari entegrasyon planını tanımlar.

---

## 1. Mevcut Uzantı Envanteri ve Durum Matrisi (61 Uzantı)

| # | Uzantı Adı | Tür | Durum | Açıklama |
|---|---|---|---|---|
| 1 | `Discovery` | Core Modül | **Çalışıyor** | Keşif akışı, trend konular ve önerilen içerikler. |
| 2 | `Engagement` | Core Modül | **Çalışıyor** | Beğeniler, reaksiyonlar ve kullanıcı etkileşim motoru. |
| 3 | `Experience` | Core Modül | **Çalışıyor** | Tema tercihleri, UI durumu ve özelleştirici ayarları. |
| 4 | `Forum` | Core Modül | **Çalışıyor** | Kategori, konu, mesaj ve temel forum domain mantığı. |
| 5 | `IdentityAccess` | Core Modül | **Çalışıyor** | Kimlik doğrulama, roller, yetkiler ve kullanıcı oturumları. |
| 6 | `Messaging` | Core Modül | **Çalışıyor** | Doğrudan mesajlaşma ve konuşma domain çekirdeği. |
| 7 | `Moderation` | Core Modül | **Çalışıyor** | Raporlama, moderasyon kuyruğu ve içerik denetimi. |
| 8 | `Operations` | Core Modül | **Çalışıyor** | Sistem sağlığı, loglama, kuyruk ve operasyonel araçlar. |
| 9 | `AdultContentPlugin` | Eklenti | **Çalışıyor** | Yetişkin içerik uyarısı ve kullanıcı onay perdesi. |
| 10 | `AiAssistantPlugin` | Eklenti | **Kısmi** | LLM tabanlı konu özetleme; API anahtarı yönetimi geliştirilmeli. |
| 11 | `AiModeratorPlugin` | Eklenti | **Kısmi** | Otomatik içerik puanlama; açıklanabilirlik logları eksik. |
| 12 | `AnalyticsDashboardPlugin` | Eklenti | **Çalışıyor** | Admin panel günlük/haftalık aktivite grafikleri. |
| 13 | `AnnouncementPlugin` | Eklenti | **Çalışıyor** | Forum geneli duyuru bantları ve zamanlama. |
| 14 | `AntiSpamPlugin` | Eklenti | **Çalışıyor** | Honeypot, link sınırı ve spam skoru hesaplama. |
| 15 | `AttachmentPlugin` | Eklenti | **Çalışıyor** | Dosya yükleme ve izin yönetimi; görsel optimizasyonu eklenebilir. |
| 16 | `BadgePlugin` | Eklenti | **Çalışıyor** | Otomatik rozet kazanımı ve profil rozet vitrini. |
| 17 | `BlogPlugin` | Eklenti | **Çalışıyor** | Forum içi blog yazıları ve makale akışı. |
| 18 | `BookmarksPlugin` | Eklenti | **Çalışıyor** | Konu ve mesaj kaydetme/yer imi sistemi. |
| 19 | `DataSaverPlugin` | Eklenti | **Çalışıyor** | Düşük bant genişliği modu, görsel kalitesi düşürme. |
| 20 | `DirectMessagePlugin` | Eklenti | **Çalışıyor** | Kullanıcılar arası anlık/asenkron özel mesajlaşma. |
| 21 | `DiscordTelegramNotifierPlugin` | Eklenti | **Çalışıyor** | Webhook tabanlı harici bildirim gönderici. |
| 22 | `DiscoveryFeedPlugin` | Eklenti | **Çalışıyor** | Sonsuz kaydırma (infinite scroll) ve dinamik keşif akışı. |
| 23 | `ForumOverviewPlugin` | Eklenti | **Çalışıyor** | Genişletilmiş forum genel bakış ve istatistik sayfası. |
| 24 | `HoneypotAuthPlugin` | Eklenti | **Çalışıyor** | Bot kayıtlarını engelleyen gizli form alanları. |
| 25 | `KnowledgeBasePlugin` | Eklenti | **Çalışıyor** | Kategori tabanlı SSS ve bilgi bankası modülü. |
| 26 | `LiveInteractionsPlugin` | Eklenti | **Çalışıyor** | Gerçek zamanlı çevrimiçi durumu ve yazıyor göstergesi. |
| 27 | `MailTesterPlugin` | Eklenti | **Çalışıyor** | Admin SMTP test e-postası gönderme aracı. |
| 28 | `MediaLibraryPlugin` | Eklenti | **Çalışıyor** | Ortam yöneticisi, MangaUpdates ve anime preset adaptörleri. |
| 29 | `MentionPlugin` | Eklenti | **Çalışıyor** | `@kullanıcı` etiketleme ve otomatik tamamlama. |
| 30 | `MultiLanguageContentPlugin` | Eklenti | **Çalışıyor** | Konuların birden fazla dilde içerik barındırması. |
| 31 | `MyAnimeListPlugin` | Eklenti | **Çalışıyor** | MAL API entegrasyonu ve anime kartı ekleme. |
| 32 | `NewsletterPlugin` | Eklenti | **Çalışıyor** | E-bülten aboneliği ve toplu gönderim kuyruğu. |
| 33 | `OAuthPlugins` | Eklenti | **Çalışıyor** | Google, GitHub ve Discord ile sosyal giriş. |
| 34 | `PageBuilderPlugin` | Eklenti | **Çalışıyor** | Sürükle-bırak sayfa ve widget tasarımcısı. |
| 35 | `PollPlugin` | Eklenti | **Çalışıyor** | Konu içi çoktan seçmeli anket motoru. |
| 36 | `ProfileDecorationPlugin` | Eklenti | **Çalışıyor** | Profil arka planı, avatar çerçevesi ve efektler. |
| 37 | `ProfileVisitorsPlugin` | Eklenti | **Çalışıyor** | Son profil ziyaretçileri listesi ve gizlilik ayarı. |
| 38 | `PwaPlugin` | Eklenti | **Kısmi** | Manifest ve service worker mevcut; çevrimdışı önbellekleme geliştirilmeli. |
| 39 | `ReactionsPlugin` | Eklenti | **Çalışıyor** | Özel emoji tepkileri (Like, Heart, Laugh, vb.). |
| 40 | `RealtimeLiveStreamPlugin` | Eklenti | **Çalışıyor** | Canlı yayın gömme ve yayın sohbeti alanı. |
| 41 | `ReputationContentConcealPlugin`| Eklenti | **Çalışıyor** | Düşük itibar puanına sahip mesajları gizleme. |
| 42 | `ReputationStorePlugin` | Eklenti | **Çalışıyor** | Puan ile mağazadan unvan ve ayrıcalık satın alma. |
| 43 | `RichEditorPlugin` | Eklenti | **Çalışıyor** | Markdown ve WYSIWYG zengin metin editörü. |
| 44 | `SavedSearchPlugin` | Eklenti | **Çalışıyor** | Arama sorgularını kaydetme ve bildirim alma. |
| 45 | `SecurityEnhancementsPlugin` | Eklenti | **Çalışıyor** | Ekstra CSP, HSTS ve IP whitelist/blacklist kuralları. |
| 46 | `SimilarTopicDetectorPlugin` | Eklenti | **Çalışıyor** | Yeni konu açılırken benzer başlıkları önerme. |
| 47 | `SiteSeoPlugin` | Eklenti | **Çalışıyor** | Global OpenGraph, Twitter Card ve meta etiket yönetimi. |
| 48 | `SocialMediaPlugin` | Eklenti | **Çalışıyor** | Sosyal paylaşım butonları ve sayaçları. |
| 49 | `SocialRelationsPlugin` | Eklenti | **Çalışıyor** | Kullanıcı takip etme, arkadaşlık ve takipçi listesi. |
| 50 | `SpaNavigationPlugin` | Eklenti | **Çalışıyor** | Sayfalar arası anında SPA geçişi ve sayfa yükleme çubuğu. |
| 51 | `SpoilerPlugin` | Eklenti | **Çalışıyor** | `[spoiler]` etiketli metin ve görselleri gizleme/açma. |
| 52 | `SpotlightPlugin` | Eklenti | **Çalışıyor** | `Cmd+K` / `Ctrl+K` evrensel arama ve komut paleti. |
| 53 | `ThreadSeoPlugin` | Eklenti | **Çalışıyor** | Konu bazlı özel SEO başlığı, açıklaması ve canonical URL. |
| 54 | `ThreadSubscriptionsPlugin` | Eklenti | **Çalışıyor** | Konuya abone olma ve yeni mesaj e-posta bildirimleri. |
| 55 | `TopicDraftPlugin` | Eklenti | **Çalışıyor** | Otomatik taslak kaydetme (Auto-save). |
| 56 | `TopicTemplatesPlugin` | Eklenti | **Çalışıyor** | Kategoriye özel hazır konu açma şablonları. |
| 57 | `TwoFactorAuthPlugin` | Eklenti | **Çalışıyor** | TOTP (Google Authenticator) tabanlı 2FA doğrulaması. |
| 58 | `UserBlockPlugin` | Eklenti | **Çalışıyor** | Kullanıcı engelleme ve engellenen içeriği filtreleme. |
| 59 | `WarningSystemPlugin` | Eklenti | **Çalışıyor** | Moderatör ceza/uyarı puanı sistemi ve otomatik ban. |
| 60 | `WebhookPlugin` | Eklenti | **Çalışıyor** | Forum olaylarında dış servislere webhook tetikleme. |
| 61 | `WebPushPlugin` | Eklenti | **Kısmi** | Tarayıcı web push bildirimleri; VAPID anahtar arayüzü tamamlanmalı. |

---

## 2. Şartnamedeki 17 Aday Özelliğin Derinlemesine Analizi

### 1. Passkey ile Kolay Giriş (WebAuthn / FIDO2)
- **Kullanıcı Değeri:** Şifresiz, biyometrik (FaceID/TouchID/Windows Hello) güvenli ve hızlı giriş.
- **Sahiplik / Extension Point:** Eklenti (`PasskeyPlugin`); `IdentityAccess` modülünün `AuthenticationPortInterface` arayüzüne katkı sunar.
- **Bağımlılıklar:** HTTPS zorunluluğu, `WebAuthn` JS API, `web-token` veya PHP CBOR ayrıştırıcı.
- **Kapatılma Davranışı:** Eklenti kapandığında login ekranındaki "Passkey ile Giriş Yap" butonu gizlenir, standart şifreli giriş devam eder.
- **Efor / Risk:** L / Yüksek

### 2. 2FA Kurtarma ve Yeniden Doğrulama
- **Kullanıcı Değeri:** Telefonunu kaybeden kullanıcılar için tek kullanımlık 8 haneli acil kurtarma kodları ve kritik profil işlemlerinde (şifre/e-posta değişimi) yeniden TOTP isteme.
- **Sahiplik / Extension Point:** `TwoFactorAuthPlugin`; Auth middleware zincirine `ReauthMiddleware` ekler.
- **Bağımlılıklar:** `TwoFactorAuthPlugin`, Veritabanında hash'lenmiş kurtarma kodları tablosu.
- **Kapatılma Davranışı:** 2FA kapatıldığında standart auth akışına dönülür.
- **Efor / Risk:** M / Yüksek

### 3. Cihaz/Oturum İptali ve Görünürlüğü
- **Kullanıcı Değeri:** Kullanıcının hesabına bağlı tüm aktif oturumları (cihaz adı, tarayıcı, IP, son aktivite tarihi) görmesi ve şüpheli oturumları tek tıkla sonlandırabilmesi.
- **Sahiplik / Extension Point:** Core Modül (`IdentityAccess`); `SessionManager` ve `SessionRepositoryInterface`.
- **Bağımlılıklar:** Oturum ID'lerinin veritabanında (`user_sessions`) izlenmesi.
- **Kapatılma Davranışı:** Temel güvenlik özelliği olduğundan kapatılamaz (Core özellik).
- **Efor / Risk:** M / Yüksek

### 4. Çakışma Güvenli Otomatik Taslak (Conflict-Safe Auto-Draft)
- **Kullanıcı Değeri:** Konu ve mesaj yazarken tarayıcı çökse veya internet kopsa dahi yazılan içeriğin saniye saniye yerel ve sunucu taslağına kaydedilmesi, farklı sekmelerdeki çakışmaların engellenmesi.
- **Sahiplik / Extension Point:** `TopicDraftPlugin`; Editör JS bileşeni ve `/api/v1/drafts` portu.
- **Bağımlılıklar:** `localStorage` + AJAX Taslak Kayıt Servisi.
- **Kapatılma Davranışı:** Eklenti kapandığında editör standart form olarak çalışır.
- **Efor / Risk:** M / Orta

### 5. Erişilebilir Editör ve İçerik Önizleme
- **Kullanıcı Değeri:** Görme ve motor engelli kullanıcılar için klavye ile tam kontrol edilebilir, ARIA destekli, bölünmüş ekran veya canlı önizleme sunan modern zengin editör.
- **Sahiplik / Extension Point:** `RichEditorPlugin`; `EditorContributionInterface`.
- **Bağımlılıklar:** WCAG 2.2 uyumlu JS toolbar ve Markdown renderer.
- **Kapatılma Davranışı:** Varsayılan basit `<textarea>` editörüne fallback yapar.
- **Efor / Risk:** L / Orta

### 6. Güvenli Medya Dönüşümü ve Kullanıcı Kotası
- **Kullanıcı Değeri:** Yüklenen JPEG/PNG görsellerin sunucuda otomatik olarak WebP/AVIF formatına dönüştürülmesi, EXIF verilerinin temizlenmesi (gizlilik) ve kullanıcı başına disk kotası uygulanması.
- **Sahiplik / Extension Point:** `AttachmentPlugin` + `MediaLibraryPlugin`; `MediaStoragePortInterface` ve arka plan kuyruk işleyicisi (`MediaOptimizationJob`).
- **Bağımlılıklar:** `ext-gd` veya `ext-imagick`, Asenkron kuyruk sürücüsü.
- **Kapatılma Davranışı:** Görseller orijinal formatında yüklenir ve doğrudan kaydedilir.
- **Efor / Risk:** L / Yüksek

### 7. Mention Tercihleri ve Kötüye Kullanım Sınırları
- **Kullanıcı Değeri:** Kullanıcıların kendilerinden bahsedilme (`@mention`) izinlerini (Herkes, Yalnızca Takip Ettiklerim, Hiç Kimse) ayarlayabilmesi; spam etiketlemelere karşı mesaj başına azami mention kotası.
- **Sahiplik / Extension Point:** `MentionPlugin`; `PostParsingEvent` ve `UserPreferencePort`.
- **Bağımlılıklar:** `NotificationManager`, `UserPreferenceRepositoryInterface`.
- **Kapatılma Davranışı:** Mention metin olarak kalır, bildirim üretilmez.
- **Efor / Risk:** M / Orta

### 8. Arama Sürücüsü ve Gelişmiş Filtreleme
- **Kullanıcı Değeri:** Forumda kategori, yazar, tarih aralığı, etiket ve yanıt sayısına göre milisaniyelik anında arama sonuçları.
- **Sahiplik / Extension Point:** Arama Portu (`SearchDriverInterface`); Meilisearch / SQLite FTS5 / MySQL Fulltext adaptörleri.
- **Bağımlılıklar:** `SearchPortInterface`.
- **Kapatılma Davranışı:** SQL `LIKE %query%` fallback motoruna döner.
- **Efor / Risk:** L / Orta

### 9. Benzer Konu Önerilerinin İyileştirilmesi
- **Kullanıcı Değeri:** Kullanıcı yeni bir konu başlığı yazarken benzer açılmış konuların anında listelenerek mükerrer konuların engellenmesi.
- **Sahiplik / Extension Point:** `SimilarTopicDetectorPlugin`; `SearchPortInterface` üzerinden asenkron arama.
- **Bağımlılıklar:** Form input debounce mekanizması ve arama servisi.
- **Kapatılma Davranışı:** Konu açma formundaki benzer konu paneli gizlenir.
- **Efor / Risk:** M / Orta

### 10. Bildirim Tercihleri ve Toplu E-Posta Özeti (Digest)
- **Kullanıcı Değeri:** Kullanıcıların her bildirim için anlık e-posta almak yerine günlük veya haftalık tek bir özet bülteni seçebilmesi.
- **Sahiplik / Extension Point:** Bildirim Portu (`NotificationPortInterface`) ve CLI Cron Görevi (`php bin/console notification:digest`).
- **Bağımlılıklar:** `MailerInterface`, Scheduler.
- **Kapatılma Davranışı:** Yalnızca anlık site içi bildirimler çalışır.
- **Efor / Risk:** M / Orta

### 11. Özel Mesajlarda Engelleme ve Teslim Durumu
- **Kullanıcı Değeri:** Engellenen kullanıcılardan gelen mesajların sessizce düşürülmesi, mesajların iletildi (delivered) ve okundu (read) ikonları.
- **Sahiplik / Extension Point:** `DirectMessagePlugin` + `UserBlockPlugin`; `DirectMessagePortInterface`.
- **Bağımlılıklar:** `Messaging` modülü.
- **Kapatılma Davranışı:** Teslim bilgisi gösterilmez, engelleme filtreleri temel seviyede çalışır.
- **Efor / Risk:** L / Yüksek

### 12. Açıklanabilir Spam İncelemesi (Explainable Spam Review)
- **Kullanıcı Değeri:** Moderatörlerin bir mesajın neden spam olarak işaretlendiğini (Bayes skoru, şüpheli link sayısı, IP geçmişi, anahtar kelimeler) detaylı rapor ile görebilmesi.
- **Sahiplik / Extension Point:** `AntiSpamPlugin`; `ModerationQueueContributionInterface`.
- **Bağımlılıklar:** `Moderation` modülü kuyruk arayüzü.
- **Kapatılma Davranışı:** Moderatör panelinde yalnızca ham mesaj görünür, açıklama kartı çıkmaz.
- **Efor / Risk:** L / Yüksek

### 13. Webhook İmza, Retry ve Teslim Geçmişi
- **Kullanıcı Değeri:** Dış sistem entegrasyonlarında HMAC-SHA256 imzası, başarısız isteklerde 3 kez üstel gecikmeli (exponential backoff) tekrar deneme ve admin panelinde son 50 teslimat günlüğü.
- **Sahiplik / Extension Point:** `WebhookPlugin`; `OutboxEventSubscriber` ve Kuyruk Motoru.
- **Bağımlılıklar:** `HttpClientInterface`, Kuyruk sürücüsü.
- **Kapatılma Davranışı:** Webhook tetiklenmez.
- **Efor / Risk:** M / Yüksek

### 14. Güvenli Çevrimdışı Okuma (PWA / Offline Access)
- **Kullanıcı Değeri:** İnternet bağlantısı kesildiğinde son ziyaret edilen konuların ve yer imlerinin Service Worker / IndexedDB üzerinden çevrimdışı okunabilmesi.
- **Sahiplik / Extension Point:** `PwaPlugin`; Service Worker & Cache Storage API.
- **Bağımlılıklar:** HTTPS, Web App Manifest.
- **Kapatılma Davranışı:** Standart tarayıcı "İnternet Yok" ekranı gösterilir.
- **Efor / Risk:** M / Orta

### 15. SEO Metadata Tutarlılığı
- **Kullanıcı Değeri:** Arama motorları ve sosyal medya paylaşımlarında her konu, kategori ve profil için canonical URL, hreflang, OpenGraph, Twitter Card ve Schema.org JSON-LD verilerinin kusursuz oluşturulması.
- **Sahiplik / Extension Point:** `SiteSeoPlugin` + `ThreadSeoPlugin`; `MetadataRegistryInterface`.
- **Bağımlılıklar:** View Shell & Renderer.
- **Kapatılma Davranışı:** Basit varsayılan `<title>` ve `<meta name="description">` etiketleri basılır.
- **Efor / Risk:** M / Orta

### 16. Veri Dışa Aktarma ve Silme İş Akışı (GDPR / KVKK)
- **Kullanıcı Değeri:** Kullanıcının tüm forum verilerini (konular, mesajlar, yüklemeler, profil) tek tıkla ZIP/JSON olarak indirebilmesi veya hesabını kalıcı olarak anonimleştirerek silebilmesi.
- **Sahiplik / Extension Point:** Eklenti (`GdprCompliancePlugin`); Modüller arası `DataExportProviderInterface` toplayıcısı ve arka plan işleyicisi.
- **Bağımlılıklar:** Asenkron ZIP oluşturucu, Kuyruk motoru, Mailer.
- **Kapatılma Davranışı:** Kullanıcı ayarlarında veri indirme menüsü görünmez.
- **Efor / Risk:** L / Yüksek

### 17. Plugin Scaffold ve Fixture CLI Komutları
- **Kullanıcı Değeri:** Geliştiricilerin tek komutla (`php bin/console make:plugin MyPlugin`) standartlara uygun, `extension.json`, provider, domain ve test fixture'ları içeren eksiksiz bir eklenti iskeleti üretebilmesi.
- **Sahiplik / Extension Point:** CLI Geliştirici Aracı (`App\Console\Commands\MakePluginCommand`).
- **Bağımlılıklar:** `bin/console`, Şablon jeneratörleri.
- **Kapatılma Davranışı:** Komut listesinde yer almaz.
- **Efor / Risk:** M / Düşük
