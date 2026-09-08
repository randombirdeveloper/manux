> Son güncelleme: 2026-09-03

# Testler

Test framework'ü PHPUnit 10.5'tir. `phpunit.xml`, `tests/bootstrap.php` ile başlar; testte `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `QUEUE_DRIVER=sync`, `OAUTH_ENABLED=true` ayarlanır. `tests/runner.php`, platforma göre PHP ikilisini seçip PHPUnit'i çağırır; `TestIsolationExtension` test sonrası izolasyonu sağlar ve `/tmp` dizinindeki geçici SQLite dosyalarını otomatik temizler.

| Suite | Dosya sayısı | Test sayısı | Assertion sayısı | Kapsam |
|---|---:|---:|---:|---|
| `tests/Architecture` | 32 | 111 | 4.873 | Layer bağımlılıkları, strict types, rota/izin sözleşmesi, i18n eşitliği, CSP/asset, migration immutability, entity magic-method politikası, ham SQL allowlist, repository binding kapsamı ve test izolasyonu |
| `tests/Unit` | 138 | 511 | 1.730 | Container/router/PSR-7, CQRS handler'ları, keyset cursor, middlewares, domain değerleri, güvenlik, cache, i18n, markdown formatter, view components, plugin servisleri |
| `tests/Feature` | 18 | 71 | 991 | Controller ve kurumsal/kategori-konu özelliklerinin geniş davranış testleri, reaksiyonlar ve tenant izolasyonu |
| `tests/Integration` | 120 | 640 | 6.305 | HTTP yaşam döngüsü, DB/ORM/migration, tenant repos, queue/outbox, eklenti yaşam döngüsü, API, OAuth, tema, storage, arama fallback'i, rota sözleşme matrisi, erişim matrisi ve boundary kontrolleri |
| `tests/Performance` | 2 | 6 | 26 | Sorgu sayısı regresyonu, fixture benchmarkları ve veritabanı performans kontrolleri |
| **Toplam** | **310** | **1.339** | **13.925** | **0 failure, 0 error, 1 deprecation, 5 skipped (Exit code: 0)** |

## Önemli test eşleşmeleri

- Rotalar/API/güvenlik: `ExhaustiveRouteMatrixContractTest`, `RouteRegistrationIntegrationTest`, `ApiVersioningAndRoutingTest`, `ApiPrincipalAndScopeSecurityTest`, `ApiMutationAuthenticationTest`, `SecurityHardeningTest`, `AccessMatrixBoundaryTest`.
- Veri/CQRS: `DatabaseOrmTest`, `RepositoryPatternTest`, `CqrsAndOutboxDeepPipelineTest`, `MigrationContractLifecycleTest`, `UpdateThreadHandlerTest`, `DeleteThreadHandlerTest`, `AcceptSolutionHandlerTest`.
- Görünüm/tema: `ThemeEngineTest`, `ThemeMarketplaceAndCompilerTest`, `PageBuilderAndDataBindingTest`, `ThreadWebControllerFlowTest`, `CategoryWebControllerTest`, `MarkdownEditorFormatterTest`, `ViewComponents*Test`.
- Eklentiler/entegrasyonlar: `ReputationStorePluginTest`, `LiveInteractionsPluginTest`, `AiAssistantPluginTest`, `DatabaseSearchFallbackTest`, `ImageProcessorDeepTest`, `QueueWorker*Test`.
- Mimari & Sözleşmeler: `ArchitectureBoundaryPolicyTest`, `RawSqlAllowlistTest`, `RepositoryBindingCoverageTest`, `SilentCatchPolicyTest`, `LayerDependencyAndExceptionPolicyTest`, `PerformanceQueryCountTest`, `WebCqrsBoundaryTest`.
- Frontend & E2E: `tests/Frontend/` (Vitest + jsdom: 3 dosya, 9 test %100 başarılı), `tests/E2E/` (Playwright E2E: 19 test %100 başarılı).

## Çalıştırma

```bash
php tests/runner.php --display-warnings --display-deprecations
# veya
php -d zend.assertions=1 vendor/bin/phpunit
```

2026-09-08 tarihinde sistem PHP 8.5.9 ile tam süit çalıştırıldı:
**1.339 test, 13.925 assertion; 0 assertion failure, 0 error, 1 deprecation, 5 kasıtlı atlama, %100 başarılı (Exit Code 0).**
