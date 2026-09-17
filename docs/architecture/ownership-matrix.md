# Mimari Sahiplik ve Bağımlılık Matrisi (Ownership Matrix)

Bu doküman, projede yer alan temel katmanların, modüllerin ve uzantıların sahiplik sınırlarını ve sözleşmelerini tanımlar.

---

## Katman Sahipliği

| Katman | Konum | İzin Verilen Bağımlılıklar | Yasak Bağımlılıklar | Sahiplik Amacı |
|---|---|---|---|---|
| **Framework Core** | `framework/src` | Yalnızca `PSR-11`, `PSR-7`, `PSR-15` standartları | `App\*`, `Plugins\*`, `Database\*`, somut ürün servisleri | Bağımsız, genişletilebilir mikro çekirdek motoru |
| **App Core** | `app/Core` | `Framework\*`, standart PHP kütüphaneleri | `App\Modules\*`, `App\Plugins\*`, `App\Domain\*` | Ürün çalışma zamanı temeli, konfigürasyon ve boot |
| **App Adapters** | `app/Adapters` | `Framework\*`, `App\Core\*`, `App\Settings\*` | Doğrudan eklenti somut mantığı | Framework ve ürün çalışma zamanı arasındaki köprü |
| **Modules (8)** | `app/Modules` | Kendi Domain/Application/Infrastructure katmanları, `App\Shared\*`, tüketici portları | Diğer modüllerin iç altyapı sınıfları (yalnızca port ve shared domain) | Temel işlevsel alanlar (Forum, Identity, vb.) |
| **Plugins (50)** | `app/Plugins`, `plugins` | Eklenti sözleşmeleri, tüketici portları, `App\View\*` | Çekirdeği değiştirme veya doğrudan çapraz eklenti çağrıları | Opsiyonel genişletmeler ve entegrasyonlar |

---

## Tüketici Portları Matrisi

| Tüketici | Port Arayüzü | Sağlayıcı / Adaptör | Fallback / Yokluk Durumu |
|---|---|---|---|
| `ThreadWebController` | `AiSummaryPortInterface` | `AiAssistantPlugin` (`AiSummaryRepositoryInterface`) | `NullAiSummaryPort` (özellik sessizce gizlenir) |
| `PageBuilderEngine` | `ComponentRegistry` | `ForumOverviewPluginServiceProvider` (`boot()`) | Bileşen kaydedilmemişse pas geçilir |
| `PageBuilderRenderer` | `SlotRegistry` (`ownerId`) | Eklenti ID'leri (`forum_overview`, `blog`) | Slot filtreleme kanonik ID üzerinden yapılır |
| `ExperienceServiceProvider` | `CustomPageRepositoryInterface` | `PageBuilderPluginServiceProvider` | Eklenti kendi sağlayıcısında alias bağlar |
| `ExperienceServiceProvider` | `MalProfileRepositoryInterface` | `MyAnimeListPluginServiceProvider` | Eklenti kendi sağlayıcısında alias bağlar |

---

## Yaşam Döngüsü ve Katkı Sözleşmeleri

| Katkı Türü | Sözleşme Arayüzü | Kurulumcu (Installer) | Çalışma Zamanı Adaptörü |
|---|---|---|---|
| **Route** | `RouteContributorInterface` | `RouteInstaller` | `RouterInterface` (`AppRouterAdapter` / `Router`) |
| **Middleware** | `MiddlewareContributorInterface` | `MiddlewareInstaller` | `PipelineInterface` (`Pipeline`) |
| **Translation** | `TranslationContributorInterface` | `TranslationInstaller` | `TranslatorInterface` (`Translator`) |
| **View** | `ViewContributorInterface` | `ViewInstaller` | `TemplateEngine` / `ViewSourceRegistry` |
| **Command** | `CommandContributorInterface` | `CommandInstaller` | `App\Console\Kernel` |
| **Event / Listener** | `EventContributorInterface` | `EventInstaller` | `EventDispatcher` |
| **Schedule** | `ScheduleContributorInterface` | `ScheduleInstaller` | `ScheduleRunner` |
| **Menu** | `MenuContributorInterface` | `ContributionAggregator` | Navigasyon ve Menü Motoru |
| **Permission** | `PermissionContributorInterface` | `ContributionAggregator` | Yetkilendirme Motoru |
| **Slot** | `SlotContributorInterface` | `ContributionAggregator` | `SlotRegistry` |
| **Migration** | `MigrationContributorInterface` | `MigrationCoordinator` | CLI `extension:migrate` |
