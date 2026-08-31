# manyakplan.txt uygulama denetimi ve eksik kalanlar planı

## 1. Denetim kapsamı

Bu belge, `manyakplan.txt` içindeki Faz 0–14 hedeflerini 27 Ağustos 2026 tarihindeki çalışma ağacına karşı doğrular. İnceleme `agents.md` ve `skills.md` kurallarını esas alır. Kaynak plan değiştirilmemiştir.

Kaynak plan SHA-256 değeri: `f4954d7b1ff47af8ede66276caaa4b27967a886b46eaa63936a6ac395d443ffa`.

Denetimde kullanılan kanıtlar:

- Git çalışma ağacı ve son commitler
- 621 birinci taraf PHP dosyasının syntax ve token taraması
- 121 test dosyasındaki 495 test metodunun tam PHPUnit çalıştırması
- Seçilmiş güvenlik, route, migration ve i18n testlerinin hedefli çalıştırması
- PHPStan seviye 8 analizi
- en/tr/de katalog eşitliği ve kullanılan anahtar taraması
- Router, middleware, migration, seed, queue, OAuth, GraphQL, tema lisanslama ve marketplace kodlarının doğrudan incelenmesi
- Inline stil/script/event ve native `alert`/`confirm` taraması

## 2. Yönetici özeti

Planın dosya üretimi açısından önemli bir bölümü başlatılmıştır; ancak kabul ölçütleri açısından hiçbir faz tamamlanmış değildir. 176 izlenen dosya değiştirilmiş, 78 yeni dosya eklenmiş ve izlenen diff yaklaşık 5.949 ekleme ile 3.130 silme içermektedir. Buna rağmen ana kalite kapıları kırmızıdır.

Doğrulanmış tamamlanma değerlendirmesi:

- Tamamlanan faz: `0/15`
- Kısmen uygulanan faz: `12/15`
- Esasen başlanmamış faz: `3/15`
- Dosya/iskelet varlığına göre yaklaşık ilerleme: `%30–35`
- Kabul ölçütleri ve çalışan davranışa göre yaklaşık ilerleme: `%20`
- Kalan doğrulanmış iş: yaklaşık `%80`

Bu oran bir süre tahmini değildir. Her fazın Definition of Done ölçütlerinin eşit ağırlıklı, muhafazakâr değerlendirmesidir. En önemli sonuç, mevcut değişikliklerin birleşime veya dağıtıma hazır olmamasıdır.

## 3. Doğrulanmış mevcut durum

| Kontrol | Sonuç | Durum |
|---|---:|---|
| PHP syntax | 621 dosya, 0 syntax hatası | Başarılı |
| Yerleşik `assert()` | 0 çağrı | Başarılı |
| PHPUnit | 495 test, 1.176 assertion | Mevcut |
| Tam test sonucu | 75 error, 29 failure, 7 risky, exit 1 | Başarısız |
| Hedefli 19 test | 1 error, 3 failure, exit 1 | Başarısız |
| PHPStan level 8 | 1.063 dosya hatası, exit 1 | Başarısız |
| Çalışan PHP | 8.2.32 | PHP 8.3+ gereksinimine aykırı |
| PHP comment token | 98 token / 40 dosya | Başarısız |
| `strict_types` eksik | 33 PHP template | Başarısız |
| Çoklu tip adayı | 28 dosya | İnceleme ve ayrıştırma gerekli |
| Silent catch | 19 dosya | Başarısız |
| en/tr/de katalog sayısı | 724 / 724 / 720 | Başarısız |
| Almanca eksik anahtar | 4 | Başarısız |
| Kullanılan fakat üç dilde bulunmayan anahtar adayı | 75 | Başarısız; allowlist ile doğrulanmalı |
| Inline `style` | 69 | Başarısız |
| Inline `<style>` | 1 | Başarısız |
| `<script>` etiketi | 45 | Dış kaynak ve inline ayrımıyla temizlenmeli |
| Inline event handler | 5 | Başarısız |
| Native `alert/confirm` çağrısı | 12 | Başarısız |
| Controller içinde `EntityManager` kullanan dosya | 32 | Clean Architecture ihlali |
| Domain → Database attribute importu | Yaygın, 90+ eşleşme | Bağımlılık yönü ihlali |

Katalog taramasında kesin eksik Almanca anahtarlar:

