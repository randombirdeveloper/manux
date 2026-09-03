> Son güncelleme: 2026-09-01

# Sabit Sözleşmeler, Ayar Anahtarları ve Alan Sözlüğü

## Sistem ayarı anahtarları

`SettingsSchemaManager` veya plugin ayar ekranlarında literal olarak kullanılan anahtarlar:

| Alan | Anahtarlar |
|---|---|
| Site/genel | `site_name`, `site_description`, `site_keywords`, `site_author`, `site_url`, `themes_dir`, `admin_route_prefix`, `demo_mode` |
| Varsayılan roller | `default_guest_role_id`, `default_member_role_id`, `default_banned_role_id` |
| İletişim | `contact_email`, `contact_phone`, `contact_address`, `contact_hours` |
| Özel 404 | `custom_404_title`, `custom_404_content` |
| Sosyal | `social_links_data`, `social_github`, `social_twitter`, `social_linkedin` |
| Anti-spam | `antispam_abuse_detection_enabled`, `antispam_abuse_threshold`, `antispam_captcha_driver`, `antispam_rate_limit_enabled`, `antispam_rate_limit_max`, `antispam_recaptcha_site_key`, `antispam_recaptcha_secret_key` |
| Attachment | `attachment_allowed_exts`, `attachment_max_per_post`, `attachment_max_size_mb` |
| Backup | `backup_auto_schedule`, `backup_auto_include_uploads`, `backup_retention_days`, `backup_last_auto_run_at` |
| Block | `block_hide_profile`, `block_hide_replies`, `block_prevent_dms` |
| Conceal | `conceal_default_min_score` |
| Draft | `draft_autosave_interval_sec`, `draft_storage_driver` |
| Maintenance | `maintenance_mode`, `maintenance_message`, `maintenance_allowed_ips` |
| MyAnimeList | `mal_client_id`, `mal_client_secret`, `mal_show_sidebar`, `mal_show_tabs`, `mal_sync_hours` |
| OAuth | `oauth_{provider}_enabled`, `oauth_{provider}_client_id`, `oauth_{provider}_client_secret` |
| SPA | `spa_navigation_enabled`, `spa_navigation_engine` |
| 2FA | `two_factor_required` |

Yeni settings key eklenirken schema/default, admin form, persistence, tüm locale katalogları ve ilgili test birlikte güncellenmelidir.

## Rota permission sözlüğü

295 rota içinde kullanılan 35 permission slug:

```text
category.create     category.delete      category.edit        category.view
language.edit       language.view
member.create       member.delete        member.edit          member.view
moderation.act      moderation.view
plugin.manage       plugin.view
pm.view_all
role.create         role.delete          role.edit            role.view
settings.edit       settings.view
system.admin_access system.backups       system.logs          system.settings
theme.customize     theme.install        theme.view
thread.create       thread.delete_any    thread.edit_any      thread.lock
thread.pin          thread.view
```

Permission ekleme akışı: seed/Permission entity → role mapping → route registry metadata → admin navigation/form → principal authorization → en/tr/de `permissions.php` → architecture/RBAC testleri.

## Hook ve filtre adları

| Hook/filter | Kullanım |
|---|---|
| `broadcast.before_publish` | Realtime payload yayın öncesi uzatma |
| `category_form_seo` | Kategori formuna SEO alanı ekleme |
| `thread_form_seo` | Konu formuna SEO alanı ekleme |
| `thread_head_seo` | Konu sayfası head SEO çıktısı |
| `site_head_meta` | Site genel meta çıktısı |
| `footer_social`, `theme_footer_social` | Footer sosyal bağlantı uzatmaları |
| `header_banner` | Header duyuru/banner alanı |
| `post.content.filter` | Post içeriği render öncesi filtre |
| `ui.<ad>`, `ui.filter.<ad>` | Dinamik UI action/filter namespace'i |

## Domain enum değerleri

