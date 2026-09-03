> Son güncelleme: 2026-09-03

# Bilinen Riskler, Tutarsızlıklar ve Korunması Gereken İnvariantlar

Bu kayıt, doğrulanmış kaynak davranışları ile README/mimari iddiaları arasındaki farkları gelecekte yeniden keşfetmemek içindir. “Risk” her zaman açık bug anlamına gelmez; değişiklik sırasında özellikle doğrulanması gereken sınırı gösterir.

## Güncel test baseline'ı

2026-09-03 tarihinde sistem PHP 8.5.8 ile `php -d zend.assertions=1 vendor/bin/phpunit` çalıştırıldı:

- 1.124 test, 11.531 assertion; 0 assertion failure, 0 error, 0 warning, 0 deprecation, %100 başarılı (Exit Code 0).
- Mimari test süiti: 98 test, 4.367 assertion %100 başarılı (OK).
- Integration test süiti: 518 test, 5.439 assertion %100 başarılı (OK).
- Unit test süiti: 477 test, 1.630 assertion %100 başarılı (OK).
- Feature test süiti: 31 test, 95 assertion %100 başarılı (OK).
- Test izolasyonu: SQLite geçici veritabanları /tmp dizininde otomatik temizlenir; test sürecinde disk tüketimi stabilize edilmiştir.
- PHP 8.4/8.5 uyumluluğu: `fputcsv` ve `curl_close` deprecation çağrıları düzeltildi.
- Çeviri katalogları: en/tr/de 100% eşitlik (ReputationStore anahtarları dahil).
- Strict CSP: `style-src-attr 'none'`, `CspStyleRegistry` kullanımı.
- Asset Purging & Manifest: `bin/build-assets.php` script'i eski hash'li dist dosyalarını temizler ve senkronize eder.

## Mimari tutarsızlıklar

| Konu | Kaynakta gözlenen durum | Değişiklik riski |
|---|---|---|
| CQRS kapsamı | `CreateThreadHandler`/`CreatePostHandler` mevcut; fakat `ThreadWebController` Thread/Post'u doğrudan `EntityStoreInterface` ile yazar. | Web ve API/CQRS validasyon, event/outbox ve permission davranışları ayrışabilir. |
| Web kullanıcı kimliği | `ThreadWebController::store()` ve `storeReply()` `user_id=1` atar. | Gerçek oturum kullanıcısı yerine demo kullanıcıya veri yazılabilir. |
| Şifre algoritması | Mimari dokümanı Argon2id der; `AuthWebController::register()` `PASSWORD_BCRYPT` kullanır. | Farklı auth girişlerinde hash policy tutarsız kalabilir. |
| Strict hexagonal sınır | Bazı controller/servisler opsiyonel dependency yoksa global `app()` veya doğrudan `new` fallback'i kullanır. | İzolasyon ve adapter değiştirme zorlaşır; architecture testlerinin sınırı dikkate alınmalı. |
| API sürümleri | README `/api/v1` ve `/api/v2` der; çalışma ağacında V3 controller/middleware ve Phase 3/4 testleri vardır. | Doküman/OpenAPI/sunset policy rota registry ile birlikte güncellenmelidir. |

## Güvenlik invariantları

- State-changing web istekleri CSRF kontrolünden geçmelidir; bearer bypass yalnızca doğrulanmış principal ile mümkündür.
- API permission sonucu yalnız imzaya değil principal + role/permission veya PAT ability kapsamına dayanmalıdır.
- Admin session'daki eski bir boolean/role bayrağı permission kontrolünü tek başına bypass etmemelidir.
- Tenant ve sahiplik bilgisi IDOR kontrolünde birlikte kullanılmalıdır.
- Upload uzantı allowlist'i, MIME/path sanitization ve double-extension engeli korunmalıdır.
- Webhook hedefi SSRF açısından doğrulanmalı; private/reserved hedefler ve yönlendirme davranışı test edilmelidir.
- Queue deserialization yalnız `config/queue.php` allowlist'indeki job sınıflarını kabul etmelidir.
- Tema/plugin paket kurulumu traversal ve arşiv dışına yazmayı engellemelidir.
- `config/security.php` CSP sıkılaştırıldı; `unsafe-inline` ve `unsafe-eval` tamamen kaldırıldı; `AssetManifestAndCspTest`, `AdminCsrfFormContractTest` ve `AdminDomXssProtectionTest` ile doğrulanır.
- `routes/web.php` içinde kasıtlı `/test-500` debug rotası kayıtlıdır; production exposure kararı açıkça verilmelidir.