- `messages.no_threads_found`
- `messages.views`
- `messages.created`
- `messages.replies`

Tam testin literal özeti:

`ERRORS! Tests: 495, Assertions: 1176, Errors: 75, Failures: 29, Warnings: 2, Deprecations: 3, Risky: 7.`

## 4. Olumlu uygulamalar

Şu çalışmalar doğru yönde başlamıştır:

1. `tests/runner.php`, PHPUnit çağrısının gerçek exit kodunu döndürüyor.
2. Yerleşik `assert()` çağrıları PHPUnit assertionlarına dönüştürülmüş.
3. Router route parametrelerini reflection ile controller argümanlarına bağlamaya başlamış.
4. Public route flatten işlemi callback içeren düğümleri de işlemeye başlamış.
5. CSRF middleware, yalnız Bearer başlığının varlığını yeterli saymak yerine JWT/PAT doğrulaması yapıyor.
6. `032`–`038` arasında şema uzlaştırma migrationları eklenmiş.
7. Queue worker sürekli loop, max job, signal ve retry/backoff davranışlarına başlamış.
8. Admin için categories, members, topics, plugins, themes, languages gibi modüllerde dedicated ekranların bir bölümü eklenmiş.
9. Tags, badges, moderation, audit ve backup için controller/view iskeletleri oluşturulmuş.
10. `docs/architecture.md` ve `docs/deployment.md` eklenmiş.
11. 621 PHP dosyası syntax kontrolünden geçiyor.

Bu maddeler tek başına ilgili fazların bittiğini göstermez; aşağıdaki kırmızı bulgular kabul ölçütlerini engeller.

## 5. Kritik kırmızı bulgular

### 5.1 Test dönüşümü davranışı bozmuş

`tests/Unit/AdminAuthMiddlewareTest.php:76` içindeki anonymous handler, test sınıfına ait olmayan `$this->assertTrue()` çağrısını çalıştırıyor. Bu, otomatik `assert()` dönüşümünün kapsam farkını korumadığını gösterir. Tüm dönüştürülmüş assertionlar semantik olarak gözden geçirilmelidir.

Tam paket yaklaşık 18 dakika sürüyor ve 75 error üretiyor. Hataların önemli bölümü unit testlerin MariaDB'ye bağlanmaya çalışmasından kaynaklanıyor. Test izolasyonu tamamlanmamış, unit/integration sınırı bozuk ve dış servis/DB doubles yeterli değildir.

### 5.2 Admin yetkilendirme hâlâ güvenilir değil

`app/Http/Middlewares/AdminAuthMiddleware.php:53-54`, `admin_authenticated` session bayrağını tek başına erişim için yeterli sayıyor ve `roleId === 1` özel geçişini koruyor. `app/Auth/RbacEngine.php:60` ve `app/Http/Controllers/Admin/AdminAuthController.php:71` de sayısal rol istisnasını sürdürüyor. Bu, planın ID'den bağımsız permission modelini karşılamıyor.

### 5.3 API mutasyonları auth middleware almıyor

`routes/api.php` içindeki `/api/v1` grubu `ApiAuthMiddleware` olmadan kaydediliyor. Auth'a açık olması gereken login/register/forgot-password route'larıyla korumalı mutasyonlar aynı korumasız grupta. Category, thread, post, upload, report, conversation, builder ve theme mutasyonları route seviyesinde authenticated principal zorunluluğu taşımıyor.

### 5.4 Seed ve i18n kuralları ihlal ediliyor

`database/seeders/DatabaseSeeder.php` kullanıcıya görünen rol, permission, kategori, tag ve badge adlarını İngilizce hardcoded stringlerle üretiyor. Varsayılan yönetici parolası yine `admin` fallback'i içeriyor. `database/seed.php` migration ve seed'i aynı girişte birleştiriyor. Seed idempotency/reconcile davranışı tam test edilmemiştir.

### 5.5 Migration geçmişi değiştirilmiş

Yeni additive migrationlar eklenmesine rağmen geçmişteki `000_create_roles_table.php`, `001_create_users_table.php` ve `003_create_threads_table.php` dosyaları da değiştirilmiş. Uygulanmış migration geçmişi immutable olmalıdır. Conversation migrationı sonrasında test hâlâ `conversation_messages.user_id` NOT NULL hatası veriyor.

### 5.6 Clean Architecture uygulanmamış

