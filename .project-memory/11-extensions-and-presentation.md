> Son güncelleme: 2026-09-01

# Eklenti, Tema ve Sunum Ayrıntıları

## Eklenti kök sınıfları

Her kök sınıf `PluginInterface` sözleşmesiyle `PluginManager`a kaydolur. Rota/hook/migration etkileri plugin aktifliği tarafından denetlenir. Yardımcı controller/service/entity/component dosyalarının kesin konumları 13-code-index.md içindedir.

| Plugin dosyası | Sınıf | Public metodlar |
|---|---|---|
| `plugins/SampleAnnouncement/AnnouncementPlugin.php` | `AnnouncementPlugin` | `getName();register(Container $container);boot(Container $container);getMigrations()` |
| AiModeratorPlugin/AiModeratorPlugin.php | AiModeratorPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| AnnouncementPlugin/AnnouncementPlugin.php | AnnouncementPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| AntiSpamPlugin/AntiSpamPlugin.php | AntiSpamPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| AttachmentPlugin/AttachmentPlugin.php | AttachmentPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| BadgePlugin/BadgePlugin.php | BadgePlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| DirectMessagePlugin/DirectMessagePlugin.php | DirectMessagePlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| DiscordTelegramNotifierPlugin/DiscordTelegramNotifierPlugin.php | DiscordTelegramNotifierPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| ForumOverviewPlugin/ForumOverviewPlugin.php | ForumOverviewPlugin | getName();getSlug();getVersion();getAuthor();getDescription();getSettingsRouteName();register(Container $container);boot(Container $container);attach(?Container $container = null);detach();isAttached();registerRoutes(Router $router);getMigrations() |
| HoneypotAuthPlugin/HoneypotAuthPlugin.php | HoneypotAuthPlugin | __construct(string $routePath = '/honeypot-login');getName();getSlug();getVersion();getAuthor();getDescription();getRoutePath();setRoutePath(string $routePath);register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| MailTesterPlugin/MailTesterPlugin.php | MailTesterPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| MentionPlugin/MentionPlugin.php | MentionPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| MyAnimeListPlugin/MyAnimeListPlugin.php | MyAnimeListPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| NewsletterPlugin/NewsletterPlugin.php | NewsletterPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| OAuthPlugins/DiscordAuthPlugin.php | DiscordAuthPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| OAuthPlugins/FacebookAuthPlugin.php | FacebookAuthPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| OAuthPlugins/GithubAuthPlugin.php | GithubAuthPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| OAuthPlugins/GoogleAuthPlugin.php | GoogleAuthPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| PageBuilderPlugin/PageBuilderPlugin.php | PageBuilderPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| PollPlugin/PollPlugin.php | PollPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| ProfileDecorationPlugin/ProfileDecorationPlugin.php | ProfileDecorationPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| RealtimeLiveStreamPlugin/RealtimeLiveStreamPlugin.php | RealtimeLiveStreamPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| ReputationContentConcealPlugin/ReputationContentConcealPlugin.php | ReputationContentConcealPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| RichEditorPlugin/RichEditorPlugin.php | RichEditorPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| SimilarTopicDetectorPlugin/SimilarTopicDetectorPlugin.php | SimilarTopicDetectorPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| SiteSeoPlugin/SiteSeoPlugin.php | SiteSeoPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| SocialMediaPlugin/SocialMediaPlugin.php | SocialMediaPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();render(string $variant = 'footer');getMigrations() |
| SpaNavigationPlugin/SpaNavigationPlugin.php | SpaNavigationPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| SpotlightPlugin/SpotlightPlugin.php | SpotlightPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| ThreadSeoPlugin/ThreadSeoPlugin.php | ThreadSeoPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);detach();isAttached();getMigrations() |
| TopicDraftPlugin/TopicDraftPlugin.php | TopicDraftPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| TwoFactorAuthPlugin/TwoFactorAuthPlugin.php | TwoFactorAuthPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| UserBlockPlugin/UserBlockPlugin.php | UserBlockPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| WarningSystemPlugin/WarningSystemPlugin.php | WarningSystemPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| WebPushPlugin/WebPushPlugin.php | WebPushPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |
| WebhookPlugin/WebhookPlugin.php | WebhookPlugin | getName();getSlug();getVersion();getAuthor();getDescription();register(Container $container);boot(Container $container);registerRoutes(Router $router);detach();isAttached();getMigrations() |

## Tema ve frontend dosya envanteri

`themes/default` aktif tema şablonlarını, `themes/light` preset manifestini içerir. PHP dosyaları `TemplateEngine` tarafından render edilir; aynı isimli admin controller/route ile eşleşir. Asset derleme girdileri `resources/assets/`, Tailwind ayarı `tailwind.config.js`, üretilmiş manifest `public/assets/manifest.json`dır.

### default/admin

