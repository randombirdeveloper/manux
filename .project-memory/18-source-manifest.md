> Son güncelleme: 2026-09-10 (kısmi dokümantasyon güncellemesi)

# Kaynak Snapshot Manifesti

Bu manifest, bir sonraki hafıza güncellemesinde tüm kaynakları semantik olarak yeniden okumadan değişen dosyaları kesin olarak belirlemek içindir. SHA-256 değişmişse dosya yeniden analiz edilir; yalnız mtime değişmiş ama hash aynıysa hafıza güncellemesi gerekmez.

- Kapsam: `app`, `bootstrap`, `config`, `routes`, `database`, `plugins`, `tests`, `docs`, `lang`, `themes`, `resources/assets`
- Lock, vendor, node_modules, storage, build/dist ve `.project-memory` kapsam dışıdır.

## Snapshot anındaki çalışma ağacı

Aşağıdaki değişiklikler snapshot'a dahildir; kullanıcı değişikliği olarak korunmalıdır.

```text
M .github/workflows/ci.yml
 M .gitignore
 M .project-memory/17-known-risks-and-invariants.md
 M .project-memory/18-source-manifest.md
 M .project-memory/CHANGELOG.md
 M CHANGELOG.md
 M app/Application/Admin/Categories/CategoryCommandService.php
 M app/Application/Admin/Categories/CategoryWriteData.php
 M app/Application/Admin/Dashboard/DashboardQueryService.php
 M app/Application/Admin/Languages/LanguageAdminService.php
 M app/Auth/PersonalAccessToken.php
 M app/Core/Routing/LocalizedPathResolver.php
 M app/Cqrs/Commands/Badge/UpdateBadgeHandler.php
 M app/Cqrs/Commands/CreateThreadHandler.php
 M app/Cqrs/Commands/Role/DeleteRoleHandler.php
 M app/Cqrs/Commands/Role/UpdateRoleHandler.php
 M app/Cqrs/Commands/UpdateThreadHandler.php
 M app/Database/MemoryPdo.php
 M app/Database/Schema/Blueprint.php
 M app/Domain/Entities/Announcement.php
 M app/Domain/Entities/Category.php
 M app/Domain/Entities/FirewallBan.php
 M app/Domain/Entities/OutboxMessage.php
 M app/Domain/Entities/PageLayout.php
 M app/Domain/Entities/SecurityLoginAttempt.php
 M app/Domain/Entities/ThemeCustomization.php
 M app/Domain/Entities/User.php
 M app/Http/Controllers/Admin/AdminAuthController.php
 M app/Http/Controllers/Admin/AdminCategoryController.php
 M app/Http/Controllers/Admin/AdminPluginController.php
 M app/Http/Controllers/Admin/AdminRoleController.php
 M app/Http/Controllers/Api/V1/ApiController.php
 M app/Http/Controllers/Api/V1/AuthApiController.php
 M app/Http/Controllers/Api/V1/CategoryApiController.php
 M app/Http/Controllers/Api/V1/PollApiController.php
 M app/Http/Controllers/Api/V1/ThemeCustomizerApiController.php
 M app/Http/Controllers/Api/V1/ThreadApiController.php
 M app/Http/Controllers/Api/V1/UploadApiController.php
 M app/Http/Controllers/Web/AdminBuilderWebController.php
 M app/Http/Controllers/Web/AuthWebController.php
 M app/Http/Controllers/Web/CategoryWebController.php
 M app/Http/Controllers/Web/ForumController.php
 M app/Http/Controllers/Web/ThreadWebController.php
 M app/Http/Middlewares/CsrfMiddleware.php
 M app/Http/Middlewares/LocaleMiddleware.php
 M app/Http/Middlewares/SecurityHeadersMiddleware.php
 M app/I18n/Translator.php
 M app/Infrastructure/Persistence/EntityManagerPostRepository.php
 M app/Infrastructure/Persistence/Metadata/entity_metadata.php
 M app/Infrastructure/Persistence/NullEntityStore.php
 M app/Infrastructure/Services/DefaultChatbotNotifier.php
 M app/Infrastructure/Services/DefaultWebPushManager.php
 M app/Modules/Engagement/Domain/Repository/BadgeRepositoryInterface.php
 M app/Modules/Engagement/Infrastructure/Persistence/DatabaseQuestProgressRepository.php
 M app/Modules/Engagement/Infrastructure/Persistence/DatabaseStreakRepository.php
 M app/Modules/Engagement/Infrastructure/Persistence/DatabaseVoteRepository.php
 M app/Modules/Experience/Domain/Repository/ThemeCustomizationRepositoryInterface.php
 M app/Modules/Experience/Infrastructure/Http/Routes/api.php
 M app/Modules/Experience/Infrastructure/Persistence/DatabaseAttachmentRepository.php
 M app/Modules/Experience/Infrastructure/Persistence/DatabasePageLayoutRepository.php
 M app/Modules/Experience/Infrastructure/Persistence/DatabaseSeoMetadataRepository.php
 M app/Modules/Experience/Infrastructure/Persistence/DatabaseThemeCustomizationRepository.php
 M app/Modules/Experience/Resources/lang/de/theme.php
 M app/Modules/Experience/Resources/lang/en/theme.php
 M app/Modules/Experience/Resources/lang/tr/theme.php
 M app/Modules/Forum/Domain/Repository/PostRepositoryInterface.php
 M app/Modules/Forum/Domain/Repository/ThreadPrefixRepositoryInterface.php
 M app/Modules/Forum/Infrastructure/Http/Routes/web.php
 M app/Modules/Forum/Infrastructure/Persistence/DatabasePostRevisionRepository.php
 M app/Modules/Forum/Resources/lang/de/admin.php
 M app/Modules/Forum/Resources/lang/de/threads.php
 M app/Modules/Forum/Resources/lang/en/admin.php
 M app/Modules/Forum/Resources/lang/en/threads.php
 M app/Modules/Forum/Resources/lang/tr/admin.php
 M app/Modules/Forum/Resources/lang/tr/threads.php
 M app/Modules/Messaging/Domain/Repository/ConversationRepositoryInterface.php
 M app/Modules/Messaging/Infrastructure/Persistence/DatabaseNewsletterRepository.php
 M app/Modules/Messaging/Infrastructure/Persistence/DatabaseNotificationPreferenceRepository.php
 M app/Modules/Messaging/Resources/lang/de/messages.php
 M app/Modules/Messaging/Resources/lang/en/messages.php
 M app/Modules/Messaging/Resources/lang/tr/messages.php
 M app/Modules/Moderation/Infrastructure/Persistence/DatabaseWarningReasonRepository.php
 M app/Modules/Operations/Infrastructure/Http/Routes/web.php
 M app/Modules/Operations/Infrastructure/Persistence/DatabaseAnnouncementRepository.php
 M app/Modules/Operations/Infrastructure/Persistence/DatabaseFirewallRepository.php
 M app/Modules/Operations/Infrastructure/Persistence/DatabaseWebhookDeliveryRepository.php
 M app/Modules/Operations/Resources/lang/de/admin.php
 M app/Modules/Operations/Resources/lang/de/errors.php
 M app/Modules/Operations/Resources/lang/de/seed.php
 M app/Modules/Operations/Resources/lang/en/admin.php
 M app/Modules/Operations/Resources/lang/en/errors.php
 M app/Modules/Operations/Resources/lang/en/seed.php
 M app/Modules/Operations/Resources/lang/tr/admin.php
 M app/Modules/Operations/Resources/lang/tr/errors.php
 M app/Modules/Operations/Resources/lang/tr/seed.php
 M app/Navigation/MybbHeaderBuilder.php
 M app/Plugins/AiAssistantPlugin/Repositories/DatabaseAiSummaryRepository.php
 M app/Plugins/AiAssistantPlugin/Subscribers/AutoTagSubscriber.php
 M app/Plugins/AttachmentPlugin/Services/AttachmentService.php
 M app/Plugins/ForumOverviewPlugin/ForumOverviewPlugin.php
 M app/Plugins/ForumOverviewPlugin/Infrastructure/Services/DefaultOverviewAvatarProvider.php
 M app/Plugins/ForumOverviewPlugin/Resources/views/public/shell.php
 M app/Plugins/ForumOverviewPlugin/Resources/views/public/tabs.php
 M app/Plugins/HoneypotAuthPlugin/Controllers/FakeAdminLoginController.php
 M app/Plugins/NewsletterPlugin/Controllers/AdminNewsletterController.php
 M app/Plugins/NewsletterPlugin/Resources/lang/de/plugins.php
 M app/Plugins/NewsletterPlugin/Resources/lang/en/plugins.php
 M app/Plugins/NewsletterPlugin/Resources/lang/tr/plugins.php
 M app/Plugins/ProfileDecorationPlugin/Components/ProfileBannerComponent.php
 M app/Plugins/ProfileDecorationPlugin/Controllers/AdminAvatarFrameController.php
 M app/Plugins/SiteSeoPlugin/Services/SiteSeoService.php
 M app/Plugins/SocialMediaPlugin/Resources/views/components/links.php
 M app/Plugins/SocialMediaPlugin/SocialMediaPlugin.php
 M app/Plugins/ThreadSeoPlugin/Services/CategorySeoService.php
 M app/Plugins/ThreadSeoPlugin/Services/ThreadSeoService.php
 M app/Plugins/TopicDraftPlugin/Controllers/DraftApiController.php
 M app/Providers/AuthServiceProvider.php
 M app/Providers/CqrsServiceProvider.php
 M app/Providers/DatabaseServiceProvider.php
 M app/Settings/SettingsSchemaManager.php
 M app/Shared/Resources/lang/de/admin.php
 M app/Shared/Resources/lang/en/admin.php
 M app/Shared/Resources/lang/tr/admin.php
 M app/Table/CategoryTableFactory.php
 M app/View/Components/CardComponent.php
 M app/View/Components/Forum/CategoryListComponent.php
 M app/View/Components/Forum/PollWidgetComponent.php
 M app/View/Components/Forum/SearchBoxComponent.php
 M app/View/Components/Forum/ThreadListComponent.php
 M app/View/Components/Forum/UserProfileCardComponent.php
 M app/View/Components/HeroComponent.php
 M app/View/Components/NavbarComponent.php
 M app/View/PageBuilder/PageBuilderEngine.php
 M app/View/PageBuilder/PageBuilderRenderer.php
 M app/View/SlotRegistry.php
 M app/View/Theme/StyleLoader.php
 M app/View/ThemeCustomizer.php
 M app/helpers.php
 M bootstrap/app.php
 M composer.json
 M config/localization.php
 M config/security.php
 M database/migration-checksums.php
 M database/seeders/DatabaseSeeder.php
 M docker/php/Dockerfile
 M docs/openapi.yaml
 M package-lock.json
 M package.json
 M playwright.config.js
 D public/assets/dist/css/admin-tokens.da3435a93194.css
 D public/assets/dist/css/admin.8e2f3dfa4678.css
 D public/assets/dist/css/tailwind.ac16892fb773.css
 D public/assets/dist/css/ui-framework.2a6a998be6dd.css
 D public/assets/dist/js/admin-theme-bootstrap.f6e80a7a4a83.js
 D public/assets/dist/js/admin-theme-customizer.70396d70f55b.js
 D public/assets/dist/js/admin.fd3a9e3d1487.js
 D public/assets/dist/js/tailwind-config.4e86327f2967.js
 M public/assets/js/tailwind-config.js
 M public/assets/manifest.json
 M public/index.php
 M public/sitemap-threads-1.xml
 M public/sitemap.xml
 M resources/assets/css/admin-tokens.css
 M resources/assets/css/admin.css
 M resources/assets/css/tailwind.css
 M resources/assets/css/ui-framework.css
 M resources/assets/js/admin-theme-bootstrap.js
 M resources/assets/js/admin-theme-customizer.js
 M resources/assets/js/admin.js
 M resources/assets/js/tailwind-config.js
 M routes/web.php
 M tailwind.config.js
 M tests/Architecture/FrontendBehaviorPolicyTest.php
 M tests/Architecture/PerformanceQueryCountTest.php
 M tests/Architecture/RawSqlAllowlistTest.php
 M tests/E2E/forum-flow.spec.js
 M tests/Fixtures/snapshots/route_snapshot.json
 M tests/Fixtures/snapshots/translation_snapshot.json
 M tests/Fixtures/snapshots/url_snapshot.json
 M tests/Frontend/admin-theme-customizer.test.js
 M tests/Integration/CspSecurityHeaderTest.php
 M tests/Integration/PlanAuditVerificationTest.php
 M tests/Unit/AdminCategoryCommandServiceTest.php
 M tests/Unit/Cqrs/UpdateThreadHandlerTest.php
 M tests/Unit/StyleLoaderTest.php
 M themes/default/admin/categories/partials/form.php
 M themes/default/admin/dashboard/partials/system_health.php
 M themes/default/admin/partials/head.php
 M themes/default/admin/partials/header.php
 M themes/default/admin/partials/theme-customizer.php
 M themes/default/admin/settings/index.php
 M themes/default/assets/css/animations.css
 M themes/default/assets/css/base.css
 M themes/default/assets/css/components.css
 M themes/default/assets/css/layout.css
 M themes/default/assets/css/style.css
 M themes/default/assets/css/tokens.css
 M themes/default/assets/css/ui-framework.css
 M themes/default/assets/js/builder/settings-panel.js
 M themes/default/assets/js/core/app.js
 M themes/default/auth/login.php
 M themes/default/auth/register.php
 M themes/default/categories/show.php
 M themes/default/errors/404.php
 M themes/default/errors/500.php
 M themes/default/layouts/main.php
 M themes/default/notifications/index.php
 M themes/default/theme.json
 M themes/default/threads/create.php
 M themes/default/threads/edit.php
 M themes/default/threads/index.php
 M themes/default/threads/page.php
 M themes/default/threads/show.php
 M themes/default/user/profile.php
 M themes/default/user/sessions.php
?? .dockerignore
?? app/Domain/Entities/TranslationOverride.php
?? app/Domain/Entities/UserThemePreference.php
?? app/Http/Controllers/Api/V1/TranslationOverrideApiController.php
?? app/Http/Controllers/Api/V1/UserThemePreferenceApiController.php
?? app/I18n/LanguageManager.php
?? app/Infrastructure/Persistence/RepositoryFactory.php
?? app/Modules/Experience/Domain/Repository/TranslationOverrideRepositoryInterface.php
?? app/Modules/Experience/Domain/Repository/UserThemePreferenceRepositoryInterface.php
?? app/Modules/Experience/Infrastructure/Persistence/DatabaseTranslationOverrideRepository.php
?? app/Modules/Experience/Infrastructure/Persistence/DatabaseUserThemePreferenceRepository.php
?? app/Services/
?? app/Storage/StorageFactory.php
?? app/View/Theme/HeaderConfig.php
?? app/View/ViewModels/
?? database/database.sqlite
?? database/migrations/091_add_scope_to_theme_customizations.php
?? database/migrations/092_create_translation_overrides_table.php
?? database/migrations/093_create_user_theme_preferences_table.php
?? database/migrations/094_upgrade_page_layouts_schema_v2.php
?? database/migrations/095_add_is_popular_to_categories_table.php
?? public/assets/dist/css/admin-tokens.6e74f6c72fdb.css
?? public/assets/dist/css/admin.19ea362972dd.css
?? public/assets/dist/css/tailwind.5a2f54f3ec68.css
?? public/assets/dist/css/ui-framework.341af5add621.css
?? public/assets/dist/js/admin-theme-bootstrap.16cfc9c1ffb2.js
?? public/assets/dist/js/admin-theme-customizer.0b5c7eb4543e.js
?? public/assets/dist/js/admin.045d3dd928b4.js
?? public/assets/dist/js/header.7179724f7a37.js
?? public/assets/dist/js/tailwind-config.585ed57f8aa6.js
?? public/assets/dist/js/theme-customizer.08af619c858c.js
?? public/assets/images/
?? public/assets/js/header.js
?? public/assets/js/theme-customizer.js
?? resources/assets/js/header.js
?? resources/assets/js/theme-customizer.js
?? routes.manifest.json
?? server.php
?? storage/theme_backup_v3/
?? tests/E2E/manifest-coverage.spec.js
?? tests/E2E/pages/
?? tests/Integration/CategoryTableFactoryPopularTest.php
?? tests/Integration/CategoryWebControllerTest.php
?? tests/Integration/Experience/
?? tests/Integration/ExperienceApiControllersTest.php
?? tests/Unit/HeaderConfigTest.php
?? tests/Unit/LanguageManagerTest.php
?? themes/default/assets/css/postbit.css
?? themes/default/assets/css/sidebar.css
?? themes/default/assets/js/header.js
?? themes/default/assets/js/postbit.js
?? themes/default/errors/403.php
?? themes/default/header.schema.json
?? themes/default/partials/
?? themes/default/postbit.schema.json
```

## Dosya hash envanteri

| Dosya | Boyut (byte) | SHA-256 |
|---|---:|---|
| `app/Api/controllers/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Api/middlewares/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Api/resources/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Api/resources/CategoryResource.php` | 819 | `2293eb55b1d04fe5fba43e85ba5738c79dae7bd1ef63a5a6937b85e4a0fae67b` |
| `app/Api/resources/PostResource.php` | 704 | `359901e07a7b9c99add26f902c33c3a10fcd69af6a6d816dd854f9a1a4cfa7a5` |
| `app/Api/resources/ThreadResource.php` | 923 | `1ce6b5cfa5685d09fb181051d86c4ae2135425ca5908eac938bf2b5ddefb813b` |
| `app/Api/resources/UserResource.php` | 714 | `6ffe4333b5eef59d13f94dfc3c35780c4cb038f0435f63da32929ab1dbd09734` |
| `app/Application/Admin/Announcements/AnnouncementService.php` | 1121 | `27854a8180344db90b4564fddd15931dcef84a91e4913ddde29848ccd6ec43ec` |
| `app/Application/Admin/Audit/AuditQueryService.php` | 1119 | `f9564175e34fbd33661c198a345c115d49b3074f2f4af32ea77d64ce9e7ec2d4` |
| `app/Application/Admin/Auth/AdminAuthService.php` | 1268 | `e0e67270120d31d5e26f37a7a704ed0de9b2271d6ed98d368a9a76ab27a679cd` |
| `app/Application/Admin/Backups/BackupAdminService.php` | 1131 | `a78f3ed60a95a0cfaff4b0de66b2988840680c06206daee7662350bb9ffe82c7` |
| `app/Application/Admin/Badges/BadgeCommandService.php` | 3216 | `98d8549ec6e1f2f68cbdb4d8f02228d44cbe6845be82174dfba764ec8d8eafd1` |
| `app/Application/Admin/Badges/BadgeWriteData.php` | 322 | `6f3d4d1912be647aeb1e98580e3ffd31c1b0f0f1fed6c7e00babd878ce4e00e2` |
| `app/Application/Admin/Categories/CategoryCommandService.php` | 11818 | `baa75a60030b303ed509bd9014ed79e03e044257825f8aa97916ea875a5abe15` |
| `app/Application/Admin/Categories/CategoryImageUploaderInterface.php` | 234 | `5acb622d478ba6dc34addc6da6b3943392a385b50cb9e41d1c4a757a648ac3ad` |
| `app/Application/Admin/Categories/CategorySeoWriterInterface.php` | 261 | `74ef353971d4898eefb701482f48407cf2de9d6c6a3f6669eea26b4a61b10f6f` |
| `app/Application/Admin/Categories/CategoryWriteData.php` | 674 | `f16bd23a52911b1d044db083f039cfd319ec3252b8d642f2262cb509ae8563d0` |
| `app/Application/Admin/Contact/ContactService.php` | 1229 | `287ddbae8fad3507e61766e4e5cdc7967ce8d4283b0e60fcaafd98ff6a0838db` |
| `app/Application/Admin/Dashboard/DashboardQueryService.php` | 4821 | `3a8d54d925365591bbf1fe874aa2a8880ef557ff05f2a93fc22b6a25557562ea` |
| `app/Application/Admin/Honeypot/HoneypotService.php` | 2243 | `9d5096cd7f65d6bb598630b1d3c3e56b8af3efe2245f3816f7c8ff0d06daf627` |
| `app/Application/Admin/Languages/LanguageAdminService.php` | 896 | `6e71d0205db3b44512d6c901df659b53a59eeda7d5d81592cc3fb873db7504c6` |
| `app/Application/Admin/Logs/LogReaderService.php` | 773 | `30f531eda46ba71ef8f48c0aa7cddde0b7246e79f679cf42f129dba8cd2bdf71` |
| `app/Application/Admin/Mail/MailTestService.php` | 1185 | `f183f208c60c21a1431ef06c9f88e9bd0428441228f96727152be62c74c7c921` |
| `app/Application/Admin/Media/MediaAdminService.php` | 1107 | `e0ae4823f8da7143690c5c8b7719d84acfc9c7e942456261e71fab4b30ed5b02` |
| `app/Application/Admin/Members/MemberCommandService.php` | 3908 | `b8f0dabe5757e8fa095ed1202e6284537538f4d5669eebaf53ce048b938260fd` |
| `app/Application/Admin/Members/MemberQueryService.php` | 2975 | `e20d9af69bd79c2bb63a5573c2623dc4c17f45b61b3daae7db7675e18230b2be` |
| `app/Application/Admin/Moderation/ModerationCommandService.php` | 1481 | `9de0cf81808e38ccff60f761a0eb35127aa7cade33a22c7151000853cc064c51` |
| `app/Application/Admin/Moderation/ModerationQueryService.php` | 958 | `237a0e31e3c53f58627e8ef37439ca79ef5c69d5dc20a53b12162bb4e914c86c` |
| `app/Application/Admin/NotificationTemplates/NotificationTemplateService.php` | 3838 | `68496a66727aa0c98ba5a1d3b2be5dce7b1c98e5d79d0ba2731ec0c3263fc8ad` |
| `app/Application/Admin/Outbox/OutboxCommandService.php` | 932 | `ed987da84171ff825ad9757c26d521f3a3a83d5c6762dc64f40a74eb2ddfd57c` |
| `app/Application/Admin/Outbox/OutboxQueryService.php` | 855 | `ad740474e4ea128cfd9532cf9e522930446dc8fc6221abb74dea0ce57c3c3892` |
| `app/Application/Admin/Plugins/PluginAdminService.php` | 2611 | `167783ab5213f641b3fadb500b3365e1660633361b603484dd9db2bea660db9f` |
| `app/Application/Admin/Polls/PollCommandService.php` | 3032 | `1f389c746668ff87d9d6f09a01c03f6ea3df9fd76bdccf9632dbfb15c6d38958` |
| `app/Application/Admin/Polls/PollQueryService.php` | 754 | `05716b08c098c0b9b106bad58598513e0f46be0bf4f802ecadefc0b781d08428` |
| `app/Application/Admin/PostRevisions/PostRevisionService.php` | 2390 | `0a22d9e18ea207bc6ddc646c2565b4c08599a8c9e6f41768b3961f65c34f0247` |
| `app/Application/Admin/Prefixes/PrefixAdminService.php` | 4996 | `93224ea9750f03d8e3b0687c3614ed90dcd8e433be3abee8b27e1f72e7563d7c` |
| `app/Application/Admin/PrivateMessages/PrivateMessageQueryService.php` | 2695 | `380789fa1daf81a43a0248d039418b6b615bc4369473996e828432f57c3f20aa` |
| `app/Application/Admin/Queue/QueueAdminService.php` | 2163 | `35f2e4bebb01731190c7fa6871a484c884e558a1072bc1a629f903ddacb315d3` |
| `app/Application/Admin/Roles/BadgeDesignParser.php` | 2030 | `1d97a1b5a6d9ee3f6eb57571cb1a8143217f6fa60ab8708a1c8e129187a9dd15` |
| `app/Application/Admin/Roles/PermissionCatalogService.php` | 5965 | `fc195802173fe344dd4539a1c2aaae4a52fbe6fbf8d0df66a04fdd340b0c247e` |
| `app/Application/Admin/Roles/RoleCommandService.php` | 4528 | `1e70e174d615b08502b14bc0598c35bf0237f3e076cb52131b4ea4e3d4ce4ccc` |
| `app/Application/Admin/Roles/RoleQueryService.php` | 2484 | `3b655ffd71d4d1935ffdffbeb33f606b87337efad991a05fb3b382233efa2b91` |
| `app/Application/Admin/Roles/RoleTablePresenter.php` | 6627 | `8b77bc71f94203cfd92d09d99656ebaff2830ce437606ff409fdc91cadeecfbc` |
| `app/Application/Admin/Search/AdminSearchService.php` | 3031 | `7e14e7d0b12ccf025e2a7243b0d6acac9c840b15f6a2dd826f9c9d137458a215` |
| `app/Application/Admin/Security/SecurityService.php` | 778 | `adcf3be69b864c855d1de8d642b389f720963f52a642d394345b97e05f6fb6c9` |
| `app/Application/Admin/Settings/SettingService.php` | 2802 | `f9310763f6b452d5ac3bd1dee8885595c194029e10ee56c6b3e728256fb50652` |
| `app/Application/Admin/Social/SocialLinkService.php` | 8441 | `87ed6422f8a378b967c03fb9c7f3a1a5f4bd99cc5a48c91dfa258a7d86019990` |
| `app/Application/Admin/Tags/TagCommandService.php` | 3255 | `86a759e20b82af07aaec290dd26735494b66f38d0ed819c727805be5213dd7fb` |
| `app/Application/Admin/Tags/TagQueryService.php` | 555 | `85d49734f3252110aa470101e22831507826d9733fb14ed2d503fb25328a524c` |
| `app/Application/Admin/Themes/ThemeAdminService.php` | 914 | `a360283b437badb9944c181a7a7c2b473ed7600bbd0ed1effec9ec88e8e186a8` |
| `app/Application/Admin/Tokens/TokenService.php` | 2052 | `47adbcf1d921798e2a7f60efdaf90334989a688cf1d1a39e6516d58862967797` |
| `app/Application/Admin/Topics/TopicCommandService.php` | 7061 | `6ab644b5bf960578a243605bea29e4f97bc6c7519c614b301eb82c562fdae6fc` |
| `app/Application/Admin/Topics/TopicQueryService.php` | 3207 | `19a28f7eb1c778e2e887ca42925b99ffd8286357ffc0e6f0d832c730268c97a5` |
| `app/Application/Admin/Ui/UiShowcaseService.php` | 6624 | `80a020340ff8672294f8ec8be5d77240b92470083d06b5ec94bd00fcea46cae3` |
| `app/Application/Admin/Webhooks/WebhookCommandService.php` | 4271 | `72ede0378edccb9f36881c5ab3a2b02c6f59a0fa0dd26c19d0ee98b933c533ba` |
| `app/Application/Admin/Webhooks/WebhookDeliveryQueryService.php` | 873 | `a1ea4a35faa790d9f6f1a327ecac6b4888925fa7a177f6e997c8b0ed96e892a0` |
| `app/Application/Admin/Webhooks/WebhookQueryService.php` | 595 | `cfa6b92a4862888ff0223294d1273fac09c1e3ac99ebbacb33ba5cc7d999f1c6` |
| `app/Application/Auth/OAuthAccountLinker.php` | 4836 | `41ba07794e38ad8ada1dcf528d1dd1188e8358ceda844fc30dd873fe3514792c` |
| `app/Application/Auth/UserSessionService.php` | 234 | `d6b9394ffcba8ab0a80a9ace0dcdf8993615cf621f0aa097538ae27732fa56fc` |
| `app/Application/Contracts/AiModeratorInterface.php` | 403 | `a773e3c52c332b7f19ec5c6e3fbcb8003d06b521f17d80a6ff137f91f17f7722` |
| `app/Application/Contracts/AnnouncementRepositoryInterface.php` | 309 | `cf39fd3c4497a4180936caae398f003ed5e3cacaaa98639355ae1f92ca59d2e7` |
| `app/Application/Contracts/AuditReaderInterface.php` | 165 | `93e3bf66046ef6bd91a6c6ccaf426f97bf3426f3655982951364fade9c48d434` |
| `app/Application/Contracts/BackupManagerInterface.php` | 654 | `0386b8cf374440347d581e0dffe0e09691a35205785b2de829e2a35d40c759fb` |
| `app/Application/Contracts/BroadcastPublisherInterface.php` | 216 | `4f201e2274b919a7f8a35230f6348ee5ccbc39632bf623b5e336c22d12716bf8` |
| `app/Application/Contracts/ChatbotNotifierInterface.php` | 589 | `8648128a361b8d038068033a65d53dec77d7c2a95f17dc09398dfbb961fdee2b` |
| `app/Application/Contracts/DiffRendererInterface.php` | 264 | `b81c3ff2f1881acaef9942973fd3bce56e456c9be5a3d451aa4c18b9edb9b4c2` |
| `app/Application/Contracts/DirectMessageManagerInterface.php` | 464 | `83cdc6156e22f432dd237005e0fc486dbcc8317f5ba26ea59aafe3cfb85abf5a` |
| `app/Application/Contracts/EntityStoreInterface.php` | 1379 | `bb5111ab50a2d510666d39bf9a85af4185994bb8c481bfd570b65b0160cb0a99` |
| `app/Application/Contracts/FailedJobRepositoryInterface.php` | 193 | `90dbabf07d73aaf949ee6c0914560025d87a127ac6a7f6f8016653f384d587b9` |
| `app/Application/Contracts/FirewallManagerInterface.php` | 314 | `4a006103cc0f72984203d10fa466c0e132194883c051abed243a333dbdce6d42` |
| `app/Application/Contracts/GraphQLExecutorInterface.php` | 258 | `9a53638fb78c36f4683038c1cbdf1d9b4a84f8cdfba968584f94282e089bd18b` |
| `app/Application/Contracts/HttpClientInterface.php` | 283 | `ca4a0a2c0cabc2bebd7e039778bef65dfa9c7274165dcd64b2ee482d2b302c4f` |
| `app/Application/Contracts/InstantSearchProviderInterface.php` | 166 | `ad630a88fe934465cccfe8d493aa8fc48ed1058864334c3dc4bfe1f8a92c4c26` |
| `app/Application/Contracts/LoginSecurityInterface.php` | 543 | `af72c89cee8ed538cfc4fcd5495ae0b855fe47e50aa09f23f371729c01f5cd53` |
| `app/Application/Contracts/MaintenanceManagerInterface.php` | 503 | `5773afd6395960c5c6653650ad82af18ef0f258c6e07c145bead7d60586926df` |
| `app/Application/Contracts/MediaManagerInterface.php` | 248 | `e04ad82566782bb622bbf52ef1e6b71396987a7d01f32f8303adfaa69793c18f` |
| `app/Application/Contracts/OAuthIdentityRepositoryInterface.php` | 409 | `e754f4e36b0bd74b6b4b0dd235028bc3bf51d581b4688fe1e788a4216bfed5cb` |
| `app/Application/Contracts/PageLayoutRepositoryInterface.php` | 195 | `518df53705ca710de4a8473864c8914220dcac1e5ccb19cab4c73a0538911d9c` |
| `app/Application/Contracts/PrincipalAuthorizationInterface.php` | 232 | `dbacd88b5cf307c70cd231457edb2999775973d74ed887dc001ba2e65a11e9a6` |
| `app/Application/Contracts/QueueWorkerHeartbeatInterface.php` | 257 | `84eedeb46d11a8b8c21b9843790f94851b79421fb845cabb97c7cd635b92be53` |
| `app/Application/Contracts/ReadinessProbeInterface.php` | 146 | `bf73bf8105c742914c732821479f21bd30221381a9a20e507915112d1a0ed2c7` |
| `app/Application/Contracts/RealtimeStreamProviderInterface.php` | 436 | `c52489251be5bbf9dd9e55b612f01f67b8bbe89f72d074ebcc9227307a6d652e` |
| `app/Application/Contracts/ReportRepositoryInterface.php` | 284 | `63210bd0452a2faaff3ba982d485dbad062978c073a2b80bd92a57a41c603d74` |
| `app/Application/Contracts/RichEditorManagerInterface.php` | 379 | `eff9cced4a367459861c9ed8fac3244910212354ea56b4af67b89ff8b8e23a40` |
| `app/Application/Contracts/SchemaDriftInspectorInterface.php` | 153 | `bddf14055e4d4e9d1fdf45ababc40ddf9bde9124d8b0675a961da3fdc12ffdd0` |
| `app/Application/Contracts/SearchEngineInterface.php` | 471 | `82d82195f350ef86d3516fb568e201ac424b2e449691796d8352cdff81434b5e` |
| `app/Application/Contracts/SearchFallbackInterface.php` | 190 | `396cca3f1347f821fa173abe7312655a2c3fcb8c9cbb204db3b1dd1922759a9d` |
| `app/Application/Contracts/SearchQueryRecorderInterface.php` | 200 | `b8672c57fbdde336ea6800fb71609ea38bba6cf0615c23e1d3758bb1e1f48835` |
| `app/Application/Contracts/SessionAuthenticatorInterface.php` | 234 | `cfcb8fe4c5c7455471d86c23be0307298ffbb8df957b24510030e0b5e9867c5d` |
| `app/Application/Contracts/SimilarTopicFinderInterface.php` | 265 | `e427c7c4d217038e3c2edfe1591ef8ada8c08adbbaae8a0f3b94dc9e61a6ce6c` |
| `app/Application/Contracts/SpotlightSearchProviderInterface.php` | 168 | `984829fa081e33e3757696edad7b524d8b5e1d46c3899872475818933659a101` |
| `app/Application/Contracts/SystemMetricsProviderInterface.php` | 157 | `2bbd7aff657b2f80177c69edaae29d28e19e0d5b604fbf7a82626c6d1b4d922b` |
| `app/Application/Contracts/ThemeCustomizationRepositoryInterface.php` | 211 | `e352809c651eb7ddf76f8fcfc65d075bf9393d60e174a75ec40b8e7095a43b96` |
| `app/Application/Contracts/ThemeMarketplaceProviderInterface.php` | 273 | `f16ad4b812f2c378f7c7cc2810d46d0e3544ab0b80d4cc48ad2ba923ff8586e3` |
| `app/Application/Contracts/TransactionPortInterface.php` | 173 | `6eb5a690f69556c6638d62265c2511ce7127ac99f1e123b5af16e1fcca68dfa3` |
| `app/Application/Contracts/WebPushDeliveryInterface.php` | 189 | `d077551ef3766d5ca111a1bce6f790b07c974f62b95556b7707d806e0693677a` |
| `app/Application/Contracts/WebPushManagerInterface.php` | 554 | `b99d9a715b436c22c9f4351a522a663959dc316b12d59f1af5ac8670ff1d2fcd` |
| `app/Application/Data/HttpResponse.php` | 369 | `068e887b96facc0d50bf4c01c3d8edf35731c06855b7b95cfd9a424d6c326ed6` |
| `app/Application/Feed/FeedQueryPortInterface.php` | 174 | `97176bff807a718a9175c9b4ccf7422dff2df1e8d16507d9ca24c7aee166ab90` |
| `app/Application/Feed/FeedQueryService.php` | 221 | `5d56ba868b8de61045686d8844f309c973108de8480143c314d740991dc2015a` |
| `app/Application/Gamification/LeaderboardQueryPortInterface.php` | 197 | `d661c61b6c527890ad8ad96f890b3e0e296094cd2280bd701a80029fd53ffba0` |
| `app/Application/Gamification/LeaderboardQueryService.php` | 258 | `d0558f9d653c5b25343b95f5ab8640003c6a0a88eaaac46bee38962163063faf` |
| `app/Application/Gamification/QuestService.php` | 214 | `15b6d700556cbb31bfa5cad9a8af8482841c74b9fcf0ff27a693d28ee325365a` |
| `app/Application/Gamification/ShopService.php` | 210 | `133906444a47a26926b3acfb1ca0ed83ebfa3962514f08d79f67b898f3eecc0e` |
| `app/Application/Gamification/StreakService.php` | 218 | `0d94949d3f7add7f7a9eb38a3e5fcf190d4d9b593298aa994112940b64c5afe9` |
| `app/Application/Notifications/NotificationCommandPortInterface.php` | 203 | `be49c414f72dd2b1edad1c46c669a28dc5a36e4968bd51a75d946f09febcc34e` |
| `app/Application/Notifications/NotificationCommandService.php` | 270 | `0447eb244c41537e52c14d7c0465e8db05b835e1576ba5b2f16dafd3a4cc2189` |
| `app/Application/Notifications/NotificationQueryPortInterface.php` | 199 | `483b6cc6f01b38911a97ab538873429fc31d1c24a77ef687c1ea31f851c93af9` |
| `app/Application/Notifications/NotificationQueryService.php` | 262 | `399e923667911b206de99c2b134d32cd9f21fd1ebac75cc354c2885282d43dc5` |
| `app/Application/Services/CachedForumStatsService.php` | 1610 | `072421e744d61a2d9555c4a7ad35f028a6858fb8e335fbc45625bbea5db43f8a` |
| `app/Assets/AssetOutputCleaner.php` | 5452 | `614a09582697067e1f5e838b20af4a1bd99c133f56f4fcd16f684c4164d6949e` |
| `app/Auth/Contracts/OAuthProviderResolverInterface.php` | 207 | `26567922748132654c10211ae10d39598fcddc7bb4938588fd28c8762f6666d4` |
| `app/Auth/Contracts/PermissionCheckerInterface.php` | 187 | `2a5bbc2673b8ce4575db71190b3c52c0a2c2fcc3eca871173eddf144ea475e12` |
| `app/Auth/EmailVerificationManager.php` | 1340 | `15d8325d882b07b27a31aee297bd9b748a577306f6e163f2df9b049c94367c13` |
| `app/Auth/Gate.php` | 1330 | `6bb9b797a5f5af3a88f2e7085beeed851f84015bce93bbd414049b1f87c3f629` |
| `app/Auth/JwtManager.php` | 2365 | `689e1bd3ea040c2e2eac4a35bc5971e7ac837ca9f9da20cd3cbd9af89bea6d2f` |
| `app/Auth/OAuth/DiscordProvider.php` | 1035 | `37fc06952ed6f4973347d14bbc55b4cddd942568c9394e44cd67c7aece2ed3c6` |
| `app/Auth/OAuth/GitHubProvider.php` | 1029 | `440b67ef1af79501a27985467ffba829b94b860e7598ac4885f77772650e062f` |
| `app/Auth/OAuth/GoogleProvider.php` | 1043 | `b851b9cbd43487540fc732ad507f564f545adac6d71e55661e3ccd9cfd4b59a5` |
| `app/Auth/OAuth/OAuthProvider.php` | 4272 | `fd57d2b3ac280835927a7fdad2dcde339fefbf1f70fab8080ee7314f61cbdf92` |
| `app/Auth/PasswordResetManager.php` | 1847 | `3be844fa0598daaa7e73256e9fab20d11c46b02057927595d6d4ff666055fc00` |
| `app/Auth/PersonalAccessToken.php` | 5456 | `5c388c8cd1140f29955a3bf7e85d65fbe1138e7ecf4c2c0f34915d183edd5b84` |
| `app/Auth/Policies/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Auth/Policies/CategoryPolicy.php` | 889 | `df14fb4f589e98af171a7bd2eac05d375453fe8e4f485facd0d222bf5ba3fa1f` |
| `app/Auth/Policies/PostPolicy.php` | 982 | `799a30ab337d0bc1a5fdf21c3de342c2316d029a2cc86dba8a859f198af51ebb` |
| `app/Auth/Policies/ThreadPolicy.php` | 1041 | `0bf43709580c2daab4b1b8a2bcfa3f310a4b9dcb58e193d94f4fc83181cf2b46` |
| `app/Auth/Policies/UserPolicy.php` | 964 | `df3aa68f47c5c919eb5aa708d92a89bf13b2bd80ff96b9d23c94647f93a7757e` |
| `app/Auth/RbacEngine.php` | 10017 | `7733ff187c7497f08633226e55a136cbb73862a2fe964734da4776b9a2342e07` |
| `app/Auth/TotpService.php` | 1100 | `ac57e6f88d7a0409a41d44a1669902a7962fb9780e2087a656d4b295762e570b` |
| `app/Auth/TwoFactorAuthInterface.php` | 421 | `159db26855c4c9d965492e00008de9126da3aae34888b2921a01a75f7bfa7a3b` |
| `app/Auth/TwoFactorManager.php` | 2729 | `273ef67b321beebe53138f181274ae140816d584f7d3f8396fe3d72e1815fec7` |
| `app/Cache/Cache.php` | 5221 | `df9a028a0887d8c8e10a2132e64c0175dceee62c3c838df6c007bfed0f3e4711` |
| `app/Cache/HybridCacheManager.php` | 3627 | `c1313648839d7beed87d7e25658d16223c32f36958979c58e170cc8807ce34df` |
| `app/Cache/MemcachedCacheDriver.php` | 4038 | `415aaac097cf9290082f29263f90bbabdc2cfbb3e5a5d1d4d03feea298ea87bc` |
| `app/Cache/Psr6CacheItem.php` | 1519 | `87a2f00e899e45dc5856d876186a10dbe97e14c13eb62d3b14efe199d44d3b50` |
| `app/Cache/Psr6CachePool.php` | 2527 | `b39c58550cfef6954153a067a2ce5d694947218f190c662e63e9dd75dc1be08c` |
| `app/Cache/RedisCacheDriver.php` | 4636 | `e8f30927efe5d4e6aa3793613292c8035e235c92f634517689a7e26b1df97041` |
| `app/Console/CommandInterface.php` | 221 | `f7fa6f2d962f8be3c0856e32202da97808985807e3187edfbd6f3d7d6312b410` |
| `app/Console/Commands/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Console/Commands/BackupCommand.php` | 1097 | `ffd4465fae93d668ff65d52e0a89c6ee7c24429f75e37db26b8df386ad665852` |
| `app/Console/Commands/CacheClearCommand.php` | 760 | `b13635a0fba79f91485950f6629b40e6e262c8362731d247607be94bbc3e2602` |
| `app/Console/Commands/CompileThemeCssCommand.php` | 918 | `b426b802af38d8d06e16df2b8c2dfdb78637614b68034c6dd60551e82aa85dea` |
| `app/Console/Commands/DbMigrateCommand.php` | 1119 | `490966e2416cf78a6ee27ed7d43658b06a1c2c3bceaa6485f4992d3d01a138cb` |
| `app/Console/Commands/DbRollbackCommand.php` | 1130 | `1ab7250a09d19d87e155021bc82af513dd13f918ccea8f04e5cc906aa590175a` |
| `app/Console/Commands/DbSchemaInspectCommand.php` | 1111 | `91a95dc66746b5d5c89c67b15b5cc477ae513213ab211381a5eedaafbe3b6ac9` |
| `app/Console/Commands/ExportLayoutCommand.php` | 1791 | `be6f8949fd7049d04ab82fc134208bb47f2381e000e1699cc6f1b3ab2c71c7f3` |
| `app/Console/Commands/GenerateApiDocsCommand.php` | 2363 | `801a2e76ea7d96ed13616f5c41715750534bc1bf50a099dbedfa9c3558ae1e58` |
| `app/Console/Commands/ImportLayoutCommand.php` | 2010 | `ff7ea39db04a5589a8d278fc23ebb8c2c2ccc8ef482ed87d5f9c9bd0af024426` |
| `app/Console/Commands/MakeControllerCommand.php` | 1977 | `af37e2c4b6681967db54d846a46e5232721d5eb9d35dc9846ab503e276002157` |
| `app/Console/Commands/MakeEntityCommand.php` | 1329 | `8f8b7c2426ebf11ceb4395116a3fb32b83d2e3d2260224960fa415072575d460` |
| `app/Console/Commands/MakeMigrationCommand.php` | 1062 | `f13f4fd445acc859721caadb328208f2274028833e5255e3e25f87389a05d1bd` |
| `app/Console/Commands/MakePluginCommand.php` | 2673 | `02859e2bc640e83a66e3fb0e791e347b03cd092da312e35fb4a99da55a725a95` |
| `app/Console/Commands/PluginCommand.php` | 842 | `6329c54bc483000a07af36217f0a93193c708802cc17f9a7e6b6f3004445cb21` |
| `app/Console/Commands/QueueRetryCommand.php` | 2089 | `3435268fe0dad39328db27cb5390335976de8a0fc9cd400cca8fed4b7a157f92` |
| `app/Console/Commands/QueueWorkCommand.php` | 1124 | `1e7a8b8ab09016770fefde83bd5a8e8d62470ddb90e4ce79334291687f39ca61` |
| `app/Console/Commands/SearchReindexCommand.php` | 1744 | `b227d06d4eaaa5f9b60a2c29edc3953fc8b9c4a7dc4f53f88dde503102f8bb6f` |
| `app/Console/Commands/SeedCommand.php` | 1212 | `c7f790b1dc0ed6fd254e88672c132ad15020bcbefcaf7661d16a6e5b69723b85` |
| `app/Console/Kernel.php` | 7455 | `d1f55c110388e2db5ca38ceb59b2fb7fd1948825228f8bfba4d727e1782a77af` |
| `app/Controllers/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Controllers/AuthController.php` | 302 | `a243686ddc1ef00ee5a08068d1aa5b02e1b1a13671f786d526ce751a496c6039` |
| `app/Controllers/HomeController.php` | 1560 | `0a06a654b2dd1975cd792867e63e1d9ceeb9ecfc0db5e24b20b1cab6755369b7` |
| `app/Controllers/ThreadController.php` | 167 | `be76df2472a84cb3b0564d13e60e47d0b62faf4ee0cda85afc689b36717a8057` |
| `app/Core/App.php` | 2494 | `cf30bf28210379f4cfab4eb2f3e7513002fecb2ab9b561e575bf3f3b1cbf36ad` |
| `app/Core/Config.php` | 1318 | `38df560a8fa51de9d1a79425d8537f25130032fd89fd549bc507f4c1ecde1bb9` |
| `app/Core/Container.php` | 4100 | `f7b1f1f2abd71309642d209e7f1eeb1c07a26f8ff3e993c97817614ef77874da` |
| `app/Core/FeatureFlags.php` | 784 | `e39102319d6a1451d181dbdf3de83655b7cda67a72cc3dc50612c3513ef691dd` |
| `app/Core/Features/FeatureManifest.php` | 1224 | `5475650328c6fcc5b0e0051adbfeece6a4ffb5d5190bdd79153f5722c3e4a94b` |
| `app/Core/Features/FeatureProviderInterface.php` | 359 | `7d3a6f30de07d86d398e4d968cc2cdf14281779fe83cec160659049dcf130282` |
| `app/Core/Features/FeatureRegistry.php` | 2708 | `08dec76b7ebaa43c4f6743fc7607bd05367247a7753f103412136e1313dafa71` |
| `app/Core/Features/FeatureType.php` | 148 | `cc3223c762f6067f054f7c1cea0c97a20d11ae97604796979c7eab8f236400cd` |
| `app/Core/Http/MiddlewareDefinition.php` | 823 | `a876faa506df8b48405d47dbce06e86c2a538a1efaa2da4f966b833a860a6f85` |
| `app/Core/Http/MiddlewareRegistry.php` | 4701 | `a2b4a036303ccb424d5e0480782ede94b9bf87f78345005abd897362eddb8b3a` |
| `app/Core/I18n/TranslationCollisionException.php` | 383 | `52fcc4de815bead480519942fc2efede2db61f997ca726efc220bd19e6b23b95` |
| `app/Core/I18n/TranslationSource.php` | 1124 | `1460b012413c28a3eff98da17b21f3ee65a412b4562a8325b7e31b9b3426930a` |
| `app/Core/I18n/TranslationSourceRegistry.php` | 5728 | `c1ba140ee090caf8ceb52a49b8ec1d084319570b9986fad9829440f499df86b5` |
| `app/Core/OpenApiGenerator.php` | 1424 | `9726b4708b1a1b28c5808c6dd646a12b952dec90819322d16d704948942557d7` |
| `app/Core/OpenApiGeneratorInterface.php` | 186 | `85130194d79c12b2fc2257fe3bf2305ea29427d3551eb65ff41f2b66b7977e8b` |
| `app/Core/PsrInterfaces.php` | 53 | `41218fd5d3b9e6c0266dbaa90bb64c9a90da53a31a75bcbfe249331b45cc7398` |
| `app/Core/Routing/LocalizedPathResolver.php` | 3443 | `e68aca2477a30d062a34fe66646ae06ac12746f332ed6e61ccd1e9a415696eea` |
| `app/Core/Routing/RouteCatalog.php` | 5396 | `94fac534fbec33c506500cb2462394539e03ec57b422ce9b91cf3ad7906f5895` |
| `app/Core/Routing/RouteDefinition.php` | 4875 | `da059b86c5bbd280b196683b0bc492d0dc24083f21966c16b1beef0d1e42a2e4` |
| `app/Core/Routing/RouteRegistrar.php` | 3990 | `f08d7e34fbc1f55b630c65c0da3a0807c5770e2205d9fd345be4f9b63c408991` |
| `app/Core/Routing/RouteScope.php` | 134 | `cf940443f65b3809d3ed35c70092c3c99755be8b8b2b0aaa239cdcb334656fcd` |
| `app/Core/ServiceProvider.php` | 327 | `1d311cb3cc341341e57b5e0274b0685ce07a0bae4582574da1537595dc3845da` |
| `app/Core/SingletonTrait.php` | 519 | `0490d221d23daa3baeb2548d85e9e2a90e5cce63809c002158bc1e3ed3843922` |
| `app/Core/View/PluginViewUnavailableException.php` | 479 | `63be76a007fb7c9a0b9145fc7d5473f0a1609a76194a3abaf5a6c5e571e4ed0b` |
| `app/Core/View/ViewRegistry.php` | 4348 | `493ed1e2318e9d9da15073dc224a5a28a4794a26303e7d57158cde1b577055ef` |
| `app/Core/View/ViewResolver.php` | 4672 | `d65a04c7e5c436f0fe721f1a6a642a806c6fbfec7e6be65bb198350eed28f69e` |
| `app/Core/View/ViewSlotContribution.php` | 1001 | `34f82adabd1dd54872cd62562b1416daf21b999e9713081e1ce67b5bf9258ecf` |
| `app/Core/View/ViewSource.php` | 911 | `a5e920298f6278c10b94f9e7874539f9c2e2fce2e5c56ccd473674e84fd21963` |
| `app/Cqrs/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Cqrs/CommandBus.php` | 5314 | `cf589788d39a368a11e616a03c7adf0ca4c0563069fb740cb7c1a422fbb27f86` |
| `app/Cqrs/CommandHandlerInterface.php` | 145 | `3de82c131b9e7ea7247e70ee09a014a9b92b2944226ec07491bb244bc49d4a8c` |
| `app/Cqrs/Commands/AcceptSolutionCommand.php` | 357 | `4828aed6b6f2151ebace7a1a52e262dd706eff64369a679d02236758b91d15fc` |
| `app/Cqrs/Commands/AcceptSolutionHandler.php` | 3078 | `21fa64bb125729f32ec24c9c9a6d8130d4667559a964a9a2e682c73628c3be3d` |
| `app/Cqrs/Commands/Badge/CreateBadgeCommand.php` | 367 | `882033467ba1db1a5a22d07f091f664bd0c4cfb75cc4fa8172a80944139af594` |
| `app/Cqrs/Commands/Badge/CreateBadgeHandler.php` | 1411 | `68d86272504505a5e408d283d0dac7f03d013998695092c50519c49fc02d4cec` |
| `app/Cqrs/Commands/Badge/DeleteBadgeCommand.php` | 241 | `9948092c96f06f13d19e797e64844dec03077d04046eaee54e63aadc599f2f1c` |
| `app/Cqrs/Commands/Badge/DeleteBadgeHandler.php` | 810 | `039a63a52e99a84b1f7f268d057368606f4dd36d80ec0b2a4d7c1535458b56b2` |
| `app/Cqrs/Commands/Badge/UpdateBadgeCommand.php` | 391 | `64e657f12f9ef73f2942e77e9cc8a7c67e03b2ed0acdd3b79f12d0afda2b9ef8` |
| `app/Cqrs/Commands/Badge/UpdateBadgeHandler.php` | 1477 | `e673f45df9593cd1d0a35bfda89bda430c7cd14a4ab5468c611941169fbc4d13` |
| `app/Cqrs/Commands/BanUserCommand.php` | 268 | `b06327b6557992c9e727d36343323bb7aa3a75155cdff1bbecbdbaf950e99f29` |
| `app/Cqrs/Commands/BanUserHandler.php` | 882 | `ffe0e6916988b006fec1bb5d29762c66d92499a9331b2a921ee9539da29e4ad4` |
| `app/Cqrs/Commands/Bookmark/ToggleBookmarkCommand.php` | 281 | `e4d7d25aa4bfea099c8c658cc041c0ba2e4d926443a9743a276f7293af0174f2` |
| `app/Cqrs/Commands/Bookmark/ToggleBookmarkHandler.php` | 1092 | `1c50b845f70c30f2014a91942b7776b562d27b50319e0de4579569908f1c84a3` |
| `app/Cqrs/Commands/Category/CreateCategoryCommand.php` | 451 | `bf5ed09b92a00efbf0b7bd9a7daede2da79aec8c9fcc731e9382b11d00d1a5c4` |
| `app/Cqrs/Commands/Category/CreateCategoryHandler.php` | 1788 | `cd969912b8089bf571d6d6b702d875b7fb79da784852dded968da3ebd516de30` |
| `app/Cqrs/Commands/Category/DeleteCategoryCommand.php` | 247 | `fc39bb0575077f36762d46b5cd969cc77cfd971b93d3654c4390685a8988104d` |
| `app/Cqrs/Commands/Category/DeleteCategoryHandler.php` | 864 | `91698039dceea322a5b84a5348d31d4dbaed5c72da7dae97d56a91b34f1e1428` |
| `app/Cqrs/Commands/Category/UpdateCategoryCommand.php` | 475 | `d85b41c572e9f86b4c4b0f214b3b3a7eececdc142866f0bece823ec3f93e3c5c` |
| `app/Cqrs/Commands/Category/UpdateCategoryHandler.php` | 1799 | `016adc00393b49397e66dd369969d2168966f28a688f2e90e168dc3ad86bf2cd` |
| `app/Cqrs/Commands/Conversation/SendMessageCommand.php` | 322 | `5fed8fb6d5ead2f0927a4b126e34d2d87ff74e7bac22a2e1b0f75a467c2ba573` |
| `app/Cqrs/Commands/Conversation/SendMessageHandler.php` | 2115 | `74f28a3e59c4e3c7f1f37b4a12c3c601d44ffb30b6e005748f4d59097c9103a6` |
| `app/Cqrs/Commands/Conversation/StartConversationCommand.php` | 363 | `9defa46e7ba5a314e36ed6221d3f9ca6eef066b3b4257daef54a6818bb719b1f` |
| `app/Cqrs/Commands/Conversation/StartConversationHandler.php` | 2530 | `c860b71242f3940bc3a563f8e23e5e03f81947527f01da936abb6a1200f5d210` |
| `app/Cqrs/Commands/CreatePostCommand.php` | 303 | `f91663eb8731e4c69d963c282a4565fa57f24ef06691e6dbef8a370adcb58d6d` |
| `app/Cqrs/Commands/CreatePostHandler.php` | 2254 | `a53903444f64e511a1b6b07fb39ec0c088a658a56257c8cad31ab49d0b0e3ae8` |
| `app/Cqrs/Commands/CreateThreadCommand.php` | 1173 | `c349dabe129fb41270ff1f4994c7411a98e4f90167b3b0143c2152fa3fb208e4` |
| `app/Cqrs/Commands/CreateThreadHandler.php` | 3981 | `f7c83f8c4981ebae9c14d63c22f2091d1713ea4a79e722a3113526f72816fe9f` |
| `app/Cqrs/Commands/DeleteThreadCommand.php` | 283 | `3438aa1e36f0681bf0741e526db4287846345c877cebf5bc8e0453ce9f10e080` |
| `app/Cqrs/Commands/DeleteThreadHandler.php` | 2528 | `a2caeba30e2b78d3e5aecc0fda3e0636c15d477580889a511c0406c69c48af34` |
| `app/Cqrs/Commands/LockThreadCommand.php` | 271 | `3b020a450ce994da46275e71a242347048f529a9723439a0f5c365218977cf00` |
| `app/Cqrs/Commands/LockThreadHandler.php` | 967 | `74759884d019732052d6842e5e7e7427335c1ce42d6c331e4ecd90e11891ac48` |
| `app/Cqrs/Commands/LoginUserCommand.php` | 283 | `029ac9c60345bd1cbe18543b37fdab1873dc75435ca992385dc212a7dfcffa37` |
| `app/Cqrs/Commands/LoginUserHandler.php` | 1536 | `37311c6524860f51aa96b126615ffad81958c600a4281b8dc407fa1b4d1547e5` |
| `app/Cqrs/Commands/Notification/MarkAllNotificationsReadCommand.php` | 265 | `721f4a553392c0ab6ee9bdf468721d157d377c16555cc0eaf8320a3a73b30d4c` |
| `app/Cqrs/Commands/Notification/MarkAllNotificationsReadHandler.php` | 717 | `6bfe30148198ab9b3484a79198f12bbb5c484b31f2b2497c8c10a1a53aeda36d` |
| `app/Cqrs/Commands/Notification/MarkNotificationReadCommand.php` | 297 | `3bab6e31667d4d6e80d5a4dc3a34cd088a74ccf00184e89adedf5684c5bb1f3d` |
| `app/Cqrs/Commands/Notification/MarkNotificationReadHandler.php` | 1194 | `4739cb6362ec68092d8aab8bad3570bd4b9ba4b3d1a89d68ba5172f6cc436651` |
| `app/Cqrs/Commands/Reaction/AddPostReactionCommand.php` | 358 | `785e77a343fbacde2167a9da9caa5bde2315a11f4b234bc43caa6c34c9b4023d` |
| `app/Cqrs/Commands/Reaction/AddPostReactionHandler.php` | 2825 | `b01b08a53bb2f754d9f695720d89372cd21be327d05dfcbaed7b09dfd46df6f3` |
| `app/Cqrs/Commands/Reaction/ReactToPostCommand.php` | 394 | `1bf9b068421a8e8e1a9cc5c006f3044d132a333d81b577ab97e03fb7337d9858` |
| `app/Cqrs/Commands/Reaction/ReactToPostHandler.php` | 2171 | `eae9b3ef51cc34fceb2efbca2528f8d843c5bc64a2c86e70d09f56684e70c3a4` |
| `app/Cqrs/Commands/Reaction/RemovePostReactionCommand.php` | 361 | `6f16fbbcbc937482a20a90136f6b484fc96b1822e207825c9d2e283ca824db5b` |
| `app/Cqrs/Commands/Reaction/RemovePostReactionHandler.php` | 1840 | `cb355c74b2e4fd723868d53eaa253aab93ab501fa46602fe0a6c7c9e324d50e4` |
| `app/Cqrs/Commands/RecordThreadViewCommand.php` | 248 | `c943ecb450a1785246f5dffb44e68045de337763c061cd0ed9f2dafcf3c33a20` |
| `app/Cqrs/Commands/RecordThreadViewHandler.php` | 1234 | `0fc1481237bb41bd601d5c1299ac00dfeb9d633cfc4feefa7878b7daea33aae6` |
| `app/Cqrs/Commands/RegisterUserCommand.php` | 319 | `c3e6e34bf4e5147f1c98e0c29320d0bf5dae9e11abb43cc3056b1051a5c2a182` |
| `app/Cqrs/Commands/RegisterUserHandler.php` | 2649 | `3c21b94f806b4309c991fd45956f416af2728d2196cd6528196cbb188eac1eaa` |
| `app/Cqrs/Commands/Role/CreateRoleCommand.php` | 356 | `93b9c3f2a32fa66dd38f79855637b700b690eeec0d3fc5dd5a31e9a2f87fa628` |
| `app/Cqrs/Commands/Role/CreateRoleHandler.php` | 1716 | `2114962fb616a036b85d366a8e6becefab5b6d6a70f70dfa56fdf5343f4c1adf` |
| `app/Cqrs/Commands/Role/DeleteRoleCommand.php` | 239 | `f5166e18cb65f5b417093d84faef8ac54a1aae5f9ae9e8752ff3120ac6f44ae2` |
| `app/Cqrs/Commands/Role/DeleteRoleHandler.php` | 992 | `6669aa09d3e5e9a8609b625f0f5d887dc9764a16fb6be59eb6a14dfbfc275ccd` |
| `app/Cqrs/Commands/Role/UpdateRoleCommand.php` | 312 | `4b139ccae7e56f4659c591b3f954eebc4c8d93719f50f644403318d4fa35b2a6` |
| `app/Cqrs/Commands/Role/UpdateRoleHandler.php` | 1516 | `71303ec355d1c8b252d90b85f46ca996fd34aed0d23b2503e1d02a1b9a15d830` |
| `app/Cqrs/Commands/Settings/UpdateSettingsCommand.php` | 281 | `779ddd0e340c4ce386b25444a7be0a70d3ba0a5d76833a808ec7b5d4073d1ee9` |
| `app/Cqrs/Commands/Settings/UpdateSettingsHandler.php` | 1110 | `bdb308b08458714b01ff6daff81ce6d9a798d8540180444a1c0874aeb1083c1e` |
| `app/Cqrs/Commands/Subscription/ToggleSubscriptionCommand.php` | 289 | `7fc8f49ba5e921654fc89daf5975e73d6735f9f5069922dc601e56827682f5e9` |
| `app/Cqrs/Commands/Subscription/ToggleSubscriptionHandler.php` | 1148 | `52489ebedd5be39fd7db60e983800fc3dd3e219cf098cf774c9e4e77add79f0b` |
| `app/Cqrs/Commands/Tag/CreateTagCommand.php` | 321 | `c1a11af42bd40bea63d182f7f6601dc8449df9bdd6457115aa39e9f3b1b060a7` |
| `app/Cqrs/Commands/Tag/CreateTagHandler.php` | 1506 | `daa89a51523ccc1280f1ba35393ffb93b8c20bcba784a0b1c45ee3b0c65b1362` |
| `app/Cqrs/Commands/Tag/DeleteTagCommand.php` | 237 | `174b40ed7f4c34a38fdd0d54dfed5d131033abd9494f2aa77743bd7237a03533` |
| `app/Cqrs/Commands/Tag/DeleteTagHandler.php` | 778 | `29ac9670c0d9be6eac64978e1cc4a6a7e7c41a246771d1fb06108c98064cd01b` |
| `app/Cqrs/Commands/Tag/UpdateTagCommand.php` | 345 | `8500ab59825883659dbefccff0327bbc1da045befa0f0497f2fe50e89abed6dd` |
| `app/Cqrs/Commands/Tag/UpdateTagHandler.php` | 1507 | `56292db13c1fcbfbd434718c6fea62b0eacf1f9fadd761f8dd84c8c8fa32ee3f` |
| `app/Cqrs/Commands/ThreadPrefix/CreateThreadPrefixCommand.php` | 653 | `f81a12e69932cbc67ee284abc87f25f5cd9bd8ba8b6d0eb62f4fd7358fd3729c` |
| `app/Cqrs/Commands/ThreadPrefix/CreateThreadPrefixHandler.php` | 1939 | `d71d571a11518a842bc9fc6ccbc0c00ffd8c7c17cd2ae3cc99a94a902f1e14db` |
| `app/Cqrs/Commands/ThreadPrefix/DeleteThreadPrefixCommand.php` | 255 | `2b2387219b085b76a027dd9c5d2085b1c20dcf3603d2fa35f0df5b2a04805522` |
| `app/Cqrs/Commands/ThreadPrefix/DeleteThreadPrefixHandler.php` | 954 | `2b37f929a95452b9439e18fa1d7f293801c5386f1e6e3db428ec830d59090c10` |
| `app/Cqrs/Commands/ThreadPrefix/UpdateThreadPrefixCommand.php` | 677 | `dda1222541c0926b00ff213458bad774795a3a5be205ed37eab2d33095d00953` |
| `app/Cqrs/Commands/ThreadPrefix/UpdateThreadPrefixHandler.php` | 1944 | `3d256faf0ecf54fc247359554795ed31928ec806c51f8e9e5b4f63139780d104` |
| `app/Cqrs/Commands/Token/CreateTokenCommand.php` | 315 | `b477f96af3e6b97da8dbec659956b40dbb102e57dce70c827a7273360f214e8f` |
| `app/Cqrs/Commands/Token/CreateTokenHandler.php` | 1642 | `9d01e00e31d908045297421fdc7ef277b7adeab73e479a49a7ce1a46dd3a93f7` |
| `app/Cqrs/Commands/Token/RevokeTokenCommand.php` | 260 | `b179fe43310b05063d6fcd8fab7db5a8bea33e0c5da7d933fd3fcbcf8d0ec85f` |
| `app/Cqrs/Commands/Token/RevokeTokenHandler.php` | 1013 | `9d8a8638f76cb2e18e74a039265e3c0c7f94823d4b17acd29dd1bcba76fdfe1d` |
| `app/Cqrs/Commands/UpdateThreadCommand.php` | 474 | `24bb9f9626cad50f107552738f039e707f893d880d1153f3b11596c67fc54e0f` |
| `app/Cqrs/Commands/UpdateThreadHandler.php` | 6229 | `7345222e8f6a0417dbf0bb595b68e8157c0a9bc07daa1b8becbb9c306f7c056f` |
| `app/Cqrs/Commands/Vote/CastVoteCommand.php` | 335 | `7c7b5503c201e577fc78a1f1b2b8e7e339a00301d7a454daf7a46ff6503f98e3` |
| `app/Cqrs/Commands/Vote/CastVoteHandler.php` | 1530 | `5bd0cf5f7fb5969d29bccf813f89edff5a0da76cf060da1d875a604b27193ca4` |
| `app/Cqrs/Outbox/OutboxDispatcher.php` | 1338 | `a23578ac439cb77f3ffdd0b44b4e5650d6c6995fc1ea7337247985fe64b4d639` |
| `app/Cqrs/Outbox/OutboxProcessor.php` | 1686 | `8c6d40ac4b4fe988f0b7883d7e82720a8545cbcc3f27ad06148a3e71c60b1b8c` |
| `app/Cqrs/Projections/ThreadProjectionHandler.php` | 1153 | `5fc5403b914c1f4f3ffd45b85f7174188e1e1c19f650ffae1542964256d80eab` |
| `app/Cqrs/Queries/Admin/BadgeQueryService.php` | 614 | `6e067e7675397a37032a695acbf14f217a189318d780645a6c9d802ebf51dffe` |
| `app/Cqrs/Queries/Admin/CategoryQueryService.php` | 2294 | `dd8c92c9bab101fac3aca59c2eb16623640e5d904b973f9d9098433c4857bd3e` |
| `app/Cqrs/Queries/GetAvailableBadgesHandler.php` | 726 | `d3b45dbc3d72766bbbea96847626f8e31fc120d8e6d81bcdf3114c8bf4965f4a` |
| `app/Cqrs/Queries/GetAvailableBadgesQuery.php` | 254 | `cd631021047b0969177ad05247eae5360ddf017bc3a87f1de2cc7ea794597514` |
| `app/Cqrs/Queries/GetCategoryListHandler.php` | 801 | `ac6035f2824f039e22ada4ea4b05e40bf5cc7e8cce3e9cbf47efb2dc93edef73` |
| `app/Cqrs/Queries/GetCategoryListQuery.php` | 246 | `6234c59bfe9bd9dca9665e9366c33329cd91af62dfc65a678f76bbb24afefa2e` |
| `app/Cqrs/Queries/GetConversationMessagesHandler.php` | 793 | `b0339fd446f746c0f786c8201ce9fd3238ecccca27be4461e8030dd7469b3487` |
| `app/Cqrs/Queries/GetConversationMessagesQuery.php` | 316 | `c94142a82aea0b402701613c67f0a37c66ae811fca9dc3f8d118156e7e59fa3e` |
| `app/Cqrs/Queries/GetPopularTagsHandler.php` | 582 | `f2dd42f59e0a356c9031a54fe515d9550e555b9d6fc0fd2be7846b8617a68b24` |
| `app/Cqrs/Queries/GetPopularTagsQuery.php` | 239 | `6fa76af4c4ed2af1e78a8dff4888d896f173f10e0a95bfd034c5eb6695521ced` |
| `app/Cqrs/Queries/GetThreadDetailHandler.php` | 2353 | `8e5b08bc41fce9c001de21761fe68dc47ef3c8ce2e8ac16c2eac3a4693c14d92` |
| `app/Cqrs/Queries/GetThreadDetailQuery.php` | 238 | `6261b9ab8631026cecdf11daff0d154ce74b61a5181565d5a636d3654cc7a4f1` |
| `app/Cqrs/Queries/GetThreadListHandler.php` | 733 | `4a34994e0babc8578275dda040daa9ff91f350e4e9c2d43c6a0d88bc73b192e5` |
| `app/Cqrs/Queries/GetThreadListQuery.php` | 312 | `709f20e710bb85a0ab7138b26cf8ec0ce83b080a462326a8986d2f7c83589626` |
| `app/Cqrs/Queries/GetUserConversationsHandler.php` | 706 | `94fddd67fd8d87e478c66b9bb820ff013b875878ba4f88a63feb10c3a9b9a144` |
| `app/Cqrs/Queries/GetUserConversationsQuery.php` | 305 | `cdde64bcf6a6ada0bda286db5fbb7723b50b781b8d9de1f3db305055c168d088` |
| `app/Cqrs/Queries/GetUserNotificationsHandler.php` | 696 | `577b4648e8ef23186908188f9850688b2f2f2c0f36c8d18a7ae8591ba43f028c` |
| `app/Cqrs/Queries/GetUserNotificationsQuery.php` | 273 | `f4ddf272badf5c3caf3549a545121bff6d9ac3f5e2b2ef7255d1cca815e6ef70` |
| `app/Cqrs/Queries/Reaction/GetPostReactionSummaryHandler.php` | 873 | `470f7400d57d9a31de0217136edf0f7e1853d7f903ee74e8059def0475a6880f` |
| `app/Cqrs/Queries/Reaction/GetPostReactionSummaryQuery.php` | 329 | `48c1c352eb8763c9bf5b5fe5127e76b71d7a3ead98e7f8646428021a1ad103d0` |
| `app/Cqrs/Queries/Reaction/ListPostReactorsHandler.php` | 520 | `1a62d402f8531ca9fde4e7bd3bb0eceb6deb9077e44632728cc9b15dacb3aef4` |
| `app/Cqrs/Queries/Reaction/ListPostReactorsQuery.php` | 356 | `631aada669e020d071ca59ddaa680e524c5a3dc4949b22ea15026c3801844d7d` |
| `app/Cqrs/QueryBus.php` | 1643 | `0e436e923d48d91d32ea8e2501adef13e5ee19d3b6ecc285dfaed1a097888c4a` |
| `app/Cqrs/QueryHandlerInterface.php` | 141 | `d6773c9dfc8e98261d6a3e49c32a476f2ce3a39dea688561a56746e7b1e4a7e1` |
| `app/Database/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Database/Attributes/Attributes.php` | 271 | `2137310cb4f655f04f17273a0789d1e3764e0f44a06d720064933f66d0891df8` |
| `app/Database/Attributes/Column.php` | 305 | `e32bd7af05628a0e1f354bd6e1b7c3026b1aa2de406708b45693d05e208f21e1` |
| `app/Database/Attributes/Entity.php` | 211 | `0b84a6accddaf82e3404a5defaac05b6f6f70e7f2e3be67d4a7c50d17189dbc1` |
| `app/Database/Attributes/PrimaryKey.php` | 225 | `f193474ced6c748c7d2b007849263c119b4cc7d6d658e31a1ed17cfa0ebcc110` |
| `app/Database/Attributes/SoftDeletable.php` | 229 | `e41a5f553ce8b0e086cc9b8c0ef9a601e291a6bd18f8b120cc758bcbf3b4f251` |
| `app/Database/Attributes/Translatable.php` | 232 | `b71ec01031bd3a09a9b4bc13231a739a7c56c0e63f0aa34ec6455ecf50d5e405` |
| `app/Database/Attributes/Version.php` | 144 | `814664cd58bde9a54f3bd7d6bc6015af2cd6d51ce2c975cf9908c061ac74622a` |
| `app/Database/Connection.php` | 7343 | `6dbb729af5dbb21071dbe8816b285a39cd24181f932149d526106aa61cfbdbac` |
| `app/Database/ConnectionRetryHandler.php` | 776 | `be5b1efc5d1a11722b367512687f3a7b7a741ecab4255dae66d287e9fc8e3c39` |
| `app/Database/EntityManager.php` | 29041 | `024a5eb0c9f84206be48bb2fc97bf4a5f84a0f8f56a4e68ed346f52d3eea4a80` |
| `app/Database/MemoryPdo.php` | 21024 | `89ecf05b1affb5e2e2cea7fe2f6494cfaebeb47d566442290d109449dcccc707` |
| `app/Database/MemoryPdoStatement.php` | 2644 | `9ec5379bf71320610c96d3c4e971c17fdf6f2dd82f95615b5920650aaf19538e` |
| `app/Database/Migration.php` | 6390 | `ce66ed62927fde5a78c238597ed079245ddc14d9e15efdfa741421ebc03dd615` |
| `app/Database/MigrationDatabase.php` | 2019 | `c077f2e9a5927b19697dbf7139345b36f367f49561799ac7eeb0ceaf4f8e0156` |
| `app/Database/MigrationRunner.php` | 5373 | `43acb2cf78fe4a0f7c9ccf25ae0c9c7281602b689fd1ef11234a092ad590a725` |
| `app/Database/Schema/Blueprint.php` | 6252 | `c35257788603cee9131db1b5d4c96814139a6c0bf423b80d16636ef809407152` |
| `app/Database/Schema/ColumnDefinition.php` | 1616 | `1b31d3dd849e44b34b64822e1e177ccc8259dac5d76b4fae2caf3f92e707bc43` |
| `app/Database/Schema/ForeignKeyDefinition.php` | 873 | `3a7aa271a1d10bc9eeb8c257d5542ce258f1fb19bbaea807f3be76589747c507` |
| `app/Database/Schema/Grammar.php` | 9101 | `18813c6a3b48cd4049d57d81ddf948619e28a08f617c955d8167302904d5b251` |
| `app/Database/Schema/Schema.php` | 4568 | `96d6de7bc659ae7c8a3704841f119c08968af11fa084dfaddca3ac57561f139d` |
| `app/Database/Seeder.php` | 144 | `fdad96a4245cd62b51fb76abf578b344996ecbcc799bb24826ec70b82706cfc5` |
| `app/Domain/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Domain/Entities/AiSummary.php` | 491 | `a3750409ca50c372bda41d56dc01937f8b9d7c58acc551eec1f9c9d0aed4747b` |
| `app/Domain/Entities/Announcement.php` | 623 | `5e334971c5c4a7a91986e727a992657cc7017b002fa414554c7ba4195541e9f9` |
| `app/Domain/Entities/AuditLog.php` | 456 | `4f531290ea5e00b491d8b63c3fdc5431a4758045a290f62719713dad56a49892` |
| `app/Domain/Entities/Badge.php` | 416 | `6200aa3395b81f8d716ca0d1683cb5227a3d3b7a3c5714af47703a35a21d79ff` |
| `app/Domain/Entities/BlockRoleLimit.php` | 152 | `e3349697e0550c44f3e3e8bd113493253d936ecb69e77d2fa1a5f171fdd43ff0` |
| `app/Domain/Entities/Bookmark.php` | 276 | `23676154cd4b80b78abdad843c1698a44563e3696083e7e2d9f55685f15fa743` |
| `app/Domain/Entities/Category.php` | 1005 | `afb975f9101084ea8310fe3aea0c761756e68b8b42b207355f04c42128056966` |
| `app/Domain/Entities/CategoryRoleAccess.php` | 317 | `db5a1c7b6bde0caa07ae286fe71fef647e76e3162cdeb701703a58ba56bd0083` |
| `app/Domain/Entities/CategorySeoMetadata.php` | 630 | `91d81e266f3086824839e13fa3ef740467fc18da0b724acf1e771125d3b17b74` |
| `app/Domain/Entities/Conversation.php` | 396 | `88666cefe868e28d81cbb4754999eb58055f4b68c81a5a8fc4af5d39bb893e0a` |
| `app/Domain/Entities/ConversationMessage.php` | 426 | `d454e4cddd06ec7419ad43c22c5a5e4d19aed58e103ec1aa99edf24b9359f95b` |
| `app/Domain/Entities/DailyQuest.php` | 430 | `af28920591dae9b4e57c3de098381f76f388fc0d321983d6243ecfec36e84a19` |
| `app/Domain/Entities/DmConversation.php` | 364 | `4a67ac7876f3dc7fdb4576da27c09559b118b901b5bef536a5221721a1fe987b` |
| `app/Domain/Entities/DmMessage.php` | 372 | `589f967a93386d7dbcef4af0da97d48735c07de62a89266c20952a92ca9dacdb` |
| `app/Domain/Entities/DmParticipant.php` | 155 | `28ef24635771035f188c92d71d05eab8174fbf2a2c6e33a24444664cdc9d23f8` |
| `app/Domain/Entities/FailedJob.php` | 341 | `6c0f193cd8b99fe7d548a46766ca21b17d7f3b58dcff6b2773d5eabbc97a5c87` |
| `app/Domain/Entities/FirewallBan.php` | 354 | `e00446d823c734fafa9620bbf0a0232e6e3857b5df63a4e9cd4d7a50ddcc9d95` |
| `app/Domain/Entities/LayoutRevision.php` | 377 | `71024a905380546105c6dcc9cda98d01c967ec2971f87f5c6efc119a2260c30f` |
| `app/Domain/Entities/NotificationEntity.php` | 381 | `c74a6c55c632bb8435551d75d649ea49d58aecffafc266a9ce21231fd2186081` |
| `app/Domain/Entities/NotificationPreference.php` | 427 | `2ad4fefcd157f091b7752e6400cca018fe3626a7785e353ed8212628300b447d` |
| `app/Domain/Entities/OAuthIdentity.php` | 476 | `a4079df4e0d3fd908071bed47b09032b23c7cd18edeb11971200c1cf83ade2e6` |
| `app/Domain/Entities/OutboxMessage.php` | 790 | `300140d50f8d0056c5f96555df0e0f5425067745aad5d74bed31e5bff7972a01` |
| `app/Domain/Entities/PageLayout.php` | 659 | `1082f3fe73ecc5ad3da87af18195becf4f8fb3798992a727dd2293360a8fc2ae` |
| `app/Domain/Entities/PasswordReset.php` | 282 | `1a46a3d9878b9b2426602edf327d17deba247b152ca1e9eee39e36ff025a7d24` |
| `app/Domain/Entities/Permission.php` | 431 | `54b8e14f448fd56ace0e6f88deceb9bc5b0ff339036fbcfb261d85fc9262f3a0` |
| `app/Domain/Entities/PersonalAccessTokenEntity.php` | 516 | `83b0b3862c25b0de2fb18c2d7b9035503ff9b1a1fa413fbc6721ff4fb326d419` |
| `app/Domain/Entities/Poll.php` | 586 | `f7e4b5e15be345ec95097b4491f6dcbd21a196280f1bd7c6f10c00cdfcf88641` |
| `app/Domain/Entities/PollOption.php` | 213 | `69be35fffb3bdb42fd38fd6e86f3820e0fbf048eccc775ddb76475ff27b86ee0` |
| `app/Domain/Entities/Post.php` | 931 | `29abb9c3504acd589dd7658729d647454bae719c03bcbfb106b37fa376522170` |
| `app/Domain/Entities/PostReaction.php` | 287 | `f44997d9d64ea6d6b436208df8e25cfcc3a238bb7676a719ee427c770020d58b` |
| `app/Domain/Entities/PostReactionSummary.php` | 684 | `65ad60e4ad954ecf269877db3488ef06cf0cbb15dbd036124c00447d3782f1b7` |
| `app/Domain/Entities/PostRevision.php` | 420 | `23a75476cb0fb164063d3ee9d2548863b79fad7d4292ed2805083582e0d41b16` |
| `app/Domain/Entities/Report.php` | 418 | `1810e9c2d4a9bf87d9ddae4aebf33c0a5935a42869e341bff52fc849512163b5` |
| `app/Domain/Entities/ReputationPurchase.php` | 461 | `5a74b933ca20795add45680b7137b61b2d34e0f2633cb12dc9d7b0e556f2fa6e` |
| `app/Domain/Entities/ReputationShopItem.php` | 420 | `e1ab8d69e191538aa68152d42e74b03ade58f0837d4fbc1a1e85d5a88c474ed0` |
| `app/Domain/Entities/Role.php` | 1747 | `02821cfab7817a9da6e98466064ccc50bbd71f14e416ebf96c0055a7b2b5077d` |
| `app/Domain/Entities/RolePermission.php` | 219 | `b8b56b4ce7ac9b16f422b5d6dfea700d64f60a9a6c5acd4abed4bf6eb56f9c53` |
| `app/Domain/Entities/SearchQueryLog.php` | 353 | `b3e5f05df97108c4f04a2d0e2a27b09b4dc482079e811b6ba1131736e2d2ba82` |
| `app/Domain/Entities/SecurityLoginAttempt.php` | 553 | `e4b44429341ebfed2ed62d054349dab0fe84d77299678550f055832622b7620d` |
| `app/Domain/Entities/SiteSeoSetting.php` | 845 | `9ade9554dc16ed664ea7570082b596ecb28e4d1df407b487cc758a69ae7ab95f` |
| `app/Domain/Entities/SystemSetting.php` | 290 | `1912a8682ec34a026e0612eb6c242616b277faacfe12d8faf371d076a65abd00` |
| `app/Domain/Entities/Tag.php` | 439 | `c021014def079c5f11e8ab4898202dbc075f7c33ab18d193442edf164116782c` |
| `app/Domain/Entities/Tenant.php` | 431 | `7a90336956c0761eb9050ceb4541c1bfaaea7a0f72165554f6e1389446c00da7` |
| `app/Domain/Entities/TenantMembership.php` | 382 | `86f0f942893aa925d3c62454837a6a8ff0ebd96ac71b34407b327eb2f1846630` |
| `app/Domain/Entities/ThemeCustomization.php` | 557 | `a507a2a9ec66b93981fe974c26294f0bcf23687a20efc16181dd72b3a7170f1b` |
| `app/Domain/Entities/Thread.php` | 1205 | `d55572466218aa8b5ef09cf01deb08b8cda5e1611a474e228ef3917cd2d8bb40` |
| `app/Domain/Entities/ThreadPrefix.php` | 685 | `b9ab914d08794d59b692e20236fd115bfde0e645eef132ef5c2774b0fed4234f` |
| `app/Domain/Entities/ThreadSeoMetadata.php` | 572 | `bded5310f91247c3d393d3a4c293bda608f1cdb46d3ff2dfec6892b436a095c3` |
| `app/Domain/Entities/ThreadSubscription.php` | 286 | `77b863b81f021b9e221355e2b3b8ab82cd65712096f407ba57b40b5d44f9b460` |
| `app/Domain/Entities/ThreadTag.php` | 143 | `c0a95037f75af1f676c884bae7d99d08e7ac4de10b78d4d8440636b59c3bcc83` |
| `app/Domain/Entities/TranslationOverride.php` | 637 | `7cc8913e2303290a621cd25420f097d436c497c4442e80d80df6d4932df19f5a` |
| `app/Domain/Entities/TwoFactorRecoveryCode.php` | 357 | `ae1c8fa9e0c14b62d350a3f3537dd66e88bffadd465bf0e327b086c918d49348` |
| `app/Domain/Entities/User.php` | 1822 | `2009131a3978bf6aa6382b316121fe99201ad233c5527ef829c3cf3f0793d46f` |
| `app/Domain/Entities/UserBadge.php` | 276 | `3bb33afd1e70316f194d0f82b3e80a6640f1cbd2a421588697ccb378b7bebad5` |
| `app/Domain/Entities/UserBlock.php` | 309 | `8a686e942191db5c5cc3045d3dc591aae643e9369d6e35bc40cae25e903e1d6d` |
| `app/Domain/Entities/UserQuestProgress.php` | 327 | `ba501277037d2dc5ff45d79cc15de397705a66ba2d1a428d484878defdef8afd` |
| `app/Domain/Entities/UserSecuritySession.php` | 671 | `7611507c8925be808d894d263564ed3afb4b4faffc0417f07022d6216ac76d34` |
| `app/Domain/Entities/UserStreak.php` | 265 | `73a3d51ab222c806eacaeecd505e46c45a16ef6fd7474272ae3689a64fc6f82f` |
| `app/Domain/Entities/UserThemePreference.php` | 522 | `32189ba3f7492fc3a391dc4e019bfcbbe91036f35962be400f85e7411e66b3f9` |
| `app/Domain/Entities/UserTwoFactorAuth.php` | 518 | `7512270d9ed6b962f255ea21af906806802e50a2b6804f0e199b8dcc0e72560e` |
| `app/Domain/Entities/Vote.php` | 372 | `566087e5e6898008542aa23163e01ec1a879512ef872b78982fe7501b2817174` |
| `app/Domain/Entities/WarningReason.php` | 380 | `40fc2cbc1ec04deec85fba818018eb1751b6479f936bfd3c5ec3b1c851aa7302` |
| `app/Domain/Entities/Webhook.php` | 379 | `5bb4b05550077964ba0f9db9ba72feae1812eaac5264ad93591c4b9d24580c68` |
| `app/Domain/Enums/ReactionType.php` | 489 | `62b6f70eeb7532640901b6c8bebad05b958d7014d19e365aacff8b23dff6688a` |
| `app/Domain/Enums/RoleBadgePreset.php` | 3859 | `6ab1c5aba55fbff79aa2edf983a6340e9fd6dd3e9776e103b69d7612bf13db81` |
| `app/Domain/Enums/SocialPlatform.php` | 6448 | `eac6842ded6b63a0b3a5e6fdfa065dd42beac645cde3f451fc712f68fa989718` |
| `app/Domain/Enums/ThreadPrefixIcon.php` | 3704 | `5519d2fcd0312b7111ad61e452cfbea2a79922a0292bd9ca8ef3c4a7c76f9719` |
| `app/Domain/Enums/UserStatus.php` | 1356 | `9f99f9b7cb740cbfb9d5a711b048651ce41539562e1023afa9215353c6d7ebf8` |
| `app/Domain/Events/DomainEventInterface.php` | 282 | `cd22ef2fc3b88f36439bf8814a7f2e59225405eb8eec3d551745397262b1fe5b` |
| `app/Domain/Events/PostCreatedEvent.php` | 704 | `b31bfbfdd46c8e068c50d179f407a853cc13863a92b557214b1f54a1dd0bf899` |
| `app/Domain/Events/PostReactedEvent.php` | 755 | `5a62eb2808547250876f0cf4744d9d5925a65306f0cd0902493802dab99134fb` |
| `app/Domain/Events/PostReactionAdded.php` | 630 | `e7621c1846bc37c70145340d287e7faffad168ba8aefd4621533b75d298bd017` |
| `app/Domain/Events/PostReactionRemoved.php` | 632 | `2384b39a54d7fc844ae14b2e49538ac504d58733972063d5a3a0a6e99bdc234e` |
| `app/Domain/Events/SolutionAcceptedEvent.php` | 690 | `e01bef968d527aec107c7aa52b1d1e2768b28c762e548a307e6e4424e2fc92d3` |
| `app/Domain/Events/ThreadDeletedEvent.php` | 612 | `3b750a3ff6ecc6ae67d6a1913b6b53cd247f8861dd90512a4886e6adee79fd53` |
| `app/Domain/Events/ThreadLockedEvent.php` | 684 | `57488b3424ca4939ce338665766962e53e4f9dab86af246efa14a9e0cb158cc0` |
| `app/Domain/Events/ThreadUpdatedEvent.php` | 612 | `f9ffa88ad613721642baedab1aa15259c356cf30f80963d47ac804b4597a49ef` |
| `app/Domain/Events/UserBannedEvent.php` | 673 | `b6e92ada99aee17be558babd79b9faa2aa48f4ef443662b8ea4b8746d3ffe2f7` |
| `app/Domain/Events/UserRegisteredEvent.php` | 683 | `30f9c40a6085545bf729b2f16cbcc2f8b43ef6889d84679b02018dbcfbf8e09d` |
| `app/Domain/Events/VoteReceivedEvent.php` | 743 | `ab76d5e8eb82e63b37d8b69c944f1be01eb4cda117b2cd910e1bef1a1d8911ab` |
| `app/Domain/LocaleContext.php` | 332 | `10781621bee3cb19fcd657b9d052285dd067f15fc5b777b71778dfcd73243b84` |
| `app/Domain/Repositories/AttachmentRepositoryInterface.php` | 193 | `5ffb3d6c39713a7bde8f0deb032be0302f3971e4f5b145dbc4e034bbcf389568` |
| `app/Domain/Repositories/AuditLogRepositoryInterface.php` | 496 | `2d5fe6684a24412afb4195358b03864226209136426441411be239b225a0efc6` |
| `app/Domain/Repositories/BadgeRepositoryInterface.php` | 398 | `920e2aa52e7d4a220efc5d800d6dcc910b44cf29429f3d45bf9ad9d78e3c7af0` |
| `app/Domain/Repositories/BookmarkRepositoryInterface.php` | 295 | `72edd19b0fd200dc90ef5ed109151fd2f8f17b6e7a4eac15fdc394b489f10c01` |
| `app/Domain/Repositories/CategoryAccessRepositoryInterface.php` | 196 | `485e7e59c29935178a4d295e2c0b206da81b4ff54902800d941b26568144cb4a` |
| `app/Domain/Repositories/CategoryRepositoryInterface.php` | 184 | `7e340b0fc015f16eff39c78a2683b93a373b2bd5590d85aac0a9cef57c6b2268` |
| `app/Domain/Repositories/ConversationMessageRepositoryInterface.php` | 210 | `f12289fb8040a8f363f70b23ea468fcbb1ff09892978cd2c772e00e73ceb1805` |
| `app/Domain/Repositories/ConversationRepositoryInterface.php` | 432 | `1087decb41b530d875521a9a88ef554dbd9ef8369375d89dd559e4bf9f502e73` |
| `app/Domain/Repositories/DigestDeliveryRepositoryInterface.php` | 200 | `2ddecccb0e33cc957befe521cc777f0f1721f7f53680123982349e7cf9d05403` |
| `app/Domain/Repositories/LayoutRevisionRepositoryInterface.php` | 201 | `15ac13b89b7d433600c7d8f35e280770196d1fc45e39c995b549a254c1d60a19` |
| `app/Domain/Repositories/NotificationPreferenceRepositoryInterface.php` | 216 | `e915483aa103d2dc6e37fd7a691847a75a01df1d102900971b93999907ecdbba` |
| `app/Domain/Repositories/NotificationRepositoryInterface.php` | 501 | `94417619f5148e99c45f9e8172f36818cb7257ed6d533931f567f89ba97daf5e` |
| `app/Domain/Repositories/OAuthIdentityRepositoryInterface.php` | 203 | `2f4bb2678c451c7319546c4a4137ac51645fde1aae230c3264785509438e97c1` |
| `app/Domain/Repositories/OutboxRepositoryInterface.php` | 185 | `2d810f3a5fae71f4713119f304a44151129e299f49bca5b8dedfc3776ebff7d5` |
| `app/Domain/Repositories/PasswordResetRepositoryInterface.php` | 203 | `beaa629d948af368f0ba5c6e0aeeb0ad7c2bb21ff95e1567656769b052755e46` |
| `app/Domain/Repositories/PermissionRepositoryInterface.php` | 304 | `c619110448effa717ada95274a2820c4df84b81751b43bef3582822a4857a63a` |
| `app/Domain/Repositories/PollOptionRepositoryInterface.php` | 188 | `325047453512c94eec8d786c394e8bbb6bd388ba9f6a55031d529bdb42f19286` |
| `app/Domain/Repositories/PollRepositoryInterface.php` | 176 | `c735e27f40d05a3acb15f2ebacea743b2fe05112a9e98647431813358b4bc670` |
| `app/Domain/Repositories/PostReactionRepositoryInterface.php` | 197 | `2e78b25c8f18b7774dab11f5d03280070f81a755f9e87ddfafbf717ec35de556` |
| `app/Domain/Repositories/PostRepositoryInterface.php` | 176 | `dbd3eeea5fb70f1b9690902e51e10b651502bca18a5674ee3baa14e3f4b40050` |
| `app/Domain/Repositories/PostRevisionRepositoryInterface.php` | 192 | `7ccf4118642e4116ef408c8b1de31854ecc49bc15c65dfbde98b025ed4b40d1d` |
| `app/Domain/Repositories/PurchaseRepositoryInterface.php` | 189 | `f61c361f1edede9c19bb6d5e7e656831fd0baaff02baf31563ff73dbda4b4ecc` |
| `app/Domain/Repositories/QuestProgressRepositoryInterface.php` | 199 | `306cf1ee57ed6b7fe12e5bd5f00530348a0c135aeaf027e3814c1513a703b36d` |
| `app/Domain/Repositories/QuestRepositoryInterface.php` | 183 | `6faed422c819bbc6634bf2d19ae60950c0e81d53f5ab94608fd1e68072ee0bc6` |
| `app/Domain/Repositories/QueueRepositoryInterface.php` | 406 | `764226659125f2975c55d1763be4d852afc406e224b8d6f6821d6c2652463824` |
| `app/Domain/Repositories/RecoveryCodeRepositoryInterface.php` | 201 | `7b732671adc4169650f7763deb1ae3e27065406e626bf1126589b643ea7b51d1` |
| `app/Domain/Repositories/ReportRepositoryInterface.php` | 185 | `abbcd31de97c2598eb99a321034844a0dbac52fc53262c145e9eb0330071336d` |
| `app/Domain/Repositories/RepositoryInterface.php` | 458 | `df5b8dcbd52453a8547f9a30e7265d52560e402f410cb1d4a780b528029dfcca` |
| `app/Domain/Repositories/RolePermissionRepositoryInterface.php` | 205 | `3fcaf820171788d517d760e45f6a7ca09b42dc9af068104f897e9a571fddee55` |
| `app/Domain/Repositories/RoleRepositoryInterface.php` | 280 | `da3657a4687ad662e97a87214978f1ff5616b81a3e2628caf6803341dfe43e31` |
| `app/Domain/Repositories/SeoMetadataRepositoryInterface.php` | 195 | `9fbbb6c2029d141ee57eecb000f631ca9755ce291b2532d94e50446212b8adb4` |
| `app/Domain/Repositories/SettingsRepositoryInterface.php` | 502 | `3f0fbf5db5a46eb61c8b250c8d13788a2fbd86b00644428c823ffcc24b04b28d` |
| `app/Domain/Repositories/ShopRepositoryInterface.php` | 181 | `ca6b47bc847e33de374aa7939cbe9cb735bf61988c509f798277fc0ceead3612` |
| `app/Domain/Repositories/StreakRepositoryInterface.php` | 185 | `dfc9d26c4e4fc0da06798692941174e2e6683a2739a10813182febf1a778fbb3` |
| `app/Domain/Repositories/SubscriptionRepositoryInterface.php` | 363 | `c661bd0e3e301c467b3eca420f98c9013ac5df0f74c69c48d11f95ce5290c94b` |
| `app/Domain/Repositories/TagRepositoryInterface.php` | 353 | `86fc625e8b72e119835d208af13621a5ad955178767f06a5f152837a402ce70a` |
| `app/Domain/Repositories/TenantMembershipRepositoryInterface.php` | 209 | `ffa89486489bf7e31d701c14d639225fe2881d4fe9bf7fd059d76d862af2f812` |
| `app/Domain/Repositories/TenantRepositoryInterface.php` | 189 | `1cb9337627ab21b055b3ed2173019db017262c572f91e1aa3f500c3346797077` |
| `app/Domain/Repositories/ThreadPrefixRepositoryInterface.php` | 569 | `78df36af3ea6e0c26761c9dbb4b110a8251bdfe84898be23782fadc8ffbe986c` |
| `app/Domain/Repositories/ThreadRepositoryInterface.php` | 180 | `be72437a2eda32d9df42bfcfebc40faa5740cddc0f01da34c7397a96b19b48e8` |
| `app/Domain/Repositories/ThreadTagRepositoryInterface.php` | 186 | `7205f85c48d6c421aa551ced97fe3aa69ecebd6691e4fa15b6495777ae58f5a2` |
| `app/Domain/Repositories/TokenRepositoryInterface.php` | 388 | `505c08b7cdf6adc37019ba488a024623ecec10fa3e02608d30f9e0242b6248a1` |
| `app/Domain/Repositories/UserBadgeRepositoryInterface.php` | 191 | `eba7e7ba59a668f2d7d90cd3bc20ce0813fc13b6ee826b5385ee77633ff65111` |
| `app/Domain/Repositories/UserBlockRepositoryInterface.php` | 191 | `70ce5b0cbffc9fe2daac7cca3f9b0f3dfbb56a7e62cfe4b2a740eb8f2563356e` |
| `app/Domain/Repositories/UserRepositoryInterface.php` | 280 | `cac36c1cb973bb71a0fca319384adb458b9f6a79658d9c496b7c3c4049d6b9d1` |
| `app/Domain/Repositories/UserSessionRepositoryInterface.php` | 199 | `351e2dee4aa4977464bab140562e1b3b40087fbcd95c7eac3e470d2a8c1cfd0d` |
| `app/Domain/Repositories/VoteRepositoryInterface.php` | 181 | `0201320ea8d7381f883bb7aa4553790139ce760ad65a8b1241a16d2220cd3376` |
| `app/Domain/Repositories/WarningReasonRepositoryInterface.php` | 199 | `eb8d322b13448707dc6568b058f49e950d52e882b5d28ed8f9c5f04bbe95772e` |
| `app/Domain/Repositories/WarningRepositoryInterface.php` | 187 | `0e39cf0d2e81054ba3eb660383b5abc3ae5ec94d9bc4d3f20e9f92ded75b09e6` |
| `app/Domain/Repositories/WebhookDeliveryRepositoryInterface.php` | 203 | `03b723da8cbba4ad2d2d5cbda04853deaa9563df31f517ee17a3811734b4e3d8` |
| `app/Domain/Repositories/WebhookRepositoryInterface.php` | 187 | `78777788b595f5b1453bd7114af0a8ac643d1c71c2911a64957c32e8473b59fd` |
| `app/Domain/Specifications/AbstractSpecification.php` | 538 | `a26db6371b2da84cdd5be91cd22d30bd41b342d96222359799d51eeec25e56ea` |
| `app/Domain/Specifications/ActiveThreadSpecification.php` | 412 | `11b5e211e0b7ab385f20e943176403c61a27e62f9e5b8d8d62d9eac10322f8eb` |
| `app/Domain/Specifications/AndSpecification.php` | 443 | `8957e53e1885698e7d60ed204cbb37e2e5b943387d3892b5d00c9f1ed62e9c4e` |
| `app/Domain/Specifications/NotSpecification.php` | 344 | `1e49f22581e68e72f1a0f7e4481bbca66183a72adaba45e75d617bb2f85558ce` |
| `app/Domain/Specifications/OrSpecification.php` | 442 | `0b8c64c479f50995a34a3909e83c1538d1a47d84cc3ed2ca01cbea7be92c5a20` |
| `app/Domain/Specifications/SpamPostSpecification.php` | 612 | `628be81b0158b126d5918e89eb79c229f741ca7318ea4f079e4e1742d4eff6e4` |
| `app/Domain/Specifications/SpecificationInterface.php` | 379 | `e1472a2907a8dcfee6775025773ef69c48bb0f0e542d1067634bea5b178da70d` |
| `app/Domain/TranslatableTrait.php` | 1719 | `826cbdb481d0f5c8b587cc32ab9c57695ac6d64b248c336652de5f2abe6a65dc` |
| `app/Domain/ValueObjects/Email.php` | 875 | `3b96dccb2598abbc6addca4676677bc87bcb40e5912226fc1a847a3b8e5a8806` |
| `app/Domain/ValueObjects/PostContent.php` | 1197 | `6e234f916fc31ef6ca08dade1f9efc09799fe9e59b4e4efd95bd94c6624e8f73` |
| `app/Domain/ValueObjects/ReputationPoints.php` | 897 | `a0f31c1ac893cf471d28ce075fa7a0f9a01999c61fb8c8d77e5e313bd8cdb347` |
| `app/Domain/ValueObjects/RoleBadgeDesign.php` | 8620 | `9f6731ea8b9f2b70944139cde8855f2a7efc475c50efc51a3e4d653237752cb7` |
| `app/Domain/ValueObjects/Slug.php` | 1299 | `b10c63dd2d7c31d9d6615ff17bb781d1266ba4494aeb467c325937975b95759e` |
| `app/Events/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Events/AsyncListenerInterface.php` | 142 | `7c2c51a800391b0a0c031feed718584799e7adbf8ef7d232cf6862b5c58a37da` |
| `app/Events/EventDispatcher.php` | 998 | `f4d7c575b96801d395990d4a4d7444cbb2c2356452e7e00f4f75742e6ec31bbd` |
| `app/Events/Hook.php` | 1455 | `e243a7168e7676acd7f4eaa1d284781f0dab24a1db463f5bea7edc0cd7bce057` |
| `app/Events/HookBus.php` | 1436 | `da4b1f6d93f2ee2425e26cc78ea2cdab4b799c635864d178070905cb9492c6ef` |
| `app/Events/HookBusInterface.php` | 456 | `9d197e3a21fc0df6f075fc818f372790d042ed12b3172296170d28ea4624e30b` |
| `app/Events/Subscribers/NotificationSubscriber.php` | 1737 | `ba3761e9a509766cf30fd1bd91b2ec84701eb79552082bdc3cca69a078c9bf9c` |
| `app/Events/Subscribers/ReputationSubscriber.php` | 1085 | `15fc999183912f0775ba66a48a1972a7159d5e6863f6133e65e03efeedf2c10e` |
| `app/Events/Subscribers/SearchIndexSubscriber.php` | 938 | `756832b7d5dd39a7675c34cd59b85e0471c706dd2465a28c84d51cd4ab1831c6` |
| `app/Events/ThreadCreatedEvent.php` | 158 | `f845b6a68c983f60b48e6720ad0f1228064edeff891c711fb15cc854eccff692` |
| `app/Events/UiHookRenderer.php` | 748 | `82cb9a7f4db90f8d12fb139137c76b8f90250b5ac31fcadbca28eb1a826d827d` |
| `app/Exceptions/AppException.php` | 476 | `28cdaa39e79c1b36aad0190436efd3b44a507297dfc583724e6027e01e2cd919` |
| `app/Exceptions/ExceptionHandler.php` | 8338 | `fdfdb26692304ae77e16a9a02342c3ede79a3cad97482d1ae98df518e0b74a0f` |
| `app/Exceptions/ForbiddenException.php` | 371 | `f3c9230b944e2f4bf72625dbcad7450bea704c2c1cbaf0641a680d3ddd0d2401` |
| `app/Exceptions/GlobalErrorHandler.php` | 4977 | `a56123925e72aa03792514aa2640aa2a88c1b0d5b2b3fe820e7652cb33ff364e` |
| `app/Exceptions/HttpException.php` | 724 | `c05a4e0073fdfe0be1710c5f0ab9d7103d5c3453f8678d454132d17f48427f71` |
| `app/Exceptions/NotFoundException.php` | 379 | `40fa26437125abc2bc5f0a8cc89b31d8d58dcdc1b41e223bdc1e73eaa1c0bfb7` |
| `app/Exceptions/OAuthAuthenticationException.php` | 153 | `47ab6e1ebf4e18f16883f290ac2cccb0eda974e5b80d77688fd6739763433a2b` |
| `app/Exceptions/OAuthAuthenticationFailedException.php` | 159 | `62ece4306279813108863d373af9cad68cda9a8831b530d85b1995589e28a6cc` |
| `app/Exceptions/PersistenceException.php` | 113 | `4aaa0d732b18332b42d2d648f02f44133821cd2f3ea7a79b26a0fe02f0706f9b` |
| `app/Exceptions/RateLimitExceededException.php` | 514 | `b2b75931d990bd99f052e983c5e2a864c047693a292902bb687f79aaaa7dc968` |
| `app/Exceptions/RouteBindingException.php` | 225 | `d4505e6d4ec81fa04a689a2296dccda6171b6ca5abf7b03f4074d45d2a83ef64` |
| `app/Exceptions/SecurityConfigurationException.php` | 155 | `2babcdbf12cde19ebebece17b313c5cbfcb81ce400d726c00b0aae1f253a7fc3` |
| `app/Exceptions/SeedConfigurationException.php` | 151 | `4815e44431d239f901746d0b0601d47c8b3d1327cd550c1ea12113b0ab531006` |
| `app/Exceptions/UnauthorizedException.php` | 380 | `cf75a0a40ad5647bc751f6f8a214d7cd73138027fd0454eb6e5d28e1e8ef86fb` |
| `app/Exceptions/ValidationException.php` | 560 | `9f8492d9fd62b096f8a03e0a258b2412f76b3f1ae64ab3909a762ac7a2d5ea61` |
| `app/Form/Contracts/FormFieldInterface.php` | 257 | `c15d00cd29f8ddfcba2bd7f6ea5c3d9fa42a054d156a4a50ebad3890616ef415` |
| `app/Form/FormBuilder.php` | 27384 | `adecbbf8b9d2de5eea0b0e3bbac119700d955653afbe508447b26af10c778eae` |
| `app/Form/FormField.php` | 656 | `6a191ba13b49ec39690ccdeba0989dc0326210208e7eac06db2b1d373377fd93` |
| `app/Gamification/BadgeEngine.php` | 1460 | `3915db425c831d7353f0a571716c2fc239d898075ccbcba4f355fc6b26561794` |
| `app/Gamification/ReputationEngine.php` | 1489 | `65ae945bcf0c4cc977a9c57d90f2c7264f50416cdb5fdb4017fe059d36ec1991` |
| `app/GraphQL/GraphQLController.php` | 2170 | `69630bc184fb2934590d8ebb806897dadf976c96af16ae3a8d4bc8131e83477b` |
| `app/Http/Components/CommandPaletteComponent.php` | 3727 | `89a43b0a17087da354e3b6169d96f442ff24c54884726ead80863179bd3c53cd` |
| `app/Http/Controllers/Admin/AbstractAdminController.php` | 2368 | `d1b2f0bec573dd6218bb75c86fa425107deb407591c1cb0a280b1836f838c795` |
| `app/Http/Controllers/Admin/AdminAnnouncementController.php` | 5611 | `6fcdf9ee08e777b51f9ce06d4c0df20fd77459bda55ca2b8bcb43a389c259169` |
| `app/Http/Controllers/Admin/AdminAuditController.php` | 4733 | `8317756b978eb04d94ec8161916c97d457104e780a6f0931a91c0899a90ee087` |
| `app/Http/Controllers/Admin/AdminAuthController.php` | 3266 | `137bc305fb5f435210922e083071a0f57d4048fa3932ebba6d00901993843633` |
| `app/Http/Controllers/Admin/AdminBackupController.php` | 9063 | `9a74ea7da692548303dbefe1d12ff63b49daa2166583b2fabe140ff21d5563ca` |
| `app/Http/Controllers/Admin/AdminBadgeController.php` | 7839 | `41c3401598a449d830cb880b853cf2214cf60afc4a1e606231f2841a30984718` |
| `app/Http/Controllers/Admin/AdminBotNotificationController.php` | 2406 | `7878da714622177fb0d4299b0dffd6f07d0b7687f42c743a2da8adeae616dcc5` |
| `app/Http/Controllers/Admin/AdminCategoryController.php` | 9011 | `f6e005e700dadd81715a9871f0a87ad77b94b1e3b55bdffb1c3a130a5c6d75de` |
| `app/Http/Controllers/Admin/AdminContactController.php` | 1191 | `90d857a4d369fdd88d603a569938b7d38e97fa050d92608aa4a3016f99f30653` |
| `app/Http/Controllers/Admin/AdminDashboardController.php` | 951 | `82bab9ccef6e46269e2c4d444bc95a5fda09f29981db869b4c9af688a46710e8` |
| `app/Http/Controllers/Admin/AdminHoneypotController.php` | 3348 | `a9ee13fff35cebdb1058a35701f100573d615b11b7d834ae11116ad33180c1a7` |
| `app/Http/Controllers/Admin/AdminLanguageController.php` | 6310 | `70e0a0ca3f1d1b9c988522867f63538f5367e0da6027cb8d220b5aa1e79b30dd` |
| `app/Http/Controllers/Admin/AdminLogController.php` | 1670 | `8513633852809972d67829fd857b4c1b5a9b672df97cbb5e85f8f2bb27662345` |
| `app/Http/Controllers/Admin/AdminMailTestController.php` | 1844 | `fd1b55349a5721fb73bd07d01d518d6bcdb75655867b25c90af58001f41b22b4` |
| `app/Http/Controllers/Admin/AdminMaintenanceController.php` | 3066 | `356e95c0e075793d9357e6c7aa703e32fd75895dc681aba7d3d5b1ce99f6471a` |
| `app/Http/Controllers/Admin/AdminMediaController.php` | 5180 | `1d32e0e847d0a7aeea02c7ddf6795f00de60cbb5489c4882445855be6c9327f6` |
| `app/Http/Controllers/Admin/AdminMemberController.php` | 12057 | `8eb23def25755269e394c717226955da6fb610c2207871e1e420b0f21a567c48` |
| `app/Http/Controllers/Admin/AdminModerationController.php` | 5533 | `38c74ff4bd02002b48d7a30e1310ddefea78bc78816953e76b1dc0b696edd28b` |
| `app/Http/Controllers/Admin/AdminNotificationTemplateController.php` | 6795 | `5e4503a4158fd9f806b25e7c28b0caac6cd12c8ec5c26b42c80500d94f9f9811` |
| `app/Http/Controllers/Admin/AdminOutboxController.php` | 5152 | `de709026aec3438963917eea01d1da9ddd70b06b4025b248f77625c26ca47c8d` |
| `app/Http/Controllers/Admin/AdminPluginController.php` | 10860 | `5ad18c1569f39f5aab56b741de27d064b860fb9631404edfbaba62c42d795de2` |
| `app/Http/Controllers/Admin/AdminPollController.php` | 6821 | `d4e981452b0741f87e584984712265cc808bdefad8007d87d25c8fbc3e53131f` |
| `app/Http/Controllers/Admin/AdminPostRevisionController.php` | 5162 | `95970cc1df059c919f6fa87db686cdecd103756ba69a8afeff6508041704a659` |
| `app/Http/Controllers/Admin/AdminPrefixController.php` | 12117 | `9ba9ec31f42daf5a6a98201232fe99f2c3d5fc7aeb2609cae0fe055082c76014` |
| `app/Http/Controllers/Admin/AdminPrivateMessageController.php` | 3620 | `afb15c94732200f8e0b9d0e21de4fa858bd5d9d40c374b92528723a90d13c21d` |
| `app/Http/Controllers/Admin/AdminQueueController.php` | 7722 | `bf7dd385dea6bd171c8b7788d0b019f99df53f3817e42c414d6fa69cbc799530` |
| `app/Http/Controllers/Admin/AdminRoleController.php` | 10771 | `2391e3d2e84b4ebc9ced906eaade0cf3874a981d4e4c9abc11360b06b01e3515` |
| `app/Http/Controllers/Admin/AdminSearchController.php` | 2439 | `1c4eb52ce699717c4e9ee3c5ac0b83fd406607894b3314c7abd35f5f1b647bae` |
| `app/Http/Controllers/Admin/AdminSecurityCenterController.php` | 4150 | `b69d8ec4796ed9a5301b844fcb59933404f0f2cc20a0fe20f2ab371d00341340` |
| `app/Http/Controllers/Admin/AdminSettingsController.php` | 2346 | `7b1754857a5d171d42c34267315ec9dec5c77bc64b037ccecadbc7ebd3cfcf43` |
| `app/Http/Controllers/Admin/AdminSocialController.php` | 14239 | `cc0b40525643859ea7ce9ef7cd4112877eeca1681e830ddc99c49ace9a0fa8fe` |
| `app/Http/Controllers/Admin/AdminSystemController.php` | 1064 | `9bcb5add70facea80c32f43b9a13665017a1ce206123aa85d78785e9db50354d` |
| `app/Http/Controllers/Admin/AdminTagController.php` | 7119 | `2cc2784932a0a4b04e1c9b7f1a1472647fa810a756273aac083ee62126eb0655` |
| `app/Http/Controllers/Admin/AdminThemeController.php` | 6209 | `1d13e56e4659ce153563b39993271be3a8414d4214cd79e37674a93a9b7ecb01` |
| `app/Http/Controllers/Admin/AdminTokenController.php` | 4823 | `923ba5097f64f553d00ac9d3259f79bc0f4eff3758c234d29c953313deb27257` |
| `app/Http/Controllers/Admin/AdminTopicController.php` | 11603 | `2e20b2513ece57aca8bcc04ad78856479c657e8f8d407fd2b207a3f5128c960b` |
| `app/Http/Controllers/Admin/AdminUiShowcaseController.php` | 994 | `1177fdb78155c76b1fe71ff15060330fa2a9e2a3da3fe9b67c5dfe2b7a3e2cc7` |
| `app/Http/Controllers/Admin/AdminWebhookController.php` | 8145 | `90491499f255c49e67786be3357a790f85285f146c11f84abd82d9cc99cf966d` |
| `app/Http/Controllers/Admin/AdminWebhookDeliveryController.php` | 3205 | `5c0207b8cf1ded3b66ad58aea43c73e03a68550a9917bcfc25378af0aea6dbba` |
| `app/Http/Controllers/Api/HealthCheckController.php` | 3790 | `5726880b7486055ea28085ca125a13b9486b08198acf313f1cd40b3ba5f95c54` |
| `app/Http/Controllers/Api/V1/ApiController.php` | 5487 | `bf622effbee09f1cf13dcdff71198310be42e44a73107563178acad737776940` |
| `app/Http/Controllers/Api/V1/AuditApiController.php` | 628 | `37e2fbfeb3d834d4fd0da2b2e8ea71450608355565e95c80aad49b60ebd03641` |
| `app/Http/Controllers/Api/V1/AuthApiController.php` | 10966 | `d661bb698d0dba198e409493ed877cd6b235af30981f3cbe7af6e18ffa5e0851` |
| `app/Http/Controllers/Api/V1/BadgeApiController.php` | 1822 | `e56fa3b36484c69b8fe7009667163d8df8ff30f0d786277a0791bd388a826048` |
| `app/Http/Controllers/Api/V1/BookmarkApiController.php` | 1469 | `7b8a005cf9af02ca5545b8571d3dc22440103c5685ccc1ee1d2336799f44c26c` |
| `app/Http/Controllers/Api/V1/CategoryApiController.php` | 4715 | `cc7bb034b93c9bce9f7a2cc4a898c102da70e2ef2573d1cc4e668d5f187113db` |
| `app/Http/Controllers/Api/V1/ConversationApiController.php` | 8385 | `384fdb045300e2657e076e75f427ee230bd6be08daa09817f778771ec772af3e` |
| `app/Http/Controllers/Api/V1/DmChatApiController.php` | 3409 | `7e2e4957777f31f3d41e5ad5915a82e92f8ea5d0076cb03be525854a5cb3aab1` |
| `app/Http/Controllers/Api/V1/InstantSearchApiController.php` | 751 | `a535399f9784c01807a5614ee325809266cbc8d3475fc7059e4d2eb371bcd4d6` |
| `app/Http/Controllers/Api/V1/NotificationApiController.php` | 5697 | `d7dd4bcca0d5f051a6b465278521cf54b0a07f7bfba0dc11485db9c1556745e4` |
| `app/Http/Controllers/Api/V1/PageBuilderApiController.php` | 3239 | `242f38bc64f49538a1dfcb3b969cd75d785c807440ea4593429eb3fa11778d0f` |
| `app/Http/Controllers/Api/V1/PollApiController.php` | 9128 | `83ef06a7617c73c2d71533e39eb4dc916e13e7fe439085e4ed079e562d05df86` |
| `app/Http/Controllers/Api/V1/PostApiController.php` | 9312 | `8ab70887c38deee768e9eb34df289a9a6d27cb8fc69760a59834ecdd277a7702` |
| `app/Http/Controllers/Api/V1/PostReactionApiController.php` | 5731 | `14a15f284e33cda7575f752057211756aeb55c3175cd967b3536d4fbbcf6b283` |
| `app/Http/Controllers/Api/V1/RealtimeStreamApiController.php` | 2338 | `7dec2e7649bd5b7c2fdcdd52ab115bd58ec62c3f8dcac61653b6b627c673ae05` |
| `app/Http/Controllers/Api/V1/ReportApiController.php` | 1865 | `d14c99474aa8124be61c5c6a857dbbfb797e34ed1ecc28e4cf5168d4206abed0` |
| `app/Http/Controllers/Api/V1/RichEditorApiController.php` | 2096 | `a3919c474ed96473a0d078d81ddc07088bcb1c0321cb1ed7fec0494a99cb3b1d` |
| `app/Http/Controllers/Api/V1/SimilarTopicApiController.php` | 975 | `44f2ecc9cee6e4551f1300e615554390bdb085495b69ddd692a74076859964bd` |
| `app/Http/Controllers/Api/V1/SpotlightApiController.php` | 791 | `a03c8577adcf0c6d563a3e19a4be803d363891200862d3e82acb6f62205e1bc4` |
| `app/Http/Controllers/Api/V1/SubscriptionApiController.php` | 1509 | `7644ac18a54d0042c5d7e05d615c95b13ff378ba8ddb2f02e533f51346420803` |
| `app/Http/Controllers/Api/V1/TagApiController.php` | 1998 | `512eebf3930acc8df8dd7527eab82194e36ab04cf52b7d5c19fcaa56734de138` |
| `app/Http/Controllers/Api/V1/ThemeCustomizerApiController.php` | 2952 | `962e08996564fd383dfcfef9243d64252a03cae3088c627470ccd0a84323bacc` |
| `app/Http/Controllers/Api/V1/ThemeEngineApiController.php` | 2492 | `e8e4fed9d4add74e9481c271f7de71a599d4557248ae93a53be8d1e9a3a16fef` |
| `app/Http/Controllers/Api/V1/ThemeMarketplaceApiController.php` | 2903 | `07807a69896e814c2163b26ef031ae3a5b34759c91fccc6893eea7d1ba37d911` |
| `app/Http/Controllers/Api/V1/ThreadApiController.php` | 7045 | `0c2ff1f46c01b389b7bb0122eb00cd332116afdbd74135a024b66ee988c399d4` |
| `app/Http/Controllers/Api/V1/TranslationOverrideApiController.php` | 5101 | `c849725e75f4347847a2ec30bbebf152e44dd1ef3eb707e3766e5513c41aff34` |
| `app/Http/Controllers/Api/V1/UploadApiController.php` | 3534 | `381d5e7905aa0f70d18c7b2d737ab175a3156e1a6866e12a49ad6328acf6cc79` |
| `app/Http/Controllers/Api/V1/UserThemePreferenceApiController.php` | 5446 | `fce51aaf481fe9c4e58a3ba4a72500b1d10c322d06a1b5fb794ef728406cc186` |
| `app/Http/Controllers/Api/V1/VoteApiController.php` | 2005 | `dd742bd84153e19f819de6ff4639a9c4a0e95291d4f3271bcd92fb6fd7d81e71` |
| `app/Http/Controllers/Api/V1/WebPushApiController.php` | 2692 | `39b8b501dcc9da878850707fed8382d9e4add74ae8044c86ab07ead719467969` |
| `app/Http/Controllers/Api/V2/VersionApiController.php` | 657 | `78bedea63b54d706414d1cbf1a1cf7241754923077f78986b76f57761def9f4d` |
| `app/Http/Controllers/Api/V3/V3BaseApiController.php` | 1196 | `c3863825c1e5b5dea07d806a5217c1f7b5f843101b7b26006cb7882166adddcc` |
| `app/Http/Controllers/Api/V3/V3ThreadApiController.php` | 2431 | `d3dbf9d13fa13cd552006995b71335abeeab025349af06bae9488d27cc68c03e` |
| `app/Http/Controllers/AssetController.php` | 2194 | `d3074bf926a1fb87d6143ddd9eddff517aa9d6ab273fd92dba16a0868fdb5dab` |
| `app/Http/Controllers/HealthController.php` | 1437 | `e4e779549f5da7754a03e69ab3fd24f692c13bcf46e06b151dffff51f2b5034e` |
| `app/Http/Controllers/MetricsController.php` | 368 | `5895070de231460b4c326779ba1d4caba5566d046a834f8ca75df0122e3721fb` |
| `app/Http/Controllers/SwaggerUiController.php` | 1834 | `837c2ec93249a44cc7a97585a039f0891e6979807e8abfcf8306d99eb040ed99` |
| `app/Http/Controllers/Web/AdminBuilderWebController.php` | 6350 | `f92c0602c271f10195a7d1b2a6f6ceed636b88b5480fdfc77c12df4dda6f1631` |
| `app/Http/Controllers/Web/AuthOAuthWebController.php` | 4236 | `6f667d3053cfe8bae06451716d05d0b7f71a42f8d7b28d508af62724fb2705d2` |
| `app/Http/Controllers/Web/AuthWebController.php` | 6426 | `b59cc6f4763afc6d1b059908a0ab80f03e4020baed6f14f169e9e84b49366b1f` |
| `app/Http/Controllers/Web/CategoryWebController.php` | 7439 | `98173b4402a95ad2f48ff44bcb04c4571171a2bfcbddf9792693fd86889d6dee` |
| `app/Http/Controllers/Web/FeedController.php` | 4792 | `c0b5bf5955486a5573a7ebd1181a5d580404114acba86c7ec5baec8d6b04546f` |
| `app/Http/Controllers/Web/ForumController.php` | 2587 | `3c8d90a443392dbc4208b196333cd917b9c59a0bb237a0bb9ec201abe9002848` |
| `app/Http/Controllers/Web/LeaderboardController.php` | 1068 | `8e98f3074e89e35d17cdb3a51b09bae5408d3af4358bf278570ef6f5e498b2fb` |
| `app/Http/Controllers/Web/NotificationCenterController.php` | 3082 | `4d5517f8297a761cd127a16cce6b42c46b10f5f853be5d97905dfb88d416cc50` |
| `app/Http/Controllers/Web/ShopController.php` | 2272 | `c5e6d7a50f5db3239495147ec5d0b6d2af9f60049b74c7fde0e4e7663cc805da` |
| `app/Http/Controllers/Web/ThreadWebController.php` | 24907 | `e774f7ecc547060e2bed877223f6c45328dd2d264a1406b987720f09f0982dbc` |
| `app/Http/Controllers/Web/UserSessionController.php` | 2773 | `901ed006dfb2e97bbbf1687df01180470ab38b7a5a3994cf4bab6e8c73a2b881` |
| `app/Http/Controllers/Web/UserWebController.php` | 1974 | `e747776428ba0f7907a1fd0ef24bdf69aff79cce0f9923b86e110f66b15c68cf` |
| `app/Http/Helpers/WebAuthHelper.php` | 690 | `a457ebfc70af10d26d45fab77a8dbe841e9b68f0408d4027cc03cd034f0d6abc` |
| `app/Http/Middlewares/AdminAuthMiddleware.php` | 4669 | `c130d1083ef235f3049c0e6f200f5a7053cf178c39b2d17502845b37c73d59db` |
| `app/Http/Middlewares/ApiAuthMiddleware.php` | 3624 | `34d9b959b31dec3384ea16ae0c902c86e4602e11a8e1951bf52022caf84c500c` |
| `app/Http/Middlewares/ApiPermissionMiddleware.php` | 2005 | `0004f7b774d8132d4aa4c6b56119fa2d27c73294b4151b2ca0495e3c7efc92f5` |
| `app/Http/Middlewares/ApiVersionMiddleware.php` | 1127 | `c4661311b9727c531370ee2bdaf2daf1fc7360e6a10300d56e3f38734326d28d` |
| `app/Http/Middlewares/CorsMiddleware.php` | 2222 | `73b2000b93f46a313d046db032ae37d450be39fb2272a27ab88f4cd1ab4ec898` |
| `app/Http/Middlewares/CsrfMiddleware.php` | 5265 | `2d30e0e56b60cd9a9d96a6bd7d9c5342464f737e0565993c9da188019ff68457` |
| `app/Http/Middlewares/DemoModeMiddleware.php` | 3098 | `9d172f5ae1052ca363bbd98c5ecae46642df90505a2caf486db81cf848288740` |
| `app/Http/Middlewares/ErrorHandlingMiddleware.php` | 2030 | `7da47c02da57c80f28350d645f731d8db2da07093d3a6e7f6aab36f1f022d9b5` |
| `app/Http/Middlewares/HtmxMiddleware.php` | 819 | `cfde04d4006d17265ad09f3d463a78c3ea81ee3b9c54eb5f19549130e9368dde` |
| `app/Http/Middlewares/IdempotencyMiddleware.php` | 2779 | `c753acb9def928c5027f4c04ab1a5146d4c0ddf6a84d83994e1b6eafb44f867a` |
| `app/Http/Middlewares/LocaleMiddleware.php` | 5059 | `477c162f2f937a286daadd8b30137522248274bed07bc0fcd2b67b031926c6ea` |
| `app/Http/Middlewares/QueryLoggerMiddleware.php` | 1141 | `416633494753820ea27bc218d3d579cbadfadf8a2b37368e1d1b6cc3432c8cf8` |
| `app/Http/Middlewares/RateLimiterMiddleware.php` | 2923 | `3fe4ba3d07e7a0e459c9d32e98d6f2b3083c749197c8e58c652f40ff43a8590b` |
| `app/Http/Middlewares/RequestIdMiddleware.php` | 769 | `46ce49986e9172e9b5fbeb61118bfbf5ddcc8dddbef100e1b3b18425bf481e06` |
| `app/Http/Middlewares/RequestLoggerMiddleware.php` | 1162 | `bccdbbcdc153cd875cb1fdc6c90cff26ad6715fbc06e011fc9b5ae16c39376e5` |
| `app/Http/Middlewares/RoutePermissionMiddleware.php` | 595 | `04cbd7fe4dc8f8014d7095069df470bf89c0ca3ded4f92bebb0e5a2618851b14` |
| `app/Http/Middlewares/SecurityHeadersMiddleware.php` | 3677 | `2d270dce1c66651a749b1c9ed9d5a22174005bd37a33d3ed290574e71f7d282f` |
| `app/Http/Middlewares/SecuritySessionMiddleware.php` | 1232 | `3cdf521027a8b92e2bbcdb284acedc85c8075562533ecb0a4d98dc260e9a948c` |
| `app/Http/Middlewares/SignedUrlMiddleware.php` | 1059 | `d952e0febfaae483bc15e87cf514f388aa89e3e1f3604b6d8d354f4c466856c5` |
| `app/Http/Middlewares/TenantContextMiddleware.php` | 1225 | `43f9168a2bcba064a856dab422b719c98a5dae7d7e336620950987c796f6f695` |
| `app/Http/Middlewares/TwoFactorMiddleware.php` | 889 | `a7fe4b55f454e4be1cc3c261fa226e3d55b3a8570a23e022b2d2d40419e1493b` |
| `app/Http/Pagination/Paginator.php` | 1693 | `e2c7647cba4a9f1f1009da6cb86cad0752e22c6b56a4ef864490acbde1385213` |
| `app/Http/Pipeline.php` | 1690 | `24991a7b098f270240849aaf636d990f7e10b60589393bbc71ef86bd8a820c1c` |
| `app/Http/Psr7Request.php` | 7889 | `050c405eda257de77cc925f108d69839bd2e523b54275b51bd3482ef043609ca` |
| `app/Http/Psr7Response.php` | 3888 | `9e852bb5211b6903d46110defd4424ea841484927b7fe43682c161643ba2b6d6` |
| `app/Http/Psr7UploadedFile.php` | 5325 | `f418c7bd498df1c3bdfce2dcbc94a68ebe99a28d978e6077fe9c8046c2808f31` |
| `app/Http/Psr7Uri.php` | 1753 | `13949f2d57eff95b4bf93f16a79aa92a6c5af53e08cbfe152a2c27779912f705` |
| `app/Http/Responders/AdminResponder.php` | 4059 | `321c966d3e96371713561f1696bba97bfba4f3cfcfe509711e4483ceb54239fb` |
| `app/Http/Router.php` | 14255 | `694f9e557cc4bdea0de763435e5406f7124a6407bee1f6f9b7237cf738c9cbb7` |
| `app/Http/View/FlashMessageBag.php` | 1113 | `6c99f55d129818a0d74e47932b2b6a1082a782f911f316ae18f5b581aa19587e` |
| `app/I18n/LanguageManager.php` | 7972 | `97e3d44c7e613b14c0fe165a58699c6dfd3abeb2a37d5493e3c1ed8b5cae56f2` |
| `app/I18n/Translator.php` | 7340 | `01a8bc8bda895702665c71c81b109a143acf47afd492e84fc9f63f08cb5c11f4` |
| `app/Infrastructure/Authorization/EntityManagerPrincipalAuthorization.php` | 1600 | `db4750326aee946ae565c7b86da5f6f369678cac453a46e454969ff2a488d293` |
| `app/Infrastructure/Documentation/OpenApiGenerator.php` | 3027 | `c35e39083a3a37fdd9aeb67264dd910227c9c7792297074a0a151c669a87a021` |
| `app/Infrastructure/Http/CurlHttpClient.php` | 1749 | `bf53f05ffa23a096dd7cd9c3e22f5df126e62ab1d5e3e6cc308a9c8d19b2cf85` |
| `app/Infrastructure/Http/PhpSessionAuthenticator.php` | 771 | `a4d874df42dab3f4c4d948eee5c616da99161a10dcdb59dac88a1f6c5be98f52` |
| `app/Infrastructure/Monitoring/SystemReadinessProbe.php` | 1005 | `13d656f2f729e7c8933a2cce77d91e7d9a9e26579fc944c17de19a78c282c1f8` |
| `app/Infrastructure/OAuth/DefaultOAuthProviderResolver.php` | 893 | `568be7c7260042924b3fa2bbd6ee488f0e84039b51f572f4a52a74044531097f` |
| `app/Infrastructure/Persistence/DatabaseFeedQueryPort.php` | 341 | `697ea6027bc0a52d9564a71e9bbd366cab48f5f0d67f29571938120c198203d7` |
| `app/Infrastructure/Persistence/DatabaseLeaderboardQueryPort.php` | 392 | `6848fa9079acdd5ce7e780d2d0e38284922a6f7955efbdbb32206c0abe6e6508` |
| `app/Infrastructure/Persistence/DatabaseNotificationCommandPort.php` | 410 | `834281ca775e5704ae03d69319f530750b6c4966428f26f6799c6c926389ffd2` |
| `app/Infrastructure/Persistence/DatabaseNotificationQueryPort.php` | 398 | `46161f75d8b890b5740d62f3c1a4851b97cb9aae27306e8153a93e4c760b5c11` |
| `app/Infrastructure/Persistence/DatabasePostReactionRepository.php` | 399 | `c9b2ac5f3e2e098ab44e0218119b8b08e77237a03e14a2e003ac8d77882ff134` |
| `app/Infrastructure/Persistence/DatabasePurchaseRepository.php` | 375 | `d4e3946c03d1ab79fb0803fd7f68229559e363edef8529a16d1f1d40bb5025e6` |
| `app/Infrastructure/Persistence/DatabaseQuestRepository.php` | 357 | `c47983b70699a627a15697f910b9380ea373eb62f05b5fe3ca7bd872e6f913f2` |
| `app/Infrastructure/Persistence/DatabaseShopRepository.php` | 351 | `2844a3da17d1b01299e38aead3b0242dc7edc2fb32f81280dfb7a3991d6687e0` |
| `app/Infrastructure/Persistence/DatabaseStreakRepository.php` | 363 | `4f571f7eafd93f8033cad7b79440f2c6cd10a3dd785ba386aae9d7760a7bb099` |
| `app/Infrastructure/Persistence/DatabaseUserSessionRepository.php` | 397 | `b8b2b8f630aeef1d08a643d0d377e051f08a228ee024907a6eb5eea0e085c680` |
| `app/Infrastructure/Persistence/EntityFailedJobRepository.php` | 1567 | `15c9485b8780d2dc2588fa59b5a0dd37fdda397a29cebf6849abd909810cacd0` |
| `app/Infrastructure/Persistence/EntityManagerAuditLogRepository.php` | 1728 | `3f40a9c30daf65a52058e56efebcc7191962359130dcb025887a594748b2316d` |
| `app/Infrastructure/Persistence/EntityManagerBadgeRepository.php` | 2220 | `4ec9c00fc0e2f10641861367933811ff3fcdec1bd42ebdc61744d970f4775729` |
| `app/Infrastructure/Persistence/EntityManagerBookmarkRepository.php` | 1508 | `ec35f63381b5ddf9a1feb622a2d42a4958a015fd7bedd7a15df257a0cb57be34` |
| `app/Infrastructure/Persistence/EntityManagerCategoryRepository.php` | 2038 | `e6df290faaa6bc286e4ac9f544616cad5f5fa385a5a089e5b7bbec1cba56eb6b` |
| `app/Infrastructure/Persistence/EntityManagerConversationRepository.php` | 2044 | `c87dc4190a09e0f49d7427ebcd552e04cfed94b86dec0408bc2498be38dbcf89` |
| `app/Infrastructure/Persistence/EntityManagerNotificationRepository.php` | 2348 | `7751e1e485aa6e02110697d821d12d62316fcb1354048973c2c8e3e3bb7dc39e` |
| `app/Infrastructure/Persistence/EntityManagerPermissionRepository.php` | 1960 | `da125ef335144f8812fbb2c4c36ebcda4e0c3e789345180d291fab2972bb1c69` |
| `app/Infrastructure/Persistence/EntityManagerPollOptionRepository.php` | 402 | `f9e6b412a40a5c6dadf4349665cc8aa15b18fa53773cde9704279788b53d3907` |
| `app/Infrastructure/Persistence/EntityManagerPollRepository.php` | 366 | `ee0fe47901f6762e22578d75480d60cb28b43829922dec8c8b19702fab81e092` |
| `app/Infrastructure/Persistence/EntityManagerPostRepository.php` | 4720 | `719585ddf677584c4fb6b2f395f388516d9298600c018d036ec6a5cf6fbb6b4f` |
| `app/Infrastructure/Persistence/EntityManagerRoleRepository.php` | 1843 | `ca06dc5bb03dc23b63ea88ec4a9f6250eeae6c2ca41adffcd784e6ec2b09bb22` |
| `app/Infrastructure/Persistence/EntityManagerSettingsRepository.php` | 2396 | `46fa0c95ed168f8d90a5f2d97a2de7f1fb31765e779aa135fde1bb21b46e896e` |
| `app/Infrastructure/Persistence/EntityManagerSubscriptionRepository.php` | 1781 | `1bf6b9ec43b41ae5ce97b1a495405ebedd7d927f1c57e6cfed294970ccb49b2b` |
| `app/Infrastructure/Persistence/EntityManagerTagRepository.php` | 1465 | `e9af40f61eb3fdcb99436d3df8c7c763817fa811dd48ff6e02b2c47f029d6fdb` |
| `app/Infrastructure/Persistence/EntityManagerTenantMembershipRepository.php` | 888 | `ef8d700d9ceafce40dc9668985e20e76aedad750a239c51143853441de93f702` |
| `app/Infrastructure/Persistence/EntityManagerTenantRepository.php` | 884 | `f3477db5c279bf60a77479ea4409f964f879af8169e1a8b36498eb9c60692f2a` |
| `app/Infrastructure/Persistence/EntityManagerThreadPrefixRepository.php` | 6100 | `32e727b8891392bcbb289caccc204109f9aa335424f4d4bab8432bdc8a2ae3e1` |
| `app/Infrastructure/Persistence/EntityManagerThreadRepository.php` | 2588 | `78e7f2c54429b37464047c11661fcd2d1f129f421e5f901cd48101f797ac7c79` |
| `app/Infrastructure/Persistence/EntityManagerTokenRepository.php` | 2116 | `2b3629320844e62f3208dcd7d65b4b8d325e0335eb61af3d2b53b45bcfc0b5d6` |
| `app/Infrastructure/Persistence/EntityManagerUserRepository.php` | 1843 | `43d5467f083c505fc4a6788476f5729f9ee9cbcaad87c2f2697053038d659a91` |
| `app/Infrastructure/Persistence/EntityManagerVoteRepository.php` | 1717 | `bd4aa9267ddbc023f90b909b7610c9000a91a3f0597cdaa06c722de045d622cb` |
| `app/Infrastructure/Persistence/EntityOAuthIdentityRepository.php` | 1814 | `e956de8d32f7c92a45d27be94fb904a5bb82fedd0ff308a9ab988c3858a4b32e` |
| `app/Infrastructure/Persistence/EntityReportRepository.php` | 2198 | `56e1c49205f10c95f902fb8f4c31dc6de4a10c9272d0a2b37202cc1db6be4d69` |
| `app/Infrastructure/Persistence/Metadata/EntityMetadata.php` | 875 | `5e3ebda783cdcad478ab095c59e6896892aa584c66db30fe0ae6c4c2dac7a16b` |
| `app/Infrastructure/Persistence/Metadata/EntityMetadataRegistry.php` | 2413 | `eee9df582b3e8446b1a9e01b7c2e802c57216f671d41ff5411e9f38100a9dc50` |
| `app/Infrastructure/Persistence/Metadata/entity_metadata.php` | 85450 | `d6d62c071f747d5fd7bc53dd10d9a1f79a52fed58279106220f0319f2466301d` |
| `app/Infrastructure/Persistence/NullEntityStore.php` | 1850 | `668f7e62edc82044709184c0a88fb46e00d7d5082333e18465750c404fbf3429` |
| `app/Infrastructure/Persistence/RepositoryFactory.php` | 633 | `9bda9a7c7e9fcbbe2151a7c0210caf5830849c995c02a1c1649682d13f13b590` |
| `app/Infrastructure/Persistence/SchemaDriftInspector.php` | 2640 | `f126d94e6fd3f0355d0fc15b31c546b4dd5e15e29996c595bbc46c0162c12528` |
| `app/Infrastructure/Queue/FileQueueWorkerHeartbeat.php` | 1664 | `bf4e2ed4e3b2958a3063762e243a8ca0098d552b98906cd745898ec196892b2f` |
| `app/Infrastructure/Services/BackupManager.php` | 9322 | `6db0824e1685c5a917fe85c3240dd07b192d9e7c54192b89a4f6e1f39fe3e3b4` |
| `app/Infrastructure/Services/DatabaseSearchFallback.php` | 2642 | `bec382e6e646d4f1accaca7b9795b73846f0cfd5387c6596d5dfae37a5a454be` |
| `app/Infrastructure/Services/DefaultAiModerator.php` | 4913 | `4ddfcff98ad2a359550834c9ff9563024a843d1d71e2d867b82fdaeae3862841` |
| `app/Infrastructure/Services/DefaultAnnouncementRepository.php` | 3389 | `86b398145bcc9692a76623b5c8119b04582ae8b924b5f3ace90b4584f5fcc573` |
| `app/Infrastructure/Services/DefaultAuditReader.php` | 737 | `6210b724661b6179eee47c7f59843c39b41f4e4a0d22e6f419d3df1b452a6589` |
| `app/Infrastructure/Services/DefaultChatbotNotifier.php` | 6983 | `4a680125a3488c1334de0bcea7367009aadb6fa02b6c87eb95a6180ecf021c77` |
| `app/Infrastructure/Services/DefaultDirectMessageManager.php` | 9229 | `6f2d13c49cef154151b5cc11cf383c056310733f1d7bac65d6be7f5f4b783599` |
| `app/Infrastructure/Services/DefaultFirewallManager.php` | 3970 | `2fb36ef0f9d6fdbfdb8f687805f075bdd9b1cfadd67d31c13db3358d350f9f49` |
| `app/Infrastructure/Services/DefaultInstantSearchProvider.php` | 2195 | `5c1ccc9b34cccfb5db3234de3e2de8e48d6a3929afd6178911e1eeed046ebe99` |
| `app/Infrastructure/Services/DefaultMaintenanceManager.php` | 3809 | `8d50cc9e4028578374c9629384151f5dfc72137492656778e090d4d435e52215` |
| `app/Infrastructure/Services/DefaultMediaManager.php` | 4631 | `b2e538d8dde6cd0016580d6f7ecd51520aba4e63a81dae93114f80aed3b01644` |
| `app/Infrastructure/Services/DefaultRealtimeStreamProvider.php` | 3106 | `a75702bce7e63f1733686122dbe2f7d9f04b9665c3c2978e34935dd5e2cf58dc` |
| `app/Infrastructure/Services/DefaultRichEditorManager.php` | 8153 | `6aa384f49ebd4f3627e30437c5fb520c5a644d87c0e253229a9a98d609967d47` |
| `app/Infrastructure/Services/DefaultSimilarTopicFinder.php` | 3056 | `64d9ef1de5885d93d1f15a395dd89f890a3a2c38d229e3b3807b15935d3b3698` |
| `app/Infrastructure/Services/DefaultSpotlightSearchProvider.php` | 10307 | `75c51cc61e2d181641763e6e6347aa0a0b07f3c7741e9e5fac3250cb086a819a` |
| `app/Infrastructure/Services/DefaultSystemMetricsProvider.php` | 4032 | `efb6b1b69758c52db2fe7beb1dad8c1f1b24affbecdac55ae745622106f56565` |
| `app/Infrastructure/Services/DefaultWebPushManager.php` | 8294 | `f4d318642957d0d39a276b5a676a34e8e6292132c9788acfb0f1cc69ef766c62` |
| `app/Infrastructure/Services/DiffRenderer.php` | 4102 | `9c723bb33655730e916b0913b86b7dad668a709cac8bf5b156b865eb5eec93dd` |
| `app/Infrastructure/Services/LocalCategoryImageUploader.php` | 1919 | `cfaab3b5711689f68de883c40ab6ddfb4968ac87a6a9e56e82a09467e9295c35` |
| `app/Infrastructure/Services/NullCategorySeoWriter.php` | 379 | `955306bb06d4d75bc95eb78101fd9ace2e211bbbd0ad37cefac7b4d8cb84c196` |
| `app/Infrastructure/Validation/OrmValidationPresenceVerifier.php` | 1142 | `1312d9ff1cad24c69762733510524651e850e426a09985169c4d6b844dc76428` |
| `app/Logging/Logger.php` | 1310 | `dcf7f4497bcb3bba8b1b4ba9730bc4937b46d52453c6d578e65d2b1e53f62c8c` |
| `app/Logging/handlers/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Logging/handlers/HandlerInterface.php` | 185 | `f40344d1abd36a83274aa98ceb973f9dd9291afc4078a5a974ee64b940517fd5` |
| `app/Logging/handlers/JsonStreamHandler.php` | 1064 | `9cacb90ecb8e49c26b7e5dc3061a5df0813ab8bb25f5d534b598b7c9666e02c8` |
| `app/Logging/handlers/StreamHandler.php` | 809 | `528c2439f229b427427b10786830fb6b6022a3b181d6be8a10218db61b0b4e7c` |
| `app/Metrics/MetricsCollector.php` | 1564 | `8dba305e6693fd2532e6ec0ec6e31f552e267d5f9320ec6636a1ca329ffeb255` |
| `app/Moderation/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Moderation/MentionParser.php` | 839 | `aba3c98dd9515a7d620b3ca4168c56a0e76ec3d4db6a631b42558460b2106dfd` |
| `app/Moderation/ModerationEngine.php` | 1472 | `57437c149e31d356d3b4356d2e13216512e625ba4b8a8968b7aae4bb339c9c21` |
| `app/Moderation/ProfanityFilter.php` | 1733 | `a672bd9911e2ac0e068a82f4269b3e138e1708b46312a8a0ae553b70db45ae39` |
| `app/Moderation/ReportManager.php` | 1333 | `e3b04d97068793c5a1b9079ef6bb850ac1b32c6e37cbb3b4f96c6de8cf429460` |
| `app/Modules/Discovery/Application/Port/FeedQueryPortInterface.php` | 348 | `e33f302c671ac2b9303f8e606e61333fab8b2e66443a9ea19fcba281f47a7ab5` |
| `app/Modules/Discovery/Application/Service/FeedQueryService.php` | 904 | `256febb7d789e21c4b53acbc93725fa62f788d40fa4b5e1b8cd71e0477e8a339` |
| `app/Modules/Discovery/DiscoveryServiceProvider.php` | 2549 | `f46f4e43aeabad8346aebc9e3f3d7c12f81a9e85f53bb9dba10409c061d4b2fb` |
| `app/Modules/Discovery/Infrastructure/Http/Routes/api.php` | 645 | `11e1c74f1f429812f74fd3761c02ffccb028705f7a89ea612d8a1a39bc8584a0` |
| `app/Modules/Discovery/Infrastructure/Http/Routes/web.php` | 1718 | `ed6c400c2b3fa628200a8a4ea96ddbecad85ff9954a59b308d7670099f0c5366` |
| `app/Modules/Discovery/Infrastructure/Persistence/DatabaseFeedQueryPort.php` | 2624 | `d3e7078e8212d1a34e7b9e63304bd2c4f595929ca8c29028454a9d0cfc0a40af` |
| `app/Modules/Discovery/Resources/lang/de/admin.php` | 537 | `7097ea6273864175392e027343a2e7d0f7705047e2e85369f2a1b2753e71343e` |
| `app/Modules/Discovery/Resources/lang/de/command_palette.php` | 424 | `dee920302b43ae94c00e3f5b575a79c2007dc601b513014b32289038706b7217` |
| `app/Modules/Discovery/Resources/lang/de/feeds.php` | 367 | `722bbe4faba1eb3acc409ff679e9ecdd7ac7aec5e049ef2d0a58e45efe77f32e` |
| `app/Modules/Discovery/Resources/lang/de/search_engine.php` | 252 | `42c68d3f7c04214ea36a7725fcad9afdb257308a38a1af6501913747d51153c6` |
| `app/Modules/Discovery/Resources/lang/de/seo.php` | 193 | `92ef5da264708b2fcb0fa44af45208d8bd3cf9295efa814fa7f815bbd6f7ab82` |
| `app/Modules/Discovery/Resources/lang/en/admin.php` | 513 | `c31f8d6565c6e6b03ca8fe2d99aba55d7fca8ddba3579ed950d46973e59a9641` |
| `app/Modules/Discovery/Resources/lang/en/command_palette.php` | 394 | `15b252218ea4b9d6f4adcece6a343097f64b7c36f84acd8513a63a446ee9d240` |
| `app/Modules/Discovery/Resources/lang/en/feeds.php` | 362 | `30f7441a124636a4901824742956d1b12846631d688234b09115d185d3534cbd` |
| `app/Modules/Discovery/Resources/lang/en/search_engine.php` | 235 | `7cb7655b99966a78efbaafd5a30dfdeeb99c7fad1d4032846040d9821fb8ea13` |
| `app/Modules/Discovery/Resources/lang/en/seo.php` | 191 | `2b301efdd1a2e582d0285f0f7feade71cfc135933fa9776cba466237af9a7311` |
| `app/Modules/Discovery/Resources/lang/tr/admin.php` | 570 | `04f6ec86ba79f5cc179d339bfae3cb080bb66547f95d53f66b255c2e93bec88b` |
| `app/Modules/Discovery/Resources/lang/tr/command_palette.php` | 396 | `d6231a4beffe8cf7899730dd40cfcf4d2b2a7744d24945c6628095328fafdd3c` |
| `app/Modules/Discovery/Resources/lang/tr/feeds.php` | 369 | `4b8b9c3a27406b8bf4c0815cbb64caa8d2987b368e70b0121048c630637163ab` |
| `app/Modules/Discovery/Resources/lang/tr/search_engine.php` | 251 | `cd51d5c7db58d2bce550a3b3ce168b35bdbcb0b3817ccd7a6382cf4f2b3d7112` |
| `app/Modules/Discovery/Resources/lang/tr/seo.php` | 195 | `cd9b6f764e1dd6ad2cad899bde7058eb6a1f14051faf5cc86112b6b8d72d22b7` |
| `app/Modules/Discovery/manifest.php` | 100 | `c9a78ac9d3c283247fda8a4b6bcda7068e1b14a9ebbd4e349da519291b2afa5a` |
| `app/Modules/Engagement/Application/Port/LeaderboardQueryPortInterface.php` | 218 | `7ae5e74d71cba25dc662e8ee0464799d396a4c2d95a4bb25e15488d2b3351c70` |
| `app/Modules/Engagement/Application/Service/LeaderboardQueryService.php` | 659 | `6a3ad76c56bafc927d7a9f3bc96b07626ed636496f1fb0dc37bba6f49338f3e1` |
| `app/Modules/Engagement/Application/Service/QuestService.php` | 1351 | `2a04caf1e0296fc86c798c4ca603846471f2ed8a7b3427b263fbe302d7f8b5dc` |
| `app/Modules/Engagement/Application/Service/ShopService.php` | 608 | `dc9083c1dc9d6b5c37468998057cacc74f19079c370e6ed1eed74b377539e84f` |
| `app/Modules/Engagement/Application/Service/StreakService.php` | 2762 | `e42384cbbbdf3364ff09e969de5ef64b860650b9f2f621cbb4f905baceafc0f5` |
| `app/Modules/Engagement/Domain/Repository/BadgeRepositoryInterface.php` | 673 | `1c745ab351af42b0d19c5f3432565ebd36bd03d3c4fc386f763c7da2cab00be9` |
| `app/Modules/Engagement/Domain/Repository/PostReactionRepositoryInterface.php` | 792 | `121ca32e120615cdb8f734610b1d25c886d114ea3873e630c9f65af9a19d1d55` |
| `app/Modules/Engagement/Domain/Repository/PurchaseRepositoryInterface.php` | 319 | `ba59abd2883a63d72bcf464c6a540d59c854409e3d5b2cd41bda510471edaaac` |
| `app/Modules/Engagement/Domain/Repository/QuestProgressRepositoryInterface.php` | 409 | `697add1ba187b2358488ef1a93e0e68b52fef15b1a298c2a7fc0c8da766d2b1d` |
| `app/Modules/Engagement/Domain/Repository/QuestRepositoryInterface.php` | 435 | `6de1b525c2009224ab982c7dc34f60aed34846236eff9bc89d0a3ceb640960ed` |
| `app/Modules/Engagement/Domain/Repository/ShopRepositoryInterface.php` | 403 | `0dfcabbc776344d5c8669cdc6bf9c8c9915637d35f743e2d27147bb656fd9421` |
| `app/Modules/Engagement/Domain/Repository/StreakRepositoryInterface.php` | 293 | `a464f12506bce25b4fb57d75d7d30572ea9a636bc3fae45a751215a45c996980` |
| `app/Modules/Engagement/Domain/Repository/UserBadgeRepositoryInterface.php` | 419 | `fbd0f7e4dfadeb9df58ecc3a6f8a7ad4cdb6bca14dcfba4c1dfe9fd01bf0afc9` |
| `app/Modules/Engagement/Domain/Repository/UserBlockRepositoryInterface.php` | 647 | `59ab5474a86eb4e1c43116490f878cb5515cec3eb999a3324c02c84fe27716e6` |
| `app/Modules/Engagement/Domain/Repository/VoteRepositoryInterface.php` | 468 | `f4fb7ad054e402e6d98aa20574b984f0f873b173259672f2c9d46ec4a8b810f3` |
| `app/Modules/Engagement/EngagementServiceProvider.php` | 2553 | `6e0729ebeda68554884d43623d434b14d99a11da1dc13612939c3c4b18a0106a` |
| `app/Modules/Engagement/Infrastructure/Http/Routes/api.php` | 3253 | `f6bff1fc4ead4f36cf8020c030223d80710cc49fe0a113358ae4b81f5906a1b3` |
| `app/Modules/Engagement/Infrastructure/Http/Routes/web.php` | 1391 | `f1fa737fd1daab01d65c44d38bebca9fb7d3c71e145cc122fe75f8fa2de9e1de` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseLeaderboardQueryPort.php` | 1425 | `95d407e196eb1f190026a20a29fd6d875b0d19d7a87d3901014fb1f904a84d46` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabasePostReactionRepository.php` | 6019 | `cbed3b41bc2fb61299f7788f23e682848cb73c7e0923e152fb84114472f44996` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabasePurchaseRepository.php` | 1603 | `57a1796af2d115f2451f21a8ca6897aa02924e6a8842883dcb288bf0da4e109c` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseQuestProgressRepository.php` | 1418 | `11b39a65a3824ea66422dbef7925c2c14883997f9cb39d4a147f38c27ab8ff91` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseQuestRepository.php` | 4483 | `c0d7bb27b051463b62c016c0e7034fc3c2b40bc2f8d926dd2475bb84f301db1f` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseShopRepository.php` | 5627 | `021494e18e6f77a79ec93ba67b17ae52ad6b8147cf092b028d277bc4b3734cfc` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseStreakRepository.php` | 2135 | `ae68fae32435525dea71113f83fa0b61d39e9177d7a8c2e25bb8bdaba12c9af2` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseUserBadgeRepository.php` | 1552 | `c3f30494e7726716c7b3705d6d2a6eb11057f99ec5fed5e57bee00e9952f9ce5` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseUserBlockRepository.php` | 3455 | `7bf4714ba96af90de5053e6c6a8b27195c0357754cd8d9b4bd179bff1577d744` |
| `app/Modules/Engagement/Infrastructure/Persistence/DatabaseVoteRepository.php` | 1817 | `34bb206525ce0721d30e3563bc9cbf8e734ce90a9f2d613ae8fdc80436e142bf` |
| `app/Modules/Engagement/Resources/lang/de/gamification.php` | 1046 | `cbecf17587b82f360b4a4ea1e596b1eb1f5a656fec4558070e4475d7b9cd13ca` |
| `app/Modules/Engagement/Resources/lang/de/reactions.php` | 650 | `63193bbb44b1df9e14b9faedc68a41b7c91bcd64e65630d8da4c62dbbf4f4d38` |
| `app/Modules/Engagement/Resources/lang/en/gamification.php` | 977 | `ca0ec3cfb03f310075b920a67d42700c24a98142aac2add4dddb312b68ecf22f` |
| `app/Modules/Engagement/Resources/lang/en/reactions.php` | 599 | `c518d595fd6b4677cb6dbf7812a14076fe419962c5b2134948dc30495d122990` |
| `app/Modules/Engagement/Resources/lang/tr/gamification.php` | 1009 | `fde13ddcb46b229130f368110a56b0373617f0929d7c514c45de895344626099` |
| `app/Modules/Engagement/Resources/lang/tr/reactions.php` | 618 | `816eca8416f400aef078597dd99172159447b861a5635de9cd925e6fdf213b3a` |
| `app/Modules/Engagement/manifest.php` | 102 | `7ca8b8bf124b185331ba47c6ad1f2654573b37689a3e9ed1dee0f76d2e76ea05` |
| `app/Modules/Experience/Domain/Repository/AttachmentRepositoryInterface.php` | 456 | `29f4d1a49a5eabbc995b3078446c76c518e9f0d220dcf7165a00130aeb7571bc` |
| `app/Modules/Experience/Domain/Repository/CustomPageRepositoryInterface.php` | 446 | `27972c67c8707e7133c30a383b4cf134a8b6ffbc90feece3fc17cb4372c5ab15` |
| `app/Modules/Experience/Domain/Repository/LayoutRevisionRepositoryInterface.php` | 307 | `7d449e3fa40326c35e80632ae4acb39189bf78e354b9e8ca52e31d72f44bf1db` |
| `app/Modules/Experience/Domain/Repository/MalProfileRepositoryInterface.php` | 356 | `edfc640a8294d1c74ee22a1ee49816367c80086bdf6223c73d47c91e5070a429` |
| `app/Modules/Experience/Domain/Repository/PageLayoutRepositoryInterface.php` | 647 | `7a63fc9ff2067828397284102be3387ac098046005831498aa281355d975bdc3` |
| `app/Modules/Experience/Domain/Repository/ProfileDecorationRepositoryInterface.php` | 606 | `7de208e30abd6a7990f859f47eb93915c444c0b7d4b974aa7f4bdcea6d1aa491` |
| `app/Modules/Experience/Domain/Repository/SeoMetadataRepositoryInterface.php` | 815 | `e84dd4723f713c6446c47ab596e66b15e7a574f36e1da52a533d961427999ee3` |
| `app/Modules/Experience/Domain/Repository/ThemeCustomizationRepositoryInterface.php` | 775 | `1c7e8b0287b4187ac1e0326274d4a5b5eaa244e0cc560c00bede1c9a60945141` |
| `app/Modules/Experience/Domain/Repository/TranslationOverrideRepositoryInterface.php` | 818 | `72907a3c4c200d75d49683e6da15bcc3d9ffeee4216064474a6eab63030fb407` |
| `app/Modules/Experience/Domain/Repository/UserThemePreferenceRepositoryInterface.php` | 513 | `86a4c28c9056ee3cafc01c60f137c31394978d12a700505c2d5f9ae4586ef6ae` |
| `app/Modules/Experience/ExperienceServiceProvider.php` | 2553 | `22f39c5be122ffeab5a5134436824a8a262bbcfff6a8c88e894fd2eb391a326f` |
| `app/Modules/Experience/Infrastructure/Http/Routes/api.php` | 14178 | `72592b1be3c585fe07a685777aef2d9b1a3f76b38e1fda57637dab369125a621` |
| `app/Modules/Experience/Infrastructure/Http/Routes/web.php` | 6760 | `0980ef8779dd1a42b0a5fcd6f3853128e672c46eb18cb95a65d725036631e69e` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseAttachmentRepository.php` | 2291 | `0e0318ecf76e175313227fce6ef97a170c414033353cfa2acd93cb8bf7916e6d` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseCustomPageRepository.php` | 1464 | `d42421809a583715a1a896327953cbd3f4e89bf3c72ef897f841ef396d767556` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseMalProfileRepository.php` | 1148 | `408d6dea7ed81d924d1818a0f2cbea9486f034195b01317d3c5e58aafa7afae3` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabasePageLayoutRepository.php` | 10438 | `e3f1a3298c5edfebf280d1b2b9ee5f937576c9cb39097930794e18cb00c06dd8` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseProfileDecorationRepository.php` | 2584 | `75894c3364d9f4a7681134dd88d44bd78b9149cf8731024bb8382b54410f8bdb` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseSeoMetadataRepository.php` | 9496 | `875c2a79f23b97e0df901e38f18523bca97ba4d09fdca85db7ab63ca8f78dde5` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseThemeCustomizationRepository.php` | 4645 | `5bcbb97d5e6190d175cd2753d669444ab662a739dd236218fbe0cb0517661c53` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseTranslationOverrideRepository.php` | 4237 | `e17a8413335492e23e75cdb711804232fce28427b5ce04edc095827dae45521d` |
| `app/Modules/Experience/Infrastructure/Persistence/DatabaseUserThemePreferenceRepository.php` | 3225 | `4440445e131fa74bf593ac06c0aa7b0d48eba697f32e71622e028a056dcb29b9` |
| `app/Modules/Experience/Resources/lang/de/admin.php` | 3279 | `3382d2bd5285434a6e72e0edc7bc17c6d398f1b90a3a564dbf0e2bb8443d7b26` |
| `app/Modules/Experience/Resources/lang/de/builder.php` | 1959 | `3d4bd87254ec5a3d7f4aed440a70f2a3582eb03b82b5e97338938e91cf6690e1` |
| `app/Modules/Experience/Resources/lang/de/components.php` | 1963 | `b024c8755c147e315d386241f11cc8267cbfedce3648fb949ef65b4eef3cc038` |
| `app/Modules/Experience/Resources/lang/de/editor.php` | 169 | `4ea5d9fe01fd4f0310d938e073ed2dbaf068c6e26b6971e160330cbe8f07d81f` |
| `app/Modules/Experience/Resources/lang/de/theme.php` | 2993 | `209823a2b9cc0783bb16da7baad75186c7aee0a8cec05aa843c2fa280c83a969` |
| `app/Modules/Experience/Resources/lang/en/admin.php` | 3159 | `ab21935e50d6281669ad98335fdfaf6bd35c7dc9246b8efaec7eb7e0329c5493` |
| `app/Modules/Experience/Resources/lang/en/builder.php` | 1781 | `562dde87ebcc6b6680773d663e1d5bb84c62e3d2f4ffe05b8a136f6013c830f8` |
| `app/Modules/Experience/Resources/lang/en/components.php` | 1871 | `2c9d8afdc2b29385ac3df3c7d96ecab4fd3a896572a26b841a2475bc19b06768` |
| `app/Modules/Experience/Resources/lang/en/editor.php` | 169 | `1e10047e284f2f6eba0e5d5cd14d9f3c51cf975ee5a0cb34134d5f85b29e7d1e` |
| `app/Modules/Experience/Resources/lang/en/theme.php` | 2820 | `5bdcc93b00ced33afcf89a9320a5ee266036be64bfa9ab40523d329aed46f4e4` |
| `app/Modules/Experience/Resources/lang/tr/admin.php` | 3183 | `a5f00e977a2265266626b427b9002c0349ab129e0bcbc8afc98534a0901167a5` |
| `app/Modules/Experience/Resources/lang/tr/builder.php` | 1937 | `381e7c9f2c6505cb1034f7d80ec61e3dcc0ef9cc0dbd9052b04287d2ab2a22bd` |
| `app/Modules/Experience/Resources/lang/tr/components.php` | 2016 | `75d14ec49fe4215fe3071fd48fc80cb1231a74f3d58d05b8dac64bbc3ac46d39` |
| `app/Modules/Experience/Resources/lang/tr/editor.php` | 177 | `ae889c7629f3744264a836fe3bea1980c602dee1f6f766a2f3001ea63edf821f` |
| `app/Modules/Experience/Resources/lang/tr/theme.php` | 2930 | `47cbfaa39e540f09cd31fe352d0ff998bf927b9256764010a8b6e38c36353847` |
| `app/Modules/Experience/manifest.php` | 102 | `94621268293fd67c603dfa004c8e42a39bf8c61038685cecf83bcf49893be5ad` |
| `app/Modules/Forum/Domain/Event/ThreadCreated.php` | 974 | `ff1c61020814e808c0d3f0a459d07c57cdee9137a5e6ef86941d89871c60d530` |
| `app/Modules/Forum/Domain/Repository/CategoryAccessRepositoryInterface.php` | 500 | `3dc2b5458c497294e2e9e681ff7aeefc96eef6b41cd8ac00e041867ffc87229b` |
| `app/Modules/Forum/Domain/Repository/CategoryRepositoryInterface.php` | 292 | `a4451826039f8fc28e97deb126a0c861292d2b2f0a30c76627c1e3370f827637` |
| `app/Modules/Forum/Domain/Repository/PollOptionRepositoryInterface.php` | 373 | `5bae750ee2a4d27fb9cd38cc891ac1c34b00e318583f38317771f4daaeded5bf` |
| `app/Modules/Forum/Domain/Repository/PollRepositoryInterface.php` | 382 | `c21e7c78083d3fd11f72e580e84cba1e4c110f400219e7eb2b2164da13981c21` |
| `app/Modules/Forum/Domain/Repository/PostRepositoryInterface.php` | 554 | `7dd66beab67d67b53b4cc301d7713b2339c4a381b101ffef9bb7dac7d2637591` |
| `app/Modules/Forum/Domain/Repository/PostRevisionRepositoryInterface.php` | 448 | `9f2d628965fd7bdaa91dc05eca4df9669009b1735e378c2c227847361242ce99` |
| `app/Modules/Forum/Domain/Repository/TagRepositoryInterface.php` | 527 | `670da0dcb6cac8d4f4a86fb6e6a2367042de2b9e5bfb8a0666d617ce76ab3042` |
| `app/Modules/Forum/Domain/Repository/ThreadPrefixRepositoryInterface.php` | 572 | `9989f681677339dd8bfc102b8c4127235932c70f7127b1cc1d3519575256fa37` |
| `app/Modules/Forum/Domain/Repository/ThreadRepositoryInterface.php` | 621 | `3f6d6416d8fb307069b0a5c1268265b2ce24a11a50b7837b0b2976ccd4d68246` |
| `app/Modules/Forum/Domain/Repository/ThreadTagRepositoryInterface.php` | 373 | `511c7612534c53aed8a1b8d807b05d85299424725684654c376d5ff33c0590af` |
| `app/Modules/Forum/Domain/Repository/TopicDraftRepositoryInterface.php` | 490 | `f6db13d5ed1db79de34c7b4544fbe60d4c9998ce48a1675c7fd0aa7d358a8b79` |
| `app/Modules/Forum/ForumServiceProvider.php` | 2533 | `87c0bf9b1edaed80dfb9828fac0d6a363f07367a5887eb0144dd6ad15cb146c0` |
| `app/Modules/Forum/Infrastructure/Http/Routes/api.php` | 14059 | `c0d17c6d08d8287b31e59d38e2318f882c4ddd991c05e38baf1e3dd4d2c28b97` |
| `app/Modules/Forum/Infrastructure/Http/Routes/web.php` | 23721 | `6937248d769e8ae0bcd656eb5d79b9b90068320f88bb7bb6a222882f4cd69732` |
| `app/Modules/Forum/Infrastructure/Persistence/DatabaseCategoryAccessRepository.php` | 2796 | `c45018c270e1e1380baf59a91683f12df50685d741fe2dcd3a2e80428c69d864` |
| `app/Modules/Forum/Infrastructure/Persistence/DatabasePostRevisionRepository.php` | 1730 | `196b73869b1233acd40770404ff31096d9f89fb86ac094f985bba01b992caff3` |
| `app/Modules/Forum/Infrastructure/Persistence/DatabaseThreadTagRepository.php` | 1870 | `cb207c00e9053e2696ebc2a438b2240ac8fa5cb300eb5e7f8766f514c4d159cc` |
| `app/Modules/Forum/Infrastructure/Persistence/DatabaseTopicDraftRepository.php` | 2618 | `3225b0d6a31592f29560098eee08daa78daf822e78f598d6d8addcab1715ef10` |
| `app/Modules/Forum/Infrastructure/Persistence/EntityManagerPollOptionRepository.php` | 1146 | `9aab77184b6cd3a31b21230e296d93c0fcc7b4af9c545572d10e8ea55027ddff` |
| `app/Modules/Forum/Infrastructure/Persistence/EntityManagerPollRepository.php` | 1257 | `620cfdc790d550d530ebcc53689ebf685864b223f741047eeea7470dffd80732` |
| `app/Modules/Forum/Resources/lang/de/admin.php` | 10925 | `9b124bb24f55d8715d2494bc95f5f5ec7db8952076dbec139c4da5561987c095` |
| `app/Modules/Forum/Resources/lang/de/threads.php` | 2593 | `cd998af93aeb2872221019d89f87e758b982bba5a2cbe60c2b5f295a469e4935` |
| `app/Modules/Forum/Resources/lang/en/admin.php` | 10097 | `8fd6a4f0138a5499f292607452f6126e552810017d27bf1f41d2edc7d6a4cd6b` |
| `app/Modules/Forum/Resources/lang/en/threads.php` | 2389 | `64731ed251356b81473ab8b9d0668183dbc0a4cfe4a2bf270e506b38780a40ea` |
| `app/Modules/Forum/Resources/lang/tr/admin.php` | 11026 | `1ba8e3214db9409559c49a3cd9bb4f5ec59152fac0e51e21c1ae9e4363a0c950` |
| `app/Modules/Forum/Resources/lang/tr/threads.php` | 2689 | `b0714253133779c49350b85188d7431d5b598080aa39327e37070a41de5c79bb` |
| `app/Modules/Forum/manifest.php` | 92 | `59837811a07a87376aaaa201256644e6d8011cd53955fe9641b26c730e3f57f1` |
| `app/Modules/IdentityAccess/Application/Service/UserSessionService.php` | 2553 | `d966851d3edc686cf235fb112ba51810b4b6f64fe8a483479f81d13c25360f10` |
| `app/Modules/IdentityAccess/Domain/Repository/HoneypotRepositoryInterface.php` | 302 | `43067596345a9e9cdd9b954b5304b066c10c438622fd3c5fd07ed92af76f5473` |
| `app/Modules/IdentityAccess/Domain/Repository/LoginSecurityRepositoryInterface.php` | 962 | `2f7f3090a4cffe25a0d4a56faba23449bff2cbe18ed43d048d3a21899946e7de` |
| `app/Modules/IdentityAccess/Domain/Repository/OAuthIdentityRepositoryInterface.php` | 442 | `26c9a304aceb1b34a892486d69daec3f4ec9969bc7c3913b74d141a3d840ac94` |
| `app/Modules/IdentityAccess/Domain/Repository/PasswordResetRepositoryInterface.php` | 343 | `8fc481cf196c243e1f8c827dbb4c342d5b3785a47f6add1179621e772b9a8519` |
| `app/Modules/IdentityAccess/Domain/Repository/PermissionRepositoryInterface.php` | 539 | `356d40b125022c6dc1fbe73ecf692d45572887aee49037988a694958760b92b0` |
| `app/Modules/IdentityAccess/Domain/Repository/RecoveryCodeRepositoryInterface.php` | 393 | `d9837b1c9680cf07b6194b3040a8963e09c54f88c1fb8aee3bf93787bc596f53` |
| `app/Modules/IdentityAccess/Domain/Repository/RolePermissionRepositoryInterface.php` | 655 | `46a638460384f5e77118cf3df30be07d756ae6d95ed8bb0297902bc2b98fb11f` |
| `app/Modules/IdentityAccess/Domain/Repository/RoleRepositoryInterface.php` | 658 | `8a07ce4d4cfd2c4559e4bb6e229248fb5bf54044b2f90817477010d489bf0576` |
| `app/Modules/IdentityAccess/Domain/Repository/TenantMembershipRepositoryInterface.php` | 334 | `81f4d6f63f04b24ac429feb076c91ff651fbe79acf4d85ac1860efb9a9e33c93` |
| `app/Modules/IdentityAccess/Domain/Repository/TenantRepositoryInterface.php` | 312 | `d856b4a9c0dec32ca6219acd3f08a55bed77c8c37748b69d43b4c1feb0fa92ca` |
| `app/Modules/IdentityAccess/Domain/Repository/TwoFactorAuthRepositoryInterface.php` | 367 | `eb0692aa8fe12b70de5978bb1709b0d96a9a4ef4cf8597b88bbbd6555f9a8ab5` |
| `app/Modules/IdentityAccess/Domain/Repository/UserRepositoryInterface.php` | 683 | `8422d10ff3adc21331764ab999a7cd28985e172b960c03a8e2f5d77b198ac5a2` |
| `app/Modules/IdentityAccess/Domain/Repository/UserSessionRepositoryInterface.php` | 654 | `aa9e48d98f2d9df2ca571e764150e5cd420d9fbbb9044552d5c2420082fc3472` |
| `app/Modules/IdentityAccess/IdentityAccessServiceProvider.php` | 2571 | `94c8eaf881af231581b0e9e8e2d8b0b26deab4344b31469e0c7b0b757264ea8a` |
| `app/Modules/IdentityAccess/Infrastructure/Http/Routes/api.php` | 4193 | `5911bcb8b60c1bb2ce300a5c8754a527ce5915e19a2db14bc6173af89edb3092` |
| `app/Modules/IdentityAccess/Infrastructure/Http/Routes/web.php` | 15268 | `f43f43e7ea8e759042f5a7c9c2ff77c34371e52e92f222f2923c6359857ba755` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseHoneypotRepository.php` | 1786 | `10bff732f47bf3f7aed91fea92f1c2730497aff7093919ac1fea8ff895c2e2b3` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseLoginSecurityRepository.php` | 5640 | `8bf30c71d2d92f28982415dd1833e0e67afaa5687408f05681a806b34ef8d87a` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabasePasswordResetRepository.php` | 1483 | `95ca9a09366ab3370961a32a3055080af6a5c55f7d6a8c3b538e86d8bfc95d47` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseRecoveryCodeRepository.php` | 2022 | `8810231b06f55ce89b949de75496df7a0d39832e15ae2822c51897185c3efae3` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseRolePermissionRepository.php` | 2557 | `4bb91a77648bf25f35733a3ba142ec920f82b503eedc2b73861f545eae8ab019` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseTwoFactorAuthRepository.php` | 1625 | `3e00c568e63c0c8d3decdf779ca739c3556daf9b47344c9a824548cf1bf9dba9` |
| `app/Modules/IdentityAccess/Infrastructure/Persistence/DatabaseUserSessionRepository.php` | 3352 | `024e1cf9037bb4060cc69b52ad14243e441108e585dee5e6ba45fc589b97a4b4` |
| `app/Modules/IdentityAccess/Resources/lang/de/admin.php` | 8882 | `24c9fe7a2016efa32ebe7b50100cbe8a07b82ae7c9b740c24a5444d508fe6eac` |
| `app/Modules/IdentityAccess/Resources/lang/de/auth.php` | 1948 | `0061c33b8a0c1da31a978dca1e7192482cbde33db4c9003e555c3e9008547789` |
| `app/Modules/IdentityAccess/Resources/lang/de/members.php` | 123 | `81aac51b3e5e9faee4124005f4f8f65564beb2b3314105799ec568c063d4634a` |
| `app/Modules/IdentityAccess/Resources/lang/de/permissions.php` | 2632 | `6ce9fe45ac59c14bef3a112e1ccd324392dcea444478c1968da3e81b3aed51c4` |
| `app/Modules/IdentityAccess/Resources/lang/de/sessions.php` | 312 | `c5f581342eb77686c5b819da7565c199aefd7cb2ca2ca4aac7fb6d005b535b84` |
| `app/Modules/IdentityAccess/Resources/lang/de/two_factor.php` | 867 | `8b930c089a7b834d5f56d00ed38304c44f262ef4b75d7f33c35f9ba0fb5e6715` |
| `app/Modules/IdentityAccess/Resources/lang/en/admin.php` | 8300 | `45d0fc15e347be6a789b46a568da96f03f95aeb7229f97fd2677b8c000767f88` |
| `app/Modules/IdentityAccess/Resources/lang/en/auth.php` | 1723 | `bef45be7953490c92033edc8db851d94685e75cee847a5de12ade1c9c9a6e96a` |
| `app/Modules/IdentityAccess/Resources/lang/en/members.php` | 121 | `f2bff4b17ea371bf3ed5abf2a2d99f25b9c719414389e63adea62a89174cb8ec` |
| `app/Modules/IdentityAccess/Resources/lang/en/permissions.php` | 2403 | `a8ca9139c445a30ec3ba4b5b4eca6ed04ceff88dc1164db8d5a382893e064ece` |
| `app/Modules/IdentityAccess/Resources/lang/en/sessions.php` | 296 | `5d6c920254f0e32c240f56ba4dbe1a6290bcd7bfe5ee3496b78c02a2b5357f14` |
| `app/Modules/IdentityAccess/Resources/lang/en/two_factor.php` | 764 | `a7cc39cc80d1fa2c924a951c5ad6e60da5549912d4954cd5b4178ae8707403ca` |
| `app/Modules/IdentityAccess/Resources/lang/tr/admin.php` | 8707 | `f0aba8bfdf80e44955eaa112e6265435aae430935dfdaa72a956a6476b258ffa` |
| `app/Modules/IdentityAccess/Resources/lang/tr/auth.php` | 1764 | `cd9c7d2cfc59596b9c60e5b7c8181e97189248a23d682a5bce21ab0fb3b4d755` |
| `app/Modules/IdentityAccess/Resources/lang/tr/members.php` | 121 | `d9c5d2457a514c6ac1ee4f5c77541ee6f289934d3f933c19a44aeea26c48de61` |
| `app/Modules/IdentityAccess/Resources/lang/tr/permissions.php` | 2713 | `b3e28329ee45ff51eb984225ed7efc88a6f6f73de5e4e846c1b41f547c008eb0` |
| `app/Modules/IdentityAccess/Resources/lang/tr/sessions.php` | 313 | `4c8bbc09f154c74757ea9beb1ce9d6232a0b7b19e9dcaafb4bc438f778f8f55a` |
| `app/Modules/IdentityAccess/Resources/lang/tr/two_factor.php` | 807 | `65cf4ec67619edca423b7caca43e313d29ef9ac28f50de105f888e1248f42a4e` |
| `app/Modules/IdentityAccess/manifest.php` | 110 | `46461c7b4d65ed0fa2e3e1b18fdead4773f12ec5d2637cc0dd360d88c8441f29` |
| `app/Modules/Messaging/Application/Port/NotificationCommandPortInterface.php` | 253 | `ae32d65a2e2b1dfde5e8ae0f7358099a2f58bc13b9b7dba0aef96949ffda42e0` |
| `app/Modules/Messaging/Application/Port/NotificationQueryPortInterface.php` | 397 | `870123f3a431a674b731ae5cd919cbabc9d1db80f0febdd2d5e5341abd80f4dc` |
| `app/Modules/Messaging/Application/Service/NotificationCommandService.php` | 772 | `fb4fc0ebe105bd5de2dc8eed5890b5ebee5d0897d68e8a31378a9cd02e30b06f` |
| `app/Modules/Messaging/Application/Service/NotificationQueryService.php` | 1013 | `a5993548fc25b72236a233848e6053c1fcef8ccce947c4554a164af6eb1a07c8` |
| `app/Modules/Messaging/Domain/Repository/ConversationMessageRepositoryInterface.php` | 598 | `1e6abbdd07c1f085d331e13787061d3614ef496a0424ed26a338efc322983f78` |
| `app/Modules/Messaging/Domain/Repository/ConversationRepositoryInterface.php` | 531 | `04be5504d7bbec7453084a3420fc93d28fe66065bb6bfffbf0373e73fb227153` |
| `app/Modules/Messaging/Domain/Repository/DigestDeliveryRepositoryInterface.php` | 287 | `a724076da7332bbf1f879c3ad0fd50b32d8acd15775feda00181e420a647cb97` |
| `app/Modules/Messaging/Domain/Repository/DirectMessageRepositoryInterface.php` | 484 | `aef90aa875f509ffef781e233d7af3b9a7f667c5e71e1bedeae2ae1809735b63` |
| `app/Modules/Messaging/Domain/Repository/NewsletterRepositoryInterface.php` | 765 | `c7f97c9a6580ffa7d9c1c070b1fc3d12af005c6390837c8778313e7550b06ec1` |
| `app/Modules/Messaging/Domain/Repository/NotificationPreferenceRepositoryInterface.php` | 329 | `45e0e702cd1ff67c8a337cd8710d70789d1e095a87fa9f2a3e49618a62f58fa8` |
| `app/Modules/Messaging/Domain/Repository/NotificationRepositoryInterface.php` | 648 | `1cb9f40f3b4e340e23408c6b035ed4d715078193248e99c4789245b79bbfcf46` |
| `app/Modules/Messaging/Infrastructure/Http/Routes/api.php` | 7740 | `c3d89ae1307486fd312d1162213a4571b8992999af274ae56e1bde2bdbea0622` |
| `app/Modules/Messaging/Infrastructure/Http/Routes/web.php` | 1561 | `9d0924200309a209642213ce7d17ccd670cde6aa4423da1bbc16abf9a2aaf587` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseConversationMessageRepository.php` | 2208 | `f49d76d0e628a38402719c3bd938be13c16c5ed4bc87262e2f8674c5ddfc4f5f` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseDigestDeliveryRepository.php` | 1109 | `963d8fa7c73e9616fbce967d8a42824b40edb2004821ecc4f58c0bc7b71efced` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseDirectMessageRepository.php` | 732 | `7114968a69d2fb3f872da9c4c5815a72499abd2d1df7731069aeafc06a0d0eeb` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseNewsletterRepository.php` | 3805 | `4a70cfe7a2585f0fc56a6eb9e1c02190e021771b79c29b965b3cf23078546ace` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseNotificationCommandPort.php` | 1057 | `49dbd9ec0aacab3c5d3a7b449e7e261fe2c40f1572ee83ac6c1782e950cb652c` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseNotificationPreferenceRepository.php` | 1150 | `0945f54e93c050d4f748306383a84088e10336162e86ffa42afcb9db17268115` |
| `app/Modules/Messaging/Infrastructure/Persistence/DatabaseNotificationQueryPort.php` | 2853 | `9cac86d7da4294fb8b7c7eb9c861e569a0f4359dd480a702c4c928668ecc91b2` |
| `app/Modules/Messaging/MessagingServiceProvider.php` | 2549 | `9216a10140235e931cf7ffd233e14d9ea9d3a45563c1fa451fc21b4541af5186` |
| `app/Modules/Messaging/Resources/lang/de/admin.php` | 1056 | `347164f0f13d995bf1a01e267aadfd338206236f35aa2b3bc4c2ab66d45a3f03` |
| `app/Modules/Messaging/Resources/lang/de/messages.php` | 5926 | `2865df5d874519714c2fcfc1bb7478ecbcf1276d926c31d308d69e1341777868` |
| `app/Modules/Messaging/Resources/lang/de/notifications.php` | 1420 | `09828497beca5edf0bec85bd30b2d6d3d72b54697357eda0bdffa56537ac49eb` |
| `app/Modules/Messaging/Resources/lang/en/admin.php` | 998 | `b529208588d8308b0d1e190c67502af10e65f7c4d5f00d8b7c0e4e727f35872a` |
| `app/Modules/Messaging/Resources/lang/en/messages.php` | 5375 | `2b5bef3c2a0bbe81b6d8e246860e81663193a797a9cc423baff2fff4340bcbd0` |
| `app/Modules/Messaging/Resources/lang/en/notifications.php` | 1259 | `8630d9b96b769ce38ffcfdbc01203dd53582f9032c6e6e7647a162622a4c1d69` |
| `app/Modules/Messaging/Resources/lang/tr/admin.php` | 1036 | `b00a2b885bbecd6a5c21d1f8e6cd5a455f1f93d4ba895e5f229132c519ba2017` |
| `app/Modules/Messaging/Resources/lang/tr/messages.php` | 5625 | `6039651601d2ba493b1143f6580b3521eb5652af8ed99df03e61d73da5db160a` |
| `app/Modules/Messaging/Resources/lang/tr/notifications.php` | 1360 | `7b5fbf9fc752a4ffcb1e783dd73c8dda390e8e292e1f0c7828fe5119f13ae4ae` |
| `app/Modules/Messaging/manifest.php` | 100 | `fa3b99dae1386fee69575d9eb255f3ca09e241dd073cb557acedd2612f88acdf` |
| `app/Modules/Moderation/Domain/Repository/ReportRepositoryInterface.php` | 436 | `6c3569cd83b7f1c29f165543e06b8383f9981e1991f578743a28bac1d838ca06` |
| `app/Modules/Moderation/Domain/Repository/UserBlockRepositoryInterface.php` | 292 | `f9ea26231fa9c59fd139ab65802d27e9aecb51947ae4c7ea9f48c32c301460b9` |
| `app/Modules/Moderation/Domain/Repository/WarningReasonRepositoryInterface.php` | 320 | `d12f22da0fc3846ff647c09c56049dc56f8513dc27991d48f18affeaa403f5cf` |
| `app/Modules/Moderation/Domain/Repository/WarningRepositoryInterface.php` | 366 | `fca783d7cfd73b76fc59e7a4629e860cc2c785f4ec7644e327f29acb385ecd0e` |
| `app/Modules/Moderation/Infrastructure/Http/Routes/api.php` | 1279 | `c2915aaea2836d2ab01bb4a009b05e744aa4dca2c80695d6000a80a4ec313b4e` |
| `app/Modules/Moderation/Infrastructure/Http/Routes/web.php` | 2380 | `6a65964ffaf8ff5e20983457c30dd5c34471c813ff6a11c2f8fe3237110f8a57` |
| `app/Modules/Moderation/Infrastructure/Persistence/DatabaseWarningReasonRepository.php` | 2702 | `fc909905988da4ad636c7c04a4c8963c2a5248988c3ad475b0e4a870e83e636e` |
| `app/Modules/Moderation/Infrastructure/Persistence/DatabaseWarningRepository.php` | 2536 | `97a21bc61bab34a0e11b919ea969d8d12a75b5aa14ddddf4f3e78f19160bea9e` |
| `app/Modules/Moderation/ModerationServiceProvider.php` | 2553 | `84f1fbf27d183e6ea00a96c6b966619f1193cff1656eafc4f6a0a03c8de2a2da` |
| `app/Modules/Moderation/Resources/dictionaries/de/profanity.php` | 89 | `8dbef672c6972b9952acdd79549efeea7c0e83a11215465b43f70fbfca2ce975` |
| `app/Modules/Moderation/Resources/dictionaries/en/profanity.php` | 86 | `76f86fc756280b4bbf6c8404bd0df47396372625f13c3b5100bb473bcb25016c` |
| `app/Modules/Moderation/Resources/dictionaries/tr/profanity.php` | 94 | `bb1ac95a71a4671b78f3647ed4d132bd123a53ef85e4031ace10a9e5edcd1fb4` |
| `app/Modules/Moderation/Resources/lang/de/admin.php` | 382 | `06f61586ead0f32eec5b974a0c4d89b2752e90f154cc999be1721cde62c70556` |
| `app/Modules/Moderation/Resources/lang/de/qa.php` | 362 | `be7f25d5613df31facd908dade1b77f4754171cf7014978832aad525e6cd1c5c` |
| `app/Modules/Moderation/Resources/lang/en/admin.php` | 380 | `6b019a253cf2995121a8b95efb2ea7e11fcb609c6a26541b4d3c8f5640867479` |
| `app/Modules/Moderation/Resources/lang/en/qa.php` | 356 | `f7b08f57072f9b59ad15dc403de9131c4c316dd155aab241badc97f157d66caf` |
| `app/Modules/Moderation/Resources/lang/tr/admin.php` | 395 | `3b1d47ad6924eab9ae2a233e8a396595edffe174eb5a8c552fa2824fc10bb20b` |
| `app/Modules/Moderation/Resources/lang/tr/qa.php` | 382 | `c10e936abce97b3d2b97e04bd128dec69504c1f272240b659229195fa7618c0e` |
| `app/Modules/Moderation/manifest.php` | 102 | `9d6282b6c424e8d2a90214e8d402e1551c7b4f9f519f1f75e08741029e86a2b5` |
| `app/Modules/Operations/Domain/Repository/AnnouncementRepositoryInterface.php` | 416 | `afb168f9313300966cdb6cefc1b56f8dc81e7917f6fd16c05d75279aa392faea` |
| `app/Modules/Operations/Domain/Repository/AuditLogRepositoryInterface.php` | 581 | `187ff031435e74ae10543254c4231c996407e5c3403a5a2864b13462f6e63ffb` |
| `app/Modules/Operations/Domain/Repository/FailedJobRepositoryInterface.php` | 485 | `101b470110bfcef3e9bfde585ede7c294a86f36c2116704909fcc587003cc739` |
| `app/Modules/Operations/Domain/Repository/FirewallRepositoryInterface.php` | 353 | `77fb6fec74ee99d207b0e4a5edf88c6a077ec2a39d38c69af2cb6aaf078a57bf` |
| `app/Modules/Operations/Domain/Repository/OutboxRepositoryInterface.php` | 798 | `be827bd232f8313c3cac40536e6d4a2c9570ed4a9f616236b8da6ec6150301b3` |
| `app/Modules/Operations/Domain/Repository/SettingsRepositoryInterface.php` | 598 | `e6c5bc6bf975680c29676200f4ae2ed5399f15a5a3bb183147edeadfde7fda58` |
| `app/Modules/Operations/Domain/Repository/WebhookDeliveryRepositoryInterface.php` | 261 | `8f6c219e2297974a86fd097b98b17442e9431d12f51d50d0f40d8f21f599e619` |
| `app/Modules/Operations/Domain/Repository/WebhookRepositoryInterface.php` | 372 | `f09e7a0c90c9ed1325c6d3d038e66fb9b663670e909211fbc6e19077eabdf59c` |
| `app/Modules/Operations/Infrastructure/Http/Routes/api.php` | 2269 | `e10ccbb8f3bec43f2d92b47c55ead4445d94bb5d28ba88bbf01fc376d08fa5c7` |
| `app/Modules/Operations/Infrastructure/Http/Routes/web.php` | 43814 | `cb312043a59359c3bd033d280616ccdfba9b15e98dfc1b6699c56fc017b082ab` |
| `app/Modules/Operations/Infrastructure/Persistence/DatabaseAnnouncementRepository.php` | 3297 | `bb219cfe44e20dd6a2c6647edb4b5fe7af487f08378684249603442c808f50c8` |
| `app/Modules/Operations/Infrastructure/Persistence/DatabaseFirewallRepository.php` | 2047 | `8ff0b01165279a9b9d786431d6a246ebdb21602991edc823eca59016482984bf` |
| `app/Modules/Operations/Infrastructure/Persistence/DatabaseOutboxRepository.php` | 3851 | `d2688f5cc165abc7c67339b175a5db860698959786c7a69fcd9dbade40fb8489` |
| `app/Modules/Operations/Infrastructure/Persistence/DatabaseWebhookDeliveryRepository.php` | 1995 | `054729abf8e379a7eb1828444def504f499e3eca4cdd745745cf68b5183366c1` |
| `app/Modules/Operations/Infrastructure/Persistence/DatabaseWebhookRepository.php` | 2165 | `976d851901079d2726983d064b035fe402f1872fdbc2c392343fa008383b0f1d` |
| `app/Modules/Operations/OperationsServiceProvider.php` | 2553 | `71908a4693015cd69ea943e5f2a5a052d362836c3a3d157f56efbb6ac826f8e8` |
| `app/Modules/Operations/Resources/lang/de/admin.php` | 10178 | `ca3ae958dabe7c5e758d02796aa339b364566ef60b305884299e40b6def26889` |
| `app/Modules/Operations/Resources/lang/de/api.php` | 225 | `498f95d1fedabea81d5e9d3b6fcce1ea22aa9665badf6971419e90c87a7c8e27` |
| `app/Modules/Operations/Resources/lang/de/audit.php` | 194 | `8df41de9aaa1b07b0a5a0bd73ceceb9c864a12c43f9003455de503bac311d0ca` |
| `app/Modules/Operations/Resources/lang/de/cache.php` | 304 | `a9b71cefab9875b58abdfd06b180f90d71f0b14cb11b80ca28e9e044ab378524` |
| `app/Modules/Operations/Resources/lang/de/cli.php` | 4838 | `9dc3dc927084c9cb425bcce54dad6753350ce47d2cb6689afe48f72526ec3480` |
| `app/Modules/Operations/Resources/lang/de/console.php` | 4540 | `4e0e55dd7f407a7c232aa9ca3ff6b7de1d33d84f850f4d7be87fc34186d7f891` |
| `app/Modules/Operations/Resources/lang/de/errors.php` | 5095 | `649855fb0b825ba93a7239945384f27fc11eafe1dc2af217877b8b5915553c47` |
| `app/Modules/Operations/Resources/lang/de/hooks.php` | 187 | `6c0648dfcf2c8a2673840bc51a02b681b2b658947991e0db0aed1768ca32d35c` |
| `app/Modules/Operations/Resources/lang/de/mail.php` | 902 | `41c7cb605a1d920eaa95e4f5b402b0d4c3a0d741f187dbef2f16128ad39b17c2` |
| `app/Modules/Operations/Resources/lang/de/openapi.php` | 97 | `915d3ad0aeef166b6e886a65c52e6972f6a5bc596028beaab54c933ea3d49a82` |
| `app/Modules/Operations/Resources/lang/de/push.php` | 332 | `1e48b64b20688423052fbe96fdd8ce49d94cf30818253e32128600688e33fa6c` |
| `app/Modules/Operations/Resources/lang/de/queue.php` | 578 | `c4cf169507e29195fdfd7ff31dde747cea12c429294d44c1aa7fee5a9e63ce4c` |
| `app/Modules/Operations/Resources/lang/de/rate_limit.php` | 141 | `ac24bc389133b5bdd25a569aae8f545e64fd3811321bdf782d3e4691617339eb` |
| `app/Modules/Operations/Resources/lang/de/seed.php` | 4328 | `e0615090078cd1ea704d959d48cf7569e474bb255e305ec26fc9651838cd73eb` |
| `app/Modules/Operations/Resources/lang/de/validation.php` | 1651 | `88678b48e367cb29bdee77512e6852cc40ae85f3c2acbe1afe0d67ba32c0747f` |
| `app/Modules/Operations/Resources/lang/en/admin.php` | 9570 | `f11e57ef3ab359b44781cca290d67061d86e949363131639e2ecf46a77f5fdbd` |
| `app/Modules/Operations/Resources/lang/en/api.php` | 222 | `36c8d7b94228833c40f99d9c049d36b1b0b3e65cae20e434da386880953ad32f` |
| `app/Modules/Operations/Resources/lang/en/audit.php` | 167 | `1ce1e244ecc09d76bbb7fd2fceea427f22786ca4b9f3eab06d551413b2e91c28` |
| `app/Modules/Operations/Resources/lang/en/cache.php` | 275 | `48f8a2db783847b4f5ba9e242a55810d6edb5b86b525345832177a3f1da1b24b` |
| `app/Modules/Operations/Resources/lang/en/cli.php` | 4549 | `391309859ceeb3114063ec62a7691566bccb591741d28eaaa2d42fefd64ddad2` |
| `app/Modules/Operations/Resources/lang/en/console.php` | 4255 | `b56dba63c11ce9a01c07ebfcbf12f1c63c0fef9868172567f6fe6615791ab5b2` |
| `app/Modules/Operations/Resources/lang/en/errors.php` | 4586 | `edeb33ae48ba7822968af0d5705e0afdfa640b42eae30bae24434536bd96c2cc` |
| `app/Modules/Operations/Resources/lang/en/hooks.php` | 185 | `53f7ca7132be1d76040d3c5b872d408e2027b3770b8a8a757227c207fbd390bc` |
| `app/Modules/Operations/Resources/lang/en/mail.php` | 764 | `8b6a8b5a52fa7feba9f5fcf0f5a19aad6890ba0faef522a93e37f32eb00b1b55` |
| `app/Modules/Operations/Resources/lang/en/openapi.php` | 97 | `9e4a8b795aba2dab673e7a62fb7b48fb429e721d52bdbabbf14e9ec5fc1ea3db` |
| `app/Modules/Operations/Resources/lang/en/push.php` | 310 | `b7cfdfbe074d9d1aeffcacd4bf20b60bcda40ba518aa5505903465d18e7be553` |
| `app/Modules/Operations/Resources/lang/en/queue.php` | 413 | `5c216d6a3056922221b49231a272743170ebd7aa26bdf6aa2df090b087ab54fc` |
| `app/Modules/Operations/Resources/lang/en/rate_limit.php` | 127 | `81ef8c9a22b92f601570b3af07faf2ef18dff89339f784ae4a9b8785d24ebe06` |
| `app/Modules/Operations/Resources/lang/en/seed.php` | 3947 | `38fc47c6a62246039a2b17325c68c781009a459def14a6b70fdc889b71ac065f` |
| `app/Modules/Operations/Resources/lang/en/validation.php` | 1582 | `3f70dbe0fd8b37076198500b256c87d318f9ccbdaedb3d109c996a59a91a425e` |
| `app/Modules/Operations/Resources/lang/tr/admin.php` | 10364 | `4a71dd1803842d12c4adf672d8581f087b1bb41a5c7e4baad49cfd106c9953bd` |
| `app/Modules/Operations/Resources/lang/tr/api.php` | 228 | `d8090aa51985f6e4a66612a106e4cb989157b4398aacc594b3ef5d401f955e1d` |
| `app/Modules/Operations/Resources/lang/tr/audit.php` | 197 | `d03895f19e47916eadf63c9d1ac509951d350cf850a829d8cd61fb8c80804d33` |
| `app/Modules/Operations/Resources/lang/tr/cache.php` | 298 | `beea2dd6a8f477c49a5c569b537857ee20212458f90aaac6a9ce04ae9f359e90` |
| `app/Modules/Operations/Resources/lang/tr/cli.php` | 4925 | `04c2dd4c7c8dd3a6bf5e78986429b201c5ff3b8e8e826b857b7dbc1361523ec8` |
| `app/Modules/Operations/Resources/lang/tr/console.php` | 4625 | `15f3c10e0de27b76a313a375ed9378329a76a23c6eccfbdb6407b4493e73edb1` |
| `app/Modules/Operations/Resources/lang/tr/errors.php` | 4777 | `73bcdcb7834685b3ed5759ed89795bc2db546ea9b507fe1392b03cb64a905aca` |
| `app/Modules/Operations/Resources/lang/tr/hooks.php` | 195 | `df6ef1e22f4f0cbc667e7fab2c2aa39332e46cc00f8c1a827158cc898968875a` |
| `app/Modules/Operations/Resources/lang/tr/mail.php` | 923 | `8cb696fa5e918f8f5867156a0957d0a0bb37e12c2c91c2e8bde1e41075e4d9c9` |
| `app/Modules/Operations/Resources/lang/tr/openapi.php` | 99 | `3aa70bdcf2b803386e2a78fe4799cad2955be443aaad76307bceb679e80b4c67` |
| `app/Modules/Operations/Resources/lang/tr/push.php` | 300 | `bb259402a722e808b122dc09aa358b4fbd8e7c4ab2102d3bdfc4b1e4d33c2733` |
| `app/Modules/Operations/Resources/lang/tr/queue.php` | 431 | `c4e19ab4837f68f0f237ea96a685d4f04717d6f8a46587e788ba67b88c3770ee` |
| `app/Modules/Operations/Resources/lang/tr/rate_limit.php` | 148 | `0e0889a4172ee53675219bec621858ee2b759aa2410bb84520cf05a31bfcdd52` |
| `app/Modules/Operations/Resources/lang/tr/seed.php` | 4350 | `5fa70518e55ff6c76c80d17465df3474c8f3365add86aaacdd1058b7cf456096` |
| `app/Modules/Operations/Resources/lang/tr/validation.php` | 1594 | `e17e0a1d630e89235ae118762a181db002645acc0c2d908c40f725c589d0f242` |
| `app/Modules/Operations/manifest.php` | 102 | `7583ba3f3b09106e7cdf43f6806d04c21153773f31c5200aca0aab62b8c5a3c7` |
| `app/Modules/module_aliases.php` | 6289 | `cccb6a071415b765d5a3d728abb91d3bd9c278aa5804f3336c5b10ee5a112270` |
| `app/Navigation/Breadcrumb.php` | 3572 | `94ce8d78515fb59bb99a364f682bd1eaf77c5ec0e4f428dba24914a18c46584f` |
| `app/Navigation/CommandPaletteRegistry.php` | 1059 | `75e204be64b6f4bd3f14404c4dbe5486becd7e491be690c1c81f02539f3977ab` |
| `app/Navigation/CommandPaletteRegistryInterface.php` | 337 | `7c1a6f47107510ef70546605bcc298bd12d5a5b81fa3f9a9f9b657d49d01bcf8` |
| `app/Navigation/MybbHeaderBuilder.php` | 23645 | `0f097a68c0c6c0964cdbcbc81c24d271eca9bd14c18fce3dcf8dd6d91be834c7` |
| `app/Navigation/MybbHeaderConfig.php` | 3108 | `09b756ea6e458517f3c0edcc8116e77c5b3ba9f4c1fa6c96cbe721ce4d3d1cf7` |
| `app/Navigation/SidebarBuilder.php` | 12825 | `e9a574f81a591d0afd4f378f1e60dece3a56efe5ac7e7b8b0135ad51e4bb8b9d` |
| `app/Navigation/SidebarConfig.php` | 15568 | `066cddaf7335555bad57485461d114a4745414e6fd667782d1aa4f0dc7d5a870` |
| `app/Notifications/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Notifications/BroadcastChannel.php` | 781 | `c207bfad15a8e61d24a5048336e439c73f72f945200b9400e942e00b1332265b` |
| `app/Notifications/DatabaseChannel.php` | 1292 | `f0414c9740af7d35e82cf687c078a60e6a75b9a720b1480beb7d1833b663bc89` |
| `app/Notifications/DigestNotification.php` | 1705 | `51fea5db6e1d1c0cc6bb3d78244d913a9b7572801073fb66da95c43db7313e12` |
| `app/Notifications/DigestTracker.php` | 1175 | `101b1caaf193c1d328cbcda005d664ec3c993737c7f4c89c682a3f3958b07db9` |
| `app/Notifications/Drivers/DisabledMailer.php` | 371 | `0ab400197930609c52d1ee22b3974e0576ec550ee482f4c92c0677af3101eb56` |
| `app/Notifications/Drivers/LogMailer.php` | 646 | `9e708a38d23af3cf1093f7382e6983be7947a5588d5345b338c3aa72e69fd27c` |
| `app/Notifications/Drivers/NativeMailer.php` | 984 | `fa0856d240e485aa5ca84bfafef3cf7edc762708adca3132308daa852cb2d4c9` |
| `app/Notifications/Drivers/SmtpMailer.php` | 4426 | `20eb97c3e0d673b2f87e6793f7ef840791fe950896b4f4e2cdc939bed16af127` |
| `app/Notifications/MailChannel.php` | 1488 | `c3078d33e041cbf937a5c00c2ea6e0e2cff09016cd37bfd79dba696b27a2e891` |
| `app/Notifications/MailerInterface.php` | 229 | `73ac75cb6d31812b93123dac0d4e9bccdbc4e5d5ea0724639f47c5b89b3ebdb6` |
| `app/Notifications/Notification.php` | 583 | `bb58b685d94ef9216f416ca9907af9222accecfa7c0e5cc648f758a816f19c34` |
| `app/Notifications/NotificationManager.php` | 2050 | `10b7839f46d5f1f7199b0e9e09dd4285f04090daca88c94ba9cea0183ec4ef7c` |
| `app/Notifications/NotificationPreference.php` | 723 | `0384e43dc88792d931aca9f4c5765339a8183b9e6c2a001aa4157889759f56e9` |
| `app/Notifications/WebPushDispatcher.php` | 1667 | `51f4baf263edd9c0d9d2920e6250c6e79523fbbd7948599df9233359500f9dee` |
| `app/Notifications/WebPushDispatcherInterface.php` | 408 | `34226ebfbbbf953b50ce21d4ced1a4e3f45ee5ac39a4967018b41f6361187f1d` |
| `app/Plugins/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Plugins/AiAssistantPlugin/AiAssistantPlugin.php` | 6910 | `426939c28293f01dd0b73c0869b96a99b4442bdf780db32ade20fbf6505f51c4` |
| `app/Plugins/AiAssistantPlugin/AiAssistantPluginServiceProvider.php` | 2849 | `9c7f73999b4c4ea37ce92a9327146c0ff849f6270b57f89d2b7378bbb9d4da5e` |
| `app/Plugins/AiAssistantPlugin/Commands/SummarizeThreadCommand.php` | 307 | `832c4d7e28398c90f498dbb10089a542c12aa105cc775c752727b63c20dfe117` |
| `app/Plugins/AiAssistantPlugin/Commands/SummarizeThreadHandler.php` | 1858 | `c94bdb8fc1af9eb7fd03ab3e03a13b9760e8b3f7427108d28828ff660563316a` |
| `app/Plugins/AiAssistantPlugin/Controllers/AdminAiSettingsController.php` | 2484 | `48b8ed2934f8789f8099dc977b139c6be93213590f15c5b8f38db891e66938f8` |
| `app/Plugins/AiAssistantPlugin/Controllers/AiAssistantController.php` | 755 | `c2fc7fccd4edf330dd70f976977345b164f7983d4207338c437cad2fc1751986` |
| `app/Plugins/AiAssistantPlugin/Entities/AiSummary.php` | 516 | `3546bbb557c12a5d3108850d6ba5a9b645bcdba96b839cac10d7f1d9ee3563d1` |
| `app/Plugins/AiAssistantPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/AiAssistantPlugin/Infrastructure/Http/Routes/web.php` | 1749 | `0e29f063f7a229f80c8270de6ad3278aafa2d4366a36a7522fa36cae986de7f0` |
| `app/Plugins/AiAssistantPlugin/Migrations/CreateAiSummariesTable.php` | 864 | `f1146b80a5025a8d54b75288f965799fa69b3071bf08c9437878cbfbaa880642` |
| `app/Plugins/AiAssistantPlugin/Repositories/AiSummaryRepositoryInterface.php` | 302 | `3ebe02824dbc92e8de9571013d27e09739f3af165ec2552d7d3a852fd2484ec8` |
| `app/Plugins/AiAssistantPlugin/Repositories/DatabaseAiSummaryRepository.php` | 1380 | `762036fa7ae585ee12c097352aa98feb309fcecd56d475e551fc4294b0dd30c6` |
| `app/Plugins/AiAssistantPlugin/Resources/lang/de/plugins.php` | 1308 | `7dc72961fd83a8c7ffef9a17ff1b64897ea6fd110d843986318179198909375e` |
| `app/Plugins/AiAssistantPlugin/Resources/lang/en/plugins.php` | 1224 | `f2b105a291e2cba0c63b688f33153eb5c5238b5e6938c3a77b7b582c32761b5a` |
| `app/Plugins/AiAssistantPlugin/Resources/lang/tr/plugins.php` | 1296 | `e79dcf07e5dfc0339bbc65987459cfa98f0d7a1040b7cbd26bd56cb4a52c4186` |
| `app/Plugins/AiAssistantPlugin/Resources/views/admin/settings.php` | 3136 | `39652966e989df279c4121b463e6977a37ea20a3b79f217731f28ded3bbd0baa` |
| `app/Plugins/AiAssistantPlugin/Services/AbstractHttpAiProvider.php` | 1318 | `701ede0d6a59d63a2884996064271542bb40b35eb305f708a10f6c588b67fe07` |
| `app/Plugins/AiAssistantPlugin/Services/AiProviderInterface.php` | 254 | `6a68feeab978f1177ece950fa083e3a44596b5336dd895b6d0c9dabaa39b41fd` |
| `app/Plugins/AiAssistantPlugin/Services/ClaudeProvider.php` | 1301 | `52a00fef8d3a09d43ee07512258f0ed66e0662ffd8d5484c8e58b0ea4c849036` |
| `app/Plugins/AiAssistantPlugin/Services/OllamaProvider.php` | 1153 | `57a4a134f30b923c0018a8cb1dd30c57acb3696b2a9d34d31c16d2c8226d53d8` |
| `app/Plugins/AiAssistantPlugin/Services/OpenAiProvider.php` | 1286 | `55f5d9bf29b1eea46e375e397f2160095cc15183b11ac6df9976fa1d03c712f8` |
| `app/Plugins/AiAssistantPlugin/Subscribers/AutoTagSubscriber.php` | 1635 | `7fde285843b8434bb0661b2a78e2703b74ad290c415ad3622772bc085d38e1d1` |
| `app/Plugins/AiAssistantPlugin/manifest.php` | 116 | `7b50002f0330ec2077ebcf09689880b39d95c6fe95b0e1dcceba8d66642d87f5` |
| `app/Plugins/AiModeratorPlugin/AiModeratorPlugin.php` | 1312 | `521a0ddc4dd5e2edbb0aa99fa7dccded8e714c34831edb4be3fae1abad21ac4a` |
| `app/Plugins/AiModeratorPlugin/AiModeratorPluginServiceProvider.php` | 2811 | `5fa0952e630bb4961af46106a23c31063acef9874ba25cb75a2c3611c08325db` |
| `app/Plugins/AiModeratorPlugin/Resources/lang/de/plugins.php` | 813 | `b0f2777c5699eb34e93fc41936632273af0314a49ea6d2329fa6b83c410bc8da` |
| `app/Plugins/AiModeratorPlugin/Resources/lang/en/plugins.php` | 730 | `2142c8bffc5099422c67e4bd7af77a49fba3c71562f4e26e60095e0325531886` |
| `app/Plugins/AiModeratorPlugin/Resources/lang/tr/plugins.php` | 785 | `020594fd80d75fa5521dd55165d3c9f97b187e69baab2110b45d13a603d05dd4` |
| `app/Plugins/AiModeratorPlugin/manifest.php` | 116 | `e00eef187b2cb7e01c73e555cc0a7a79b7c92e53cf2c1273ef1ff59874156c02` |
| `app/Plugins/AnalyticsDashboardPlugin/AnalyticsDashboardPlugin.php` | 3010 | `bfca14c288e1b9bdfd6268e22f8ad40519d8fee9e3bcd6cb060dfde35977d6d1` |
| `app/Plugins/AnalyticsDashboardPlugin/AnalyticsDashboardPluginServiceProvider.php` | 2899 | `95729ce965a274edd2df946bc16a5a1948288e08c67bab25d8dccbe4b12358d7` |
| `app/Plugins/AnalyticsDashboardPlugin/Contracts/AnalyticsQueryPortInterface.php` | 187 | `077141c73b96a97ed8940b01795159174f572f3f7a071ad0ee7bbde1a33684cf` |
| `app/Plugins/AnalyticsDashboardPlugin/Contracts/SearchQueryLogRepositoryInterface.php` | 226 | `93ab9f73e357046cd42c1c083b3624c75eee9f37ba7622affdb4c4bc38a84b6e` |
| `app/Plugins/AnalyticsDashboardPlugin/Controllers/AdminAnalyticsController.php` | 2137 | `fbe6e55e88a2fa5b28ae0e2d621cb4858dc47b159ebafa1970dc8bc1cba18967` |
| `app/Plugins/AnalyticsDashboardPlugin/Infrastructure/DatabaseAnalyticsQueryPort.php` | 4789 | `8375686caf0097bd689ec3b29ac0281fce90335ea00c5ba2d5ca13c4db6f772c` |
| `app/Plugins/AnalyticsDashboardPlugin/Infrastructure/DatabaseSearchQueryLogRepository.php` | 1497 | `3afa74e19caac5bf8c542ce658172579cd593993f875f401270af03c1d7acca5` |
| `app/Plugins/AnalyticsDashboardPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/AnalyticsDashboardPlugin/Infrastructure/Http/Routes/web.php` | 1852 | `8bb53691cdbb7826de00769a39b0ece571d00b058842b814b0702867841a6f5f` |
| `app/Plugins/AnalyticsDashboardPlugin/Resources/lang/de/plugins.php` | 243 | `e94c06374009e29ee63c261acfd6d9e6281a9f12b06985cc071993c724414905` |
| `app/Plugins/AnalyticsDashboardPlugin/Resources/lang/en/plugins.php` | 251 | `3a4edeff809654ce609bbcaecf46e7909fb497ee083273f0bf3ded68d9189169` |
| `app/Plugins/AnalyticsDashboardPlugin/Resources/lang/tr/plugins.php` | 264 | `af770b3dd60aaab5fbd264dff541e45aa9a68c4b8bcd2c252a524d7a9455b9b8` |
| `app/Plugins/AnalyticsDashboardPlugin/Resources/views/admin/index.php` | 2680 | `2f954e638c0ce8846243677f139b57df0f0586ce769018a001b86b034228fa20` |
| `app/Plugins/AnalyticsDashboardPlugin/Services/AnalyticsDashboardService.php` | 430 | `7c19de4a150a9ab5fcf66716f303972c1cb258223c94efefafc32fce65b5ab1a` |
| `app/Plugins/AnalyticsDashboardPlugin/Services/SearchQueryRecorder.php` | 589 | `7341b17b5141f99ac2d83b56739ea83fb648a531c46ec8c4728786cc0c46bcba` |
| `app/Plugins/AnalyticsDashboardPlugin/manifest.php` | 130 | `180221c9dfe0f1d798e50093de19235e1b3e907fb4bc3c7fc07ea8a2f24ef0be` |
| `app/Plugins/AnnouncementPlugin/AnnouncementPlugin.php` | 2039 | `0cde106f21de72103dad72dfce190b5dc5180e4e4a8068361cbd75918ed92708` |
| `app/Plugins/AnnouncementPlugin/AnnouncementPluginServiceProvider.php` | 2849 | `866a1f89a87ae2770e11284990c4d073cf08e2e7029471c642cfebfefbd53415` |
| `app/Plugins/AnnouncementPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/AnnouncementPlugin/Infrastructure/Http/Routes/web.php` | 2468 | `781c773001ae0945050b4b7aff35ef9dbd9b8821b037859fbcc5b7da6dedfff7` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/de/admin.php` | 1015 | `511037023c437424b5fec7686ac88ef4d5d9aa0705539aa898ef016365a43559` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/de/plugins.php` | 249 | `91be3d0cde4dd350547bcc3e098b9c643217785b8d1808c83c309b734f8f9f0d` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/en/admin.php` | 1020 | `c3057fad3fad4b329654fa362a1b28f49deec77ae57d79f92c5d66da59e6a6bd` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/en/plugins.php` | 252 | `1f86772e86e7ee10e019270db23de40f41a73d49cb820fd65e07050f48ee8970` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/tr/admin.php` | 1043 | `aebe80533be372033d8a65a083e983d862efb37ef706a0caf1db70b3e33709d0` |
| `app/Plugins/AnnouncementPlugin/Resources/lang/tr/plugins.php` | 259 | `5b9aec8c54f385e6893f9d736b7c50f58b2dcf51400f9c673eb0d51ae2bbdee9` |
| `app/Plugins/AnnouncementPlugin/Resources/views/admin/index.php` | 18634 | `d336d2375905d21942e948e2864f03d9791e728076a438e6231eb28492fb4992` |
| `app/Plugins/AnnouncementPlugin/manifest.php` | 118 | `44df6af6c61df1bf461ac08148650a1754f95e329d9de6d9965e03351f414475` |
| `app/Plugins/AntiSpamPlugin/AntiSpamPlugin.php` | 2742 | `34f127aa2cb23eac1a6a20c5c48d279e2cfbedd554c40269d572a330b183dab0` |
| `app/Plugins/AntiSpamPlugin/AntiSpamPluginServiceProvider.php` | 2818 | `c004114f66272aeab0b158c7ed5b0f1fbe86a582fe4fdbb1c548aca02a3c21d6` |
| `app/Plugins/AntiSpamPlugin/Controllers/AdminAntiSpamController.php` | 5186 | `cfcaf8ca1b1bbae38e5089007e4507067a2d4cd0c11d85336b857e29dccade3a` |
| `app/Plugins/AntiSpamPlugin/Controllers/CaptchaApiController.php` | 1175 | `efee879829b940123a6dbc76d3951e53a91d2dc5f7a87b8caa99cd8aa3e5e33a` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/de/admin.php` | 1159 | `027a4dac798ef9be878c7edc33fed812588d296fe9220cc161eb84fd36795ee7` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/de/plugins.php` | 299 | `0482b249f587877cd0bd09fa2e1d4e30198038acc7767cb65bf60ec9bb77d203` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/en/admin.php` | 1075 | `db715cf75ddb2fbf0350df806fda42d0e1c2c883744064290e1ccbfbab37af82` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/en/plugins.php` | 296 | `3ee41368ccfe9bbfc4ea174ecb8e5bef11920e3db444b280dbb08deac1ed547a` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/tr/admin.php` | 1267 | `ab321040b19e8a4fa855fcff2d2b5ea44be7ca7c88396571d7f2d56849129b28` |
| `app/Plugins/AntiSpamPlugin/Resources/lang/tr/plugins.php` | 319 | `c1d231ab80950a59532227310476672be15b139dddc2ed080e7d4ac856c8ab2c` |
| `app/Plugins/AntiSpamPlugin/Resources/views/admin/index.php` | 942 | `d17f4e6177a1db1a52ef0104f5fb15ff3142aa46a9c12a5044bc7dcc23d6653a` |
| `app/Plugins/AntiSpamPlugin/Services/AbuseFingerprintDetector.php` | 2012 | `f456eeb81dcb3bdcb1d38e5617d11e92b823aa00a09fcddea3fee86984831085` |
| `app/Plugins/AntiSpamPlugin/Services/Gd2CaptchaGenerator.php` | 4263 | `cf1976bb5245e7d7b7145bcdc8c91a73e260be72ede30a91df5e79b83b965f94` |
| `app/Plugins/AntiSpamPlugin/Services/RateLimitGuard.php` | 1332 | `1ed79122f88a229a511ac2d3a96e5b1371f78ee3f2877041d935227c96339d54` |
| `app/Plugins/AntiSpamPlugin/manifest.php` | 110 | `eada68616522da5117a67ab4c51999b56bd318efcd012f8c88dba4d452bac946` |
| `app/Plugins/AttachmentPlugin/AttachmentPlugin.php` | 3216 | `a359408003be25152c0523ab530c52d79277af89611eb2748d9f56814979ea05` |
| `app/Plugins/AttachmentPlugin/AttachmentPluginServiceProvider.php` | 2834 | `e03697708e85fd49271f34b5a3e0cef6479acaa37de0cf1c6fee22c5fa1d1359` |
| `app/Plugins/AttachmentPlugin/Components/AttachmentDisplayComponent.php` | 3741 | `c908f8fa67dd3148fbd116f6377d21d2e76a0fc1cbc02255503fc60fea47597b` |
| `app/Plugins/AttachmentPlugin/Controllers/AdminAttachmentSettingsController.php` | 3068 | `5c3a5f4aaeff5e691c773f1aacf28fba6429e6cbecdd0ee3359fdaf817c62dab` |
| `app/Plugins/AttachmentPlugin/Controllers/AttachmentApiController.php` | 4075 | `fdce1a49502737b279cc7114ab54c7f7ed1e7e14452989b3a4c028d2a2ce84e4` |
| `app/Plugins/AttachmentPlugin/Entities/Attachment.php` | 592 | `e7f996d04025571d4f413d57f600953d319b9e429ac22b95ff0da7521f9d494b` |
| `app/Plugins/AttachmentPlugin/Resources/lang/de/admin.php` | 949 | `11540d300543480a325f5061104922507ec514894775e7416de056c141d1b2d2` |
| `app/Plugins/AttachmentPlugin/Resources/lang/de/plugins.php` | 1260 | `412d834a5196b96c3cde8567485545d9d0c1433a7e262d04f3fe9ca5340d7600` |
| `app/Plugins/AttachmentPlugin/Resources/lang/en/admin.php` | 865 | `72b7af8cef1f3bfe493a96b36014a109fcd3257e89f365ac4cc80afea27911cc` |
| `app/Plugins/AttachmentPlugin/Resources/lang/en/plugins.php` | 1206 | `b801d19e7a3251b88980d6d131b386a38040d03ee417a8ae69dd806899e3468a` |
| `app/Plugins/AttachmentPlugin/Resources/lang/tr/admin.php` | 967 | `0bb8ede4bba976da4b02ce02608cb39423eef185e3aa795145a4a630a0334d4e` |
| `app/Plugins/AttachmentPlugin/Resources/lang/tr/plugins.php` | 1293 | `ae1ae0f8ef1d0c9b7f09f66c15f9957ddf8b2e29a2bff94bac7f7f85a6693bb2` |
| `app/Plugins/AttachmentPlugin/Resources/views/admin/settings.php` | 935 | `a9891431dcd8da1557ce4f874d881a8e18e6d239a7611a1d2e0eb6dcd645aef3` |
| `app/Plugins/AttachmentPlugin/Services/AttachmentService.php` | 7208 | `c4299dc39cbb1ee6532502bde41db3c7ac425601e086b0144ecd6594c7e9bfd2` |
| `app/Plugins/AttachmentPlugin/manifest.php` | 114 | `c799de47e93f37c896c52eab235056189a4270f04a1070945aeba9388e9bd603` |
| `app/Plugins/BadgePlugin/BadgePlugin.php` | 2559 | `d3dfbbd8230195008246037dfe5e34d89d8ba67f58fb55e930d96851c6a1e0ae` |
| `app/Plugins/BadgePlugin/BadgePluginServiceProvider.php` | 2841 | `be08250a392f34f2520dab497275121d87e94a062cf29e9bede3ab67d4ed7286` |
| `app/Plugins/BadgePlugin/Infrastructure/Http/Routes/api.php` | 1271 | `4e64229fed7c638995933f0ed27eb952d6e261f33453b70dff6e376ee00d3ed0` |
| `app/Plugins/BadgePlugin/Infrastructure/Http/Routes/web.php` | 590 | `7aa0d4cab3f7c6e99539ca91781ca97b488729f02aafe0fcfb56635645866977` |
| `app/Plugins/BadgePlugin/Resources/lang/de/admin.php` | 637 | `bcd53d4a00d46cb11b13d19c9badd47ca5853620f310176fd273fc67c390c8ec` |
| `app/Plugins/BadgePlugin/Resources/lang/de/plugins.php` | 257 | `a9ee483b9efba2600aefa46acdb8f5fc3ac7457da3253bce547c9e6932a995d7` |
| `app/Plugins/BadgePlugin/Resources/lang/en/admin.php` | 598 | `d03ea772b69066acad37b030a24190aa1d99292b58d5e1cdcc1b15209a10236a` |
| `app/Plugins/BadgePlugin/Resources/lang/en/plugins.php` | 243 | `2f24fac3819ac87c3c5cff8ae3efa3b678fd0335168503604bf2eb63669ea43d` |
| `app/Plugins/BadgePlugin/Resources/lang/tr/admin.php` | 612 | `ed5ffff13daf36aa11b35bcb3f45938a42d632de169707580e45c2b906a6d5e6` |
| `app/Plugins/BadgePlugin/Resources/lang/tr/plugins.php` | 254 | `3c8ddb9c42e9c9a0b9520dde628181392ff938469f0bc304040d540e86950148` |
| `app/Plugins/BadgePlugin/Resources/views/admin/badges/add.php` | 1649 | `2641ea984fdaf99692e3c75588997acdd8d6b16dff9df87902e91f30e4ec309e` |
| `app/Plugins/BadgePlugin/Resources/views/admin/badges/edit.php` | 1858 | `2f74316973ea0a85e422dda62f810db8d66606f690cb4076af02361c00391d90` |
| `app/Plugins/BadgePlugin/Resources/views/admin/badges/index.php` | 867 | `b64cfa66f6d7a112cd84e6a64afdff3e17112f4fb0c8d428c1dd40994f6280bf` |
| `app/Plugins/BadgePlugin/Resources/views/components/badge_list.php` | 769 | `445d8cee1bc8b4933596c6c1834779eb5bcae34e3beebf7f4f67087b3bea7df8` |
| `app/Plugins/BadgePlugin/manifest.php` | 104 | `154bc8aabd3dcf2dc0dff4768e52f94fc86c70c9966506a0ded6237e529ec8b2` |
| `app/Plugins/ConfigurablePluginInterface.php` | 151 | `1dc0e54011601aae27c36e2a11e7f889b92a2233d3c02161c554b2c532dd25ef` |
| `app/Plugins/DirectMessagePlugin/DirectMessagePlugin.php` | 2847 | `349769baf07fc2033f1bea7043bd3dfa505e8da504935d57a2637c65a987b52f` |
| `app/Plugins/DirectMessagePlugin/DirectMessagePluginServiceProvider.php` | 2827 | `0276aa08ae0a4006f6d340d8d0682cce6d7b332e2231950aa860c4eb662fbda4` |
| `app/Plugins/DirectMessagePlugin/Infrastructure/Http/Routes/api.php` | 2717 | `8306dd9fb3baec648769b8b85af2c878047e2ec87676295942c067e675dcced3` |
| `app/Plugins/DirectMessagePlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/DirectMessagePlugin/Resources/lang/de/plugins.php` | 672 | `13381c581552f21a00d55caa343410d602a9fea4a2d14c929c2ea869b136dd98` |
| `app/Plugins/DirectMessagePlugin/Resources/lang/en/plugins.php` | 641 | `13d4f2b45d8e21ec004ccdda2cbe6c512afccc30dbbec8a405c4db631f31ca96` |
| `app/Plugins/DirectMessagePlugin/Resources/lang/tr/plugins.php` | 659 | `bc19309c99b542227240ce85c1dda5ed13e240d79bd555fd02ac089ee2489b6b` |
| `app/Plugins/DirectMessagePlugin/Resources/views/components/chat_popover.php` | 2222 | `7d50e789a72f0d9c9ee218a463464e7b8793117e0e8acf58946c1ddcce708012` |
| `app/Plugins/DirectMessagePlugin/manifest.php` | 120 | `c83172d5e42eb007d0cda20d1952351324c80a93777b3527be57374a199ebb21` |
| `app/Plugins/DiscordTelegramNotifierPlugin/DiscordTelegramNotifierPlugin.php` | 2445 | `70fa750afe08ddf43bdf2988eb6cc3253b401d7f0463df04eaab0fb2cf4ad671` |
| `app/Plugins/DiscordTelegramNotifierPlugin/DiscordTelegramNotifierPluginServiceProvider.php` | 2875 | `d8d7b12ea09bde68a87f996ab3fe004a51ba59519488e598adebd881b1598d6a` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Infrastructure/Http/Routes/web.php` | 1895 | `c0834fb6844e43a584ede72a3adb46366eed0c433139c8be0146b6a1acc08d10` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/de/plugins.php` | 1373 | `ec1c3d5c08f1cf0d0a96b3c02fb3c9ea4c3f2a3ba6bd8a904f0ef5b871402bf3` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/en/plugins.php` | 1282 | `d1bf75e856dffafc8b22477269e129ba37b895455d07a0b4ad716b64913ce6b4` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Resources/lang/tr/plugins.php` | 1344 | `254d7041d5ffd03b55d3ebab152b294cfde30efc86571ded7549dd32768623da` |
| `app/Plugins/DiscordTelegramNotifierPlugin/Resources/views/admin/index.php` | 8829 | `88a07dbfd82e1c30b8fa04520854be920df9a8b91ff9a0fa0fd4e78ae66f041d` |
| `app/Plugins/DiscordTelegramNotifierPlugin/manifest.php` | 140 | `902a3a177dbad97a7acf99a06a9d2262e6a6e77fefd74760486c8608fd101ee5` |
| `app/Plugins/ForumOverviewPlugin/Components/ForumOverviewComponent.php` | 3165 | `61f65bbb965f36d44998d71fe70dd7e59210493bceba10fbab36bd7d488819d7` |
| `app/Plugins/ForumOverviewPlugin/Controllers/AdminForumOverviewController.php` | 3956 | `7cfcc8bc2d0a32bc216f353b3e47b224cb76093a9d0620ef6c45009921b937f2` |
| `app/Plugins/ForumOverviewPlugin/Controllers/ForumOverviewPublicController.php` | 2120 | `4bb69bade1a2d26395f7366c751d5da8cc58aafecdfaa40724c8770a80813545` |
| `app/Plugins/ForumOverviewPlugin/DTO/OverviewQuery.php` | 678 | `1e6b55bc619c255fbf17a3895cac8a9c51b9b10d097fad2769c24d3374156038` |
| `app/Plugins/ForumOverviewPlugin/DTO/OverviewSettings.php` | 14576 | `83f9f99f8608acbc379ea74c1e3d0658c0d996828c33c50f425e1f71e6ab5e94` |
| `app/Plugins/ForumOverviewPlugin/DTO/OverviewSnapshot.php` | 721 | `52774e42cddd674288844516e4231464db2a37456a9fc742bf42c1354fc14ae4` |
| `app/Plugins/ForumOverviewPlugin/Enums/OverviewBlock.php` | 1743 | `784972fe1779e0d198c7ac2205406e1e9d5835812c38e0f2f4b133628c03b4e5` |
| `app/Plugins/ForumOverviewPlugin/Enums/OverviewColumnRatio.php` | 1025 | `c4f42d264df2f611aa332a6e6ee62b1e2b6239c5cef37ab87d5760dcd8769f9a` |
| `app/Plugins/ForumOverviewPlugin/Enums/OverviewDensity.php` | 184 | `683376c1904274b596191f27f97b14aa48a969510e25f0817256732c78fd6a7c` |
| `app/Plugins/ForumOverviewPlugin/Enums/OverviewLayoutMode.php` | 173 | `1b0fadc59ef84c8409202b4fcdb533c227d3f535bb71c8d245cdf660905c82ca` |
| `app/Plugins/ForumOverviewPlugin/ForumOverviewPlugin.php` | 7751 | `4879883a63c0788c6daed2f94538d6b11235fe70a5081219768f2ec8fa14ffe6` |
| `app/Plugins/ForumOverviewPlugin/ForumOverviewPluginServiceProvider.php` | 2355 | `bf00d0f5510b3e09db1ab7f8dfcfc58eacede430de029ada0dbf89ddce33e9e5` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Http/Routes/web.php` | 2406 | `83727049d3ac52a55676f4683b058de8c54a8670a749c44ed8491199fb8bfdab` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Persistence/DatabaseOverviewQueryPort.php` | 24033 | `babe05c2f87fb531c641e21e8d6b4c2f7ef0942250a404631034a5a8aab72f0e` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Persistence/DatabaseOverviewSettingsRepository.php` | 3920 | `84697083ca7119c62c980ae6ca8a5659c4c21cfb29eccf42ceb9bf3606575a0c` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Services/DefaultOverviewAvatarProvider.php` | 3278 | `4d24a46486203d4eaa7f8474e51a7ca2d7c03d64af641f29e86bd4ff1e79f888` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Services/OverviewCacheSubscriber.php` | 2291 | `e929816c733ec9d044223dbf71a0c60c7f1b554bd3fe2287fbbf31c66479d30f` |
| `app/Plugins/ForumOverviewPlugin/Infrastructure/Services/OverviewDataService.php` | 5357 | `4a707bfa950d6ec0390874d6094dadbe80a988edbf6aec0e9f3755c0eea9493c` |
| `app/Plugins/ForumOverviewPlugin/Migrations/CreateForumOverviewSettingsTable.php` | 1778 | `89da27706382ea62c046d1be99c7432b7b96762966d44bcde13c95b9ad610d46` |
| `app/Plugins/ForumOverviewPlugin/Ports/OverviewAvatarProviderInterface.php` | 321 | `4633888b957335f2714eaa20eb193e526bc9d826ad4eae4b6806bca332e77813` |
| `app/Plugins/ForumOverviewPlugin/Ports/OverviewQueryPortInterface.php` | 305 | `74c1b2257d09446084c5ae79e4709249c1180db9a9bb07239653c4fd016b997a` |
| `app/Plugins/ForumOverviewPlugin/Ports/OverviewSettingsRepositoryInterface.php` | 387 | `255e6f4b33ab250dbca79628fa4d027665ceae5af05164ea18c438a6abe418c9` |
| `app/Plugins/ForumOverviewPlugin/Resources/lang/de/plugins.php` | 6212 | `9d7436b4afc81d77b1ae6fda437d77695d4e0dae198be6ecf5ed65c2d247889d` |
| `app/Plugins/ForumOverviewPlugin/Resources/lang/en/plugins.php` | 5725 | `f996519601946ac168c60efbbbed36614f4e78e804d82396226f8bafe8927fe2` |
| `app/Plugins/ForumOverviewPlugin/Resources/lang/tr/plugins.php` | 6119 | `4cfd7f93d2cdcf3ce1dac49923658b7868fea6e268e828f6c2bd35c56e31faaa` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/admin/settings.php` | 29682 | `7c9cc6d716cd23fb28361b76c817f354d8760be7a8fe8344e2b9d9f473daf1d8` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/block_header.php` | 926 | `3d74b3bd9647b0070899fe70be402ee131bba04fc6f6d036108a88edbdac45ad` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/empty_state.php` | 1138 | `4b702b70b0bdf61c0b1edde0ff8a00b799dbde8a4a39999420b2a85f1c76e16c` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/member_row.php` | 3159 | `50fbdd6fcde095a65f77dc1418f6b14d146873ba092399547c15fb81a1a10c7a` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/reply_row.php` | 3433 | `7e525d740e16a80c1823087dcabe4522bdf30f23e79c376ae3ed18d850ad4a20` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/topic_row.php` | 4207 | `1276db7bfb5f477031306b8c73739f1164a0699c1b6b420f63aeb7797b5080b9` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/partials/totals.php` | 5075 | `77fe79c07bcdc89cf346d3c2f06628391999ef0c142480e655f705f9fbac8036` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/public/columns.php` | 3067 | `e1cc0d9fddd4295754915f656fb00241acc090cbfd903cce9a308907bdf55180` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/public/shell.php` | 3158 | `5ab206926d0eda36e95c220d98b8560dba8b640370f4126dee0847b11ad87710` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/public/tab_content.php` | 3560 | `aa6431182ff2526c8e150b42a7ac5320e773b168f2ed1c86235368dd8e58653e` |
| `app/Plugins/ForumOverviewPlugin/Resources/views/public/tabs.php` | 3402 | `0b0ded85cb43bc914a0ea2882f0353b09a2cbd4dc3d52703a044007d586d787a` |
| `app/Plugins/ForumOverviewPlugin/manifest.php` | 120 | `14f5b69d69fa28524b669b4ef6aa58fd83374240c598452c44ca120d0a4c5d95` |
| `app/Plugins/HoneypotAuthPlugin/Controllers/FakeAdminLoginController.php` | 4004 | `0ef5c40a763a43f288056eebe04584b8623075431361349d7ee73a068c031e8e` |
| `app/Plugins/HoneypotAuthPlugin/Entities/HoneypotLoginAttempt.php` | 803 | `ba2ae3d84ccd6f6d6b35b6c8498c8210cbde3a0cc5c5cf54a86e8e3e52b6d6e8` |
| `app/Plugins/HoneypotAuthPlugin/HoneypotAuthPlugin.php` | 2319 | `85919a0ab85ae8c3f6b6e173fd23fe96f6edcf099fb16fcf610c40fde030634d` |
| `app/Plugins/HoneypotAuthPlugin/HoneypotAuthPluginServiceProvider.php` | 2851 | `ba006cd630c9e31448aab70ddf9046e7949b1ec3235f16a1344ee2d3ddb2a234` |
| `app/Plugins/HoneypotAuthPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/HoneypotAuthPlugin/Infrastructure/Http/Routes/web.php` | 604 | `7c28bd6e3e91bcb6b1c1ac868ab6646a184f6b6fce705ff7fc19c825c8080e2f` |
| `app/Plugins/HoneypotAuthPlugin/Migrations/CreateHoneypotLoginsTable.php` | 1578 | `7edef58e71d8a002c86e440d057e9187d1dc500ff2a109dcd558a9e3fad50bad` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/de/admin.php` | 575 | `bf37878d44701f1f4804bbf54fad0828a7e48b8f16be66b1d40b7f81b37456a6` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/de/plugins.php` | 177 | `1d20b0f26b15a13167fc23600ccbc165ddb41bb0479fe370e9aeed5ff7445fd7` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/en/admin.php` | 575 | `1026504745de50c88e0b5fc884325fa791bfa70761c0369f26257a4eaad1ca7f` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/en/plugins.php` | 170 | `4048a1e9fc368f8fdf066a2d1bcabe6b0386bc5b4d7c6bc2d5ddd3fa44d7fc52` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/tr/admin.php` | 601 | `b288e1cfbe17c812182c0d3577e1874637782276af0805a67bd59ef96cb87eaf` |
| `app/Plugins/HoneypotAuthPlugin/Resources/lang/tr/plugins.php` | 188 | `acd0ea948b1a99093a0dbfd5c06cbe9c1644f5ee9c6348adbb26c780650939f5` |
| `app/Plugins/HoneypotAuthPlugin/Resources/views/admin/index.php` | 1296 | `e59c14a01dfa636f906dde9efe63719fea15f6e77318a60f9164bc0c505115c8` |
| `app/Plugins/HoneypotAuthPlugin/Resources/views/admin/login/honeypot.php` | 2159 | `390e94c272c6999bf7cb3de44b70d29962c119788be9daabd22bf519e7f3f632` |
| `app/Plugins/HoneypotAuthPlugin/manifest.php` | 118 | `a5ae7562c979204d72bb76b437b9d8c830a895b05adea13be02cdd960f9cb93c` |
| `app/Plugins/LiveInteractionsPlugin/Controllers/LiveInteractionsController.php` | 2567 | `1a2b4d32ca4f3134a737a10f42d4d2c02a59f776f319bcb71eed30cd5d5ccdda` |
| `app/Plugins/LiveInteractionsPlugin/Infrastructure/Http/Routes/api.php` | 2797 | `37538796499c2f07e4db6b6da3f7679ddbc2e397b3f8c561db88de05a8ea0022` |
| `app/Plugins/LiveInteractionsPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/LiveInteractionsPlugin/LiveInteractionsPlugin.php` | 2789 | `994d67b3836b91c7110cbc7daffac7f24b405cc17043d940549001fdd2c101ba` |
| `app/Plugins/LiveInteractionsPlugin/LiveInteractionsPluginServiceProvider.php` | 2851 | `7ed4cee56ce09c0adf3690d82f77a395c4ee0f475f0ba5784f9dfb10ac1322c1` |
| `app/Plugins/LiveInteractionsPlugin/Resources/lang/de/plugins.php` | 355 | `da1236b47c742d0e169f51e4d7ff2ec343285a488942692c27cb168b68544c87` |
| `app/Plugins/LiveInteractionsPlugin/Resources/lang/en/plugins.php` | 347 | `3159087111709c81a6f10f69fb00effe750aad69201618be35e4a068a86096b7` |
| `app/Plugins/LiveInteractionsPlugin/Resources/lang/tr/plugins.php` | 361 | `eb5b20a7752cd6fc594c7ceb1d1f7b74020dce5903a71d8dc2e502090272e400` |
| `app/Plugins/LiveInteractionsPlugin/manifest.php` | 126 | `a23afb444357238091a831857485f031c259dd2269eb1f0efbc10628077405cc` |
| `app/Plugins/MailTesterPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/MailTesterPlugin/Infrastructure/Http/Routes/web.php` | 1195 | `c02fa95f6ebf730afecc85b99d2cbdb2f8f55e8dbf11ebfe1ae31a397d5a01c3` |
| `app/Plugins/MailTesterPlugin/MailTesterPlugin.php` | 1136 | `c1cb3dfd1353acf1616c27733fc1acda355414ed9dc157ec759417e56531e743` |
| `app/Plugins/MailTesterPlugin/MailTesterPluginServiceProvider.php` | 2835 | `3331aa9f372fe44d5589ce914f703c5f7b65996d7d909865849e9433e0266f43` |
| `app/Plugins/MailTesterPlugin/Resources/lang/de/admin.php` | 767 | `2e88bb30951107e86098da4a2696c1d1d5a0176b29de3314ed91582a7186382c` |
| `app/Plugins/MailTesterPlugin/Resources/lang/de/plugins.php` | 255 | `7c013ef0338bb7451c937f0e3c11795d75b808853be05db8ea25cdcb97b86b01` |
| `app/Plugins/MailTesterPlugin/Resources/lang/en/admin.php` | 712 | `267d380f01920a306dcadf84b2c3d7efcd819d3ece6bf24f533bf92516248634` |
| `app/Plugins/MailTesterPlugin/Resources/lang/en/plugins.php` | 257 | `0319fc85405cdbc17094f4dca1b025cb4771daf60e07fbc8c7879dd604ad8fee` |
| `app/Plugins/MailTesterPlugin/Resources/lang/tr/admin.php` | 797 | `4c99094ba27b6b22be1bde4dbd438c03a184f64b499d2d40f6732ffd99526452` |
| `app/Plugins/MailTesterPlugin/Resources/lang/tr/plugins.php` | 277 | `dcd1fc091114ebf3af5f5763c67fda7e5fd16a60c7af23f5d79ffd631c2d353a` |
| `app/Plugins/MailTesterPlugin/Resources/views/admin/index.php` | 5504 | `d4365a65d7fbc35919a8586df9c12baf952cfb10b0920f462219e0a1dfbf60da` |
| `app/Plugins/MailTesterPlugin/manifest.php` | 114 | `3a928b55887c9067040eb93c64609e5683da4b76073661c7510b7fc64759e1a7` |
| `app/Plugins/MentionPlugin/MentionPlugin.php` | 1995 | `8a098ec28c9a0e10eaf63ef42b1d0da03521b3ddcfca850bd6eb2f92e0055aa3` |
| `app/Plugins/MentionPlugin/MentionPluginServiceProvider.php` | 2773 | `7b019155a89ed03faec4d0af1c913b799f01ef83fbec9c307af8bbfb2200a510` |
| `app/Plugins/MentionPlugin/Resources/lang/de/plugins.php` | 364 | `ac0365d895fdefd5c29d95b87f21c1fd414796a3cf3409ca49f6fb58871cce46` |
| `app/Plugins/MentionPlugin/Resources/lang/en/plugins.php` | 325 | `abad6d17508b13b27f619b862d2feff1411c35636405d7cb7985affc60141762` |
| `app/Plugins/MentionPlugin/Resources/lang/tr/plugins.php` | 375 | `042d3af4a35b64c513f526325f4930f20265fed30d70a1ebf241a9bad6f754b8` |
| `app/Plugins/MentionPlugin/Services/MentionNotificationService.php` | 3568 | `55c664716bbf69bc2a5de45cd1252ecc95ab2df4ad5afaa495a80d705e16058d` |
| `app/Plugins/MentionPlugin/manifest.php` | 108 | `54c04cfbbd6aea0d0e8928faea2ea69ec93c22cf50570e721349b43ce8f8526f` |
| `app/Plugins/MyAnimeListPlugin/Components/MyAnimeListProfileSidebarComponent.php` | 4579 | `2dff375f5431cfac9a652266d496d14efc8067a5c2d8111b568a257d756c8586` |
| `app/Plugins/MyAnimeListPlugin/Components/MyAnimeListProfileTabComponent.php` | 3188 | `86fd37888f3f05e969e46a5a71e8205d9ddcd1fdad8b7dd8c6b6e5dcccdab9d3` |
| `app/Plugins/MyAnimeListPlugin/Controllers/AdminMalController.php` | 3469 | `89c1b8adf1521775437c66acf68c13a038e05a31bca18da991ddcc101f5692ee` |
| `app/Plugins/MyAnimeListPlugin/Controllers/MalApiController.php` | 2505 | `c498e1b39090954008baaaff084cc6a13ac289b50b5f742bd904f7803b8c2eed` |
| `app/Plugins/MyAnimeListPlugin/Entities/MalProfile.php` | 597 | `7d16bf71d26004caca79cc275a8c0d42a5de881f7bfb1ceb22b36f9ab5e053e6` |
| `app/Plugins/MyAnimeListPlugin/MyAnimeListPlugin.php` | 2731 | `b4490d25b0d3901def9151b747b3f171aead0dbbf41feaefa3c4d97b6a32cd9e` |
| `app/Plugins/MyAnimeListPlugin/MyAnimeListPluginServiceProvider.php` | 2843 | `d642a3b7c62773c46d55b4d5767f0c56cb65df2d1ab296e2edfeafeb67874606` |
| `app/Plugins/MyAnimeListPlugin/Repositories/MalProfileRepositoryInterface.php` | 298 | `8800987115f2e2272a2492cf28fbb9c5976e08ef8a862c21a6ea191a7b0fdd87` |
| `app/Plugins/MyAnimeListPlugin/Resources/lang/de/plugins.php` | 1479 | `cd55b463958c46089bb0817cdff3c5c710afd8b902a52df93193ff5f090495d3` |
| `app/Plugins/MyAnimeListPlugin/Resources/lang/en/plugins.php` | 1387 | `ab398f56240def5198a9bbc41e7d5832da143d556baf33a2f49eb15eab4e11a5` |
| `app/Plugins/MyAnimeListPlugin/Resources/lang/tr/plugins.php` | 1564 | `28aff2a69624960dbbd8fde39ae79d602f5e7bd2e90b73ff8b6e3ff791bf71a8` |
| `app/Plugins/MyAnimeListPlugin/Resources/views/admin/index.php` | 918 | `7d3ef4980e999e5091323402ec772ff5fdef9b0477318505b8e6962fa24d69fb` |
| `app/Plugins/MyAnimeListPlugin/Services/MalApiClient.php` | 4109 | `355fd96de81afffd9b20015cc880d366ad94e5a76ad256032da9551507cdf426` |
| `app/Plugins/MyAnimeListPlugin/manifest.php` | 116 | `62defb912b1bda0e47d622f09a10aa237cb6afb093e4ee70cc377d36cde777fc` |
| `app/Plugins/NewsletterPlugin/Controllers/AdminNewsletterController.php` | 6544 | `e376a51aee4098b99c936f326bc32c5e7847553dd44ba7f5c8a0c5592de91f0d` |
| `app/Plugins/NewsletterPlugin/Controllers/NewsletterWebController.php` | 1576 | `fa68a3580742fde288a4f53c2427d1a72028a8df98e311b3be81ded42bb8adda` |
| `app/Plugins/NewsletterPlugin/Entities/NewsletterCampaign.php` | 533 | `a98b5e8c18e5114ba5a1546b910f350a2606c9edf2d49ebd4992e4e3c78458b8` |
| `app/Plugins/NewsletterPlugin/Entities/NewsletterSubscriber.php` | 454 | `42a43e059d847375be19ec5c27081735057904ae39dcd13e3204c1905e68aabe` |
| `app/Plugins/NewsletterPlugin/NewsletterPlugin.php` | 2444 | `0b94c2d2c894ab0ba4f797a055b30405513d1864e0ae300e132e6c345dcfa13c` |
| `app/Plugins/NewsletterPlugin/NewsletterPluginServiceProvider.php` | 2830 | `7de1f0202b7746760d12d4db464e47fc71d6157cbdc3435fe5aae95b6a6c72b2` |
| `app/Plugins/NewsletterPlugin/Resources/lang/de/plugins.php` | 1761 | `de8bf4a08325b0ae4342c508a933aa13a8566d4ade92eeb6f47b341c93b92ad7` |
| `app/Plugins/NewsletterPlugin/Resources/lang/en/plugins.php` | 1723 | `6331b7bb70f837173708533577650e72b48b9c54d2152c4069b5b85b055c5a30` |
| `app/Plugins/NewsletterPlugin/Resources/lang/tr/plugins.php` | 1771 | `82dd3632e0ccb5cf8dff01526521cad5c6e0caa0a03fb66fa85ce8f49ad5cdfe` |
| `app/Plugins/NewsletterPlugin/Resources/views/admin/index.php` | 2219 | `a9a7682293838545333d228e0b2b3053ce8e44e1936aae5a14a0cb2a9add1ce6` |
| `app/Plugins/NewsletterPlugin/Services/NewsletterDispatcher.php` | 3845 | `348d2451b2f850e2adb2196b761f472d8ed25900260cc1465566a7c728aafc17` |
| `app/Plugins/NewsletterPlugin/manifest.php` | 114 | `66b66cc5518d5d51cb5ff240ae83e215f323c5a80f7061a25af5868679ad5edf` |
| `app/Plugins/OAuthPlugins/Controllers/AdminOAuthSettingsController.php` | 3695 | `ef5a241b85d7e12d53f1abed57f6399b96ee756e53be511d7c0e65f2934c5fed` |
| `app/Plugins/OAuthPlugins/DiscordAuthPlugin.php` | 1978 | `8b43a214d5f7009d04ce1c63883bc449ea20fa4298da436afb9b3be0db2332e5` |
| `app/Plugins/OAuthPlugins/FacebookAuthPlugin.php` | 1986 | `49d8ff4260294209bb97c626f4920f4018361fc8098805efae95874f13553ede` |
| `app/Plugins/OAuthPlugins/GithubAuthPlugin.php` | 1970 | `b4843d820c0349057454adb32088ecaf11c9ed57259042c5f3b5474272526197` |
| `app/Plugins/OAuthPlugins/GoogleAuthPlugin.php` | 1970 | `974396e2f5be53507addc339bff857ca3d732cb3bc2406ea58673dbe6e49af09` |
| `app/Plugins/OAuthPlugins/OAuthPluginsServiceProvider.php` | 2832 | `ec4d1dfb2d2af27a7b425575f6f37087c7d592b0eb7c41bbbd15e3152042711e` |
| `app/Plugins/OAuthPlugins/Resources/lang/de/plugins.php` | 1194 | `5dbb87d9ad32a9edadfdd8ee43e80f64e734564612306d5a0347166d34fe8b3a` |
| `app/Plugins/OAuthPlugins/Resources/lang/en/plugins.php` | 1139 | `4fb2e5e6f9f4a41c13a3de77036816dfee36d452708fb2a07f2e270c6b624e17` |
| `app/Plugins/OAuthPlugins/Resources/lang/tr/plugins.php` | 1298 | `a670e8cae36ca2663ae7f21224dd515a7bc84a1ffc9917be53582e1f38382abe` |
| `app/Plugins/OAuthPlugins/Resources/views/admin/settings.php` | 968 | `bc6bea3fd59b4addc5978e66342d59f432cf85db7c734bc7b78aa98cb26d9d7c` |
| `app/Plugins/OAuthPlugins/manifest.php` | 106 | `ca1d6073f0dea2283f1cdcd20cc2ad99e767741a68f8342edffd2310fe196e50` |
| `app/Plugins/PageBuilderPlugin/Controllers/AdminCustomPageController.php` | 12084 | `5355a7e80682fc49b1424b6460fc1f50f1ed6549ea10c5e4f181fb09bbe0f079` |
| `app/Plugins/PageBuilderPlugin/Controllers/CustomPageWebController.php` | 1803 | `c081b59634f018088f05b17908904a906a49bee1cff356a0407027a77ea9ba79` |
| `app/Plugins/PageBuilderPlugin/Entities/CustomPage.php` | 656 | `4636df2041ea899d37f818321b93d40efd3e53cde6a0712705631b484613fdef` |
| `app/Plugins/PageBuilderPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/PageBuilderPlugin/Infrastructure/Http/Routes/web.php` | 4831 | `e2a8c6cae5359af5f01d6f56cb8179fd657133f31978a81b83cd276c7877f465` |
| `app/Plugins/PageBuilderPlugin/PageBuilderPlugin.php` | 2809 | `eeca8acd29cd9f3cdac19ebd0e047930487883c5ad9ee200d79f69903ca2cb60` |
| `app/Plugins/PageBuilderPlugin/PageBuilderPluginServiceProvider.php` | 2934 | `ee2e96324f4c88d784d38b2c8d1ff8b0098088400911e952859d0f0aa19d84b3` |
| `app/Plugins/PageBuilderPlugin/Repositories/CustomPageRepositoryInterface.php` | 298 | `dee1a2997fe742082929d37bd93724e39df9e4c61f040c2465342dcf6f6d547a` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/de/admin.php` | 320 | `60b3189b69c79db6d2b40dca8345210f034403c56eed47c92c60c2771df641ed` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/de/plugins.php` | 999 | `e89cfc219b0638554993c69f56606af2481aab099d7b89139322a1978ad81fdc` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/en/admin.php` | 296 | `1f7af03d6d6af0f93a38725ed238ece2d43a477f2fe66664ccd298b5e7df41e6` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/en/plugins.php` | 916 | `49a0263c541db229aec40be20b1ccc6173e0bef4258ccd677c4285dce1b9c94a` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/tr/admin.php` | 332 | `595ae93811b91b47287d8634aa579057fa08fd92772f29c3abb28f58d09e9215` |
| `app/Plugins/PageBuilderPlugin/Resources/lang/tr/plugins.php` | 1031 | `865fe169c56cc7ece4f03748d6a6d20bf6328d5bfe0d6b446896eeacd6103ef8` |
| `app/Plugins/PageBuilderPlugin/Resources/views/admin/custom_pages/add.php` | 1127 | `57d2fbaa6b32310f2f35d2a13a97915815411f5fd40a0fdeae2dd8662fcb386c` |
| `app/Plugins/PageBuilderPlugin/Resources/views/admin/custom_pages/edit.php` | 1158 | `b953f51edb5d2d699424eaba68a2105d4762b08bd88c45e54b7887cf2d580046` |
| `app/Plugins/PageBuilderPlugin/Resources/views/admin/custom_pages/index.php` | 1134 | `3555e6bc36e220860be1cbb977a4fe46fd99e96e504da0cbd42ca9216b2ca438` |
| `app/Plugins/PageBuilderPlugin/Resources/views/pages/show.php` | 126 | `043501be900d9a1f29e24d7c519902f7caa5c949aebc663c0138256f7d6e352d` |
| `app/Plugins/PageBuilderPlugin/Services/CustomPageRenderer.php` | 3304 | `024494c818dd497bddf2a7f0bb051567a23cd426fac47d781490fa142625f6a8` |
| `app/Plugins/PageBuilderPlugin/manifest.php` | 116 | `ef9d243612a6f823ae4eb8c635a694c8bd419f9217da2ac832626a57eb065f71` |
| `app/Plugins/PluginInterface.php` | 308 | `63a6f1715b76cebc2615eb0df7114edeb2d81c7cb68174e59124addb3d349cd3` |
| `app/Plugins/PluginManager.php` | 18822 | `77b5f82b1418adec9a3c50a554acea3bf62647069c33e5adaf1dfca163d5c8b2` |
| `app/Plugins/PollPlugin/Infrastructure/Http/Routes/api.php` | 1886 | `d1525b2dd0c3f1f8ba1ed115097c2680d485a804823c1fbfd7e175d9ca97e906` |
| `app/Plugins/PollPlugin/Infrastructure/Http/Routes/web.php` | 3377 | `596c53c27340fe2a2bc88fb08c5fddd3adaeb00544466a3ebc5c1c0af505c53d` |
| `app/Plugins/PollPlugin/PollPlugin.php` | 4451 | `f8a547248053572a917d239ecd68ad0dc4d9c6670e543ddb53e63f991e0a5be0` |
| `app/Plugins/PollPlugin/PollPluginServiceProvider.php` | 2830 | `9f3c1e484970929db6ff6a68bf8da2b15226b26dfc723b21c5389b6c47632a65` |
| `app/Plugins/PollPlugin/Resources/lang/de/admin.php` | 771 | `cbc1551a3e88b719b705b4293cfb22748b3ac98f9e1dc7a1bb8bfbffc1b7d303` |
| `app/Plugins/PollPlugin/Resources/lang/de/plugins.php` | 916 | `2f74b139a3b7d75e7827fa03c54facd0d7f8b3f9422758096329ffe0443b114c` |
| `app/Plugins/PollPlugin/Resources/lang/de/polls.php` | 521 | `19db8bc9e768630aed874a33048557d6c59146ee82981dad0e8a721019a699a8` |
| `app/Plugins/PollPlugin/Resources/lang/en/admin.php` | 713 | `36e221ee91b57ee24c39fe4c1f79c463916cf53b1db6f8fa2621e9846257d8f7` |
| `app/Plugins/PollPlugin/Resources/lang/en/plugins.php` | 883 | `d7e538377f68645e3fdc8c92df7efc9f1dc26f57a3352fa9d6e5371dba061fe6` |
| `app/Plugins/PollPlugin/Resources/lang/en/polls.php` | 434 | `3445efe5dedaabd8aaee3bc42ff48308b4eade00049369b4d739eaee9491195e` |
| `app/Plugins/PollPlugin/Resources/lang/tr/admin.php` | 754 | `8efa77b47644225f5a48d86ba7bd6d3e7484d6fa0ffe63bdbc19d0546d86a259` |
| `app/Plugins/PollPlugin/Resources/lang/tr/plugins.php` | 927 | `f0ee965b2295533ac56d9823b8910c7014acb7b959688d724b12576f53508bc2` |
| `app/Plugins/PollPlugin/Resources/lang/tr/polls.php` | 489 | `88f66bcb5e3972e3e10989ce65724118bfbeca96d195a1e1d92973875861991b` |
| `app/Plugins/PollPlugin/Resources/views/admin/polls/add.php` | 2012 | `bcc8f5b731ed81f8bafbd820d151ed3f859f73da36669b490fefbb9b6df1ce31` |
| `app/Plugins/PollPlugin/Resources/views/admin/polls/edit.php` | 1849 | `dabeed40d883edc35c00262713caac9c9af34ca1ad37948ffe5c1a77960bcf48` |
| `app/Plugins/PollPlugin/Resources/views/admin/polls/index.php` | 993 | `b47aae197bd7a5c5dd87064d3069f52d6ffbd8db93c55966c29e758e19ac7c57` |
| `app/Plugins/PollPlugin/manifest.php` | 102 | `0edf07d50634cd9899547a180b3b6f5c1cd15f2b32c6d2a8b3c3d3de3c312f54` |
| `app/Plugins/ProfileDecorationPlugin/Components/AvatarFrameComponent.php` | 2603 | `6f13800afffa63d8693f1bd30607f2c2bf1f4d285a5f0482ac7dd9a41d59ee69` |
| `app/Plugins/ProfileDecorationPlugin/Components/ProfileBannerComponent.php` | 1702 | `9953879636818934fcf99f76bfe8ff50ba14f3b984d07245213926c4dbab8f3d` |
| `app/Plugins/ProfileDecorationPlugin/Controllers/AdminAvatarFrameController.php` | 11408 | `eac0a2c3501d266fe181d779dca6df5e11817927f3cb27472d9e5731f47053ed` |
| `app/Plugins/ProfileDecorationPlugin/Controllers/ProfileDecorationApiController.php` | 2156 | `09a9086b64e8617a186c05678326614f455fc92d65e8f02665d8015efdacd712` |
| `app/Plugins/ProfileDecorationPlugin/Entities/AvatarFrame.php` | 480 | `a752f487226622811c106ca6d52f0c3096019c32251790fb5a155c9aef542e2f` |
| `app/Plugins/ProfileDecorationPlugin/ProfileDecorationPlugin.php` | 3285 | `251fbbf09c76c31d1e821a903abb151e777e9ff9d19c2f6401d7cd8c0bf07066` |
| `app/Plugins/ProfileDecorationPlugin/ProfileDecorationPluginServiceProvider.php` | 2930 | `670ee57bce1c81d7183a6c29c8d97652a3fb3297bbe6ac60b1e75b7ebe501e44` |
| `app/Plugins/ProfileDecorationPlugin/Resources/lang/de/plugins.php` | 1169 | `12df8b4045acdc6e05955bafebc8ecfa0796b74bd0d618caeba931ea012fbfdd` |
| `app/Plugins/ProfileDecorationPlugin/Resources/lang/en/plugins.php` | 1118 | `a719cb9f26c73e70d836a22b1dc9fb4a9b7087a058a264a0a09f2366f37050c1` |
| `app/Plugins/ProfileDecorationPlugin/Resources/lang/tr/plugins.php` | 1248 | `8d412c002061c4bae82953e20c452073b391067e39b1e91cb46ee4393285fe09` |
| `app/Plugins/ProfileDecorationPlugin/Resources/views/admin/avatar_frames/edit.php` | 1164 | `234296dfcfc48491dbd5f83dc92445887bbc6a9dcd292e980ceb707dd812043e` |
| `app/Plugins/ProfileDecorationPlugin/Resources/views/admin/avatar_frames/index.php` | 1759 | `69262d41562f5428e52d7f47efa808efcc50c10831ba8d746f611f19ff99cc11` |
| `app/Plugins/ProfileDecorationPlugin/Services/DecorationService.php` | 1815 | `be0dfc7fe738fadedfb4b8d1fdec80578396c3a11528281bfe6e72bb1b14722c` |
| `app/Plugins/ProfileDecorationPlugin/manifest.php` | 128 | `42efcd4652c7fed1ed25cf2ebd2658a6a92cc88e20cfc96a8723bfcd78efb5a4` |
| `app/Plugins/PwaPlugin/PwaPlugin.php` | 2018 | `d3d21967af7390b82b9e64034624b8e55d8fce1cab234b0919ef4bf7d5cfadcc` |
| `app/Plugins/PwaPlugin/PwaPluginServiceProvider.php` | 2741 | `030266da5df33acbaa890220bb836bd195c077a5862f797852d3122e8d54df9b` |
| `app/Plugins/PwaPlugin/Resources/lang/de/plugins.php` | 235 | `8af88a7d32945f59a1da206ebb76a3b215f2c2547ab24eb4d9f0928d7b41fb44` |
| `app/Plugins/PwaPlugin/Resources/lang/en/plugins.php` | 218 | `0ce483ed8c2014f4bfa4d5afa7a1b92d19491fd78f1835a4967c381a0c952cfc` |
| `app/Plugins/PwaPlugin/Resources/lang/tr/plugins.php` | 246 | `7afca69c109558701efb31f5e43269dbe147b2797a2c75e1469c577702a6f103` |
| `app/Plugins/PwaPlugin/Resources/views/fragments/head.php` | 159 | `4306a342374886ad4ac69cd4bb9510ac69f89818f56c8c223308d2bebb94649e` |
| `app/Plugins/PwaPlugin/Resources/views/fragments/scripts.php` | 253 | `b875ff984d1c97d84b873b98a50fce632466d23d069917c2821036d28676beeb` |
| `app/Plugins/PwaPlugin/manifest.php` | 100 | `e8b92f7a4e346df7605cbc49db8098dd0b062960803c06953b3e063e44935732` |
| `app/Plugins/RealtimeLiveStreamPlugin/Infrastructure/Http/Routes/api.php` | 2070 | `e969c501e1089d4b244a777deed26326d7fc9c0af22d3dc3a88f0915b4100a0c` |
| `app/Plugins/RealtimeLiveStreamPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/RealtimeLiveStreamPlugin/RealtimeLiveStreamPlugin.php` | 2260 | `a3638e9bcad1fe090e1e53e20052e839a8b3304b5a8f01d8d1a9abea4be3d338` |
| `app/Plugins/RealtimeLiveStreamPlugin/RealtimeLiveStreamPluginServiceProvider.php` | 2843 | `b72cb84c7bdda9f542fde0b94f8ff9017a192192e5f9bb89c079defa02f7c2de` |
| `app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/de/plugins.php` | 518 | `a6cbd8ec49090c1ac1ac8c1a543f9ee55697f8b76d333141921d0f4638096528` |
| `app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/en/plugins.php` | 511 | `c4c6d3fdbabed9035cfc3adc66eae08f7d5b38be88daf949be5d5cfe1e992fc1` |
| `app/Plugins/RealtimeLiveStreamPlugin/Resources/lang/tr/plugins.php` | 552 | `f429cceea1d1912c5db6cb0d29c850f43d4e906ca8cb74a02f097c970d2b825a` |
| `app/Plugins/RealtimeLiveStreamPlugin/manifest.php` | 130 | `495b3e684e44dab8b251f806a1e93c8cfa1a752ad00539d59dda6fbf38f92018` |
| `app/Plugins/ReputationContentConcealPlugin/Controllers/AdminConcealSettingsController.php` | 2194 | `3287a0467556897a102b04b15237eaaf822bff853467b8f5b7aa96e37c2924fa` |
| `app/Plugins/ReputationContentConcealPlugin/ReputationContentConcealPlugin.php` | 3257 | `c8ba6ad8bf202c418cb22072f4b911c9a8143f68083899a961fd0a3611532649` |
| `app/Plugins/ReputationContentConcealPlugin/ReputationContentConcealPluginServiceProvider.php` | 2906 | `38a17d2aa1d9e3feb950e3d86a0561f153c321b0ee7423963f7a779a95ad7ead` |
| `app/Plugins/ReputationContentConcealPlugin/Resources/lang/de/plugins.php` | 920 | `14afad95571bb3f34d5de2409534dfc78d4b97c3f3e93657da71125f3a0c8156` |
| `app/Plugins/ReputationContentConcealPlugin/Resources/lang/en/plugins.php` | 870 | `8fe709c849a136902a8e2de8a51d02532109a811c1d114def42c53649c0a7c3e` |
| `app/Plugins/ReputationContentConcealPlugin/Resources/lang/tr/plugins.php` | 948 | `b183f439fa0b05c4a8e70aaab1b539334ef79762db02c12e15a9f31981adddeb` |
| `app/Plugins/ReputationContentConcealPlugin/Resources/views/admin/settings.php` | 949 | `5feacaea784b659d5d88e770c3a8fd4f00517a1c61113a933a9203b730c289ed` |
| `app/Plugins/ReputationContentConcealPlugin/Services/ConcealEngine.php` | 2766 | `d779a613471ea0e548038cf73fa23d3abca2193fbbd183ab0fd35c5c6d59fd54` |
| `app/Plugins/ReputationContentConcealPlugin/manifest.php` | 142 | `dbd4662381c74789f6f093ec516db172f3bf6a45c975ede0839d9a62ab068e3a` |
| `app/Plugins/ReputationStorePlugin/Controllers/AdminReputationStoreController.php` | 2236 | `9c500241647b24940a6159603be3a3b6414f23b2485d1745d8804f9c92318905` |
| `app/Plugins/ReputationStorePlugin/Controllers/ReputationStoreController.php` | 2738 | `2f7895c9746606ef73b03e46d3c202dcaf2b57c934fb72707287e1ac0e9c74d3` |
| `app/Plugins/ReputationStorePlugin/Entities/DailyQuest.php` | 453 | `a36dc5499ec2b00759f1f4071b59a3c41156955321d4d1df881c51aadc8d77b2` |
| `app/Plugins/ReputationStorePlugin/Entities/ReputationPurchase.php` | 484 | `111da67dac6d484aeccbbfca8e6bd11a25d0d16c3f44978572bad4830f846d2c` |
| `app/Plugins/ReputationStorePlugin/Entities/ReputationShopItem.php` | 443 | `81e261fa17b56281b44d125b2a0f715e95c538b5cd8842db72e45ae4bbce9281` |
| `app/Plugins/ReputationStorePlugin/Entities/UserQuestProgress.php` | 350 | `fd3a3686c12ddaa4462bd141ea4ae17d5fb66130d92258c72a6cede9be036733` |
| `app/Plugins/ReputationStorePlugin/Entities/UserStreak.php` | 288 | `47f485b81a696142288094c0a4e113d86cc65264ace4f511349dda1d4c976e4c` |
| `app/Plugins/ReputationStorePlugin/Infrastructure/Http/Routes/api.php` | 2742 | `a8f8fa8b93930ab536f14c77210340387ae87142a55ba1b3ba31e5d5fde232d9` |
| `app/Plugins/ReputationStorePlugin/Infrastructure/Http/Routes/web.php` | 2680 | `4d9a36717fa10bfff18c3245c4132afd4196feed37aa36b637eb24bf6c9aa301` |
| `app/Plugins/ReputationStorePlugin/Repositories/DatabaseReputationStoreRepository.php` | 12974 | `28337d68d273f4fe34d03a70e29f974c35987fbbf21986a871941d30c64cb960` |
| `app/Plugins/ReputationStorePlugin/Repositories/ReputationStoreRepositoryInterface.php` | 1385 | `4fe1a25e8edd234da372d4982976ba240b48da3088c54662cf3aa6cb5d37862f` |
| `app/Plugins/ReputationStorePlugin/ReputationStorePlugin.php` | 4157 | `99316c4c630f825ee65839f5afaaa48ebe5aa998f224b0ad6136127b104a2dba` |
| `app/Plugins/ReputationStorePlugin/ReputationStorePluginServiceProvider.php` | 2882 | `c280c396d03aedf5f75772e8bcbb5f43af6a3e36470fde0478d9c439fd1d9992` |
| `app/Plugins/ReputationStorePlugin/Resources/lang/de/plugins.php` | 1154 | `6d4c0f3145d69ca8741dd88f7bb9694324dd6e8491bce8584239a253f815a34e` |
| `app/Plugins/ReputationStorePlugin/Resources/lang/en/plugins.php` | 1088 | `2a1ab937469720c4073ebf7dd6823d5d6102d50d00a9e3b7443baad5a57faa90` |
| `app/Plugins/ReputationStorePlugin/Resources/lang/tr/plugins.php` | 1152 | `9f8347cfa0a5b32413b1c82a15ce0b57f421326e46a8f45669ab16e4faa57ce5` |
| `app/Plugins/ReputationStorePlugin/Resources/views/admin/index.php` | 5441 | `418420b3bb2349970f409dbf4bacee3ddd7ba7bb142474dbeb808cef19832673` |
| `app/Plugins/ReputationStorePlugin/Services/ReputationStoreService.php` | 7447 | `d5d1ef9185a271879337134f9a514a1ec2126548b2f6b539e0a07f6e1aba68b3` |
| `app/Plugins/ReputationStorePlugin/manifest.php` | 124 | `f64b94df324af64baea62135dd0c6bf0620f0857288874cdeb20554c24445408` |
| `app/Plugins/RichEditorPlugin/Infrastructure/Http/Routes/api.php` | 2726 | `2364518c137577847787078f000d26b0678c2182263991fd992b078e44b5f320` |
| `app/Plugins/RichEditorPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/RichEditorPlugin/Resources/lang/de/plugins.php` | 1029 | `c358cb54d9c54501cf2852be22a2f3f8bf8ba900ac94a8c7eac911045360b17b` |
| `app/Plugins/RichEditorPlugin/Resources/lang/en/plugins.php` | 965 | `7ef6b1b359e9b8940776ece979e912e7665c9738b91b18b3b9ddbed0b2bb0968` |
| `app/Plugins/RichEditorPlugin/Resources/lang/tr/plugins.php` | 1118 | `7c71d071372687aa516ebf3b46c95dcc8fd930f2f609aeefaf32f5c9284d3691` |
| `app/Plugins/RichEditorPlugin/Resources/views/components/toolbar.php` | 2050 | `e990f96b1a10b7caeb1ce9b3b2b9ba970d1b0b863c1a00b179059a0c78e62e27` |
| `app/Plugins/RichEditorPlugin/RichEditorPlugin.php` | 3187 | `379703324fd9f78864c9ed2bd567479603e5eb5ac51dfd6fc14d94b0260c4f90` |
| `app/Plugins/RichEditorPlugin/RichEditorPluginServiceProvider.php` | 2803 | `15c55e6454b310d1ba7aba2e9ee40188061eb900043337a07abb4baade7426d4` |
| `app/Plugins/RichEditorPlugin/manifest.php` | 114 | `16192e6e91ec39f9686d2c1d5a6cd0eb733e2c3fc27aa6e19420b8648d489546` |
| `app/Plugins/SecurityEnhancementsPlugin/Controllers/SecuritySessionController.php` | 945 | `e30cfbd5ef820e304ca473262c6067131085d937b113c99c7453a60db83e9c7d` |
| `app/Plugins/SecurityEnhancementsPlugin/Infrastructure/Http/Routes/api.php` | 1440 | `bdde49d45285963aa06bfddc98a380b274be7f701e710a50e708b57237b5c4b7` |
| `app/Plugins/SecurityEnhancementsPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/de/admin.php` | 1284 | `4287ebe85d22a2b7aa874f9f85097ba854c6442a9bff3128f73bc329fd1b4036` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/de/plugins.php` | 469 | `296789c870c01c864f38ebb6bf4709f86098b6c4b20c9393d0c813b828f08983` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/en/admin.php` | 1221 | `6538ebdeaf7d4ee91d80d4d320f77f4f7f91d3b86d9a828875198f0212fa7134` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/en/plugins.php` | 415 | `6b0a75d3955ee72728825ea49c61bb5751246809d884455066a7062f58652922` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/tr/admin.php` | 1369 | `3e006423f372be1e7920dfd5ee8534cd53cc35d47360fce62dd7b75a09bbd9ad` |
| `app/Plugins/SecurityEnhancementsPlugin/Resources/lang/tr/plugins.php` | 461 | `3cede387342b8ed6e4874117b6e34bd4214b7976ac81c0411d61c232cf105965` |
| `app/Plugins/SecurityEnhancementsPlugin/SecurityEnhancementsPlugin.php` | 2227 | `ac30ce5f8a022512b44e855c99995cd41bce147bdc16549169edf4a9b55ee575` |
| `app/Plugins/SecurityEnhancementsPlugin/SecurityEnhancementsPluginServiceProvider.php` | 2883 | `37972c53c9a2285ed2037930a3ecbaea73a82e13252d04edfc6d839764180a5d` |
| `app/Plugins/SecurityEnhancementsPlugin/Services/LoginSecurityService.php` | 4654 | `021c094517f63d0fbc3dec5623ea2442acf2e5ddfd509e8ffbabdc0a76d88943` |
| `app/Plugins/SecurityEnhancementsPlugin/manifest.php` | 134 | `94a80bf6590e91cdacbf4bd6cd10e89d9a7f67bd2274d192944460bdd58e29ca` |
| `app/Plugins/SimilarTopicDetectorPlugin/Infrastructure/Http/Routes/api.php` | 678 | `62d196d55c67b23727006f04e4e07065530ab29c006e2b65904cf598ec294d02` |
| `app/Plugins/SimilarTopicDetectorPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/de/plugins.php` | 440 | `b0986ced32c164b8635e9017a4fbdeb060b2557c2edd5a93dd3839c9d54a9dc7` |
| `app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/en/plugins.php` | 423 | `4c4462486fc584f335a714522fe5d405390a54b97ec9c822169d5e9b548e1cb2` |
| `app/Plugins/SimilarTopicDetectorPlugin/Resources/lang/tr/plugins.php` | 446 | `8ff89498ba983de9dbf9aaf88f537ed40f3b4bb8ab6afd117e009a91fa620948` |
| `app/Plugins/SimilarTopicDetectorPlugin/SimilarTopicDetectorPlugin.php` | 1970 | `7f75afc455b7f571aa55c402f6cbb1ff87765681377088f95c79496bc9329950` |
| `app/Plugins/SimilarTopicDetectorPlugin/SimilarTopicDetectorPluginServiceProvider.php` | 2841 | `073c7b049bc2863542fea8181ded7e9a8307aabf5644016f23ddba0d1f63f26d` |
| `app/Plugins/SimilarTopicDetectorPlugin/manifest.php` | 134 | `57699bdb0ef1acb51981c5215de66cfc6339cf43613dacd9066b609b2708b871` |
| `app/Plugins/SiteSeoPlugin/Controllers/AdminSiteSeoController.php` | 2031 | `ad4c13839806b6a6ddcc30d61f25a901d294ab7de858a6fe79d3aad4e2b7a2d3` |
| `app/Plugins/SiteSeoPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/SiteSeoPlugin/Infrastructure/Http/Routes/web.php` | 1260 | `cb0fedf31a3713b5325a5e1a2a955407b391ff26d7df78b621c36a7522b4afb0` |
| `app/Plugins/SiteSeoPlugin/Migrations/CreateSiteSeoSettingsTable.php` | 2701 | `5eada9185b984ada243cf0e14aaf3d71fd35ce900ab1f3f31e1b5a9419a1cdcb` |
| `app/Plugins/SiteSeoPlugin/Resources/lang/de/plugins.php` | 1487 | `ac96d31aa11de2a75a0e7ba3689eef0a6e5bdd6b2db7c843899c7cf8dfc26370` |
| `app/Plugins/SiteSeoPlugin/Resources/lang/en/plugins.php` | 1432 | `5f359bb5cc4b2d2206f1b161328f6d22475cf199a6bacd250f5d01b90acce7d4` |
| `app/Plugins/SiteSeoPlugin/Resources/lang/tr/plugins.php` | 1527 | `2dc856f4b97fc88c75f0b65edffca09e4bc4111c48df9a86b74dfcbd830ae6f9` |
| `app/Plugins/SiteSeoPlugin/Resources/views/admin/plugins/site_seo.php` | 8394 | `78b3207d6f8765ce6d0bcf00edc9e1dca8e9474199da26cf47cfd2f63eced34e` |
| `app/Plugins/SiteSeoPlugin/Services/SiteSeoService.php` | 3932 | `1d3d0b9b2dcaa68d5b4363fbd553cd7d2a44fef127af69353b0a8c5bb5b852c1` |
| `app/Plugins/SiteSeoPlugin/SiteSeoPlugin.php` | 2731 | `1282ea0603b12842fc9e5fc9d186259ab1f5616d672ab6080fa79948230b38e8` |
| `app/Plugins/SiteSeoPlugin/SiteSeoPluginServiceProvider.php` | 2812 | `da9570fdd68e935e3c763916888ee7edf6bd31b6197f5ccc595edd00bd13f387` |
| `app/Plugins/SiteSeoPlugin/manifest.php` | 108 | `b1341dbb55db4c4ff4691ce1d3fb39f42092b503d88589edc4973301138db56e` |
| `app/Plugins/SocialMediaPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/SocialMediaPlugin/Infrastructure/Http/Routes/web.php` | 5208 | `81aa71224bf4425805021a13acbe2bee702e915bb04f2a5d55cdd3e9edb5ca7f` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/de/admin.php` | 1763 | `41ef26513d145bd28155aae80003392eba3dad0707e294f2af06718c124f5a40` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/de/plugins.php` | 310 | `50b69e9c4d129a9f2980c2494ec1750e94f309169b01c266a5060f3ece889955` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/en/admin.php` | 1600 | `3b3edaa4278281b762f344c44e25bd37d3058c527a12be54b3d4d09a9b3c3680` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/en/plugins.php` | 306 | `10d1d91d06998b39051ffbede490c8b48612e40212f66025f4388cb5e4b66e5a` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/tr/admin.php` | 1793 | `9603547fc71b45c41cf64567d3f97b8448985b6e4e61c070c08c8e6cdb04648c` |
| `app/Plugins/SocialMediaPlugin/Resources/lang/tr/plugins.php` | 334 | `06c063ceabd4a224febcc730a5c5e41764eccebe6abb0702570e03cd9352ca5a` |
| `app/Plugins/SocialMediaPlugin/Resources/views/admin/social/add.php` | 11169 | `0c772a0a8c5d8847b30481beeae6f7615e498357cdcd35d4f286e65244e26b65` |
| `app/Plugins/SocialMediaPlugin/Resources/views/admin/social/edit.php` | 11436 | `78255e3187ec768d6dbc2d29fdb18f92fa6c98d86da88f18a701165924583e40` |
| `app/Plugins/SocialMediaPlugin/Resources/views/admin/social/index.php` | 2842 | `974e2743ec55abe5f655e6220aae7486c9c639060ba336c838e0f24ac82574a1` |
| `app/Plugins/SocialMediaPlugin/Resources/views/components/links.php` | 1228 | `ff1dd1310097c45c3d6808c46c50a509c0c43fce6ccb477b6aaebb1c076e2d32` |
| `app/Plugins/SocialMediaPlugin/SocialMediaPlugin.php` | 4271 | `a21d30ff5d7a84936ca9c24c79f973c76535b1272e4b896f3552348a3c211278` |
| `app/Plugins/SocialMediaPlugin/SocialMediaPluginServiceProvider.php` | 2895 | `b48f19557cb04e5edf242e63343b48fd12e63344ec18e50a86d1273eb47ff345` |
| `app/Plugins/SocialMediaPlugin/manifest.php` | 116 | `44d86164d0f21fa700fd48d7845aecf02e5bdfb517953a3f7e7a868001aecbab` |
| `app/Plugins/SpaNavigationPlugin/Controllers/AdminSpaNavigationController.php` | 2629 | `8070e53d2e201f489c930b8903c0c46b3c0ca7cfe12780b90ce843d92c63d6cd` |
| `app/Plugins/SpaNavigationPlugin/Resources/lang/de/plugins.php` | 734 | `4bed863702a95a3e8945d2cb14f5656b89f99131b3271941cc18620397e944a1` |
| `app/Plugins/SpaNavigationPlugin/Resources/lang/en/plugins.php` | 696 | `8254e5f78f08e234dc9a0f4677f5a12849311b3da68ca9819d0fd4b5610743c3` |
| `app/Plugins/SpaNavigationPlugin/Resources/lang/tr/plugins.php` | 731 | `1e3ffaba4498d1bf129035e6382ae5730b27bbb60d075e4ffafd5548d3922835` |
| `app/Plugins/SpaNavigationPlugin/Resources/views/admin/index.php` | 940 | `d90a5f93d958e39316460cd84eefe071c98be786f9c0d361325cf7cb02d7bed3` |
| `app/Plugins/SpaNavigationPlugin/SpaNavigationPlugin.php` | 2745 | `fe2b331872a1b20768e7aa7527e9f12ce8563b0003dc25f79e20eac0e4d04edd` |
| `app/Plugins/SpaNavigationPlugin/SpaNavigationPluginServiceProvider.php` | 2853 | `265bdd158e47321c8d03ae5d445604d52e29a1e83e89ebe361c1f7c6fe86a4e0` |
| `app/Plugins/SpaNavigationPlugin/manifest.php` | 120 | `92592c90ab40f27855c88a6cacf6a6abe84a9413786ed87e867f40a39acce6a9` |
| `app/Plugins/SpotlightPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/SpotlightPlugin/Infrastructure/Http/Routes/web.php` | 536 | `3a76136b5d1cfcf3239dd0e0b9378c37642c07ef4e9b24590bdd7b787d86878f` |
| `app/Plugins/SpotlightPlugin/Resources/lang/de/admin.php` | 375 | `7cbb844eb73e64185ce862611bb1c7ac8f86f42a6e798fa177c16ab607544e5d` |
| `app/Plugins/SpotlightPlugin/Resources/lang/de/plugins.php` | 253 | `75053871cc52631da378340788573205e3ea7f13f4e1f2a416894e26c218b907` |
| `app/Plugins/SpotlightPlugin/Resources/lang/en/admin.php` | 348 | `a3a5e982db3d13acdaf8132a959efcb63ee69247adea4c7756b7537d3c572167` |
| `app/Plugins/SpotlightPlugin/Resources/lang/en/plugins.php` | 255 | `65c2d77c6b5eb7f504b9106ad5cb445bb76e6ee85347cb17b5918c5db6e4e93e` |
| `app/Plugins/SpotlightPlugin/Resources/lang/tr/admin.php` | 404 | `25c58765fcf8017b6bd6738b96f20a9a1646308f450ba6e79264c352b2a8bb35` |
| `app/Plugins/SpotlightPlugin/Resources/lang/tr/plugins.php` | 258 | `3acaf45ed46a6d1ce407f3bcebe4eae69ed2924529d54a578123368baddecfc1` |
| `app/Plugins/SpotlightPlugin/SpotlightPlugin.php` | 1126 | `2a57af9184dfca287ffccaa27b32f4fcf9e63cd55359336d9ccc38bb0e8b7471` |
| `app/Plugins/SpotlightPlugin/SpotlightPluginServiceProvider.php` | 2789 | `708a6552cf5a7efbeb2fc22429da12f3c9ba92f23825936743da74c71f93d8f2` |
| `app/Plugins/SpotlightPlugin/manifest.php` | 112 | `5953d3f4b74dc59db59421dc797c5e222d38dc313a203db7ad3e93929aad240d` |
| `app/Plugins/ThreadSeoPlugin/Migrations/CreateCategorySeoMetadataTable.php` | 1178 | `0da5e8752b0b087315cf9aa741234b6830e1c504f853f9db74e7ac0b7074eb69` |
| `app/Plugins/ThreadSeoPlugin/Migrations/CreateThreadSeoMetadataTable.php` | 1107 | `ad4d6f96ba29052112bef82e037bbfc892a6b6cb35c3936b89f403b21fc44a54` |
| `app/Plugins/ThreadSeoPlugin/Resources/lang/de/plugins.php` | 1599 | `e79b483f9d5a41a7eeb5300d6f8b7443598a8e643b6fe0e0e1a3342da5188db4` |
| `app/Plugins/ThreadSeoPlugin/Resources/lang/en/plugins.php` | 1477 | `0a28bc3089be3a6468fa049595995b0624c9daf18e7aa7e28b6b5575b74dc983` |
| `app/Plugins/ThreadSeoPlugin/Resources/lang/tr/plugins.php` | 1629 | `e7a6d2254dee9929c51c6cd4e460140693b38199d2a9e02448e8bb18f2164da6` |
| `app/Plugins/ThreadSeoPlugin/Services/CategorySeoService.php` | 7589 | `d7e720f3e703f369d1f91c5721a89c27f8e8491dd97cd123a4c881c43aeb6995` |
| `app/Plugins/ThreadSeoPlugin/Services/ThreadSeoService.php` | 4192 | `04b0540cbddadaa13cf5801758ec7d9c74e7ac32bef6a6bc8534c537b54fb484` |
| `app/Plugins/ThreadSeoPlugin/ThreadSeoPlugin.php` | 4328 | `5cfa07916dbe0bfda8482328df742831010f1bf4027e9687f6539f0b6788ae98` |
| `app/Plugins/ThreadSeoPlugin/ThreadSeoPluginServiceProvider.php` | 2795 | `5cbd913c649be8d32d2d33d1653a6f75023639628ae0c9186cec8077d3e9813b` |
| `app/Plugins/ThreadSeoPlugin/manifest.php` | 112 | `fe64dde954fbde05ffcc45df8a25993b9c6f09b046b7085642ea091de1197e57` |
| `app/Plugins/TopicDraftPlugin/Controllers/AdminDraftSettingsController.php` | 2894 | `3b396f6209f5d9e64f80c905df0e2c2114ac1a737e0619696128c5440fda6cff` |
| `app/Plugins/TopicDraftPlugin/Controllers/DraftApiController.php` | 3790 | `afc5a00e76c24219462075c8e17d46d224d398edb57f30f680773a5787196b15` |
| `app/Plugins/TopicDraftPlugin/Entities/TopicDraft.php` | 524 | `813aedb402cf48b708e49d8d0ae28b2b30f7102dcf1c9ddf7cdbe618ed82c743` |
| `app/Plugins/TopicDraftPlugin/Resources/lang/de/plugins.php` | 1116 | `fa236010a9794856ad8a71d9e41367a1cf3c0c17ac9a5860ab6a62209220f8da` |
| `app/Plugins/TopicDraftPlugin/Resources/lang/en/plugins.php` | 1009 | `4592a18f3f10b82c3e62db64321e1bc55f44b764b7abb3b392bfbf1a78500fd5` |
| `app/Plugins/TopicDraftPlugin/Resources/lang/tr/plugins.php` | 1155 | `115665be8e97e68b67d36f8d73eca5301f053eb298be275c2464071f8b042486` |
| `app/Plugins/TopicDraftPlugin/Resources/views/admin/settings.php` | 947 | `0d1a01c57ef4added1615fbb9074e1a9c09933df3c55b59c6510eb4b5313bf0e` |
| `app/Plugins/TopicDraftPlugin/TopicDraftPlugin.php` | 2285 | `ee478c8e417e0233fdbb3c06a30cd6581aa2ee5722469a9d45096af28d234c73` |
| `app/Plugins/TopicDraftPlugin/TopicDraftPluginServiceProvider.php` | 2835 | `c7720a91c4a9119197d7c4433a11b8b6afe17dfec49b58b73a516573f3929d77` |
| `app/Plugins/TopicDraftPlugin/manifest.php` | 114 | `7be510000e4b698284bfe6ffe030df022538d6201004fd46e5ef281ed3da2035` |
| `app/Plugins/TwoFactorAuthPlugin/Controllers/TwoFactorAuthController.php` | 3159 | `75ed1b24399aad3b154d6bf1a53bc50637b345623734bf467fb8f5e8328721a4` |
| `app/Plugins/TwoFactorAuthPlugin/Infrastructure/Http/Middleware/TwoFactorMiddleware.php` | 1563 | `9990991ffe9af550b6a6b613e2c6a0224e62c4bb670bcf5ed5b925155c73e8f2` |
| `app/Plugins/TwoFactorAuthPlugin/Infrastructure/Http/Routes/api.php` | 697 | `4cdd887d7c6b266d464cabc810331ec90db1b05b35de5b7200ec4c7c4d26d331` |
| `app/Plugins/TwoFactorAuthPlugin/Infrastructure/Http/Routes/web.php` | 1521 | `5d0c8a8f0714f32f4c2a3927cf452d290a704b64e765505932d87d9bc1d63566` |
| `app/Plugins/TwoFactorAuthPlugin/Migrations/CreateUserTwoFactorAuthTable.php` | 1019 | `633052480158e78ec0ec1375fb1d62d865c0fdcc5d9a1c1c88e0ffe176ccf9fb` |
| `app/Plugins/TwoFactorAuthPlugin/Resources/lang/de/plugins.php` | 963 | `9ad4b79710277c054ee3b586be48453f4a7a6eb47913bd1bff6732342dc06660` |
| `app/Plugins/TwoFactorAuthPlugin/Resources/lang/en/plugins.php` | 907 | `6cfdafeb49d4950d3fcf38fc4dcc91190492859355ef93783c86666908c2b1fe` |
| `app/Plugins/TwoFactorAuthPlugin/Resources/lang/tr/plugins.php` | 973 | `863ac8ce8bf13744f464dd3415fa56f7a96b802420fa6b5b22c0efba37627413` |
| `app/Plugins/TwoFactorAuthPlugin/Resources/views/auth/2fa_setup.php` | 3070 | `bf1536e791271a671d232d42aeebd7992239e56f2f9c5594bb3eacd77f02e9fe` |
| `app/Plugins/TwoFactorAuthPlugin/Services/RecoveryCodeService.php` | 1390 | `6ebeaad9886c9e9f166de20e2a74d23863cd28a7bc7edda4f1b3bda6e0167acd` |
| `app/Plugins/TwoFactorAuthPlugin/Services/TwoFactorAuthService.php` | 6654 | `8bd292e855c077c6a260034de522ce3810581a6940899a64897e9ccdf5bc366e` |
| `app/Plugins/TwoFactorAuthPlugin/TwoFactorAuthPlugin.php` | 2565 | `d89348bf3bc9a259dcabd30b787224bfed730580db355182e5ed9a63812b4138` |
| `app/Plugins/TwoFactorAuthPlugin/TwoFactorAuthPluginServiceProvider.php` | 3095 | `c4f0f9c902136e1c9cf01425e0f825e4607b042c58fce23ca953d5fae114db17` |
| `app/Plugins/TwoFactorAuthPlugin/manifest.php` | 120 | `49b2dbac941a7d12022d2b972f04588116a7f61b12f3b51b140115dd6f93cb28` |
| `app/Plugins/UserBlockPlugin/Controllers/AdminBlockSettingsController.php` | 4185 | `868809e598cd587dd8d304a63cf3083a5583f2dc57a8552ad2c16c7ab04a1776` |
| `app/Plugins/UserBlockPlugin/Controllers/UserBlockApiController.php` | 1953 | `f94a66f518bd6d8b9ccca7726deb6cf50637aad7d0ed722ef4c1d6f8a4afffa4` |
| `app/Plugins/UserBlockPlugin/Entities/UserBlock.php` | 326 | `29b2ece5991c2eb64e104224f25036ff9a8f37634b0a9397580a5daacedc6928` |
| `app/Plugins/UserBlockPlugin/Resources/lang/de/admin.php` | 1090 | `d492f756d33e3a98aa74a740c87853b23c968dc24a427ce63fbaefc50cd04181` |
| `app/Plugins/UserBlockPlugin/Resources/lang/de/plugins.php` | 650 | `3a2c36741a0c52df32e4fa383608ec5da39ec8bec6a1cf3338370aac9207c8bb` |
| `app/Plugins/UserBlockPlugin/Resources/lang/en/admin.php` | 958 | `7cbe46cf33016e9b4fc43c30a1e14b60fa0d5f9062d81f74eb7172e1c962ec4e` |
| `app/Plugins/UserBlockPlugin/Resources/lang/en/plugins.php` | 581 | `dfae3161a54a06b7366d857c838688c060244cbd32642a7c283aa82b2a6de3cb` |
| `app/Plugins/UserBlockPlugin/Resources/lang/tr/admin.php` | 1100 | `74985caef37d87173fb9ba0eacbf6ab1059e4b2a862855aac831f09ca72cd53a` |
| `app/Plugins/UserBlockPlugin/Resources/lang/tr/plugins.php` | 673 | `74023df50fcd4d7f447fdf2edafa11413181d530514b74db4030b3a6baf8f0cf` |
| `app/Plugins/UserBlockPlugin/Resources/views/admin/settings.php` | 2978 | `512e7340c5649e9df53b24b717bc91a34d8e5b749c9c6de8db74742e19314c63` |
| `app/Plugins/UserBlockPlugin/Services/UserBlockManager.php` | 3853 | `2f8e3a44045ea4b0d412619e242f6ad1aabc01a793ffa9b7497cfa64eb6e192c` |
| `app/Plugins/UserBlockPlugin/UserBlockPlugin.php` | 2307 | `e568425fa650b7aaf4e1af28192e458cebf4bb9deeedeccbcab2b8e5e2f51be7` |
| `app/Plugins/UserBlockPlugin/UserBlockPluginServiceProvider.php` | 2827 | `adcd85a6d8b0b6ef9af8943adb2d0e9c208811eb22be580eb8b0d8ce88b00a7e` |
| `app/Plugins/UserBlockPlugin/manifest.php` | 112 | `bdf8d0e77ae60f0aab801fbae465a7bd07f80e6a7bec1aba86d88a197ea9bb58` |
| `app/Plugins/WarningSystemPlugin/Controllers/AdminWarningController.php` | 9506 | `6f98bf70bbcf0326559e67833762b8765a83a7cb3a837fda380e8622c3b38359` |
| `app/Plugins/WarningSystemPlugin/Controllers/WarningApiController.php` | 4714 | `62b53f1a78305be6d5d1165b5e05f20f78cc1ef21e046249233fe12a9cea8c1a` |
| `app/Plugins/WarningSystemPlugin/Entities/UserWarning.php` | 514 | `edf4bf6a22e6eec79ba52da6ba7c48d009630e8eef23c4cdff14af311c1af441` |
| `app/Plugins/WarningSystemPlugin/Entities/WarningReason.php` | 401 | `340c76d287da33d101174233a9eacef0f83a5302e2d3320eede453271763fe6a` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/de/admin.php` | 826 | `22f03107312ffd16935e2b73f66f15a8128b81327e624f9965336eb0d69fd918` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/de/plugins.php` | 517 | `a3fa25306b324c2853235490be244f2851775515fd6bcd4d151d90d0e7708b3a` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/en/admin.php` | 798 | `98235d1c6343ecb31f68f4924a12c550c397b44cb8f655354da51c19f5c1432f` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/en/plugins.php` | 466 | `47acd9caa742d283d5238b01eca85cddf309a6a34d0a61e99da75c41028b973e` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/tr/admin.php` | 820 | `40f2ecaa45d0f680d11f560459dcfa047a5d5421c4c30356c699ac1deba86285` |
| `app/Plugins/WarningSystemPlugin/Resources/lang/tr/plugins.php` | 504 | `96d68667e95c305a3293ebc10443fa97cf3f72d88972b539d595239781bffdf6` |
| `app/Plugins/WarningSystemPlugin/Resources/views/admin/warnings/edit_reason.php` | 1165 | `252ffcebdf50d5c9874bbc776ffe50ccab7da3495bb07a0928e06bd3f9a1ed9a` |
| `app/Plugins/WarningSystemPlugin/Resources/views/admin/warnings/index.php` | 1758 | `47c26baba879719b5cf9041393d2844577e3d75b97665cb458b0164d5ba0f0f2` |
| `app/Plugins/WarningSystemPlugin/Services/WarningEngine.php` | 4964 | `996f66bb566fb274ecd7798620c680366406805d183a9180e43dc53d8ca9d614` |
| `app/Plugins/WarningSystemPlugin/WarningSystemPlugin.php` | 3859 | `b994a8e58f353c3b2681def8a67f1caca55e235121cc917d3f0a304a8345eece` |
| `app/Plugins/WarningSystemPlugin/WarningSystemPluginServiceProvider.php` | 2895 | `7762dedef5220f1a92beda4e68ee8e4db9e1b7bbb9b68cb7964a428e9903bbff` |
| `app/Plugins/WarningSystemPlugin/manifest.php` | 120 | `0c24a0c42c09104a381916675d4024d80ced83708f7e2c64d5456c1174dd759d` |
| `app/Plugins/WebPushPlugin/Infrastructure/Http/Routes/api.php` | 1932 | `34e867f130f0788e1a587e8f728d04446c7f1228f9e7c219d5d967dd1b246de8` |
| `app/Plugins/WebPushPlugin/Infrastructure/Http/Routes/web.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/WebPushPlugin/Resources/lang/de/plugins.php` | 872 | `0ca53671a1892212cda4d6c18d4d507fc9cc10cd7c1541ad200509af5edb5187` |
| `app/Plugins/WebPushPlugin/Resources/lang/en/plugins.php` | 772 | `eaa19d9d43f4e0102f5512f1450db3e57dbe04feb03d82115527bc64a3e367d6` |
| `app/Plugins/WebPushPlugin/Resources/lang/tr/plugins.php` | 831 | `8aa279fe49c93f1da6ec0cdc7b5d69bb3f9f55f7117a23b3dde7f816c76e929f` |
| `app/Plugins/WebPushPlugin/WebPushPlugin.php` | 2228 | `5e837fd4d05bf5b5976c9bab9750f509473bec0d68c1c9b37460c011d4b9698c` |
| `app/Plugins/WebPushPlugin/WebPushPluginServiceProvider.php` | 2779 | `7a763491046e01da01fb06ad9ed31edf5e41d0474fb01c7d583968d3b1565bd8` |
| `app/Plugins/WebPushPlugin/manifest.php` | 108 | `bf75e218739b849be3c5e91602fa9e5fda0d63d176047a6c76fbe94db52c91eb` |
| `app/Plugins/WebhookPlugin/Infrastructure/Http/Routes/api.php` | 51 | `954fb3c1cb3e2ad517c9654bc158cd5ab255debadddbd9c389c4f622f807ccdc` |
| `app/Plugins/WebhookPlugin/Infrastructure/Http/Routes/web.php` | 4640 | `dab4466b6547986dcb5067d2f4a2ec581fae6c6e85b05fb30ab04f5d69129c7b` |
| `app/Plugins/WebhookPlugin/Resources/lang/de/admin.php` | 1178 | `e5e2042457dc226132b8fb5f6c6e1fd285169a6eeca55519b233a8f5393546e4` |
| `app/Plugins/WebhookPlugin/Resources/lang/de/plugins.php` | 241 | `386fc73f6f6db9dccdc08e8dc65c97f23ab6cbd46fccad22eddb5befd06f6863` |
| `app/Plugins/WebhookPlugin/Resources/lang/en/admin.php` | 1149 | `c0fd6838a4fc3ca0ee67710ae1578598d596d1074f149e28c735df57cd2283ae` |
| `app/Plugins/WebhookPlugin/Resources/lang/en/plugins.php` | 249 | `456ca879fb8c2462917f33678fd1a499a52e8cdd2a14d9b028b9e1918c4062aa` |
| `app/Plugins/WebhookPlugin/Resources/lang/tr/admin.php` | 1184 | `97d1b77aa4d5957ab37f804617a42928069668a15a2ebe587eb0717dfa4e9f91` |
| `app/Plugins/WebhookPlugin/Resources/lang/tr/plugins.php` | 273 | `f21d0994123f2ecc391f16294d550c10b3c70ea222a734785cd4c437f91a1007` |
| `app/Plugins/WebhookPlugin/Resources/views/admin/webhook-deliveries/index.php` | 926 | `34e4ab6b5578e43c2a5d373cc8f2c463287e77d784c386b6e150c1f80b250961` |
| `app/Plugins/WebhookPlugin/Resources/views/admin/webhooks/add.php` | 1928 | `6339f40d8b7dcb7876705c8b819c532022012ae63a69ca1bc3de740936b9e16a` |
| `app/Plugins/WebhookPlugin/Resources/views/admin/webhooks/edit.php` | 2039 | `abebd5fb3c99de4597a6ad47a87d2e81155b757a140b4c541ca3db2536d2ff1f` |
| `app/Plugins/WebhookPlugin/Resources/views/admin/webhooks/index.php` | 1445 | `afc87fffaf54bdf599f76fb5d3ea744ecaeeeae233fe0b64f2d39e8156a1c929` |
| `app/Plugins/WebhookPlugin/WebhookPlugin.php` | 3722 | `5821fb32966c12dbb36fea278365405a4c8193e4645ce2563c0ce3b3eb986aa7` |
| `app/Plugins/WebhookPlugin/WebhookPluginServiceProvider.php` | 2904 | `63a25b601c1e8d079cac973436a753fca3ebc3682a0bae289b5ea9aa4442d13f` |
| `app/Plugins/WebhookPlugin/manifest.php` | 108 | `fd711e9800ad6b65ec34d08a90577688b7039d1046048128ac9b9f5574a2522d` |
| `app/Providers/AuthServiceProvider.php` | 2889 | `bafdbb64c8b36576f89443121726e2bc40718a0c03679f58a48c85d55c11cd00` |
| `app/Providers/BroadcastServiceProvider.php` | 888 | `607880bd3769ba001c8508d937b67fb0383b8ebb0ef04ec92b17d2d285a41082` |
| `app/Providers/CqrsServiceProvider.php` | 9685 | `0c5087967119ec2adb10a93c155a8556b115495bf8aa98f567f2dc0432a23cbc` |
| `app/Providers/DatabaseServiceProvider.php` | 56875 | `e7c95faf89628e364fb6bf603c41017a8c0f65d235e327bb546ab6a53df352b8` |
| `app/Providers/IntegrationServiceProvider.php` | 4863 | `bda847ef665edbef8b734c047e0245fc3817d3199671bd1858f9d7133c29c0c4` |
| `app/Providers/LoggingServiceProvider.php` | 826 | `0f1bb683ddb884fa46e4f6e615d3f4bd89921556255475bec0ebc290e61ac365` |
| `app/Providers/MailServiceProvider.php` | 1199 | `d34cdd6665e3cc28dcd399d2a75a1aa9fe851b1c26fca14bf772d528ddec5979` |
| `app/Providers/MonitoringServiceProvider.php` | 460 | `94d4156f81df82a35e6f092bb33f2bebf7ebcb1a70ccab04f656b741d0c1d9a8` |
| `app/Providers/QueueServiceProvider.php` | 1592 | `a817d9d448c006818d38ef91d4358dbc8f3ef5eb0a99d0d4003b022c235ca061` |
| `app/Providers/SearchServiceProvider.php` | 1922 | `01350406c3d96d5a70651b15dfb62bdcbb6037d04c307ccd1550c75e73297233` |
| `app/Queue/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Queue/Job.php` | 589 | `a0418376f51e7230a217071367b2a55299cc7f145ea0b8a9817495d88469494a` |
| `app/Queue/JobSerializerInterface.php` | 190 | `363ee6791fef53b7128463c4e43b877de4ce14ac410f09515378dd66dfa3dcda` |
| `app/Queue/Jobs/DeliverWebhookJob.php` | 665 | `44492a1a492ee24576f62d486d9f1b2dd397c17627f0d9147c315ead3b62546a` |
| `app/Queue/Jobs/DispatchWebhookJob.php` | 663 | `f0ea306929adfcf57c38c0502ef73522eae5687c51a6b3d84e8edd9adf140df4` |
| `app/Queue/Jobs/GenerateSitemapJob.php` | 276 | `c40ab616d9fa68efb2fa053f6c7a4b99a271319347d95745f81a01f7777132a7` |
| `app/Queue/Jobs/IndexThreadInSearchJob.php` | 541 | `599c481b296a562e7089e07e7fa090fbeffcd88e56900a5152f4d1cc654a06e0` |
| `app/Queue/Jobs/ProcessMediaUploadJob.php` | 4801 | `75417e7839996991a00dc69a2b61056e135e7dd655e1bf21f378c1f1b80ab4a1` |
| `app/Queue/Jobs/SendDigestJob.php` | 1491 | `569fd437e627ffedafcdd782eb1e69e2f5ed150c347fb44b257a194242cb9d52` |
| `app/Queue/Jobs/SendEmailNotificationJob.php` | 444 | `fca6249e6de67e8cddc0037f8638f9764fa1faec9e42e523291b606c06cdc9e1` |
| `app/Queue/Jobs/SendMailJob.php` | 497 | `7507a1f1546a110ce4e53fdd9d5533a6aec3536eb8d08f5ce348f5035d458705` |
| `app/Queue/PhpJobSerializer.php` | 660 | `d73495c21c843423fb7d32b1b97a883c87706055da3c450615758294eca8179f` |
| `app/Queue/QueueInterface.php` | 369 | `9a0c27636f20a361149a2cf4fbd45f7cfe6d4b62257a6bcfa297c0dd77433858` |
| `app/Queue/Worker.php` | 6651 | `962f89c56a3c7ab96af3f40eb11191139c0e36764d7bf0b307727eacfd04fd3b` |
| `app/Queue/drivers/FileQueueDriver.php` | 2795 | `619cca9f8bc9e79a237a0c1df6ddc5fa88ca544bb6c4370870867febc03cec7e` |
| `app/Queue/drivers/RedisQueueDriver.php` | 3240 | `a65caa6139eb7cf1ea174da7bf91e252d0841511dbbaf5afbdb9d730546de1c7` |
| `app/Queue/drivers/SyncQueueDriver.php` | 660 | `28a7e78f768d908887d6b997dbfb97be0787ce5af85b839861ae34cf5bdab4d7` |
| `app/Realtime/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Realtime/BroadcastManager.php` | 1586 | `668d1fd202639def0adef45e166250ceb760feb0a951d905a2ff5fb0ecdabb8e` |
| `app/Realtime/ChannelAuthorizer.php` | 784 | `c7aed25b7d7d6020dabf9a8d8e14f6dc567d7e305cf5a7fc9c875af8d49bb30c` |
| `app/Realtime/DisabledBroadcastPublisher.php` | 369 | `affc6a332d4290ed5efd458f6d63272fd4d3671c4e1ffb0fcbef41b8dd3d52de` |
| `app/Realtime/MercureDriver.php` | 1873 | `3f43444213be0eb2e3de9dfa7dbcff984d52303fa0f748db213516d911631dec` |
| `app/Realtime/MercureTopicRegistry.php` | 588 | `a83173ba4f1b11274f5cb310b563efb379d8e9566272171a8c20bb97683c7d95` |
| `app/Realtime/PresenceTracker.php` | 924 | `f49cdb926d8e510068e34b96bca336b7df266e6bfd57bb6e2058b769cba2c576` |
| `app/Resilience/CircuitBreaker.php` | 2093 | `2ed7285f09707519a436407e6ba665a9fbaa9a334db392732bd658cdccd6fe7f` |
| `app/Resilience/Redlock.php` | 2235 | `e30ad6d6d084f7fa5f30fafb859645d5a8c11822ba790bc849e83b665295b5f8` |
| `app/Search/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Search/MeilisearchDriver.php` | 4694 | `61c7c10b11789cee7aa53ce5b43ac39ff848aac27e81008929fdceeb7d8bc96b` |
| `app/Search/SearchIndexerInterface.php` | 288 | `f258294fb89d0b9b97c40f20da9344a802f9fadb94acc3c81e921cf0908ddbdf` |
| `app/Search/SearchManager.php` | 5399 | `cf32bfbdfa02f06c4bec7beb1a228589f473fb4d877275596e543d461fa1948e` |
| `app/Search/SearchNormalizer.php` | 837 | `b25616857983f12a960f352de36d264d0f0eb0f943c75c82902d8dd8ca156ab6` |
| `app/Search/SemanticTextVectorizer.php` | 1478 | `f6308615e6dfceebb167ec4cdbaf43d8262e862b2f160877ce862c5372421145` |
| `app/Security/AuditDiffCalculator.php` | 778 | `f8e9ce6f6e1d2d08817e7e395010419eec7f674b7064645fd8d9fdbbc56fa960` |
| `app/Security/AuditLogger.php` | 899 | `f1030edf9f1c3fc10dacfc9eb08451818295acd8bd5d7ad862f052a0aa8a698c` |
| `app/Security/AuditLoggerInterface.php` | 252 | `f1f3e6e0a86ab84a19f82a4b70e5e207ea1f5d94b9e1ccf164e426ff21961574` |
| `app/Security/CaptchaVerifier.php` | 1543 | `b840f724742c17fc97ae361ddce070bebe64e0045dd2a549c435989cff074a47` |
| `app/Security/FileUploadSanitizer.php` | 1940 | `93befba8236422857fa37b869a0e509f6526774fbfa8677a857de9562c975077` |
| `app/Security/GdprManager.php` | 1869 | `b5b2f3b89ddeede5cd139269cb62dd116966d5185c46ed386a1bd2a352d539f1` |
| `app/Security/HoneypotProtection.php` | 1318 | `f8f4e055075a04bb923e637505db387a196031042435e213429cc0092d9ee98e` |
| `app/Security/IdorGuard.php` | 1003 | `f7c8ef94aaeb462312b590dc596e78b8aab456074b4ee912a1cfb302f7edc3e5` |
| `app/Security/IntrusionDetectionSystem.php` | 2200 | `7119d2c882eb2babd014b3928259abc484bdac51851adfc5730624353cab0310` |
| `app/Security/PathSanitizer.php` | 1874 | `586726132b058a4384228d0dbe11bbc871f4f14148dcf135256297114e3ddef6` |
| `app/Security/RateLimiterInterface.php` | 411 | `4c2bc1435c519ffa33f145ee51f313aa70f7d5ed3e0ed74287daf2afe825aa78` |
| `app/Security/SessionManager.php` | 1634 | `ba522912013e8b7ad7f2636d3b7fd86705b5cb94452307beca097bcdfefe6579` |
| `app/Security/SlidingWindowRateLimiter.php` | 2736 | `b71fdb7df0aaaa65120df458c8ddb2d90efea3e6d3368d84857c78230aa62e75` |
| `app/Security/SqlInjectionGuard.php` | 1745 | `f63002439f732b5b9990fd11505cf6498a99d806d6802f016f3fa48022c6b29e` |
| `app/Security/SuperAdminGuard.php` | 307 | `47f7eb5bc7a2e19d5c6aaf48de9e99bc398ae64b8a74705c55467c1a81c98dc6` |
| `app/Security/XssFilter.php` | 3087 | `1835fb5f9668c41a6a545fc61a7e0b3d9b390e4fb0b5d28a2ff325ca33da1e7f` |
| `app/Seo/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Seo/Feed/AtomFeedBuilder.php` | 2528 | `771297a682d4ced95eb83a11ec7ad5c2887763d5069b7434a0adf4da4dc0f0ef` |
| `app/Seo/OpenGraphBuilder.php` | 1537 | `1ed5e1f19f60a3d2076bc9538a0d098bac645d0acc6ff14849b5d54b485481e3` |
| `app/Seo/RobotsController.php` | 619 | `08b2decf18fe4912d3c738b56b926c1be8207c6e85051333571af2d36529a61d` |
| `app/Seo/SeoManager.php` | 2270 | `8ad66813b8e279cb5c35698c18fa94770d3d81f2a74aa0d73df9f88bb821a251` |
| `app/Seo/SitemapGenerator.php` | 5602 | `dfb7b3b3061407dbaa60c7f7e538bf246cb044cc65f900debea048ba4bd01fed` |
| `app/Seo/StructuredDataBuilder.php` | 2535 | `9c7c5050c9917f7e8b3d4ccbfe9dc00113301bce9931cdb65a165e38e0b210f3` |
| `app/Services/ForumStatisticsService.php` | 1872 | `216398ca098fce0500b655e3b0566f161d50a485eb372a0959270ad8f4f01cc7` |
| `app/Services/ThemeResolutionService.php` | 3371 | `fa659c4a0f158add65f67829cae2df38c5c5feb6d59bbf30b4438b7e801227af` |
| `app/Settings/SettingsSchemaManager.php` | 11861 | `07597bd15a231c519f8e7e7332928327f3791b73d17bc43580b886ab6622bd9f` |
| `app/Shared/Application/Bus/CommandBusInterface.php` | 170 | `b82e97dcda547449d00a23112848849859945329e29dcd7e96d470636873aba1` |
| `app/Shared/Application/Bus/CommandInterface.php` | 103 | `de74488605350024aa50564d9bf4a05e74a21291f5f522c6767d3e75bfd6089d` |
| `app/Shared/Application/Bus/Middleware/AuditMiddleware.php` | 1956 | `64eff44db7c21c893ff39e3c80ae5f92bebc04a529218be32f7bdccc7126195d` |
| `app/Shared/Application/Bus/Middleware/IdempotencyMiddleware.php` | 774 | `68a777a9b8033e0557e562d447dd928860755525059b117a720ffa1d817ba3bb` |
| `app/Shared/Application/Bus/Middleware/MetricsMiddleware.php` | 908 | `9be2b713493e2d2e01520afef57f773d19413ecef9db9c94902d18062a8134c4` |
| `app/Shared/Application/Bus/Middleware/MiddlewareInterface.php` | 235 | `40c3753c3f844848331f458b2aac1af1042d8c0689fa21e3c914c2367da6fa6d` |
| `app/Shared/Application/Bus/Middleware/TransactionMiddleware.php` | 530 | `f269d1ed064b94974d3becd041d5b0f696be8dbc1bca3d54767360a1d6da1dea` |
| `app/Shared/Application/Bus/QueryBusInterface.php` | 159 | `e0bbc9531059d153e608fcb9e8d01db9f4572c55605c8c75fb49afeb031d04ed` |
| `app/Shared/Application/Bus/QueryInterface.php` | 101 | `8b6c19c17916928810f8afbe1399927577672ac451c4897ca67c96fe2a0862e7` |
| `app/Shared/Application/Outbox/OutboxWriterInterface.php` | 202 | `920a04b22fbe304619c8b3e31dc16f51512bd54eff2c8e3574c128e55264f734` |
| `app/Shared/Application/Pagination/KeysetCursor.php` | 1183 | `2eb8d03c8b4fd8d0be58186b24fa9afe129710f74dc3408c0ac5efb60147368b` |
| `app/Shared/Application/Pagination/Pagination.php` | 1182 | `35a23dc235d6d5b44d78d4aafae98288d8b5c70848b59fbeb45d518b50bdc517` |
| `app/Shared/Application/Transaction/TransactionManagerInterface.php` | 238 | `e65eb810b4e4b5b2984643c2e414226bb49df217714b07eccd9a095d1ca9701f` |
| `app/Shared/Domain/Clock/ClockInterface.php` | 168 | `4503cffa4f904e1e509b3aa8e4f8493e22e59cb0221ba14c3ee45b8b12163798` |
| `app/Shared/Domain/Event/DomainEventInterface.php` | 181 | `1bd4760f770e69b0b4f055723556a731e8aa24c73594e2d99b93e423eea119d6` |
| `app/Shared/Domain/Event/DomainEventPublisherInterface.php` | 181 | `9419ca08ba2588201f58502a1edc76c52df65c503669d3dd9e28b35d7fa35761` |
| `app/Shared/Domain/Exception/DomainException.php` | 535 | `17f1900eccf1706836c8ddc1b1bfacbd4dee56e1b3bb64d93a6d6e479808144e` |
| `app/Shared/Domain/Identity/CurrentPrincipalInterface.php` | 289 | `3d1ee009454e3bfc2cdc5ecb796546c5070d181cb523ea4136e4f0fa1d82f40d` |
| `app/Shared/Domain/Identity/IdentityInterface.php` | 145 | `895a5bab6fb3a1e31fc1fb839ada49217da25e6ca9273581c7ddaf03f2d99758` |
| `app/Shared/Domain/Identity/TenantId.php` | 682 | `a6741948f9706325f547d087d7ccfd963a16ea60b24b6256564709a02bb2680c` |
| `app/Shared/Infrastructure/Clock/SystemClock.php` | 296 | `3abf496eb0edc0dbc977c6ee084d1e556eccc5e49b0c13dd4d39252cd776a100` |
| `app/Shared/Infrastructure/Persistence/DatabaseTransactionManager.php` | 1487 | `af7e9d89394ea7663c9342ed82e08e262648bf54e963dfc82273012b83f54870` |
| `app/Shared/Resources/lang/de/admin.php` | 16474 | `5eb25a7c0ed2deb68b4daf1f9024b6321a04457457cf636afa71d1098f1f3f1b` |
| `app/Shared/Resources/lang/de/plugins.php` | 44 | `50b842500050094116202088109abfac734d2fd9341eb14b25dd870fc63936f3` |
| `app/Shared/Resources/lang/de/routes.php` | 5640 | `bbc54b4b607b09874be5ce22eddfa503d50bd60498b9781f448b6574a5810639` |
| `app/Shared/Resources/lang/en/admin.php` | 15348 | `32a5493a976cdbf71f3288df0bc9ef972ebe8c77e660c7dccc0b7479931a7ee9` |
| `app/Shared/Resources/lang/en/plugins.php` | 44 | `50b842500050094116202088109abfac734d2fd9341eb14b25dd870fc63936f3` |
| `app/Shared/Resources/lang/en/routes.php` | 5174 | `b9c953999bf5573b74d4b4fccee754d9096eafc545ea968dabefe4a6ca8c2eb8` |
| `app/Shared/Resources/lang/tr/admin.php` | 16284 | `18e2945623a5f95b98ee5c45e0e7b25769bf6e0256e55220491998f1be94aaa5` |
| `app/Shared/Resources/lang/tr/plugins.php` | 44 | `50b842500050094116202088109abfac734d2fd9341eb14b25dd870fc63936f3` |
| `app/Shared/Resources/lang/tr/routes.php` | 5407 | `591ce55466bb1441c3e6465b1ca5c2e3aa71984acec3e6aa997aa2242ebfc6c6` |
| `app/Storage/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Storage/FilesystemInterface.php` | 431 | `9dc61118ce7f3b3d17cb681aeb22db08dc3e0914f32820be025b00c05ed999ca` |
| `app/Storage/ImageProcessor.php` | 7172 | `483ef9bf4528bf74f5b5ea430ed2532115774f5bc49cbb03407b574861bd4584` |
| `app/Storage/LocalDriver.php` | 3218 | `76754a03a67293c1f077ff999d063a637db6a569d394037b0d28047528c6f643` |
| `app/Storage/S3CompatibleDriver.php` | 6413 | `dc83e0e71b7b6add6083ea54289cb73bc7e4d719cdbf99cfbfa1ba54b330bb0d` |
| `app/Storage/StorageFactory.php` | 633 | `164dbed61821a1adeda495057a9bcda99a099d8263cc055edf8b1238ed5c5257` |
| `app/Table/BulkAction/BulkActionRegistry.php` | 668 | `1d283d3c41d326f1a5cf12c7c3bde5a705e7eaf9fe5f762ebd020553c49ce0fd` |
| `app/Table/CategoryTableFactory.php` | 16173 | `d5a3af2be5bbd56f1f0495f0e73018e8d5746b385710732a110d292975cd3f70` |
| `app/Table/Contracts/TableDefinitionInterface.php` | 232 | `58730568ec9b51dbdae3dd2deb403ff18e6ac2ebff000d5e0e8701bcf3d7447a` |
| `app/Table/TableBuilder.php` | 33386 | `254ebd6872cd00247cc3ef51bede252ad63419f51fdbe89990e9f416d6d297db` |
| `app/Table/TableColumn.php` | 616 | `38292027129a5d112b55f457a5ec7f0f8255289ced688f8725b44f16382dc073` |
| `app/Tenancy/TenantResolver.php` | 1363 | `408c13ad5ef9c43a42f0d7a6d660b459eb3e39af78a04e6a8a22dcc49ae0c439` |
| `app/Validation/FormRequest.php` | 1293 | `5359cc552b4ca47cc6ff010d3c116b22f297c80b02a5cd1cba48c3b858b90644` |
| `app/Validation/Rules/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/Validation/Rules/AlphaNumericRule.php` | 511 | `24678fba53fe5d374f81e1fff40ae308e73bac9280045763cde9a2b091d09070` |
| `app/Validation/Rules/AlphaRule.php` | 492 | `559883f3568fcedf4f25d405ba87bb9dbd7dfafe178d95f260d9b113d98f4e5a` |
| `app/Validation/Rules/BooleanRule.php` | 554 | `10e0185093b82d8da503e1a32ecdb18597b646acc7bd44a659cfe76ac2523441` |
| `app/Validation/Rules/ConfirmedRule.php` | 522 | `153e93fbcc612fa6a8e0b4d3d71b82790a8ea19ffd15769417963a0c1f5ec11d` |
| `app/Validation/Rules/DateRule.php` | 478 | `e7ee297aa707de85633d221e6217cd6ca37eb0fbe75b8e399370fe857d649f7a` |
| `app/Validation/Rules/ExistsRule.php` | 777 | `ac8562ff565e37e8472b1aefc5f074e11fe799dac623acc8518f00d03c517db6` |
| `app/Validation/Rules/FileRule.php` | 460 | `f8fd95eed570b6b1a0566682cd0aeefd821a55ce11a1b740f0586bd76a0328e9` |
| `app/Validation/Rules/ImageRule.php` | 704 | `d5892a86f248f6edadd7219a84dcadc00b583c3d768b38e7e7d53f9ab2c2a7c8` |
| `app/Validation/Rules/InRule.php` | 539 | `e98f8dab6e5740e720218b77bd3305fea1106c27c4a8734f322a9b3f7a9dde4e` |
| `app/Validation/Rules/IpRule.php` | 487 | `98ea005952a72c821993f889f5632aacfeadaf899609777844d0d3d5e886d2c8` |
| `app/Validation/Rules/JsonRule.php` | 579 | `1d268beb9df3e515bba075980897c26200912191b4acf82ea81e5f9d0ce78b60` |
| `app/Validation/Rules/MaxRule.php` | 610 | `7520b30dcd9654a9b0f6bef8379a6d4892a47864b0d3c1bd0e790329a25ffbc2` |
| `app/Validation/Rules/MinRule.php` | 610 | `5b50c6174d9218323609be0acee41897ad4d0280069a61f4b7670ac017fcbdc1` |
| `app/Validation/Rules/NumericRule.php` | 445 | `b9b28d7547cdcfa5edc66ae3e7e8ca05e66cbc504090140607107ea9b6ed563d` |
| `app/Validation/Rules/RegexRule.php` | 537 | `3139794e2e83f2b3ec588daa26505cc1e5dc48ce35c049cc533581119218a15c` |
| `app/Validation/Rules/RuleInterface.php` | 270 | `b698114a1ca264a8a9c3ad258154839f3de27b10a1fefa0c365b9a83767376f3` |
| `app/Validation/Rules/UniqueRule.php` | 832 | `55edec072248f22bd8976bdadb03dd4b2b1dc1523a7e1824f3b3488441cb100c` |
| `app/Validation/Rules/UrlRule.php` | 490 | `f3d58e056e847b42d45a4b4e4c1c733bb82bdb5af3fdb66e8bae851c5fb26441` |
| `app/Validation/ValidationPresenceVerifierInterface.php` | 241 | `1023d41b3996522b7bfb623c3a9097fdda2865287f84ecb5ea6b00f94a828bbe` |
| `app/Validation/Validator.php` | 5628 | `c4c5fe7c1419bcbbd71fa7bb960607e767b52752002fb68ba5029d8f04609c5a` |
| `app/View/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `app/View/AssetManifest.php` | 1501 | `71fc42cca4f546efd3f99f2705aacd4c44c54080f8458b843b8fc66e5a5fb602` |
| `app/View/ComponentSlotEngine.php` | 716 | `f5140c06629ce3587540207d924da8f8c0ab95c45558633bb0c975a0727e4fde` |
| `app/View/Components/AbstractComponent.php` | 520 | `5bd61ebc331b50d15f8c9cd190ae493f1d9e08c9c1cfd5caf466f133aa757375` |
| `app/View/Components/AlertComponent.php` | 1246 | `69491941f44deace5ccd9b1cbdd816414074693d9b491fc50863a212e4b61489` |
| `app/View/Components/CardComponent.php` | 1972 | `a52517d17c57b69f9b4ab80287ffe3bcb4d6630ede03a41ce9b568d1294b9756` |
| `app/View/Components/ComponentInterface.php` | 448 | `7fe68b1d26575c31a5efc179360a1419023e97cfdf6c118aae046d758be53d22` |
| `app/View/Components/ComponentRegistry.php` | 2351 | `e9104451fc64b38b4f3dafab4e07714ab6536510d739f32eecf2008a3ea851ac` |
| `app/View/Components/DataTableComponent.php` | 3584 | `a0881f05421209e841eed464796802b34231bd4a69e8a0ce691348707391d7e2` |
| `app/View/Components/FooterComponent.php` | 1658 | `98e79f5a09fcbb7175ce18b31fbfb78a68086a01daf6bb695b3cfc3d345a45e7` |
| `app/View/Components/Form/ButtonComponent.php` | 1272 | `78168e73698632016666bf70a36e8529288f63d6a34830a4fd80439c72d45e86` |
| `app/View/Components/Form/InputComponent.php` | 1586 | `8bbedd00ea33b354ac349c69ebd1947359201a88ebd181d969f366d8274bebce` |
| `app/View/Components/Forum/CategoryListComponent.php` | 7226 | `96bbb04bb7c94a65cc55a2d0349d60ecb51a7fd7a7d075c1005949f68f6ae5ce` |
| `app/View/Components/Forum/PollWidgetComponent.php` | 2178 | `db1e1f78719fca6149759283166507fdaaec29e73f3961ff0769056ca806bf6d` |
| `app/View/Components/Forum/PostComponent.php` | 1756 | `4acb227f940b67f162cc42f030d86f72718608fc9bb121c8df137877b7291bec` |
| `app/View/Components/Forum/SearchBoxComponent.php` | 1836 | `e45ed867e72cc285d92ff95e5ba057f1a701a0c95cda78c23b42aed03180865f` |
| `app/View/Components/Forum/ThreadListComponent.php` | 6493 | `c58e21bfff0dffa260f101bb4f2d03aedb42626e691b19f5d2a046d63b02967e` |
| `app/View/Components/Forum/UserProfileCardComponent.php` | 2103 | `4f0b4a8e5c99475b30c5a7ac491f189352f0b06175a427144332007a85491df4` |
| `app/View/Components/HeroComponent.php` | 3129 | `05fc7ffc7baa137f7d06addb4c6f9cf1a9bf55a213cc3eab2aa1aa6fdbe4ca68` |
| `app/View/Components/NavbarComponent.php` | 2616 | `11ab4cb92cfbd78d8bf4f8e67bebeef5808c027f5462ffb6745b759f328877cc` |
| `app/View/Components/RichTextComponent.php` | 993 | `b46a6f9830423f032b2fadb4720c4f0f66d973cb486c6a8e4068a31caff2f6be` |
| `app/View/Components/SeoMetaComponent.php` | 1663 | `c026bdbecd11906eedcd3236aff762b6114c28c1adc54c0dc4b2feb6bb469ebb` |
| `app/View/Components/SidebarComponent.php` | 894 | `deeabd7fd33abe086eb8f8cc4f79ab3a1ca56d9b956b6b2f69117cda91ddeeed` |
| `app/View/DataBinding/CategoryDataProvider.php` | 1282 | `095b038b725af28452b8c38e25f65aa869d359515418c9461169e6fc1252b1fc` |
| `app/View/DataBinding/DataProviderInterface.php` | 198 | `c68d8c7f83774b7cf6a5177d1bc84e1fcb0842f659cbc8d086c06ac6a29ac862` |
| `app/View/DataBinding/ThreadDataProvider.php` | 1421 | `ece04eef65f6f336d21b43198d518360f48d59f1d994b69d293f1e5c2d5951ff` |
| `app/View/Editor/MarkdownEditorFormatter.php` | 718 | `e592ad26cb5b329938da77a0c8887befef31965b175796854daad2d1bd0a4037` |
| `app/View/Editor/RichEditorFormatterInterface.php` | 209 | `cb395893bb9284bf1561f4d34828929504dd1ac908a9c07aa93b4f1cbd9e93a8` |
| `app/View/Form/ThemeInputRenderer.php` | 8048 | `8e02c1bdbfa97d65a540dd433b2e8dc379f2ff474db5af5811f786a1dc931599` |
| `app/View/PageBuilder/LayoutManager.php` | 2770 | `4635fff30e1b34cecefa4a465862d4a6c3ba26e0c149ea0585d1faf855ea0557` |
| `app/View/PageBuilder/PageBuilderEngine.php` | 5607 | `c6a1fb748236d092dde1e31ff7ac31c810558be44b4e9896d437c3ef85133dc0` |
| `app/View/PageBuilder/PageBuilderRenderer.php` | 3278 | `9567e49c34b6bcf00bd89b0de85e2ca88a06be58575833f46d4506abcdb52b58` |
| `app/View/PageBuilder/Templates/FeaturesGridTemplate.php` | 2387 | `93199011a8a3283b6797d8b154d250cb17d83f8d87342eb02cfc534146726ff0` |
| `app/View/PageBuilder/Templates/HeroSectionTemplate.php` | 1664 | `950bb1473cdf8e06139d10b56f047627451aeeda2155b8dbc1553c44cf5dcbc1` |
| `app/View/PageBuilder/Templates/TemplateRegistry.php` | 1478 | `53f36a72ef65b5bf367ad665f7d4fc9ef697044556b9e1c55ab6d505391c32fd` |
| `app/View/ResponsivePicture.php` | 1382 | `836c86e498c0055181fbf6160450448b505766e8de50f16db3de5e68085b81cc` |
| `app/View/ShortcodeEngine.php` | 1400 | `bcc8109b048a414460180c7139df9c8e6743f28067f2e7c5097f514891467b44` |
| `app/View/SlotRegistry.php` | 3304 | `8468247a7bc44e0d17f1d5be54c9df09b5e5612ff0b56ad998c1a31177359914` |
| `app/View/TemplateEngine.php` | 2543 | `d7577b21a8b40e98e69c1e804724529b2624ec40bff758cbab809e6c4a3ead21` |
| `app/View/Theme/DisabledLicenseVerifier.php` | 242 | `6954dcf324727e329e4fdc508ffa75b9659195783a8d9ce3f8edf4848c7bd1b7` |
| `app/View/Theme/HeaderConfig.php` | 5249 | `284e873830ce3a953ad15d18e7a188c33faafc096d6ca24dc64d55cf2b19d8d8` |
| `app/View/Theme/LicenseVerifierInterface.php` | 172 | `68a746585f559560ff8b4f6c598d703122c658a534add4205f379adb1b55b09b` |
| `app/View/Theme/MarketplaceCatalogInterface.php` | 256 | `d68c5293cca58eb11299f8690f0620cf651f9a82417f4e4fe895422ff5f9f758` |
| `app/View/Theme/RemoteLicenseVerifier.php` | 1402 | `9e5ec98377c25b09c3436d04b38d6c430de2250a3078bfb77121802a035616be` |
| `app/View/Theme/RemoteMarketplaceClient.php` | 833 | `4cba64ab106494b73ea5fb9a9e3e2b9c0bd72cd8d7716ca5865cdead8c863e8c` |
| `app/View/Theme/StyleLoader.php` | 10604 | `3f5f01790c38cacc8c1fa7aa6e243ac12a9c07da6aff46fb3d76a06545060d4b` |
| `app/View/Theme/ThemeAssetEnqueuer.php` | 2197 | `e47ce19c946437d734f06b0bc76f519164c744398b50eab97657d2454654fd76` |
| `app/View/Theme/ThemeCompiler.php` | 1240 | `0d40fec6071bc6f27fed47de19715094d37b0163ced6cbfc522412ba8da42ec0` |
| `app/View/Theme/ThemeHookEngine.php` | 1252 | `e3e982b42b7c16c45b26d241d1b418789bc74665e211bbe121e6d0cef81cb167` |
| `app/View/Theme/ThemeInheritanceResolver.php` | 1033 | `7646caec0f88d3579350ef01f993d450a8a8e4811b8bb2c7891a93c215a3b086` |
| `app/View/Theme/ThemeLicensingEngine.php` | 2863 | `4981853a8b9a33a4e72ce2d567fcb1b728fd5a5c27d525e7c12813e53602a984` |
| `app/View/Theme/ThemeMarketplaceClient.php` | 2918 | `8967513e5978a33839f1133df32bf3663bc53a51b6463f7abc64e03c274c975b` |
| `app/View/Theme/ThemePackageInstaller.php` | 8253 | `b425c698f8819c2d8bdec3f78bd5a9cfda29fc2ac53918eb9ad1102e9bce0345` |
| `app/View/Theme/ThemePresetManager.php` | 2607 | `2bf909d0eba731f9ad291ea57ca0dd10f53b8b6b7d5e9af442bc99e47c357ca4` |
| `app/View/ThemeCustomizer.php` | 3054 | `436c1a5983b68906cdcd79c4d317cb803dc51f35cf4a4fc92f6e2c2fb2e75cb5` |
| `app/View/ThemeManager.php` | 3436 | `d711459668372dfa778b9c5844eb2013593381b58a989e2116031e9929b595d3` |
| `app/View/ViewModels/PostViewItem.php` | 1776 | `c80f1dbc0d91387aa648c9e2934511e8d3ce87e7a80ed89b2c7c048b0779bb6d` |
| `app/View/ViewModels/ThreadListItemView.php` | 2130 | `d89cf16dd92d14b8e2a25fcdc7c46fcb8e217e33867f84186819617a90ea756f` |
| `app/View/WidgetRegion.php` | 682 | `762afc404f3c976653f0c16e21261bd2b45a42ca89215fe8abc6ea88d8626156` |
| `app/Webhooks/WebhookDispatcher.php` | 5171 | `adf8bb6b1b459122ef9a92afc7551f1c878a0bc1b76b8b598d8a57955cf61a4b` |
| `app/Webhooks/WebhookTargetValidator.php` | 2280 | `897ef7be92df659cf1bc757c090e0c415f6a2d2e10fe6386597207a2b5b9d775` |
| `app/helpers.php` | 14646 | `0726bf39b9790c7d2a64edf289b1b7f3b31f4f3d4bd4edd9ea6b08bb69f1f8b4` |
| `bootstrap/app.php` | 3200 | `3d4ac19cf8aa07ba2d59af3db5af1109ccffb0b1b90a629a6be23aeb24732944` |
| `config/ai.php` | 1029 | `7fa8955cfa48ae6d39f2a36f5231dba19acdd60afc01db1e909611f4b307621a` |
| `config/api.php` | 281 | `e45598b11445b5acb9c233c8cb00e3872d84654a2f9ff90e7d4261f9107ad57f` |
| `config/app.php` | 426 | `f5b136c4e3ad1b8ed1347ab5a2a2c2e4fa293b396662ad249b09be7730a107f5` |
| `config/auth.php` | 462 | `175bb92a01b02831d3b4930046b881f38d93136a29928bd95787eb140910e824` |
| `config/broadcasting.php` | 612 | `567e8e11f3c7a9e674a919d63e4c9c2d4369c586a1a2618f2fe2589c1d761955` |
| `config/cache.php` | 500 | `8c1245b515f81f050cf8b2b4b46ecbf16d67698375a321a7225d3137e4e18016` |
| `config/cors.php` | 459 | `137faaf4384992900c7bcdc31a9295fa14de57fab756f6d543527e86bc451518` |
| `config/database.php` | 911 | `acc9a6842e1b5c60c3efc1977b9259844b24f023adbf825f5e6cab35589ee6b5` |
| `config/features.php` | 1313 | `d0662d268671d9b7d9beafa3314fe0f37ffc55b95881089469400712c0163b0d` |
| `config/filesystems.php` | 699 | `219018032dcf6d81d92adb8dc398ace82218ec6d41a5f9c7f53698d9e8af5a80` |
| `config/graphql.php` | 131 | `1453098bcb34cbe79344367d090caa698c531e537408ffe88b83a3deb52e72fe` |
| `config/localization.php` | 961 | `2bffeca89e8e8f3ff204ef1524663ea6d00b31ec80530ed4ba97fd99f6ff5470` |
| `config/logging.php` | 264 | `f86d9accc48cb771bbb7909dc16bc2cdd6e43482f3b07b6c0f928efda7a21bde` |
| `config/mail.php` | 593 | `f94273b0a95179f49c8855f2938072f7810dc1cf3ee62a54875a6132dc34e9b4` |
| `config/media.php` | 316 | `4878445ec37dfa2b971fadce058e57ecd20b616fc2155db5cc2305dfe82d86d7` |
| `config/modules.php` | 527 | `922b21766be1cefe14644278aa3245c475ea8fc2e2a7f4f4ab1f9c82cb4ca656` |
| `config/notifications.php` | 359 | `d6112ef25294aa74edbd142d943f5251d6a4f0f52508dee084f4284be1667103` |
| `config/providers.php` | 533 | `7402928aa08c7fb2c65d546b8b6d430cb9f6b89fba5d77c4c68583fdc64c3715` |
| `config/queue.php` | 850 | `a8cde8e88e6097dfa7c15fdc476accc1f809908ab51515a9eee90b9275a9caa7` |
| `config/search.php` | 389 | `0a64c6eae4d99bde95d0e88f3602add1f1106fac7cd87ffd54330a17c01f6f6d` |
| `config/security.php` | 1107 | `c36415b0b75ea6b2960c58f32031df38b69b4b21422362a701b1803b8ca28f04` |
| `config/tenancy.php` | 293 | `4c345179507609fbc69d6a1bcd16a70a34d1f17298f3f71d25706cd32a0e5fa5` |
| `database/database.sqlite` | 651264 | `d98df5fe86b5b06cd7ef23f05c010566f79d16aed2f53ac24adf201da138aec4` |
| `database/migration-checksums.php` | 10684 | `6f1af7c41ff3a1fca9a3b9a9746b45beb2bc4512857aeae701c2241e00502895` |
| `database/migrations/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `database/migrations/000_create_roles_table.php` | 749 | `33d9ad06b29cd306d50063fb411a8790e8ccdc7779167a59f00b8a199695c162` |
| `database/migrations/000b_create_permissions_table.php` | 656 | `d89c6f452e68049a7a6746f6c4d4ed796c0bd6c182b57b6ca3d7d68b45b02bff` |
| `database/migrations/000c_create_role_permissions_table.php` | 573 | `b0bb09f326f451b5bd64ece87e2e05702f83aed852487d4a5602e88311489a8f` |
| `database/migrations/001_create_users_table.php` | 1055 | `3dd1a33d9e569ceb3c3316ece8a5619e6f33bb365b437166bd16b50c9decf3ca` |
| `database/migrations/002_create_categories_table.php` | 1186 | `3034dc4fd1ecd91b5a4a9453ab6e15e41808c1c490b211d789e19db1c27528d1` |
| `database/migrations/003_create_threads_table.php` | 956 | `64f13a8e20623b301429544a6e776a36aee66b2e6bc00ffbc6d1924aaf0bd3b3` |
| `database/migrations/004_create_posts_table.php` | 736 | `2c7539b1d5cb16eb334a0910f9347e9f6b1d6a15acd66909ecf41bae195b1607` |
| `database/migrations/005_create_outbox_messages_table.php` | 679 | `b720e511211b7e0677af32ac2318efb74a16d26066225856c462869ccd16beaa` |
| `database/migrations/006_create_audit_logs_table.php` | 740 | `784e05dc37edc624c3d965f0cf23ec0fd41b11d7b875f73aadc0b6adbaec24a6` |
| `database/migrations/007_create_failed_jobs_table.php` | 582 | `471a0c0865d3ed55a157a560c5b373d3254d2dfa416e4697dbb00eb3c5d50b64` |
| `database/migrations/008_create_notifications_table.php` | 639 | `cb17b0920c8c4a2c7f65b23467a90c48bd7e6f8191f601429204a2e291c27435` |
| `database/migrations/009_create_reports_table.php` | 688 | `918e22e8773c81675c4d8e9719711fe8766bfa5fc2c0c9cfe3afbae0cf8ba6f6` |
| `database/migrations/010_create_personal_access_tokens_table.php` | 735 | `7a978908e34080a941aad8f0b89fab46af4d888fe853fe6bd524294a8356b931` |
| `database/migrations/011_create_webhooks_table.php` | 645 | `2f8570bb8437b8e60b6a3ee65a02a23df1e0cd5f169e294c2b350126b19e7fdf` |
| `database/migrations/012_create_polls_table.php` | 723 | `eca4cf64fe192ffcb7982bbd8b6ccfdf896f40cf4a2987f311149058dc989bbd` |
| `database/migrations/013_create_poll_options_table.php` | 565 | `097d0308dfd5fc52ae7686e285a1cc263012b9280533c34329e3e4dd8ae2da81` |
| `database/migrations/014_create_tags_table.php` | 727 | `9d51d4c737f365b1176dad7d3fad2e6fc9d29302a83c96e91ac66b4916a9e698` |
| `database/migrations/015_create_thread_tags_table.php` | 528 | `696c003da2e2ed6dd4e3e2071100d76a1925486f7a84791cacf295819b9a5b51` |
| `database/migrations/016_create_conversations_table.php` | 600 | `4b02269c269f81a0739187cda7ef31244de7a11baf25221629765a37d7e22429` |
| `database/migrations/017_create_conversation_messages_table.php` | 610 | `7131b1d71f504d39cd189e1e595a58070d6c974a6f585a94cc5f473e856de5ff` |
| `database/migrations/018_create_badges_table.php` | 673 | `7544daa7ac767f3e4b2f79941f8fe262b897b205bc28062c0f64b523bfe373ae` |
| `database/migrations/019_create_user_badges_table.php` | 574 | `eb1c333bc5b152e15eda6e9e809149e0a82349547631519bca2f7d9ee8cd33d6` |
| `database/migrations/020_create_notification_preferences_table.php` | 696 | `1c6620357977898b2637f2cba88b6262d76722e28d29f8e98d27939130690f42` |
| `database/migrations/021_create_votes_table.php` | 622 | `59b1ff695d5834cb6054d4a1ef3ac9683a73356d3461fac465dc25368eaf8164` |
| `database/migrations/022_create_bookmarks_table.php` | 572 | `2b0824bb97db96b374467441d7d968934f5d7e9f087edbcf6418d234c1100dd3` |
| `database/migrations/023_create_thread_subscriptions_table.php` | 594 | `dc48e819a695116c5a0b47f89deb937a8f7df38e7161e5c956c1bb689a773058` |
| `database/migrations/024_create_theme_customizations_table.php` | 903 | `9ced9c2665d3777d15730fbbe4530ebbbfadc6e97ad0d25ac2f118cd8ef30984` |
| `database/migrations/025_create_page_layouts_table.php` | 925 | `4908c8b7b10033bcaec54ee0991f342ce6cb3589cd64ab5f75a5d7cebbc506a0` |
| `database/migrations/026_create_layout_revisions_table.php` | 779 | `16e9e2be7ce0d1778742f0118bcd3b25dfdbf1c73128672451a0ac94d1266d77` |
| `database/migrations/027_create_password_resets_table.php` | 608 | `50d470ab9abc9b18586b90608006a5e57e54ccbee6032116bd68f19cf64c3720` |
| `database/migrations/028_add_performance_indexes.php` | 1215 | `28f95e4d0efcb203a8899eb70c6f072ab957485ea4b22134a3e9ce10042b14cb` |
| `database/migrations/029_create_system_settings_table.php` | 570 | `1289893d7baa6fa2dcf3ae607421b42918d7b54c9adc57abdbe4386e70e6d946` |
| `database/migrations/030_add_icon_layout_order_to_categories_table.php` | 792 | `0722e3f87f9e91a76de44e498f0513602a2b4dad9e0b4f50099bc451f03f95e6` |
| `database/migrations/031_add_demo_user_to_users_table.php` | 619 | `2fee20d984fdb50454eb1e9491433f991b9f011f45cb75fab6287c87325355e9` |
| `database/migrations/032_add_reputation_to_users_table.php` | 349 | `eaa46df291b3cacdeaf5690b62c246220353ccc13d64ad120160467c6bc3d75e` |
| `database/migrations/033_add_content_to_threads_table.php` | 334 | `9444375bb423b110d9ea03671b98d1b0f125c6332ea22d69ef1b17cbb4b12722` |
| `database/migrations/034_reconcile_roles_columns.php` | 977 | `9bb84cf9bc16fc0ac0c937ebd92da29a173ee5efd5b777c637d482c14aa66610` |
| `database/migrations/035_create_post_revisions_table.php` | 693 | `f3518806e4e62514fc3cf9d0f3688ee8f6dd0cff9735f36b9857f5658624a7ac` |
| `database/migrations/036_reconcile_personal_access_tokens_table.php` | 1375 | `65d94364321dc7dddcb0fb9a6d1d945d8767caec6e61ebf0ebc377af63f4c375` |
| `database/migrations/037_reconcile_conversation_messages_table.php` | 879 | `d65dc3fd965e0c954c0de79513b758419fffa15ac173b7a02baaecffb0c5fa1f` |
| `database/migrations/038_add_reconciled_indexes.php` | 935 | `f24ba84f27858aebaf25f6c3a32cd8779232a59cd4949c6010596d347e17742c` |
| `database/migrations/039_make_conversation_legacy_columns_nullable.php` | 2960 | `a3e5d6568ffa97225aa2f7ba4a1d2073a3b05b60abbcd8bb003dc5a2fdc6211a` |
| `database/migrations/040_reconcile_contract_indexes.php` | 935 | `f24ba84f27858aebaf25f6c3a32cd8779232a59cd4949c6010596d347e17742c` |
| `database/migrations/041_contract_personal_access_tokens_table.php` | 5059 | `5d7be8bb977d0c14b2239a15dd1b56e011c88b3bd3c53bf033131dbdc44c3731` |
| `database/migrations/042_create_user_two_factor_auth_table.php` | 947 | `a97c03fc0f3588be8687640807c7b658da83100cfa61773939a5dfdb41860fcb` |
| `database/migrations/043_create_thread_seo_metadata_table.php` | 1039 | `acadb3caf034a3cbd8b0c59c0dc8dfb1f8e798c45b6be4c0b75cc70eb46387aa` |
| `database/migrations/044_create_site_seo_settings_table.php` | 1331 | `0281ce4ceba4e52f3f8eb8577ae1a1e6a66dcc1137defd87cfccfbb1313d1fe0` |
| `database/migrations/045_create_oauth_identities_table.php` | 1031 | `15f7cf0900c78fdcb537001df3e1af7919cc50f39f1dbc21e8e4b67670a15c32` |
| `database/migrations/046_create_thread_prefixes_table.php` | 1894 | `0852720869f532443e57ecd25994589f41b1a8acb3f493d2828dbb8e0ef9a911` |
| `database/migrations/047_create_warning_system_tables.php` | 1312 | `40bdb24d3e20ebd715b0b92061dbf4b6d4af169b61207ab46080976f8e9f59b2` |
| `database/migrations/048_create_user_blocks_table.php` | 902 | `7c691b988a1db63909a65826b5a984f290520e073b91d73c4a0298cbd357d088` |
| `database/migrations/049_create_mal_profiles_table.php` | 998 | `93abb45e196b8027a93dbca7776f3636769428e11593d9753c901c511ba64d00` |
| `database/migrations/050_create_attachments_table.php` | 923 | `feab8871d576577b1e23f1921b7425f293cbc706d237b15917c9a8a5dba17e9e` |
| `database/migrations/051_create_custom_pages_table.php` | 1009 | `e71548bb7e748713f2170026ab4f55e991398437c11041539cb9740e5db51867` |
| `database/migrations/052_create_newsletter_tables.php` | 1370 | `c1ddfbaba416d17fe09279ac985f8f2577f5dc92d4149b604bb16c63cdcbf333` |
| `database/migrations/053_create_avatar_frames_table.php` | 1104 | `0f0e153da752bc4411c4fccbe3a5085c689eaef5d4ac0dd67ca214b8753e7593` |
| `database/migrations/054_create_thread_drafts_table.php` | 893 | `6f1331b99a1384847a2a17d1ba1d9c73777131b41c6ef918b2ba11ffd01dcb26` |
| `database/migrations/055_add_read_at_to_conversation_messages_table.php` | 370 | `c536c22048ef2c91af4d5d1ddde2662c45380129bf98cf7e05f8d16f4b5cda33` |
| `database/migrations/055_add_status_column_to_users_table.php` | 414 | `4c3c29edb37c43d34b6b4e8607872417961add2de37f6c94973da50fc5ada1fb` |
| `database/migrations/060_add_fulltext_indexes.php` | 1163 | `11aeeadb30b06658d20b5de806c15638c2623eb140b8ccb98571d8cfa7657fe4` |
| `database/migrations/062_add_is_active_to_categories_badges_tags.php` | 622 | `528a41db9269649f5cb410da6f9182aaa5ad76404ca1bfd4cd9b8b192e1c72f9` |
| `database/migrations/063_create_category_role_access_table.php` | 567 | `a3ea99c79c0092b9f4e3780f477074326ec06185aefec4107cca6ca074fb6968` |
| `database/migrations/064_add_access_type_to_categories_table.php` | 406 | `bb08b2a7067675fda1a9187fafb37aacc32e57cd262360d788604134b00d344d` |
| `database/migrations/065_add_image_to_categories_table.php` | 345 | `0d15b189ccff14faf879ee2535a91dcff01742be208868dafceddbb021a59750` |
| `database/migrations/066_create_daily_quests_table.php` | 700 | `8a0128d67b63d1b2666f354363f54030d95bc5586e685464d78d6d855c9bed21` |
| `database/migrations/067_create_user_quest_progress_table.php` | 813 | `f5f08968f1a01ab6dbe439df9ff9d4e4f96f48193dd557a67be83a25392995da` |
| `database/migrations/068_create_reputation_shop_items_table.php` | 706 | `fb91489d0cd84f26b6f8d2d6ecf61dcf1f4c9eb3fdd660c2a543d33c302e04af` |
| `database/migrations/069_create_reputation_purchases_table.php` | 748 | `ddd2331c74899acdd465d50cb8b11f3d904590bbd60e553248860db40bf83c80` |
| `database/migrations/070_create_user_streaks_table.php` | 649 | `c0949dcb660d2a0b3d0b11c7e6d8b4d065df9aef80f9e4d6edd84e0d8a84d479` |
| `database/migrations/071_create_search_query_logs_table.php` | 715 | `923aae84dd0b5d0f0767e8d2f96507a2bf2b0b0bb877a77ba2f06dd364e5d3af` |
| `database/migrations/072_create_security_enhancements_tables.php` | 1636 | `d4dfdeb2d113b25195febe7009952f9c3e661d86ecf3435d7e601208558b7d2d` |
| `database/migrations/073_add_digest_to_notification_preferences.php` | 767 | `99e61cee81f2db02b6fb2a3bbf6f86d2ef7ce726ebc2cdbcbfba22dc1bbe2f81` |
| `database/migrations/074_add_group_key_to_notifications_table.php` | 545 | `8a9e30fc1207ee174ec2451f836f45d7593792df247c02507616c743f0585be1` |
| `database/migrations/075_add_qa_mode_to_categories_table.php` | 367 | `aab0bba3b01ca2763238d5bf786858eea289eb5590869057ef039942876b0b84` |
| `database/migrations/076_extend_polls_table.php` | 816 | `b5af32229eeff20e5bb8854b34954bcf3e719a0497cd13d5d1ead2c3b8a8ada4` |
| `database/migrations/077_create_two_factor_recovery_codes_table.php` | 712 | `7a9b5a05c5b70b9e7403c6873602cfe1b0a89a0f41110ee9a62eb0ad52d02619` |
| `database/migrations/078_extend_user_security_sessions_table.php` | 553 | `0b2ff0d8c20090c689b153521e06cd46632e8e7e5dfaeab6dc200ab3886d0467` |
| `database/migrations/079_add_leaderboard_opt_out_to_users_table.php` | 375 | `bd4510e97c976f3df80e0160303758247d50215415f97c5cae5c6b3e0a18d4a2` |
| `database/migrations/080_create_tenants.php` | 705 | `f98a1ffad1749b378730f7e0bd2491b2206450b81c5a9f2bc3be1a13cb96d085` |
| `database/migrations/081_create_tenant_memberships.php` | 815 | `50a7b784b9b051da4d5bb634a9b767fc3bc43357bf225af852e0f213a79d6fbc` |
| `database/migrations/082_expand_tenant_scope.php` | 822 | `a209386ed34437372d4f94d580484489619d80b28d92fd113318aa526d30cd12` |
| `database/migrations/083_backfill_tenant_scope.php` | 2563 | `be46f3e21d637aad63a379ab91df5d2efc2888212aa233889856b8820b7782e8` |
| `database/migrations/084_contract_tenant_scope.php` | 2639 | `0942b702c339bbeab3d8f58c2649a0351b30eac5a51aaf816cb37cd98e1d1830` |
| `database/migrations/085_create_post_reactions.php` | 946 | `320740c9c491ee2f9af3bf9c964d17e426897d5fc765f8bac99a0795161c17d3` |
| `database/migrations/086_create_announcements_table.php` | 929 | `612860e30bd9d4e466c1a08de9dfb1211e79a627ad088631f24f4eca33def751` |
| `database/migrations/087_create_firewall_bans_table.php` | 606 | `da848f95ce644222c7834df506cff9827fcc8c26888a99d08204a530f1eaf10b` |
| `database/migrations/088_create_direct_messages_tables.php` | 1375 | `a7c21122b4a5667d19525e5325a21997ff626f6ea37bf84ae19f5bf3672c8a7a` |
| `database/migrations/089_create_ai_summaries_table.php` | 794 | `0cf507553152fe1a3854ddfa747e895cae16de93021e2d5f536456887ab934fe` |
| `database/migrations/090_add_is_private_to_threads_table.php` | 493 | `09b137a105f7baea625eeb4afcb72b80e2fdce4de485f68364961fe0e557820e` |
| `database/migrations/091_add_scope_to_theme_customizations.php` | 556 | `731c7624096602214cfe67092acf83e0597886d0bec84db41beaab628b15f9ac` |
| `database/migrations/092_create_translation_overrides_table.php` | 1141 | `4b2a4bc8b0e981f5b902c3daa282f5a73632c921d3942f079e8dd9e0676297b3` |
| `database/migrations/093_create_user_theme_preferences_table.php` | 921 | `757019b1f693c2aaf155e15632e6a858c798e640b94948c5e06be5cd58917026` |
| `database/migrations/094_upgrade_page_layouts_schema_v2.php` | 1182 | `c288d5ccd8633b8c8264d89cf9cdbc32da82648387bb21efe7224111377b677e` |
| `database/migrations/095_add_is_popular_to_categories_table.php` | 528 | `04ce980ccf1ef5501165e2ef3afa7b0e84d28b9ad072fd3ff87366f1f3bbb54f` |
| `database/migrations/2026_08_30_114301_new_migration.php` | 213 | `49ac2c8f5a9a16dea35f4306298b7cd409e5695ea12a442c0151a7fdf37bc85e` |
| `database/seed.php` | 982 | `171c5b5c91a8c35f6c0f57da2acd4235eeec1565cf07a3719e30226186fc5669` |
| `database/seeders/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `database/seeders/DatabaseSeeder.php` | 26204 | `01b5207611fe97f1534abe5b77f3aabe2570fc4f90069cc9359b969b7b15e4c8` |
| `docs/architecture.md` | 2405 | `b997f1dc636fb55ee7a854be026c8e1e707f615646d264631c84b179f31b70a9` |
| `docs/audit/ROLLBACK.sh` | 296 | `6c1100cc5854e654f6e2984c2b8aa544af5caa40506f93d31e617dee9374b245` |
| `docs/audit/VERIFICATION.txt` | 3636 | `ea31b4f65ea9fd5324ee84256bdfb3fa391aa4b6b6279ace13b467c5b5c248a7` |
| `docs/audit/manyakplan-uygulama-denetimi-ve-eksik-plan.diff` | 84600 | `56d9b3fb097f6f4ebf054e4b43ca5ae7028411959cbeca66c143bf743974af45` |
| `docs/audit/manyakplan-uygulama-denetimi-ve-eksik-plan.md` | 29828 | `d0f7576b3a16ca8dec2936d88f56fdf8e4fc82aa3f97e57aa9d7b264181eca71` |
| `docs/deployment.md` | 2864 | `a6e324ec8d5dd2eb93d44bcd2d98a33a55bb2d41377fd95d4c4706f739cd75d2` |
| `docs/openapi.yaml` | 47870 | `7fbf5a4d62d002b3ff4c25526efa8e587cfa2bff7d1ad9e54fa486c6992bf844` |
| `docs/performance/baseline-manifest.json` | 517 | `e16e1620ed10b46a50600ac2f082ba5d0a5fc4b3e3a325eb796e1977eb6d3daa` |
| `docs/roadmap/ozellik-ve-gelistirme-yol-haritasi.md` | 49653 | `f2db523c5c6e335f1db1d02c640629ee302183c2b7a71a1aeecf01dd25a6ec19` |
| `docs/runbooks/backup-restore.md` | 1652 | `d94d3de5354855b6272f3103ace83f91241e0a42d4bfce6bf86a514726a383e9` |
| `lang/de/admin.php` | 160 | `cebe2c1b56496d21c2027b0f7423b998ca524ad9d742d1eb1c40f4a7f4214ed4` |
| `lang/de/api.php` | 158 | `f1f1f75398f40b77cae5d9e010a6044636f6868325d7cf5b30d6b1fa8ee67c53` |
| `lang/de/audit.php` | 160 | `b2ebc539c891c3cf2824fd8c8ef5235cbc947406196c51b9e8c3a27d6e4b5a2f` |
| `lang/de/auth.php` | 159 | `f2d31d3a77c733fced60c9de3e86834abbd2f97f54668203cd451dd9056f9c79` |
| `lang/de/builder.php` | 162 | `d96ac446719c67ff3281e5f3c1a26db02c6a76ae71913af98b30f175bb8d733e` |
| `lang/de/cache.php` | 160 | `808910d4624af5df3ce2f51f81245afcfbfcaf1620d211ad13f75632cd3406b5` |
| `lang/de/cli.php` | 158 | `6f1d5e48e8d259e3a8c387ec58926c5d3b3487f06fabeba573c3d5365a972e84` |
| `lang/de/command_palette.php` | 170 | `40aebf39c03ab6ed8e2034f6cb421cb20607e76da9b08c8f6cc93c847049e770` |
| `lang/de/components.php` | 165 | `b5feec36fa9ee4c6f3b68df3e922414a1bffc4c3e6439882718f270020ddae9c` |
| `lang/de/console.php` | 162 | `c6741bd99c52d56997104608b2a3901d3773a60787e7ebbd76462e2b6b8bdb9b` |
| `lang/de/editor.php` | 161 | `7dc6d27b7f17797a771a1e499c2da0c5b56fd86ae94e33a8b52db23170eb382e` |
| `lang/de/errors.php` | 161 | `c4293da2f09c39388aba92d6359b32dc2791f3c3e018cc0331b3cc86dda9003b` |
| `lang/de/feeds.php` | 160 | `8775c7aa11e02ce94b6e15d6ca05ab465a48f36b5a9099ce1f99fb1c17a2ad8a` |
| `lang/de/gamification.php` | 167 | `3575d0c641a6ff1e05a35d0c5d5c1ba24081fe84929ce800e5bd3e468db00481` |
| `lang/de/hooks.php` | 160 | `4b46d43e8952e2c788cf42baca9550da90f13105f9d844e94caab17388f74f50` |
| `lang/de/mail.php` | 159 | `15837836180d1bf39bd09f7960d8fbf705ec76a92bf3264a7e1830ef17b014b0` |
| `lang/de/members.php` | 162 | `9bbd6f9abaad372d95f99491f4151c01b2edb1eea4459a27d8264ece622e584e` |
| `lang/de/messages.php` | 163 | `3b94bc50aa001f6bda47b1b13090428610fe11af5dff3ee3af9f1bfc36f3bbd6` |
| `lang/de/notifications.php` | 168 | `9d729c5cd6bc3f635099d1292438583bde76b9f3869fbe3d9eff4552c2d9e43a` |
| `lang/de/openapi.php` | 162 | `597a3bece3d8bdf20408d77b7cab582b9a014b374b1854fa24de839197f6c4b4` |
| `lang/de/permissions.php` | 166 | `d6beef9c952c49af8ea590cf272168838582ebf9a96bac52d5e7839c43db27e6` |
| `lang/de/plugins.php` | 162 | `11f4004c7e85518116ac8290c265078a05d2592549ff54599441aaf4cb7f3fbe` |
| `lang/de/polls.php` | 160 | `efd48dd459fe45fa6f56947de4218708057eae268cee322d1d08b1c75bd7fddc` |
| `lang/de/push.php` | 159 | `f3cfafe40416b56d06d39ab2e9fb4838063af4afcbb71bfc99e01b3bb5b9d77e` |
| `lang/de/qa.php` | 157 | `5e12c807b6890ea7ea9221ba9cb16516e7522919e11cae26a6444b0dcab9d6be` |
| `lang/de/queue.php` | 160 | `567efd0785bc6a3e8a87232aa518e15c424d1ac8c80602c80dc7e7762839a339` |
| `lang/de/rate_limit.php` | 165 | `039108278ba4c1148b422104f420afdcad1c4339c01e339837b8c28065a017c3` |
| `lang/de/reactions.php` | 164 | `e9cf757c56c2a322701731e1941863ce6ea9ff03322b50ac0afb6c3c0f9aab45` |
| `lang/de/routes.php` | 161 | `bd7fe98a88c09fbec66e9d9c9ff6977867da9cd60629a37ad4827e7c73e2c170` |
| `lang/de/search_engine.php` | 168 | `8a96f6a9e0bcb7c0d7e5e95dcf98d5a9741c63e7057beb47759e4aeeca7a04c7` |
| `lang/de/seed.php` | 159 | `762fe3c96d82e2e6fee5389e4727d0e8fb86996abdfd159337aef79c665e52c1` |
| `lang/de/seo.php` | 158 | `3fe5f3dd250f9ad3ebfc2b6366f00ec5c2937c3e4c23dc7c0e9e60d2be863cd9` |
| `lang/de/sessions.php` | 163 | `b9a999a337f131307fffa03816fda06c8b5d397d727637615cf726f4d132e302` |
| `lang/de/theme.php` | 160 | `ee1bb60209af89143be0a73203a6f869adab6bda5a2f06713a420e26c8bceabb` |
| `lang/de/threads.php` | 162 | `debbe5bbcf58db48cf09024b7b3d1a5b123502277c1d133e0567d242c822b4ef` |
| `lang/de/two_factor.php` | 165 | `37e490f55191bc157adca906edcf8c033ef0a41202c0ca6bd475fa4548d76ff6` |
| `lang/de/validation.php` | 165 | `6357091f7f4de55a414d6923761c91a0cda62fa3e3158c3c4cc5c051ea160994` |
| `lang/en/admin.php` | 160 | `908a85c8f37f2249c6cdcbfeb11ff9827eb713de86d958a898a64b1f08b595d1` |
| `lang/en/api.php` | 158 | `b6a1f6b816d05529d252cde91c291b8ea6f81ae81f5c378fbdc897d2d2bb8a15` |
| `lang/en/audit.php` | 160 | `ceb91355d64760f7c1fbed86a138e4cbd7206013cba0ee542b0d797badf901a0` |
| `lang/en/auth.php` | 159 | `66f9cb80d8fe0e471a38d468c3c57225a18ec0a2699859044b793f6d041d5f11` |
| `lang/en/builder.php` | 162 | `3eb669942c5695c9119651c5fc40e9835e303064ea0ce7740c8f042716069412` |
| `lang/en/cache.php` | 160 | `791f07766b936054db82bb763ac8bef3b8c81b584a1c39ccb81a65e5b62403da` |
| `lang/en/cli.php` | 158 | `fd0d1d535be968b5a715d364b4d1dee263cd9f324fb34dd80d8365d975edb9f9` |
| `lang/en/command_palette.php` | 170 | `e027368959783059d17fadfc229697bd1e92adf61e36f0b31f9a993858874124` |
| `lang/en/components.php` | 165 | `19879ae9ee7231042e97b7f93d067c68f89929ca75a6c24459b2ed0ae36e10e1` |
| `lang/en/console.php` | 162 | `14727d15d5bd0c466287b650d136dff62837e2630f780512fb57fee0c1957237` |
| `lang/en/editor.php` | 161 | `d557303d0b92029f4c93aab409fd7e3c991119769ccdda2872e4d9e73cfecaf0` |
| `lang/en/errors.php` | 161 | `ffb46bf561769706dc2305ded31396c131b723fce6c306759ad770d657e3cee6` |
| `lang/en/feeds.php` | 160 | `4994357466e0360865e572d6f4201d6cf50bdf51d9bf854fb614195ea29635b1` |
| `lang/en/gamification.php` | 167 | `caaf28a6970ea2c89d7dd87094b593fe9870d58501d2b1911d7b498da25ac0d6` |
| `lang/en/hooks.php` | 160 | `9aaacb700e54c1e6d7aecada7ae39f1d8a96a72680e4e487f82419662b0f47db` |
| `lang/en/mail.php` | 159 | `53f9e640d9ff6e215615c6ecf198efba6ec20cfef8c67d289c9e31cc2698d56c` |
| `lang/en/members.php` | 162 | `09b9f167f19ab8f2cf522969d66c51de713ab3284a3111b2550d7b28be882e59` |
| `lang/en/messages.php` | 163 | `cd70e26e61797ba2c50ba1392d8f5920e9ffbce068da77078367aa376d3ed60c` |
| `lang/en/notifications.php` | 168 | `8dff8b05c50d500f4afd66b8695a4d6c4d848f488441a6976057f180e5ef0fbd` |
| `lang/en/openapi.php` | 162 | `3b8a5c8ee150c64004c4853f2e0f793048dae3a9b25d2371d48cc6195622b7b4` |
| `lang/en/permissions.php` | 166 | `d94d368982f8e7456bd1004863de88346d4a728558e1b5aa2b805f00b144d521` |
| `lang/en/plugins.php` | 162 | `1f766fbfe116de4f5c281d32f1a881ae9441e16f0fad9b9c13f720b3c3d68279` |
| `lang/en/polls.php` | 160 | `1f463a0dd28bc20f480ad3f176d247d036621d02a479c8dbb1feb3cdee155adf` |
| `lang/en/push.php` | 159 | `1edeaf43e6ed5c497129837e6aa54321bedf0635789df3d5d41b20c3182e6ab9` |
| `lang/en/qa.php` | 157 | `94aafbf57ac98d41c0a7483a2aac78e936dc59f201e9236f4d9ae1556a3e7c36` |
| `lang/en/queue.php` | 160 | `1b9eb08d877b27edf4b57f9063c3d1432bd4de84f696f9a45e92a83b51fd1ce2` |
| `lang/en/rate_limit.php` | 165 | `bf78c207bb0a1b77b40f37f3b892783abf63ab8f3dc39571007cd0fc5aded5da` |
| `lang/en/reactions.php` | 164 | `0b18350a926c14ec80a465b8ec994c7aa0617ce1270c0f85716a6029903506f3` |
| `lang/en/routes.php` | 161 | `f9fae3a552670f2d67c9d1f218ced1916eac7675fab988a97f6eda47628db385` |
| `lang/en/search_engine.php` | 168 | `2984267a48d936e11301fd231c2c5c838c7427f566866469fb858fd24dcd0c63` |
| `lang/en/seed.php` | 159 | `c07473f621b255b57e15bda7d545dd75b7a75eae4be2b840bbb4abb5c5fdd043` |
| `lang/en/seo.php` | 158 | `ae20fbcdb2135cffe5ab6874f9b9db240e9d7b6a8fbd80fd9d6c77f1ab30da44` |
| `lang/en/sessions.php` | 163 | `213b604df2fa7c1e562245d3500dd8ba03e3f7d1f72eb42854aa8afa542f0db4` |
| `lang/en/theme.php` | 160 | `4496e4e63dd4a1182514bcab347eee0c41ee0ce740e10d3226747c530ee3e5b1` |
| `lang/en/threads.php` | 162 | `1e72b26dfaa2a7d74224a5993c94748638855704655cc25a800d83beae35ad01` |
| `lang/en/two_factor.php` | 165 | `2a7a5934685156fccee05f8af46c995f213251930498576537f0f07d77d8bd6b` |
| `lang/en/validation.php` | 165 | `9eb36bf51cda1d395a4ea4ed4d721a2c5f4d156d2df3d532d9722cf4f8010780` |
| `lang/tr/admin.php` | 160 | `76934ef2254311f74e5ec9642913e176bc118df1986b5d902289f3f680b3186c` |
| `lang/tr/api.php` | 158 | `3b0a437a4d2c4fcaf76674320adcc463f9cdb4ecb815a900bf355aef9c450e42` |
| `lang/tr/audit.php` | 160 | `1e1a051857a8440b6c51b8796665d868e224e16845427bfc0e3fd0e1621b5824` |
| `lang/tr/auth.php` | 159 | `b8c5e242a0b35c745b807a409c5e8fb72955c98bb72de5bbcd2d08324bf84b25` |
| `lang/tr/builder.php` | 162 | `0bdc532c4dd40e4a37bb0bc0a08fade886b24e6a248cea68ffc4598d89d59705` |
| `lang/tr/cache.php` | 160 | `1d03a03b43956c66dd4bdf6c923d64dcabf304988bd369d10f578953ca84a2ff` |
| `lang/tr/cli.php` | 158 | `6999170b8995cab8b9f1f7200801925ef18c011e51813a084eab3147270933e6` |
| `lang/tr/command_palette.php` | 170 | `aa02199dc0203e12407c843a69ecf486582b7dae942e162fbd96bd810c3d8ac3` |
| `lang/tr/components.php` | 165 | `e69097bc88669c0367310d04e87567b639c3fc4f6bc8ef2d217ae670961400c0` |
| `lang/tr/console.php` | 162 | `34807538f8ef0c738cbecd82b1ce95cb7ae29dee85e4a0282f48d316244a2559` |
| `lang/tr/editor.php` | 161 | `e4835a6204eeb7beb5cdf2f48f90959b34f262dd32a5a6df8db996f111dcdbe1` |
| `lang/tr/errors.php` | 161 | `4bedb8d858b2f227d3f3979c3686f22e9950d4f38aa8bfb76a10298e372f108f` |
| `lang/tr/feeds.php` | 160 | `5307da9cf4c2d616a27ee932bc808de5556e3f175c9aef894c5aca70323fc95f` |
| `lang/tr/gamification.php` | 167 | `d82c3b7a2683056b49fa4dd1be353aa1077ee70f9c546d4fd83a886ceba46d10` |
| `lang/tr/hooks.php` | 160 | `70ba4dbd589db142368945cbea8c179ae19a96609fb672e776c1e6416931055b` |
| `lang/tr/mail.php` | 159 | `c209ce21235787ddedb86830411a249c8932dfaf5d8463b2a739fbde47794315` |
| `lang/tr/members.php` | 162 | `80a38d9378510aad6452140eedb793b4d03fb5a8423b2dcee7b97e79034b5240` |
| `lang/tr/messages.php` | 163 | `34b56a8c5cd2d92e9b628132f7dbd3088ea8297d7e2d38e664df6783aac51c47` |
| `lang/tr/notifications.php` | 168 | `eb26df103ec686ad94673dc98eb718bfbfe78d0c6d3fa21a0c9e86177a3f8c56` |
| `lang/tr/openapi.php` | 162 | `a32e636d003a9faa71415bffa32ac81abb739de82989e023bcdc6b6c897429db` |
| `lang/tr/permissions.php` | 166 | `03ff92789517536d4aadec03f4d4ca56303f40f6278da04b53f16a1593b0b27c` |
| `lang/tr/plugins.php` | 162 | `8fd5176e4c88e5c561679bb31d38af50bf9b33dc763b483f1a8b67da1ec61684` |
| `lang/tr/polls.php` | 160 | `787d8e7295df2860c95086be4de3dace40cf52b2248eb74be139d2b313047e96` |
| `lang/tr/push.php` | 159 | `5117b2456ee20641f4d0da98eb6ae3b9a6f491afbd40037cf01771024bf44da4` |
| `lang/tr/qa.php` | 157 | `c259020639309d19f82ad1086b26f8ad04deba9f50df164aa0bbb23c9b1b9cbd` |
| `lang/tr/queue.php` | 160 | `024fd1d83d3776ba989694af8956d5f1336df7d33bddb03d04faa805df8cf33e` |
| `lang/tr/rate_limit.php` | 165 | `0a8ae2da96fe7cb5219140813d77dad7d655b3b2b1851b4fe0e903e6e053cebc` |
| `lang/tr/reactions.php` | 164 | `98aec2da45ec601461d8f0a7ed1790e3806ece88b8191640f769b92169f2a1be` |
| `lang/tr/routes.php` | 161 | `c24deb13fec220633fab49e4ee5c9292625f14f00d8257a5e408524fbda8b2f1` |
| `lang/tr/search_engine.php` | 168 | `c1d77b4461ae970ed2fcff4eae93fa3dbfd338a6c87b4dbe8bace3f2ed585397` |
| `lang/tr/seed.php` | 159 | `803288ffb7920ebc8f85d2b91f97c0edcb761570ae4daeb9514c2c4e0d228484` |
| `lang/tr/seo.php` | 158 | `6c136d1575e25a0848b50b88f60472ddae1d8a885477716e23a0b7c401048a51` |
| `lang/tr/sessions.php` | 163 | `1ab2251e9db2ed2c23a152a1c42c3e2fa9810d49839af1c3f25846892602bc8b` |
| `lang/tr/theme.php` | 160 | `8170f75f1a23cefe3acb63dad1c855815a4a569cdbf86b00424b2bb0779dc46e` |
| `lang/tr/threads.php` | 162 | `42eeceb06b6721fe6ff07308834e84e4fc66daf1d8831891fc38dad65a6c2938` |
| `lang/tr/two_factor.php` | 165 | `6f1b9c0de37a84475cd5c7bde7e282bc4470c3224f7f81289b56a0bc2dd1b019` |
| `lang/tr/validation.php` | 165 | `2d25beefa71551f49e23ee807697b56c49000962c232a2add414415b1c97a8cc` |
| `plugins/SampleAnnouncement/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `plugins/SampleAnnouncement/AnnouncementPlugin.php` | 1046 | `3453db8cb2fca7307107cf4a37da66045a5d3930ad14541600a56302d2afc645` |
| `resources/assets/css/admin-forms.css` | 4464 | `80b5e2dfb0b7b1e74381b00b3b7adff9c62d29c126aa1ffcb15f34f28f3a516a` |
| `resources/assets/css/admin-layout.css` | 1278 | `1093b106ecb9a28fe7db8db8e11a2f3562dfa8d5588306aac1272651fc50c0d9` |
| `resources/assets/css/admin-modules.css` | 507 | `a2f96e3ec4440c9f57cb3694a0a78a735443713a93ccd0ad57742afc16b39537` |
| `resources/assets/css/admin-roles.css` | 8969 | `3c4317a39ab0a860caeb0541c3e97e5b41bcaf3d8784a760a140e85163e5f672` |
| `resources/assets/css/admin-search.css` | 872 | `5308ebca46ef5817677f680e5b7299b35d3ac94dc0a57ab1aee5ebf460d36676` |
| `resources/assets/css/admin-tables.css` | 678 | `df1d2ef4166f32e439442f40b23a09740b561ecc0f79983f52247255f75ec5b4` |
| `resources/assets/css/admin-theme-customizer.css` | 883 | `d9c367eab06274c9f94c10c8520e7a2f38d5cc1bbf817c00f46faf5d9f49fda2` |
| `resources/assets/css/admin-tokens.css` | 4685 | `6e74f6c72fdbd217d65705bbe73cb611bed54c2484229e289d7609e3ea104495` |
| `resources/assets/css/admin-uploads.css` | 346 | `bdffd6f50956ef074efa497371133e1606a0658b20f406ed79ab77a1a643b5bd` |
| `resources/assets/css/admin.css` | 44104 | `19ea362972dd9c675062874bc55e33abf043bed20467379863f7adf96bfb308b` |
| `resources/assets/css/error-page.css` | 9434 | `0dc7e46e8779dd8d715b894337a774b4535a48df94c6b0631facc3cac66b3444` |
| `resources/assets/css/table-bulk.css` | 2851 | `3b46bdbda97a81c18ba58a9e851fad72ba169969f4894541c7f166b3b7d5afb5` |
| `resources/assets/css/tailwind-input.css` | 59 | `cc1a7ad0d019ddb1d32d0ecb588ba0ac26ce41d8625dd6c366348b25f83a28ec` |
| `resources/assets/css/tailwind.css` | 66065 | `5a2f54f3ec68640d2ac7964d0bcf87b3a290acd7dfd06e6e59b79115af508a89` |
| `resources/assets/css/theme-default.min.css` | 126 | `0bd48d955a406e0eaca78d750af38d3140e945564a66fe63e06f042211b575e7` |
| `resources/assets/css/ui-framework.css` | 14128 | `341af5add621f48105dee147afc87c6c6a69b0089ee48a6b57041216d5cce7c7` |
| `resources/assets/js/admin-categories.js` | 7196 | `69bc691def49fe91452f1ddd957775440795aff4732ba0018d370bd9d7435d42` |
| `resources/assets/js/admin-category-reorder.js` | 2083 | `58e65577f26bb7dd2114365e7a76669a7becb61ddce4bfb3003ce1b384411238` |
| `resources/assets/js/admin-custom-select.js` | 27341 | `4c17f1b2f6dbe1cfd79b54a4cb35c3409e14385f3d93f6c6ed63201697d961ee` |
| `resources/assets/js/admin-header-popovers.js` | 15160 | `51f375fb31acaadc850a0c11fc5626e89a69d3051d1643ed07ee1d14bc0e7588` |
| `resources/assets/js/admin-login.js` | 3423 | `94b5aa0e89248f5e072fb77708116b520b0d1c507348899d47b55db24918b25e` |
| `resources/assets/js/admin-roles.js` | 13248 | `c389c2bed7d5e1e083a850c6d2bd44b0142df0516a6a756bb5e09eb3c3cbf8f3` |
| `resources/assets/js/admin-search.js` | 7415 | `ebed13da431c6a7edcdefcd1350168f5307bae219c8d67d48a4b41b3833576cc` |
| `resources/assets/js/admin-sidebar.js` | 3338 | `18027e891b15b9376c7f3bd2c708623fa8ff25afdb091c02be63d775c49874cc` |
| `resources/assets/js/admin-table-export.js` | 7501 | `1d63bb22de10bd066ddc81f831fe3ff96ceb36e0097c3311ff7fc2eadf3a019c` |
| `resources/assets/js/admin-theme-bootstrap.js` | 2093 | `16cfc9c1ffb275189fd03f7ffa78ccf24162e2c5e9a34459c6d727e3f615ebed` |
| `resources/assets/js/admin-theme-customizer.js` | 6806 | `0b5c7eb4543ea8dd7ec16a180ac4fe11f4ba6253ec0503c524ca93f4be1c4160` |
| `resources/assets/js/admin-topics.js` | 8832 | `ba44d12219ba3bf010822e8ef38144deab036880a4f446d9c3af6b979689c1db` |
| `resources/assets/js/admin-upload-fields.js` | 5673 | `b44f5e83aeb54de86c03d8370c68036fca6643fbc1932caaa1d6b3aa7cf6daea` |
| `resources/assets/js/admin-utils.js` | 3386 | `ce7a7d846f7fa5c80b3ef1c77b7818fb48ad278fac4152c334a5cc7ab3ca5479` |
| `resources/assets/js/admin.js` | 40906 | `045d3dd928b420521680680cfc642dcffbdb1038672eca49a2533e3ad16b50a1` |
| `resources/assets/js/analytics-dashboard.js` | 2493 | `0ee26ec15e4278245f9341836c4df7fe971edf812379e8466978407b5e266aac` |
| `resources/assets/js/badge-designer.js` | 31797 | `4df27d42ebe6ae1c4dcc11082223c358dae0a99f7106aacf72c66a0befe882f1` |
| `resources/assets/js/csp-style-registry.js` | 2720 | `1f15e92468d83314cc974d9e603f2eb5b29d2699de69c806e09b172aae88fc85` |
| `resources/assets/js/error-page.js` | 14776 | `8dd01241c6610b4c04762b4d785109ad319a54b336553f0b67eee326d45374f6` |
| `resources/assets/js/header.js` | 707 | `7179724f7a37e15991a09da8c738e6a1c0e06e09ee6365f907a9865e14e1a0a3` |
| `resources/assets/js/htmx-extensions.js` | 619 | `68c8b1dba5625175efc3137cd4e2870102b67bda4f77d39934372dfa6a706c73` |
| `resources/assets/js/live-interactions.js` | 7831 | `9a3627a0e6d8641f5d6d6e156de67f87f877c4deb16d2db5183a16562c369ef5` |
| `resources/assets/js/pwa.js` | 1087 | `7b8dc72f0273fbb200fad25b07538e602947bc32ff2f47163ee98a2944653302` |
| `resources/assets/js/spa-navigation.js` | 1824 | `4adc2de6505524a6068e7a1aa22755434961c28398dcfd844caf627021bb1380` |
| `resources/assets/js/table-bulk.js` | 26217 | `619aa3287458b8e781f7b865a275bd4afb45b310d2c4dd177b88688672fde986` |
| `resources/assets/js/tailwind-config.js` | 1043 | `585ed57f8aa6f28c84498a20dd5a58a69bd79c3821e6a0c9e0b71b4155962656` |
| `resources/assets/js/theme-customizer.js` | 9146 | `08af619c858c0b00c7e73b3893a1f662c3a75a590fa28a32de47c187dad8b0c7` |
| `resources/assets/js/threads-form.js` | 10426 | `3539bd72cb88b558469793ec17bdf596a8f293141c1fdedb56c8ebe41d42eac9` |
| `routes/api.php` | 573 | `47b0e618a39bf456811e1d34da4eb2a6842d0f7303a067344fae0c777b1a0a6b` |
| `routes/route_registry.php` | 123 | `ff235512b99c1bc8ff66f2bb9cb0adbd439ebc9f1778f656b229ef890157bbbd` |
| `routes/web.php` | 499 | `37b798900420fdadc08f1256510777d334b787613f72b1f7ef54b8e139d22090` |
| `tests/Architecture/AdminControllerBoundaryTest.php` | 45152 | `2f3e144fe7a78f74a0dcf6833672756cedb84e2ebf8674f4c0c55366e51fb123` |
| `tests/Architecture/AdminCsrfFormContractTest.php` | 1426 | `b191636f1f98004d2d3f96d74311647aff38ceffa4f6bcae62875bd0c9e18a6e` |
| `tests/Architecture/AdminDomXssProtectionTest.php` | 5334 | `db1a80a4133bbb0704e2410c02db05e6b4972b2fa0ff2b9b2593db4e51e57afa` |
| `tests/Architecture/AdminNavigationContractTest.php` | 1385 | `8cad9569bfc638167c06857a47d3014aa650b8ba7c9f6cd9e03a59a222f0dfcd` |
| `tests/Architecture/AdminRoutePermissionCoverageTest.php` | 900 | `682502d25e09cb2b5dc7769cad5275fcb09fecb1f866adfe9ef397e91cea4995` |
| `tests/Architecture/ArchitectureBoundaryPolicyTest.php` | 3033 | `b67050523ee6d53e4d033c99e271636f5857d39bca4d96976f5e8e554fe48cf5` |
| `tests/Architecture/AssetManifestAndCspTest.php` | 3568 | `b637852aa0efcd5fb87ee8206eba7f6f4b3f9045df0b5977be0e6cdb098d30fc` |
| `tests/Architecture/ControllerPersistenceBoundaryTest.php` | 1076 | `d31dcd6c9917bf6f98506141f7691d261a7c6e198bbe24b57cac1120301b54d3` |
| `tests/Architecture/DestructiveRouteMethodContractTest.php` | 801 | `a628b3eb87f994bfd193cfe0452525419f9d152d4eab8df6765ce764481d8364` |
| `tests/Architecture/EntityMagicMethodPolicyTest.php` | 1016 | `e0b65053609faf21ff14003272e10620a172b65398dce0ece91f5472edc96427` |
| `tests/Architecture/EscapedTranslationRenderingTest.php` | 879 | `664cf6950ea5fc154e88e8f6185e08f18d17b923c610ee4494d7a4f58e96dab4` |
| `tests/Architecture/FeatureFlagArchitectureTest.php` | 1413 | `e2605563936413541702e2905c9e6adeec88efe2dd934a9fd7619752c0e869d1` |
| `tests/Architecture/FeatureSnapshotParityTest.php` | 2265 | `d935242c730bf00f282228f45151d063460b2e8bfa53294e900044e6e2f7d9c5` |
| `tests/Architecture/FrontendBehaviorPolicyTest.php` | 4572 | `9a33525928a813b379730bc97fabd1fb883bed6734fd3eed9650ab4fb2e922f9` |
| `tests/Architecture/LayerDependencyAndExceptionPolicyTest.php` | 2795 | `7256da9f04010d7ab9feca47c94b94d685ef4cd8c976e3b1eaf4670de9aa633f` |
| `tests/Architecture/MigrationHistoryImmutabilityTest.php` | 587 | `113454c155e8e3a942b160bcab8a4176cca1bcf5f26c1b5436a10f43f686d20f` |
| `tests/Architecture/NoFirstPartyCommentsTest.php` | 2766 | `dc0a8395bb3a115ebca762d1db5368ab75cef9c98dfdd69081dc1665749083d7` |
| `tests/Architecture/NoUserVisibleHardcodedTextTest.php` | 4592 | `7e6069e658daf69e3565bb431ff551c7dea7827e07144533123570ccd6b919b7` |
| `tests/Architecture/PerformanceQueryCountTest.php` | 7177 | `ea78edaa4bff24d73671eb70c7c1192bd1be4f997d64a434b0170172a5c08ff3` |
| `tests/Architecture/PluginViewOwnershipTest.php` | 3823 | `3de24902f66eab9d9dcae9faefaa99c79b829ae16a044c0af1c7fad3e8a846de` |
| `tests/Architecture/ProductionAdapterPolicyTest.php` | 2703 | `3b2dde48f24a471194176345a004dcf60bb44d08c5786f854e4a410537bacda4` |
| `tests/Architecture/RawSqlAllowlistTest.php` | 2334 | `a8eec7045df6422035ad56fcf82e9402f0c6077b9d00d07e4990fd8c4894dd00` |
| `tests/Architecture/RepositoryBindingCoverageTest.php` | 2563 | `e6405edd9b122ffcc699e604383ca481fed3762cfe450e8b0384440b828b8cbe` |
| `tests/Architecture/RouteRegistryContractTest.php` | 2118 | `32d14b58bd578e76b2e450e9851e9c2d30edf68c696ceb219ba15c64e4eab8bb` |
| `tests/Architecture/SilentCatchPolicyTest.php` | 1976 | `a2c9d0d7b5f868acb97a9d3838269f21a16d1838786a3f01ba1bcdc64e87f2e9` |
| `tests/Architecture/StrictTypesCoverageTest.php` | 1054 | `9986ea559fa1bcea349cf6ea124bbd64c6740df4f2683e47a738e6e2e52d3d95` |
| `tests/Architecture/SweetAlertDatasetContractTest.php` | 2622 | `099c16bd206ae517622e201ef2a665200f5f9ade8860594cddf7440ab4bfadf6` |
| `tests/Architecture/TranslationCatalogParityTest.php` | 1326 | `4dad65de0214ee64915b631467074f557c44b590795bfc0121237bc9c4f9d90a` |
| `tests/Architecture/TranslationPlaceholderParityTest.php` | 1833 | `e9f8e280ccd6ba3c6ce549f073dd81700c24f972675eea99d8ffb3cfb48d1147` |
| `tests/Architecture/TranslationUsageExistsTest.php` | 1573 | `43f11df47f336e6911c630d026733c33b1298b78fdcff0860ef11e602511fa16` |
| `tests/Architecture/UnitTestIsolationTest.php` | 1053 | `26894bbee51ec24f89b879c98e9ff688be8be060f2d67a523ca0f432eb2e4514` |
| `tests/Architecture/WebCqrsBoundaryTest.php` | 1514 | `9c71e1b0fd5882ec8509ca721cc19de86b06de0fad34416565a331ba6d870208` |
| `tests/E2E/forum-flow.spec.js` | 1119 | `e49665921570cb513b100ab11f950af00f5faad802c04a6195f447c6fb202863` |
| `tests/E2E/manifest-coverage.spec.js` | 976 | `e0f68f6dfabfc0b3e653314e75bfe52605fbc3af6169bd3e9f7f209ce8a05904` |
| `tests/E2E/pages/admin-builder.spec.js` | 463 | `0ec2e02f469dc6628c3087470c50fa423075ebf0ddea7fe06de12899c20ae3c7` |
| `tests/E2E/pages/admin-customizer.spec.js` | 8244 | `2c0ac766712fb0237d8328741e443d3ab5c0e63327daaa2d8c34b884ff2accbd` |
| `tests/E2E/pages/auth.spec.js` | 1340 | `68dbc178169bb7f62f1c05ce955a70edb77750436ba5b98cff533c23a6218e0a` |
| `tests/E2E/pages/forum-index.spec.js` | 438 | `cb641e4d04939f5d4095c2e1ffb882f67c674eaadb246aa460b2f4f4a7f3e55f` |
| `tests/E2E/pages/home.spec.js` | 660 | `a9002080ed1de3c0f9507d133099505590069e8d61d48abb04b1291726ee09da` |
| `tests/E2E/pages/thread-list.spec.js` | 605 | `db6c89650b93f6e4e22ef538d944c2918ec48f81daa9853a7fa1834a54663385` |
| `tests/E2E/pages/thread-view.spec.js` | 940 | `a801d84bebf54fa6dc4072bd2ca43fcbf2f945106230c43fa666dd7ec88b9c9e` |
| `tests/Feature/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `tests/Feature/ControllersExhaustiveTest.php` | 5185 | `4f9165508ca9bf3ae91134c603d54bc141ac45cd1c1f9a4e31c5e5062a8d8400` |
| `tests/Feature/EnterpriseModulesTest.php` | 4994 | `6600f6767c117b3b6d9cdfa8f13b0ad3c46af76004a011bb64e4a2c81165a933` |
| `tests/Feature/ExhaustiveCategoryAndTopicFeaturesTest.php` | 16917 | `85e05cae95d4652cb06098d44fc7ef48e63d602865de551d263bda80a54ef3fb` |
| `tests/Feature/FeedControllerTest.php` | 3595 | `28d005f780af49fa176afe8506849b8d534aecd065683a1da834294343140e99` |
| `tests/Feature/GraphQLDisabledFlagTest.php` | 1031 | `9ce75572d1e865a21971d3a82a82bb9034e9929dd5d632d07c770177650eaf8b` |
| `tests/Feature/HreflangParityTest.php` | 1651 | `59ac54d94df2b058bd620e9b9e1cef22e65308aa7e3377b7cd099642c45fb8e5` |
| `tests/Feature/LeaderboardPrivacyTest.php` | 2652 | `baee4902b537bd0c281312dcaafc00f2c9c33bcec9dfbe9ee4c3e90e61481ee7` |
| `tests/Feature/NotificationCenterTest.php` | 3905 | `ddad8afef1cfb2ab6146a45b29fe0b7d608ab7e8d4f3a3b5f0273bc79f14f86a` |
| `tests/Feature/PollAdvancedFeaturesTest.php` | 3449 | `bdf1fb1de665eb80ce4d0c7786caa119dbc3baffa9c4992836331cd3a1e5f75f` |
| `tests/Feature/PollRevoteTest.php` | 3665 | `9656de98cc71f85822f5a91352fe9d812efc3bbdb687248969f0c6b00d810842` |
| `tests/Feature/PostReactionTest.php` | 9631 | `0110bf1ad2f66f896f4317ce66223d490625006514f4459d3935e4ea9cb78269` |
| `tests/Feature/QaModeCategoryTest.php` | 1963 | `185cd997bce72f785d02a57039f9ae60ea7b42ede92113cf59495f6f905a5155` |
| `tests/Feature/QuestProgressionTest.php` | 2678 | `22c50642f8232acb312b55e5ed8254d31370e60d0e4e0e7dc793c0a717562f27` |
| `tests/Feature/RealtimeDisabledFlagTest.php` | 1738 | `8306861bec34a3f35585f3925b4956df06651734600afd5b3454e81641fbd093` |
| `tests/Feature/RecoveryCodeLoginTest.php` | 1641 | `31acd0e80a03647a62aa91c6ac2c49ce3fad1d89134af15745d04bd44bf407b8` |
| `tests/Feature/ReputationShopPurchaseTest.php` | 3310 | `670e12a611725f1a24ddf054b28df654364a1abf1fb4f4437f433bb70bd4c4b5` |
| `tests/Feature/SitemapShardingTest.php` | 2108 | `848e436f951a975b6d797be2e016753270118dfc32b7421dd802d00222289e22` |
| `tests/Feature/TenantIsolationTest.php` | 2261 | `5b15d862ae3416634222234a44a15b6d19b68c533f9088801e37da2d9b4fe723` |
| `tests/Feature/UserSessionManagementTest.php` | 3910 | `d1c991bfb671f38d1ccaa3b72713ff03d8236c95b8e98ee79c9cbca749268267` |
| `tests/Fixtures/FailingFixture.php` | 226 | `0a85f266be50b469d9f98827be0ac30b5448f985abe008b17050092946802939` |
| `tests/Fixtures/HttpClientFake.php` | 956 | `dfbd99aa4901593b7b77793dc7c32c33f709c6658075765015c660d675e36516` |
| `tests/Fixtures/LicenseVerifierFake.php` | 368 | `6526e524e10921c7ce707187f1aeb4299af0038c4327addaec38795b36f15436` |
| `tests/Fixtures/MailTransportFake.php` | 589 | `ff54e69a8f7f2dc2b785346a898bd75d705f6df216076285cb8673fb035a06b9` |
| `tests/Fixtures/MailerFake.php` | 461 | `6ba9b41b4381c538bb061bbc89b7a1b00821123e60dd72831c05f73aadccbc08` |
| `tests/Fixtures/PrincipalAuthorizationFake.php` | 665 | `807181e83fefd2f02a6c86482683bd07d980e2868f2cda906beddad45af8016d` |
| `tests/Fixtures/QueueProbeJob.php` | 232 | `887241580519f221679d01808c67ac0a0bd689736766c919d7aff3e884b8965b` |
| `tests/Fixtures/SampleRouteState.php` | 154 | `c744f068b297511b9d15bb99201c774f8cdfd2520b66930f0f92a3a2c523ac37` |
| `tests/Fixtures/hardcoded_text_allowlist.php` | 442 | `fbea372887ffe0bf22115852ab475a2dc848004150084248a3126e824cbc0c7e` |
| `tests/Fixtures/snapshots/route_snapshot.json` | 204041 | `b5cf538add7bc592314567905b349b8438a60ae871e17c696c8817a52427a9ad` |
| `tests/Fixtures/snapshots/translation_snapshot.json` | 526393 | `8114500f877afdcd51b1e4f93249a5f9c08d20f166e8b9d7e18669bb9a6ad243` |
| `tests/Fixtures/snapshots/url_snapshot.json` | 76597 | `a1bef7acf2ef4ce140a601531857ed0ff7d863a1fdc4a694b90f9c5c77b88d01` |
| `tests/Frontend/admin-theme-customizer.test.js` | 4260 | `78f97c656a4a8105d98a0a1af694dc2b6cf8d163fcab0f4f9b073fb7892d8040` |
| `tests/Frontend/htmx-extensions.test.js` | 1768 | `283dd7ecc9d1c4b8480a95be3fd1c5a820a8b0c90e484a0d2db2f3f23751ff82` |
| `tests/Frontend/live-interactions.test.js` | 3384 | `7ad69dab60a82d87d233eb170de4ed63d1f3bc4b49b075de6cb81fba9aa14338` |
| `tests/Integration/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `tests/Integration/AdminBulkActionsTest.php` | 3620 | `78b309e307d6e337970e00b22b6e8eb8630f003c727c1efb232187d4caf2dd11` |
| `tests/Integration/AdminControllersTest.php` | 6402 | `c0779097ab779bd34dfc63009f7a0a423f8f23d09d078d86ca0f63e10667360d` |
| `tests/Integration/AdminCustomPageTest.php` | 1379 | `df00e415475853936ae8d6bd4982d244d3c75c0025ce4f47fcd7aaa8f1d1a1d9` |
| `tests/Integration/AdminEnhancedModulesTest.php` | 14122 | `a6852e57b1307ea1423c4cdc0b66825e43b202b65895275512040e2f0816e99b` |
| `tests/Integration/AdminNewModulesTest.php` | 21146 | `7393804eac5d1bfa6cb72ccb930067e55acacd797d615a00b2f9d027ef238302` |
| `tests/Integration/AdminPanelComponentsTest.php` | 14733 | `a95fbf8a51020d64099c18190d1df6046e9a755ca7c63d81fbd8224050b4b202` |
| `tests/Integration/AdminPluginControllerTest.php` | 4904 | `712d84d1a4c617152f283796af1f009b74a9466bc22f518088b66e2ef78dd4b3` |
| `tests/Integration/AdminPrefixControllerIconTest.php` | 841 | `0d4d2f12eb371941ebe9faf409620649a002e358680e22fdd684594a460287dc` |
| `tests/Integration/AdminSocialControllerTest.php` | 7305 | `1bfc31d03392901015f6be0a398333ada495bf23544e8fdb217163d72774c93e` |
| `tests/Integration/AdvancedRateLimiterTest.php` | 1739 | `09ec5411a33c637025fc7cdb6d6491121e9f5cd03c8b50d0595ed79d12aad7e8` |
| `tests/Integration/AdvancedSecurityHardeningTest.php` | 4563 | `4a2af5d8823a10590de3ebdd7d45d621f4ed55b3a4f8143f824a8a9b87ce59cf` |
| `tests/Integration/ApiMutationAuthenticationTest.php` | 2743 | `61263217b8034c84ff37c1d8a17364da690c78f082fef54112d666442c88bca3` |
| `tests/Integration/ArrayMultilingualRouteTest.php` | 3022 | `461485fa68865770529fc99953e9df58b59603eab19d1f32abb5f8395ac6c675` |
| `tests/Integration/AssetOutputCleanerTest.php` | 3191 | `21f206ad3bd0c37dbf68580a0a4f20627e9bee16c1fee08cb05ec4cb0ea81cb1` |
| `tests/Integration/AuthFlowTest.php` | 5815 | `04cf389a9495c4fc5c6ecbbb5f67753750d9710eff0d141444668ca1f1c42531` |
| `tests/Integration/AuthRbacPolicyTest.php` | 3780 | `00f26c9c1ec475a9b1147f8479545dc8629eebcbdf378aa271c7d7391f71b1ea` |
| `tests/Integration/CacheSystemTest.php` | 2019 | `8a251f6f916f196a6ec75e5ab7b4b74dc6249158f9ccff85a5aa7f4838fb7d42` |
| `tests/Integration/CategorySystemAndRbacInheritanceTest.php` | 3841 | `17bf0971e1cd805464032f2ebaa9fd694ac78f58e8e477c0dfa99bf3afacf7e0` |
| `tests/Integration/CategoryTableFactoryPopularTest.php` | 1232 | `8d3421bd0c041e2d64113ec6e66e732a0887a9f9ef2a61d0740c460fd8b3d0e0` |
| `tests/Integration/CategoryWebControllerTest.php` | 4484 | `21f0fa1c6e5e697698e18fce97bcac2be6346220a65f7fa52738c49f4263a09f` |
| `tests/Integration/ConfigurationFilesTest.php` | 1636 | `a531b99e23374be7f7084a0cb41a68e0416a6abd084ca343469b5848a838003e` |
| `tests/Integration/ConsoleCommandsExhaustiveTest.php` | 4358 | `33e0bc670d33722531bb51401855f2084e1813f6be2bc3614f7d087ed4bed8d7` |
| `tests/Integration/ControllersDoubleStitchTest.php` | 10997 | `cbe5c0b6ac1fb2876828f3aef7b59ff161cea81591badad002ffcaf5bad255a9` |
| `tests/Integration/CqrsAndOutboxDeepPipelineTest.php` | 4675 | `24a491a2668ba55256a0c3ee83ec3c2b666b0b7c64a34cf7908f4183eb018922` |
| `tests/Integration/CqrsAndOutboxExpandedTest.php` | 3560 | `0c4f5d8678383c0011706777d7823af3421c23e880176bea769fb896168c29fc` |
| `tests/Integration/CqrsExpandedTest.php` | 4606 | `635cacbda6787f136364bd4bc8d0e4aaccc608159bdf7aa2b16a5045fd640085` |
| `tests/Integration/CqrsOutboxValidationTest.php` | 1889 | `801b648ae7c34082352721d1dd3b0acc52ab09ff836d342ef270de6e1b90a753` |
| `tests/Integration/CrossTenantIdorMatrixTest.php` | 2499 | `a2cab41e63cd20ceb1fc2594b6858fb39d61d8c54386511471e67b9d9c66f593` |
| `tests/Integration/CspSecurityHeaderTest.php` | 2483 | `00bbccaf29866d71ca40c23840390eecfe2f9ce08624e8c260e525aac698d966` |
| `tests/Integration/Database/DisasterRecoveryBackupRestoreTest.php` | 3636 | `029580e9b63599bda982e84fc216e2ab1069acafa61dc24932acd1f84a14fb5c` |
| `tests/Integration/Database/DomainRepositoryIntegrationTest.php` | 8854 | `471a4f932ec65698638fd6d8409c7f47f037b359f05ed61766cc749bd5c68a83` |
| `tests/Integration/Database/MariaDbRepositoryContractTest.php` | 8886 | `0ea5d863a808f5bb20f25c231b4d97fa3728253343d7593cfe1b368e5f5fd239` |
| `tests/Integration/Database/MigrationContractLifecycleTest.php` | 3403 | `60446db976c93cc10ee7184af3fb646fe7061738920d214762a94eccc318efe1` |
| `tests/Integration/Database/OrmCoreCapabilitiesTest.php` | 9456 | `c99f4b8e40999a31249e102589a753d271b3510a8627d1c5fb2e57a18e77494a` |
| `tests/Integration/Database/SQLiteRepositoryContractTest.php` | 3088 | `1abb7ad3061aec486a939653b83092db75e29cd0dd1509d78d4ac6adf2e236b0` |
| `tests/Integration/Database/SeedIdempotencyTest.php` | 1740 | `ee338215c8263acac971f2d11b04d64f3b3bbf392ee4553dd7bde6288af79ac5` |
| `tests/Integration/DatabaseCrudIntegrationTest.php` | 1720 | `6768bdf2ae50201d54c94014d0ff5a955989d25aeac884560b969daed0ae9af9` |
| `tests/Integration/DatabaseOrmTest.php` | 3181 | `c771ff8486cdf0e8ec784c6efeb6009f8165810237e59029e9081852543d0da5` |
| `tests/Integration/DigestJobIdempotencyTest.php` | 1408 | `28ede5f748b7e89bebab77cfb1983e89a31965dd119c9510b477a30876c514ab` |
| `tests/Integration/DomainAndCqrsExhaustiveTest.php` | 4541 | `70288fcd667ebbb2dc7e9528528f6f5f7765e5760ad39e2118612874a53fbfdc` |
| `tests/Integration/DriversAndInfrastructureExhaustiveTest.php` | 5219 | `8e95f65eba8c3b05e4001b4a9aa07d96e699a5e3dab657ba23abdcdeb1ddd45f` |
| `tests/Integration/EnterprisePluginsTest.php` | 16078 | `ad8599bfdee9cc2558bf57817727c2adf49b379eea26a3c2db5e805ed308d72d` |
| `tests/Integration/Experience/CanonicalLocalizedRouteResolutionTest.php` | 2498 | `d72ce3f9ca74418ea1eade4cc46308af3d3fceff8461000e3b1779524c532e0c` |
| `tests/Integration/Experience/ThemePreferencesAndOverridesOptimisticLockTest.php` | 7738 | `b88ce3220b6089667c2552f56dc9c769f0d65842bc59b92ccc1b5dae1745383e` |
| `tests/Integration/ExperienceApiControllersTest.php` | 8732 | `6ef5f0c9e7b10f6b069aeabcfe3d80df370f0ea0a72ffa9c1ecade8a809b0db1` |
| `tests/Integration/ExtendedPageBuilderAndCliTest.php` | 4593 | `f610a1b9feda1a4d362a361b7b4820ac489dede0d02b865d523322d4610c79a5` |
| `tests/Integration/ExtendedPluginsAndFeaturesSuiteTest.php` | 15975 | `f563149c13322637618c866d244290f73481876d5777dfc7ee65ec1da573ec97` |
| `tests/Integration/ExtendedSeederAndToolingTest.php` | 1518 | `6751229221b73b74a6344307640203ae5c60f163655429f5a888e7599f2ee1ea` |
| `tests/Integration/FileUploadTest.php` | 2575 | `95638baeef389fb8a506df6daac72f803770fe913e8517d089bb01da8510074d` |
| `tests/Integration/FullHttpLifecycleTest.php` | 2266 | `33aac877687cc9cfc9809f145741d41e9b3bbe001891ce365b42333178107707` |
| `tests/Integration/Gamification/StreakCalculationTest.php` | 2304 | `a2b2b85acd5b58910b26dd4ee84973e62c6270e2fb0cb9c1411f7b0eaa19ad8a` |
| `tests/Integration/GlobalErrorHandlerAndResilienceTest.php` | 1576 | `1eb762c739d4b1d8d14fc1a9e60c9b37b8b486d5f46c1383f476bda5f189949f` |
| `tests/Integration/GranularPermissionsTest.php` | 1641 | `e9513229dbbb7c4ec989ea8199d29bb6b8c2cef29649ecddf6784fcb422eadfb` |
| `tests/Integration/GraphQLAndOAuthTest.php` | 3798 | `d9ed98c3f79b0b6ba5ddd6290b29625cd26d4c177fd8c466c3781f3a252a262c` |
| `tests/Integration/HoneypotAuthPluginTest.php` | 3013 | `993e282ecb726aa453ca4f5505292b73008dc9aa8ab4e88defb4f9e85f47e23f` |
| `tests/Integration/InstantSearchEngineTest.php` | 1913 | `c656309fc050ea26901a6ad1782f0922b5722c6fcf538558cf7e4422f149f6cb` |
| `tests/Integration/KeysetPaginationIntegrationTest.php` | 2623 | `3fdb35726e3f9b19b703a74d1af33c837d7c8945bf0d0fa507a203da2c759b85` |
| `tests/Integration/MiddlewaresExhaustiveEdgeCasesTest.php` | 12956 | `2ae4d45dfdeee5b04ded0f091f4a238b13a37eddea89ec76c88adb18c6fa2f66` |
| `tests/Integration/MigrationIdempotencyTest.php` | 1508 | `8e3ea9731264acf5ead85dd1a93d90e6c4f04fb3eb66b6dc97e02eb1b4028d43` |
| `tests/Integration/MissingMigrationsTest.php` | 1207 | `97b598d9d365f772225a94fdc0cb8cd6e09e81e663690a3183aa3b66dbbbd276` |
| `tests/Integration/ModerationAndAuditExpandedTest.php` | 3159 | `0ec814229cd26bc46036b02af76fdf298da2283bc1dffe13990c3f15343922fb` |
| `tests/Integration/ModerationReportTest.php` | 2084 | `451735470b8c8035c84f040d5f8e771ad3a340ee4a1b77a6a5fa6b800c5117cc` |
| `tests/Integration/ModularPluginsTest.php` | 4381 | `d024f17cd7486a7c4a54a9331c70241fd5dc661da9503eaf3264bd684b904a0f` |
| `tests/Integration/MultiThemeEngineAdvancedTest.php` | 3887 | `129e976f12ba873029034e6248824307eb30ec10e8cee8a934e164158452a854` |
| `tests/Integration/NotificationChannelsTest.php` | 2869 | `457de37c469812c3db4e123dead5a91e9d3478da170fd1b1d01a3dcfcf6cc32b` |
| `tests/Integration/OAuthAccountLinkerTest.php` | 3150 | `c2ac0a8aa89aefe601f2d3ab55f0ffec190479b509b2d7d024f556b0888201a3` |
| `tests/Integration/OpenApiDocumentationTest.php` | 1372 | `8e739313e75c004e124ae03492a316cf2ab576727524a2540d38a81e59003a40` |
| `tests/Integration/PageBuilderAndDataBindingTest.php` | 3724 | `f49779d1e379354e1f0d7d13aa46470b82812fe58896a372ae526763a45c6763` |
| `tests/Integration/PageBuilderApiTest.php` | 3786 | `c843fd3c3cea687e1897d671ddc6896cd1bd9f482244b1f6598758715d0be0be` |
| `tests/Integration/PageBuilderEngineTest.php` | 3016 | `6187d1400ca4c65b6a9308936900e7f19d52225024ed0f52679c5babc880a114` |
| `tests/Integration/Performance/SyntheticDatasetPerformanceRegressionTest.php` | 5257 | `e3544775dc8fea8d81a79f500696a1754a4e0c12d87ab7a77b01a765985ae08d` |
| `tests/Integration/Phase3FeaturesTest.php` | 5018 | `89070c15c3e868a53e8f5897dbdb3efed5842239d043713ad5cd521c18311359` |
| `tests/Integration/Phase4ScenariosTest.php` | 2271 | `de83b7db5b44385b2d12ee620935a4be714042ec6d7ae61e26de2c33234cff50` |
| `tests/Integration/PlanAuditVerificationTest.php` | 21854 | `d51a35ee77ecf0941862f8d955b7bcba94856e726134339eb4571f7aecae9e9a` |
| `tests/Integration/PlanExhaustiveAuditTest.php` | 29913 | `92fe6ab3a90dcf3456a336d5a9d82eeb9eadc2b1de9aa6207893b163b119534e` |
| `tests/Integration/PluginLifecycleAndDetachmentTest.php` | 7351 | `5faa7da410b73fbefb5f9376af223f68183ef92d69df6ffd5de1c5805a008f54` |
| `tests/Integration/PluginLifecycleAutomationTest.php` | 8904 | `5e9d290d4927e497ec04c4afce1b94564eeea28932220703cd2d3a504cd1ee67` |
| `tests/Integration/PluginViewLifecycleTest.php` | 4677 | `3d458caf2f94253cfda6121e189f0d6d7c147fdca3f8956a3a1d062d56541208` |
| `tests/Integration/Plugins/AnalyticsDashboardIntegrationTest.php` | 7531 | `ca34d341eaf2040405fde9c5126ee837198f79f60ec0a7da1dc93d692d9b9eed` |
| `tests/Integration/Plugins/ForumOverviewIntegrationTest.php` | 17313 | `d55573df1b1941806058b83505876b82a725088f40bb6310a6763c42daf90066` |
| `tests/Integration/Plugins/SecurityEnhancementsIntegrationTest.php` | 5813 | `0fe7905deead0810da83eda4c15ed9cf9094209cf53a83311244a79ef8fa889e` |
| `tests/Integration/PollTagBadgeTest.php` | 4819 | `6fd2ef49808d9fd9189ac178a5a69b51017a08c75da7b8eea86ef5f2fa1d02cb` |
| `tests/Integration/PrivateMessagingAndOAuthProvidersTest.php` | 4141 | `3a37ccbbdc44cf75816c4b417a60f1bd5c1efa673824266da5ceca3f23a4455b` |
| `tests/Integration/PushNotificationTest.php` | 1620 | `601a218dbf6d15d777c00a0854895df98d241acd0df7109c6cca1018ceb4857f` |
| `tests/Integration/Queue/ProcessMediaUploadJobIntegrationTest.php` | 3234 | `a3c9d6f7967bd08fcf5fc2c341dd7003e03749ab86c73f6a3aab5eaf29d99ad8` |
| `tests/Integration/QueueJobsTest.php` | 3071 | `015d53247be0c5e100c27706da1676955fa5d8d3d460801b3c5b0224fbb2a045` |
| `tests/Integration/QueueRuntimeContractTest.php` | 2615 | `576503ebbe61a4cfde1b6a0c89440ec4eeefc17891aa3b856433f77be23993e3` |
| `tests/Integration/QueueWorkerContractTest.php` | 5345 | `3b242f4adf624135a9d4b302c3f0a0c2ce3f2926fd76348d5ddab3c38373e4c5` |
| `tests/Integration/QueueWorkerTest.php` | 2484 | `5348ec755dfb9b23b43862ca972c898663df7cd242d46bfd5541ed931a47ec73` |
| `tests/Integration/RecoveryCodeServiceTest.php` | 2043 | `9327650a9827073c78736c6526306e5707b44d0010ac0ee4c9ac8999675b83cc` |
| `tests/Integration/RepositoryPatternTest.php` | 2493 | `f2291181eb179022f6377a225ae1ef43c18351b566501b03325b24ccaab16799` |
| `tests/Integration/RestApiAdminTest.php` | 3045 | `e70351a6405c8ad69dad7116ea76831d903e80d8d329ebea7c8d4da3e012fb53` |
| `tests/Integration/RestApiExpandedTest.php` | 6977 | `f6ce6156e788006c4d941b0d24217799089a7e8874f047ad0cc0091482117add` |
| `tests/Integration/RoadmapV22FeaturesTest.php` | 6549 | `7267da02f9c37ffdd7fd888f45e21c26885a55a58cc95d6b3930aafe5e20d37c` |
| `tests/Integration/RoleBadgeDesignerTest.php` | 2150 | `efd4c6311a73a1aff77c33c5c4a1e4b422c51b1c7fc8c10cfa0b432dacd805d8` |
| `tests/Integration/RouteRegistrationIntegrationTest.php` | 1290 | `51673b30c6d20096438c77f14f65a617ca67f0b16d3e80a523f50d063bbbd01e` |
| `tests/Integration/Routing/ExhaustiveRouteMatrixContractTest.php` | 6614 | `efedfebb4586634f5864c57383957b65bb832526e86ff5e7383a4bee94aacb4d` |
| `tests/Integration/SchemaBuilderTest.php` | 4929 | `a6948bb0d80cf602e9b621624d16b899f7ac7023af0a76b812430d27fa64bc38` |
| `tests/Integration/SchemaDriftInspectorTest.php` | 2340 | `a326970ca40e365b8fdab2b1b5465dbb3f72f9774422a45f5fe1dfb562b63e45` |
| `tests/Integration/Search/DatabaseSearchFallbackTest.php` | 3334 | `50981e89f00f68053b8f77d0ff1e80f77aa8406b4338c87f6b5c8ac15b897104` |
| `tests/Integration/Search/SearchManagerFallbackIntegrationTest.php` | 3558 | `7f3379916fc879eff5489cf04bcd8f710e05ef72a9a6619e4f80886ab403978c` |
| `tests/Integration/SearchEngineExpandedTest.php` | 2055 | `121ffe7e9224b3c8c9b1b5e286faf7bc6f68ef9543b1761c24014421d3181939` |
| `tests/Integration/SearchStorageNotificationsTest.php` | 2788 | `65edd10964b972e505b18045575b48c971c63f0d513614d4a47fb99776ce38f8` |
| `tests/Integration/SecurityDeepVerificationTest.php` | 4987 | `3e4748187e6ad8778b2c77c04369dae2d067aeef67650bce29e580c4c3d9d8ab` |
| `tests/Integration/SecurityHardeningTest.php` | 8713 | `fcb72f0e9c391d176d439d082e0a464b0a5a860727f4cf23cd57d4f294e39344` |
| `tests/Integration/SecuritySessionGdprTest.php` | 1886 | `998cbae6eeb9a5fb44b4a35832c8766eba1af6e319236b108fa459b2f718608a` |
| `tests/Integration/SeoSystemTest.php` | 3164 | `95e0b0ce12c2adefc170b72fb5bac3b2526de8a78a37c97922c9c72056103a66` |
| `tests/Integration/ServiceProvidersTest.php` | 3054 | `505805c6146245d76209cbd0bb91b773710f6b4810abfbce9a1cff1c03599b83` |
| `tests/Integration/SharedHostingAndDemoModeTest.php` | 3365 | `df0442b54b9456d75c006bd193fd952e3840180f72166cfd9b250ee9d048397d` |
| `tests/Integration/SiteSeoPluginTest.php` | 3715 | `bb957766d785a3c25aca33aab0623fecf5efa891d35f156e8629ce1e01c9fd62` |
| `tests/Integration/SocialMediaPluginTest.php` | 4007 | `8e4a703a940607cf73bcb239100e69360b434e0082add1da5c8d87381c9d695c` |
| `tests/Integration/Storage/ImageProcessorIntegrationTest.php` | 4193 | `5ab804ed7be7122b169d74f4b7feab5b56b68dcf29fd55c126e8c4eadc35829b` |
| `tests/Integration/StorageQueueRealtimeDeepTest.php` | 4598 | `5de0ece53f68db4fac8e031b00de4d20f028a00b51d017475cd58e844c689a47` |
| `tests/Integration/SuperAdminAndAdminModulesTest.php` | 8799 | `7d4dfeb434815868bc1c30b697982bb45735223cc4cf32383f8b52fbde6d2014` |
| `tests/Integration/TenantRepositoryIntegrationTest.php` | 2404 | `332fb633bd7b5225b510163c54be1b819ea162dadfbacdd81af4ce400aba7845` |
| `tests/Integration/TestDatabaseLifecycleTest.php` | 978 | `6580adaf7e6cf1a204e234aa524a3e791cb4cd4f52cec7ef609a1109851caaeb` |
| `tests/Integration/TestRunnerExitCodeTest.php` | 796 | `c201951f88adf16699bb585dcaa0123631116f40930f305e8da02338a7de4bb5` |
| `tests/Integration/ThemeEngineTest.php` | 1860 | `766c19913da383c70f29a69413d65d8b8e9dd351c56dd6125df9a9717c17e37a` |
| `tests/Integration/ThemeMarketplaceAndCompilerTest.php` | 4625 | `fbbba880c790f1e6a5b2ac2b7c30719c683c44a22550c735cbdfd75619b3ae2b` |
| `tests/Integration/ThemePackageInstallerSecurityTest.php` | 3060 | `1a0ff7e9152e88b812f1672dd8dc833b5766e9d42e9692161bb8fb7ee5791b39` |
| `tests/Integration/ThreadSeoPluginTest.php` | 4070 | `7a49882405c6e4f55e9cd68affda40ad61dbc6e62b413e4218f4cb9176760575` |
| `tests/Integration/TwoFactorAuthPluginTest.php` | 4733 | `ffbeb4c483d29012f7ffb9588c49da51c19ae4a45f05e619e8a9d88bfd2a820e` |
| `tests/Integration/TwoFactorRegenerateCodesTest.php` | 1521 | `9a731ac6b34b18473c764c1f05522bbeecdd335121a93daf4f25fe564e050900` |
| `tests/Integration/ValidationRulesExpandedTest.php` | 3073 | `270488f1cc8bc7f39611686a918052cd9fc135f1415c099bdb0b7e9a286ccb56` |
| `tests/Integration/VotingAndBookmarkTest.php` | 4059 | `6ededdf870d080f8d31b846a0023ab3364859776f812168e011a1627a4353a99` |
| `tests/Integration/Web/ThreadWebControllerFlowTest.php` | 9533 | `2dfab101208653f54344d8b96cc5c49a1b462df592299e965418759c3d6f9d23` |
| `tests/Integration/WebControllersTest.php` | 1832 | `daaf5287b14b5a331867516ae57cfcf3748af837177c2a31cf1ef06c56e051e0` |
| `tests/Integration/WebCqrsMutationFlowTest.php` | 5843 | `b85f46e2a9ac449c352acc5623afa98654ea0a16a63451e9dafe1227a51456e6` |
| `tests/Integration/WebRoutingAndControllersTest.php` | 9007 | `30594ed6cb9dbf09a917690c005b25b46601016e35d111d7a860999fdc922c9b` |
| `tests/Performance/FixtureBenchmarkTest.php` | 2768 | `2d83a37122d842f8e568cc55e4584f1890a57e29246c72a32327844f764ce45d` |
| `tests/Performance/QueryCountRegressionTest.php` | 8229 | `dd7a0df89626883e3c9f8ac901de5f10dd026ddddd8a67bc9fb450fc4d1fd345` |
| `tests/Support/AdminCategoryControllerFactory.php` | 1408 | `96d7fa47f16e08fb146444bca29435d799e7650510ef638ae33cb14fb088f1ab` |
| `tests/Support/AdminMemberControllerFactory.php` | 1049 | `d36ecb37dc08276ae246b44bd20a5ba0c69b5e49dcd477b01a1cef2e6776ef4c` |
| `tests/Support/DeterministicClock.php` | 1616 | `2530623e2d73f3629ecb5f304a8bf6b9953220d1cd225434470cdba1c209ee05` |
| `tests/Support/FakeAuthorization.php` | 1837 | `7cd565e13b9bd0da73b39c209ae0d9a65550c2c48f335aaea122797aee93bb91` |
| `tests/Support/FakeBroadcastPublisher.php` | 1099 | `24172d9819eadd00e145cb802df6963722c74339d496622f065480f61f5c9a58` |
| `tests/Support/FakeEntityStore.php` | 12809 | `2ab6ded04bfe2269d497995cfa4fe3a25cb3376940ae8a6231153523b3ddabf9` |
| `tests/Support/FakeHttpClient.php` | 1795 | `672aa97d6fa3b7f783199dcd85f2084303a85ec8485622642f1bf8be75bf4f15` |
| `tests/Support/FakeSessionAuthenticator.php` | 1119 | `2327390669b452113fc4957c98111a67a8ea57753361285658654200751c44b8` |
| `tests/Support/RouteFixtureFactory.php` | 1535 | `fd1db19d1a50782260402b79ed313144909be98538b3dfd96d27d65a36d8a785` |
| `tests/Support/TestDatabaseLifecycle.php` | 8631 | `0d6da5640d1bd276929b9115eb72210f51851e1bedd521ed675354b7866c8eb8` |
| `tests/Support/TestExecutionFinishedSubscriber.php` | 455 | `56a7ea2b45c0ceea8be867f2a94a9f329b1cad3b4e39eb2993f6cff1629805ae` |
| `tests/Support/TestIsolationExtension.php` | 1329 | `898632567eaecef525aac4596dd8780871aea5e4f0c5de2ad54bd2e8888d58c9` |
| `tests/Support/TestPreparationSubscriber.php` | 441 | `bdbcd0dc8a3aa5e158da09dd6e7d42ed7f45c73a997470b873e1b07dca1f314f` |
| `tests/Unit/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `tests/Unit/AdminAuthAndLayoutTest.php` | 1918 | `1c08518d0425e4a78362732b6231d5a32b44696a454fcb393a6a6ffddf7ee39b` |
| `tests/Unit/AdminAuthMiddlewareTest.php` | 3375 | `c2733c7d1541df841833418be4bd038f190ad390751819104fdd98768944bb77` |
| `tests/Unit/AdminBadgeCommandAndQueryServiceTest.php` | 8111 | `21bf4b8c7f53326f9a34818775cbfa51fefdf1dbf28fcc658078fc4b80ba9dc1` |
| `tests/Unit/AdminCategoryCommandServiceTest.php` | 10926 | `37f9425c219b509ca8e83c4127d231fb395228ab04be3eda68be73012d27ec52` |
| `tests/Unit/AdminRoleManagementTest.php` | 5129 | `14177671060bb0e809f172fad09f86a0789775dcb0de7c749e3538220b635a6b` |
| `tests/Unit/AdminSessionFlagCannotBypassPermissionTest.php` | 1064 | `bdd6a6a2602a39a6becc058fbd39a40224f948c4745728fdd3b01bf253f2efa4` |
| `tests/Unit/ApiPrincipalAndScopeSecurityTest.php` | 2714 | `13cce7fb33867f9b1aa4ef56d0cca0a42c12a7e5fc851cdc4f7db6292bff0046` |
| `tests/Unit/ApiResourcesAndPoliciesExhaustiveTest.php` | 6888 | `9c39f20f36a16f5622cba566032f58795faec414ddc4c6dfddc5e755649fc904` |
| `tests/Unit/ApiVersioningAndRoutingTest.php` | 700 | `4541d4896baabd1f2d84aca7406bf1597b2f492f53a910504cede2f502bc88ef` |
| `tests/Unit/AppTest.php` | 1486 | `9aa9fb9ae90d80d699152a42fb7acef3a61681a5d41b1926338a37c350c2a3bf` |
| `tests/Unit/AuditLoggerTest.php` | 877 | `542d1dd4ae2c6cac316e1ac1e46e25b4c4883ee48ed01940ed10979fe3c97835` |
| `tests/Unit/Auth/OAuthFailureTest.php` | 2522 | `018c65c407c70d4de2542a2ae2d42492e3d2a16ef4ecc2d8454c3bb0aeb2b789` |
| `tests/Unit/Auth/TotpServiceTest.php` | 2418 | `d45bb80dc18c5a6e37b5142b21eeb90c05f896e272a9b716721f6290b395ff94` |
| `tests/Unit/BackupCommandTest.php` | 740 | `6082f3b9dc511ac676f2f1cc7bfd54311fcfc1af70e27b437f7ea4ead41b3d77` |
| `tests/Unit/Cache/Psr6AndMemcachedCacheTest.php` | 2019 | `55e31632fc4e05745ae374307d011e8b4bf3b20db729f7d9c118be747bd47bcc` |
| `tests/Unit/CategorySeoFormRenderingTest.php` | 789 | `f4596c37df52ec25b32c14ee4a774b70b144b487fd9eef5d3e8eab58122232ed` |
| `tests/Unit/CommandPaletteTest.php` | 1173 | `86cb44e4f02fd16e19f6c34aa3e9e99a25143aff1b96bf8b23c178a2b478698c` |
| `tests/Unit/ComponentRegistryTest.php` | 2804 | `fb23e7160e9e83b0a5a4f62876aeb5aa6e162306b4d61e6b2f6c60cb7533820f` |
| `tests/Unit/Components/CommandPaletteComponentTest.php` | 1217 | `024edd394f4209322f7e79df5505a910133f2d32494e538471386ede02bbb865` |
| `tests/Unit/ConfigSystemTest.php` | 858 | `8ef6783ff917855e311a994a6a32c21f376653d57fcd2e54ea8965e444394b77` |
| `tests/Unit/ConsoleCliPaletteTest.php` | 780 | `436b906926e99009b00430640aba787b2ae8ad39d570692513b5ecd4abeb5706` |
| `tests/Unit/ContainerTest.php` | 2083 | `d1e0538a4f743529ed18d9c9a9d8a4efb3dcb6e59c4c831c92a0fbb6b0deefe9` |
| `tests/Unit/Controllers/RichEditorUploadApiTest.php` | 2138 | `9084152e2bf08a61edd383bb956aee0e4c4ea7d71eeaf011625740b0c709e9f6` |
| `tests/Unit/Controllers/SwaggerUiControllerTest.php` | 1063 | `a38fd33aa027d1ead58945139411b30989185c083822b76e790f90f2b801a125` |
| `tests/Unit/ConvertedAssertionScopeTest.php` | 747 | `45eeaf7e9d066ff39c675ad4ddc5c54bf0fe8d7223cbac4edb88914867907609` |
| `tests/Unit/CoreHelpersAndPsr7Test.php` | 3243 | `424f747f7d9a1e420f9d2a0202cd68d9ec0347faa2508d2df3c56e991df11d6c` |
| `tests/Unit/CorePipelineSecurityTest.php` | 4359 | `3e9db43d440f07f10f73f208c081692b2ae596c67a6517b8bbaa74b70c15d0da` |
| `tests/Unit/Cqrs/AcceptSolutionHandlerTest.php` | 5667 | `1d6db4f5387a9e5b72c2be188574de24c596f4380270a9b84df57e31caf08f36` |
| `tests/Unit/Cqrs/AcceptSolutionPointsTest.php` | 2911 | `2ec0feda3cc2b3aeff3a6c726c63f90890c9bb25c9f381454e86490f6b0d4327` |
| `tests/Unit/Cqrs/CommandBusTest.php` | 5179 | `a3d147b4c09afbbb064daafee6a9ba03da52672f08311596f83b75029e5ae101` |
| `tests/Unit/Cqrs/DeleteThreadHandlerTest.php` | 3832 | `30cc10b302e558b5a585605760ae82b0e195177604d47fac58ceb24422126916` |
| `tests/Unit/Cqrs/ReactToPostHandlerTest.php` | 4003 | `878bce3a4495a4de1b5d4fff6f1e2458c2e23568a89efd823f86f55becec18b0` |
| `tests/Unit/Cqrs/RecordThreadViewHandlerTest.php` | 1687 | `dc69b583e9a564bcc2d4999ab76233f1f0ffc14da9b9220c68fbbc05d246ce8c` |
| `tests/Unit/Cqrs/UpdateThreadHandlerTest.php` | 6124 | `ec108c27e2cab458b01d4f1f2e6e14c5418b08eb098981a4367d85605ab976cf` |
| `tests/Unit/Cqrs/UserRegistrationAndLoginHandlerTest.php` | 5854 | `266103c27bc4f1043f7536d9eb678213a2004e1eed26b807d5e869f81bea8bfa` |
| `tests/Unit/CqrsBadgeCommandHandlerTest.php` | 4500 | `6d5f0bfb0b51b176a41743b5c0738a7147797ea0367809c4fa8b063d234863ee` |
| `tests/Unit/CqrsCategoryCommandHandlerTest.php` | 4437 | `0a9b6473d625d5dce8e0e614d8bbd976bdfcc2fd3ba234d220f5795a1c1a33f7` |
| `tests/Unit/CqrsConversationCommandHandlerTest.php` | 7641 | `91b33ce25678f69971f922af77681576ff9ac429cd37202e27125a73c2f6eaa5` |
| `tests/Unit/CqrsNotificationCommandHandlerTest.php` | 5182 | `1b7a8fbc4997b40c4a732ef80b768675ae84bc65a8294310cabb6ea89d627758` |
| `tests/Unit/CqrsQueriesTest.php` | 4615 | `ea5993674045dbea8d707f499de7cf7628508bb5a1639ce3e66d96c5a07f283f` |
| `tests/Unit/CqrsRoleCommandHandlerTest.php` | 5829 | `12c105dbf4edcdf62f9f20a72d75081366ad2a2e252c873054b18302935ba372` |
| `tests/Unit/CqrsSettingsCommandHandlerTest.php` | 3274 | `d6a5b210ac6bc693d511f0bb00c1ad9d8754b65e92e8db40b0217d6662906049` |
| `tests/Unit/CqrsTagCommandHandlerTest.php` | 4674 | `4824f91ea5ce19c1d4478edd03d3797bcc57d84e6ae7b2141c8c7647a6b8e1cc` |
| `tests/Unit/CqrsTokenCommandHandlerTest.php` | 4686 | `4e6445dd6014d0e89b8f73f949e54dcccac4012d88aac87b686bf43753a1ec36` |
| `tests/Unit/CqrsVoteBookmarkSubscriptionCommandHandlerTest.php` | 7921 | `07f413252d01c7456c9b6ea89f4bd4c6be2c88277cff8d1c436462da0b3ba939` |
| `tests/Unit/CsrfBearerAuthenticationTest.php` | 1755 | `cb8bd1fb45d97adde2dc6a0ca62dd63daf917caa16714b63ef06d5a01abf6d15` |
| `tests/Unit/DefaultRoleMappingTest.php` | 1001 | `fdc1d66052c9d4a26d3df0da121aa5ff1559186c358b260145bf212f5ea424cd` |
| `tests/Unit/Domain/DomainSpecificationsAndEventsTest.php` | 5040 | `6dac9d395c384eb9f9446595fba774b47b34d88ed2d72856ddb1778f2d005e7a` |
| `tests/Unit/DomainEventsTest.php` | 1608 | `85f1783d5bc63586b0896803ed2dba1c66b3fff00aef8884194cc295f02a3892` |
| `tests/Unit/DynamicAdminPrefixTest.php` | 2756 | `3e7d6cbec92dbfdbeb65c984eea02f4db24b693d2f70a70995477c1364660b67` |
| `tests/Unit/ErrorHandlerAndRequestLoggerTest.php` | 1744 | `2a7a2cc0fddbdc85013906382d149085d59fc2fbc15ea8920ce12a1307e7934a` |
| `tests/Unit/Events/HookBusAndUiRendererTest.php` | 1508 | `7853325b771b3f3ba3cf6b573cf743dae448b6a8e0a816ed58b110771d6e03a6` |
| `tests/Unit/ExpandedPoliciesTest.php` | 2965 | `14fd7db4504fe24e06b54fc188611b2c73e67d8323ede549967ec1e5e20d336d` |
| `tests/Unit/ExtendedEntitiesTest.php` | 2134 | `34abd09d6158c3d2da3f426588f80a59538009db555b4097ceabc4b3174d1e22` |
| `tests/Unit/FormAndSeoComponentsTest.php` | 1683 | `5e8f09523b4964aabf51c8bd79804218cbf271471aee55242b94a0f93e406f00` |
| `tests/Unit/FormBuilderTest.php` | 3153 | `2fdf4fbd2233e45d33de05494fa769c8dd631e7fd5ecd8c4602e9561744f884f` |
| `tests/Unit/GlobalErrorHandlerRefactorTest.php` | 5020 | `80ab2c3664ecc19108a63787b5b6bf74b52dd6e15ae682fbc0551b1633b5c011` |
| `tests/Unit/GlobalErrorHandlerTest.php` | 605 | `706a52a900b48572f4d519ab16518a1469b50a7753b5cd397c5a01da0e89d590` |
| `tests/Unit/HeaderConfigTest.php` | 2217 | `b2e26e53ab0d6c0c9cc18abcd4089a8881e0cd13cc12040908fa4371ac3877b7` |
| `tests/Unit/HealthControllerAndLoggerTest.php` | 1493 | `2b04d7003ee0de7ee85292bced6fee4ab920331dfe7ca26a4aca8e57a2e8e273` |
| `tests/Unit/HoneypotCaptchaAndAuditTest.php` | 2527 | `b7ff29cdda431738a5f3d9c300c3aa2efb3d218d50621d4da48e67546bbca3f5` |
| `tests/Unit/HookBusTest.php` | 1676 | `e20ae06ab27922afac0cdea3118002b86ee28016abd821cdea31bc4c76a289f8` |
| `tests/Unit/Http/Middlewares/HtmxMiddlewareTest.php` | 3544 | `66ec48f0da52447bd0daf9cb757282a6e5e30eb96abd850c2a3f1de649b1dec9` |
| `tests/Unit/Http/Middlewares/SignedUrlMiddlewareTest.php` | 4708 | `9a1c287d3bc0248f1306d3678a059b09f8a897e8ea508fa1ecafa0ef69ea7fdd` |
| `tests/Unit/Http/Middlewares/TenantContextMiddlewareTest.php` | 3535 | `2ead767c60f17f7e8cda051daf67c1ca5b80cb2ba85df17bd2c83613764b9f0d` |
| `tests/Unit/Http/WebAuthHelperTest.php` | 1933 | `870c8fcd5cd6036d7f69f0e09f5f40fb4bec700615fa869210d2bd6f885905d6` |
| `tests/Unit/HttpMethodOverrideTest.php` | 1061 | `fd96cbc51cf34e3886e55d412e52a7284dcb55837e99baa98fca247828093130` |
| `tests/Unit/I18nMultilingualExpandedTest.php` | 3456 | `ca36a3e25351e0a69e9e247ee3b343d4121650f9cef54803e641bc0af331b5b7` |
| `tests/Unit/IdempotencyAndCorsTest.php` | 2379 | `2b9bc73211f76203f9b5f4570168637eb45d9ce5248a6c408e6f122f76d90120` |
| `tests/Unit/IsActiveEntitiesTest.php` | 2322 | `fe91e6ec159f6674f6184197127022055a1499c28fe94ac68209591fefbaafe6` |
| `tests/Unit/JwtAndApiAuthTest.php` | 2446 | `6a1320185d3c15c6de06f13788ca374c9691737277f64788ac67d92d23bf8ebe` |
| `tests/Unit/KernelTest.php` | 1187 | `c60582a70f9d2f8a14c865ba2b1d7c65308d18945ac49fec56c85847d4dffff4` |
| `tests/Unit/KeysetCursorTest.php` | 974 | `2323242726f90a91a9c7abae5dbfb3fb26f54b514d602e03fcf6bd9d8647fd21` |
| `tests/Unit/LanguageManagerTest.php` | 2434 | `a2a973a1e1997961140cc3431de3b4419c60e5316505b7b50c3b2b51968a02dc` |
| `tests/Unit/LocaleMiddlewareTest.php` | 4026 | `7bbde64ad29a9998ab3ee4becd38f464653db360064152c4087d01937aff96bc` |
| `tests/Unit/LocalizedApiAndCliTest.php` | 1915 | `8751ba31008dfaa54a0f445d8a4505617992e980d8461d7cf9d4845fe5d1c175` |
| `tests/Unit/MemberRoleCannotAccessAdminTest.php` | 1145 | `b8ebfb84703fdc2e171d3f6d454e74f451de0aa071d8949079423cea1b9deaa7` |
| `tests/Unit/MiddlewareRegistryTest.php` | 2175 | `4d89dce4f80973bea11a51dd50978b2b7d65591ff16b78a1651a4b971e387c2a` |
| `tests/Unit/ModerationAndGamificationTest.php` | 1733 | `3b1d9b308ff05c1e037a50039a2aecb669c65b0efe0cac242bf3b5a27ec12d9e` |
| `tests/Unit/MybbHeaderBuilderTest.php` | 2259 | `1566023f2b0bb3b43b702cde8c6d7b113374bc455aeb36145ee92fa777163e01` |
| `tests/Unit/NotFoundPagesTest.php` | 1656 | `5afa9b03e13ee279b16f703ecec04e3b8d113db0f2badc961789928e2159e074` |
| `tests/Unit/NotificationPreferencesAndBroadcastChannelTest.php` | 3068 | `224bc2d6d38eafe3a9fcea97e786683b3f99486d64d8ed5e6c7358db6f864e4f` |
| `tests/Unit/Notifications/DigestContentTest.php` | 1815 | `7e1503baef233890c65741844bf34e80c991521be7e680f945dbdfbc96b7ec25` |
| `tests/Unit/OpenApiGeneratorTest.php` | 975 | `c9b5d95f3211cbda47148ce85fc9c7e5252345cb8a2a4739c62489e754026347` |
| `tests/Unit/PaginatorAndResourceTest.php` | 1647 | `89247a395f48225a3c3ea5e0270b5418d3db6d021a2640fc40db057a67d9c39f` |
| `tests/Unit/Plugins/AiAssistant/AiProvidersTest.php` | 4676 | `f913fe607c4a084cced7dba42c4e7ade0fea519edc96db6c72ceaec5727a2472` |
| `tests/Unit/Plugins/AiAssistant/SummarizeThreadHandlerTest.php` | 3137 | `d354ac8a74346fa1eac087cfc3fc5b861d4cfcb303af6e19cd30acd08e8b258e` |
| `tests/Unit/Plugins/ForumOverview/OverviewAvatarProviderTest.php` | 3717 | `f08978de833d696e4a8b8218a40c2344dc8e571e52245a02c23b1fc098bb191d` |
| `tests/Unit/Plugins/ForumOverview/OverviewComponentTest.php` | 3719 | `4fb3d5e6bb4e278c7f68237621a4b3519c2d133bee82163dfea3f39fbfc2d8c7` |
| `tests/Unit/Plugins/ForumOverview/OverviewSettingsTest.php` | 9340 | `1d0e47987c1a3dfc258e1f9dbc2b91412ce88abc14ad5e777fbc91eb7ada53cb` |
| `tests/Unit/Plugins/LiveInteractions/LiveInteractionsTest.php` | 5077 | `8b9a5a4d72bcc34f325a7c94606bc5da20c66c38f03b95d761dc5df2740a9f62` |
| `tests/Unit/Plugins/Pwa/PwaPluginTest.php` | 1584 | `5d1dc5d102e60ad2ba48e768dbe9a32cf11edc2d4277aed21a26c65b71173bd7` |
| `tests/Unit/Plugins/ReputationStore/ReputationStoreTest.php` | 12211 | `7b963382b8d3dbe5a25be6ddbde3f5e064283b5b1c2aaacab8fa6f120d6d6f0e` |
| `tests/Unit/Plugins/WebPushNotificationTest.php` | 1953 | `b414867cb748da374bc3bd0d0cd1b34b094850a3dfd70f03426f37a54b37febc` |
| `tests/Unit/Polls/PollResultsVisibilityTest.php` | 4079 | `ef2eb9f0324fc9ee5b4eb84cd2b582716b4ecccea4fbd89e829341b493fd7fc0` |
| `tests/Unit/Psr7RequestTest.php` | 1424 | `e0e28150aeb26f48f4055e1782fde8a31163e43a857876a90842a576b04acb8b` |
| `tests/Unit/Psr7ResponseTest.php` | 1260 | `d866b480819162960cb9d82f6fae6b720248acd602e1ce2bd3bf1d2f6e204d86` |
| `tests/Unit/Realtime/ChannelAuthorizerTest.php` | 1437 | `257ab3b78c2338174abcc7cb96aa92f16be119ec44fa22c4acbc0806f00304f3` |
| `tests/Unit/RealtimeAndSearchDriversTest.php` | 2061 | `a30c751fc19d1cf99de562df7339c3bee3c8e2f20ed914e1e3a7951cc74ae59c` |
| `tests/Unit/RealtimeChannelAndPresenceTest.php` | 1485 | `276c7a983dcf993e1f7f05338abe3ef5ef78442875f41698090360b4025e8c77` |
| `tests/Unit/RepositoryInterfaceContractTest.php` | 9712 | `6af4c2143e86960fc79e53063f0f173e0c7b3fb7127a3c1705dd318abb096dfd` |
| `tests/Unit/ResilienceRedlockTest.php` | 942 | `988b4c37a7e7bafbde2ab00c4c221b43a9d85fe68767a0a1ea7a694c438c9214` |
| `tests/Unit/RichEditorTest.php` | 939 | `c8beda99b7c08ec472ee82fa7bef0f0aa9e32304143c4078bd271eb4267988b3` |
| `tests/Unit/RoleBadgeDesignCustomHtmlTest.php` | 2085 | `b48a6c939f770a00b5c252e16373cb59792949aaa34751fded830a280b5b35bc` |
| `tests/Unit/RoleBadgeDesignGradientTest.php` | 2009 | `b9fd8f27f238dbd546222bc845a4f1c03c2d5850f33f408df1d3d9dd232d7393` |
| `tests/Unit/RoleBadgeDesignTest.php` | 2800 | `e00a39fdf3703a92b936c518c723f57ee8d090167e8b6608f9330223fce3e40e` |
| `tests/Unit/RouterProblemDetailsAndBindingTest.php` | 2579 | `c549fc0f65898b3e314f3533051d11028ef68c3459a1661df9eeec26979097a3` |
| `tests/Unit/SearchIndexerTest.php` | 1319 | `6fff43a19c9c63397d122cc42cf60c355137bf7a81d7cd8437e9ae533da497a1` |
| `tests/Unit/Security/AdvancedRateLimiterTest.php` | 904 | `05d9b686693aacbc71155f56f7064da75115604169bd673503f9f296844e5a77` |
| `tests/Unit/Security/AuditDiffCalculatorTest.php` | 1065 | `409fc4905e142d14c6e1a6a2191c9eeff058356e0c9ca3c0220330acd70cd44f` |
| `tests/Unit/Seo/AtomFeedBuilderTest.php` | 2024 | `ac86ea1f07259b962727bf01119ab2867b45e5a9b67c682b49cd95b09976edeb` |
| `tests/Unit/Seo/StructuredDataBuilderTest.php` | 2999 | `f22fc44896be9e1aac926073126c3f1b7edd8b4a85adf9f166d84969f2f569cc` |
| `tests/Unit/SidebarBuilderTest.php` | 2985 | `a18cda3eb445c2156e78251e4151197277e7dc818e0b6b0af9bf9ff39ed73007` |
| `tests/Unit/SingletonTest.php` | 1338 | `f0e5e8c1966f7ab6dfebc896e56ebe7e37b5551f3857d0c683d77b25a1c91e00` |
| `tests/Unit/SiteSeoPluginUnitTest.php` | 1064 | `85c9b89df76cee033030000822ff632cecd9cb5ecfcb77eaebcf805810d01708` |
| `tests/Unit/SmtpMailerTest.php` | 1754 | `fd38f4105c9199d4760211e66366b81d423e0ff75f62363ad5344018a248592c` |
| `tests/Unit/SocialMediaPluginTest.php` | 1223 | `5afdca5c7d2ad6518564c886e4da9be0709396ce95f6b273ec08207e5cd0c990` |
| `tests/Unit/SocialPlatformEnumTest.php` | 2797 | `bd2233306a30a1290f85000891b990665eb783520637077462206abf929b17ee` |
| `tests/Unit/StyleLoaderTest.php` | 4925 | `6722aa02aa8bb169ac498567d0dae2f750f3dbe137773ee33bef42dbe860a68a` |
| `tests/Unit/TableBuilderBulkAndPaginationTest.php` | 5235 | `9940c500ce001bfa855c2d2459600a4986b1063658cb0ea41050257344410c91` |
| `tests/Unit/TableBuilderTest.php` | 3737 | `b58fafc32d837d5065472f5f492f37dec42983ce44d8e402cfd520dd676038e4` |
| `tests/Unit/ThemeInputRendererTest.php` | 3840 | `08e96cb19722888b8fd102bc0ed2ecd28d4af9f3f4bd7b02f9c0250122bc52dd` |
| `tests/Unit/ThemePluginWidgetTest.php` | 2188 | `1bd0853d5359bd6783b77abc308630b162fe93762f467df565804d04c6d36ff4` |
| `tests/Unit/ThreadPrefixIconEnumTest.php` | 1103 | `398c339d47f09cc43cbad8bf4c3dd6c0624559a55b1edc26c20385846f493783` |
| `tests/Unit/ThreadSeoPluginUnitTest.php` | 1080 | `f917bb70f4c07be6881ae689854563b88ffe4b7b1edd49b566996dd1e51281d0` |
| `tests/Unit/TranslatableEntityTest.php` | 1415 | `e80bf9c098951ea0a2bcc86b8702e63c98c9fa844d0c2ab06dfc1d38bba424f6` |
| `tests/Unit/TranslatorPluralAndLocaleTest.php` | 2009 | `c8f8098b4c71f84ad59042c4e0a404085583f11b15954e7f79ebdbc86d733c22` |
| `tests/Unit/TranslatorTest.php` | 2313 | `e56192a69b15b4d8728220ec8450eb7183b28a4e63d2e05e4cd2b96af7a24c01` |
| `tests/Unit/TwoFactorAuthPluginUnitTest.php` | 1113 | `d67c7f45cb6eb725ea035998cd780bc55106a7104679d38c4fbc8f2001ee46ce` |
| `tests/Unit/TwoFactorAuthTest.php` | 1143 | `9a8248adf972dac3bdb6e96d68e8bb23d1c65b5f890faa16466a1f4efca10172` |
| `tests/Unit/TwoFactorRequiredSettingTest.php` | 860 | `8cdd599c26e9c05f26ef40baf3104854a35927340b1bd91dbd43ebc71094ac31` |
| `tests/Unit/UserStatusEnumTest.php` | 1843 | `237d241277ebd9ec03474b97d25204c9de848868a6b69c01ebcbfbfbc029e579` |
| `tests/Unit/ValidationRulesAndFormRequestTest.php` | 2387 | `b889cc3e175f0ea25bc037574746a62185ec6e07367d7d745d29646da9f14c62` |
| `tests/Unit/ValidationRulesDeepExhaustiveTest.php` | 8365 | `7d7b796050e5424ebc28c4819e84bb03c7c477241e039234938d63645a621f76` |
| `tests/Unit/ValidationRulesExhaustiveTest.php` | 7859 | `9149bf94bdcba748c61506c9648836a9a8a54850c85cde081d6ed100da7001ed` |
| `tests/Unit/ValueObjectsAndSpecificationsTest.php` | 3355 | `b287f13688724dde49a88a7552b0e0139d534452c233cbd139b83b1884f12fb3` |
| `tests/Unit/ViewComponentsAndTemplatesTest.php` | 4391 | `bc811df82ec9b0ff34059ca4168fb3d6b30100504a39c16de1ab92650d1be557` |
| `tests/Unit/ViewComponentsDeepRenderingTest.php` | 4902 | `f96c2764b2c5b823f3a7840e4357d099c6a1c6c63ebc438c47b7fc0ca1062656` |
| `tests/Unit/ViteAssetAndThemePreviewTest.php` | 1194 | `2496d30264eb36af29ca9c0a1811340a0bdffd706549eb873705d05add9ae6ff` |
| `tests/Unit/WebAuthControllerTest.php` | 722 | `ad1c7f7bee406e528d38a512e100c23590de8812f24c7a2016a89abc20d805e2` |
| `tests/Unit/WebhookTargetValidatorTest.php` | 1616 | `4970939fc05046c47e1a04e577eb0c3324e09b65e9e017bb3ba6224a93e251a0` |
| `tests/Unit/WebhooksModerationSeoTest.php` | 1332 | `07c627d397023e227193d7c937a8f290c4dd70442fbcf8b37451293f9bb3510e` |
| `tests/Unit/XssFilterHardeningTest.php` | 1498 | `8ef4377eb36d1c3001b75c29830c301e1831ddfb81f3cdbb69fbe80efa354f41` |
| `tests/bootstrap.php` | 2241 | `b55894a83a0441e3541b914dda762d1bd88c3dcd5388e671a2991d116f52ef27` |
| `tests/runner.php` | 812 | `7dc65d13466f3c8113b78dbc05ad55aa3329d190a6a8b7c9ea059522b97e4612` |
| `themes/default/.gitkeep` | 0 | `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` |
| `themes/default/admin/audit/index.php` | 444 | `19decc308e2f69fd86f104b3e5b7e686b317d0aedcda24b17ead821947b8723b` |
| `themes/default/admin/audit/view.php` | 2419 | `70f3fd57f5191f3c3776676e227b6a34da96a00da44c0252b08120cd8698a4d9` |
| `themes/default/admin/backups/add.php` | 1287 | `dbe6f1a5cc1c4074e74c870ab93b1f7a16da24dc57e6820a54714d711aab2396` |
| `themes/default/admin/backups/index.php` | 2503 | `2eb755568b01f78bd2e43689a784714f64b45d421f16d46f76410b4315232091` |
| `themes/default/admin/builder/add.php` | 1526 | `e0b43a34657544689be4b58f53a84bffcecdac5f18df3be8d891073096d5cf2f` |
| `themes/default/admin/builder/edit.php` | 1556 | `a8ed366ae7966464b32516e2d99a0ce7628903ff0e205790678aa7dc9b997bed` |
| `themes/default/admin/builder/index.php` | 2836 | `71af1f29bb5559d043868be3182825ca71643d25c82883f96cd9343d18f72ced` |
| `themes/default/admin/categories/add.php` | 2369 | `5af8c30968a88a38e7c31b4f83cf4c5ae5c7294e337f0515df122e9774f06963` |
| `themes/default/admin/categories/edit.php` | 2543 | `f587ca67147e79545e01fb97963df474aceff7dc03364851594e51f96f47b286` |
| `themes/default/admin/categories/index.php` | 2722 | `22b1eb291cd3fb99465e8f3567d134c87e6c2f16130a76bb0656d9b1a217e1d7` |
| `themes/default/admin/categories/partials/form.php` | 20826 | `bfaaea7485689bf7daa6f2d9ce6cc380cdb20743d71616815e7ff5cba312cf29` |
| `themes/default/admin/contact/index.php` | 1317 | `5d35bd71439a7692c5d76f35ab5e1441d66acb80eeb91ff0dd46b83bc0d7d9c8` |
| `themes/default/admin/dashboard/index.php` | 1392 | `e8a8dc5de0eff1030b6a53cb1fc83069cd543a2ac1d8662f0ea4428dc413b457` |
| `themes/default/admin/dashboard/partials/recent_members.php` | 6327 | `0a39f16802004463f5752129887cf25748f77ce05b1083e7dfd0bdb8f0109d96` |
| `themes/default/admin/dashboard/partials/recent_threads.php` | 3845 | `1abba257ca22df5e9dfdbbb64ae26e2b7e64de882b8912eb84ed4fa14d0f20b3` |
| `themes/default/admin/dashboard/partials/stat_cards.php` | 1660 | `2cf5e796c1808015c0c0e4db11f5c3bb5e79f0a94f8818da0daa9bb5c12b2a95` |
| `themes/default/admin/dashboard/partials/system_health.php` | 4340 | `7e3947d02f9061742f4d2d0fc5430ef3a2d4bc78f03778a967e4771662a7b628` |
| `themes/default/admin/errors/404.php` | 6167 | `a294d429d70f3fca57327791401d347f912e859d5059ff47312bd0c185d83be1` |
| `themes/default/admin/languages/add.php` | 1690 | `8297ec234dc109a61bfd382a2c45ae905ffe418655e5b71f50560ae52378d708` |
| `themes/default/admin/languages/edit.php` | 1309 | `9c840bd115583dea20f8c79b4eaa952ad17d0d447d1fe4a9b0ea98b00a138cae` |
| `themes/default/admin/languages/index.php` | 879 | `fc32cfeae009404144d115ce3375867a0b991d76147edc467adc11697c941e35` |
| `themes/default/admin/login/already_logged_in.php` | 5538 | `c99df909c8e1c3495aa63c450e64f823988bd81c589c6ce0fa6a2ebffe2de7d8` |
| `themes/default/admin/login/index.php` | 3308 | `0d0d4fe8b4e6d3b9f9033199b4715af3a9a5a6973b1a85c16bd3d5b4d3a63d40` |
| `themes/default/admin/logs/index.php` | 4169 | `47b822bbe57a6b87f970406af7a1542c95283c53b4acc444ff03143cf608b569` |
| `themes/default/admin/maintenance/index.php` | 7642 | `3d70027403e48a9d96e77d824d51f490d9fbe07e9e4d90101628c5df512495f4` |
| `themes/default/admin/media/index.php` | 2016 | `abed53ff236a76b8e61e2dcbf3f57129a3dc11384dbeff213d9b41814802972d` |
| `themes/default/admin/members/add.php` | 1850 | `cc2a643632162a734de01dadd57889c41112e9e46d1d8cb76029d42fda7c46e2` |
| `themes/default/admin/members/edit.php` | 2085 | `ddb93c4ed12b744a1f2a931cb58524a22e44a1a97f6651278342380c584b24e0` |
| `themes/default/admin/members/index.php` | 876 | `f78a6a681fb940435a8362e21b73ab8e049457a134f55d943eca7b1a14ba1e29` |
| `themes/default/admin/moderation/edit.php` | 3500 | `bff5f0af28067e34035fc64bd35f517d9c37e6d17c3ed7882daa768747a2160d` |
| `themes/default/admin/moderation/index.php` | 455 | `2d90463fdaaf9d53802011b3124e949a6a5a555a8946fed59a0629de9f11e424` |
| `themes/default/admin/notification-templates/add.php` | 1997 | `06760b3b59a36b9e3d715268e349aef49e740c47a98cc88f81929e5ce7fbc0d2` |
| `themes/default/admin/notification-templates/edit.php` | 2197 | `08be04f4d2e283372b9ec8d13380a13e563f198065afa79832e765428db91d82` |
| `themes/default/admin/notification-templates/index.php` | 1046 | `d674db6035b43404740be0f38d1e3acee3ad663812f0de6c3c940db08a20bf06` |
| `themes/default/admin/outbox/index.php` | 1293 | `f4a7bf0fbdf49c0f41ab64e17430bda47d988dc7904b55f042e7d92e093dd1e7` |
| `themes/default/admin/partials/footer.php` | 344 | `74891d63ca6e886c7f40e78340b4065b5178d76e615bd7bbc57b80f4ff49a59e` |
| `themes/default/admin/partials/head.php` | 8247 | `3ddffe19eacd21cc91fc1d0cac17e6872f288ffba656b117c59c5cffc40a514a` |
| `themes/default/admin/partials/header.php` | 17067 | `a2c7414a5252026ef2555c7a6e0374078919f0882e8a5bd2116ee011659a7cab` |
| `themes/default/admin/partials/mybb-header.php` | 130 | `2b66bb89c8b38c732933edcb10f80646dcf00720bf7437ea493f7806a2a66feb` |
| `themes/default/admin/partials/scripts.php` | 1221 | `ba35084e6306b2c474df182c0cd5c9d0ab81787855f2f1e97a3c297a7d397619` |
| `themes/default/admin/partials/sidebar.php` | 124 | `325effac58dd4ad3dc9c677ad93a269747fdb245278a7663c2d33c98d62e7647` |
| `themes/default/admin/partials/theme-customizer.php` | 7007 | `f3f45a5112b4b0ba049ca5051689ae52da2401c4e352a6a774c4a506fadb05d5` |
| `themes/default/admin/partials/wysiwyg-toolbar.php` | 4518 | `c0d6f27d2749c9116e85539475a76011df5787b3c7d669f069bac2018cc081ef` |
| `themes/default/admin/plugins/add.php` | 1308 | `0519af55daab05e6bbd1754efffcadeb5749cee7def9b091454aed2cfebc86e6` |
| `themes/default/admin/plugins/edit.php` | 1246 | `8e7a69bbaa7261d6b650a14a8418dc16883f6570c408885b1ebdb0787b991df5` |
| `themes/default/admin/plugins/index.php` | 879 | `9b0cec3d7e2b5bad4808f459a9c91ca4451b0acc19febde099e6636cd351b6cd` |
| `themes/default/admin/post-revisions/index.php` | 501 | `59393817a333981ba3c1c995a12996e2959057e1d31fc53de0dc06b30e131f15` |
| `themes/default/admin/post-revisions/view.php` | 4185 | `f236ea7ed1862e458ea31d6e5744df7905efb0f042d8fb5d7772246a40ddaf44` |
| `themes/default/admin/prefixes/add.php` | 1112 | `98af7691e8025ffe1cc7fc8e45ad1982b11ad4246216843c82b17971e8b1876a` |
| `themes/default/admin/prefixes/edit.php` | 1156 | `563ca4ca252bd838edd95800dfaef74b3865baefaa0aebe4ec6659a38dc8408c` |
| `themes/default/admin/prefixes/index.php` | 1134 | `21b2b3d817e57ffcded26d025ca58e5bdcf227edcdecf8d2f24c5abadb8d6066` |
| `themes/default/admin/private-messages/index.php` | 298 | `22e75de409cdb0240e9c4097518fe7a16a4aeb29aa4c82f2dd2f2e050ae3b79b` |
| `themes/default/admin/private-messages/view.php` | 2197 | `5a5855f68ebca61e558fc9620f74423e2edbe1b82fceb557ac691e22035cef9d` |
| `themes/default/admin/queue/index.php` | 1693 | `cfc9d7720463b5b8df6fb4bb3c637f0e115fce0df5559f8481c10b2da18f6c0b` |
| `themes/default/admin/queue/view.php` | 1270 | `95cf034d8c2014420e5ec75c4cdd425a7bba7888dba71755d7ec53c4bbe71e51` |
| `themes/default/admin/roles/add.php` | 2055 | `c666a92c6d2c615babd9cf4c6e35e90ecd814ffb7d960eb83bb5c7b28321dbfd` |
| `themes/default/admin/roles/edit.php` | 12423 | `20aeeb82f523ff191da15104e4d6dff03e6fbe5d17312dd470d77087adf24a10` |
| `themes/default/admin/roles/index.php` | 3861 | `b600fa2ce58317163f1c2930cf16c56359d99a5cf9b431bf92c676a7fd0b19a6` |
| `themes/default/admin/roles/partials/badge_designer.php` | 6576 | `5d8685a45313b28fb5e74c771cf7b0e08c8d50ddbbf21789ecaf4de6f336cef0` |
| `themes/default/admin/roles/partials/designer_controls.php` | 8469 | `4259f64ba4790c05ee9087c373848c43e31f09d1015a5ead8ddc97353a63479d` |
| `themes/default/admin/roles/partials/designer_html_editor.php` | 2564 | `ef8780e866555f42843e92da421a051896d02417cab707a4f7c07d9f9c189483` |
| `themes/default/admin/roles/partials/designer_icon_picker.php` | 7940 | `6a9b7c6c2bc7d445a38a7252dc72d2b3aaf5add9c86b3926f7a85b64df86cc93` |
| `themes/default/admin/roles/partials/designer_mode_selector.php` | 2330 | `6fa1db520ae053c6cfed608588b07df18bf723bd01f7a27847404b387f8d1cbb` |
| `themes/default/admin/roles/partials/designer_preset_panel.php` | 6592 | `06ac9355e00e670df9d83fdf60625ed510b07c42333bbb8030b5ffa82cbf7eb4` |
| `themes/default/admin/roles/partials/designer_preview.php` | 4380 | `ea61202bc0bac33ac8c077bda6ceed0384481409c5041399243060942943d68a` |
| `themes/default/admin/search/index.php` | 2955 | `c32cc169b9aeb80b236576652f38b7a92b35352bcf3a697632cb1afbdd449596` |
| `themes/default/admin/security-center/index.php` | 4839 | `6c1f6e55fd35a87ba68520755a67f24fcc567d9aaa18cac8e443a6091a7e92ba` |
| `themes/default/admin/settings/index.php` | 8872 | `765ab06d4fdb637a837ae22c6fe4fb9f418f9a908485a15cf9d6fbec74cbad3b` |
| `themes/default/admin/system/index.php` | 8547 | `cb5d403f8470568fa99c95ebbf4c53bf15ee4cdc78eaa8be52244e56bebf5a6e` |
| `themes/default/admin/tags/add.php` | 1468 | `41e1d4363de6dc3cbfb64405655422d4aadf48c7931bc93c36a3b5d02f4c2068` |
| `themes/default/admin/tags/edit.php` | 1614 | `a09473212a242329adb90c004b00c68d8aa0763b6bb15c419c14d4beaa345896` |
| `themes/default/admin/tags/index.php` | 858 | `fe2ea44c7568405fbbb3b4ebe52ac49037417f717c9f65118f26757e4a87cc2f` |
| `themes/default/admin/themes/add.php` | 1295 | `e2cf34507d227cde43634cdc93c86831dfd7e5dc76c5aece4f45240c659f6f52` |
| `themes/default/admin/themes/edit.php` | 1530 | `ab63f8bde0989c2faeb899da838dde3532edae38b05219e528e7fc6c5b4a9533` |
| `themes/default/admin/themes/index.php` | 870 | `6b12632ae460809a86f04440d8eedcc10917424d0e19179c27cf85d0780ffc20` |
| `themes/default/admin/tokens/index.php` | 479 | `a1542aaa8ba3597751b5765d63104495aa5c4ee5597101133684d7ce23efedab` |
| `themes/default/admin/topics/add.php` | 18461 | `c7325d2798802f49068b59935749a0da020a8c01e50503b1c051bcb9cf084320` |
| `themes/default/admin/topics/edit.php` | 18909 | `3552acd13bcc1b61d15485c82198f66396d982b17301a91f619c2eadae23e800` |
| `themes/default/admin/topics/index.php` | 1245 | `ae9ec406b564982b20b64db8665d41167843d8b643d3e40f7eef15e248c5ae1d` |
| `themes/default/admin/ui-showcase/index.php` | 9436 | `8e3a0e7d76beef261fefaf242d3dabc4fb8463d7999884865cda16434357f2b3` |
| `themes/default/assets/css/animations.css` | 662 | `d7f3c60b33650d9f55f4c51e0fb2af231c411f1b8498f5bbefc87952bd59d5ea` |
| `themes/default/assets/css/base.css` | 20065 | `4ecbd2c201949262bcc606d7be1af121ede4fc41ebf51fe9081bada528772a33` |
| `themes/default/assets/css/components.css` | 9296 | `bec1cb40e8f4724b01dc2bdd34f82e059a9db517e9df5ac80b7e0e1410dbe88b` |
| `themes/default/assets/css/layout.css` | 5048 | `28756e72cd7bd972c96499a0f07b528982c2fcae0f0a4bd8cbc2aa868485b951` |
| `themes/default/assets/css/postbit.css` | 4742 | `2377eab13b4e0660283c6e6b6a7a0d613a7141043042e07ddbef9c68932d8f97` |
| `themes/default/assets/css/sidebar.css` | 4709 | `99ff55d967f8288ddd39fd019d9a020411af3745414c3dc5b6629b91dfd4d5bb` |
| `themes/default/assets/css/style.css` | 213 | `e187624c6a3ead8fe06b6329f1675a0ace24d59e55cc6ba835e1142124566149` |
| `themes/default/assets/css/tokens.css` | 8969 | `b5e90eddd3b9fdac47d39e40a0665fed9783dd92fa752387ee3f83787dd33431` |
| `themes/default/assets/css/ui-framework.css` | 14151 | `e387028f3bf1d8901183f9fefaa8d9531cedd2492feb48187c824294e954ba06` |
| `themes/default/assets/css/utilities.css` | 6216 | `d9e4720238e76768c2d900ca57740dd217163d388bde7c6d4f8dbd07881350de` |
| `themes/default/assets/images/flags/de.png` | 99 | `4bf08b86243b0c5d79c196728100dd278a398ab57edaf56c871fceb9d879dbeb` |
| `themes/default/assets/images/flags/tr.png` | 279 | `ff9f42a374f310e7f778eac16582344a816e84ea466925c196c6659ed3d603ff` |
| `themes/default/assets/images/flags/us.png` | 252 | `09dd59a3417221f62c23c3abb37e9b598357502643a0ea9ad6561a50b2dcc1dc` |
| `themes/default/assets/js/builder/component-catalog.js` | 2154 | `8c1a935aa01c77b095eab22aafb7502e601fc7e38c7115a508d48be7fef4769f` |
| `themes/default/assets/js/builder/drag-drop.js` | 2302 | `694c374f2a7b03d735e337d162c543392573d93afc1034f8bea422f90f280a79` |
| `themes/default/assets/js/builder/page-builder.js` | 7409 | `eb42e49e1b41aad48bc7fc22c99d3fc52f2352b4e41650503f80c145ee286bf1` |
| `themes/default/assets/js/builder/settings-panel.js` | 3577 | `6cb0026eff0a325f89d55e7ad90533f3518169d847abbc903d416fc48773f276` |
| `themes/default/assets/js/core/api-client.js` | 999 | `790aee595c25009f92588f500793b89acae643545dbd0396880e557eb671c4a1` |
| `themes/default/assets/js/core/app.js` | 12942 | `a7c78b77a98b583b17f0d5e15a726c303f8adc770b4dc56c3859b631c3c9232a` |
| `themes/default/assets/js/core/event-bus.js` | 546 | `3bc5e8fc078a9746d27065b507f1eed334fd1f015598793d5b359fd826729feb` |
| `themes/default/assets/js/editor/custom-wysiwyg.js` | 5058 | `f38a676747201d08628bdad1f55c23db2577dfa59aa8f768bc40f35a5734f3b6` |
| `themes/default/assets/js/header.js` | 707 | `7179724f7a37e15991a09da8c738e6a1c0e06e09ee6365f907a9865e14e1a0a3` |
| `themes/default/assets/js/postbit.js` | 4598 | `059afa0d1b553a96eda068d7a86e98b24603295436ba48c3a6f1add1057af041` |
| `themes/default/auth/login.php` | 1994 | `362f76d7b8216b4d822904a807b8d686324236593a3a49e01249b966f9a21a35` |
| `themes/default/auth/register.php` | 1908 | `6a688c92e10d0f6ca3e1e16a96eba3ecc69d38f364d0091f19cdd908da8dff92` |
| `themes/default/categories/show.php` | 17338 | `f657689d93496e15e72500fe72d7176659a0c0d3408845f4f27e2777d162473e` |
| `themes/default/errors/403.php` | 2084 | `a4cc12db7a41c7f2ae528dfffc8d7d629472b1af33d24298a63be40d978fd42d` |
| `themes/default/errors/404.php` | 2101 | `451efd442e6740fd8fef15705bbd46fbf94ba265d49e214edef06bdee3e70425` |
| `themes/default/errors/500.php` | 15115 | `ea3c735aa03728214f1c5e6abd14f6b58e97c070991e6397105f0b82e1bbacda` |
| `themes/default/gamification/leaderboard.php` | 2609 | `efef1f4eabf6d01e91b84de78ec930cee6a47f242a784ea199cee841d96e3b8e` |
| `themes/default/gamification/shop.php` | 2022 | `b033febbc37cd1ab954605f4450735bb984f79ba9ae653dc3076880796a6ad7f` |
| `themes/default/header.schema.json` | 2169 | `4b14c8ee9cfd9145bae7f26009f31dc2d1543574154f49739964e416afc4f1b1` |
| `themes/default/layouts/admin.php` | 3024 | `8aa3a858eb7dec72a2b66f535105fe113f1bf3bfbb88016148cd1ac5a0ec5e63` |
| `themes/default/layouts/main.php` | 317 | `144c784d10f83c7b6bc1f05fd48e2211519a63fe16adff8719033932bc604414` |
| `themes/default/notifications/index.php` | 4836 | `15f75a3a3c9fa3b630cfdb3852bc6a571d8c46d9df0e008b9f8d662049eb2803` |
| `themes/default/partials/breadcrumbs.php` | 2518 | `b1ebb48af081b62f5eedc1da1b28a18b9551820b2e2a3140e5a1966a29fd60ba` |
| `themes/default/partials/footer.php` | 8093 | `d0c9472ced4c53f536a3d1aef384031685ed11b90291e2e93c2e6599746c0258` |
| `themes/default/partials/forum-statistics.php` | 6774 | `16365d2b1e0e798737994e58d07f7249b0630a6dabff614f93fd72aa250de291` |
| `themes/default/partials/head.php` | 2816 | `c065a0861ba2b648658bf911a3c478e03ee82616fda3334f89ed31feda3d42d8` |
| `themes/default/partials/header-mobile-menu.php` | 1324 | `b9eb4e4e68b048ba7fd2b72b8c4b5b172a62892afdc26c2d941f60cb9bbf6696` |
| `themes/default/partials/header-nav.php` | 7628 | `5c194042265c054c3750fece02ed29d75ad9f0fb564d9a36763115e5ec46d6d1` |
| `themes/default/partials/header.php` | 1674 | `0c1a984a35cc445cdc836c8962299679029e6ffbd17b23ce0cf99f4b931c874f` |
| `themes/default/partials/language-switcher.php` | 1596 | `c79d2f4c20f62de1cf89386e1cff5320f465c2a1ed976ed062bb5b4212fd1670` |
| `themes/default/partials/mini-header.php` | 3203 | `785d1686bf0b95d46794462912e7d67349216c08baf96c5a779603b6d309d94a` |
| `themes/default/partials/postbit.php` | 11430 | `458ff5120aedb995b16a78fbe6c2c03b14f827f14db1712101c060bfe198bfe5` |
| `themes/default/partials/scripts.php` | 107 | `b91237ed008929f812eb5fb785168abefd554a978c4f1fcff9128329ae5d2e6e` |
| `themes/default/partials/sidebar.php` | 10728 | `ddbc97198c6bc88af9d4c3589d2ebbf38f24ac3e63274b1ee267b8a74c965424` |
| `themes/default/partials/theme-customizer.php` | 5702 | `96e2e8ee2c5bb121ef0b83c9f599c6e3b71fabce0d92422568a4b6faccf11028` |
| `themes/default/partials/thread_prefix.php` | 1009 | `cb5ddfd7f42bf031aa276543631cd7903f9d59bd6ebd1b74321e9fbd73060c6e` |
| `themes/default/postbit.schema.json` | 1528 | `3c7b2c612917a3dfbcadb9d5e5d243c6913f144b39a32f457e7f2b796fd4a831` |
| `themes/default/theme.json` | 970 | `f5ce6a54b1116f56d728b43dd4ec948cea9443820b57c8e844062bb357e411a9` |
| `themes/default/threads/create.php` | 25985 | `083bc1813cb9378b3b96e4049549a6200eb8afb491b0bf0282e6e85e44a48527` |
| `themes/default/threads/edit.php` | 26143 | `a15f04de8bc8dfdf73e59585cc0bc964ea4ed6d31f6b980242891050947345bb` |
| `themes/default/threads/index.php` | 10731 | `26cc44057fab8069acb4a507f13e250b62822f735b757dba1568a2eb6927c5e6` |
| `themes/default/threads/page.php` | 2954 | `b043182c098299d89db603f2f210b1c0f904191336df2dfde3118dca56c3a177` |
| `themes/default/threads/show.php` | 8813 | `e19a3e4d6527aa365f3763ac04f45674dab0bdc10e844f43e6003dc9f551b0a9` |
| `themes/default/user/profile.php` | 4194 | `dc50447c61a1e77dc36b1a67a9a0072fafe44c2bc0385e81d3a83d44ca43980f` |
| `themes/default/user/sessions.php` | 4110 | `0c5342ba348892409456df7c062bddd34c6d4b0cdbfa2e5528b94dabd357b7b7` |
| `themes/default/vite.config.js` | 444 | `b7dd1d0efe8497129b2ea6df68602ce31280ef56270aa41835aee2c26ed1c094` |
| `themes/light/theme.json` | 411 | `850479a0a69a51cdeff8d8e91fb52984f4db91e65e4dcbe5b47f27e71bef85bc` |

## 2026-09-10 tasarım planı ek kaydı

Bu ek yalnız bu oturumda eklenen planı ve güncellenen kök CHANGELOG dosyasını kapsar. Yukarıdaki kaynak envanteri tam olarak yeniden üretilmemiştir; önceki kaynak hashleri kendi snapshot tarihine aittir. Uygulama kodunun başlangıç referansı `08c2eb2` commit’idir.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `docs/roadmap/ana-sayfa-tasarim-plani.md` | 13162 | `5477b6cd72e75c47d3306e55631a853ef9a68868763c6d938b956e7cf109a2bb` |
| `CHANGELOG.md` | 32518 | `accdd814c85a92d6ec15caacf6215813660385793dbdf6d24f70f0cdf4fe6ad3` |


## 2026-09-11 — URL dili ve tarih planı dokümantasyon eki

Bu ek yalnız aşağıdaki dokümantasyon dosyalarının bu görev sonundaki durumunu kaydeder. Eski kaynak envanteri yeniden üretilmemiştir; kodun veya önceki test sonuçlarının güncellendiği anlamına gelmez.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` | 33037 | `9a2931ec2326dd7bb360bb82cb61dcac919b4a6fe0ce03bdaada652a4a65c03e` |
| `CHANGELOG.md` | 44435 | `61c135a262941e603b103bb594d8fb57e42376aad06755c9ed35f858d79c48a1` |
| `memory.md` | 8263 | `e34858395111d4d78febeedcb369372a8c61f8ee6b66a9af3daf21003fb94315` |


## 2026-09-11 — URL/tarih planı sürüm 2 dokümantasyon eki

Bu ek aşağıdaki dosyalar için önceki planlama ekinin yerini alan güncel hashleri verir. Kaynak kod envanteri yeniden oluşturulmamıştır; uygulama ve test doğrulaması iddiası içermez.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` | 52940 | `338efc4117d5634e991abe988af235ab24630859839ae125bee7bdbbefe872de` |
| `CHANGELOG.md` | 45005 | `cafd12298d6f65734a3ea9ffb8d0adffe9d8d8f28bddb80cec23bba62f81f14c` |
| `memory.md` | 11507 | `2ab98ca075bb6e96777724bcada1ae5b863efafab3572cdcce4a5bc6b4e76499` |


## 2026-09-12 — Altyapı, performans ve kullanılabilirlik planı dokümantasyon eki

Bu ek yalnız aşağıdaki dokümantasyon dosyalarını kaydeder. Önceki kaynak snapshot'ı yenilenmemiştir; güncel uygulama veya test/performans doğrulaması iddiası içermez.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `docs/roadmap/altyapi-performans-ve-kullanilabilirlik-plani.md` | 31773 | `16a033ba5c7f1b0b900fbeeb918e5ae9d43c5d4106c8eb2b15f6ee0d13f4b177` |
| `CHANGELOG.md` | 52762 | `a5112a6809dc35302d9f640c491370f8c229e9c668db12850ab2bf1b3f9b6e29` |
| `memory.md` | 34166 | `27837aa1866c85577ebb9c353fe2eada7a29b32f56dc5fec358f38542b5d0592` |


## 2026-09-12 — DevTools startTime düzeltmesi kısmi kaynak eki

Yalnız aşağıdaki dosyalar için güncel hash kaydıdır; önceki tam kaynak snapshot'ı yenilenmemiştir. Derlenmiş varlıklar kendi asset manifestlerinde izlenir.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `resources/assets/js/theme-customizer.js` | 9707 | `261db26b82ea9ab5594277ba19017f035b40d5325a470e1ac8efeb007fdea6ac` |
| `public/assets/js/theme-customizer.js` | 8823 | `a06f315a8089b7ea290bade0873eb8b777fc4d4090ee323fd4d52d7c67fcc216` |
| `themes/default/assets/js/core/vitals.js` | 4804 | `5de6c7e818403cf3c1fc9208223dc8c0886cc41f2d5ccbd411967b261b952d2e` |
| `tests/Frontend/web-vitals.test.js` | 3824 | `15d5678593e842b55b33fc46bb1a335076e4342b943a023655d4d94b476d1dfc` |
| `tests/Frontend/theme-customizer-runtime.test.js` | 1921 | `67b24498ec82575fef10c96805ad2d1a7c70d64b0f385bb2426ac1d69141f85d` |
| `CHANGELOG.md` | 54147 | `e02e8b692acfcefbc981821c36de5677da310dbe2840dbbf95c631b135ccd8f6` |
| `memory.md` | 35504 | `0b8d177b68d3d19e41bfd7da8fd919a7630d27fa253ffd842baa3f61d2c57cbe` |


## 2026-09-12 — CSS preload düzeltmesi kısmi kaynak eki

Yalnız bu düzeltmeyle değişen kaynak/dokümantasyon hashleri; tam kaynak snapshot'ı yenilenmedi.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `themes/default/partials/head.php` | 7257 | `81fc9979d849fc0cc1cbe971b72b011d094d7d897b4e55a4d2fd7db1bdb002b9` |
| `CHANGELOG.md` | 54820 | `de81ac80498f46517de5706aa38611f5d56c336b55dfc66ac0c40518120d5d0d` |
| `memory.md` | 35892 | `3055ba855ff5e3e5218b743a28e6210777f562900cf7e96bdf9689d8a8ea53d3` |


## 2026-09-12 — Overview responsive ve arama planı dokümantasyon eki

Yalnız aşağıdaki dokümantasyon dosyalarının güncel hashleri; önceki kaynak snapshot'ı yenilenmedi. Uygulama veya yeni test sonucu iddiası içermez.

| Dosya | Bayt | SHA-256 |
| --- | --- | --- |
| `docs/roadmap/overview-responsive-ve-arama-iyilestirme-plani.md` | 34661 | `f7ebb4ec74385af6d3cfc4d39f59b20c564328f10cd8059b1a3a7aca390d4038` |
| `CHANGELOG.md` | 55758 | `08fe27f79f3c1807ccfe3c07bb875d60461702147b9152b8040fac96b279c070` |
| `memory.md` | 36382 | `0f6c48bc7906ff2645c5792a2bb882e692ac9194ebcb234b66d2c5c7e15f90d3` |
