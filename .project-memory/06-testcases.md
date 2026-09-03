> Son güncelleme: 2026-09-03

# Testler

Test framework'ü PHPUnit 10.5'tir. `phpunit.xml`, `tests/bootstrap.php` ile başlar; testte `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `QUEUE_DRIVER=sync`, `OAUTH_ENABLED=true` ayarlanır. `tests/runner.php`, platforma göre PHP ikilisini seçip PHPUnit'i çağırır; `TestIsolationExtension` test sonrası izolasyonu sağlar ve `/tmp` dizinindeki geçici SQLite dosyalarını otomatik temizler.

| Suite | Dosya sayısı | Test sayısı | Assertion sayısı | Kapsam |
|---|---:|---:|---:|---|
| `tests/Architecture` | 29 | 100 | 4.567 | Layer bağımlılıkları, strict types, rota/izin sözleşmesi, i18n eşitliği, CSP/asset, migration immutability, entity magic-method politikası ve test izolasyonu |
| `tests/Unit` | 136 | 499 | 1.701 | Container/router/PSR-7, CQRS handler'ları, keyset cursor, middlewares, domain değerleri, güvenlik, cache, i18n, view components, plugin servisleri |
| `tests/Feature` | 18 | 71 | 991 | Controller ve kurumsal/kategori-konu özelliklerinin geniş davranış testleri, reaksiyonlar ve tenant izolasyonu |
| `tests/Integration` | 116 | 529 | 5.622 | HTTP yaşam döngüsü, DB/ORM/migration, tenant repos, queue/outbox, eklenti yaşam döngüsü, API, OAuth, tema, storage, arama fallback'i, rota sözleşme matrisi |
| `tests/Performance` | 2 | 6 | 26 | Sorgu sayısı regresyonu, fixture benchmarkları ve veritabanı performans kontrolleri |
| **Toplam** | **301** | **1.205** | **12.907** | **0 failure, 0 error, 0 warning, 0 deprecation (Exit code: 0)** |

## Önemli test eşleşmeleri

- Rotalar/API/güvenlik: `ExhaustiveRouteMatrixContractTest`, `RouteRegistrationIntegrationTest`, `ApiVersioningAndRoutingTest`, `ApiPrincipalAndScopeSecurityTest`, `ApiMutationAuthenticationTest`, `SecurityHardeningTest`.
- Veri/CQRS: `DatabaseOrmTest`, `RepositoryPatternTest`, `CqrsAndOutboxDeepPipelineTest`, `MigrationContractLifecycleTest`, `UpdateThreadHandlerTest`, `DeleteThreadHandlerTest`, `AcceptSolutionHandlerTest`.
- Görünüm/tema: `ThemeEngineTest`, `ThemeMarketplaceAndCompilerTest`, `PageBuilderAndDataBindingTest`, `ThreadWebControllerFlowTest`, `ViewComponents*Test`.
- Eklentiler/entegrasyonlar: `ReputationStorePluginTest`, `LiveInteractionsPluginTest`, `AiAssistantPluginTest`, `DatabaseSearchFallbackTest`, `ImageProcessorDeepTest`, `QueueWorker*Test`.
- Frontend & E2E: `tests/Frontend/` (Vitest + jsdom konfigürasyonu), `tests/E2E/` (Playwright E2E spec'leri).

## Çalıştırma

```bash
php tests/runner.php --display-warnings --display-deprecations
# veya
php -d zend.assertions=1 vendor/bin/phpunit
```

2026-09-03 tarihinde sistem PHP 8.5.8 ile tam süit çalıştırıldı:
**1.205 test, 12.907 assertion; 0 assertion failure, 0 error, 0 warning, 0 deprecation, %100 başarılı (Exit Code 0).**
(5 test [4 MariaDB DSN yokluğu, 1 GD WebP eksikliği] standart gereği bilinçli olarak atlanmaktadır).