- default/admin/announcements/index.php
- default/admin/antispam/index.php
- default/admin/attachments/settings.php
- default/admin/audit/index.php
- default/admin/audit/view.php
- default/admin/avatar_frames/edit.php
- default/admin/avatar_frames/index.php
- default/admin/backups/add.php
- default/admin/backups/index.php
- default/admin/badges/add.php
- default/admin/badges/edit.php
- default/admin/badges/index.php
- default/admin/blocks/settings.php
- default/admin/bot-notifications/index.php
- default/admin/builder/add.php
- default/admin/builder/edit.php
- default/admin/builder/index.php
- default/admin/categories/add.php
- default/admin/categories/edit.php
- default/admin/categories/index.php
- default/admin/conceal/settings.php
- default/admin/contact/index.php
- default/admin/custom_pages/add.php
- default/admin/custom_pages/edit.php
- default/admin/custom_pages/index.php
- default/admin/dashboard/index.php
- default/admin/dashboard/partials/recent_members.php
- default/admin/dashboard/partials/recent_threads.php
- default/admin/dashboard/partials/stat_cards.php
- default/admin/dashboard/partials/system_health.php
- default/admin/drafts/settings.php
- default/admin/errors/404.php
- default/admin/honeypot/index.php
- default/admin/languages/add.php
- default/admin/languages/edit.php
- default/admin/languages/index.php
- default/admin/login/already_logged_in.php
- default/admin/login/honeypot.php
- default/admin/login/index.php
- default/admin/logs/index.php
- default/admin/mail-test/index.php
- default/admin/maintenance/index.php
- default/admin/mal/index.php
- default/admin/media/index.php
- default/admin/members/add.php
- default/admin/members/edit.php
- default/admin/members/index.php
- default/admin/moderation/edit.php
- default/admin/moderation/index.php
- default/admin/newsletter/index.php
- default/admin/notification-templates/add.php
- default/admin/notification-templates/edit.php
- default/admin/notification-templates/index.php
- default/admin/oauth/settings.php
- default/admin/outbox/index.php
- default/admin/partials/footer.php
- default/admin/partials/head.php
- default/admin/partials/header.php
- default/admin/partials/mybb-header.php
- default/admin/partials/scripts.php
- default/admin/partials/sidebar.php
- default/admin/partials/theme-customizer.php
- default/admin/plugins/add.php
- default/admin/plugins/edit.php
- default/admin/plugins/index.php
- default/admin/plugins/site_seo.php
- default/admin/polls/add.php
- default/admin/polls/edit.php
- default/admin/polls/index.php
- default/admin/post-revisions/index.php
- default/admin/post-revisions/view.php
- default/admin/prefixes/add.php
- default/admin/prefixes/edit.php
- default/admin/prefixes/index.php
- default/admin/private-messages/index.php
- default/admin/private-messages/view.php
- default/admin/queue/index.php
- default/admin/roles/add.php
- default/admin/roles/edit.php
- default/admin/roles/index.php
- default/admin/roles/partials/badge_designer.php
- default/admin/search/index.php
- default/admin/security-center/index.php
- default/admin/settings/index.php
- default/admin/social/add.php
- default/admin/social/edit.php
- default/admin/social/index.php
- default/admin/spa/index.php
- default/admin/system/index.php
- default/admin/tags/add.php
- default/admin/tags/edit.php
- default/admin/tags/index.php
- default/admin/themes/add.php
- default/admin/themes/edit.php
- default/admin/themes/index.php
- default/admin/tokens/index.php
- default/admin/topics/add.php
- default/admin/topics/edit.php
- default/admin/topics/index.php
- default/admin/ui-showcase/index.php
- default/admin/warnings/edit_reason.php
- default/admin/warnings/index.php
- default/admin/webhook-deliveries/index.php
- default/admin/webhooks/add.php
- default/admin/webhooks/edit.php
- default/admin/webhooks/index.php
### default/assets

- default/assets/css/animations.css
- default/assets/css/base.css
- default/assets/css/components.css
- default/assets/css/layout.css
- default/assets/css/style.css
- default/assets/css/tokens.css
- default/assets/css/ui-framework.css
- default/assets/css/utilities.css
- default/assets/js/builder/component-catalog.js
- default/assets/js/builder/drag-drop.js
- default/assets/js/builder/page-builder.js
- default/assets/js/builder/settings-panel.js
- default/assets/js/core/api-client.js
- default/assets/js/core/app.js
- default/assets/js/core/event-bus.js
- default/assets/js/editor/custom-wysiwyg.js
### default/auth

- default/auth/2fa_setup.php
- default/auth/login.php
- default/auth/register.php
### default/categories

- default/categories/show.php
### default/errors

- default/errors/404.php
- default/errors/500.php
### default/layouts

- default/layouts/admin.php
- default/layouts/main.php
### default/pages

- default/pages/show.php
### default/theme.json

- default/theme.json
### default/threads

- default/threads/create.php
- default/threads/edit.php
- default/threads/index.php
- default/threads/show.php
### default/user

- default/user/profile.php
### default/vite.config.js

- default/vite.config.js
### light/theme.json

- light/theme.json

## Sunum uzatma noktaları

| Mekanizma | Konum | Kullanım |
|---|---|---|
| Component registry | `app/View/Components/ComponentRegistry.php` | İsim → component class eşlemesi |
| Slot registry | `app/View/SlotRegistry.php` ve `register_slot()` | Öncelikli component/callback yerleştirme |
| Theme hook engine | `app/View/Theme/ThemeHookEngine.php` ve `render_plugin_hook()` | Eklenti/tema hook çıktısı |
| Shortcode engine | `app/View/ShortcodeEngine.php` | Metin içerikte shortcode çözümü |
| Page builder | `app/View/PageBuilder/*`, `PageBuilderPlugin` | Şablonlu özel sayfa ve layout revision |
| Editor formatter | `app/View/Editor/*`, `RichEditorPlugin` | Markdown/rich text biçimleme |
