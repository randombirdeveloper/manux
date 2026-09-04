> Son güncelleme: 2026-09-03

# Testler

Test framework'ü PHPUnit 10.5'tir. `phpunit.xml`, `tests/bootstrap.php` ile başlar; testte `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `QUEUE_DRIVER=sync`, `OAUTH_ENABLED=true` ayarlanır. `tests/runner.php`, platforma göre PHP ikilisini seçip PHPUnit'i çağırır; `TestIsolationExtension` test sonrası izolasyonu sağlar ve `/tmp` dizinindeki geçici SQLite dosyalarını otomatik temizler.

| Suite | Dosya sayısı | Test sayısı | Assertion sayısı | Kapsam |
|---|---:|---:|---:|---|
| `tests/Architecture` | 32 | 109 | 4.645 | Layer bağımlılıkları, strict types, rota/izin sözleşmesi, i18n eşitliği, CSP/asset, migration immutability, entity magic-method politikası, ham SQL allowlist, repository binding kapsamı ve test izolasyonu |
| `tests/Unit` | 137 | 500 | 1.702 | Container/router/PSR-7, CQRS handler'ları, keyset cursor, middlewares, domain değerleri, güvenlik, cache, i18n, view components, plugin servisleri |
| `tests/Feature` | 18 | 71 | 991 | Controller ve kurumsal/kategori-konu özelliklerinin geniş davranış testleri, reaksiyonlar ve tenant izolasyonu |
| `tests/Integration` | 119 | 564 | 5.729 | HTTP yaşam döngüsü, DB/ORM/migration, tenant repos, queue/outbox, eklenti yaşam döngüsü, API, OAuth, tema, storage, arama fallback'i, rota sözleşme matrisi |
| `tests/Performance` | 2 | 6 | 26 | Sorgu sayısı regresyonu, fixture benchmarkları ve veritabanı performans kontrolleri |
| **Toplam** | **308** | **1.250** | **13.093** | **0 failure, 0 error, 4 deprecation, 5 skipped (Exit code: 0)** |

## Önemli test eşleşmeleri

- Rotalar/API/güvenlik: `ExhaustiveRouteMatrixContractTest`, `RouteRegistrationIntegrationTest`, `ApiVersioningAndRoutingTest`, `ApiPrincipalAndScopeSecurityTest`, `ApiMutationAuthenticationTest`, `SecurityHardeningTest`.
- Veri/CQRS: `DatabaseOrmTest`, `RepositoryPatternTest`, `CqrsAndOutboxDeepPipelineTest`, `MigrationContractLifecycleTest`, `UpdateThreadHandlerTest`, `DeleteThreadHandlerTest`, `AcceptSolutionHandlerTest`.
- Görünüm/tema: `ThemeEngineTest`, `ThemeMarketplaceAndCompilerTest`, `PageBuilderAndDataBindingTest`, `ThreadWebControllerFlowTest`, `ViewComponents*Test`.
- Eklentiler/entegrasyonlar: `ReputationStorePluginTest`, `LiveInteractionsPluginTest`, `AiAssistantPluginTest`, `DatabaseSearchFallbackTest`, `ImageProcessorDeepTest`, `QueueWorker*Test`.
- Mimari & Sözleşmeler: `ArchitectureBoundaryPolicyTest`, `RawSqlAllowlistTest`, `RepositoryBindingCoverageTest`, `SilentCatchPolicyTest`, `LayerDependencyAndExceptionPolicyTest`.
- Frontend & E2E: `tests/Frontend/` (Vitest + jsdom konfigürasyonu), `tests/E2E/` (Playwright E2E spec'leri).

## Çalıştırma

```bash
php tests/runner.php --display-warnings --display-deprecations
# veya
php -d zend.assertions=1 vendor/bin/phpunit
```

2026-09-04 tarihinde sistem PHP 8.5.9 ile tam süit çalıştırıldı:
**1.250 test, 13.093 assertion; 0 assertion failure, 0 error, 4 deprecation, 5 kasıtlı atlama, %100 başarılı (Exit Code 0).**
