# Özellik ve Geliştirme Yol Haritası (2026-Q3)

Bu belge, 2026-09-03 tarihli kod tabanı doğrulamasına dayanarak hazırlanmış kapsamlı özellik ve geliştirme planıdır. Plan; `memory.md`, `agents.md`, `skills.md`, `CHANGELOG.md` ve `docs/audit/manyakplan-uygulama-denetimi-ve-eksik-plan.md` belgelerindeki bağlam ile uyumludur.

> **Denetim notu:** 2026-09-03 tarihli uygulama sonrası doğrulamalarda dosya ve test iskeletlerinin büyük bölümü mevcut olsa da tüm iş paketlerinin üretim davranışı tamamlanmamıştır. Bölüm 13 ve 16'daki açık maddeler kapanmadan bu belge "tamamlandı" kabul edilmez.

---

## 1. Başlangıçta Doğrulanan Mevcut Durum

Plan, klasör taraması yerine doğrudan hedefli kod doğrulaması ile hazırlanmıştır. Aşağıdaki tablo ilk planlama anındaki baseline'ı gösterir; uygulama sonrası güncel karar Bölüm 13 ve 16'dadır.

| Alan | Mevcut Yetenekler |
|---|---|
| Bildirim | `app/Notifications/` tam kanal mimarisi (Database, Broadcast, Mail, WebPush), `NotificationPreference`, header popover, MentionPlugin, MercureDriver, PresenceTracker |
| Anket | PollPlugin: admin CRUD, `/api/v1/polls/{id}/vote`, `/api/v1/polls/{id}/results`, PageBuilder widget bileşeni |
| Q&A | `Post.is_solution`, `AcceptSolutionHandler` (CQRS), çözümün önce sıralanması (`ThreadWebController`) |
| SEO | `SitemapGenerator`, `RobotsController`, `GenerateSitemapJob`, SiteSeoPlugin, ThreadSeoPlugin, `site_seo_settings` ve `thread_seo_metadata` tabloları |
| 2FA | `TotpService`, `TwoFactorManager`, TwoFactorAuthPlugin, migration `042_create_user_two_factor_auth_table` |
| Oturum Güvenliği | `user_security_sessions` tablosu (migration 072), SecurityEnhancementsPlugin |
| Gamification | BadgeEngine, ReputationEngine, daily quests, user streaks, reputation shop, avatar frames |
| Gerçek Zamanlı | `app/Realtime/`: BroadcastManager, ChannelAuthorizer, MercureDriver, MercureTopicRegistry, PresenceTracker |
| Kalite Zemini | 979 test / 8.360 assertion %100 yeşil, PHPStan Seviye 8 (844 dosya) 0 hata, en/tr/de katalog eşitliği |

Başlangıç doğrulamasında migration numaralandırması `072`'de son bulmaktaydı. Güncel çalışma ağacında `073`–`085` yanında boş içerikli `2026_08_30_114301_new_migration.php` de vardır; bu dosya kaldırılmalı veya gerçek amacı ve sıralama politikası belgelenmelidir.

---

## 2. Başlangıçta Saptanan Gerçek Boşluklar

İlk doğrulama sonucunda aşağıdaki yeteneklerin **hiç olmadığı** veya **stub/eksik** olduğu saptanmıştır. Bugünkü kısmi uygulama durumu Bölüm 13'te tutulur:

| Boşluk | Durum |
|---|---|
| Leaderboard (liderlik tablosu) | Hiç yok |
| RSS/Atom feed | Hiç yok |
| E-posta digest (günlük/haftalık özet) | Hiç yok |
| 2FA recovery codes | Hiç yok |
| JSON-LD structured data / OpenGraph / Twitter Card | Hiç yok |
| Emoji reaksiyon sistemi | Hiç yok (yalnız up/down vote var) |
| GraphQL | Pseudo-parser (stub) — `str_contains` tabanlı |
| Tema lisanslama / marketplace | Stub — uzunluk kontrolü + sahte katalog |
| Performans testleri / N+1 regression | Yok (denetim Faz 12, %5) |
| CI kapıları | Eksik (denetim Faz 13, %10) |
| Backup/restore provası + rollback runbook | Yok (denetim Faz 14, %0) |

---

## 3. Sprint Haritası

| # | Sprint | Kapsam | Yeni Migration | Risk |
|---|---|---|---|---|
| 0 | Teknik Borç Kapatma | Stub temizliği, performans/CI kapıları, backup-restore provası | — | Orta |
| 1 | SEO Derinleştirme + RSS/Atom | JSON-LD, OpenGraph, hreflang, feed altyapısı | — | Düşük |
| 2 | Bildirim Merkezi + Realtime | Tam sayfa merkez, e-posta digest, Mercure sağlamlaştırma | 073–074 | Düşük |
| 3 | Q&A + Anket Derinleştirme | Kategori Q&A modu, çözüm reputation, anket kuralları | 075–076 | Düşük |
| 4 | 2FA + Oturum Yönetimi | Recovery codes, rol bazlı zorunluluk, cihaz yönetimi | 077–078 | Orta |
| 5 | Gamification Genişletme | Leaderboard, seviye sistemi, rozet ilerleme çubukları | 079 | Düşük |
| 6 | Multi-tenant İzolasyon Kapanışı | Tenant kimliği, üyelik, tüm veri erişimlerinde scope ve cross-tenant IDOR kapısı | 080–084 | Yüksek |
| 7 | Emoji Reaksiyonları | Reaksiyon veri modeli, CQRS/API/UI, realtime ve kötüye kullanım koruması | 085 | Yüksek |

Uygulama sırası Bölüm 14'teki bağımlılık grafiğine göre yürütülür. Özellikle Sprint 6 tenant izolasyon kapısı Sprint 0'dan hemen sonra ve tenant-owned özelliklerden önce kapanmalıdır; hiçbir sprint bağımlı çıkış kapısı yeşil olmadan birleştirilmez.

---

## 4. Sprint 0 — Teknik Borç Kapatma

### 4.1 Amaç

Denetim belgesindeki Faz 12 (Performans), Faz 13 (CI) ve Faz 14 (Dağıtım/Rollback) eksiklerini kapatmak; production stub davranışlarını gerçek port veya explicit feature flag ile değiştirmek.

### 4.2 İş Paketleri

**A. Stub Kapatma / Feature Flag Altyapısı**

1. `config/features.php` oluştur: `graphql`, `theme_marketplace`, `theme_licensing`, `realtime`, `s3_storage` anahtarları; her biri `enabled => bool` + `driver => string` içerir.
2. `app/GraphQL/GraphQLController.php`: pseudo-parser yerine iki yoldan biri:
   - Gerçek schema/executor implementasyonu (`webonyx/graphql-php` veya özel schema registry), veya
   - `features.graphql.enabled = false` iken `410 Gone` + RFC7807 problem detayı dönme.
3. `app/View/Theme/ThemeLicensingEngine.php`: uzunluk tabanlı doğrulama kaldırılır; `LicenseVerifierInterface` port tanımlanır, `RemoteLicenseVerifier` (HTTP client port üzerinden) ve `DisabledLicenseVerifier` adapter'ları yazılır.
4. `app/View/Theme/ThemeMarketplaceClient.php`: sahte katalog/zip üretimi kaldırılır; `MarketplaceCatalogInterface` port + `RemoteMarketplaceClient` adapter; disabled iken admin UI'da "kapalı" durumu gösterilir.
5. `app/Auth/OAuth/OAuthProvider.php`: provider başarısızlığında sentetik kullanıcı dönüşü kaldırılır; typed failure (`OAuthAuthenticationFailedException`) fırlatılır.

