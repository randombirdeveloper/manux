> Son güncelleme: 2026-09-01

# Eklentiler ve Entegrasyonlar

## Platform servisleri

| Entegrasyon | Amaç | Konfigürasyon / kritik noktalar |
|---|---|---|
| MariaDB | Üretim veritabanı. | `config/database.php`, `docker-compose.yml`; `Connection`, `EntityManager`, migration'lar |
| SQLite/Memory PDO | İzole test ve yerel fallback. | `phpunit.xml`, `MemoryPdo*`; çalışma ağacında `storage/database.sqlite` silinmiş görünüyor |
| Redis | Varsayılan cache ve queue sürücüsü. | `config/cache.php`, `config/queue.php`, `RedisCacheDriver`, `RedisQueueDriver` |
| Meilisearch | Arama indeksleme/sorgu. | `config/search.php`, `MeilisearchDriver`, `SearchManager`; SQL fallback opsiyonel |
| Mercure | Realtime yayın/presence. | `config/broadcasting.php`, `Realtime/MercureDriver.php`, `BroadcastManager` |
| S3/MinIO | Yükleme ve medya depolama. | `config/filesystems.php`, `Storage/S3CompatibleDriver.php`, `ImageProcessor` |
| SMTP/Mailpit | E-posta bildirim/test. | `config/mail.php`, `Notifications/Drivers/SmtpMailer.php`, `MailServiceProvider` |
| OAuth | Google, GitHub, Discord, Facebook ile giriş/hesap bağlama. | `Auth/OAuth`, `Infrastructure/OAuth`, `Plugins/OAuthPlugins`, `OAUTH_ENABLED`; admin ayarları DB'de |
| Webhook | Olayları dış endpoint'lere imzalı/asenkron teslim eder. | `Webhooks/*`, `WebhookPlugin`, `DeliverWebhookJob`, `config/queue.php` |
| Web Push | Tarayıcı bildirimleri. | `WebPushPlugin`, `DefaultWebPushManager`, Notification dispatcher |
| MyAnimeList | Kullanıcı profilindeki MAL verisi. | `MyAnimeListPlugin/Services/MalApiClient.php`; eklenti ayarı/HTTP adapter |
| Discord/Telegram | Bot/kanal bildirimleri. | `DiscordTelegramNotifierPlugin`, `DefaultChatbotNotifier` |
| Forum Overview | Ana sayfa etkinlik ve istatistik özeti, Page Builder bileşeni, sekmeli/kolonlu görünüm. | `ForumOverviewPlugin` (`forum_overview`), `OverviewDataService`, `forum_overview_settings`, `layout.home.lead` slotu |

## Eklenti altyapısı

- Kayıt ve yaşam döngüsü: `app/Plugins/PluginManager.php`, `PluginInterface.php`; aktiflik DB/manager üzerinden denetlenir.
- Rota kayıtları eklentinin aktif olmasına bağlıdır; web/API ana loop'ları `routes/web.php` ve `routes/api.php` içinde `plugin` alanını kontrol eder.
- Tema entegrasyonu: `ThemeHookEngine`, `SlotRegistry` ve helper'lar; eklenti migration'ları manager tarafından çalıştırılabilir.
- Dış örnek: `plugins/SampleAnnouncement/AnnouncementPlugin.php` Composer `Plugins\\` namespace'i altındadır; uygulama içi eklentiler `App\\Plugins\\` altında bulunur.
