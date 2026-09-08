> Son güncelleme: 2026-09-08

# Bilinen Riskler, Tutarsızlıklar ve Korunması Gereken İnvariantlar

Bu kayıt, doğrulanmış kaynak davranışları ile README/mimari iddiaları arasındaki farkları gelecekte yeniden keşfetmemek içindir. “Risk” her zaman açık bug anlamına gelmez; değişiklik sırasında özellikle doğrulanması gereken sınırı gösterir.

## Güncel test baseline'ı

2026-09-08 tarihinde sistem PHP 8.5.9 ile `php tests/runner.php` çalıştırıldı:

- 1.310 test, 13.825 assertion; 0 assertion failure, 0 error, %100 başarılı (Exit Code 0).
- PHPStan Level 8 analizi 1.617 dosya üzerinde 0 hata ile tamamlandı ([OK] No errors).
- Vitest frontend birim testleri (3 dosya, 9 test) %100 başarılı.
- Playwright E2E testleri (18 test) %100 başarılı; gerçek DOM üzerinde tema özelleştirici testleri tamamlandı.
- Asset build (`npm run build`): Tailwind CSS derlemesi ve SHA-256 dist hash senkronizasyonu tam uyumlu.
- Test izolasyonu: SQLite geçici veritabanları otomatik temizlenir; test sürecinde disk tüketimi stabilize edilmiştir.
- Çeviri katalogları: en/tr/de 100% eşitlik; mimari testleri sıfır hardcoded metin onaylı.
- Strict CSP: `style-src-attr 'none'`, `CspStyleRegistry` kullanımı.
- HTML Yorum Yasağı: `themes/default` ve `app` altındaki tüm sunum ve mantık şablonları HTML/kod yorumlarından arındırıldı.

## Çözülen ve Güncellenen Maddeler (2026-09-08)

- **P0 Eksik Önek Şablonu:** `themes/default/partials/thread_prefix.php` oluşturuldu, veri setleri (`data-prefix-bg`, `data-prefix-color`) ve yerelleştirilmiş erişilebilirlik sağlandı.
- **P1 Kategori Sayfalama ve Filtreleme:** `CategoryWebController` toplam konu sayısını hesaplayıp `pagination`, `prefixes` ve `selectedPrefixId` verilerini şablona bağlar; `categories/show.php` tam sayfalama bileşeni ve filtre düğmeleriyle donatıldı.
- **P1 Konu Yanıt Sayacı:** Konu detayındaki yanıt sayısı sayfa içi post sayısından bağımsız olarak gerçek toplam yanıt sayısı (`totalReplies`) üzerinden hesaplanacak şekilde ayrıştırıldı.
- **P1 N+1 Yazar Sorguları:** `ThreadWebController::show()` içindeki ardışık sorgular tek toplu SQL `IN (...)` sorgusuna dönüştürüldü; `postbit.php` içindeki doğrudan repository erişimi kaldırıldı.
- **P1 Önek Arayüzü ve PHPStan Seviye 8 Uyumu:** `ThreadPrefixRepositoryInterface::findForCategory(int $categoryId, ?int $roleId = null)` imzası repository implementasyonuyla senkronize edildi; `ThreadWebController` içindeki gereksiz `method_exists` ve tür denetimleri temizlendi (1.617 dosyada 0 PHPStan hatası).
- **P1 Attachment Silme Güvenliği ve Sıfır Hardcoded Metin:** `AttachmentService::deleteAttachment()` dosya silme başarısızlıklarını bastırmak yerine i18n anahtarıyla loglar hale getirildi; `NoUserVisibleHardcodedTextTest` onayından geçirildi.
- **P1 E2E Playwright Gerçek Sayfa Testleri:** `tests/E2E/pages/admin-customizer.spec.js` sahte sayfa bağımlılığından arındırılarak gerçek ana sayfa (`/`) DOM'u üzerinde açma/kapama, tema modu ve sıfırlama işlemlerini doğrulayacak şekilde genişletildi (18 test tam yeşil).
- **P1 Migration Checksum Paritesi:** `database/migration-checksums.php` içine `090` - `095` arası migration'ların SHA-256 özetleri eklendi; `MigrationHistoryImmutabilityTest` ile doğrulandı.
- **P1/P2 Tema Tercihleri ve SweetAlert2 Bildirimleri:** `theme-customizer.js` ve `app.js` `light`, `dark`, `auto` ve `system` modları ile senkronize edildi; bülten formu dahil tüm kullanıcı bildirimleri SweetAlert2 ve HTML5 dataset yapısına bağlandı; boş `catch` blokları temizlendi.
- **P1 CI Playwright Entegrasyonu:** `.github/workflows/ci.yml` iş akışına Playwright E2E çalıştırma adımı eklendi.

## Mimari gözlemler

| Konu | Kaynakta gözlenen durum | Değişiklik riski |
|---|---|---|
| CQRS ve Web Auth | `ThreadWebController` komut otobüsünü (`CommandBus`) ve gerçek oturum kullanıcısını (`$user->getId()`) kullanır. | Session/JWT principal ayrımında token doğrulaması korunmalıdır. |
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