**B. Performans Kapısı**

1. `tests/Performance/QueryCountRegressionTest.php`: dashboard, thread list, thread view, private message rotaları için sorgu sayısı üst sınırı assert edilir.
2. `tests/Performance/FixtureBenchmarkTest.php`: 10k kullanıcı / 10k konu / 100k post fixture'ı ile p95 süre ve bellek baseline üretilir; sonuçlar `docs/performance/baseline-manifest.json` dosyasına yazılır.
3. N+1 tespiti: `EntityManager` sorgu sayacı (`QueryCounterMiddleware` test modunda) ile liste rotalarında N+1 guard testi.

**C. CI Kapıları**

1. CI pipeline aşamaları: `validate` → `syntax` → `architecture` → `i18n-parity` → `comment-guard` → `phpstan` → `unit` → `sqlite-integration` → `migration-idempotency` → `route-openapi-parity` → `browser-smoke`.
2. Her migration için `up → down → re-up` idempotency testi zorunlu CI işi.
3. Route ↔ OpenAPI drift testi: `routes/api.php` + `routes/web.php` kanonik modeli ile `docs/openapi.yaml` path/method/security karşılaştırması.

**D. Backup/Restore Provası**

1. `bin/backup-verify.php`: yedek al → geçici dizine restore et → tablo sayısı ve satır checksum doğrulaması yap.
2. `docs/deployment.md` içine rollback runbook: adım adım geri dönüş, `ROLLBACK.sh` kullanımı, canary dağıtım kontrol listesi.
3. Her release için artifact hash manifest (`build/manifest-{version}.json`).

### 4.3 Testler

- `tests/Architecture/FeatureFlagArchitectureTest.php` — production config'te fake/stub adapter bulunmadığını doğrular.
- `tests/Feature/GraphQLDisabledFlagTest.php` — flag kapalıyken 410 + problem+json.
- `tests/Unit/Auth/OAuthFailureTest.php` — sentetik kullanıcı dönmediğini doğrular.
- `tests/Performance/QueryCountRegressionTest.php`
- `tests/Performance/FixtureBenchmarkTest.php`
- `tests/Integration/MigrationIdempotencyTest.php`
- `tests/Integration/BackupRestoreIntegrityTest.php`

### 4.4 Çıkış Kapısı

- Production stub/sentetik başarı: 0
- Tüm CI işleri yeşil
- Backup restore provası kanıtlı ve dokümante
- Performans baseline manifest üretilmiş

---

## 5. Sprint 1 — SEO Derinleştirme + RSS/Atom

### 5.1 Amaç

Mevcut sitemap/robots altyapısını structured data ve sosyal paylaşım meta'ları ile derinleştirmek; forumu RSS/Atom okuyucularına açmak.

### 5.2 İş Paketleri

**A. Structured Data ve Sosyal Meta**

1. `app/Seo/StructuredDataBuilder.php` (yeni): thread view için `DiscussionForumPosting` JSON-LD üretir; author, dateCreated, commentCount, acceptedAnswer (`is_solution`) alanlarını içerir.
2. `app/Seo/OpenGraphBuilder.php` (yeni): `og:title`, `og:description`, `og:type`, `og:url`, `og:image` + Twitter Card (`summary_large_image`) meta'ları üretir.
3. `resources/themes/*/layouts/head.php` içine koşullu render: yalnızca public thread/category sayfalarında.
4. Canonical URL + hreflang: en/tr/de locale varyantları için `<link rel="alternate" hreflang>` etiketleri; `config/tenancy.php` base URL'leri üzerinden.

**B. Sitemap İyileştirme**

1. `SitemapGenerator` parçalama: 50.000 URL / 50MB sınırında `sitemap-index.xml` + `sitemap-threads-{n}.xml` bölünmesi.
2. Gerçek `lastmod`: `threads.updated_at` ve `posts` son aktivite tarihinden türetilir.
3. `GenerateSitemapJob` günlük zamanlanmış çalıştırma (queue scheduler).

**C. RSS/Atom Feed (Yeni)**

1. `app/Seo/Feed/AtomFeedBuilder.php` (yeni): Atom 1.0 uyumlu XML üretici; entry başına `id`, `title`, `updated`, `author`, `content[@type=html]`, `link`.
2. `app/Application/Feed/FeedQueryService.php` (yeni): son N konu/post sorgusu; tenant + erişim (public kategori) filtreli.
3. `app/Http/Controllers/Web/FeedController.php` (yeni): thin controller; `ETag` ve `Last-Modified` header'ları, `304 Not Modified` desteği.
4. Rotalar (`routes/web.php`):
   - `GET /feed` — genel son konular
   - `GET /feed/category/{slug}` — kategori bazlı
   - `GET /feed/thread/{id}` — tek konu yanıtları
5. `head.php` içine `<link rel="alternate" type="application/atom+xml">` otomatik keşif etiketi.

### 5.3 Migration

Yok. Feed ve meta ayarları mevcut `site_seo_settings` tablosu üzerinden yönetilir.

### 5.4 i18n Anahtarları

```
feeds.title.site, feeds.title.category, feeds.title.thread,
feeds.description.site, feeds.entry.reply_by,
seo.og.site_name, seo.jsonld.accepted_answer
```
(3 dilde eş zamanlı: `lang/en/feeds.php`, `lang/tr/feeds.php`, `lang/de/feeds.php` + `seo.php`)

### 5.5 Testler

- `tests/Unit/Seo/AtomFeedBuilderTest.php` — Atom XML schema doğrulaması (well-formed, zorunlu elemanlar).
- `tests/Feature/FeedControllerTest.php` — 200/304, ETag, private kategori sızıntısı yok.
- `tests/Unit/Seo/StructuredDataBuilderTest.php` — JSON-LD zorunlu alanlar, acceptedAnswer yalnız çözüm varken.
- `tests/Feature/HreflangParityTest.php` — 3 dil varyantı karşılıklı bağlı.
- `tests/Feature/SitemapShardingTest.php` — 50k sınırında index + parça üretimi.

### 5.6 Çıkış Kapısı

- Google Rich Results test aracı doğrulamasından geçen JSON-LD
- Tüm feed rotaları 200/304 doğru yanıt
- hreflang karşılıklı parity: 0 hata
- Sitemap index + parçalama doğru

---

## 6. Sprint 2 — Bildirim Merkezi + Realtime Sağlamlaştırma

### 6.1 Amaç

Mevcut kanal mimarisini tam sayfa bildirim merkezi ve e-posta digest ile tamamlamak; Mercure realtime'ı private topic yetkilendirmesi ve heartbeat ile üretim seviyesine çıkarmak.

### 6.2 İş Paketleri

**A. Tam Sayfa Bildirim Merkezi**

1. `app/Http/Controllers/Web/NotificationCenterController.php` (yeni): `index` (sayfalı liste + filtre), `markAllRead` (POST), `markRead/{id}` (POST).
2. `app/Application/Notifications/NotificationQueryService.php` (yeni): filtre (tip, okunma durumu), sayfalama, grup anahtarına göre birleştirme.
3. `app/Application/Notifications/NotificationCommandService.php` (yeni): okundu işaretleme use-case'leri.
4. View: `resources/themes/*/pages/notifications/index.php`; dataset + SweetAlert2 sözleşmesi (`data-endpoint`, `data-method`, `data-csrf`).
5. Header popover'dan tam sayfaya bağlantı; okunmamış sayaç badge'i mevcut yapıya bağlanır.