32 HTTP controller doğrudan `EntityManager` kullanıyor. Domain entityleri `App\Database\Attributes` sınıflarına bağımlı. Bu yapı Domain → Infrastructure bağımlılığı oluşturuyor. CQRS/use case/port yaklaşımı birkaç mevcut modülle sınırlı; yeni controllerların çoğu persistence ve iş kuralını doğrudan yürütüyor.

### 5.7 i18n ve frontend kalite kapıları kırmızı

en/tr/de katalogları eşit değil. En az dört Almanca anahtar kesin eksik. Statik kullanım taramasında 75 aday üç katalogda birlikte bulunmuyor. `TableBuilder` çıktısında çok sayıda İngilizce hardcoded kullanıcı metni görülüyor. Inline style, inline handler ve native alert/confirm sayıları başlangıç planındaki seviyeye göre azalmamış, bazı alanlarda artmış görünüyor.

### 5.8 Production stub davranışları korunmuş

- `app/GraphQL/GraphQLController.php` hâlâ `str_contains` tabanlı pseudo parser kullanıyor.
- `app/Auth/OAuth/OAuthProvider.php` provider başarısız olduğunda sentetik kullanıcı döndürüyor.
- `app/View/Theme/ThemeLicensingEngine.php` lisansı yalnız anahtar uzunluğuyla doğruluyor ve memory-only saklıyor.
- `app/View/Theme/ThemeMarketplaceClient.php` sahte katalog ve lokal zip üretiyor.
- Queue iyileştirilmiş olsa da hardcoded log mesajları, PHP `unserialize` tabanlı retry ve başarısız testler devam ediyor.

### 5.9 Statik analiz ve CI uygulanabilir değil

PHPStan 128 MB ile çöküyor; 1 GB ile çalıştırıldığında 1.063 hata veriyor. CI dosyası PHP 8.3 kullanıyor ancak local doğrulama 8.2.32 ile yapılıyor. CI; MariaDB/Redis/Meilisearch servisleri, migration/seed idempotency, i18n parity, comment/hardcoded guard, route/OpenAPI contract, browser smoke ve rollback işlerini içermiyor.

## 6. Faz bazında gerçekleşme tablosu

| Orijinal faz | Tahmini kabul ilerlemesi | Karar | Ana eksik |
|---|---:|---|---|
| Faz 0 Koruma/baseline | %15 | Kısmi | Dirty worktree ayrıştırılmamış, backup/restore ve güvenilir baseline raporu yok |
| Faz 1 Test altyapısı | %35 | Kısmi | Runner/assert düzeldi; paket kırık, DB izolasyonu yok, risky testler var |
| Faz 2 Güvenlik | %30 | Kısmi | CSRF Bearer kontrolü iyileşti; admin bypass ve korumasız API devam ediyor |
| Faz 3 Router/HTTP | %50 | Kısmi | Flatten/binder var; auth gruplama, 405/i18n, route contract ve test hataları sürüyor |
| Faz 4 MariaDB şeması | %35 | Kısmi | 7 migration eklendi; eski migrationlar değişti, drift ve conversation hatası sürüyor |
| Faz 5 Seed/RBAC | %25 | Kısmi | Reconcile iskeleti var; hardcoded içerik, `admin` parola fallback'i ve ID varsayımı sürüyor |
| Faz 6 Clean Architecture | %15 | Kısmi | Bazı tipler ayrıldı; controller/Domain bağımlılıkları büyük ölçüde aynı |
| Faz 7 i18n/yorum | %15 | Kısmi | Kataloglar genişledi; parity, eksik key, comment, strict_types ve hardcoded sorunları sürüyor |
| Faz 8 Asset/component | %10 | Kısmi | Bazı JS/CSS değişti; inline/style/handler/native dialog hedefleri karşılanmadı |
| Faz 9 Mevcut admin modülleri | %25 | Kısmi | Ekran iskeletleri var; CRUD sözleşmesi, test, permission, PRG ve i18n tamam değil |
| Faz 10 Eksik admin modülleri | %20 | Kısmi | Tags/badges/moderation/audit/backup başladı; operasyonel modüllerin çoğu yok |
| Faz 11 Entegrasyonlar | %15 | Kısmi | Queue/OAuth başladı; GraphQL/licensing/marketplace stub, diğer adapterlar eksik |
| Faz 12 Performans | %5 | Başlanmadı sayılır | Baseline benchmark, bütçe ve regression testi yok |
| Faz 13 Dokümantasyon/CI | %10 | Kısmi | İki belge var; planlanan CI kapılarının çoğu yok |
| Faz 14 Dağıtım/rollback | %0 | Başlanmadı | Backup restore provası, dry-run, canary ve rollback kanıtı yok |

