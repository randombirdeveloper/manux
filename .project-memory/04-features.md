> Son güncelleme: 2026-09-02

# İşlevsel Özellikler

| Özellik | Gerçekleyen ana alanlar |
|---|---|
| Forum, kategori, konu ve cevap yönetimi | `Domain/Entities/{Category,Thread,Post}.php`, web/API controller'ları, `Cqrs/Commands`, `themes/default/{categories,threads}` |
| Üyelik, oturum, roller ve izinler | `Auth/`, `Security/`, `Domain/{User,Role,Permission}`, `Http/Middlewares/*Auth*`, admin member/role ekranları |
| REST/GraphQL ve sürümlü API | `routes/route_registry.php`, `Http/Controllers/Api`, `GraphQL/`, `docs/openapi.yaml` |
| Çok dil ve lokalize URL | `I18n/Translator.php`, `lang/{en,tr,de}`, `LocaleMiddleware`, helper `route()` |
| Yönetim paneli ve Clean Architecture | `Http/Controllers/Admin`, `Application/Admin/`, `Http/Responders/AdminResponder.php`, `themes/default/admin`, SOLID `TableBuilder`, SOLID `FormBuilder` |
| Moderasyon, rapor, uyarı ve anti-spam | `Moderation/`, `Security/HoneypotProtection.php`, `Plugins/{WarningSystemPlugin,AntiSpamPlugin,HoneypotAuthPlugin}` |
| Bildirimler ve mesajlaşma | `Notifications/`, `Plugins/{DirectMessagePlugin,MentionPlugin,NewsletterPlugin}`, Conversation/Notification entity ve CQRS'leri |
| Anket, etiket, oy, yer imi, abonelik, rozet/reputation | İlgili Domain entity'leri, `Cqrs/Commands/{Badge,Bookmark,Tag,Subscription,Vote}`, `Gamification/`, eklentiler |
| Medya ve ek dosyaları | `Storage/`, `Infrastructure/Services/DefaultMediaManager.php`, `AttachmentPlugin`, `UploadApiController` |
| Arama ve benzer konu | `Search/`, `DefaultInstantSearchProvider`, `SimilarTopicDetectorPlugin`, Spotlight API |
| Tema, bileşen, sayfa builder ve SPA | `View/`, `PageBuilderPlugin`, `SpaNavigationPlugin`, `themes/`, `resources/assets` |
| SEO, sitemap ve özel sayfalar | `Seo/`, `SiteSeoPlugin`, `ThreadSeoPlugin`, `PageBuilderPlugin`, `public/sitemap.xml` |
| Webhook, outbox, kuyruk ve audit | `Webhooks/`, `WebhookPlugin`, `Cqrs/Outbox`, `Queue/`, `Security/AuditLogger.php` |
| Realtime, web push, health/metrics | `Realtime/`, `WebPushPlugin`, `HealthController`, `MetricsController`, `HealthCheckController` |
| Çok kiracılı çalışma ve dayanıklılık | `Tenancy/`, `TenantContextMiddleware`, `Resilience/{CircuitBreaker,Redlock}` |

## Eklenti özellikleri

Eklenti kökleri: AI moderasyon, duyuru, anti-spam/captcha, attachment, badge, DM, Discord/Telegram bildirim, honeypot, mail test, mention, MyAnimeList profil, newsletter, dört OAuth sağlayıcısı, custom page/page-builder, poll, profil dekorasyonu, canlı akış, reputation conceal, rich editor, benzer konu, site/thread SEO, sosyal medya, SPA navigation, spotlight, topic draft, 2FA, user block, warning system, webhook ve web-push.

## Kalite ve Güvenlik Durumu (2026-09-02)

- **PHP Lint**: 742 PHP dosyasının tamamı 0 hata ile doğrulandı.
- **PHPStan Seviye 8**: `php -d memory_limit=1G vendor/bin/phpstan analyse --level=8` sıfır hata (`[OK] No errors`).
- **PHPUnit Test Paketleri**: 937 test, 7.524 assertion %100 başarılı.
- **Mimari Guardrail'ler**: 58 mimari test %100 yeşil (NoHardcodedPresentationTextTest, NoFirstPartyCommentsTest, AdminCsrfFormContractTest, AdminDomXssProtectionTest, CspSecurityHeaderTest, AdminControllerBoundaryTest).
- **CSP & DOM-XSS**: Strict CSP başlıkları (`script-src` & `style-src` unsafe-inline/eval yok), `CspStyleRegistry` ve güvenli DOM manipülasyonu sağlandı.
- **Asset Pipeline & Modüler JS/CSS**: Manifest integrity (SHA-384), modüler JS ve düz `#E0233F` primary tasarım token sistemi devrede.