**B. E-posta Digest**

1. `app/Queue/Jobs/SendDigestJob.php` (yeni): periyot bazlı (daily/weekly) kullanıcı bazlı özet; okunmamış bildirimler + abone olunan konu aktivitesi.
2. `app/Notifications/DigestNotification.php` (yeni): `toMail()` locale template ile HTML + düz metin gövde.
3. Sessiz saatler: kullanıcı tercihine göre gönderim penceresi (ör. 22:00–08:00 gönderim yok).
4. `notification_preferences` tablosuna `digest_frequency` (`none|daily|weekly`) ve `quiet_hours_start/end` sütunları.

**C. Realtime Sağlamlaştırma**

1. `ChannelAuthorizer` private topic wiring doğrulaması: `user.{id}.notifications` topic'i yalnız sahibine; Mercure JWT claim üretimi `MercureDriver` içinde.
2. Frontend heartbeat/reconnect: `EventSource` yeniden bağlanma backoff'u; bağlantı durumu göstergesi.
3. `features.realtime.enabled = false` iken `BroadcastChannel` sessizce no-op (mevcut DisabledBroadcastPublisher ile tutarlı).

### 6.3 Migration

- `073_add_digest_to_notification_preferences.php`: `digest_frequency VARCHAR(10) NOT NULL DEFAULT 'none'`, `quiet_hours_start TINYINT NULL`, `quiet_hours_end TINYINT NULL`.
- `074_add_group_key_to_notifications_table.php`: `group_key VARCHAR(64) NULL` + index `(user_id, group_key)`.

### 6.4 i18n Anahtarları

```
notifications.center.title, notifications.center.filter_all, notifications.center.filter_unread,
notifications.center.mark_all_read, notifications.center.empty,
notifications.digest.subject_daily, notifications.digest.subject_weekly,
notifications.preferences.digest_frequency, notifications.preferences.quiet_hours
```

### 6.5 Testler

- `tests/Feature/NotificationCenterTest.php` — filtre, sayfalama, mark-all-read, yetkisiz erişim 403.
- `tests/Unit/Notifications/DigestContentTest.php` — gruplama, periyot sınırı, sessiz saat erteleme.
- `tests/Unit/Realtime/ChannelAuthorizerTest.php` — başka kullanıcının topic'ine abonelik reddi.
- `tests/Feature/RealtimeDisabledFlagTest.php` — flag kapalıyken broadcast no-op.
- `tests/Integration/DigestJobIdempotencyTest.php` — aynı periyotta çift gönderim yok.

### 6.6 Çıkış Kapısı

- Kanal × tercih matrisi testleri yeşil
- Digest çift gönderim 0
- Private topic yetki ihlali 0
- Realtime flag davranışı testli

---

## 7. Sprint 3 — Q&A + Anket Derinleştirme

### 7.1 Amaç

Mevcut `is_solution` altyapısını kategori bazlı Q&A moduna dönüştürmek; anket sistemini süre sınırı ve oy kuralları ile tamamlamak.

### 7.2 İş Paketleri

**A. Kategori Bazlı Q&A Modu**

