# 12. Çoklu Dil (i18n) Sözlük Envanteri (`lang/`, Modül ve Eklenti Dil Dosyaları ve Görevleri)


### Kök Çeviri Sözlükleri (`lang/{en,tr,de}/`)
- **`lang/de/admin.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `admin` çeviri alanı (`admin.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'admin')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/adult_content.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `adult_content` çeviri alanı (`adult_content.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'adult_content')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/advanced_polls.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/de/ai_moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `ai_moderation` çeviri alanı (`ai_moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'ai_moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/api.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `api` çeviri alanı (`api.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'api')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/audit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `audit` çeviri alanı (`audit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'audit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/auth.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `auth` çeviri alanı (`auth.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'auth')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/builder.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `builder` çeviri alanı (`builder.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'builder')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/cache.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `cache` çeviri alanı (`cache.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'cache')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/cli.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `cli` çeviri alanı (`cli.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'cli')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/command_palette.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `command_palette` çeviri alanı (`command_palette.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'command_palette')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/communities.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/de/community_taxonomy.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `community_taxonomy` çeviri alanındaki (`community_taxonomy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/de/components.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `components` çeviri alanı (`components.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'components')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/console.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `console` çeviri alanı (`console.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'console')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/debug.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `debug` çeviri alanı (`debug.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'debug')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/editor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `editor` çeviri alanı (`editor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'editor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/errors.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `errors` çeviri alanı (`errors.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'errors')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/feature_flags.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `feature_flags` çeviri alanı (`feature_flags.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'feature_flags')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/feeds.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `feeds` çeviri alanı (`feeds.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'feeds')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/gamification.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `gamification` çeviri alanı (`gamification.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'gamification')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/hooks.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `hooks` çeviri alanı (`hooks.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'hooks')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/knowledge.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `knowledge` çeviri alanı (`knowledge.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'knowledge')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/lore.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/de/mail.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `mail` çeviri alanı (`mail.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'mail')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/mail_templates.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `mail_templates` çeviri alanı (`mail_templates.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'mail_templates')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/maintenance.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `maintenance` çeviri alanı (`maintenance.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'maintenance')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/media.php`** (287 satır, ~256 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `nav`, `media`, `catalog`, `my_library`, `custom_lists`, `tier_lists`.
- **`lang/de/members.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `members` çeviri alanı (`members.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'members')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/messages.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `messages` çeviri alanı (`messages.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'messages')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `moderation` çeviri alanı (`moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/monitoring.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`lang/de/notifications.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `notifications` çeviri alanı (`notifications.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'notifications')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/openapi.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `openapi` çeviri alanı (`openapi.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'openapi')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`lang/de/passkey.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `passkey` çeviri alanı (`passkey.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'passkey')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/permissions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `permissions` çeviri alanı (`permissions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'permissions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/plugins.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `plugins` çeviri alanı (`plugins.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'plugins')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/polls.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `polls` çeviri alanı (`polls.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'polls')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/privacy.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `privacy` çeviri alanı (`privacy.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'privacy')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/push.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `push` çeviri alanı (`push.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'push')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/pwa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `pwa` çeviri alanı (`pwa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'pwa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/qa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `qa` çeviri alanı (`qa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'qa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/queue.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `queue` çeviri alanı (`queue.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'queue')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/rate_limit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `rate_limit` çeviri alanı (`rate_limit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'rate_limit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/reactions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `reactions` çeviri alanı (`reactions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'reactions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/report.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `report` çeviri alanı (`report.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'report')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/research_blog.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `research_blog` çeviri alanındaki (`research_blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/de/routes.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `routes` çeviri alanı (`routes.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'routes')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/search_engine.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `search_engine` çeviri alanı (`search_engine.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'search_engine')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/season_hub.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `season_hub` çeviri alanı (`season_hub.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'season_hub')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/seed.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `seed` çeviri alanı (`seed.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'seed')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/seo.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `seo` çeviri alanı (`seo.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'seo')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/sessions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `sessions` çeviri alanı (`sessions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'sessions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/theme.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `theme` çeviri alanı (`theme.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'theme')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/threads.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `threads` çeviri alanı (`threads.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'threads')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/two_factor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `two_factor` çeviri alanı (`two_factor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'two_factor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/validation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `de` dili ve `validation` çeviri alanı (`validation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('de', 'validation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/de/watch_parties.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/en/admin.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `admin` çeviri alanı (`admin.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'admin')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/adult_content.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `adult_content` çeviri alanı (`adult_content.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'adult_content')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/advanced_polls.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/en/ai_moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `ai_moderation` çeviri alanı (`ai_moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'ai_moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/api.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `api` çeviri alanı (`api.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'api')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/audit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `audit` çeviri alanı (`audit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'audit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/auth.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `auth` çeviri alanı (`auth.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'auth')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/builder.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `builder` çeviri alanı (`builder.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'builder')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/cache.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `cache` çeviri alanı (`cache.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'cache')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/cli.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `cli` çeviri alanı (`cli.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'cli')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/command_palette.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `command_palette` çeviri alanı (`command_palette.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'command_palette')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/communities.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/en/community_taxonomy.php`** (74 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `community_taxonomy` çeviri alanındaki (`community_taxonomy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `sections`, `community`, `daily`, `technology`, `culture`, `gaming`.
- **`lang/en/components.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `components` çeviri alanı (`components.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'components')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/console.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `console` çeviri alanı (`console.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'console')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/debug.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `debug` çeviri alanı (`debug.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'debug')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/editor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `editor` çeviri alanı (`editor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'editor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/errors.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `errors` çeviri alanı (`errors.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'errors')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/feature_flags.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `feature_flags` çeviri alanı (`feature_flags.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'feature_flags')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/feeds.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `feeds` çeviri alanı (`feeds.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'feeds')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/gamification.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `gamification` çeviri alanı (`gamification.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'gamification')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/hooks.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `hooks` çeviri alanı (`hooks.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'hooks')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/knowledge.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `knowledge` çeviri alanı (`knowledge.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'knowledge')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/lore.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/en/mail.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `mail` çeviri alanı (`mail.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'mail')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/mail_templates.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `mail_templates` çeviri alanı (`mail_templates.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'mail_templates')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/maintenance.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `maintenance` çeviri alanı (`maintenance.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'maintenance')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/media.php`** (287 satır, ~256 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `nav`, `media`, `catalog`, `my_library`, `custom_lists`, `tier_lists`.
- **`lang/en/members.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `members` çeviri alanı (`members.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'members')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/messages.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `messages` çeviri alanı (`messages.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'messages')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `moderation` çeviri alanı (`moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/monitoring.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`lang/en/notifications.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `notifications` çeviri alanı (`notifications.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'notifications')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/openapi.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `openapi` çeviri alanı (`openapi.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'openapi')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`lang/en/passkey.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `passkey` çeviri alanı (`passkey.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'passkey')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/permissions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `permissions` çeviri alanı (`permissions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'permissions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/plugins.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `plugins` çeviri alanı (`plugins.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'plugins')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/polls.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `polls` çeviri alanı (`polls.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'polls')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/privacy.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `privacy` çeviri alanı (`privacy.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'privacy')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/push.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `push` çeviri alanı (`push.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'push')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/pwa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `pwa` çeviri alanı (`pwa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'pwa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/qa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `qa` çeviri alanı (`qa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'qa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/queue.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `queue` çeviri alanı (`queue.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'queue')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/rate_limit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `rate_limit` çeviri alanı (`rate_limit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'rate_limit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/reactions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `reactions` çeviri alanı (`reactions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'reactions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/report.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `report` çeviri alanı (`report.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'report')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/research_blog.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `research_blog` çeviri alanındaki (`research_blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/en/routes.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `routes` çeviri alanı (`routes.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'routes')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/search_engine.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `search_engine` çeviri alanı (`search_engine.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'search_engine')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/season_hub.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `season_hub` çeviri alanı (`season_hub.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'season_hub')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/seed.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `seed` çeviri alanı (`seed.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'seed')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/seo.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `seo` çeviri alanı (`seo.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'seo')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/sessions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `sessions` çeviri alanı (`sessions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'sessions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/theme.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `theme` çeviri alanı (`theme.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'theme')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/threads.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `threads` çeviri alanı (`threads.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'threads')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/two_factor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `two_factor` çeviri alanı (`two_factor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'two_factor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/validation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `en` dili ve `validation` çeviri alanı (`validation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('en', 'validation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/en/watch_parties.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/tr/admin.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `admin` çeviri alanı (`admin.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'admin')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/adult_content.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `adult_content` çeviri alanı (`adult_content.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'adult_content')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/advanced_polls.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/tr/ai_moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `ai_moderation` çeviri alanı (`ai_moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'ai_moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/api.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `api` çeviri alanı (`api.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'api')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/audit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `audit` çeviri alanı (`audit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'audit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/auth.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `auth` çeviri alanı (`auth.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'auth')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/builder.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `builder` çeviri alanı (`builder.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'builder')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/cache.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `cache` çeviri alanı (`cache.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'cache')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/cli.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `cli` çeviri alanı (`cli.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'cli')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/command_palette.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `command_palette` çeviri alanı (`command_palette.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'command_palette')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/communities.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/tr/community_taxonomy.php`** (74 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `community_taxonomy` çeviri alanındaki (`community_taxonomy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `sections`, `community`, `daily`, `technology`, `culture`, `gaming`.
- **`lang/tr/components.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `components` çeviri alanı (`components.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'components')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/console.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `console` çeviri alanı (`console.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'console')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/debug.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `debug` çeviri alanı (`debug.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'debug')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/editor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `editor` çeviri alanı (`editor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'editor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/errors.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `errors` çeviri alanı (`errors.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'errors')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/feature_flags.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `feature_flags` çeviri alanı (`feature_flags.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'feature_flags')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/feeds.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `feeds` çeviri alanı (`feeds.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'feeds')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/gamification.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `gamification` çeviri alanı (`gamification.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'gamification')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/hooks.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `hooks` çeviri alanı (`hooks.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'hooks')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/knowledge.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `knowledge` çeviri alanı (`knowledge.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'knowledge')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/lore.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`lang/tr/mail.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `mail` çeviri alanı (`mail.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'mail')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/mail_templates.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `mail_templates` çeviri alanı (`mail_templates.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'mail_templates')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/maintenance.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `maintenance` çeviri alanı (`maintenance.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'maintenance')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/media.php`** (287 satır, ~256 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `nav`, `media`, `catalog`, `my_library`, `custom_lists`, `tier_lists`.
- **`lang/tr/members.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `members` çeviri alanı (`members.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'members')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/messages.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `messages` çeviri alanı (`messages.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'messages')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/moderation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `moderation` çeviri alanı (`moderation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'moderation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/monitoring.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`lang/tr/notifications.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `notifications` çeviri alanı (`notifications.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'notifications')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/openapi.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `openapi` çeviri alanı (`openapi.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'openapi')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`lang/tr/passkey.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `passkey` çeviri alanı (`passkey.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'passkey')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/permissions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `permissions` çeviri alanı (`permissions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'permissions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/plugins.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `plugins` çeviri alanı (`plugins.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'plugins')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/polls.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `polls` çeviri alanı (`polls.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'polls')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/privacy.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `privacy` çeviri alanı (`privacy.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'privacy')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/push.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `push` çeviri alanı (`push.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'push')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/pwa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `pwa` çeviri alanı (`pwa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'pwa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/qa.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `qa` çeviri alanı (`qa.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'qa')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/queue.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `queue` çeviri alanı (`queue.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'queue')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/rate_limit.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `rate_limit` çeviri alanı (`rate_limit.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'rate_limit')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/reactions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `reactions` çeviri alanı (`reactions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'reactions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/report.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `report` çeviri alanı (`report.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'report')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/research_blog.php`** (127 satır, ~38 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `research_blog` çeviri alanındaki (`research_blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `category`, `name`, `description`, `tags`, `analysis`, `worldbuilding`.
- **`lang/tr/routes.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `routes` çeviri alanı (`routes.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'routes')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/search_engine.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `search_engine` çeviri alanı (`search_engine.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'search_engine')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/season_hub.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `season_hub` çeviri alanı (`season_hub.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'season_hub')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/seed.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `seed` çeviri alanı (`seed.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'seed')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/seo.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `seo` çeviri alanı (`seo.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'seo')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/sessions.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `sessions` çeviri alanı (`sessions.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'sessions')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/theme.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `theme` çeviri alanı (`theme.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'theme')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/threads.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `threads` çeviri alanı (`threads.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'threads')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/two_factor.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `two_factor` çeviri alanı (`two_factor.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'two_factor')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/validation.php`** (8 satır, `TranslationSourceRegistry` vekil sözlüğü)
  - **Ne İşe Yarar**: `tr` dili ve `validation` çeviri alanı (`validation.*`) için `TranslationSourceRegistry::getDefaultInstance()->getGroup('tr', 'validation')` çağrısı yaparak ilgili modül, eklenti ve paylaşılan (`app/Shared/Resources/lang`) çeviri kaynaklarını birleştirip döndürür.
- **`lang/tr/watch_parties.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.

### Paylaşılan Çekirdek Sözlükler (`app/Shared/Resources/lang/{en,tr,de}/`)
- **`app/Shared/Resources/lang/de/admin.php`** (670 satır, ~625 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `actions`, `activate`, `active`, `all_files`, `upload_browse`.
- **`app/Shared/Resources/lang/de/advanced_polls.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `ranked_vote_success`, `prediction_placed`, `prediction_resolved`, `bracket_created`, `bracket_voted`.
- **`app/Shared/Resources/lang/de/communities.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `reputation_awarded`, `not_found`.
- **`app/Shared/Resources/lang/de/debug.php`** (96 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `debug` çeviri alanındaki (`debug.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `toolbar`, `title`, `request_time`, `memory_usage`, `queries`, `slow_queries`.
- **`app/Shared/Resources/lang/de/feature_flags.php`** (23 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `feature_flags` çeviri alanındaki (`feature_flags.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `new_editor`, `graphql_api`, `ai_moderation`, `dark_mode_v2`, `pwa_offline_v2`, `season_hub`.
- **`app/Shared/Resources/lang/de/installer.php`** (43 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `installer` çeviri alanındaki (`installer.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `step_requirements`, `step_database`, `step_site_admin`, `step_install`.
- **`app/Shared/Resources/lang/de/lore.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `updated_success`, `relation_created`, `not_found`, `node_locked`.
- **`app/Shared/Resources/lang/de/navigation.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `navigation` çeviri alanındaki (`navigation.*`) sayfa geçişleri, ağ hatası, oturum süresi dolumu, CSRF yenileme ve live region bildirim metinlerini sağlar. Örnek anahtarlar: `failed`, `offline`, `retrying`, `session_expired`, `request_failed`, `error_title`, `csrf_failed`, `live_region_label`.
- **`app/Shared/Resources/lang/de/passkey.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `passkey` çeviri alanındaki (`passkey.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `registered_success`, `deleted_success`, `invalid_challenge`, `credential_not_found`, `register_prompt`.
- **`app/Shared/Resources/lang/de/plugins.php`** (17 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `block_unavailable`, `signature_verification_failed`, `unsigned_packages_disabled`, `season_hub`, `name`.
- **`app/Shared/Resources/lang/de/routes.php`** (185 satır, ~178 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `routes` çeviri alanındaki (`routes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_prefix`, `admin_login`, `admin_login_post`, `admin_forgot_password`, `admin_forgot_password_post`, `audit`.
- **`app/Shared/Resources/lang/de/seo.php`** (54 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_label`, `default_title_suffix`, `default_description`, `profile_title`, `category_title`, `search_title`.
- **`app/Shared/Resources/lang/de/watch_parties.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `state_synced`, `message_sent`.
- **`app/Shared/Resources/lang/en/admin.php`** (670 satır, ~625 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `actions`, `activate`, `active`, `all_files`, `upload_browse`.
- **`app/Shared/Resources/lang/en/advanced_polls.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `ranked_vote_success`, `prediction_placed`, `prediction_resolved`, `bracket_created`, `bracket_voted`.
- **`app/Shared/Resources/lang/en/communities.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `reputation_awarded`, `not_found`.
- **`app/Shared/Resources/lang/en/debug.php`** (96 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `debug` çeviri alanındaki (`debug.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `toolbar`, `title`, `request_time`, `memory_usage`, `queries`, `slow_queries`.
- **`app/Shared/Resources/lang/en/feature_flags.php`** (23 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `feature_flags` çeviri alanındaki (`feature_flags.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `new_editor`, `graphql_api`, `ai_moderation`, `dark_mode_v2`, `pwa_offline_v2`, `season_hub`.
- **`app/Shared/Resources/lang/en/installer.php`** (43 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `installer` çeviri alanındaki (`installer.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `step_requirements`, `step_database`, `step_site_admin`, `step_install`.
- **`app/Shared/Resources/lang/en/lore.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `updated_success`, `relation_created`, `not_found`, `node_locked`.
- **`app/Shared/Resources/lang/en/navigation.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `navigation` çeviri alanındaki (`navigation.*`) sayfa geçişleri, ağ hatası, oturum süresi dolumu, CSRF yenileme ve live region bildirim metinlerini sağlar. Örnek anahtarlar: `failed`, `offline`, `retrying`, `session_expired`, `request_failed`, `error_title`, `csrf_failed`, `live_region_label`.
- **`app/Shared/Resources/lang/en/passkey.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `passkey` çeviri alanındaki (`passkey.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `registered_success`, `deleted_success`, `invalid_challenge`, `credential_not_found`, `register_prompt`.
- **`app/Shared/Resources/lang/en/plugins.php`** (17 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `block_unavailable`, `signature_verification_failed`, `unsigned_packages_disabled`, `season_hub`, `name`.
- **`app/Shared/Resources/lang/en/routes.php`** (185 satır, ~178 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `routes` çeviri alanındaki (`routes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_prefix`, `admin_login`, `admin_login_post`, `admin_forgot_password`, `admin_forgot_password_post`, `audit`.
- **`app/Shared/Resources/lang/en/seo.php`** (54 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_label`, `default_title_suffix`, `default_description`, `profile_title`, `category_title`, `search_title`.
- **`app/Shared/Resources/lang/en/watch_parties.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `state_synced`, `message_sent`.
- **`app/Shared/Resources/lang/tr/admin.php`** (670 satır, ~625 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `actions`, `activate`, `active`, `all_files`, `upload_browse`.
- **`app/Shared/Resources/lang/tr/advanced_polls.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `advanced_polls` çeviri alanındaki (`advanced_polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `ranked_vote_success`, `prediction_placed`, `prediction_resolved`, `bracket_created`, `bracket_voted`.
- **`app/Shared/Resources/lang/tr/communities.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `communities` çeviri alanındaki (`communities.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `reputation_awarded`, `not_found`.
- **`app/Shared/Resources/lang/tr/debug.php`** (96 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `debug` çeviri alanındaki (`debug.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `toolbar`, `title`, `request_time`, `memory_usage`, `queries`, `slow_queries`.
- **`app/Shared/Resources/lang/tr/feature_flags.php`** (23 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `feature_flags` çeviri alanındaki (`feature_flags.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `new_editor`, `graphql_api`, `ai_moderation`, `dark_mode_v2`, `pwa_offline_v2`, `season_hub`.
- **`app/Shared/Resources/lang/tr/installer.php`** (43 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `installer` çeviri alanındaki (`installer.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `step_requirements`, `step_database`, `step_site_admin`, `step_install`.
- **`app/Shared/Resources/lang/tr/lore.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `lore` çeviri alanındaki (`lore.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `updated_success`, `relation_created`, `not_found`, `node_locked`.
- **`app/Shared/Resources/lang/tr/navigation.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `navigation` çeviri alanındaki (`navigation.*`) sayfa geçişleri, ağ hatası, oturum süresi dolumu, CSRF yenileme ve live region bildirim metinlerini sağlar. Örnek anahtarlar: `failed`, `offline`, `retrying`, `session_expired`, `request_failed`, `error_title`, `csrf_failed`, `live_region_label`.
- **`app/Shared/Resources/lang/tr/passkey.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `passkey` çeviri alanındaki (`passkey.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `registered_success`, `deleted_success`, `invalid_challenge`, `credential_not_found`, `register_prompt`.
- **`app/Shared/Resources/lang/tr/plugins.php`** (17 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `common`, `block_unavailable`, `signature_verification_failed`, `unsigned_packages_disabled`, `season_hub`, `name`.
- **`app/Shared/Resources/lang/tr/routes.php`** (185 satır, ~178 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `routes` çeviri alanındaki (`routes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_prefix`, `admin_login`, `admin_login_post`, `admin_forgot_password`, `admin_forgot_password_post`, `audit`.
- **`app/Shared/Resources/lang/tr/seo.php`** (54 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_label`, `default_title_suffix`, `default_description`, `profile_title`, `category_title`, `search_title`.
- **`app/Shared/Resources/lang/tr/watch_parties.php`** (15 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `watch_parties` çeviri alanındaki (`watch_parties.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `created_success`, `joined_success`, `left_success`, `state_synced`, `message_sent`.

### Modül `Discovery` Sözlükleri (`app/Modules/Discovery/Resources/lang/`)
- **`app/Modules/Discovery/Resources/lang/de/admin.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `search`, `confirm_reindex`, `index_status`, `reindex_all`, `reindex_desc`.
- **`app/Modules/Discovery/Resources/lang/de/command_palette.php`** (26 satır, ~19 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `command_palette` çeviri alanındaki (`command_palette.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `actions`, `admin`, `admin_dashboard`, `admin_members`, `admin_settings`, `all`.
- **`app/Modules/Discovery/Resources/lang/de/feeds.php`** (153 satır, ~141 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `feeds` çeviri alanındaki (`feeds.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `back_to_home`, `badge_blog`, `badge_forum`, `cancel`, `community_tab`, `confirm`.
- **`app/Modules/Discovery/Resources/lang/de/knowledge.php`** (25 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `knowledge` çeviri alanındaki (`knowledge.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `propose_guide`, `propose_success`, `guide_published`, `guide_rejected`.
- **`app/Modules/Discovery/Resources/lang/de/search_engine.php`** (62 satır, ~55 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `search_engine` çeviri alanındaki (`search_engine.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_categories`, `categories_filter`, `clear_search`, `empty_query_warning`, `filter_apply`, `filter_author`.
- **`app/Modules/Discovery/Resources/lang/de/seo.php`** (15 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `og`, `site_name`, `jsonld`, `accepted_answer`.
- **`app/Modules/Discovery/Resources/lang/en/admin.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `search`, `confirm_reindex`, `index_status`, `reindex_all`, `reindex_desc`.
- **`app/Modules/Discovery/Resources/lang/en/command_palette.php`** (26 satır, ~19 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `command_palette` çeviri alanındaki (`command_palette.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `actions`, `admin`, `admin_dashboard`, `admin_members`, `admin_settings`, `all`.
- **`app/Modules/Discovery/Resources/lang/en/feeds.php`** (153 satır, ~141 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `feeds` çeviri alanındaki (`feeds.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `back_to_home`, `badge_blog`, `badge_forum`, `cancel`, `community_tab`, `confirm`.
- **`app/Modules/Discovery/Resources/lang/en/knowledge.php`** (25 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `knowledge` çeviri alanındaki (`knowledge.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `propose_guide`, `propose_success`, `guide_published`, `guide_rejected`.
- **`app/Modules/Discovery/Resources/lang/en/search_engine.php`** (62 satır, ~55 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `search_engine` çeviri alanındaki (`search_engine.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_categories`, `categories_filter`, `clear_search`, `empty_query_warning`, `filter_apply`, `filter_author`.
- **`app/Modules/Discovery/Resources/lang/en/seo.php`** (15 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `og`, `site_name`, `jsonld`, `accepted_answer`.
- **`app/Modules/Discovery/Resources/lang/tr/admin.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `search`, `confirm_reindex`, `index_status`, `reindex_all`, `reindex_desc`.
- **`app/Modules/Discovery/Resources/lang/tr/command_palette.php`** (26 satır, ~19 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `command_palette` çeviri alanındaki (`command_palette.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `actions`, `admin`, `admin_dashboard`, `admin_members`, `admin_settings`, `all`.
- **`app/Modules/Discovery/Resources/lang/tr/feeds.php`** (153 satır, ~141 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `feeds` çeviri alanındaki (`feeds.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `back_to_home`, `badge_blog`, `badge_forum`, `cancel`, `community_tab`, `confirm`.
- **`app/Modules/Discovery/Resources/lang/tr/knowledge.php`** (25 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `knowledge` çeviri alanındaki (`knowledge.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `propose_guide`, `propose_success`, `guide_published`, `guide_rejected`.
- **`app/Modules/Discovery/Resources/lang/tr/search_engine.php`** (62 satır, ~55 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `search_engine` çeviri alanındaki (`search_engine.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_categories`, `categories_filter`, `clear_search`, `empty_query_warning`, `filter_apply`, `filter_author`.
- **`app/Modules/Discovery/Resources/lang/tr/seo.php`** (15 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `seo` çeviri alanındaki (`seo.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `og`, `site_name`, `jsonld`, `accepted_answer`.

### Modül `Engagement` Sözlükleri (`app/Modules/Engagement/Resources/lang/`)
- **`app/Modules/Engagement/Resources/lang/de/gamification.php`** (51 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `gamification` çeviri alanındaki (`gamification.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `streak`, `current`, `best`, `freeze_used`, `quests`, `daily_title`.
- **`app/Modules/Engagement/Resources/lang/de/reactions.php`** (28 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `reactions` çeviri alanındaki (`reactions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `types`, `like`, `love`, `insightful`, `funny`.
- **`app/Modules/Engagement/Resources/lang/en/gamification.php`** (51 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `gamification` çeviri alanındaki (`gamification.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `streak`, `current`, `best`, `freeze_used`, `quests`, `daily_title`.
- **`app/Modules/Engagement/Resources/lang/en/reactions.php`** (28 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `reactions` çeviri alanındaki (`reactions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `types`, `like`, `love`, `insightful`, `funny`.
- **`app/Modules/Engagement/Resources/lang/tr/gamification.php`** (51 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `gamification` çeviri alanındaki (`gamification.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `streak`, `current`, `best`, `freeze_used`, `quests`, `daily_title`.
- **`app/Modules/Engagement/Resources/lang/tr/reactions.php`** (28 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `reactions` çeviri alanındaki (`reactions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `types`, `like`, `love`, `insightful`, `funny`.

### Modül `Experience` Sözlükleri (`app/Modules/Experience/Resources/lang/`)
- **`app/Modules/Experience/Resources/lang/de/admin.php`** (89 satır, ~76 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `themes`, `activate`, `active_badge`, `author`, `customize`.
- **`app/Modules/Experience/Resources/lang/de/builder.php`** (273 satır, ~264 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `builder` çeviri alanındaki (`builder.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_column`, `add_row`, `add_section`, `add_widget`, `cancel_btn`, `canvas`.
- **`app/Modules/Experience/Resources/lang/de/components.php`** (123 satır, ~102 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `components` çeviri alanındaki (`components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_members`, `title`, `count_single`, `count_multiple`, `empty`, `show_all`.
- **`app/Modules/Experience/Resources/lang/de/custom_components.php`** (41 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `custom_components` çeviri alanındaki (`custom_components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `card_title`, `card_content`, `card_badge`, `accordion_title`, `accordion_content`, `text_content`.
- **`app/Modules/Experience/Resources/lang/de/editor.php`** (12 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `editor` çeviri alanındaki (`editor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bold`, `code`, `italic`, `preview`, `quote`.
- **`app/Modules/Experience/Resources/lang/de/theme.php`** (653 satır, ~609 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `theme` çeviri alanındaki (`theme.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `already_installed`, `v5`, `activation_invalid`, `activation_success`, `api_version_invalid`, `autoload_forbidden`.
- **`app/Modules/Experience/Resources/lang/en/admin.php`** (89 satır, ~76 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `themes`, `activate`, `active_badge`, `author`, `customize`.
- **`app/Modules/Experience/Resources/lang/en/builder.php`** (273 satır, ~264 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `builder` çeviri alanındaki (`builder.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_column`, `add_row`, `add_section`, `add_widget`, `cancel_btn`, `canvas`.
- **`app/Modules/Experience/Resources/lang/en/components.php`** (123 satır, ~102 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `components` çeviri alanındaki (`components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_members`, `title`, `count_single`, `count_multiple`, `empty`, `show_all`.
- **`app/Modules/Experience/Resources/lang/en/custom_components.php`** (41 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `custom_components` çeviri alanındaki (`custom_components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `card_title`, `card_content`, `card_badge`, `accordion_title`, `accordion_content`, `text_content`.
- **`app/Modules/Experience/Resources/lang/en/editor.php`** (12 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `editor` çeviri alanındaki (`editor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bold`, `code`, `italic`, `preview`, `quote`.
- **`app/Modules/Experience/Resources/lang/en/theme.php`** (653 satır, ~609 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `theme` çeviri alanındaki (`theme.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `already_installed`, `v5`, `activation_invalid`, `activation_success`, `api_version_invalid`, `autoload_forbidden`.
- **`app/Modules/Experience/Resources/lang/tr/admin.php`** (89 satır, ~76 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `themes`, `activate`, `active_badge`, `author`, `customize`.
- **`app/Modules/Experience/Resources/lang/tr/builder.php`** (273 satır, ~264 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `builder` çeviri alanındaki (`builder.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_column`, `add_row`, `add_section`, `add_widget`, `cancel_btn`, `canvas`.
- **`app/Modules/Experience/Resources/lang/tr/components.php`** (123 satır, ~102 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `components` çeviri alanındaki (`components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_members`, `title`, `count_single`, `count_multiple`, `empty`, `show_all`.
- **`app/Modules/Experience/Resources/lang/tr/custom_components.php`** (41 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `custom_components` çeviri alanındaki (`custom_components.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `card_title`, `card_content`, `card_badge`, `accordion_title`, `accordion_content`, `text_content`.
- **`app/Modules/Experience/Resources/lang/tr/editor.php`** (12 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `editor` çeviri alanındaki (`editor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bold`, `code`, `italic`, `preview`, `quote`.
- **`app/Modules/Experience/Resources/lang/tr/theme.php`** (653 satır, ~609 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `theme` çeviri alanındaki (`theme.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `already_installed`, `v5`, `activation_invalid`, `activation_success`, `api_version_invalid`, `autoload_forbidden`.

### Modül `Forum` Sözlükleri (`app/Modules/Forum/Resources/lang/`)
- **`app/Modules/Forum/Resources/lang/de/admin.php`** (261 satır, ~240 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `categories`, `compact_card`, `access_permission`, `allowed`, `blocked`.
- **`app/Modules/Forum/Resources/lang/de/threads.php`** (128 satır, ~121 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `threads` çeviri alanındaki (`threads.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_sample_reply`, `ai_summary_title`, `animated_replies`, `anonymous_author`, `bold`, `bullet_list`.
- **`app/Modules/Forum/Resources/lang/en/admin.php`** (261 satır, ~240 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `categories`, `compact_card`, `access_permission`, `allowed`, `blocked`.
- **`app/Modules/Forum/Resources/lang/en/threads.php`** (128 satır, ~121 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `threads` çeviri alanındaki (`threads.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_sample_reply`, `ai_summary_title`, `animated_replies`, `anonymous_author`, `bold`, `bullet_list`.
- **`app/Modules/Forum/Resources/lang/tr/admin.php`** (261 satır, ~240 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `categories`, `compact_card`, `access_permission`, `allowed`, `blocked`.
- **`app/Modules/Forum/Resources/lang/tr/threads.php`** (128 satır, ~121 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `threads` çeviri alanındaki (`threads.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `add_sample_reply`, `ai_summary_title`, `animated_replies`, `anonymous_author`, `bold`, `bullet_list`.

### Modül `IdentityAccess` Sözlükleri (`app/Modules/IdentityAccess/Resources/lang/`)
- **`app/Modules/IdentityAccess/Resources/lang/de/admin.php`** (184 satır, ~167 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `members`, `ban`, `banned`, `cannot_impersonate_self`, `confirm_delete`.
- **`app/Modules/IdentityAccess/Resources/lang/de/auth.php`** (196 satır, ~189 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `auth` çeviri alanındaki (`auth.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept_terms_label`, `account_banned`, `account_inactive`, `account_summary`, `account_suspended_message`, `account_suspended_title`.
- **`app/Modules/IdentityAccess/Resources/lang/de/members.php`** (52 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `members` çeviri alanındaki (`members.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept`, `cancel_request`, `confirm_button`, `confirm_email_change`, `confirm_email_change_title`, `confirm_email_desc`.
- **`app/Modules/IdentityAccess/Resources/lang/de/permissions.php`** (136 satır, ~93 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `category`, `create`, `delete`, `edit`, `view`, `feed`.
- **`app/Modules/IdentityAccess/Resources/lang/de/privacy.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_private`, `profile_private_desc`, `visibility_everyone`, `visibility_friends`, `visibility_nobody`, `return_to_home`.
- **`app/Modules/IdentityAccess/Resources/lang/de/sessions.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `sessions` çeviri alanındaki (`sessions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `current_device`, `revoke`, `revoke_all_others`, `revoked_success`, `empty`.
- **`app/Modules/IdentityAccess/Resources/lang/de/two_factor.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `two_factor` çeviri alanındaki (`two_factor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `disabled`, `enabled`, `invalid_code`, `secret_generated`, `verification_required`, `recovery`.
- **`app/Modules/IdentityAccess/Resources/lang/en/admin.php`** (184 satır, ~167 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `members`, `ban`, `banned`, `cannot_impersonate_self`, `confirm_delete`.
- **`app/Modules/IdentityAccess/Resources/lang/en/auth.php`** (196 satır, ~189 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `auth` çeviri alanındaki (`auth.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept_terms_label`, `account_banned`, `account_inactive`, `account_summary`, `account_suspended_message`, `account_suspended_title`.
- **`app/Modules/IdentityAccess/Resources/lang/en/members.php`** (52 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `members` çeviri alanındaki (`members.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept`, `cancel_request`, `confirm_button`, `confirm_email_change`, `confirm_email_change_title`, `confirm_email_desc`.
- **`app/Modules/IdentityAccess/Resources/lang/en/permissions.php`** (136 satır, ~93 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `category`, `create`, `delete`, `edit`, `view`, `feed`.
- **`app/Modules/IdentityAccess/Resources/lang/en/privacy.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_private`, `profile_private_desc`, `visibility_everyone`, `visibility_friends`, `visibility_nobody`, `return_to_home`.
- **`app/Modules/IdentityAccess/Resources/lang/en/sessions.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `sessions` çeviri alanındaki (`sessions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `current_device`, `revoke`, `revoke_all_others`, `revoked_success`, `empty`.
- **`app/Modules/IdentityAccess/Resources/lang/en/two_factor.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `two_factor` çeviri alanındaki (`two_factor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `disabled`, `enabled`, `invalid_code`, `secret_generated`, `verification_required`, `recovery`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/admin.php`** (184 satır, ~167 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `members`, `ban`, `banned`, `cannot_impersonate_self`, `confirm_delete`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/auth.php`** (196 satır, ~189 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `auth` çeviri alanındaki (`auth.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept_terms_label`, `account_banned`, `account_inactive`, `account_summary`, `account_suspended_message`, `account_suspended_title`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/members.php`** (52 satır, ~45 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `members` çeviri alanındaki (`members.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `accept`, `cancel_request`, `confirm_button`, `confirm_email_change`, `confirm_email_change_title`, `confirm_email_desc`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/permissions.php`** (136 satır, ~93 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `category`, `create`, `delete`, `edit`, `view`, `feed`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/privacy.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_private`, `profile_private_desc`, `visibility_everyone`, `visibility_friends`, `visibility_nobody`, `return_to_home`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/sessions.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `sessions` çeviri alanındaki (`sessions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `current_device`, `revoke`, `revoke_all_others`, `revoked_success`, `empty`.
- **`app/Modules/IdentityAccess/Resources/lang/tr/two_factor.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `two_factor` çeviri alanındaki (`two_factor.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `disabled`, `enabled`, `invalid_code`, `secret_generated`, `verification_required`, `recovery`.

### Modül `Messaging` Sözlükleri (`app/Modules/Messaging/Resources/lang/`)
- **`app/Modules/Messaging/Resources/lang/de/admin.php`** (38 satır, ~25 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `notification_templates`, `body_template`, `channel`, `channel_mail`, `channel_database`.
- **`app/Modules/Messaging/Resources/lang/de/messages.php`** (189 satır, ~181 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `messages` çeviri alanındaki (`messages.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `2fa_verified`, `active`, `all_marked_read`, `already_voted`, `badge_awarded`, `birthday_saved`.
- **`app/Modules/Messaging/Resources/lang/de/notifications.php`** (44 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `notifications` çeviri alanındaki (`notifications.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_marked_read`, `badge_earned`, `mark_all_read`, `mark_as_read`, `new_mention`, `new_message`.
- **`app/Modules/Messaging/Resources/lang/en/admin.php`** (38 satır, ~25 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `notification_templates`, `body_template`, `channel`, `channel_mail`, `channel_database`.
- **`app/Modules/Messaging/Resources/lang/en/messages.php`** (189 satır, ~181 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `messages` çeviri alanındaki (`messages.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `2fa_verified`, `active`, `all_marked_read`, `already_voted`, `badge_awarded`, `birthday_saved`.
- **`app/Modules/Messaging/Resources/lang/en/notifications.php`** (44 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `notifications` çeviri alanındaki (`notifications.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_marked_read`, `badge_earned`, `mark_all_read`, `mark_as_read`, `new_mention`, `new_message`.
- **`app/Modules/Messaging/Resources/lang/tr/admin.php`** (38 satır, ~25 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `notification_templates`, `body_template`, `channel`, `channel_mail`, `channel_database`.
- **`app/Modules/Messaging/Resources/lang/tr/messages.php`** (189 satır, ~181 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `messages` çeviri alanındaki (`messages.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `2fa_verified`, `active`, `all_marked_read`, `already_voted`, `badge_awarded`, `birthday_saved`.
- **`app/Modules/Messaging/Resources/lang/tr/notifications.php`** (44 satır, ~34 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `notifications` çeviri alanındaki (`notifications.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `all_marked_read`, `badge_earned`, `mark_all_read`, `mark_as_read`, `new_mention`, `new_message`.

### Modül `Migration` Sözlükleri (`app/Modules/Migration/Resources/lang/`)
- **`app/Modules/Migration/Resources/lang/de/migration.php`** (77 satır, ~69 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `migration` çeviri alanındaki (`migration.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `new_migration`, `runs_history`, `run_uuid`, `platform`.
- **`app/Modules/Migration/Resources/lang/en/migration.php`** (77 satır, ~69 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `migration` çeviri alanındaki (`migration.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `new_migration`, `runs_history`, `run_uuid`, `platform`.
- **`app/Modules/Migration/Resources/lang/tr/migration.php`** (77 satır, ~69 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `migration` çeviri alanındaki (`migration.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `new_migration`, `runs_history`, `run_uuid`, `platform`.

### Modül `Moderation` Sözlükleri (`app/Modules/Moderation/Resources/lang/`)
- **`app/Modules/Moderation/Resources/lang/de/admin.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `moderation`, `dismiss`, `inspect_report`, `invalid_status`, `not_found`.
- **`app/Modules/Moderation/Resources/lang/de/moderation.php`** (120 satır, ~113 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `moderation` çeviri alanındaki (`moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `panel_title`, `dashboard`, `threads`, `posts`, `reports`, `warnings`.
- **`app/Modules/Moderation/Resources/lang/de/qa.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `qa` çeviri alanındaki (`qa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `solved`, `unsolved`, `filter`, `solution_accepted_points`, `solution_accepted_toast`.
- **`app/Modules/Moderation/Resources/lang/de/report.php`** (13 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `report` çeviri alanındaki (`report.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `investigating`, `resolved`, `dismissed`.
- **`app/Modules/Moderation/Resources/lang/en/admin.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `moderation`, `dismiss`, `inspect_report`, `invalid_status`, `not_found`.
- **`app/Modules/Moderation/Resources/lang/en/moderation.php`** (120 satır, ~113 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `moderation` çeviri alanındaki (`moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `panel_title`, `dashboard`, `threads`, `posts`, `reports`, `warnings`.
- **`app/Modules/Moderation/Resources/lang/en/qa.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `qa` çeviri alanındaki (`qa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `solved`, `unsolved`, `filter`, `solution_accepted_points`, `solution_accepted_toast`.
- **`app/Modules/Moderation/Resources/lang/en/report.php`** (13 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `report` çeviri alanındaki (`report.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `investigating`, `resolved`, `dismissed`.
- **`app/Modules/Moderation/Resources/lang/tr/admin.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `moderation`, `dismiss`, `inspect_report`, `invalid_status`, `not_found`.
- **`app/Modules/Moderation/Resources/lang/tr/moderation.php`** (120 satır, ~113 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `moderation` çeviri alanındaki (`moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `panel_title`, `dashboard`, `threads`, `posts`, `reports`, `warnings`.
- **`app/Modules/Moderation/Resources/lang/tr/qa.php`** (19 satır, ~8 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `qa` çeviri alanındaki (`qa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `solved`, `unsolved`, `filter`, `solution_accepted_points`, `solution_accepted_toast`.
- **`app/Modules/Moderation/Resources/lang/tr/report.php`** (13 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `report` çeviri alanındaki (`report.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `investigating`, `resolved`, `dismissed`.

### Modül `Operations` Sözlükleri (`app/Modules/Operations/Resources/lang/`)
- **`app/Modules/Operations/Resources/lang/de/admin.php`** (356 satır, ~336 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `audit`, `action`, `ip_address`, `json_changes`, `stat_today`.
- **`app/Modules/Operations/Resources/lang/de/api.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `api` çeviri alanındaki (`api.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `documentation`, `problem_response`, `successful_response`, `title`.
- **`app/Modules/Operations/Resources/lang/de/audit.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `audit` çeviri alanındaki (`audit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_logged`, `user_action`.
- **`app/Modules/Operations/Resources/lang/de/cache.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `cache` çeviri alanındaki (`cache.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `cleared`, `flushed_tags`, `key_not_found`, `store_error`.
- **`app/Modules/Operations/Resources/lang/de/cli.php`** (290 satır, ~282 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `cli` çeviri alanındaki (`cli.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `backup_verify_desc`.
- **`app/Modules/Operations/Resources/lang/de/console.php`** (98 satır, ~90 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `console` çeviri alanındaki (`console.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `cache_clear_desc`.
- **`app/Modules/Operations/Resources/lang/de/errors.php`** (94 satır, ~87 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `errors` çeviri alanındaki (`errors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_configuration_missing`, `ai_request_failed`, `bad_request`, `birthday_locked`, `captcha_secret_missing`, `captcha_url_invalid`.
- **`app/Modules/Operations/Resources/lang/de/hooks.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `hooks` çeviri alanındaki (`hooks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_registered`, `filter_applied`.
- **`app/Modules/Operations/Resources/lang/de/mail.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `mail` çeviri alanındaki (`mail.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `email_change_body`, `email_change_subject`, `footer_text`, `notification_subject`, `password_reset_body`, `password_reset_subject`.
- **`app/Modules/Operations/Resources/lang/de/mail_templates.php`** (231 satır, ~201 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `mail_templates` çeviri alanındaki (`mail_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `create_template`, `edit_template`, `duplicate_template`, `delete_template`.
- **`app/Modules/Operations/Resources/lang/de/maintenance.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `maintenance` çeviri alanındaki (`maintenance.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `badge_active`, `badge_scheduled`, `default_heading`, `default_message`, `estimated_completion`.
- **`app/Modules/Operations/Resources/lang/de/manux_seed.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `manux_seed` çeviri alanındaki (`manux_seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `categories`, `hub`, `introductions`, `feedback`, `anime`, `naruto`.
- **`app/Modules/Operations/Resources/lang/de/monitoring.php`** (14 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`app/Modules/Operations/Resources/lang/de/openapi.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `openapi` çeviri alanındaki (`openapi.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `swagger_title`.
- **`app/Modules/Operations/Resources/lang/de/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`app/Modules/Operations/Resources/lang/de/plugins.php`** (20 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `capability_database`, `capability_network`, `capability_filesystem`, `capability_queue`, `capability_admin_routes`, `capability_system_settings`.
- **`app/Modules/Operations/Resources/lang/de/privacy.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `export_success`, `export_failed`, `purge_success`, `user_anonymized`, `user_deleted`, `user_not_found`.
- **`app/Modules/Operations/Resources/lang/de/push.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `push` çeviri alanındaki (`push.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `permission_denied`, `sent`, `subscribed`, `unsubscribed`.
- **`app/Modules/Operations/Resources/lang/de/queue.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `queue` çeviri alanındaki (`queue.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `heartbeat_failed`, `job_processed`, `job_sent_to_dlq`, `job_timed_out`, `job_type_not_allowed`, `memory_limit_exceeded`.
- **`app/Modules/Operations/Resources/lang/de/rate_limit.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `rate_limit` çeviri alanındaki (`rate_limit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `exceeded`.
- **`app/Modules/Operations/Resources/lang/de/seed.php`** (136 satır, ~97 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `seed` çeviri alanındaki (`seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badges`, `pioneer`, `description`, `name`, `categories`, `general`.
- **`app/Modules/Operations/Resources/lang/de/validation.php`** (60 satır, ~52 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `validation` çeviri alanındaki (`validation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alpha`, `alpha_numeric`, `birthday_future`, `birthday_invalid`, `boolean`, `confirmed`.
- **`app/Modules/Operations/Resources/lang/en/admin.php`** (356 satır, ~336 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `audit`, `action`, `ip_address`, `json_changes`, `stat_today`.
- **`app/Modules/Operations/Resources/lang/en/api.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `api` çeviri alanındaki (`api.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `documentation`, `problem_response`, `successful_response`, `title`.
- **`app/Modules/Operations/Resources/lang/en/audit.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `audit` çeviri alanındaki (`audit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_logged`, `user_action`.
- **`app/Modules/Operations/Resources/lang/en/cache.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `cache` çeviri alanındaki (`cache.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `cleared`, `flushed_tags`, `key_not_found`, `store_error`.
- **`app/Modules/Operations/Resources/lang/en/cli.php`** (290 satır, ~282 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `cli` çeviri alanındaki (`cli.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `backup_verify_desc`.
- **`app/Modules/Operations/Resources/lang/en/console.php`** (98 satır, ~90 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `console` çeviri alanındaki (`console.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `cache_clear_desc`.
- **`app/Modules/Operations/Resources/lang/en/errors.php`** (94 satır, ~87 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `errors` çeviri alanındaki (`errors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_configuration_missing`, `ai_request_failed`, `bad_request`, `birthday_locked`, `captcha_secret_missing`, `captcha_url_invalid`.
- **`app/Modules/Operations/Resources/lang/en/hooks.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `hooks` çeviri alanındaki (`hooks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_registered`, `filter_applied`.
- **`app/Modules/Operations/Resources/lang/en/mail.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `mail` çeviri alanındaki (`mail.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `email_change_body`, `email_change_subject`, `footer_text`, `notification_subject`, `password_reset_body`, `password_reset_subject`.
- **`app/Modules/Operations/Resources/lang/en/mail_templates.php`** (231 satır, ~201 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `mail_templates` çeviri alanındaki (`mail_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `create_template`, `edit_template`, `duplicate_template`, `delete_template`.
- **`app/Modules/Operations/Resources/lang/en/maintenance.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `maintenance` çeviri alanındaki (`maintenance.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `badge_active`, `badge_scheduled`, `default_heading`, `default_message`, `estimated_completion`.
- **`app/Modules/Operations/Resources/lang/en/manux_seed.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `manux_seed` çeviri alanındaki (`manux_seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `categories`, `hub`, `introductions`, `feedback`, `anime`, `naruto`.
- **`app/Modules/Operations/Resources/lang/en/monitoring.php`** (14 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`app/Modules/Operations/Resources/lang/en/openapi.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `openapi` çeviri alanındaki (`openapi.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `swagger_title`.
- **`app/Modules/Operations/Resources/lang/en/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`app/Modules/Operations/Resources/lang/en/plugins.php`** (20 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `capability_database`, `capability_network`, `capability_filesystem`, `capability_queue`, `capability_admin_routes`, `capability_system_settings`.
- **`app/Modules/Operations/Resources/lang/en/privacy.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `export_success`, `export_failed`, `purge_success`, `user_anonymized`, `user_deleted`, `user_not_found`.
- **`app/Modules/Operations/Resources/lang/en/push.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `push` çeviri alanındaki (`push.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `permission_denied`, `sent`, `subscribed`, `unsubscribed`.
- **`app/Modules/Operations/Resources/lang/en/queue.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `queue` çeviri alanındaki (`queue.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `heartbeat_failed`, `job_processed`, `job_sent_to_dlq`, `job_timed_out`, `job_type_not_allowed`, `memory_limit_exceeded`.
- **`app/Modules/Operations/Resources/lang/en/rate_limit.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `rate_limit` çeviri alanındaki (`rate_limit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `exceeded`.
- **`app/Modules/Operations/Resources/lang/en/seed.php`** (136 satır, ~97 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `seed` çeviri alanındaki (`seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badges`, `pioneer`, `description`, `name`, `categories`, `general`.
- **`app/Modules/Operations/Resources/lang/en/validation.php`** (60 satır, ~52 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `validation` çeviri alanındaki (`validation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alpha`, `alpha_numeric`, `birthday_future`, `birthday_invalid`, `boolean`, `confirmed`.
- **`app/Modules/Operations/Resources/lang/tr/admin.php`** (356 satır, ~336 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `audit`, `action`, `ip_address`, `json_changes`, `stat_today`.
- **`app/Modules/Operations/Resources/lang/tr/api.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `api` çeviri alanındaki (`api.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `documentation`, `problem_response`, `successful_response`, `title`.
- **`app/Modules/Operations/Resources/lang/tr/audit.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `audit` çeviri alanındaki (`audit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_logged`, `user_action`.
- **`app/Modules/Operations/Resources/lang/tr/cache.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `cache` çeviri alanındaki (`cache.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `cleared`, `flushed_tags`, `key_not_found`, `store_error`.
- **`app/Modules/Operations/Resources/lang/tr/cli.php`** (290 satır, ~282 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `cli` çeviri alanındaki (`cli.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `backup_verify_desc`.
- **`app/Modules/Operations/Resources/lang/tr/console.php`** (98 satır, ~90 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `console` çeviri alanındaki (`console.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `active_plugins_loaded`, `apidocs_generated_success`, `apidocs_generation_failed`, `backup_created_success`, `backup_run_desc`, `cache_clear_desc`.
- **`app/Modules/Operations/Resources/lang/tr/errors.php`** (94 satır, ~87 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `errors` çeviri alanındaki (`errors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_configuration_missing`, `ai_request_failed`, `bad_request`, `birthday_locked`, `captcha_secret_missing`, `captcha_url_invalid`.
- **`app/Modules/Operations/Resources/lang/tr/hooks.php`** (9 satır, ~2 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `hooks` çeviri alanındaki (`hooks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `action_registered`, `filter_applied`.
- **`app/Modules/Operations/Resources/lang/tr/mail.php`** (18 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `mail` çeviri alanındaki (`mail.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `email_change_body`, `email_change_subject`, `footer_text`, `notification_subject`, `password_reset_body`, `password_reset_subject`.
- **`app/Modules/Operations/Resources/lang/tr/mail_templates.php`** (231 satır, ~201 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `mail_templates` çeviri alanındaki (`mail_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `subtitle`, `create_template`, `edit_template`, `duplicate_template`, `delete_template`.
- **`app/Modules/Operations/Resources/lang/tr/maintenance.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `maintenance` çeviri alanındaki (`maintenance.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `badge_active`, `badge_scheduled`, `default_heading`, `default_message`, `estimated_completion`.
- **`app/Modules/Operations/Resources/lang/tr/manux_seed.php`** (78 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `manux_seed` çeviri alanındaki (`manux_seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `categories`, `hub`, `introductions`, `feedback`, `anime`, `naruto`.
- **`app/Modules/Operations/Resources/lang/tr/monitoring.php`** (14 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `monitoring` çeviri alanındaki (`monitoring.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alert_error_rate_high`, `alert_web_latency_high`, `alert_api_latency_high`, `alert_queue_lag_high`, `alert_outbox_dead_letters`, `alerts_detected`.
- **`app/Modules/Operations/Resources/lang/tr/openapi.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `openapi` çeviri alanındaki (`openapi.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `swagger_title`.
- **`app/Modules/Operations/Resources/lang/tr/outbox.php`** (30 satır, ~20 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `outbox` çeviri alanındaki (`outbox.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `status`, `pending`, `processed`, `failed`, `processing`, `dead_letter`.
- **`app/Modules/Operations/Resources/lang/tr/plugins.php`** (20 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `capability_database`, `capability_network`, `capability_filesystem`, `capability_queue`, `capability_admin_routes`, `capability_system_settings`.
- **`app/Modules/Operations/Resources/lang/tr/privacy.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `privacy` çeviri alanındaki (`privacy.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `export_success`, `export_failed`, `purge_success`, `user_anonymized`, `user_deleted`, `user_not_found`.
- **`app/Modules/Operations/Resources/lang/tr/push.php`** (11 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `push` çeviri alanındaki (`push.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `permission_denied`, `sent`, `subscribed`, `unsubscribed`.
- **`app/Modules/Operations/Resources/lang/tr/queue.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `queue` çeviri alanındaki (`queue.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `heartbeat_failed`, `job_processed`, `job_sent_to_dlq`, `job_timed_out`, `job_type_not_allowed`, `memory_limit_exceeded`.
- **`app/Modules/Operations/Resources/lang/tr/rate_limit.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `rate_limit` çeviri alanındaki (`rate_limit.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `exceeded`.
- **`app/Modules/Operations/Resources/lang/tr/seed.php`** (136 satır, ~97 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `seed` çeviri alanındaki (`seed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badges`, `pioneer`, `description`, `name`, `categories`, `general`.
- **`app/Modules/Operations/Resources/lang/tr/validation.php`** (60 satır, ~52 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `validation` çeviri alanındaki (`validation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `alpha`, `alpha_numeric`, `birthday_future`, `birthday_invalid`, `boolean`, `confirmed`.

### Eklenti `AdultContentPlugin` Sözlükleri (`app/Plugins/AdultContentPlugin/Resources/lang/`)
- **`app/Plugins/AdultContentPlugin/Resources/lang/de/adult_content.php`** (16 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `adult_content` çeviri alanındaki (`adult_content.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `restricted_title`, `guest_notice`, `birthday_missing_notice`, `underage_notice`, `generic_notice`, `content_hidden`.
- **`app/Plugins/AdultContentPlugin/Resources/lang/en/adult_content.php`** (16 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `adult_content` çeviri alanındaki (`adult_content.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `restricted_title`, `guest_notice`, `birthday_missing_notice`, `underage_notice`, `generic_notice`, `content_hidden`.
- **`app/Plugins/AdultContentPlugin/Resources/lang/tr/adult_content.php`** (16 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `adult_content` çeviri alanındaki (`adult_content.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `restricted_title`, `guest_notice`, `birthday_missing_notice`, `underage_notice`, `generic_notice`, `content_hidden`.

### Eklenti `AiAssistantPlugin` Sözlükleri (`app/Plugins/AiAssistantPlugin/Resources/lang/`)
- **`app/Plugins/AiAssistantPlugin/Resources/lang/de/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_assistant`, `api_key`, `api_key_saved`, `author`, `auto_tag_enabled`, `description`.
- **`app/Plugins/AiAssistantPlugin/Resources/lang/en/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_assistant`, `api_key`, `api_key_saved`, `author`, `auto_tag_enabled`, `description`.
- **`app/Plugins/AiAssistantPlugin/Resources/lang/tr/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_assistant`, `api_key`, `api_key_saved`, `author`, `auto_tag_enabled`, `description`.

### Eklenti `AiModeratorPlugin` Sözlükleri (`app/Plugins/AiModeratorPlugin/Resources/lang/`)
- **`app/Plugins/AiModeratorPlugin/Resources/lang/de/ai_moderation.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `ai_moderation` çeviri alanındaki (`ai_moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `verdict_approved`, `verdict_flagged`, `verdict_quarantined`, `verdict_rejected`, `quarantine_resolved`, `feedback_saved`.
- **`app/Plugins/AiModeratorPlugin/Resources/lang/de/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_moderator`, `analysis_flagged`, `analysis_passed`, `author`, `auto_quarantine`, `confidence`.
- **`app/Plugins/AiModeratorPlugin/Resources/lang/en/ai_moderation.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `ai_moderation` çeviri alanındaki (`ai_moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `verdict_approved`, `verdict_flagged`, `verdict_quarantined`, `verdict_rejected`, `quarantine_resolved`, `feedback_saved`.
- **`app/Plugins/AiModeratorPlugin/Resources/lang/en/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_moderator`, `analysis_flagged`, `analysis_passed`, `author`, `auto_quarantine`, `confidence`.
- **`app/Plugins/AiModeratorPlugin/Resources/lang/tr/ai_moderation.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `ai_moderation` çeviri alanındaki (`ai_moderation.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `verdict_approved`, `verdict_flagged`, `verdict_quarantined`, `verdict_rejected`, `quarantine_resolved`, `feedback_saved`.
- **`app/Plugins/AiModeratorPlugin/Resources/lang/tr/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_moderator`, `analysis_flagged`, `analysis_passed`, `author`, `auto_quarantine`, `confidence`.

### Eklenti `AnalyticsDashboardPlugin` Sözlükleri (`app/Plugins/AnalyticsDashboardPlugin/Resources/lang/`)
- **`app/Plugins/AnalyticsDashboardPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `analytics_dashboard`, `author`, `description`, `name`.
- **`app/Plugins/AnalyticsDashboardPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `analytics_dashboard`, `author`, `description`, `name`.
- **`app/Plugins/AnalyticsDashboardPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `analytics_dashboard`, `author`, `description`, `name`.

### Eklenti `AniListPlugin` Sözlükleri (`app/Plugins/AniListPlugin/Resources/lang/`)
- **`app/Plugins/AniListPlugin/Resources/lang/de/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anilist`, `name`, `description`, `author`, `sync_now`, `sync_success`.
- **`app/Plugins/AniListPlugin/Resources/lang/en/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anilist`, `name`, `description`, `author`, `sync_now`, `sync_success`.
- **`app/Plugins/AniListPlugin/Resources/lang/tr/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anilist`, `name`, `description`, `author`, `sync_now`, `sync_success`.

### Eklenti `AnimeEmotesPlugin` Sözlükleri (`app/Plugins/AnimeEmotesPlugin/Resources/lang/`)
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/de/anime_emotes.php`** (72 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `anime_emotes` çeviri alanındaki (`anime_emotes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `create_title`, `edit_title`, `form_desc`, `categories_title`.
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/de/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anime_emotes`, `name`, `author`, `description`.
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/en/anime_emotes.php`** (72 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `anime_emotes` çeviri alanındaki (`anime_emotes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `create_title`, `edit_title`, `form_desc`, `categories_title`.
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/en/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anime_emotes`, `name`, `author`, `description`.
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/tr/anime_emotes.php`** (72 satır, ~65 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `anime_emotes` çeviri alanındaki (`anime_emotes.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `create_title`, `edit_title`, `form_desc`, `categories_title`.
- **`app/Plugins/AnimeEmotesPlugin/Resources/lang/tr/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anime_emotes`, `name`, `author`, `description`.

### Eklenti `AnnouncementPlugin` Sözlükleri (`app/Plugins/AnnouncementPlugin/Resources/lang/`)
- **`app/Plugins/AnnouncementPlugin/Resources/lang/de/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `announcements`, `active`, `active_help`, `active_label`, `audience_all`.
- **`app/Plugins/AnnouncementPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `announcement`, `author`, `description`, `name`.
- **`app/Plugins/AnnouncementPlugin/Resources/lang/en/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `announcements`, `active`, `active_help`, `active_label`, `audience_all`.
- **`app/Plugins/AnnouncementPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `announcement`, `author`, `description`, `name`.
- **`app/Plugins/AnnouncementPlugin/Resources/lang/tr/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `announcements`, `active`, `active_help`, `active_label`, `audience_all`.
- **`app/Plugins/AnnouncementPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `announcement`, `author`, `description`, `name`.

### Eklenti `AntiSpamPlugin` Sözlükleri (`app/Plugins/AntiSpamPlugin/Resources/lang/`)
- **`app/Plugins/AntiSpamPlugin/Resources/lang/de/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `antispam`, `abuse_detection_help`, `abuse_threshold`, `captcha_driver`, `captcha_gd2`.
- **`app/Plugins/AntiSpamPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anti_spam`, `author`, `description`, `name`.
- **`app/Plugins/AntiSpamPlugin/Resources/lang/en/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `antispam`, `abuse_detection_help`, `abuse_threshold`, `captcha_driver`, `captcha_gd2`.
- **`app/Plugins/AntiSpamPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anti_spam`, `author`, `description`, `name`.
- **`app/Plugins/AntiSpamPlugin/Resources/lang/tr/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `antispam`, `abuse_detection_help`, `abuse_threshold`, `captcha_driver`, `captcha_gd2`.
- **`app/Plugins/AntiSpamPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `anti_spam`, `author`, `description`, `name`.

### Eklenti `AttachmentPlugin` Sözlükleri (`app/Plugins/AttachmentPlugin/Resources/lang/`)
- **`app/Plugins/AttachmentPlugin/Resources/lang/de/admin.php`** (52 satır, ~41 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `media`, `clean_orphans`, `clean_success`, `confirm_delete`, `delete_file`.
- **`app/Plugins/AttachmentPlugin/Resources/lang/de/plugins.php`** (44 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `attachment`, `admin_subtitle`, `admin_title`, `allowed_extensions`, `allowed_extensions_help`, `attached_files`.
- **`app/Plugins/AttachmentPlugin/Resources/lang/en/admin.php`** (52 satır, ~41 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `media`, `clean_orphans`, `clean_success`, `confirm_delete`, `delete_file`.
- **`app/Plugins/AttachmentPlugin/Resources/lang/en/plugins.php`** (44 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `attachment`, `admin_subtitle`, `admin_title`, `allowed_extensions`, `allowed_extensions_help`, `attached_files`.
- **`app/Plugins/AttachmentPlugin/Resources/lang/tr/admin.php`** (52 satır, ~41 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `media`, `clean_orphans`, `clean_success`, `confirm_delete`, `delete_file`.
- **`app/Plugins/AttachmentPlugin/Resources/lang/tr/plugins.php`** (44 satır, ~36 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `attachment`, `admin_subtitle`, `admin_title`, `allowed_extensions`, `allowed_extensions_help`, `attached_files`.

### Eklenti `BadgePlugin` Sözlükleri (`app/Plugins/BadgePlugin/Resources/lang/`)
- **`app/Plugins/BadgePlugin/Resources/lang/de/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `badges`, `active_badges`, `confirm_delete`, `create_badge`, `description`.
- **`app/Plugins/BadgePlugin/Resources/lang/de/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `author`, `description`, `name`, `rule_reason`, `recalculated`.
- **`app/Plugins/BadgePlugin/Resources/lang/en/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `badges`, `active_badges`, `confirm_delete`, `create_badge`, `description`.
- **`app/Plugins/BadgePlugin/Resources/lang/en/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `author`, `description`, `name`, `rule_reason`, `recalculated`.
- **`app/Plugins/BadgePlugin/Resources/lang/tr/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `badges`, `active_badges`, `confirm_delete`, `create_badge`, `description`.
- **`app/Plugins/BadgePlugin/Resources/lang/tr/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `badge`, `author`, `description`, `name`, `rule_reason`, `recalculated`.

### Eklenti `BlogPlugin` Sözlükleri (`app/Plugins/BlogPlugin/Resources/lang/`)
- **`app/Plugins/BlogPlugin/Resources/lang/de/admin.php`** (17 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `title`, `menu`, `overview`, `posts`, `categories`.
- **`app/Plugins/BlogPlugin/Resources/lang/de/blog.php`** (314 satır, ~292 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `blog` çeviri alanındaki (`blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_generated`, `ai_generated_desc`, `read_more`, `nav`, `blog`, `my_articles`.
- **`app/Plugins/BlogPlugin/Resources/lang/de/permissions.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `groups`, `blog`, `view`, `create`, `edit`, `edit_any`.
- **`app/Plugins/BlogPlugin/Resources/lang/de/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `name`, `author`, `description`.
- **`app/Plugins/BlogPlugin/Resources/lang/en/admin.php`** (17 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `title`, `menu`, `overview`, `posts`, `categories`.
- **`app/Plugins/BlogPlugin/Resources/lang/en/blog.php`** (314 satır, ~292 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `blog` çeviri alanındaki (`blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_generated`, `ai_generated_desc`, `read_more`, `nav`, `blog`, `my_articles`.
- **`app/Plugins/BlogPlugin/Resources/lang/en/permissions.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `groups`, `blog`, `view`, `create`, `edit`, `edit_any`.
- **`app/Plugins/BlogPlugin/Resources/lang/en/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `name`, `author`, `description`.
- **`app/Plugins/BlogPlugin/Resources/lang/tr/admin.php`** (17 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `title`, `menu`, `overview`, `posts`, `categories`.
- **`app/Plugins/BlogPlugin/Resources/lang/tr/blog.php`** (314 satır, ~292 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `blog` çeviri alanındaki (`blog.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `ai_generated`, `ai_generated_desc`, `read_more`, `nav`, `blog`, `my_articles`.
- **`app/Plugins/BlogPlugin/Resources/lang/tr/permissions.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `permissions` çeviri alanındaki (`permissions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `groups`, `blog`, `view`, `create`, `edit`, `edit_any`.
- **`app/Plugins/BlogPlugin/Resources/lang/tr/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `blog`, `name`, `author`, `description`.

### Eklenti `BookmarksPlugin` Sözlükleri (`app/Plugins/BookmarksPlugin/Resources/lang/`)
- **`app/Plugins/BookmarksPlugin/Resources/lang/de/bookmarks.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `bookmarks` çeviri alanındaki (`bookmarks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/BookmarksPlugin/Resources/lang/en/bookmarks.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `bookmarks` çeviri alanındaki (`bookmarks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/BookmarksPlugin/Resources/lang/tr/bookmarks.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `bookmarks` çeviri alanındaki (`bookmarks.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `ContentShieldPlugin` Sözlükleri (`app/Plugins/ContentShieldPlugin/Resources/lang/`)
- **`app/Plugins/ContentShieldPlugin/Resources/lang/de/content_shield.php`** (93 satır, ~86 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `content_shield` çeviri alanındaki (`content_shield.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `rules_title`, `rules_desc`, `whitelist_title`, `whitelist_desc`.
- **`app/Plugins/ContentShieldPlugin/Resources/lang/de/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `content_shield`, `name`, `author`, `description`.
- **`app/Plugins/ContentShieldPlugin/Resources/lang/en/content_shield.php`** (93 satır, ~86 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `content_shield` çeviri alanındaki (`content_shield.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `rules_title`, `rules_desc`, `whitelist_title`, `whitelist_desc`.
- **`app/Plugins/ContentShieldPlugin/Resources/lang/en/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `content_shield`, `name`, `author`, `description`.
- **`app/Plugins/ContentShieldPlugin/Resources/lang/tr/content_shield.php`** (93 satır, ~86 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `content_shield` çeviri alanındaki (`content_shield.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `admin_title`, `admin_desc`, `rules_title`, `rules_desc`, `whitelist_title`, `whitelist_desc`.
- **`app/Plugins/ContentShieldPlugin/Resources/lang/tr/plugins.php`** (12 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `content_shield`, `name`, `author`, `description`.

### Eklenti `DataSaverPlugin` Sözlükleri (`app/Plugins/DataSaverPlugin/Resources/lang/`)
- **`app/Plugins/DataSaverPlugin/Resources/lang/de/data_saver.php`** (34 satır, ~27 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `data_saver` çeviri alanındaki (`data_saver.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `name`, `description`, `author`, `level_off`, `level_low`, `level_medium`.
- **`app/Plugins/DataSaverPlugin/Resources/lang/en/data_saver.php`** (34 satır, ~27 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `data_saver` çeviri alanındaki (`data_saver.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `name`, `description`, `author`, `level_off`, `level_low`, `level_medium`.
- **`app/Plugins/DataSaverPlugin/Resources/lang/tr/data_saver.php`** (34 satır, ~27 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `data_saver` çeviri alanındaki (`data_saver.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `name`, `description`, `author`, `level_off`, `level_low`, `level_medium`.

### Eklenti `DirectMessagePlugin` Sözlükleri (`app/Plugins/DirectMessagePlugin/Resources/lang/`)
- **`app/Plugins/DirectMessagePlugin/Resources/lang/de/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `direct_message`, `author`, `cannot_message_self`, `chat_title`, `description`, `message_sent`.
- **`app/Plugins/DirectMessagePlugin/Resources/lang/en/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `direct_message`, `author`, `cannot_message_self`, `chat_title`, `description`, `message_sent`.
- **`app/Plugins/DirectMessagePlugin/Resources/lang/tr/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `direct_message`, `author`, `cannot_message_self`, `chat_title`, `description`, `message_sent`.

### Eklenti `DiscordTelegramNotifierPlugin` Sözlükleri (`app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/`)
- **`app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/de/plugins.php`** (30 satır, ~21 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bot_notifier`, `author`, `description`, `discord_enabled`, `discord_integration`, `discord_webhook`.
- **`app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/en/plugins.php`** (30 satır, ~21 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bot_notifier`, `author`, `description`, `discord_enabled`, `discord_integration`, `discord_webhook`.
- **`app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/tr/plugins.php`** (30 satır, ~21 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `bot_notifier`, `author`, `description`, `discord_enabled`, `discord_integration`, `discord_webhook`.

### Eklenti `DiscoveryFeedPlugin` Sözlükleri (`app/Plugins/DiscoveryFeedPlugin/Resources/lang/`)
- **`app/Plugins/DiscoveryFeedPlugin/Resources/lang/de/discovery_feed.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `discovery_feed` çeviri alanındaki (`discovery_feed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/DiscoveryFeedPlugin/Resources/lang/en/discovery_feed.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `discovery_feed` çeviri alanındaki (`discovery_feed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/DiscoveryFeedPlugin/Resources/lang/tr/discovery_feed.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `discovery_feed` çeviri alanındaki (`discovery_feed.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `EpisodeDiscussionPlugin` Sözlükleri (`app/Plugins/EpisodeDiscussionPlugin/Resources/lang/`)
- **`app/Plugins/EpisodeDiscussionPlugin/Resources/lang/de/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `episode_discussion`, `name`, `description`, `author`, `episode`, `airing_today`.
- **`app/Plugins/EpisodeDiscussionPlugin/Resources/lang/en/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `episode_discussion`, `name`, `description`, `author`, `episode`, `airing_today`.
- **`app/Plugins/EpisodeDiscussionPlugin/Resources/lang/tr/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `episode_discussion`, `name`, `description`, `author`, `episode`, `airing_today`.

### Eklenti `ForumOverviewPlugin` Sözlükleri (`app/Plugins/ForumOverviewPlugin/Resources/lang/`)
- **`app/Plugins/ForumOverviewPlugin/Resources/lang/de/plugins.php`** (129 satır, ~116 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `forum_overview`, `name`, `title`, `author`, `description`, `admin_title`.
- **`app/Plugins/ForumOverviewPlugin/Resources/lang/en/plugins.php`** (129 satır, ~116 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `forum_overview`, `name`, `title`, `author`, `description`, `admin_title`.
- **`app/Plugins/ForumOverviewPlugin/Resources/lang/tr/plugins.php`** (129 satır, ~116 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `forum_overview`, `name`, `title`, `author`, `description`, `admin_title`.

### Eklenti `HoneypotAuthPlugin` Sözlükleri (`app/Plugins/HoneypotAuthPlugin/Resources/lang/`)
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/de/admin.php`** (23 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `honeypot`, `clear_logs`, `confirm_clear`, `detected_at`, `ip_address`.
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/de/plugins.php`** (12 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `honeypot`, `author`, `name`.
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/en/admin.php`** (23 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `honeypot`, `clear_logs`, `confirm_clear`, `detected_at`, `ip_address`.
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/en/plugins.php`** (12 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `honeypot`, `author`, `name`.
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/tr/admin.php`** (23 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `honeypot`, `clear_logs`, `confirm_clear`, `detected_at`, `ip_address`.
- **`app/Plugins/HoneypotAuthPlugin/Resources/lang/tr/plugins.php`** (12 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `honeypot`, `author`, `name`.

### Eklenti `KitsuPlugin` Sözlükleri (`app/Plugins/KitsuPlugin/Resources/lang/`)
- **`app/Plugins/KitsuPlugin/Resources/lang/de/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `kitsu`, `name`, `description`, `author`, `sync_now`, `sync_success`.
- **`app/Plugins/KitsuPlugin/Resources/lang/en/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `kitsu`, `name`, `description`, `author`, `sync_now`, `sync_success`.
- **`app/Plugins/KitsuPlugin/Resources/lang/tr/plugins.php`** (15 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `kitsu`, `name`, `description`, `author`, `sync_now`, `sync_success`.

### Eklenti `KnowledgeBasePlugin` Sözlükleri (`app/Plugins/KnowledgeBasePlugin/Resources/lang/`)
- **`app/Plugins/KnowledgeBasePlugin/Resources/lang/de/knowledge_base.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `knowledge_base` çeviri alanındaki (`knowledge_base.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/KnowledgeBasePlugin/Resources/lang/en/knowledge_base.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `knowledge_base` çeviri alanındaki (`knowledge_base.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/KnowledgeBasePlugin/Resources/lang/tr/knowledge_base.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `knowledge_base` çeviri alanındaki (`knowledge_base.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `LiveInteractionsPlugin` Sözlükleri (`app/Plugins/LiveInteractionsPlugin/Resources/lang/`)
- **`app/Plugins/LiveInteractionsPlugin/Resources/lang/de/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `live_interactions`, `author`, `description`, `name`, `readers`, `typing`.
- **`app/Plugins/LiveInteractionsPlugin/Resources/lang/en/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `live_interactions`, `author`, `description`, `name`, `readers`, `typing`.
- **`app/Plugins/LiveInteractionsPlugin/Resources/lang/tr/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `live_interactions`, `author`, `description`, `name`, `readers`, `typing`.

### Eklenti `LoreArchivePlugin` Sözlükleri (`app/Plugins/LoreArchivePlugin/Resources/lang/`)
- **`app/Plugins/LoreArchivePlugin/Resources/lang/de/plugins.php`** (22 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `lore`, `name`, `description`, `author`, `title`, `unavailable`.
- **`app/Plugins/LoreArchivePlugin/Resources/lang/en/plugins.php`** (22 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `lore`, `name`, `description`, `author`, `title`, `unavailable`.
- **`app/Plugins/LoreArchivePlugin/Resources/lang/tr/plugins.php`** (22 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `lore`, `name`, `description`, `author`, `title`, `unavailable`.

### Eklenti `MailTesterPlugin` Sözlükleri (`app/Plugins/MailTesterPlugin/Resources/lang/`)
- **`app/Plugins/MailTesterPlugin/Resources/lang/de/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `mail_test`, `driver`, `encryption`, `from_address`, `host`.
- **`app/Plugins/MailTesterPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mail_tester`, `author`, `description`, `name`.
- **`app/Plugins/MailTesterPlugin/Resources/lang/en/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `mail_test`, `driver`, `encryption`, `from_address`, `host`.
- **`app/Plugins/MailTesterPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mail_tester`, `author`, `description`, `name`.
- **`app/Plugins/MailTesterPlugin/Resources/lang/tr/admin.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `mail_test`, `driver`, `encryption`, `from_address`, `host`.
- **`app/Plugins/MailTesterPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mail_tester`, `author`, `description`, `name`.

### Eklenti `MediaDiscoveryPlugin` Sözlükleri (`app/Plugins/MediaDiscoveryPlugin/Resources/lang/`)
- **`app/Plugins/MediaDiscoveryPlugin/Resources/lang/de/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `media_discovery`, `name`, `description`, `author`, `tags`, `include_tags`.
- **`app/Plugins/MediaDiscoveryPlugin/Resources/lang/en/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `media_discovery`, `name`, `description`, `author`, `tags`, `include_tags`.
- **`app/Plugins/MediaDiscoveryPlugin/Resources/lang/tr/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `media_discovery`, `name`, `description`, `author`, `tags`, `include_tags`.

### Eklenti `MediaLibraryPlugin` Sözlükleri (`app/Plugins/MediaLibraryPlugin/Resources/lang/`)
- **`app/Plugins/MediaLibraryPlugin/Resources/lang/de/media.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`app/Plugins/MediaLibraryPlugin/Resources/lang/en/media.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.
- **`app/Plugins/MediaLibraryPlugin/Resources/lang/tr/media.php`** (6 satır, ~0 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `media` çeviri alanındaki (`media.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar.

### Eklenti `MentionPlugin` Sözlükleri (`app/Plugins/MentionPlugin/Resources/lang/`)
- **`app/Plugins/MentionPlugin/Resources/lang/de/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mention`, `author`, `description`, `mentioned_notification`, `name`.
- **`app/Plugins/MentionPlugin/Resources/lang/en/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mention`, `author`, `description`, `mentioned_notification`, `name`.
- **`app/Plugins/MentionPlugin/Resources/lang/tr/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mention`, `author`, `description`, `mentioned_notification`, `name`.

### Eklenti `MiniReviewPlugin` Sözlükleri (`app/Plugins/MiniReviewPlugin/Resources/lang/`)
- **`app/Plugins/MiniReviewPlugin/Resources/lang/de/plugins.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `minireview`, `name`, `description`, `author`, `score`, `pros`.
- **`app/Plugins/MiniReviewPlugin/Resources/lang/en/plugins.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `minireview`, `name`, `description`, `author`, `score`, `pros`.
- **`app/Plugins/MiniReviewPlugin/Resources/lang/tr/plugins.php`** (19 satır, ~11 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `minireview`, `name`, `description`, `author`, `score`, `pros`.

### Eklenti `MultiLanguageContentPlugin` Sözlükleri (`app/Plugins/MultiLanguageContentPlugin/Resources/lang/`)
- **`app/Plugins/MultiLanguageContentPlugin/Resources/lang/de/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `multi_lang_content`, `name`, `description`, `author`, `settings_title`, `category_tabs_title`.
- **`app/Plugins/MultiLanguageContentPlugin/Resources/lang/en/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `multi_lang_content`, `name`, `description`, `author`, `settings_title`, `category_tabs_title`.
- **`app/Plugins/MultiLanguageContentPlugin/Resources/lang/tr/plugins.php`** (21 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `multi_lang_content`, `name`, `description`, `author`, `settings_title`, `category_tabs_title`.

### Eklenti `MyAnimeListPlugin` Sözlükleri (`app/Plugins/MyAnimeListPlugin/Resources/lang/`)
- **`app/Plugins/MyAnimeListPlugin/Resources/lang/de/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mal`, `admin_subtitle`, `admin_title`, `anime`, `anime_favorites_title`, `author`.
- **`app/Plugins/MyAnimeListPlugin/Resources/lang/en/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mal`, `admin_subtitle`, `admin_title`, `anime`, `anime_favorites_title`, `author`.
- **`app/Plugins/MyAnimeListPlugin/Resources/lang/tr/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `mal`, `admin_subtitle`, `admin_title`, `anime`, `anime_favorites_title`, `author`.

### Eklenti `NewsletterPlugin` Sözlükleri (`app/Plugins/NewsletterPlugin/Resources/lang/`)
- **`app/Plugins/NewsletterPlugin/Resources/lang/de/plugins.php`** (39 satır, ~30 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `newsletter`, `active_subscribers`, `admin_subtitle`, `admin_title`, `audience`, `audience_all`.
- **`app/Plugins/NewsletterPlugin/Resources/lang/en/plugins.php`** (39 satır, ~30 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `newsletter`, `active_subscribers`, `admin_subtitle`, `admin_title`, `audience`, `audience_all`.
- **`app/Plugins/NewsletterPlugin/Resources/lang/tr/plugins.php`** (39 satır, ~30 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `newsletter`, `active_subscribers`, `admin_subtitle`, `admin_title`, `audience`, `audience_all`.

### Eklenti `OAuthPlugins` Sözlükleri (`app/Plugins/OAuthPlugins/Resources/lang/`)
- **`app/Plugins/OAuthPlugins/Resources/lang/de/plugins.php`** (27 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `oauth`, `admin_title`, `api_credentials`, `author`, `client_id`, `client_secret`.
- **`app/Plugins/OAuthPlugins/Resources/lang/en/plugins.php`** (27 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `oauth`, `admin_title`, `api_credentials`, `author`, `client_id`, `client_secret`.
- **`app/Plugins/OAuthPlugins/Resources/lang/tr/plugins.php`** (27 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `oauth`, `admin_title`, `api_credentials`, `author`, `client_id`, `client_secret`.

### Eklenti `PageBuilderPlugin` Sözlükleri (`app/Plugins/PageBuilderPlugin/Resources/lang/`)
- **`app/Plugins/PageBuilderPlugin/Resources/lang/de/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `custom_pages`, `add_page`, `edit_page`, `subtitle`, `title`.
- **`app/Plugins/PageBuilderPlugin/Resources/lang/de/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_builder`, `add_subtitle`, `author`, `confirm_delete`, `content`, `create_page`.
- **`app/Plugins/PageBuilderPlugin/Resources/lang/en/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `custom_pages`, `add_page`, `edit_page`, `subtitle`, `title`.
- **`app/Plugins/PageBuilderPlugin/Resources/lang/en/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_builder`, `add_subtitle`, `author`, `confirm_delete`, `content`, `create_page`.
- **`app/Plugins/PageBuilderPlugin/Resources/lang/tr/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `custom_pages`, `add_page`, `edit_page`, `subtitle`, `title`.
- **`app/Plugins/PageBuilderPlugin/Resources/lang/tr/plugins.php`** (31 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `page_builder`, `add_subtitle`, `author`, `confirm_delete`, `content`, `create_page`.

### Eklenti `PollPlugin` Sözlükleri (`app/Plugins/PollPlugin/Resources/lang/`)
- **`app/Plugins/PollPlugin/Resources/lang/de/admin.php`** (29 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `polls`, `add_option`, `closed`, `confirm_close`, `confirm_delete`.
- **`app/Plugins/PollPlugin/Resources/lang/de/plugins.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `poll`, `allow_multiple`, `author`, `create_poll`, `description`, `name`.
- **`app/Plugins/PollPlugin/Resources/lang/de/polls.php`** (95 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `polls` çeviri alanındaki (`polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `validation`, `poll_expired`, `too_many_choices`, `revote_not_allowed`, `question_required`, `options_count`.
- **`app/Plugins/PollPlugin/Resources/lang/en/admin.php`** (29 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `polls`, `add_option`, `closed`, `confirm_close`, `confirm_delete`.
- **`app/Plugins/PollPlugin/Resources/lang/en/plugins.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `poll`, `allow_multiple`, `author`, `create_poll`, `description`, `name`.
- **`app/Plugins/PollPlugin/Resources/lang/en/polls.php`** (95 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `polls` çeviri alanındaki (`polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `validation`, `poll_expired`, `too_many_choices`, `revote_not_allowed`, `question_required`, `options_count`.
- **`app/Plugins/PollPlugin/Resources/lang/tr/admin.php`** (29 satır, ~18 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `polls`, `add_option`, `closed`, `confirm_close`, `confirm_delete`.
- **`app/Plugins/PollPlugin/Resources/lang/tr/plugins.php`** (27 satır, ~16 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `poll`, `allow_multiple`, `author`, `create_poll`, `description`, `name`.
- **`app/Plugins/PollPlugin/Resources/lang/tr/polls.php`** (95 satır, ~85 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `polls` çeviri alanındaki (`polls.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `validation`, `poll_expired`, `too_many_choices`, `revote_not_allowed`, `question_required`, `options_count`.

### Eklenti `ProfileDecorationPlugin` Sözlükleri (`app/Plugins/ProfileDecorationPlugin/Resources/lang/`)
- **`app/Plugins/ProfileDecorationPlugin/Resources/lang/de/plugins.php`** (30 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_decoration`, `add_frame`, `admin_subtitle`, `admin_title`, `any_role`, `asset_path`.
- **`app/Plugins/ProfileDecorationPlugin/Resources/lang/en/plugins.php`** (30 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_decoration`, `add_frame`, `admin_subtitle`, `admin_title`, `any_role`, `asset_path`.
- **`app/Plugins/ProfileDecorationPlugin/Resources/lang/tr/plugins.php`** (30 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `profile_decoration`, `add_frame`, `admin_subtitle`, `admin_title`, `any_role`, `asset_path`.

### Eklenti `ProfileVisitorsPlugin` Sözlükleri (`app/Plugins/ProfileVisitorsPlugin/Resources/lang/`)
- **`app/Plugins/ProfileVisitorsPlugin/Resources/lang/de/visitors.php`** (10 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `visitors` çeviri alanındaki (`visitors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `empty`, `count`.
- **`app/Plugins/ProfileVisitorsPlugin/Resources/lang/en/visitors.php`** (10 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `visitors` çeviri alanındaki (`visitors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `empty`, `count`.
- **`app/Plugins/ProfileVisitorsPlugin/Resources/lang/tr/visitors.php`** (10 satır, ~3 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `visitors` çeviri alanındaki (`visitors.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `empty`, `count`.

### Eklenti `PwaPlugin` Sözlükleri (`app/Plugins/PwaPlugin/Resources/lang/`)
- **`app/Plugins/PwaPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `pwa`, `author`, `description`, `name`.
- **`app/Plugins/PwaPlugin/Resources/lang/de/pwa.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `pwa` çeviri alanındaki (`pwa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `offline_banner`, `sync_success`, `sync_failed`, `storage_healthy`, `storage_warning`, `install_prompt`.
- **`app/Plugins/PwaPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `pwa`, `author`, `description`, `name`.
- **`app/Plugins/PwaPlugin/Resources/lang/en/pwa.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `pwa` çeviri alanındaki (`pwa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `offline_banner`, `sync_success`, `sync_failed`, `storage_healthy`, `storage_warning`, `install_prompt`.
- **`app/Plugins/PwaPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `pwa`, `author`, `description`, `name`.
- **`app/Plugins/PwaPlugin/Resources/lang/tr/pwa.php`** (13 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `pwa` çeviri alanındaki (`pwa.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `offline_banner`, `sync_success`, `sync_failed`, `storage_healthy`, `storage_warning`, `install_prompt`.

### Eklenti `RealtimeLiveStreamPlugin` Sözlükleri (`app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/`)
- **`app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/de/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `realtime_stream`, `author`, `connected`, `description`, `disconnected`, `name`.
- **`app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/en/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `realtime_stream`, `author`, `connected`, `description`, `disconnected`, `name`.
- **`app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/tr/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `realtime_stream`, `author`, `connected`, `description`, `disconnected`, `name`.

### Eklenti `ReputationContentConcealPlugin` Sözlükleri (`app/Plugins/ReputationContentConcealPlugin/Resources/lang/`)
- **`app/Plugins/ReputationContentConcealPlugin/Resources/lang/de/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_conceal`, `admin_subtitle`, `admin_title`, `author`, `default_min_score`, `default_min_score_help`.
- **`app/Plugins/ReputationContentConcealPlugin/Resources/lang/en/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_conceal`, `admin_subtitle`, `admin_title`, `author`, `default_min_score`, `default_min_score_help`.
- **`app/Plugins/ReputationContentConcealPlugin/Resources/lang/tr/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_conceal`, `admin_subtitle`, `admin_title`, `author`, `default_min_score`, `default_min_score_help`.

### Eklenti `ReputationStorePlugin` Sözlükleri (`app/Plugins/ReputationStorePlugin/Resources/lang/`)
- **`app/Plugins/ReputationStorePlugin/Resources/lang/de/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_store`, `author`, `description`, `name`, `insufficient_points`, `item_not_found`.
- **`app/Plugins/ReputationStorePlugin/Resources/lang/en/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_store`, `author`, `description`, `name`, `insufficient_points`, `item_not_found`.
- **`app/Plugins/ReputationStorePlugin/Resources/lang/tr/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `reputation_store`, `author`, `description`, `name`, `insufficient_points`, `item_not_found`.

### Eklenti `RichEditorPlugin` Sözlükleri (`app/Plugins/RichEditorPlugin/Resources/lang/`)
- **`app/Plugins/RichEditorPlugin/Resources/lang/de/plugins.php`** (120 satır, ~111 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `rich_editor`, `align`, `align_center`, `align_justify`, `align_left`, `align_right`.
- **`app/Plugins/RichEditorPlugin/Resources/lang/en/plugins.php`** (120 satır, ~111 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `rich_editor`, `align`, `align_center`, `align_justify`, `align_left`, `align_right`.
- **`app/Plugins/RichEditorPlugin/Resources/lang/tr/plugins.php`** (120 satır, ~111 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `rich_editor`, `align`, `align_center`, `align_justify`, `align_left`, `align_right`.

### Eklenti `SavedSearchPlugin` Sözlükleri (`app/Plugins/SavedSearchPlugin/Resources/lang/`)
- **`app/Plugins/SavedSearchPlugin/Resources/lang/de/saved_search.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `saved_search` çeviri alanındaki (`saved_search.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/SavedSearchPlugin/Resources/lang/en/saved_search.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `saved_search` çeviri alanındaki (`saved_search.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/SavedSearchPlugin/Resources/lang/tr/saved_search.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `saved_search` çeviri alanındaki (`saved_search.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `SceneFinderPlugin` Sözlükleri (`app/Plugins/SceneFinderPlugin/Resources/lang/`)
- **`app/Plugins/SceneFinderPlugin/Resources/lang/de/plugins.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `scene_finder`, `name`, `description`, `author`, `upload_hint`, `searching`.
- **`app/Plugins/SceneFinderPlugin/Resources/lang/en/plugins.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `scene_finder`, `name`, `description`, `author`, `upload_hint`, `searching`.
- **`app/Plugins/SceneFinderPlugin/Resources/lang/tr/plugins.php`** (20 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `scene_finder`, `name`, `description`, `author`, `upload_hint`, `searching`.

### Eklenti `SeasonHubPlugin` Sözlükleri (`app/Plugins/SeasonHubPlugin/Resources/lang/`)
- **`app/Plugins/SeasonHubPlugin/Resources/lang/de/season_hub.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `season_hub` çeviri alanındaki (`season_hub.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `schedule_title`, `season_not_found`, `status_watching`, `status_completed`, `status_plan_to_watch`.
- **`app/Plugins/SeasonHubPlugin/Resources/lang/en/season_hub.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `season_hub` çeviri alanındaki (`season_hub.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `schedule_title`, `season_not_found`, `status_watching`, `status_completed`, `status_plan_to_watch`.
- **`app/Plugins/SeasonHubPlugin/Resources/lang/tr/season_hub.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `season_hub` çeviri alanındaki (`season_hub.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `schedule_title`, `season_not_found`, `status_watching`, `status_completed`, `status_plan_to_watch`.

### Eklenti `SecurityEnhancementsPlugin` Sözlükleri (`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/`)
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/de/admin.php`** (33 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `security_center`, `ban_ip`, `banned_at`, `confirm_unban`, `csp_desc`.
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/de/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `security_enhancements`, `author`, `captcha_required`, `description`, `name`, `too_many_attempts`.
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/en/admin.php`** (33 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `security_center`, `ban_ip`, `banned_at`, `confirm_unban`, `csp_desc`.
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/en/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `security_enhancements`, `author`, `captcha_required`, `description`, `name`, `too_many_attempts`.
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/tr/admin.php`** (33 satır, ~22 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `security_center`, `ban_ip`, `banned_at`, `confirm_unban`, `csp_desc`.
- **`app/Plugins/SecurityEnhancementsPlugin/Resources/lang/tr/plugins.php`** (15 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `security_enhancements`, `author`, `captcha_required`, `description`, `name`, `too_many_attempts`.

### Eklenti `SimilarTopicDetectorPlugin` Sözlükleri (`app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/`)
- **`app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/de/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `similar_topics`, `author`, `description`, `found_similar`, `name`, `no_similar_found`.
- **`app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/en/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `similar_topics`, `author`, `description`, `found_similar`, `name`, `no_similar_found`.
- **`app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/tr/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `similar_topics`, `author`, `description`, `found_similar`, `name`, `no_similar_found`.

### Eklenti `SiteSeoPlugin` Sözlükleri (`app/Plugins/SiteSeoPlugin/Resources/lang/`)
- **`app/Plugins/SiteSeoPlugin/Resources/lang/de/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `site_seo`, `admin_subtitle`, `admin_title`, `author`, `canonical_url`, `canonical_url_placeholder`.
- **`app/Plugins/SiteSeoPlugin/Resources/lang/en/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `site_seo`, `admin_subtitle`, `admin_title`, `author`, `canonical_url`, `canonical_url_placeholder`.
- **`app/Plugins/SiteSeoPlugin/Resources/lang/tr/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `site_seo`, `admin_subtitle`, `admin_title`, `author`, `canonical_url`, `canonical_url_placeholder`.

### Eklenti `SocialMediaPlugin` Sözlükleri (`app/Plugins/SocialMediaPlugin/Resources/lang/`)
- **`app/Plugins/SocialMediaPlugin/Resources/lang/de/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `social`, `active_links`, `add`, `add_link`, `confirm_delete`.
- **`app/Plugins/SocialMediaPlugin/Resources/lang/de/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `social_media`, `author`, `description`, `name`, `widget_title`.
- **`app/Plugins/SocialMediaPlugin/Resources/lang/en/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `social`, `active_links`, `add`, `add_link`, `confirm_delete`.
- **`app/Plugins/SocialMediaPlugin/Resources/lang/en/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `social_media`, `author`, `description`, `name`, `widget_title`.
- **`app/Plugins/SocialMediaPlugin/Resources/lang/tr/admin.php`** (43 satır, ~32 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `social`, `active_links`, `add`, `add_link`, `confirm_delete`.
- **`app/Plugins/SocialMediaPlugin/Resources/lang/tr/plugins.php`** (14 satır, ~5 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `social_media`, `author`, `description`, `name`, `widget_title`.

### Eklenti `SocialRelationsPlugin` Sözlükleri (`app/Plugins/SocialRelationsPlugin/Resources/lang/`)
- **`app/Plugins/SocialRelationsPlugin/Resources/lang/de/relations.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `relations` çeviri alanındaki (`relations.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/SocialRelationsPlugin/Resources/lang/en/relations.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `relations` çeviri alanındaki (`relations.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/SocialRelationsPlugin/Resources/lang/tr/relations.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `relations` çeviri alanındaki (`relations.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `SocialSharePlugin` Sözlükleri (`app/Plugins/SocialSharePlugin/Resources/lang/`)
- **`app/Plugins/SocialSharePlugin/Resources/lang/de/share.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `share` çeviri alanındaki (`share.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `whatsapp`, `twitter`, `telegram`, `facebook`, `linkedin`.
- **`app/Plugins/SocialSharePlugin/Resources/lang/en/share.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `share` çeviri alanındaki (`share.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `whatsapp`, `twitter`, `telegram`, `facebook`, `linkedin`.
- **`app/Plugins/SocialSharePlugin/Resources/lang/tr/share.php`** (17 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `share` çeviri alanındaki (`share.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`, `whatsapp`, `twitter`, `telegram`, `facebook`, `linkedin`.

### Eklenti `SpaNavigationPlugin` Sözlükleri (`app/Plugins/SpaNavigationPlugin/Resources/lang/`)
- **`app/Plugins/SpaNavigationPlugin/Resources/lang/de/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spa_navigation`, `admin_subtitle`, `admin_title`, `admin_enable_toggle`, `admin_toggle_help`, `author`.
- **`app/Plugins/SpaNavigationPlugin/Resources/lang/en/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spa_navigation`, `admin_subtitle`, `admin_title`, `admin_enable_toggle`, `admin_toggle_help`, `author`.
- **`app/Plugins/SpaNavigationPlugin/Resources/lang/tr/plugins.php`** (21 satır, ~12 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spa_navigation`, `admin_subtitle`, `admin_title`, `admin_enable_toggle`, `admin_toggle_help`, `author`.

### Eklenti `SpoilerPlugin` Sözlükleri (`app/Plugins/SpoilerPlugin/Resources/lang/`)
- **`app/Plugins/SpoilerPlugin/Resources/lang/de/plugins.php`** (31 satır, ~23 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spoiler`, `name`, `description`, `author`, `btn_title`, `modal_title`.
- **`app/Plugins/SpoilerPlugin/Resources/lang/en/plugins.php`** (31 satır, ~23 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spoiler`, `name`, `description`, `author`, `btn_title`, `modal_title`.
- **`app/Plugins/SpoilerPlugin/Resources/lang/tr/plugins.php`** (31 satır, ~23 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spoiler`, `name`, `description`, `author`, `btn_title`, `modal_title`.

### Eklenti `SpotlightPlugin` Sözlükleri (`app/Plugins/SpotlightPlugin/Resources/lang/`)
- **`app/Plugins/SpotlightPlugin/Resources/lang/de/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `spotlight`, `no_results`, `placeholder`, `quick_jump`, `shortcut_hint`.
- **`app/Plugins/SpotlightPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spotlight`, `author`, `description`, `name`.
- **`app/Plugins/SpotlightPlugin/Resources/lang/en/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `spotlight`, `no_results`, `placeholder`, `quick_jump`, `shortcut_hint`.
- **`app/Plugins/SpotlightPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spotlight`, `author`, `description`, `name`.
- **`app/Plugins/SpotlightPlugin/Resources/lang/tr/admin.php`** (17 satır, ~6 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `spotlight`, `no_results`, `placeholder`, `quick_jump`, `shortcut_hint`.
- **`app/Plugins/SpotlightPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `spotlight`, `author`, `description`, `name`.

### Eklenti `ThreadSeoPlugin` Sözlükleri (`app/Plugins/ThreadSeoPlugin/Resources/lang/`)
- **`app/Plugins/ThreadSeoPlugin/Resources/lang/de/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `thread_seo`, `author`, `description`, `category_canonical_url`, `category_og_image`, `category_preview_description`.
- **`app/Plugins/ThreadSeoPlugin/Resources/lang/en/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `thread_seo`, `author`, `description`, `category_canonical_url`, `category_og_image`, `category_preview_description`.
- **`app/Plugins/ThreadSeoPlugin/Resources/lang/tr/plugins.php`** (33 satır, ~24 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `thread_seo`, `author`, `description`, `category_canonical_url`, `category_og_image`, `category_preview_description`.

### Eklenti `ThreadSubscriptionsPlugin` Sözlükleri (`app/Plugins/ThreadSubscriptionsPlugin/Resources/lang/`)
- **`app/Plugins/ThreadSubscriptionsPlugin/Resources/lang/de/subscriptions.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `subscriptions` çeviri alanındaki (`subscriptions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/ThreadSubscriptionsPlugin/Resources/lang/en/subscriptions.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `subscriptions` çeviri alanındaki (`subscriptions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/ThreadSubscriptionsPlugin/Resources/lang/tr/subscriptions.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `subscriptions` çeviri alanındaki (`subscriptions.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `TierListPlugin` Sözlükleri (`app/Plugins/TierListPlugin/Resources/lang/`)
- **`app/Plugins/TierListPlugin/Resources/lang/de/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `tierlist`, `name`, `description`, `author`, `title`, `unavailable`.
- **`app/Plugins/TierListPlugin/Resources/lang/en/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `tierlist`, `name`, `description`, `author`, `title`, `unavailable`.
- **`app/Plugins/TierListPlugin/Resources/lang/tr/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `tierlist`, `name`, `description`, `author`, `title`, `unavailable`.

### Eklenti `TopicDraftPlugin` Sözlükleri (`app/Plugins/TopicDraftPlugin/Resources/lang/`)
- **`app/Plugins/TopicDraftPlugin/Resources/lang/de/plugins.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `topic_draft`, `admin_subtitle`, `admin_title`, `author`, `autosave_interval`, `autosave_interval_help`.
- **`app/Plugins/TopicDraftPlugin/Resources/lang/en/plugins.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `topic_draft`, `admin_subtitle`, `admin_title`, `author`, `autosave_interval`, `autosave_interval_help`.
- **`app/Plugins/TopicDraftPlugin/Resources/lang/tr/plugins.php`** (24 satır, ~15 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `topic_draft`, `admin_subtitle`, `admin_title`, `author`, `autosave_interval`, `autosave_interval_help`.

### Eklenti `TopicTemplatesPlugin` Sözlükleri (`app/Plugins/TopicTemplatesPlugin/Resources/lang/`)
- **`app/Plugins/TopicTemplatesPlugin/Resources/lang/de/topic_templates.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `topic_templates` çeviri alanındaki (`topic_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/TopicTemplatesPlugin/Resources/lang/en/topic_templates.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `topic_templates` çeviri alanındaki (`topic_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.
- **`app/Plugins/TopicTemplatesPlugin/Resources/lang/tr/topic_templates.php`** (8 satır, ~1 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `topic_templates` çeviri alanındaki (`topic_templates.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `title`.

### Eklenti `TwoFactorAuthPlugin` Sözlükleri (`app/Plugins/TwoFactorAuthPlugin/Resources/lang/`)
- **`app/Plugins/TwoFactorAuthPlugin/Resources/lang/de/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `two_factor`, `author`, `confirm_and_activate`, `description`, `disabled_success`, `enabled_success`.
- **`app/Plugins/TwoFactorAuthPlugin/Resources/lang/en/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `two_factor`, `author`, `confirm_and_activate`, `description`, `disabled_success`, `enabled_success`.
- **`app/Plugins/TwoFactorAuthPlugin/Resources/lang/tr/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `two_factor`, `author`, `confirm_and_activate`, `description`, `disabled_success`, `enabled_success`.

### Eklenti `UserBlockPlugin` Sözlükleri (`app/Plugins/UserBlockPlugin/Resources/lang/`)
- **`app/Plugins/UserBlockPlugin/Resources/lang/de/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `blocks`, `hide_profile`, `hide_profile_help`, `hide_replies`, `hide_replies_help`.
- **`app/Plugins/UserBlockPlugin/Resources/lang/de/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `user_block`, `author`, `blocked_success`, `cannot_block_self`, `description`, `limit_exceeded`.
- **`app/Plugins/UserBlockPlugin/Resources/lang/en/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `blocks`, `hide_profile`, `hide_profile_help`, `hide_replies`, `hide_replies_help`.
- **`app/Plugins/UserBlockPlugin/Resources/lang/en/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `user_block`, `author`, `blocked_success`, `cannot_block_self`, `description`, `limit_exceeded`.
- **`app/Plugins/UserBlockPlugin/Resources/lang/tr/admin.php`** (24 satır, ~13 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `blocks`, `hide_profile`, `hide_profile_help`, `hide_replies`, `hide_replies_help`.
- **`app/Plugins/UserBlockPlugin/Resources/lang/tr/plugins.php`** (18 satır, ~9 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `user_block`, `author`, `blocked_success`, `cannot_block_self`, `description`, `limit_exceeded`.

### Eklenti `VersusPlugin` Sözlükleri (`app/Plugins/VersusPlugin/Resources/lang/`)
- **`app/Plugins/VersusPlugin/Resources/lang/de/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `versus`, `name`, `description`, `author`, `vote`, `votes`.
- **`app/Plugins/VersusPlugin/Resources/lang/en/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `versus`, `name`, `description`, `author`, `vote`, `votes`.
- **`app/Plugins/VersusPlugin/Resources/lang/tr/plugins.php`** (18 satır, ~10 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `versus`, `name`, `description`, `author`, `vote`, `votes`.

### Eklenti `WarningSystemPlugin` Sözlükleri (`app/Plugins/WarningSystemPlugin/Resources/lang/`)
- **`app/Plugins/WarningSystemPlugin/Resources/lang/de/admin.php`** (25 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `warnings`, `add_reason`, `confirm_delete_reason`, `days`, `duration_days`.
- **`app/Plugins/WarningSystemPlugin/Resources/lang/de/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `warning_system`, `author`, `description`, `issued_success`, `name`, `not_found`.
- **`app/Plugins/WarningSystemPlugin/Resources/lang/en/admin.php`** (25 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `warnings`, `add_reason`, `confirm_delete_reason`, `days`, `duration_days`.
- **`app/Plugins/WarningSystemPlugin/Resources/lang/en/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `warning_system`, `author`, `description`, `issued_success`, `name`, `not_found`.
- **`app/Plugins/WarningSystemPlugin/Resources/lang/tr/admin.php`** (25 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `warnings`, `add_reason`, `confirm_delete_reason`, `days`, `duration_days`.
- **`app/Plugins/WarningSystemPlugin/Resources/lang/tr/plugins.php`** (16 satır, ~7 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `warning_system`, `author`, `description`, `issued_success`, `name`, `not_found`.

### Eklenti `WebPushPlugin` Sözlükleri (`app/Plugins/WebPushPlugin/Resources/lang/`)
- **`app/Plugins/WebPushPlugin/Resources/lang/de/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `web_push`, `author`, `default_body`, `default_title`, `description`, `disabled`.
- **`app/Plugins/WebPushPlugin/Resources/lang/en/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `web_push`, `author`, `default_body`, `default_title`, `description`, `disabled`.
- **`app/Plugins/WebPushPlugin/Resources/lang/tr/plugins.php`** (23 satır, ~14 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `web_push`, `author`, `default_body`, `default_title`, `description`, `disabled`.

### Eklenti `WebhookPlugin` Sözlükleri (`app/Plugins/WebhookPlugin/Resources/lang/`)
- **`app/Plugins/WebhookPlugin/Resources/lang/de/admin.php`** (39 satır, ~26 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `webhooks`, `confirm_delete`, `create_webhook`, `edit_webhook`, `events`.
- **`app/Plugins/WebhookPlugin/Resources/lang/de/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `de` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `webhook`, `author`, `description`, `name`.
- **`app/Plugins/WebhookPlugin/Resources/lang/en/admin.php`** (39 satır, ~26 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `webhooks`, `confirm_delete`, `create_webhook`, `edit_webhook`, `events`.
- **`app/Plugins/WebhookPlugin/Resources/lang/en/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `en` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `webhook`, `author`, `description`, `name`.
- **`app/Plugins/WebhookPlugin/Resources/lang/tr/admin.php`** (39 satır, ~26 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `admin` çeviri alanındaki (`admin.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `modules`, `webhooks`, `confirm_delete`, `create_webhook`, `edit_webhook`, `events`.
- **`app/Plugins/WebhookPlugin/Resources/lang/tr/plugins.php`** (13 satır, ~4 çeviri anahtarı)
  - **Ne İşe Yarar**: `tr` dili için `plugins` çeviri alanındaki (`plugins.*`) kullanıcı arayüzü, doğrulama, bildirim ve hata metinlerini doğrudan dizi olarak sağlar. Örnek anahtarlar: `webhook`, `author`, `description`, `name`.

---