## Veri ve migration invariantları

- Yayınlanmış migration dosyaları değiştirilmemeli; `database/migration-checksums.php` ve `MigrationHistoryImmutabilityTest` bunu korur.
- İki farklı `055_*` migration vardır; sıralama dosya adına göre olduğundan yeni migration numarası benzersiz seçilmelidir.
- `EntityManager` optimistic version, identity map, hydration ve transaction davranışı değiştirilirken MariaDB, SQLite ve MemoryPdo contract testleri birlikte çalıştırılmalıdır.
- Composite-key tabloların çoğunda tekil `id` yoktur; generic repository varsayımlarıyla kullanılmamalıdır.
- Fiziksel foreign key az sayıda tabloda tanımlıdır; silme sırası ve orphan temizliği çoğunlukla uygulama katmanının sorumluluğudur.
- `storage/database.sqlite` çalışma ağacında silinmiş durumdadır; bunun kullanıcıya ait değişiklik olduğu varsayılmalı ve otomatik geri yüklenmemelidir.

## Rota, i18n ve frontend invariantları

- Tek rota gerçeği `route_registry.php`dir; web/API kayıt kodu ve `route()` helper aynı tanımı tüketir.
- 295 route adının, method/path çiftlerinin ve reverse routing sonucunun benzersizliği korunmalıdır.
- Yıkıcı admin işlemleri DELETE, bulk işlemleri POST semantics kullanmalıdır.
- en/tr/de katalog anahtarları ve placeholder setleri birebir eşleşmelidir; kullanıcıya görünen yeni metin üç locale'e eklenmelidir.
- PHP kaynaklarının `strict_types=1`, production dosyalarının tek named type, template/JS'nin inline event/style/native dialog içermeme politikası architecture testleriyle korunur.
- Asset'ler manifest üzerinden çözülmeli; template'ler hashed çıktıyı doğrudan hardcode etmemelidir.

## Bağımlılık/operasyon riskleri

- Docker'da `phpmyadmin/phpmyadmin:latest`, `minio/minio:latest` ve sürüm etiketsiz Mercure kullanımı reproducibility riskidir.
- README'deki 165 test/0 failure çıktısı güncel değildir; mevcut suite 905 test case çalıştırmaktadır.
- `tests/runner.php`de repository-local Windows PHP binary'sinin koşulsuz tercih edilmesi platform taşınabilirliği sorunudur.
- SQL fallback araması tüm entity kayıtlarını belleğe alıp alanları tarar; büyük veri setinde performans riski taşır.
- Attachment silme fiziksel dosyayı `@unlink` ile kaldırır; hata bastırıldığı için storage/DB tutarsızlığı görünmez kalabilir.
- Plugin `bootPlugins()` migration'ları boot sırasında çalıştırır; migration'ların idempotent olması zorunludur.

## Çalışma ağacı uyarısı

Derin snapshot alınırken repository zaten çok sayıda modified/untracked dosya içeriyordu; bunlar kullanıcıya aittir. Özellikle API V3/health check/API version middleware/JSON log handler, MakePluginCommand, Phase 3/4 testleri, çeviri ve sitemap/OpenAPI değişiklikleri henüz commit edilmemiş olabilir. Gelecek ajan bu dosyaları resetlememeli veya “üretilmiş artık” diye silmemelidir.