## 7. Eksik kalanlar için uygulanabilir ana plan

Her faz, bir önceki fazın çıkış kapısı yeşil olmadan birleştirilmemelidir. Her değişiklikte en/tr/de anahtarı aynı committe eklenmeli; PHP dosyalarında `declare(strict_types=1);` bulunmalı; kullanıcı/log/CLI metni yalnız Translator üzerinden gelmeli; bildirim ve onaylar SweetAlert2 + HTML5 dataset sözleşmesini kullanmalıdır.

### Kalan Faz A — Çalışma ağacını koruma ve değişiklik envanteri

Amaç: Önceki yapay zekânın değişikliklerini kaybetmeden güvenilir inceleme sınırı oluşturmak.

İşler:

1. Mevcut dirty worktree için patch bundle, untracked dosya arşivi, SQLite kopyası ve hash manifest üret.
2. `.git_old`, runtime storage, test queue ve `.phpunit.result.cache` değişikliklerini ürün kodundan ayır.
3. 176 modified ve 78 untracked dosyayı plan fazlarına etiketleyen CSV/JSON envanter oluştur.
4. Her dosya için keep/rework/drop kararı ver; otomatik üretilmiş veya runtime dosyalarını commit kapsamından çıkar.
5. `.env` değerlerini kaydetmeden yalnız gerekli environment key şemasını doğrula.

Testler:

- Hash manifest doğrulama testi
- Patch'in temiz clone üzerine uygulanma smoke testi
- Runtime dosyalarının Git dışı olduğuna dair repository hygiene testi

Çıkış kapısı: Kaynak kaybı olmadan temiz, fazlara ayrılmış çalışma dalı ve geri dönüş noktası.

### Kalan Faz B — Test sistemini güvenilir hale getirme

Amaç: 495 testin gerçek, izole ve deterministik çalışması.

İşler:

1. Local ve CI PHP'yi 8.3+ sürümüne sabitle; PHPUnit 10.5 ile tek komut tanımla.
2. Otomatik assertion dönüşümlerini gözden geçir; anonymous class/closure scope bozulmalarını düzelt.
3. Unit testlerde gerçek `Connection`, MariaDB, filesystem, SMTP, HTTP ve queue kullanılmasını yasakla; port fake'leri enjekte et.
4. SQLite test DB'sini her test processi için benzersiz geçici dosya veya `:memory:` connection lifetime sözleşmesiyle yönet.
5. MariaDB integration suite'i ayrı PHPUnit suite yap; Docker service health sonrasında migration uygula.
6. Her testte setup/teardown, output buffer, session, static cache, env ve temp file temizliğini garanti et.
7. 75 error ve 29 failure için hata kümeleri oluştur: environment leakage, schema mismatch, test conversion, i18n, route/RBAC, component output, queue contracts.
8. Risky, warning ve deprecation sayısını sıfırla.
9. `tests/runner.php` yalnız taşınabilir wrapper olsun; komut shell injectiona kapalı ve seçenek aktarımı testli olsun.

Yazılacak/düzeltilecek testler:

- `tests/Architecture/UnitTestIsolationTest.php`
- `tests/Integration/Database/SQLiteRepositoryContractTest.php`
- `tests/Integration/Database/MariaDbRepositoryContractTest.php`
- `tests/Integration/TestDatabaseLifecycleTest.php`
- `tests/Unit/TestRunnerExitCodeTest.php`
- `tests/Unit/ConvertedAssertionScopeTest.php`
- Tüm mevcut 104 problemli test için regression düzeltmeleri

Çıkış kapısı: 495 mevcut test ve ek testler; 0 error, 0 failure, 0 risky; başarısız testte non-zero exit.

### Kalan Faz C — Kritik auth, RBAC, CSRF ve IDOR kapanışı

Amaç: Kimlik ve yetkiyi request girdisi veya sayısal rol ID'sinden ayırmak.

İşler:

