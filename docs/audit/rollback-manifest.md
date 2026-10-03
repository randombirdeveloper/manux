# Çalışma Ağacı Koruma ve Geri Dönüş Manifesti (Rollback Manifest)

Bu belge, denetim, sağlamlaştırma ve optimizasyon çalışmaları başlamadan önce çalışma ağacında bulunan kullanıcı değişikliklerinin ve dosya durumlarının korunması amacıyla oluşturulmuştur.

## 1. Koruma İlkeleri
1. Kullanıcı tarafından yapılan değişiklikler (`extension.json` yetenek güncellemeleri, tenancy, privacy, monitoring bileşenleri vb.) silinmeyecek ve ezilmeyecektir.
2. Denetim sırasında yapılan ekleme ve düzeltmeler bu çalışma ağacının üzerine kontrollü ve geriye alınabilir (atomic) adımlarla inşa edilecektir.
3. Herhangi bir aşamada beklenmeyen bir hata durumunda, bu manifestte listelenen referans durumuna geri dönülecektir.

## 2. Önceden Var Olan Değişiklikler Envanteri

### 2.1. Değiştirilmiş İzlenen Dosyalar (Tracked Modified)
- CI & Yapılandırma: `.github/workflows/ci.yml`, `routes.manifest.json`, `tests/bootstrap.php`
- Çekirdek & Altyapı: `app/Application/Admin/Plugins/PluginAdminService.php`, `app/Console/Kernel.php`, `app/Database/Connection.php`, `app/Http/Controllers/Admin/AdminPluginController.php`, `app/Http/Middlewares/TenantContextMiddleware.php`, `app/I18n/Translator.php`, `app/Plugins/PluginManager.php`, `routes/web.php`
- Eklenti Bildirimleri (64 adet `extension.json` dosyası): Tüm eklentilerin yetenek (`capabilities`), sözleşme sürümü (`contract_version`) ve uyumluluk tanımları.
- Çeviri Dosyaları: `app/Modules/Operations/Resources/lang/{de,en,tr}/cli.php`, `tests/Fixtures/snapshots/translation_snapshot.json`
- Tema & Görünümler: `app/Plugins/BlogPlugin/Resources/views/frontend/show.php`, `app/View/Components/Forum/ReplyEditorComponent.php`, `themes/default/partials/head.php`
- Üretilen Eserler: `docs/openapi.yaml`, `public/openapi.json`, `public/sitemap.xml`, `public/sitemap-threads-1.xml`, `storage/memory_db.json`

### 2.2. Eklenen Yeni / İzlenmeyen Dosyalar (Untracked Features)
- Tenancy ve İzolasyon:
  - `app/Tenancy/Contracts/TenantAwareRepositoryInterface.php`
  - `app/Tenancy/TenantAwareRepositoryTrait.php`
  - `app/Tenancy/TenantContext.php`
  - `app/Tenancy/TenantScopedQueryBuilder.php`
  - `tests/Architecture/TenantIsolationArchitectureTest.php`
  - `tests/Integration/Tenancy/`
- Eklenti Yetenek Modeli:
  - `app/Plugins/CapabilityEnforcer.php`
  - `app/Plugins/PluginCapability.php`
  - `app/Plugins/PluginManifest.php`
  - `app/Plugins/Exceptions/`
  - `tests/Architecture/PluginCapabilityModelTest.php`
  - `tests/Unit/Plugins/PluginCapabilityTrustTest.php`
- Yeni Eklentiler:
  - `app/Plugins/AnimeEmotesPlugin/`
  - `app/Plugins/ContentShieldPlugin/`
  - `tests/Unit/Plugins/AnimeEmotesPluginTest.php`
  - `tests/Unit/Plugins/ContentShieldPluginTest.php`
  - `tests/Integration/Plugins/AnimeEmotesIntegrationTest.php`
  - `tests/Integration/Plugins/ContentShieldIntegrationTest.php`
- Gözlemlenebilirlik & Telemetry:
  - `app/Monitoring/` (SloChecker, Telemetry, Export)
  - `app/Http/Middlewares/TelemetryMiddleware.php`
  - `app/Http/Middlewares/ApiDeprecationMiddleware.php`
  - `tests/Architecture/MonitoringArchitectureTest.php`
  - `tests/Unit/Monitoring/`
- Gizlilik ve Güvenlik:
  - `app/Privacy/` (Anonymization, Purge, Export)
  - `app/Console/Commands/PrivacyExportCommand.php`
  - `app/Console/Commands/PrivacyPurgeCommand.php`
  - `tests/Architecture/PrivacyArchitectureTest.php`
  - `tests/Integration/Privacy/`
- Rota Yönetimi & Doğrulama:
  - `app/Console/Commands/RoutesExportCommand.php`
  - `app/Console/Commands/RoutesVerifyCommand.php`
  - `app/Core/Routing/ApiLifecycleSchedule.php`
  - `app/Core/Routing/Export/`
  - `docs/permission-matrix.json`
  - `tests/Architecture/RouteCatalogDriftTest.php`
- Yedekleme Doğrulama:
  - `app/Database/Backup/BackupVerificationService.php`
  - `app/Console/Commands/BackupVerifyCommand.php`
  - `tests/Integration/Database/BackupVerifyTest.php`
  - `scripts/backup-restore-test.sh`

## 3. Geri Dönüş ve Kurtarma Senaryosu (Rollback Procedure)
Eğer denetim veya optimizasyon sırasında geri dönüş gerekirse:
1. Son commit (`2d6719af chore(audit): apply end-to-end hardening plan`) referans noktasıdır.
2. Faz bazlı oluşturulan dosyalar tek tek geri alınabilir.
3. Veritabanı seviyesinde `storage/database.sqlite` veya MariaDB yedeği restore edilebilir.