| Enum | Değerler |
|---|---|
| `UserStatus` | `PENDING=0`, `ACTIVE=1`, `SUSPENDED=2`, `BANNED=3` |
| `RoleBadgePreset` | `brand_indigo`, `emerald_vip`, `golden_champion`, `cyberpunk_neon`, `crimson_royal`, `dark_steel`, `sunset_orange` |
| `SocialPlatform` | instagram, facebook, x, twitter, threads, discord, youtube, tiktok, github, linkedin, twitch, telegram, reddit, pinterest, snapchat, whatsapp, steam, spotify, medium, patreon, dribbble, behance, kick, mastodon, bluesky, gitlab, bitbucket, stackoverflow, vimeo, soundcloud, website |
| `ThreadPrefixIcon` | none, tag, star, fire, bolt, check, exclamation, question, info, bug, shield, lock, pin, heart, thumbs-up, bell, bookmark, crown, gem, trophy, rocket, lightbulb, eye, flag, code, terminal, gear, wrench, headphones, camera, link, sparkles (Font Awesome class değerleri) |

Enum DB/UI/JSON contract'tır; değer değiştirmek migration veya backward-compatibility planı gerektirebilir.

## Exception sözlüğü

| Exception | Katman/anlam |
|---|---|
| `AppException` | Uygulama exception tabanı |
| `HttpException` | HTTP status/header taşıyan uygulama hatası |
| `UnauthorizedException` | Kimlik doğrulama yok/geçersiz |
| `ForbiddenException` | Kimlik var fakat işlem yasak |
| `NotFoundException` | Kaynak bulunamadı |
| `ValidationException` | Alan bazlı doğrulama hataları |
| `RateLimitExceededException` | Throttle limiti |
| `RouteBindingException` | Route parametresi tipe/kaynağa bağlanamadı |
| `PersistenceException` | DB/ORM kalıcılık hatası |
| `OAuthAuthenticationException` | OAuth provider/callback hatası |
| `SecurityConfigurationException` | Eksik/geçersiz güvenlik ayarı |
| `SeedConfigurationException` | Seed önkoşulu eksik |
| `ExceptionHandler`, `GlobalErrorHandler` | Exception değildir; web/API hata render/registration koordinatörüdür |

## Dil katalog sözleşmesi

Her locale (`en`, `tr`, `de`) aynı 29 namespace dosyasını taşır:

`admin`, `api`, `audit`, `auth`, `builder`, `cache`, `cli`, `command_palette`, `components`, `console`, `editor`, `errors`, `hooks`, `mail`, `messages`, `notifications`, `openapi`, `permissions`, `plugins`, `push`, `queue`, `rate_limit`, `routes`, `search_engine`, `seed`, `theme`, `threads`, `two_factor`, `validation`.

`TranslationCatalogParityTest`, `TranslationPlaceholderParityTest` ve `TranslationUsageExistsTest` anahtar, placeholder ve kullanım bütünlüğünü korur.

## Temel alan terimleri

| Terim | Projedeki anlamı |
|---|---|
| Thread | Kategori içindeki ana forum konusu; ilk içerik hem Thread.content hem CQRS akışında ilk Post ile temsil edilebilir. |
| Post | Thread altındaki cevap/ileti. |
| Prefix | Konuya görsel etiket ve opsiyonel auto-lock/auto-pin davranışı ekler. |
| Outbox | DB'ye yazılan, daha sonra güvenilir biçimde dağıtılacak event kaydı. |
| Principal | Session/JWT/PAT doğrulaması sonrası yetkilendirme öznesi. |
| Ability/scope | Personal access token'ın izin kapsamı. |
| Tenant | Header veya domain ile çözülen mantıksal müşteri/alan bağlamı. |
| Layout | Page builder'ın section/row/column/widget JSON yapısı. |
| Slot/hook | Tema ve plugin'in çekirdek dosyayı değiştirmeden çıktı eklediği uzatma noktası. |