1. `admin_authenticated` bayrağını yetkilendirme kaynağı olmaktan çıkar; session principal kimliği doğrulandıktan sonra permission policy çalıştır.
2. `roleId === 1` ve domain policylerdeki sabit rol ID kontrollerini permission/role code modeline dönüştür.
3. API route'larını public, optional-auth ve required-auth gruplarına ayır; required-auth grubuna `ApiAuthMiddleware` ekle.
4. Mutasyonlarda `user_id`, `actor_id`, `sender_id` gibi actor alanlarını body/query'den alma; principal attribute'tan üret.
5. CSRF'yi session auth için zorunlu, doğrulanmış stateless token auth için bypass olacak şekilde portlar üzerinden test edilebilir yap.
6. Admin route permission metadata'sını request'e middleware'den önce bağla; her route özel permission kullansın, toplu `admin.access` yeterli olmasın.
7. Upload traversal/MIME/size, zip-slip, webhook SSRF, XSS, mass assignment ve secret leakage kontrollerini tamamla.
8. Fallback admin credential ve sentetik auth başarılarını kaldır.

Yazılacak testler:

- `AdminSessionFlagCannotBypassPermissionTest`
- `MemberRoleCannotAccessAdminTest`
- `ApiMutationRequiresValidPrincipalTest`
- `ApiActorComesFromTokenTest`
- `InvalidBearerDoesNotBypassCsrfTest`
- `CrossTenantIdorMatrixTest`
- `AdminRoutePermissionCoverageTest`
- Upload, zip-slip, SSRF ve secret redaction test matrisi

Çıkış kapısı: Sabit sayısal role authorization 0; korumasız mutasyon 0; permission'sız admin route 0.

### Kalan Faz D — Router, route registry ve OpenAPI sözleşmesi

Amaç: Tek kanonik route kaynağı ve deterministik dispatch.

İşler:

1. `routes/web.php`, `routes/api.php` ve `routes/route_registry.php` arasından tek kanonik model seç; diğer çıktıları üret veya kaldır.
2. Alias route adlarını kalıcı çoğaltmak yerine view çağrılarını kanonik adlara geçir.
3. Reflection binder için scalar type validation, missing parameter 400/404, enum/value object conversion ve injection sözleşmesi kur.
4. Router içindeki `Method Not Allowed`, invalid handler ve 404 fallback hardcoded metinlerini i18n problem detail üretimine geçir.
5. Router içindeki inline `<style>` ve HTML fallback'i template + external asset ile değiştir.
6. Route permission metadata'sını registration sırasında middleware pipeline'a bağla.
7. OpenAPI'yi kanonik route modelinden doğrula; root `openapi.yaml` ve `docs/openapi.yaml` driftini kaldır.

Yazılacak testler:

- Tüm public route smoke matrisi
- 22+ parametreli API route binder matrisi
- 404/405/Allow/header/problem+json testleri
- Lokalize route collision ve reverse routing testleri
- Route ↔ OpenAPI method/path/security/response parity testi

Çıkış kapısı: Route adı/path/method drift 0; OpenAPI drift 0; tüm binder testleri yeşil.

### Kalan Faz E — Şema, migration ve seed uzlaştırması

Amaç: Fresh install ve mevcut MariaDB upgrade yolunu aynı kanonik modele getirmek.

İşler:

1. `000`, `001`, `003` değişikliklerini geri al; yalnız yeni immutable migrationlarla ilerle.
2. `032`–`038` migrationlarını MariaDB ve SQLite dialectleri için idempotency, upgrade ve rollback açısından düzelt.
3. `conversation_messages` için expand/backfill/verify/contract akışını tamamla; eski `user_id/content` ile yeni `sender_id/message/is_read` geçişini iki deploy uyumlu yap.
4. PAT, audit log, role, user reputation, thread content ve post revisions modellerini tek sözleşmeye indir.
5. Foreign key/index eklemeden önce orphan raporu ve EXPLAIN kanıtı üret.
6. `DbSchemaSyncCommand` ve generic `SchemaGenerator`ın production DDL yapmasını kaldır veya yalnız read-only drift raporuna dönüştür.
7. Seed komutunu migrationdan ayır; rol/permission/settings reconcile işlemlerini code/slug üzerinden idempotent yap.
8. Seed görünen adları locale-neutral key veya çok dilli seed tablosu üzerinden üret; default admin parolasını zorunlu secret input yap.

Yazılacak testler:

- Fresh MariaDB up
- Eski snapshot → güncel schema upgrade
- Her migration up/down/re-up
- İkinci migration çalıştırmasında no-op
- Seed fresh/ikinci çalıştırma/mevcut veri reconcile
- Conversation ve PAT veri kaybı doğrulaması
- FK orphan ve index existence testleri

Çıkış kapısı: Schema drift 0; runtime/generic DDL 0; seed idempotent; default credential yok.

### Kalan Faz F — Clean Architecture dönüşümü

Amaç: Domain ve Application katmanlarını framework/persistence ayrıntılarından ayırmak.

İşler:

1. Domain entitylerden `App\Database\Attributes` bağımlılığını çıkar; persistence metadata'yı Infrastructure mapper sınıflarına taşı.
2. Forum, auth, moderation, admin CRUD, page builder, theme ve queue bounded contextleri için repository portları tanımla.
3. Command/Query DTO ve handler use case'lerini oluştur; transaction/outbox sınırını Application katmanında portla yönet.
4. 32 controllerdaki doğrudan `EntityManager` kullanımını use case çağrılarına çevir.
5. Controllerları request mapping, validation, use case invocation ve response mapping ile sınırla.
6. `app/Core/PsrInterfaces.php`, `MemoryPdo.php`, Pipeline/Psr7 yardımcı tipleri ve test helper tiplerini bir dosya-bir named type kuralına göre ayır.
7. `new EntityManager`, `new Connection`, `new Translator`, `new Logger` gibi fallback constructionları composition root'a taşı.
8. Silent catchleri domain hata tipleri, structured logging ve kullanıcıya i18n problem response ile değiştir.

Yazılacak testler:

- Deptrac veya özel AST tabanlı layer dependency testi
- Domain'de `PDO`, HTTP, Database, Infrastructure importu olmadığını doğrulayan test
- Controllerda EntityManager/SQL bulunmadığını doğrulayan test
- Her repository portu için SQLite/MariaDB contract suite
- Use case transaction + outbox atomicity testleri

Çıkış kapısı: Domain dış katman importu 0; controller persistence erişimi 0; silent catch 0.

### Kalan Faz G — i18n, strict types, yorum ve hardcoded metin kapısı

Amaç: `agents.md` kurallarını otomatik ve sürekli doğrulamak.

İşler:

1. en/tr/de kataloglarını domain bazında flatten edip tam parity sağla; dört kesin Almanca anahtarı ekle.
2. 75 eksik kullanım adayını gerçek eksik, test sentinel ve teknik literal olarak sınıflandır; açık allowlist oluştur.
3. Controller, logger, CLI, seed, FormBuilder, TableBuilder, template attribute, aria/alt/title/placeholder ve JS dataset metinlerini Translator'a taşı.
4. 33 template'e `declare(strict_types=1);` ekle.
5. 98 PHP comment tokenını ve first-party HTML/JS/CSS/shell yorumlarını self-documenting code veya ADR'ye dönüştür.
6. Placeholder isim/sayı parity'sini ve HTML içeren çevirilerde escaping politikasını doğrula.
7. Locale fallback zincirini yalnız eksik katalog hatasında çalıştır; productionda eksik key metriği üret.

Yazılacak testler:

- `TranslationCatalogParityTest`
- `TranslationUsageExistsTest`
- `TranslationPlaceholderParityTest`
- `NoUserVisibleHardcodedTextTest`
- `NoFirstPartyCommentsTest`
- `StrictTypesCoverageTest`
- `EscapedTranslationRenderingTest`

Çıkış kapısı: en/tr/de farkı 0; eksik key 0; user/log/CLI hardcoded metin 0; comment token 0; strict_types eksik 0.

### Kalan Faz H — SweetAlert2, dataset ve asset sistemi

Amaç: Inline davranışı kaldırıp tek frontend component sözleşmesi kurmak.

İşler:

1. 69 inline style, 1 style bloğu ve 5 inline handlerı class + external asset'e taşı.
2. 12 native `alert/confirm` çağrısını SweetAlert2 controllerına geçir.
3. Başarı/hata/onay içeriğini `data-swal-*`, `data-confirm`, `data-endpoint`, `data-method`, `data-csrf` üzerinden ver.
4. PHP'den JS'ye global değişken veya executable inline script aktarımını kaldır.
5. Asset source/dist/manifest yapısını kur; hash, cache busting, CSP ve duplicate registration testleri ekle.
6. TableBuilder/FormBuilder içindeki tüm varsayılan kullanıcı metinlerini i18n key dependency'sine çevir.
7. Server-side pagination, sort allowlist, search/filter, bulk actions, accessible states ve PRG sözleşmesini tamamla.