1. `categories.qa_mode` sütunu: aktif kategorilerde konu listesinde "Çözülmemiş" filtresi ve rozet gösterimi.
2. Çözüm kabul akışı genişletme: `AcceptSolutionHandler` sonrası OP'ye bildirim (`solution_accepted` event → NotificationSubscriber), otomatik "Çözüldü" prefix ataması (`thread_prefixes` ile entegrasyon).
3. `ReputationEngine` genişletme: `EVENT_SOLUTION_ACCEPTED` (+15 puan, config'den); BadgeEngine tetikleyicisi ("İlk Çözüm", "10 Çözüm" rozetleri).
4. Yetki matrisi: çözüm işaretleme yalnız konu sahibi (OP) veya `moderation.manage_solutions` permission'ı; çözüm kaldırma aynı matris.

**B. Anket Kuralları**

1. `polls` tablosuna `closes_at`, `hide_results_until_vote`, `allow_vote_change` sütunları.
2. `PollApiController::vote` guard'ları: süresi dolmuş anket 410; oy değiştirme kapalıysa ikinci oy 409; konu başına tek anket (unique `thread_id`).
3. Sonuç gizleme: `hide_results_until_vote = true` iken oy vermemiş kullanıcıya sonuç yerine yüzde çubuğu placeholder'ı.
4. Admin anket listesine süre/durum sütunları; süresi dolan anket otomatik kilit simgesi.

### 7.3 Migration

- `075_add_qa_mode_to_categories_table.php`: `qa_mode TINYINT(1) NOT NULL DEFAULT 0`.
- `076_extend_polls_table.php`: `closes_at DATETIME NULL`, `hide_results_until_vote TINYINT(1) NOT NULL DEFAULT 0`, `allow_vote_change TINYINT(1) NOT NULL DEFAULT 1` + unique index `polls.thread_id`.

### 7.4 i18n Anahtarları

```
qa.filter_unsolved, qa.solution_marked_notification, qa.badge.first_solution, qa.badge.ten_solutions,
polls.closed, polls.vote_change_not_allowed, polls.results_hidden, polls.ends_at
```

### 7.5 Testler

- `tests/Feature/QaModeTest.php` — kategori filtresi, prefix ataması, çözülmemiş listesi.
- `tests/Unit/Cqrs/AcceptSolutionAuthorizationTest.php` — OP/mod dışı 403; tek-çözüm invariantı (yeni çözüm eskisini kaldırır).
- `tests/Feature/PollRulesTest.php` — süre dolmuş 410, çift oy 409, oy değiştirme akışı, sonuç gizleme.
- `tests/Unit/Gamification/SolutionReputationTest.php` — puan ve rozet tetikleme.

### 7.6 Çıkış Kapısı

- Çözüm yetki matrisi testleri yeşil
- Tek-çözüm invariantı: ihlal 0
- Anket kural ihlalleri doğru HTTP kodları ile reddediliyor

---

## 8. Sprint 4 — 2FA + Oturum Yönetimi Sertleştirme

### 8.1 Amaç

Mevcut TOTP altyapısını recovery codes, rol bazlı zorunluluk ve cihaz yönetimi ile kurumsal seviyeye çıkarmak.

### 8.2 İş Paketleri

**A. Recovery Codes**

1. `app/Auth/RecoveryCodeManager.php` (yeni): 10 adet tek kullanımlık kod üretimi; veritabanında yalnız hash (`password_hash`) saklanır; kullanımda kod yakılır (consumed).
2. 2FA kurulum sihirbazı son adımında kod gösterimi (tek seferlik) + "kodları yenile" aksiyonu (eskiler geçersiz).
3. TOTP doğrulama ekranında "kurtarma kodu kullan" alternatif akışı.

**B. Rol Bazlı 2FA Zorunluluğu**

1. `config/security.php` içine `two_factor.required_roles => ['admin', 'moderator']` (role code bazlı, ID değil).
2. Login pipeline'ında gate: zorunlu rol + 2FA kurulu değilse → kurulum sihirbazına zorunlu yönlendirme; kurulu ise TOTP adımı olmadan session açılmaz.
3. Admin kullanıcı düzenleme ekranına "2FA sıfırla" aksiyonu (audit log kayıtlı, SweetAlert2 onaylı).

**C. Cihaz ve Oturum Yönetimi**

1. "Bu cihazı hatırla": imzalı device cookie (30 gün, HMAC + rotation); hatırlanan cihazda TOTP adımı atlanır.
2. `user_security_sessions` UI'ı: aktif cihaz listesi (tarayıcı/IP/son aktivite), tekil revoke, "diğer tüm oturumları kapat".
3. Parola değişiminde diğer oturumların otomatik kapatılması.
4. Yeni cihaz giriş bildirimi: bilinmeyen cihaz/IP'de bilgi e-postası (MailChannel).

### 8.3 Migration

- `077_create_two_factor_recovery_codes_table.php`: `id`, `user_id` (FK), `code_hash VARCHAR(255)`, `used_at DATETIME NULL`, `created_at`; index `(user_id, used_at)`.
- `078_extend_user_security_sessions_table.php`: `device_token_hash VARCHAR(64) NULL`, `device_name VARCHAR(120) NULL`, `last_seen_at DATETIME NULL`.

### 8.4 i18n Anahtarları

```
two_factor.recovery_codes.title, two_factor.recovery_codes.instruction, two_factor.recovery_codes.regenerate,
two_factor.use_recovery_code, two_factor.required_setup,
sessions.active_devices, sessions.revoke, sessions.revoke_all_others, sessions.new_device_notice_subject
```

### 8.5 Testler

- `tests/Unit/Auth/RecoveryCodeManagerTest.php` — tek kullanım, yakma, yenilemede eskilerin geçersizliği.
- `tests/Feature/TwoFactorRequiredRoleTest.php` — zorunlu rol matrisi, kurulum yönlendirmesi.
- `tests/Feature/DeviceCookieTest.php` — kurcalanmış cookie reddi, rotation, süre dolması.
- `tests/Feature/SessionRevocationTest.php` — tekil/toplu revoke, parola değişiminde kapanma.
- `tests/Feature/AdminTwoFactorResetTest.php` — audit log kaydı, yetki kontrolü.

### 8.6 Çıkış Kapısı

- Recovery code çift kullanım: 0
- Zorunlu rol bypass: 0
- Oturum revoke yayılımı testli
- Tüm 2FA akışları browser smoke kapsamında

---

## 9. Sprint 5 — Gamification Genişletme

### 9.1 Amaç

Mevcut reputation/badge/quest altyapısını public leaderboard, seviye sistemi ve rozet ilerleme görünürlüğü ile tamamlamak.

### 9.2 İş Paketleri

**A. Leaderboard (Yeni)**

1. `app/Application/Gamification/LeaderboardQueryService.php` (yeni): periyot bazlı sıralama (`week`, `month`, `all_time`); reputation + çözüm sayısı + rozet ağırlığı bileşik skoru (config'den ağırlıklar).
2. `app/Http/Controllers/Web/LeaderboardController.php` (yeni): `GET /leaderboard` public sayfa; periyot sekmeleri; sayfalama.
3. Cache: Redis `leaderboard:{period}` anahtarı, 5 dk TTL; `VoteReceivedEvent`, `SolutionAcceptedEvent`, `BadgeAwardedEvent` dinleyicilerinde invalidation.
4. Opt-out: kullanıcı tercihi `leaderboard_opt_out`; listeden ve sıralamadan hariç tutulur.
5. Sidebar/header navigasyonuna bağlantı; kullanıcı profilinde sıra rozeti ("Bu ay #3").

**B. Seviye Sistemi**

1. `config/gamification.php` içine `levels` dizisi: eşik reputation → seviye adı (i18n anahtarı).
2. `app/Gamification/LevelEngine.php` (yeni): reputation değişiminde seviye hesaplama; seviye atlama `LevelUpEvent` fırlatır → bildirim + profil vitrini.
3. Profil sayfasında seviye rozeti + sonraki seviyeye ilerleme çubuğu.

**C. Rozet İlerleme Çubukları**

1. `BadgeEngine` genişletme: her rozet için `progress(int $userId): array{current, target}` API'si.
2. Profil sayfasında kazanılmamış rozetlerde ilerleme çubuğu ("40/100"); kazanılmış rozetlerde kazanım tarihi.
3. Admin rozet listesinde "kazanım oranı" istatistiği.

### 9.3 Migration

- `079_add_leaderboard_opt_out_to_users_table.php`: `leaderboard_opt_out TINYINT(1) NOT NULL DEFAULT 0`.

### 9.4 i18n Anahtarları

```
leaderboard.title, leaderboard.period_week, leaderboard.period_month, leaderboard.period_all_time,
leaderboard.rank_badge, leaderboard.opt_out,
levels.level_up_notification, levels.next_level_progress,
badges.progress, badges.earned_at, badges.earn_rate
```

### 9.5 Testler

- `tests/Unit/Gamification/LeaderboardQueryServiceTest.php` — periyot doğruluğu, bileşik skor, opt-out hariç tutma.
- `tests/Feature/LeaderboardCacheTest.php` — event invalidation, TTL, opt-out sonrası listeden düşme.
- `tests/Unit/Gamification/LevelEngineTest.php` — eşik geçişi exactly-once, geriye düşüş yok.
- `tests/Unit/Gamification/BadgeProgressTest.php` — doğru current/target, sınır değerler.
- `tests/Feature/LeaderboardPageTest.php` — public erişim, sayfalama, periyot sekmeleri.

### 9.6 Çıkış Kapısı

- Leaderboard periyot hesabı doğru ve cache'li
- Level-up event'i exactly-once
- Opt-out kullanıcı hiçbir listede görünmüyor
- Rozet ilerleme API'si tüm rozet tipleri için doğru

---

## 10. Sprint 6 — Multi-tenant İzolasyon Kapanışı

### 10.1 Amaç

Mevcut slug tabanlı tenant çözümleme ile sayısal veritabanı kimliğini tek sözleşmeye indirmek; kullanıcı üyeliğini doğrulamak ve tenant-owned bütün veri yollarında varsayılan tenant'a sessiz düşüşü ortadan kaldırmak.

### 10.2 İş Paketleri

**A. Tenant Kimliği ve Üyelik**

1. `TenantContext` value object: `id`, `slug`, `status` ve çözümleme kaynağını taşır; controller ve repository katmanlarında ham `string|int` tenant kullanılmaz.
2. `TenantRepositoryInterface` ve `TenantMembershipRepositoryInterface` için Infrastructure adapterları ve composition root bindingleri yazılır.
3. Header, subdomain ve imzalı token önceliği tek policy'de tanımlanır; session/PAT/JWT principal'ın aktif üyeliği doğrulanmadan tenant seçilemez.
4. Bilinmeyen, pasif veya üyeliği olmayan tenant için varsayılan tenant'a düşmek yerine lokalize `404/403` problem response döner.

**B. Veri Sahipliği ve Sorgu Scope'u**

1. Tenant-owned tablo matrisi hazırlanır; categories, threads, posts yanında poll options/votes, subscriptions, bookmarks, messages, revisions, SEO metadata, queue/outbox, uploads ve plugin tabloları sınıflandırılır.
2. Repository portları `TenantContext` ister; global `EntityStore::find(id)` ile tenant-owned entity okunması architecture testinde engellenir.
3. Parent/child tenant tutarlılığı transaction içinde doğrulanır; başka tenant'ın post/thread/category ID'si bilinince veri okunamaz veya değiştirilemez.
4. Cache key, search index, object storage path, queue payload, outbox event, realtime topic, sitemap/feed ve backup tenant kimliğini taşır.

**C. Migration Sözleşmesi**

1. `080`–`084` expand → backfill → verify → contract akışı hem SQLite hem MariaDB üzerinde eski snapshot ile test edilir.
2. Contract adımında `tenant_id` alanları gerekli tablolarda `NOT NULL`, FK ve tenant-aware unique/index sözleşmesine geçirilir.
3. Backfill sabit rol ID'si veya kullanıcıya görünen hardcoded tenant adı kullanmaz; default tenant seed/reconcile üzerinden oluşturulur.
4. Migration checksum manifesti `080`–`085` dosyalarını kapsar ve rollback veri kaybı sınırları açıkça belgelenir.

### 10.3 Testler

- Header/subdomain/JWT/PAT/session çözümleme ve üyelik matrisi.
- Her tenant-owned repository için aynı ID/slug kullanan iki tenant contract testi.
- Cross-tenant read/write/delete, feed, sitemap, search, cache, upload ve realtime IDOR matrisi.
- Eski snapshot → expand → backfill → verify → contract ve rollback provası.
- Pasif tenant, silinmiş üyelik ve tenant değişimi sırasında session/token invalidation testi.

### 10.4 Çıkış Kapısı

- Varsayılan tenant'a sessiz fallback: 0.
- Tenant üyeliği doğrulanmadan erişim: 0.
- Tenant-owned unscoped repository sorgusu: 0.
- Cross-tenant IDOR ve cache/search/realtime sızıntısı: 0.
- SQLite ve MariaDB migration contract testleri skipsiz yeşil.

---

## 11. Sprint 7 — Emoji Reaksiyon Sistemi

### 11.1 Amaç

Bölüm 2'de gerçek boşluk olarak yer almasına rağmen önceki sprint haritasına alınmayan emoji reaksiyonlarını; veri bütünlüğü, yetkilendirme, erişilebilirlik ve realtime davranışıyla birlikte tamamlamak.

### 11.2 İş Paketleri

**A. Domain ve Veri Modeli**

1. `ReactionType` enum/value object: yalnız yönetici tarafından izin verilen sabit kodları kabul eder; istemciden gelen serbest HTML, URL veya emoji görseli saklanmaz.
2. `PostReaction` entity ve repository portu: `tenant_id`, `post_id`, `user_id`, `reaction_type`, `created_at`.
3. Kullanıcı + gönderi + reaksiyon için unique constraint; aynı isteğin tekrarında idempotent davranış.
4. Silinmiş, gizlenmiş, kilitli veya kullanıcının göremediği gönderilerde reaksiyon ekleme engeli.

**B. CQRS, API ve UI**

1. `AddPostReactionCommand`, `RemovePostReactionCommand` ve `GetPostReactionsQuery`; transaction ve outbox aynı atomik sınırda.
2. `GET /api/v1/posts/{id}/reactions`, `PUT /api/v1/posts/{id}/reactions/{type}`, `DELETE /api/v1/posts/{id}/reactions/{type}`.
3. Actor yalnız doğrulanmış principal'dan alınır; CSRF, rate limit, tenant ve kategori erişim politikaları uygulanır.
4. Thread görünümünde klavye ile kullanılabilir reaction picker; seçili durum için `aria-pressed`, sayaç için canlı fakat gürültüsüz erişilebilir metin.
5. UI aksiyonları HTML5 dataset sözleşmesine bağlanır; optimistic update hata halinde geri alınır.

**C. Realtime, Bildirim ve Moderasyon**

1. `PostReactionAdded` ve `PostReactionRemoved` eventleri outbox üzerinden yayınlanır; istemci sayaçları tam snapshot veya monoton versiyon ile günceller.
2. Reaksiyon bildirimi kullanıcı tercihlerine uyar ve aynı gönderide kısa zaman aralığında gruplanır.
3. Yönetici reaksiyon kataloğu kapatma/sıralama ayarı; kaldırılan kodlar geçmiş veriyi bozmadan salt okunur gösterilebilir.
4. Kullanıcı başına hız limiti, flood koruması, audit olayı ve metrikler.

### 11.3 Migration

- `085_create_post_reactions.php`: tenant/post/user FK'leri, unique `(tenant_id, post_id, user_id, reaction_type)`, listeleme indexi `(tenant_id, post_id, reaction_type)` ve kullanıcı temizliği indexi `(tenant_id, user_id)`.

### 11.4 Testler

- Repository contract: SQLite + MariaDB.
- Command idempotency ve eşzamanlı çift istek yarışı.
- Auth/CSRF/tenant/category IDOR matrisi.
- Rate limit ve kapalı reaction code reddi.
- Realtime sıra dışı/tekrarlı event uzlaştırması.
- Klavye, `aria-pressed`, sayaç ve reduced-motion browser testi.

### 11.5 Çıkış Kapısı

- Yetkisiz veya görünmeyen posta reaksiyon yazımı: 0.
- Aynı kullanıcı/post/code için mükerrer kayıt: 0.
- Realtime sayaç drift'i: 0.
- Tüm yeni kullanıcı metinleri en/tr/de kataloglarında eşleşir.

---

## 12. Tüm Sprintlerde Sabit Kurallar

`agents.md` KESİN KURALLAR tüm sprintlerde istisnasız geçerlidir:

1. **Yorum satırı yok**: `//`, `#`, `/* */` üretim kodunda bulunmaz; kod kendini açıklar.
2. **Hardcoded metin yok**: tüm kullanıcı/log/CLI metinleri Translator üzerinden; i18n anahtarları **en/tr/de aynı committe** eklenir.
3. **Clean Architecture**: Domain'e dış bağımlılık yok; controller'lar thin adapter; iş kuralları Command/Query service'lerinde; persistence yalnız Infrastructure'da.
4. **SweetAlert2 + dataset**: tüm bildirim/onay akışları `data-swal-*`, `data-confirm`, `data-endpoint`, `data-method`, `data-csrf` sözleşmesi ile; native `alert()`/`confirm()` yasak.
5. **Strict types**: her PHP dosyasında `declare(strict_types=1);`.
6. **Silent catch yok**: tüm hatalar domain hata tipleri + structured logging + i18n problem response ile işlenir.
7. **Tenant ve görünürlük izolasyonu**: feed, sitemap, notification, leaderboard, reaksiyon ve güvenlik oturumu sorguları tenant/policy filtresiz çalışmaz.
8. **Zaman işlemleri**: uygulama saati port üzerinden enjekte edilir; digest, anket, recovery code ve cache testleri timezone/DST ve sınır anlarını kapsar.
9. **Gözlemlenebilirlik**: yeni job ve uzak adapterlar correlation ID, structured metric ve redacted hata kaydı üretir; secret/token/license key loglanmaz.

Her sprint çıkışında zorunlu doğrulama:

```bash
php tests/runner.php
php -d memory_limit=1G vendor/bin/phpstan analyse
vendor/bin/phpunit --testsuite Architecture
npm run test:js
npm run test:e2e
```

MariaDB ve tarayıcı testleri ortam eksikliği nedeniyle skip edilmez. `memory.md` + `CHANGELOG.md` güncellemesi aynı committe yapılır.

---

## 13. Nihai Definition of Done — Güncel Durum

| Kabul Ölçütü | Durum | Kapanması İçin Gereken Kanıt |
|---|---|---|
| Production stub/sentetik davranış: 0 | Kısmi | Feature flag'lerin composition root wiring'i, enabled driver contract testleri ve lisans/marketplace hata telemetrisi |
| Tüm CI kapıları yeşil | Açık | MariaDB/Redis/Meilisearch servisleri, syntax/validate, migration, JS, Playwright ve güvenlik audit işlerinin gerçekten çalışması |
| Backup/restore + rollback provası | Açık | Tüm tablolar ve dosyalar, gerçek checksum, aynı DB motoruna restore, şifreleme/retention ve geri dönüş provası |
| Gerçek performans ve N+1 kapısı | Açık | Uygulama route/controller akışında query instrumentation ve vaat edilen 10k/10k/100k veri seti |
| JSON-LD/OpenGraph/hreflang canlı doğrulama | Açık | Builder'ların request/view akışına bağlanması ve gerçek HTML/validator kanıtı |
| RSS/Atom 200/304 ve gizlilik | Kısmi | `Last-Modified`, 404, tenant/public category filtresi, güvenli content ve conditional request matrisi |
| Bildirim merkezi | Kısmi | Auth principal, tip filtresi, group-key birleştirme, paginator ve insan okunur lokalize içerik |
| Digest exactly-once | Açık | Scheduler, kullanıcı tercih sorgusu, job-tracker atomikliği, sessiz saatte yeniden planlama ve retry |
| Realtime private topic güvenliği | Kısmi | Mercure subscriber JWT wiring, heartbeat/backoff/status ve tarayıcı entegrasyon testi |
| Q&A yetki ve tek çözüm | Kısmi | Permission tabanlı moderatörlük, çözüm kaldırma, kategori filtresi/rozet, prefix, notification ve badge tetikleri |
| Anket kuralları | Kısmi | Belgelenen alan adları/HTTP kodları, unique thread, transaction, anonim oy kimliği ve admin görünümü |
| 2FA recovery ve zorunlu rol | Açık | Tek kanonik hash'li recovery akışı, atomik consume, login wiring, required roles ve admin reset audit'i |
| Cihaz/oturum yönetimi | Kısmi | Remember-device token rotation, parola değişiminde revoke, yeni cihaz bildirimi ve zorunlu auth middleware |
| Leaderboard doğruluğu ve opt-out | Açık | Gerçek period sorguları, bileşik skor, cache/invalidation, tam hariç tutma, paginator ve profil sırası |
| Level-up exactly-once | Açık | `LevelEngine`, eşik config'i, event/idempotency, bildirim ve profil ilerleme görünümü |
| Rozet ilerleme | Açık | Badge progress portu, tüm rozet tipleri, profil ve admin kazanım oranı |
| Multi-tenant izolasyon | Açık | Sprint 6'nın kimlik, üyelik, repository scope ve cross-tenant çıkış kapıları |
| Emoji reaksiyonları | Kısmi | Veri modeli/API iskeleti var; Sprint 7'nin router, tenant, UI, outbox ve eşzamanlılık kapıları açık |
| PHPStan Seviye 8 | Doğrulandı | 910 dosya, 0 hata |
| PHP mimari testleri | Doğrulandı | 100 test, 4.567 assertion |
| Tam PHP test paketi skipsiz ve salt okunur | Kısmi | 1.201 test ve 12.888 assertion geçiyor; 5 skip var ve paket OpenAPI dosyasını değiştiriyor |

Yukarıdaki tabloda `Açık` veya `Kısmi` satır kaldığı sürece nihai Definition of Done tamamlanmış değildir.

---

## 14. Bağımlılık Grafiği

```text
Sprint 0 (zemin) ──► Sprint 6 (tenant izolasyon kapısı)
                          │
                          ├──► Sprint 1 (SEO/RSS)
                          ├──► Sprint 2 (Bildirim/Realtime) ──► Sprint 7 (reaksiyon)
                          ├──► Sprint 3 (Q&A/Anket) ──────────► Sprint 5 (solution skoru)
                          ├──► Sprint 4 (2FA/Oturum)
                          └──► Sprint 5 (Gamification)
```

Güncel plan hacmi: **13 numaralı yeni migration** (`073`–`085`), boş tarih formatlı migrationın temizliği, uygulama sonrası kapatma işleri ve bunlara ait PHP/JS/browser testleri. Sınıf, test ve i18n sayıları uygulama tasarımı netleşmeden başarı metriği sayılmaz.

---

## 15. 2026-09-03 Doğrulama Kanıtı

| Komut/Kontrol | Sonuç | Yorum |
|---|---|---|
| `php -d memory_limit=1G vendor/bin/phpstan analyse` | Başarılı | 910 dosya, 0 hata |
| `php tests/runner.php tests/Architecture` | Başarılı | 100 test, 4.567 assertion |
| `php tests/runner.php` | Kısmi | 1.201 test, 12.888 assertion, 5 skip; çalışma sırasında `docs/openapi.yaml` değişiyor |
| Reaksiyon + tenant hedefli testleri | Başarılı fakat yetersiz kapsam | 15 test, 33 assertion; gerçek router ve üyelik policy'si yok |
| Reaksiyon gerçek router smoke | Başarısız | `{id}` → `$postId` binding uyuşmazlığı nedeniyle `400 route_parameter_missing` |
| OpenAPI parity committed baseline üzerinde | Başarısız | Reaksiyon path'leri committed spec'te yok; tam paket daha önce çalışan generator testiyle çalışma ağacındaki dosyayı değiştirerek sonucu maskeliyor |
| SQLite migration lifecycle hedefli testleri | Başarılı fakat yetersiz kapsam | 5 test, 25 assertion; yeni checksum kayıtları ve MariaDB tenant contract kanıtı yok |
| MariaDB repository/upgrade sözleşmeleri | Çalışmadı | `tests.mariadb.dsn_missing` nedeniyle 4 skip |
| WebP entegrasyonu | Çalışmadı | Ortamda GD `imagewebp` desteği yok |
| `php tests/runner.php --testsuite Performance` | Başarılı fakat yetersiz kapsam | 6 test, 26 assertion; gerçek HTTP akışı ve hedef veri hacmi yok |
| `php bin/backup-verify.php` | Exit 0 fakat yetersiz kapsam | Yalnız beş tablo yedekleniyor; doğrulama checksum değil satır sayısı |
| JS/browser testleri | Çalışmadı | Yerel ortamda `npm` komutu yok; CI dosyası Node kurulumu ve bu testleri içermiyor |

---

## 16. Uygulama Sonrası Bulunan Eksikler ve Kapatma Sırası

### 16.1 Sprint 0 — Teknik Zemin

1. Feature flag dosyası var fakat GraphQL executor, lisans doğrulayıcı ve marketplace adapter seçimlerinin composition root bağları kanıtlı değil. Her `enabled=true` kombinasyonu boot/contract testi almalıdır.
2. `RemoteLicenseVerifier` hataları sessizce `false` yapıyor; structured/redacted logging ve hata türleri yok. Lisans anahtarı `licenses.json` içinde düz metin saklanıyor; şifreli veya anahtar saklamayan bir model gerekir.
3. `QueryCountRegressionTest` gerçek dashboard/thread/mesaj controllerlarını çağırmıyor; kendi yazdığı SQL'i kendi sayacıyla sayıyor. Bu test N+1 regresyonunu yakalayamaz.
4. Fixture benchmark 10k kullanıcı + 10k konu + 100k post yerine 500 konu + 2.000 post kullanıyor. Manifest ölçümden üretilmiyor; sabit değer içeriyor.
5. CI tek job içinde PHP kontrolleri çalıştırıyor; Node/Playwright, MariaDB servisleri, explicit migration lifecycle, backup provası ve artifact hash üretimi yok. `composer audit` hatası `|| true` ile kapatılıyor.
6. Backup yalnız `categories`, `users`, `threads`, `posts`, `badges` tablolarını kapsıyor; sorgu hatalarını boş tabloya çeviriyor. Restore doğrulaması hash/checksum yapmıyor ve eksik tabloyu silent catch ile atlıyor.
7. Artifact manifest gerçek dosya SHA-256 değerlerini, gerçek commit SHA'sını ve komut çıktılarının provenance bilgisini içermiyor.
8. Boş `2026_08_30_114301_new_migration.php` migration sıralamasını kirletiyor; kaldırılmalı veya numaralı gerçek migrationa dönüştürülmeli.

### 16.2 Sprint 1 — SEO ve Feed

1. `StructuredDataBuilder` ve `OpenGraphBuilder` yalnız testlerde oluşturuluyor; thread/category controller ve layout render zincirine bağlı değil.
2. Hreflang testi HTML etiketi üretimini değil yalnız route sözlük anahtarlarını karşılaştırıyor. Canonical, karşılıklı hreflang ve `x-default` gerçek response HTML'inde doğrulanmalıdır.
3. Feed sorguları tenant, kategori erişim tipi, rol görünürlüğü, silinmiş/gizlenmiş içerik ve yayın durumu filtresi uygulamıyor; private kategori sızıntısı testi yok.
4. Feed response `Last-Modified` üretmiyor ve `If-Modified-Since` işlemiyor. Bulunmayan kategori/thread boş `200` yerine `404` dönmeli.
5. Atom CDATA içeriğinde `]]>` güvenli biçimde bölünmüyor; kullanıcı içeriği feed XML yapısını bozabilir. URL'ler kanonik route üreticisinden gelmeli.
6. Sitemap gerçek route'larla uyumsuz `/category/` ve `/thread/` yolları üretiyor; public/tenant filtresi, post son aktivitesi ve 50 MB byte sınırı yok.
7. `GenerateSitemapJob` allowlistte mevcut olsa da günlük scheduler/cron dispatch bağı kanıtlı değil.

### 16.3 Sprint 2 — Bildirim ve Realtime

1. Yeni bildirim/session servisleri Application katmanından doğrudan `App\Database\Connection` kullanıyor. Repository portları Infrastructure adapterlarıyla ayrılmalıdır.
2. Bildirim merkezinde tip filtresi, `group_key` birleştirmesi ve sayfa navigasyonu yok; ham JSON payload kullanıcıya yazdırılıyor.
3. Yeni web rotaları auth middleware/principal metadata taşımıyor; controller doğrudan global session okuyor. Kimlik request principal üzerinden gelmelidir.
4. `SendDigestJob` bildirimleri/veriyi kendisi toplamıyor, kullanıcı tercihlerini okumuyor ve scheduler tarafından oluşturulmuyor. `DigestTracker` job içinde kullanılmadığı için exactly-once testi gerçek gönderimi kanıtlamıyor.
5. Sessiz saatte job başarıyla dönüp kayboluyor; kullanıcının timezone/DST bilgisine göre yeniden planlama yok. Retry, bounce, unsubscribe ve gönderim sınırı da tanımlı değil.
6. Realtime istemcide heartbeat, exponential backoff, jitter, bağlantı durum göstergesi ve teardown yok. Private Mercure topic için subscriber JWT claim üretiminin uçtan uca testi bulunmuyor.

### 16.4 Sprint 3 — Q&A ve Anket

1. Belgede `qa_mode`, kodda `is_qa_mode` kullanılıyor. Alan adı kanonikleştirilmeli; kategori liste filtresi, çözüldü/çözülmedi rozeti ve admin ayarı gerçek UI akışında eklenmeli.
2. Çözüm akışı kategori Q&A modunu kontrol etmiyor; notification subscriber, otomatik prefix, ilk/10 çözüm badge tetikleri ve çözüm kaldırma use-case'i yok.
3. Moderatör yetkisi permission kontrolünden değil command'e verilen boolean'dan geliyor; web controller bu değeri hiç üretmiyor. `moderation.manage_solutions` policy uygulanmalıdır.
4. Çözüm değiştirme sırasında eski çözümün puanı geri alınmıyor; eşzamanlı kabulde DB unique/invariant ve transaction yok.
5. Belgede `closes_at`, `hide_results_until_vote`, `allow_vote_change`; kodda `expires_at`, `results_visibility`, `allow_revote` var. Şema, entity, API, admin ve belge tek sözleşmeye indirilmelidir.
6. Planlanan `410` ve `409` yerine kod `422` ve `400` döndürüyor; OpenAPI ve testler amaçlanan sözleşmeye göre hizalanmalıdır.
7. `polls.thread_id` unique constraint eklenmemiştir. Revote işleminde yeni seçenekler tamamen doğrulanmadan eski oylar siliniyor; transaction yoksa geçersiz istek veri kaybettirebilir.
8. Anonim ankette oy `user_id=0` kaydedildiği için mevcut oy araması gerçek kullanıcı ID'siyle eşleşmez; aynı kullanıcı tekrar tekrar oy verebilir. Kimlik gizleme response seviyesinde yapılmalı, veri bütünlüğü için actor hash/ID korunmalıdır.
9. Sonuç gizleme yalnız sayıları `null` yapıyor; vaat edilen placeholder UI ve admin süre/durum görünümü yok.

### 16.5 Sprint 4 — 2FA ve Oturum

1. İki ayrı recovery code modeli vardır: eski `user_two_factor_auth.recovery_codes` akışı kodları düz metin JSON olarak saklıyor; yeni hash'li tabloyu kullanan servis login/setup controllerına bağlı değil.
2. Kurulum 10 yerine 8 kod üretiyor. Regenerate rotası/UI'ı ve TOTP doğrulama ekranında recovery alternatifi uçtan uca bağlı değil.
3. Hash'li recovery consume işlemi `SELECT` + koşulsuz `UPDATE` yaptığı için eşzamanlı iki istekte çift kullanıma açıktır. `used_at IS NULL` koşullu atomik update/transaction gerekir.
4. `two_factor.required_roles`, rol kodu policy'si, zorunlu setup/login gate'i ve admin 2FA reset + audit akışı yok.
5. Remember-device HMAC cookie, token hash/rotation, expiry ve revoke mekanizması yok. `078` migrationı vaat edilen `device_token_hash` alanını eklemiyor; `last_seen_at` zaten `072` içinde vardır.
6. Parola değişiminde diğer oturumları revoke etme ve yeni cihaz/IP e-posta bildirimi yok.
7. Oturum UI controllerı doğrudan global session okuyor; auth middleware ve request principal ile korunmalı. Device adları hardcoded İngilizce dönüyor.
8. 2FA kapatma ve recovery code yenileme hassas işlemleri yakın zamanda parola/TOTP doğrulaması istemeli; TOTP secret'ı şifreli saklanmalı ve setup/recovery response'ları `Cache-Control: no-store` kullanmalıdır.

### 16.6 Sprint 5 — Gamification

1. Leaderboard `period` parametresini kabul ediyor fakat SQL'de kullanmıyor; week/month/all-time aynı sonucu döndürüyor.
2. Bileşik skor yok; yalnız toplam reputation sıralanıyor. Çözüm sayısı, badge ağırlığı ve config doğrulaması uygulanmamış.
3. Redis cache, 5 dakika TTL ve event invalidation yok. Sayfalama yok; limit sabit 50.
4. Plan opt-out kullanıcıyı sıralamadan tamamen çıkarmayı söylerken kod kullanıcıyı anonimleştirip puanı ve sırasını göstermeye devam ediyor. Tek bir gizlilik sözleşmesi seçilip test edilmelidir.
5. Profil sıra rozeti yok. Leaderboard görünümündeki profil bağlantısı kanonik `/u/{username}` yerine `/user/{id}` üretiyor.
6. `config/gamification.php` level eşikleri, `LevelEngine`, `LevelUpEvent`, exactly-once davranışı ve profil seviye ilerlemesi yok.
7. `BadgeEngine::progress`, kazanılmamış rozet ilerlemesi ve admin kazanım oranı yok.

### 16.7 Sprint 6 — Multi-tenant İzolasyon

1. `TenantResolver` ve middleware string slug üretirken tenant tabloları ve reaksiyon repository'si sayısal ID bekliyor. Reaksiyon controller'ı string değeri `int`e çevirip `0` olduğunda sessizce tenant `1`e düşürüyor.
2. `TenantRepositoryInterface` ve `TenantMembershipRepositoryInterface` için somut adapter veya provider bindingi yok; üyelik hiçbir requestte doğrulanmıyor.
3. API pipeline tenant middleware kullanıyor fakat session/PAT isteklerinde kullanıcı kontrollü `X-Tenant-ID` header'ı üyelik kontrolü olmadan kabul ediliyor. Web pipeline tenant context kurmadığı için thread görünümü varsayılan tenantı kullanıyor.
4. `082` yalnız on tabloya nullable `tenant_id` ekliyor; `084` NOT NULL/FK/composite tenant bütünlüğü uygulamıyor. Poll option, vote, bookmark, subscription, message, revision, SEO ve plugin sahiplik matrisi eksik.
5. Domain entity ve persistence metadata büyük ölçüde yeni tenant kolonlarını bilmiyor; mevcut repository/controller sorguları tenant filtresi kullanmıyor. `TenantIsolationTest` yalnız reaction repository'sindeki iki sorguyu sınamaktadır.
6. Default tenant backfill'i kullanıcıya görünen `Default Community` metnini ve `role_id=1` varsayımını migration içine gömüyor. Bu, i18n ve ID'den bağımsız RBAC kurallarıyla çelişiyor.
7. `080`–`085` migrationları checksum manifestinde yok. MariaDB eski snapshot, FK/orphan, rollback ve tenant-aware unique constraint kanıtları eklenmelidir.
8. `config/tenancy.php` içindeki domain mapping resolver tarafından kullanılmıyor; keyfi üç parçalı subdomain tenant kabul ediliyor. `TENANCY_ENABLED` değeri `filter_var` yerine doğrudan bool cast edildiği için string `false` açık sayılabilir.

### 16.8 Sprint 7 — Emoji Reaksiyonları

1. Enum, repository, command/query sınıfları, API controller, route ve `085` migrationı eklenmiş; ancak route `{id}` parametresini controller `$postId` olarak beklediği için gerçek router smoke `400` dönüyor.
2. Controller command/query bus kullanmak yerine handlerları `new` ile oluşturuyor. Query handler hiç bağlanmıyor; `PostReactionAdded/Removed` eventleri publish edilmiyor ve outbox atomikliği yok.
3. Post yalnız global ID ile bulunuyor; postun tenantı, kategori görünürlüğü, silinmiş/gizli/kilitli durumu ve kullanıcının tenant üyeliği doğrulanmıyor. Public summary endpoint'i post varlığını bile doğrulamıyor. Header spoofing ile cross-tenant okuma/yazma riski vardır.
4. `addIfAbsent` önce SELECT sonra INSERT yapıyor; eşzamanlı istek unique violation üretebilir. Driver uyumlu upsert veya unique-exception uzlaştırması ve yarış testi gerekir.
5. Migration FK tanımlamıyor. Tenant/post/user ilişkileri ve parent post ile aynı tenant invariantı veritabanında korunmuyor.
6. Thread controller reaction özetini view'e iletiyor fakat tema şablonunda reaction picker/sayaç renderı ve frontend davranışı yok. `aria-pressed`, dataset, optimistic rollback ve klavye testi uygulanmamış.
7. Realtime doğrudan handlerdan yayınlanıyor; tekrar/sıra dışı event uzlaştırması, snapshot/version, notification grouping, rate limit, audit ve moderation kataloğu yok.
8. Committed OpenAPI dosyası yeni reaction route'larını içermiyor; generator bunları çalışma ağacına sonradan yazıyor. Üretilen DELETE response sözleşmesi de controller'ın `204` yanıtıyla uyuşmuyor.

### 16.9 Yatay Kalite ve Güvenlik Kapanışı

1. Mimari test Domain dış bağımlılıklarını kontrol ediyor fakat Application → Database bağımlılığını yakalamıyor. Feed, notification, session ve leaderboard servisleri için yeni boundary testi eklenmeli.
2. Hardcoded/comment guard `bin/` dizinini taramıyor. Backup/restore scriptlerindeki kullanıcı/CLI metinleri ve docblock bu yüzden yeşil teste rağmen `agents.md` kuralını ihlal ediyor.
3. Yeni uzak HTTP adapterları için yalnız HTTPS allowlist, DNS rebinding/SSRF koruması, response boyut sınırı, retry/circuit breaker ve secret redaction testleri gerekir.
4. Tüm yeni mutasyonlarda tenant/IDOR, CSRF, authorization, rate limit, idempotency ve audit matrisleri ortak kabul kapısı olmalıdır.
5. Playwright senaryolarındaki koşullu kontroller kritik element yokken testi başarısız kılmalı; forum sunucusu, fixture ve base URL CI içinde deterministik kurulmalıdır.
6. `routes/web.php` içindeki herkese açık `/test-500` debug rotası ve hardcoded exception metni production kayıt zincirinden kaldırılmalı veya yalnız test ortamında composition root tarafından eklenmelidir.
7. OpenAPI üreten entegrasyon testi gerçek `docs/openapi.yaml` dosyasını değiştirmemeli; geçici hedef kullanmalı ve parity testi generator testinden önce/sonra aynı sonucu vermelidir. CI test sonunda dirty-worktree kapısı çalıştırmalıdır.
8. `ApiAuthMiddleware::principalExists()` kullanıcı ID `1` için repository/policy doğrulamasını atlıyor. Sabit ID bypass kaldırılmalı ve tüm principal tipleri tenant üyeliğiyle birlikte doğrulanmalıdır.

---

## 17. Son Güncelleme

- **Tarih**: 2026-09-03
- **Durum**: Yol haritası yeni tenant ve reaksiyon uygulaması sonrasında yeniden denetlendi. PHPStan Seviye 8 ve PHP mimari testleri yeşildir; tam PHP paketi 1.201 test / 12.888 assertion ile geçmekte ancak 5 test atlanmakta ve OpenAPI dosyasını çalışma sırasında değiştirmektedir. Sprint 0–5 kısmi, Sprint 6 açık, Sprint 7 kısmi durumdadır. Bölüm 13 ve 16 kapanmadan tamamlanmış veya production-ready sayılmaz.
