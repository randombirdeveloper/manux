# Refactoring Baseline — Başlangıç Metrikleri

**Tarih:** 2026-09-17
**Amaç:** Çekirdek Bağımsızlığı, SOLID ve Dosya Parçalama refactoring'i öncesi mevcut durumu kaydetmek.

## Başlangıç Metrikleri

| Metrik | Değer |
|--------|-------|
| Toplam PHP satır (`app/`) | 177.091 |
| `use App\Plugins\*` core'da (Auth/Core/Database/framework) | 9 import |
| `function_exists('app') && app()` (service locator) | 387 çağrı (232 dosya) |
| `PluginManager::isPluginAttached()` tüketicileri | 10 çağrı (5 dosya) |
| `Hook::doAction/applyFilters` (app/Plugins hariç core) | 12 çağrı |
| 300+ satır PHP sınıf dosyası (lang/view/metadata hariç) | ~40 dosya |
| Legacy hook sistemi toplam tüketici | 25 çağrı |
| `config/modules.php` provider FQCN | 8 hardcoded |
| `config/providers.php` provider FQCN | 11 hardcoded |
| PHPStan level | 8 |
| Mevcut mimari test sayısı | 40 test dosyası |

## Core'daki Plugin Import'ları (9 ihlal)

```
app/Auth/Policies/MediaEntryPolicy.php         → use App\Plugins\MediaLibraryPlugin\*  (2 import)
app/Auth/Policies/MediaCustomListPolicy.php     → use App\Plugins\MediaLibraryPlugin\*  (2 import)
app/Auth/Policies/MediaTierListPolicy.php       → use App\Plugins\MediaLibraryPlugin\*  (2 import)
app/Auth/Policies/MediaTierTemplatePolicy.php   → use App\Plugins\MediaLibraryPlugin\*  (2 import)
app/Auth/TotpService.php                        → use App\Plugins\TwoFactorAuthPlugin\* (1 import)
```

## 300+ Satır PHP Dosyaları (lang/view/metadata hariç)

```
570  app/Database/Plugin/ForumOverviewDatabaseService.php
524  app/Infrastructure/Services/DefaultDirectMessageManager.php
509  app/Plugins/BlogPlugin/HTTP/Controllers/BlogPublicController.php
509  app/Database/MemoryPdo.php
507  app/Plugins/MediaLibraryPlugin/Infrastructure/Http/Routes/api.php
506  app/Modules/Discovery/Infrastructure/Persistence/DatabaseSearchQueryPort.php
504  app/Modules/Experience/Infrastructure/Http/Routes/theme_api.php
458  app/I18n/IntlDateTimeFormatterAdapter.php
441  app/Cache/HybridCacheManager.php
440  app/Application/Moderation/ModerationPermissionService.php
436  app/View/Theme/StyleLoader.php
429  app/Http/Controllers/Web/Forum/ThreadMutationController.php
421  app/Plugins/PluginManager.php
420  app/Navigation/SidebarConfig.php
416  app/Database/EntityPersister.php
412  app/Modules/Operations/Infrastructure/Http/Routes/admin_maintenance.php
412  app/Modules/IdentityAccess/Infrastructure/Http/Routes/social_api.php
409  app/Database/Search/DatabaseSearchService.php
401  app/Settings/SettingsSchemaManager.php
401  app/Modules/Experience/Infrastructure/Persistence/DefaultPageLayoutProvider.php
401  app/Http/Controllers/Web/Forum/ThreadDetailPresenter.php
399  app/Modules/IdentityAccess/Infrastructure/Http/Routes/auth_routes.php
387  app/Http/Router.php
386  app/Plugins/BlogPlugin/Infrastructure/Persistence/PdoBlogPostRepository.php
380  app/Core/Container.php
378  app/Modules/Messaging/Infrastructure/Http/Routes/api.php
376  app/Modules/Experience/Infrastructure/Persistence/DefaultLayoutBlueprints.php
376  app/Database/Query/QueryBuilder.php
373  app/Plugins/BlogPlugin/Infrastructure/Http/Routes/web.php
371  app/Console/Commands/DbImportSqliteCommand.php
370  app/View/Components/Forum/DiscussionIndexRenderer.php
367  app/Cache/RedisCacheDriver.php
357  app/Plugins/BlogPlugin/HTTP/Controllers/AdminBlogController.php
357  app/Database/EntityReader.php
356  app/Navigation/MybbHeaderBuilder.php
353  app/Plugins/ForumOverviewPlugin/DTO/OverviewSettings.php
352  app/Modules/Experience/Infrastructure/Http/Routes/web.php
351  app/Modules/Operations/Infrastructure/Http/Routes/admin_queue_ops.php
350  app/Plugins/BlogPlugin/Migrations/CreateBlogTablesMigration.php
349  app/Form/FormFieldRenderer.php
```

## Core→Module Interface Import'ları (İzlenmeli)

```
app/Auth/EmailVerificationManager.php   → App\Modules\IdentityAccess\Domain\Repository\* (interface)
app/Auth/PasswordResetManager.php       → App\Modules\IdentityAccess\Domain\Repository\* (interface)
app/Auth/RbacEngine.php                 → App\Modules\IdentityAccess\Domain\Repository\* (interface)
app/Auth/GuestIdentityService.php       → App\Modules\IdentityAccess\Domain\Repository\* (interface)
app/Database/Repositories/Database*     → App\Modules\IdentityAccess\Domain\Repository\* (interface)
```

## Paralel Plugin/Hook Sistemleri

1. **PluginManager** (app/Plugins/PluginManager.php, 422 satır) — instance-based addAction/doAction/applyFilters
2. **Hook** (app/Events/Hook.php, 119 satır) — static addAction/doAction/addFilter/applyFilters
3. **HookBus** (app/Events/HookBus.php) — interface-based hook bus
4. **Framework Extension** (framework/src/Engine/BootCoordinator.php) — manifest-based, hedef sistem