Yazılacak testler:

- Dataset schema contract testleri
- SweetAlert success/error/confirm browser testleri
- Native dialog ve inline asset statik guardları
- CSP browser smoke
- Table/Form render, validation, pagination ve accessibility testleri

Çıkış kapısı: inline style/script/handler 0; native dialog 0; dataset dışı PHP→JS veri aktarımı 0.

### Kalan Faz I — Admin modüllerini davranış olarak tamamlama

Amaç: Ekran varlığını değil, permission-aware çalışan iş akışlarını tamamlamak.

Öncelik sırası:

1. Categories, topics, members, roles
2. Plugins, themes, languages, settings
3. Contact, social, private messages
4. Tags, badges, moderation, audit, backups
5. Queue, logs, search, outbox, webhook deliveries, revisions
6. Tokens, sessions, 2FA ve OAuth bağlantıları

Her modül için zorunlu paket:

- Route name/path/method/permission
- Controller → use case
- Repository port + adapter
- `index.php`, uygun olduğunda `add.php`, `edit.php` veya workflow/detail sayfası
- en/tr/de katalogları
- Dataset + SweetAlert2
- CSRF/auth/audit event
- Server-side pagination ve N+1 kontrolü
- Unit, integration, HTTP ve browser E2E testleri

`roles/create.php` ile `roles/add.php` gibi paralel/çelişkili ekranlar tek standarda indirilmeli. POST ile güncelleme/silme kullanan route'lar uygun PUT/PATCH/DELETE veya açık method override sözleşmesine geçirilmeli.

Çıkış kapısı: Tüm menü hedefleri 2xx/3xx; her mutation izinli/izinsiz testli; popup create/edit 0.

### Kalan Faz J — Gerçek adapterlar ve feature flagler

Amaç: Productionda sahte başarı veya sentetik veri bırakmamak.

İşler:

1. Queue: heartbeat, max time/memory, delayed job, güvenli serializer, failed job retry/discard, idle health.
2. Mail: SMTP port, Mailpit dev adapter, fake test adapter, locale template, retry/audit.
3. Realtime: Mercure adapter, topic auth, health ve explicit disabled flag.
4. Storage: AWS SigV4/SDK tabanlı S3 adapter, presigned URL, metadata, retry ve explicit local adapter.
5. Search: Meilisearch bulk/versioned reindex, health, metrics ve explicit SQL fallback.
6. OAuth: HTTP client port, state/PKCE, verified email/linking, sentetik fallback yerine typed failure.
7. GraphQL: gerçek schema/executor veya productionda disabled feature flag; pseudo parserı kaldır.
8. Page builder/theme: revision, draft/publish, rollback, dialect-safe persistence ve zip traversal koruması.
9. Licensing/marketplace: gerçek provider portu veya disabled flag; length-only ve fake katalog davranışlarını kaldır.
10. Webhook/outbox: transaction, HMAC, SSRF guard, retries, delivery log ve secret rotation.

Yazılacak testler:

- Her port için fake adapter unit testi
- Başarılı/timeout/5xx/retry/circuit-breaker contract testleri
- Feature disabled davranışı
- Production configte fake adapter bulunmadığı architecture testi
- Queue graceful shutdown/idle CPU/heartbeat testi
- OAuth state/PKCE/account-linking güvenlik testleri
- Webhook signature/replay/SSRF testleri

Çıkış kapısı: Production fake/stub başarı 0; her entegrasyon explicit enabled/disabled ve health raporlu.

### Kalan Faz K — Performans, CI, operasyon ve dağıtım

Amaç: Ölçülebilir performans ve tekrarlanabilir release.

İşler:

