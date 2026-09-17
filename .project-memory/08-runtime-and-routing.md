> Son güncelleme: 2026-09-01

# Çalışma Zamanı ve Rota Sözleşmesi

## Başlatma sırası

1. `public/index.php`, `bootstrap/app.php`yi yükler ve dönen `App` örneğiyle isteği işler.
2. Bootstrap `.env`yi yükler, `Config::load(config/)` çağırır ve `config/providers.php` içindeki sağlayıcıların `register()`/`boot()` metodlarını çalıştırır.
3. `FeatureRegistry::getDefaultInstance()->registerFeatures($container)` ile otonom modüller ve dinamik eklentiler sıfır-konfigürasyonla taranıp container'a bağlanır; `DatabaseServiceProvider` doğrudan modül başlatmaz.
4. `Router` oluşturulur; web ve API rotaları `RouteCatalog` üzerinden çekilir; aktif eklenti filtreleri `FeatureAvailabilityInterface` üzerinden uygulanır.
5. Global pipeline: `ErrorHandlingMiddleware` → `RequestIdMiddleware` → `LocaleMiddleware` → `SecurityHeadersMiddleware` → `DemoModeMiddleware` → `CsrfMiddleware` → global `RateLimiterMiddleware`.
5. API rotaları ek olarak `ApiAuthMiddleware`, `TenantContextMiddleware` ve gerekliyse `ApiPermissionMiddleware`; web korumalı rotaları `RoutePermissionMiddleware` kullanır.

## Servis sağlayıcıları

| Sağlayıcı | Kurduğu alan |
|---|---|
| `LoggingServiceProvider` | Logger ve handler'lar |
| `MailServiceProvider` | Mail driver/SMTP |
| `IntegrationServiceProvider` | Application Contracts → altyapı adapter bağları |
| `DatabaseServiceProvider` | Connection, EntityManager, repository bağları |
| `QueueServiceProvider` | Queue driver, worker/serializer |
| `SearchServiceProvider` | Search engine/manager |
| `MonitoringServiceProvider` | Readiness/metrics |
| `BroadcastServiceProvider` | Realtime/broadcast publisher |
| `AuthServiceProvider` | Auth, policy, principal authorization |

## Rota envanteri

`route_registry.php` değerlendirildiğinde 295 isimli rota vardır. Web path'leri i18n anahtarı ile yerelleştirilebilir; aşağıdaki `Path` fallback slug'dır. API path'leri doğrudandır. `Plugin` doluysa rota yalnızca ilgili eklenti attach edilmişken kaydedilir.

