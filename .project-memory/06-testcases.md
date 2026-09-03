> Son güncelleme: 2026-09-01

# Testler

Test framework'ü PHPUnit 10.5'tir. `phpunit.xml`, `tests/bootstrap.php` ile başlar; testte `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `QUEUE_DRIVER=sync`, `OAUTH_ENABLED=true` ayarlanır. `tests/runner.php`, platforma göre PHP ikilisini seçip PHPUnit'i çağırır; `TestIsolationExtension` test sonrası izolasyonu sağlar.

| Suite | Dosya sayısı | Kapsam |
|---|---:|---|
| `tests/Architecture` | 22 | Layer bağımlılıkları, strict types, rota/izin sözleşmesi, i18n eşitliği, CSP/asset, migration immutability, entity magic-method politikası ve test izolasyonu |
| `tests/Unit` | 109 | Container/router/PSR-7, CQRS handler'ları, domain değerleri, güvenlik, cache, i18n, view components, plugin servisleri |
| `tests/Feature` | 3 | Controller ve kurumsal/kategori-konu özelliklerinin geniş davranış testleri |
| `tests/Integration` | 99 | HTTP yaşam döngüsü, DB/ORM/migration, queue/outbox, eklenti yaşam döngüsü, API, OAuth, tema, storage, dayanıklılık |
| **Toplam** | **233** | Kaynakta mevcut test dosyası sayısı |

## Önemli test eşleşmeleri

- Rotalar/API/güvenlik: `RouteRegistrationIntegrationTest`, `ApiVersioningAndRoutingTest`, `ApiPrincipalAndScopeSecurityTest`, `ApiMutationAuthenticationTest`, `SecurityHardeningTest`.
- Veri/CQRS: `DatabaseOrmTest`, `RepositoryPatternTest`, `CqrsAndOutboxDeepPipelineTest`, `MigrationContractLifecycleTest`.
- Görünüm/tema: `ThemeEngineTest`, `ThemeMarketplaceAndCompilerTest`, `PageBuilderAndDataBindingTest`, `ViewComponents*Test`.
- Eklentiler/entegrasyonlar: `EnterprisePluginsTest`, `PluginLifecycle*Test`, `GraphQLAndOAuthTest`, `QueueWorker*Test`, `WebhooksModerationSeoTest`.

## Çalıştırma

```bash
php tests/runner.php
# veya
make test
```

`README.md`, geçmiş bir durum olarak 165 geçen test bildirir; mevcut test dosyası sayısı 233'tür. 2026-09-01 baseline'ında sistem PHP ile 905 test/7.286 assertion çalıştı; assertion failure yoktu fakat 31 risky, 3 warning, 5 deprecation ve 4 skipped nedeniyle exit code 1 oldu. Ayrıntılar `17-known-risks-and-invariants.md` içindedir.