1. Dashboard/list/thread/private message için query count, p95 süre, memory ve payload baseline üret.
2. 10k/100k fixture ile pagination, cursor, batch load ve indexleri doğrula.
3. Cache anahtar/invalidation sözleşmesini use case eventleriyle kur.
4. Composer autoload, OPcache, asset minify/hash/cache ve compression ayarlarını ölç.
5. CI'ı şu kapılara ayır: validate, syntax, style, architecture, comments/hardcoded/i18n, PHPStan, unit, SQLite, MariaDB, migration/seed, route/OpenAPI, security, asset, browser/a11y, container health.
6. MariaDB/Redis/Meilisearch/Mailpit servislerini CI healthcheck ile başlat.
7. Backup/restore, expand-contract migration, queue drain, canary, smoke ve rollback runbooklarını gerçek ortam kopyasında prova et.
8. Her release için makinece okunabilir verification manifest ve artifact hashleri üret.

Yazılacak testler:

- Query count ve N+1 regression testleri
- 10k fixture pagination/memory testleri
- Queue idle CPU ve latency testleri
- Asset budget/CSP/a11y browser testleri
- Backup restore bütünlük testi
- Migration forward/rollback compatibility testi
- Container health smoke

Çıkış kapısı: Tüm CI işleri yeşil; backup restore ve rollback provası kanıtlı; release artifactleri hashli.

## 8. Öncelikli ilk üç sprint

### Sprint 1 — Güvenilir zemin

1. Çalışma ağacı envanteri ve snapshot
2. PHP 8.3 standardizasyonu
3. Test DB/servis izolasyonu
4. Assertion scope bozulmalarının düzeltilmesi
5. 75 error ve 29 failureın sıfırlanması
6. PHPStanın stabil çalıştırılması ve hata baseline'ının kategorize edilmesi

Sprint çıkışı: Tam test paketi deterministik yeşil olmadan sonraki sprint merge edilmez.

### Sprint 2 — Güvenlik ve veri sözleşmesi

1. Admin session/role ID bypass kaldırma
2. API auth grupları ve principal actor
3. CSRF/Auth ayrımı
4. Immutable migration düzeltmesi
5. Conversation/PAT/schema reconcile
6. Seed secret/idempotency/i18n

Sprint çıkışı: Güvenlik ve upgrade test matrisleri yeşil.

### Sprint 3 — Mimari ve kalite kapıları

1. Repository portları ve ilk dört use case
2. Controllerların thin adaptera dönüşümü
3. Domain persistence attribute ayrımı
4. en/tr/de parity ve hardcoded metin temizliği
5. strict_types/comment/silent catch kapıları
6. SweetAlert2 + dataset component altyapısı

Sprint çıkışı: Architecture, i18n ve frontend statik kapıları CI'da zorunlu.

## 9. Nihai Definition of Done

Çalışma aşağıdakilerin tamamı kanıtlanmadan bitmiş sayılmaz:

- PHP 8.3+ local ve CI eşitliği
- 0 PHPUnit error/failure/risky/warning/deprecation
- PHPStan level 8: 0 hata
- PHP syntax: 0 hata
- Domain dış katman bağımlılığı: 0
- Controller persistence erişimi: 0
- Comment token ve TODO/FIXME/HACK: 0
- Kullanıcı/log/CLI hardcoded metin: 0
- en/tr/de parity ve eksik kullanılan key: 0
- strict_types eksik: 0
- Silent catch: 0
- Inline style/script/handler ve native dialog: 0
- SweetAlert2 + dataset dışı bildirim/onay: 0
- Sabit role ID authorization ve korumasız mutation: 0
- Route/OpenAPI/schema drift: 0
- Fresh/upgrade/rollback migration ve idempotent seed testleri yeşil
- Production fake OAuth/GraphQL/licensing/marketplace/storage/search/realtime davranışı: 0
- Admin/public/API/worker browser ve container smoke testleri yeşil
- Backup restore ve rollback provası tamamlanmış

## 10. Son karar

Mevcut uygulama, planı tamamlamış değildir. Önceki çalışma önemli miktarda dosya ve iskelet üretmiş; runner, assertion dönüşümü, route binder, bazı migrationlar, bazı admin ekranları ve queue döngüsünde ilerleme sağlamıştır. Fakat test paketi kırık, API auth zinciri eksik, admin yetkilendirmede bypasslar var, Clean Architecture bağımlılık yönü korunmuyor, i18n parity sağlanmıyor, frontend kalite kapıları karşılanmıyor ve bazı entegrasyonlar hâlâ production stub davranışı gösteriyor.

Uygulama Kalan Faz A ve B'den yeniden başlatılmalı; test zemini yeşil olmadan şema, CRUD veya entegrasyon geliştirmesi sürdürülmemelidir.