| Ad | Scope | Metot | Path | Handler | İzin | Plugin | API auth |
|---|---|---|---|---|---|---|---|
| forum.index | web | GET | / | App\Http\Controllers\Web\ForumController::index | — | — | hayır |
| threads.show | web | GET | /threads/{id} | App\Http\Controllers\Web\ThreadWebController::show | — | — | hayır |
| threads.create | web | GET | /threads/create | App\Http\Controllers\Web\ThreadWebController::create | — | — | hayır |
| threads.store | web | POST | /threads/create | App\Http\Controllers\Web\ThreadWebController::store | — | — | hayır |
| threads.edit | web | GET | /threads/{id}/edit | App\Http\Controllers\Web\ThreadWebController::edit | — | — | hayır |
| threads.update | web | POST | /threads/{id}/edit | App\Http\Controllers\Web\ThreadWebController::update | — | — | hayır |
| posts.store | web | POST | /threads/{threadId}/reply | App\Http\Controllers\Web\ThreadWebController::storeReply | — | — | hayır |
| categories.show | web | GET | /categories/{id} | App\Http\Controllers\Web\CategoryWebController::show | — | — | hayır |
| user.profile | web | GET | /u/{username} | App\Http\Controllers\Web\UserWebController::profile | — | — | hayır |
| login | web | GET | /login | App\Http\Controllers\Web\AuthWebController::showLogin | — | — | hayır |
| login.post | web | POST | /login | App\Http\Controllers\Web\AuthWebController::login | — | — | hayır |
| register | web | GET | /register | App\Http\Controllers\Web\AuthWebController::showRegister | — | — | hayır |
| register.post | web | POST | /register | App\Http\Controllers\Web\AuthWebController::register | — | — | hayır |
| logout | web | GET,POST | /logout | App\Http\Controllers\Web\AuthWebController::logout | — | — | hayır |
| auth.oauth.redirect | web | GET | /auth/oauth/{provider} | App\Http\Controllers\Web\AuthOAuthWebController::redirect | — | — | hayır |
| auth.oauth.callback | web | GET | /auth/oauth/{provider}/callback | App\Http\Controllers\Web\AuthOAuthWebController::callback | — | — | hayır |
| 2fa.setup | web | GET | /2fa/setup | App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController::showSetup | — | two-factor-auth | hayır |
| 2fa.verify | web | POST | /2fa/verify | App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController::verifyAndEnable | — | two-factor-auth | hayır |
| 2fa.disable | web | POST | /2fa/disable | App\Plugins\TwoFactorAuthPlugin\Controllers\TwoFactorAuthController::disable | — | two-factor-auth | hayır |
| healthz | web | GET | /healthz | App\Http\Controllers\HealthController::healthz | — | — | hayır |
| readyz | web | GET | /readyz | App\Http\Controllers\HealthController::readyz | — | — | hayır |
| metrics | web | GET | /metrics | App\Http\Controllers\MetricsController::index | — | — | hayır |
| graphql | web | POST | /graphql | App\GraphQL\GraphQLController::handle | — | — | hayır |
| custom_pages.show | web | GET | /pages/{slug} | App\Plugins\PageBuilderPlugin\Controllers\CustomPageWebController::show | — | page_builder | hayır |
| static.themes | web | GET | /themes/{path:.*} | App\Http\Controllers\AssetController::theme | — | — | hayır |
| static.assets | web | GET | /assets/{path:.*} | App\Http\Controllers\AssetController::public | — | — | hayır |
| api.admin.spotlight | web | GET | /api/v1/admin/spotlight | App\Http\Controllers\Api\V1\SpotlightApiController::search | — | spotlight | hayır |
| admin.login | web | GET | /login | App\Http\Controllers\Admin\AdminAuthController::showLogin | — | — | hayır |
| admin.login.post | web | POST | /login | App\Http\Controllers\Admin\AdminAuthController::login | — | — | hayır |
| admin.logout | web | GET,POST | /logout | App\Http\Controllers\Admin\AdminAuthController::logout | — | — | hayır |
| admin.dashboard | web | GET | — | App\Http\Controllers\Web\AdminBuilderWebController::dashboard | system.admin_access | — | hayır |
| admin.builder | web | GET | /builder/{slug} | App\Http\Controllers\Web\AdminBuilderWebController::builder | theme.customize | — | hayır |
| admin.themes.customize | web | GET | /themes/customize | App\Http\Controllers\Web\AdminBuilderWebController::customizer | theme.customize | — | hayır |
| admin.ui_showcase | web | GET | /ui-showcase | App\Http\Controllers\Admin\AdminUiShowcaseController::showcase | theme.view | — | hayır |
| admin.plugins | web | GET | /plugins | App\Http\Controllers\Admin\AdminPluginController::index | plugin.view | — | hayır |
| admin.plugins.add | web | GET | /plugins/add | App\Http\Controllers\Admin\AdminPluginController::add | plugin.manage | — | hayır |
| admin.plugins.store | web | POST | /plugins | App\Http\Controllers\Admin\AdminPluginController::store | plugin.manage | — | hayır |
| admin.plugins.edit | web | GET | /plugins/edit/{id} | App\Http\Controllers\Admin\AdminPluginController::edit | plugin.manage | — | hayır |
| admin.plugins.update | web | POST | /plugins/update/{id} | App\Http\Controllers\Admin\AdminPluginController::update | plugin.manage | — | hayır |
| admin.plugins.toggle | web | POST | /plugins/toggle/{id} | App\Http\Controllers\Admin\AdminPluginController::toggle | plugin.manage | — | hayır |
| admin.plugins.uninstall | web | DELETE | /plugins/uninstall/{id} | App\Http\Controllers\Admin\AdminPluginController::uninstall | plugin.manage | — | hayır |
| admin.plugins.bulk | web | POST | /plugins/bulk | App\Http\Controllers\Admin\AdminPluginController::bulkAction | plugin.manage | — | hayır |
| admin.plugins.site_seo | web | GET | /plugins/site-seo | App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController::index | plugin.manage | site_seo | hayır |
| admin.plugins.site_seo.update | web | POST | /plugins/site-seo | App\Plugins\SiteSeoPlugin\Controllers\AdminSiteSeoController::update | plugin.manage | site_seo | hayır |
| admin.themes | web | GET | /themes | App\Http\Controllers\Admin\AdminThemeController::index | theme.view | — | hayır |
| admin.themes.add | web | GET | /themes/add | App\Http\Controllers\Admin\AdminThemeController::add | theme.install | — | hayır |
| admin.themes.store | web | POST | /themes | App\Http\Controllers\Admin\AdminThemeController::store | theme.install | — | hayır |
| admin.themes.edit | web | GET | /themes/edit/{id} | App\Http\Controllers\Admin\AdminThemeController::edit | theme.customize | — | hayır |
| admin.themes.update | web | POST | /themes/update/{id} | App\Http\Controllers\Admin\AdminThemeController::update | theme.customize | — | hayır |
| admin.themes.activate | web | POST | /themes/activate/{id} | App\Http\Controllers\Admin\AdminThemeController::activate | theme.customize | — | hayır |
| admin.themes.bulk | web | POST | /themes/bulk | App\Http\Controllers\Admin\AdminThemeController::bulkAction | theme.customize | — | hayır |
| admin.languages | web | GET | /languages | App\Http\Controllers\Admin\AdminLanguageController::index | language.view | — | hayır |
| admin.languages.add | web | GET | /languages/add | App\Http\Controllers\Admin\AdminLanguageController::add | language.edit | — | hayır |
| admin.languages.store | web | POST | /languages | App\Http\Controllers\Admin\AdminLanguageController::store | language.edit | — | hayır |
| admin.languages.edit | web | GET | /languages/edit/{id} | App\Http\Controllers\Admin\AdminLanguageController::edit | language.edit | — | hayır |
| admin.languages.update | web | POST | /languages/update/{id} | App\Http\Controllers\Admin\AdminLanguageController::update | language.edit | — | hayır |
| admin.languages.default | web | POST | /languages/default/{id} | App\Http\Controllers\Admin\AdminLanguageController::setDefault | language.edit | — | hayır |
| admin.languages.bulk | web | POST | /languages/bulk | App\Http\Controllers\Admin\AdminLanguageController::bulkAction | language.edit | — | hayır |
| admin.categories | web | GET | /categories | App\Http\Controllers\Admin\AdminCategoryController::index | category.view | — | hayır |
| admin.categories.add | web | GET | /categories/add | App\Http\Controllers\Admin\AdminCategoryController::add | category.create | — | hayır |
| admin.categories.store | web | POST | /categories | App\Http\Controllers\Admin\AdminCategoryController::store | category.create | — | hayır |
| admin.categories.edit | web | GET | /categories/edit/{id} | App\Http\Controllers\Admin\AdminCategoryController::edit | category.edit | — | hayır |
| admin.categories.update | web | POST | /categories/update/{id} | App\Http\Controllers\Admin\AdminCategoryController::update | category.edit | — | hayır |
| admin.categories.delete | web | DELETE | /categories/delete/{id} | App\Http\Controllers\Admin\AdminCategoryController::delete | category.delete | — | hayır |
| admin.categories.bulk | web | POST | /categories/bulk | App\Http\Controllers\Admin\AdminCategoryController::bulkAction | category.edit | — | hayır |
| admin.categories.reorder_ajax | web | POST | /categories/reorder | App\Http\Controllers\Admin\AdminCategoryController::reorderAjax | category.edit | — | hayır |
| admin.categories.move_up | web | POST | /categories/move-up/{id} | App\Http\Controllers\Admin\AdminCategoryController::moveUp | category.edit | — | hayır |
| admin.categories.move_down | web | POST | /categories/move-down/{id} | App\Http\Controllers\Admin\AdminCategoryController::moveDown | category.edit | — | hayır |
| admin.topics | web | GET | /topics | App\Http\Controllers\Admin\AdminTopicController::index | thread.view | — | hayır |
| admin.topics.add | web | GET | /topics/add | App\Http\Controllers\Admin\AdminTopicController::add | thread.create | — | hayır |
| admin.topics.store | web | POST | /topics | App\Http\Controllers\Admin\AdminTopicController::store | thread.create | — | hayır |
| admin.topics.edit | web | GET | /topics/edit/{id} | App\Http\Controllers\Admin\AdminTopicController::edit | thread.edit_any | — | hayır |
| admin.topics.update | web | POST | /topics/update/{id} | App\Http\Controllers\Admin\AdminTopicController::update | thread.edit_any | — | hayır |
| admin.topics.lock | web | POST | /topics/lock/{id} | App\Http\Controllers\Admin\AdminTopicController::lock | thread.lock | — | hayır |
| admin.topics.unlock | web | POST | /topics/unlock/{id} | App\Http\Controllers\Admin\AdminTopicController::unlock | thread.lock | — | hayır |
| admin.topics.delete | web | DELETE | /topics/delete/{id} | App\Http\Controllers\Admin\AdminTopicController::delete | thread.delete_any | — | hayır |
| admin.topics.bulk | web | POST | /topics/bulk | App\Http\Controllers\Admin\AdminTopicController::bulkAction | thread.edit_any | — | hayır |
| admin.prefixes | web | GET | /prefixes | App\Http\Controllers\Admin\AdminPrefixController::index | thread.create | — | hayır |
| admin.prefixes.add | web | GET | /prefixes/add | App\Http\Controllers\Admin\AdminPrefixController::add | thread.create | — | hayır |
| admin.prefixes.store | web | POST | /prefixes | App\Http\Controllers\Admin\AdminPrefixController::store | thread.create | — | hayır |
| admin.prefixes.edit | web | GET | /prefixes/edit/{id} | App\Http\Controllers\Admin\AdminPrefixController::edit | thread.create | — | hayır |
| admin.prefixes.update | web | POST | /prefixes/update/{id} | App\Http\Controllers\Admin\AdminPrefixController::update | thread.create | — | hayır |
| admin.prefixes.delete | web | DELETE | /prefixes/delete/{id} | App\Http\Controllers\Admin\AdminPrefixController::destroy | thread.create | — | hayır |
| admin.prefixes.bulk | web | POST | /prefixes/bulk | App\Http\Controllers\Admin\AdminPrefixController::bulkAction | thread.create | — | hayır |
| admin.members | web | GET | /members | App\Http\Controllers\Admin\AdminMemberController::index | member.view | — | hayır |
| admin.members.add | web | GET | /members/add | App\Http\Controllers\Admin\AdminMemberController::add | member.create | — | hayır |
| admin.members.store | web | POST | /members | App\Http\Controllers\Admin\AdminMemberController::store | member.create | — | hayır |
| admin.members.edit | web | GET | /members/edit/{id} | App\Http\Controllers\Admin\AdminMemberController::edit | member.edit | — | hayır |
| admin.members.update | web | POST | /members/update/{id} | App\Http\Controllers\Admin\AdminMemberController::update | member.edit | — | hayır |
| admin.members.ban | web | POST | /members/ban/{id} | App\Http\Controllers\Admin\AdminMemberController::ban | member.edit | — | hayır |
| admin.members.unban | web | POST | /members/unban/{id} | App\Http\Controllers\Admin\AdminMemberController::unban | member.edit | — | hayır |
| admin.members.delete | web | DELETE | /members/delete/{id} | App\Http\Controllers\Admin\AdminMemberController::delete | member.delete | — | hayır |
| admin.members.bulk | web | POST | /members/bulk | App\Http\Controllers\Admin\AdminMemberController::bulkAction | member.edit | — | hayır |
| admin.roles | web | GET | /roles | App\Http\Controllers\Admin\AdminRoleController::index | role.view | — | hayır |
| admin.roles.edit | web | GET | /roles/edit/{id} | App\Http\Controllers\Admin\AdminRoleController::edit | role.edit | — | hayır |
| admin.roles.store | web | POST | /roles/permissions | App\Http\Controllers\Admin\AdminRoleController::store | role.edit | — | hayır |
| admin.roles.create | web | GET,POST | /roles/create | App\Http\Controllers\Admin\AdminRoleController::create | role.create | — | hayır |
| admin.roles.update | web | POST | /roles/update | App\Http\Controllers\Admin\AdminRoleController::update | role.edit | — | hayır |
| admin.roles.delete | web | DELETE | /roles/delete/{id} | App\Http\Controllers\Admin\AdminRoleController::delete | role.delete | — | hayır |
| admin.contact | web | GET | /contact | App\Http\Controllers\Admin\AdminContactController::index | settings.view | — | hayır |
| admin.contact.store | web | POST | /contact | App\Http\Controllers\Admin\AdminContactController::store | settings.edit | — | hayır |
| admin.social | web | GET | /social | App\Http\Controllers\Admin\AdminSocialController::index | system.settings | social_media | hayır |
| admin.social.add | web | GET | /social/add | App\Http\Controllers\Admin\AdminSocialController::add | settings.edit | social_media | hayır |
| admin.social.store | web | POST | /social | App\Http\Controllers\Admin\AdminSocialController::store | settings.edit | social_media | hayır |
| admin.social.edit | web | GET | /social/edit/{id} | App\Http\Controllers\Admin\AdminSocialController::edit | settings.edit | social_media | hayır |
| admin.social.update | web | POST | /social/update/{id} | App\Http\Controllers\Admin\AdminSocialController::update | settings.edit | social_media | hayır |
| admin.social.delete | web | DELETE | /social/delete/{id} | App\Http\Controllers\Admin\AdminSocialController::destroy | settings.edit | social_media | hayır |
| admin.social.reorder | web | POST | /social/reorder | App\Http\Controllers\Admin\AdminSocialController::reorder | settings.edit | social_media | hayır |
| admin.social.reorder_ajax | web | POST | /social/reorder-ajax | App\Http\Controllers\Admin\AdminSocialController::reorderAjax | settings.edit | social_media | hayır |
| admin.social.bulk | web | POST | /social/bulk | App\Http\Controllers\Admin\AdminSocialController::bulkAction | settings.edit | social_media | hayır |
| admin.private_messages | web | GET | /private-messages | App\Http\Controllers\Admin\AdminPrivateMessageController::index | pm.view_all | — | hayır |
| admin.private_messages.view | web | GET | /private-messages/view/{id} | App\Http\Controllers\Admin\AdminPrivateMessageController::view | pm.view_all | — | hayır |
| admin.settings | web | GET | /settings | App\Http\Controllers\Admin\AdminSettingsController::index | settings.view | — | hayır |
| admin.settings.store | web | POST | /settings | App\Http\Controllers\Admin\AdminSettingsController::store | settings.edit | — | hayır |
| admin.search.live | web | GET | /search/live | App\Http\Controllers\Admin\AdminSearchController::liveSearch | member.view | — | hayır |
| admin.audit | web | GET | /audit | App\Http\Controllers\Admin\AdminAuditController::index | system.logs | — | hayır |
| admin.logs | web | GET | /logs | App\Http\Controllers\Admin\AdminLogController::index | system.logs | — | hayır |
| admin.queue | web | GET | /queue | App\Http\Controllers\Admin\AdminQueueController::index | system.settings | — | hayır |
| admin.backups | web | GET | /backups | App\Http\Controllers\Admin\AdminBackupController::index | system.backups | — | hayır |
| admin.backups.add | web | GET | /backups/add | App\Http\Controllers\Admin\AdminBackupController::add | system.backups | — | hayır |
| admin.backups.store | web | POST | /backups | App\Http\Controllers\Admin\AdminBackupController::store | system.backups | — | hayır |
| admin.backups.download | web | GET | /backups/download/{file} | App\Http\Controllers\Admin\AdminBackupController::download | system.backups | — | hayır |
| admin.backups.delete | web | DELETE | /backups/delete/{file} | App\Http\Controllers\Admin\AdminBackupController::destroy | system.backups | — | hayır |
| admin.backups.schedule | web | POST | /backups/schedule | App\Http\Controllers\Admin\AdminBackupController::updateSchedule | system.backups | — | hayır |
| admin.badges | web | GET | /badges | App\Http\Controllers\Admin\AdminBadgeController::index | system.settings | badge | hayır |
| admin.badges.add | web | GET | /badges/add | App\Http\Controllers\Admin\AdminBadgeController::add | member.edit | — | hayır |
| admin.badges.store | web | POST | /badges | App\Http\Controllers\Admin\AdminBadgeController::store | member.edit | — | hayır |
| admin.badges.edit | web | GET | /badges/edit/{id} | App\Http\Controllers\Admin\AdminBadgeController::edit | member.edit | — | hayır |
| admin.badges.update | web | POST | /badges/update/{id} | App\Http\Controllers\Admin\AdminBadgeController::update | member.edit | — | hayır |
| admin.badges.delete | web | DELETE | /badges/delete/{id} | App\Http\Controllers\Admin\AdminBadgeController::delete | member.edit | — | hayır |
| admin.badges.bulk | web | POST | /badges/bulk | App\Http\Controllers\Admin\AdminBadgeController::bulkAction | member.edit | — | hayır |
| admin.tags | web | GET | /tags | App\Http\Controllers\Admin\AdminTagController::index | category.view | — | hayır |
| admin.tags.add | web | GET | /tags/add | App\Http\Controllers\Admin\AdminTagController::add | category.create | — | hayır |
| admin.tags.store | web | POST | /tags | App\Http\Controllers\Admin\AdminTagController::store | category.create | — | hayır |
| admin.tags.edit | web | GET | /tags/edit/{id} | App\Http\Controllers\Admin\AdminTagController::edit | category.edit | — | hayır |
| admin.tags.update | web | POST | /tags/update/{id} | App\Http\Controllers\Admin\AdminTagController::update | category.edit | — | hayır |
| admin.tags.delete | web | DELETE | /tags/delete/{id} | App\Http\Controllers\Admin\AdminTagController::delete | category.delete | — | hayır |
| admin.tags.bulk | web | POST | /tags/bulk | App\Http\Controllers\Admin\AdminTagController::bulkAction | category.delete | — | hayır |
| admin.moderation | web | GET | /moderation | App\Http\Controllers\Admin\AdminModerationController::index | moderation.view | — | hayır |
| admin.moderation.edit | web | GET | /moderation/edit/{id} | App\Http\Controllers\Admin\AdminModerationController::edit | moderation.act | — | hayır |
| admin.moderation.resolve | web | POST | /moderation/resolve/{id} | App\Http\Controllers\Admin\AdminModerationController::resolve | moderation.act | — | hayır |
| admin.moderation.dismiss | web | POST | /moderation/dismiss/{id} | App\Http\Controllers\Admin\AdminModerationController::dismiss | moderation.act | — | hayır |
| admin.audit.view | web | GET | /audit/view/{id} | App\Http\Controllers\Admin\AdminAuditController::view | system.logs | — | hayır |
| admin.queue.retry | web | POST | /queue/retry/{id} | App\Http\Controllers\Admin\AdminQueueController::retry | system.settings | — | hayır |
| admin.queue.delete | web | DELETE | /queue/delete/{id} | App\Http\Controllers\Admin\AdminQueueController::delete | system.settings | — | hayır |
| admin.queue.purge | web | POST | /queue/purge | App\Http\Controllers\Admin\AdminQueueController::purge | system.settings | — | hayır |
| admin.logs.download | web | GET | /logs/download | App\Http\Controllers\Admin\AdminLogController::download | system.logs | — | hayır |
| admin.search | web | GET | /search | App\Http\Controllers\Admin\AdminSearchController::index | system.settings | — | hayır |
| admin.search.reindex | web | POST | /search/reindex | App\Http\Controllers\Admin\AdminSearchController::reindex | system.settings | — | hayır |
| admin.polls | web | GET | /polls | App\Http\Controllers\Admin\AdminPollController::index | system.settings | poll | hayır |
| admin.polls.add | web | GET | /polls/add | App\Http\Controllers\Admin\AdminPollController::add | thread.create | poll | hayır |
| admin.polls.store | web | POST | /polls | App\Http\Controllers\Admin\AdminPollController::store | thread.create | poll | hayır |
| admin.polls.edit | web | GET | /polls/edit/{id} | App\Http\Controllers\Admin\AdminPollController::edit | thread.edit_any | poll | hayır |
| admin.polls.update | web | POST | /polls/update/{id} | App\Http\Controllers\Admin\AdminPollController::update | thread.edit_any | poll | hayır |
| admin.polls.delete | web | DELETE | /polls/delete/{id} | App\Http\Controllers\Admin\AdminPollController::destroy | thread.delete_any | poll | hayır |
| admin.webhooks | web | GET | /webhooks | App\Http\Controllers\Admin\AdminWebhookController::index | system.settings | webhook | hayır |
| admin.webhooks.add | web | GET | /webhooks/add | App\Http\Controllers\Admin\AdminWebhookController::add | system.settings | webhook | hayır |
| admin.webhooks.store | web | POST | /webhooks | App\Http\Controllers\Admin\AdminWebhookController::store | system.settings | webhook | hayır |
| admin.webhooks.edit | web | GET | /webhooks/edit/{id} | App\Http\Controllers\Admin\AdminWebhookController::edit | system.settings | webhook | hayır |
| admin.webhooks.update | web | POST | /webhooks/update/{id} | App\Http\Controllers\Admin\AdminWebhookController::update | system.settings | webhook | hayır |
| admin.webhooks.delete | web | DELETE | /webhooks/delete/{id} | App\Http\Controllers\Admin\AdminWebhookController::destroy | system.settings | webhook | hayır |
| admin.webhooks.bulk | web | POST | /webhooks/bulk | App\Http\Controllers\Admin\AdminWebhookController::bulkAction | system.settings | webhook | hayır |
| admin.webhooks.test | web | POST | /webhooks/test/{id} | App\Http\Controllers\Admin\AdminWebhookController::test | system.settings | webhook | hayır |
| admin.notification_templates | web | GET | /notification-templates | App\Http\Controllers\Admin\AdminNotificationTemplateController::index | system.settings | — | hayır |
| admin.notification_templates.add | web | GET | /notification-templates/add | App\Http\Controllers\Admin\AdminNotificationTemplateController::add | system.settings | — | hayır |
| admin.notification_templates.store | web | POST | /notification-templates | App\Http\Controllers\Admin\AdminNotificationTemplateController::store | system.settings | — | hayır |
| admin.notification_templates.edit | web | GET | /notification-templates/edit/{id} | App\Http\Controllers\Admin\AdminNotificationTemplateController::edit | system.settings | — | hayır |
| admin.notification_templates.update | web | POST | /notification-templates/update/{id} | App\Http\Controllers\Admin\AdminNotificationTemplateController::update | system.settings | — | hayır |
| admin.notification_templates.delete | web | DELETE | /notification-templates/delete/{id} | App\Http\Controllers\Admin\AdminNotificationTemplateController::destroy | system.settings | — | hayır |
| admin.outbox | web | GET | /outbox | App\Http\Controllers\Admin\AdminOutboxController::index | system.logs | — | hayır |
| admin.outbox.retry | web | POST | /outbox/retry/{id} | App\Http\Controllers\Admin\AdminOutboxController::retry | system.logs | — | hayır |
| admin.outbox.purge | web | POST | /outbox/purge | App\Http\Controllers\Admin\AdminOutboxController::purge | system.logs | — | hayır |
| admin.post_revisions | web | GET | /post-revisions | App\Http\Controllers\Admin\AdminPostRevisionController::index | moderation.view | — | hayır |
| admin.post_revisions.view | web | GET | /post-revisions/view/{id} | App\Http\Controllers\Admin\AdminPostRevisionController::view | moderation.view | — | hayır |
| admin.post_revisions.revert | web | POST | /post-revisions/revert/{id} | App\Http\Controllers\Admin\AdminPostRevisionController::revert | moderation.act | — | hayır |
| admin.webhook_deliveries | web | GET | /webhook-deliveries | App\Http\Controllers\Admin\AdminWebhookDeliveryController::index | system.settings | — | hayır |
| admin.honeypot | web | GET | /honeypot | App\Http\Controllers\Admin\AdminHoneypotController::index | system.settings | honeypot | hayır |
| admin.honeypot.clear | web | POST | /honeypot/clear | App\Http\Controllers\Admin\AdminHoneypotController::clear | system.logs | — | hayır |
| admin.tokens | web | GET | /tokens | App\Http\Controllers\Admin\AdminTokenController::index | system.settings | — | hayır |
| admin.tokens.revoke | web | DELETE | /tokens/revoke/{id} | App\Http\Controllers\Admin\AdminTokenController::revoke | system.settings | — | hayır |
| admin.system | web | GET | /system | App\Http\Controllers\Admin\AdminSystemController::index | system.settings | — | hayır |
| admin.security | web | GET | /security | App\Http\Controllers\Admin\AdminSecurityCenterController::index | system.settings | — | hayır |
| admin.security.ban | web | POST | /security/ban | App\Http\Controllers\Admin\AdminSecurityCenterController::ban | system.settings | — | hayır |
| admin.security.unban | web | POST | /security/unban/{id} | App\Http\Controllers\Admin\AdminSecurityCenterController::unban | system.settings | — | hayır |
| admin.maintenance | web | GET | /maintenance | App\Http\Controllers\Admin\AdminMaintenanceController::index | system.settings | — | hayır |
| admin.maintenance.cache | web | POST | /maintenance/cache | App\Http\Controllers\Admin\AdminMaintenanceController::clearCache | system.settings | — | hayır |
| admin.maintenance.toggle | web | POST | /maintenance/toggle | App\Http\Controllers\Admin\AdminMaintenanceController::toggleMaintenance | system.settings | — | hayır |
| admin.maintenance.optimize | web | POST | /maintenance/optimize | App\Http\Controllers\Admin\AdminMaintenanceController::optimizeDb | system.settings | — | hayır |
| admin.maintenance.prune | web | POST | /maintenance/prune | App\Http\Controllers\Admin\AdminMaintenanceController::pruneData | system.settings | — | hayır |
| admin.announcements | web | GET | /announcements | App\Http\Controllers\Admin\AdminAnnouncementController::index | system.settings | announcement | hayır |
| admin.announcements.create | web | POST | /announcements/create | App\Http\Controllers\Admin\AdminAnnouncementController::create | system.settings | announcement | hayır |
| admin.announcements.delete | web | DELETE | /announcements/delete/{id} | App\Http\Controllers\Admin\AdminAnnouncementController::delete | system.settings | announcement | hayır |
| admin.announcements.bulk | web | POST | /announcements/bulk | App\Http\Controllers\Admin\AdminAnnouncementController::bulkAction | system.settings | announcement | hayır |
| admin.mail_test | web | GET | /mail-test | App\Http\Controllers\Admin\AdminMailTestController::index | system.settings | mail-tester | hayır |
| admin.mail_test.send | web | POST | /mail-test/send | App\Http\Controllers\Admin\AdminMailTestController::sendTest | system.settings | mail-tester | hayır |
| admin.custom_pages | web | GET | /custom-pages | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::index | system.settings | page_builder | hayır |
| admin.custom_pages.add | web | GET | /custom-pages/add | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::add | system.settings | page_builder | hayır |
| admin.custom_pages.store | web | POST | /custom-pages | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::store | system.settings | page_builder | hayır |
| admin.custom_pages.edit | web | GET | /custom-pages/edit/{id} | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::edit | system.settings | page_builder | hayır |
| admin.custom_pages.update | web | POST | /custom-pages/update/{id} | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::update | system.settings | page_builder | hayır |
| admin.custom_pages.delete | web | DELETE | /custom-pages/delete/{id} | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::destroy | system.settings | page_builder | hayır |
| admin.custom_pages.bulk | web | POST | /custom-pages/bulk | App\Plugins\PageBuilderPlugin\Controllers\AdminCustomPageController::bulkAction | system.settings | page_builder | hayır |
| admin.media | web | GET | /media | App\Http\Controllers\Admin\AdminMediaController::index | system.settings | — | hayır |
| admin.media.delete | web | DELETE | /media/delete | App\Http\Controllers\Admin\AdminMediaController::delete | system.settings | — | hayır |
| admin.media.clean | web | POST | /media/clean | App\Http\Controllers\Admin\AdminMediaController::cleanOrphans | system.settings | — | hayır |
| admin.bot_notifications | web | GET | /bot-notifications | App\Http\Controllers\Admin\AdminBotNotificationController::index | system.settings | bot_notifier | hayır |
| admin.bot_notifications.save | web | POST | /bot-notifications/save | App\Http\Controllers\Admin\AdminBotNotificationController::save | system.settings | bot_notifier | hayır |
| admin.bot_notifications.test | web | POST | /bot-notifications/test | App\Http\Controllers\Admin\AdminBotNotificationController::testSend | system.settings | bot_notifier | hayır |
| api.v1.post.auth.register | api | POST | /api/v1/auth/register | App\Http\Controllers\Api\V1\AuthApiController::register | — | — | hayır |
| api.v1.post.auth.login | api | POST | /api/v1/auth/login | App\Http\Controllers\Api\V1\AuthApiController::login | — | — | hayır |
| api.v1.post.auth.forgot.password | api | POST | /api/v1/auth/forgot-password | App\Http\Controllers\Api\V1\AuthApiController::forgotPassword | — | — | hayır |
| api.v1.post.auth.reset.password | api | POST | /api/v1/auth/reset-password | App\Http\Controllers\Api\V1\AuthApiController::resetPassword | — | — | hayır |
| api.v1.get.categories | api | GET | /api/v1/categories | App\Http\Controllers\Api\V1\CategoryApiController::index | — | — | hayır |
| api.v1.get.categories.id | api | GET | /api/v1/categories/{id} | App\Http\Controllers\Api\V1\CategoryApiController::show | — | — | hayır |
| api.v1.get.tags | api | GET | /api/v1/tags | App\Http\Controllers\Api\V1\TagApiController::index | — | — | hayır |
| api.v1.get.badges | api | GET | /api/v1/badges | App\Http\Controllers\Api\V1\BadgeApiController::index | — | badge | hayır |
| api.v1.get.users.user_id.badges | api | GET | /api/v1/users/{userId}/badges | App\Http\Controllers\Api\V1\BadgeApiController::userBadges | — | badge | hayır |
| api.v1.get.polls.id | api | GET | /api/v1/polls/{id} | App\Http\Controllers\Api\V1\PollApiController::show | — | poll | hayır |
| api.v1.get.threads | api | GET | /api/v1/threads | App\Http\Controllers\Api\V1\ThreadApiController::index | — | — | hayır |
| api.v1.get.threads.id | api | GET | /api/v1/threads/{id} | App\Http\Controllers\Api\V1\ThreadApiController::show | — | — | hayır |
| api.v1.get.threads.thread_id.posts | api | GET | /api/v1/threads/{threadId}/posts | App\Http\Controllers\Api\V1\PostApiController::index | — | — | hayır |
| api.v1.get.posts.id | api | GET | /api/v1/posts/{id} | App\Http\Controllers\Api\V1\PostApiController::show | — | — | hayır |
| api.v1.get.builder.components | api | GET | /api/v1/builder/components | App\Http\Controllers\Api\V1\PageBuilderApiController::components | — | — | hayır |
| api.v1.get.builder.layouts | api | GET | /api/v1/builder/layouts | App\Http\Controllers\Api\V1\PageBuilderApiController::layouts | — | — | hayır |
| api.v1.get.builder.layouts.slug | api | GET | /api/v1/builder/layouts/{slug} | App\Http\Controllers\Api\V1\PageBuilderApiController::showLayout | — | — | hayır |
| api.v1.get.theme.available | api | GET | /api/v1/theme/available | App\Http\Controllers\Api\V1\ThemeCustomizerApiController::availableThemes | — | — | hayır |
| api.v1.get.theme.presets | api | GET | /api/v1/theme/presets | App\Http\Controllers\Api\V1\ThemeEngineApiController::presets | — | — | hayır |
| api.v1.get.theme.marketplace | api | GET | /api/v1/theme/marketplace | App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::marketplace | — | — | hayır |
| api.v1.get.auth.me | api | GET | /api/v1/auth/me | App\Http\Controllers\Api\V1\AuthApiController::me | — | — | evet |
| api.v1.post.auth.2fa.verify | api | POST | /api/v1/auth/2fa/verify | App\Http\Controllers\Api\V1\AuthApiController::verify2Fa | — | two-factor-auth | evet |
| api.v1.post.auth.revoke.token | api | POST | /api/v1/auth/revoke-token | App\Http\Controllers\Api\V1\AuthApiController::revokeToken | — | — | evet |
| api.v1.post.reports | api | POST | /api/v1/reports | App\Http\Controllers\Api\V1\ReportApiController::store | — | — | evet |
| api.v1.post.upload | api | POST | /api/v1/upload | App\Http\Controllers\Api\V1\UploadApiController::upload | — | — | evet |
| api.v1.post.categories | api | POST | /api/v1/categories | App\Http\Controllers\Api\V1\CategoryApiController::store | category.create | — | evet |
| api.v1.put.categories.id | api | PUT | /api/v1/categories/{id} | App\Http\Controllers\Api\V1\CategoryApiController::update | category.edit | — | evet |
| api.v1.delete.categories.id | api | DELETE | /api/v1/categories/{id} | App\Http\Controllers\Api\V1\CategoryApiController::delete | category.delete | — | evet |
| api.v1.post.tags | api | POST | /api/v1/tags | App\Http\Controllers\Api\V1\TagApiController::store | category.create | — | evet |
| api.v1.post.polls.id.vote | api | POST | /api/v1/polls/{id}/vote | App\Http\Controllers\Api\V1\PollApiController::vote | — | poll | evet |
| api.v1.post.threads | api | POST | /api/v1/threads | App\Http\Controllers\Api\V1\ThreadApiController::store | — | — | evet |
| api.v1.put.threads.id | api | PUT | /api/v1/threads/{id} | App\Http\Controllers\Api\V1\ThreadApiController::update | — | — | evet |
| api.v1.delete.threads.id | api | DELETE | /api/v1/threads/{id} | App\Http\Controllers\Api\V1\ThreadApiController::delete | — | — | evet |
| api.v1.post.threads.id.lock | api | POST | /api/v1/threads/{id}/lock | App\Http\Controllers\Api\V1\ThreadApiController::lock | thread.lock | — | evet |
| api.v1.post.threads.id.pin | api | POST | /api/v1/threads/{id}/pin | App\Http\Controllers\Api\V1\ThreadApiController::pin | thread.pin | — | evet |
| api.v1.post.threads.thread_id.vote | api | POST | /api/v1/threads/{threadId}/vote | App\Http\Controllers\Api\V1\VoteApiController::voteThread | — | — | evet |
| api.v1.post.threads.thread_id.bookmark | api | POST | /api/v1/threads/{threadId}/bookmark | App\Http\Controllers\Api\V1\BookmarkApiController::toggle | — | — | evet |
| api.v1.post.threads.thread_id.subscribe | api | POST | /api/v1/threads/{threadId}/subscribe | App\Http\Controllers\Api\V1\SubscriptionApiController::toggle | — | — | evet |
| api.v1.post.threads.thread_id.posts | api | POST | /api/v1/threads/{threadId}/posts | App\Http\Controllers\Api\V1\PostApiController::store | — | — | evet |
| api.v1.put.posts.id | api | PUT | /api/v1/posts/{id} | App\Http\Controllers\Api\V1\PostApiController::update | — | — | evet |
| api.v1.delete.posts.id | api | DELETE | /api/v1/posts/{id} | App\Http\Controllers\Api\V1\PostApiController::delete | — | — | evet |
| api.v1.get.posts.id.revisions | api | GET | /api/v1/posts/{id}/revisions | App\Http\Controllers\Api\V1\PostApiController::revisions | — | — | evet |
| api.v1.get.posts.id.revisions.rev_id | api | GET | /api/v1/posts/{id}/revisions/{revId} | App\Http\Controllers\Api\V1\PostApiController::revisionDetail | — | — | evet |
| api.v1.post.posts.post_id.vote | api | POST | /api/v1/posts/{postId}/vote | App\Http\Controllers\Api\V1\VoteApiController::votePost | — | — | evet |
| api.v1.get.notifications | api | GET | /api/v1/notifications | App\Http\Controllers\Api\V1\NotificationApiController::index | — | — | evet |
| api.v1.get.notifications.unread_count | api | GET | /api/v1/notifications/unread-count | App\Http\Controllers\Api\V1\NotificationApiController::unreadCount | — | — | evet |
| api.v1.post.notifications.mark_all_read | api | POST | /api/v1/notifications/mark-all-read | App\Http\Controllers\Api\V1\NotificationApiController::markAllAsRead | — | — | evet |
| api.v1.post.notifications.id.read | api | POST | /api/v1/notifications/{id}/read | App\Http\Controllers\Api\V1\NotificationApiController::markAsRead | — | — | evet |
| api.v1.get.notifications.preferences | api | GET | /api/v1/notifications/preferences | App\Http\Controllers\Api\V1\NotificationApiController::getPreferences | — | — | evet |
| api.v1.post.notifications.preferences | api | POST | /api/v1/notifications/preferences | App\Http\Controllers\Api\V1\NotificationApiController::updatePreferences | — | — | evet |
| api.v1.get.conversations | api | GET | /api/v1/conversations | App\Http\Controllers\Api\V1\ConversationApiController::index | — | — | evet |
| api.v1.post.conversations | api | POST | /api/v1/conversations | App\Http\Controllers\Api\V1\ConversationApiController::store | — | — | evet |
| api.v1.post.conversations.mark_all_read | api | POST | /api/v1/conversations/mark-all-read | App\Http\Controllers\Api\V1\ConversationApiController::markAllAsRead | — | — | evet |
| api.v1.get.conversations.id.messages | api | GET | /api/v1/conversations/{id}/messages | App\Http\Controllers\Api\V1\ConversationApiController::messages | — | — | evet |
| api.v1.post.conversations.id.messages | api | POST | /api/v1/conversations/{id}/messages | App\Http\Controllers\Api\V1\ConversationApiController::sendMessage | — | — | evet |
| api.v1.post.builder.layouts | api | POST | /api/v1/builder/layouts | App\Http\Controllers\Api\V1\PageBuilderApiController::saveLayout | theme.customize | — | evet |
| api.v1.delete.builder.layouts.slug | api | DELETE | /api/v1/builder/layouts/{slug} | App\Http\Controllers\Api\V1\PageBuilderApiController::deleteLayout | theme.customize | — | evet |
| api.v1.post.builder.preview | api | POST | /api/v1/builder/preview | App\Http\Controllers\Api\V1\PageBuilderApiController::preview | theme.customize | — | evet |
| api.v1.get.theme.customize | api | GET | /api/v1/theme/customize | App\Http\Controllers\Api\V1\ThemeCustomizerApiController::getCustomizations | theme.customize | — | evet |
| api.v1.post.theme.customize | api | POST | /api/v1/theme/customize | App\Http\Controllers\Api\V1\ThemeCustomizerApiController::saveCustomizations | theme.customize | — | evet |
| api.v1.post.theme.reset | api | POST | /api/v1/theme/reset | App\Http\Controllers\Api\V1\ThemeCustomizerApiController::reset | theme.customize | — | evet |
| api.v1.post.theme.presets.apply | api | POST | /api/v1/theme/presets/apply | App\Http\Controllers\Api\V1\ThemeEngineApiController::applyPreset | theme.customize | — | evet |
| api.v1.post.theme.switch | api | POST | /api/v1/theme/switch | App\Http\Controllers\Api\V1\ThemeEngineApiController::switchTheme | theme.customize | — | evet |
| api.v1.post.theme.license.verify | api | POST | /api/v1/theme/license/verify | App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::verifyLicense | theme.install | — | evet |
| api.v1.post.theme.compile | api | POST | /api/v1/theme/compile | App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::compile | theme.install | — | evet |
| api.v1.get.theme.live.sync | api | GET | /api/v1/theme/live-sync | App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::liveSync | theme.customize | — | evet |
| api.v2.get.version | api | GET | /api/v2/version | App\Http\Controllers\Api\V2\VersionApiController::show | — | — | hayır |
| api.v1.get.topics.similar | api | GET | /api/v1/topics/similar | App\Http\Controllers\Api\V1\SimilarTopicApiController::search | — | similar_topics | hayır |
| api.v1.get.push.key | api | GET | /api/v1/push/key | App\Http\Controllers\Api\V1\WebPushApiController::key | — | web_push | hayır |
| api.v1.post.push.subscribe | api | POST | /api/v1/push/subscribe | App\Http\Controllers\Api\V1\WebPushApiController::subscribe | — | web_push | evet |
| api.v1.post.push.unsubscribe | api | POST | /api/v1/push/unsubscribe | App\Http\Controllers\Api\V1\WebPushApiController::unsubscribe | — | web_push | evet |
| api.v1.post.realtime.typing | api | POST | /api/v1/realtime/typing | App\Http\Controllers\Api\V1\RealtimeStreamApiController::typing | — | realtime_stream | hayır |
| api.v1.get.realtime.events | api | GET | /api/v1/realtime/events/{channel} | App\Http\Controllers\Api\V1\RealtimeStreamApiController::events | — | realtime_stream | hayır |
| api.v1.get.realtime.stream | api | GET | /api/v1/realtime/stream/{channel} | App\Http\Controllers\Api\V1\RealtimeStreamApiController::stream | — | realtime_stream | hayır |
| api.v1.post.uploads | api | POST | /api/v1/uploads | App\Http\Controllers\Api\V1\RichEditorApiController::upload | — | rich_editor | hayır |
| api.v1.get.users.mention_search | api | GET | /api/v1/users/mention-search | App\Http\Controllers\Api\V1\RichEditorApiController::mentionSearch | — | rich_editor | hayır |
| api.v1.post.markdown.preview | api | POST | /api/v1/markdown/preview | App\Http\Controllers\Api\V1\RichEditorApiController::preview | — | rich_editor | hayır |
| api.v1.get.emojis | api | GET | /api/v1/emojis | App\Http\Controllers\Api\V1\RichEditorApiController::emojis | — | rich_editor | hayır |
| api.v1.get.dm.conversations | api | GET | /api/v1/dm/conversations | App\Http\Controllers\Api\V1\DmChatApiController::conversations | — | direct_message | hayır |
| api.v1.get.dm.messages.id | api | GET | /api/v1/dm/messages/{id} | App\Http\Controllers\Api\V1\DmChatApiController::messages | — | direct_message | hayır |
| api.v1.post.dm.send | api | POST | /api/v1/dm/send | App\Http\Controllers\Api\V1\DmChatApiController::send | — | direct_message | hayır |
| api.v1.post.dm.read.id | api | POST | /api/v1/dm/read/{id} | App\Http\Controllers\Api\V1\DmChatApiController::read | — | direct_message | hayır |
| api.v1.get.polls.id.results | api | GET | /api/v1/polls/{id}/results | App\Http\Controllers\Api\V1\PollApiController::results | — | poll | hayır |
| api.v1.get.search.instant | api | GET | /api/v1/search/instant | App\Http\Controllers\Api\V1\InstantSearchApiController::search | — | — | hayır |
| api.v1.get.admin.audit_logs | api | GET | /api/v1/admin/audit-logs | App\Http\Controllers\Api\V1\AuditApiController::index | system.admin_access | — | evet |
| docs.index | api | GET | /api/docs | App\Http\Controllers\SwaggerUiController::index | — | — | hayır |
| docs.spec | api | GET | /api/docs/spec | App\Http\Controllers\SwaggerUiController::spec | — | — | hayır |

## Rota kuralları

- Route üretimi `app/helpers.php::route()` içindedir; `{param}` ve `{param:regex}` yer tutucularını URL-encode eder.
- Router controller parametrelerini reflection ile request, route parametresi ve container servisleri olarak çözer; dönüştürülemeyen parametreler Problem Details response üretir.
- Eklenti route'ları hem kayıt aşamasında hem helper katmanında `PluginManager::isPluginAttached()` ile korunur.

