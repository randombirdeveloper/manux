**Çekirdek izolasyonu, dinamik modül/plugin sistemi ve SOLID uygulama planı**

İnceleme tarihi: 17 Eylül 2026. Durum: Güncel kod tabanı incelemesi ve hedefli doğrulama tamamlandı. 42 test ve 138 assertion başarıyla geçti (framework integration, container/provider contract, Forum regression ve seçilen mimari testler). Depoda önceden bulunan altyapı çalışmaları korunmuştur.

Amaç: ürün bağımsız çekirdek, kendi kaynaklarına sahip modüller ve pluginler, tek uzantı yaşam döngüsü, ≤600 satır sınırı (hedef ≤400) ve bunu sürekli doğrulayan mimari testler. Yeni bir uzantı eklemek veya kaldırmak çekirdek dosyalarını, merkezi provider listesini ya da merkezi frontend giriş listesini değiştirmeyi gerektirmemelidir.

**1. Güncellenmiş durum, tamamlananlar, kısmi alanlar ve açık açıklar**

Projede kullanılabilir bir başlangıç bulunuyor: `framework/src`, extension sözleşmeleri, yerel/Composer keşif adaptörleri, bağımlılık çözümleyici, katkı toplayıcı, state store, route/view/translation registry, provider adaptörleri ve katkı kurucuları eklendi.

| Öncelik | Alan ve Durum | Bulgu ve Kanıt | Etkisi |
| --- | --- | --- | --- |
| P0 | Bootstrap (Açık) | [bootstrap/app.php](../../bootstrap/app.php) ve [CliBootstrap](../../app/Core/CliBootstrap.php) eski provider foreach döngüsünü çalıştırıp ardından `AppBootCoordinator`'ı çağırıyor. | Tek yaşam döngüsüne geçiş tamamlanmamış; çift açılış akışı devam ediyor. |
| P0 | Provider Sözleşmesi (Kısmi) | `LegacyProviderAdapter` ve `LegacyProviderFactory` eklenerek Forum provider'ı boot edilebilir hale getirildi; ancak route DTO'ları dönüştürülmeden aktarılıyor. | Eski route DTO'ları `RouteDefinition` nesnesi olduğundan `RouteInstaller` array kontrolünde atlanıyor; katkıların toplanması çalışma zamanına kurulduklarını kanıtlamıyor. |
| P0 | Regression Testi (Kısmi) | [ForumProviderBootRegressionTest](../../tests/Regression/ForumProviderBootRegressionTest.php) provider boot ve katkı toplamayı doğruluyor. | HTTP endpoint dispatch başarısı doğrulanmıyor. |
| P0 | Manifest Doğrulama (Açık) | [ManifestValidator](../../framework/src/Engine/ManifestValidator.php) interface adının sonuna bakıyor; bulunamayan provider sınıfını reddetmiyor. [BootCoordinator](../../framework/src/Engine/BootCoordinator.php) ise kesin interface tipi istiyor. | Doğrulamadan geçen paket açılışta başarısız olabiliyor. |
| P0 | Route Kurulum ve Uninstall (Açık) | `RouteInstaller::uninstall()` yalnızca kurucunun kendi array kaydını siliyor; router'ı temizlemiyor. | Yaşam döngüsü devre dışı bırakmada router'da bayat rotalar kalabiliyor. |
| P1 | Aktiflik ve Revizyon (Açık) | [AppExtensionStateStore](../../app/Adapters/AppExtensionStateStore.php) keşfedilen paketleri varsayılan olarak aktif kabul ediyor; revizyon hafızada tutuluyor ve state yazma hataları yutulabiliyor. | Paket kurulu olması otomatik aktif sayılıyor; revizyon kalıcı değil. |
| P1 | Bağımlılık Bildirimi (Açık) | 58 manifestin tamamında `dependencies.required` listesi boş. | Gerçek bağımlılık grafiği çözülemiyor; aktivasyon sıralaması güvence altında değil. |
| P1 | Veritabanı Provider (Açık) | [DatabaseServiceProvider](../../app/Providers/DatabaseServiceProvider.php) 513 satır; ürün servis ve repository binding'lerini barındırıyor. | Veritabanı provider'ı merkezi ürün kataloğu gibi davranıyor. |
| P1 | Büyük Dosyalar ve Sahiplik (Açık) | Merkezi entity metadata (5.818 satır), Operations web rotaları (1.949 satır), EntityManager (1.459 satır) ve temadaki >2.000 satırlık CSS'ler mevcut. | Modül bağımsızlığı ve ≤600 satır sınırları aşılmış durumda. |
| P1 | Framework Test İzolasyonu (Kısmi) | `framework/phpunit.xml` root `vendor/autoload.php` kullanıyor; `phpstan.neon` yalnızca `app` dizinini kapsıyor. | Framework'ün tamamen bağımsız paket olarak test edilmesi ve statik analizi eksik. |

Bu envanter hedefli incelemenin sonucudur. Sayılar yalnızca belirtilen taramaların kapsamını temsil eder; tüm SQL, dinamik string, frontend ve geçişli bağımlılıkların eksiksiz sayımı Faz 0 teslimatıdır.

**2. Bağımsızlık ve hardcode sınırları**

Çekirdeğin sınırı `framework/` paketi olacak. Container, boot koordinasyonu, genel routing/pipeline sözleşmeleri, uzantı keşif sözleşmeleri ve genel kaynak kayıt mekanizmaları burada bulunabilir. Forum, kullanıcı profili, itibar, Blog, Attachment, ürün tablosu, ürün menüsü, varsayılan tema veya ürün route adı bulunamaz.

`app/Core` adını değiştirip ürün bilgisini başka ortak klasöre taşımak tamamlanma sayılmayacak. Ürün bilgisi ilgili modülün/provider'ın sorumluluğuna taşınacak; ortak runtime bu bilgiyi katkı sözleşmeleri üzerinden alacak.

| İfade türü | Hedef sahiplik |
| --- | --- |
| Plugin/modül ID'si, provider sınıfı, bağımlılık ve kaynak yolu | İlgili paketin manifesti; çekirdek yalnızca şemayı bilir. |
| Ürün markası, varsayılan tema, açılış sayfası, aktif uzantılar | Deployment/ürün profili ve ayar sağlayıcısı. |
| Route, menü, yetki, widget, görev, CQRS handler eşlemesi | Sahibi olan uzantının katkısı. |
| Kullanıcıya gösterilen veya loglanan açıklama cümlesi | Paket çeviri kataloğu; hata kodu ve parametreler sunum adaptöründe çevrilir. |
| HTTP metodu/status kodu, JSON alan adı, extension sözleşme anahtarı | Standart/sözleşme tanımı. Bunları çeviri dosyasına taşımak gerekli değildir. |
| İş kuralı, ürün enum'u, ürün SQL tablosu veya persistence metadata'sı | İlgili modülün domain/infrastructure katmanı. |

Hedef ürün bağımlı sabitlerin sıfırlanmasıdır. Bir ifadeyi `Constants.php` içine almak bağımlılığı çözmez. Her teknik stringi ayara dönüştürmek de bağımsızlık ölçütü değildir.

Dinamik keşif, kurulu ve güvenilen paketleri local source veya Composer üzerinden bulmak anlamına gelir. Paket indirme/kurulum deployment aşamasına aittir; HTTP isteği içinde internetten kod çekilmeyecek. Paket kurulu olması otomatik aktif olmasını gerektirmez.

Bu çalışma kod ve yaşam döngüsü izolasyonu sağlar. Aynı PHP sürecinde çalışan plugin için işletim sistemi seviyesinde sandbox sağlamaz. Böyle bir gereksinim oluşursa ayrı process/servis sınırı ayrıca tasarlanmalıdır.

**3. Hedef mimari ve açılış akışı**

```mermaid
flowchart TD
    Profile[Deployment ve ürün profili] --> Host[HTTP / CLI / Worker giriş adaptörleri]
    Host --> Kernel[Framework açılış koordinasyonu]
    Sources[Local ve Composer kaynakları] --> Discovery[Keşif ve manifest doğrulama]
    Discovery --> Graph[Bağımlılık grafiği ve aktivasyon planı]
    State[Aktiflik ve revision deposu] --> Graph
    Graph --> Register[Provider register]
    Register --> Contributions[Katkıları doğrula ve kur]
    Contributions --> Boot[Provider boot]
    Boot --> Snapshot[Tutarlı runtime snapshot]
    Snapshot --> Http[Route / middleware]
    Snapshot --> Ui[View / çeviri / menü / asset]
    Snapshot --> Jobs[Komut / event / schedule]
    Kernel --> Discovery
```

Bağımlılık yönü uzantı/adaptör → çekirdek sözleşmeleri şeklindedir. Domain katmanı HTTP, container, DB sürücüsü ve framework çalışma akışını bilmez. Modüller arası ilişkiler tüketicinin portu, açık yayımlanmış sözleşme veya sürümlenmiş domain olayı ile kurulur; başka modülün concrete repository/controller sınıfı kullanılmaz.

Tek açılış sırası:

1. Host yalnızca ortam, kaynak dizinleri ve genel adaptörleri kurar.
2. Manifestler kod çalıştırmadan okunur; şema, kimlik, sürüm ve path denetlenir.
3. Autoload kaydı hazırlanır; provider'ın varlığı ve kesin sözleşme uyumu doğrulanır.
4. Aktiflik snapshot'ı bir revision ile okunur; required/optional/conflict ilişkileri çözülür.
5. Aktif provider'ların tüm `register` çağrıları tamamlanır; henüz iş yürütülmez.
6. Katkılar tip, sahiplik, çakışma ve bağımlılık açısından doğrulanarak ilgili adaptörlere kurulur.
7. `boot` çağrıları tamamlanır; hazırlanmış runtime ancak başarılı açılıştan sonra yayınlanır.
8. HTTP isteği veya worker işi bitince scope temizlenir. Aktiflik değişikliği sonraki güvenli sınırda yeni snapshot olarak uygulanır.

Provider factory, dependency resolver ve contribution installer gibi parçalar yalnızca gerçek değişim/test sınırlarında sözleşmeye ayrılacak. Her sınıfa mekanik olarak interface eklenmeyecek. Provider registration için PSR-11 okuma arayüzünden ayrı bir `ServiceBinderInterface`/registration context kullanılacak; domain ve application servisleri container almayacak. PSR-11 yalnızca `get`/`has` tanımlar ve service locator kullanımını önermez. [PSR-11](https://www.php-fig.org/psr/psr-11/)

HTTP uygulaması değiştirilebilir request handler, middleware ve response factory üzerinden çalışacak; genel hata işleyicisi ürün ayrıntılarını response içine sızdırmadan hata kodunu sunacak. [PSR-15](https://www.php-fig.org/psr/psr-15/)

Composer autoload ve dependency çözümlemesi paket kurulumu için kullanılacak. `extension.json` runtime kaynak katkılarının tek bildirimi olacak; Composer `extra` kullanılırsa bu manifeste referans verecek, ikinci provider/bağımlılık listesi üretmeyecek. Composer paketi `composer-plugin` olmak zorunda değildir. [Composer şeması](https://getcomposer.org/doc/04-schema.md)

**4. SOLID ilkelerinin somut karşılıkları**

| İlke | Yapılacak değişiklik | Kanıt |
| --- | --- | --- |
| S — Tek sorumluluk | DatabaseServiceProvider yalnızca DB adaptörlerini bağlar. PluginManager keşif, state, lifecycle ve migration hizmetlerine ayrılır. | Her hizmet bağımsız test edilir; DB provider'ın modül/provider kataloğuna erişimi kalmaz. |
| O — Genişlemeye açıklık | Yeni uzantı manifest ve katkı sağlayıcılarıyla sisteme katılır. Merkezi `switch`, `match`, provider ve asset listesi değişmez. | Rastgele isimli ve farklı namespace'li örnek uzantı yalnızca paket eklenerek çalışır. |
| L — Yerine geçebilirlik | Provider validator ve loader aynı interface'i kabul eder. Container, state store ve router adaptörleri davranış sözleşmelerine uyar. | Aynı contract suite farklı adaptörlerle geçer; `has/get`, hata tipi ve scope davranışları doğrulanır. |
| I — Küçük sözleşmeler | Eski FeatureProviderInterface'in zorunlu routes/translations/middlewares/views metotları küçük contributor interface'lerine ayrılır. | Yalnızca komut sağlayan plugin boş view/route metodu yazmaz. |
| D — Bağımlılığın ters çevrilmesi | Constructor injection, tüketici portları, event/slot katkıları kullanılır. `app()`, static registry ve plugin concrete sınıfı erişimleri iş servislerinden çıkarılır. | İlgili plugin dosyaları olmadan tüketici yüklenir; optional portun Null uygulaması tanımlı sonucu verir. |

**5. Aşamalı uygulama sırası**

**Faz 0 — Kapsamı ve karşılaştırma tabanını sabitle — P0**

- Mevcut çalışma ağacının kimliğini ve test çıktısını kaydet; eski ve yeni altyapı dosyalarını envanterle.
- `framework`, `app/Core`, providers, helpers, HTTP/CLI/worker girişleri, navigation/view, config, assets, SQL/entity metadata ve package manifestlerini kapsayan bağımlılık raporu çıkar.
- Her kayıt için tüketen dosya, sahip paket, bağımlılık türü, required/optional kararı ve taşınacağı hedefi yaz.
- Mevcut route adları/yolları/middleware sırası, çeviri anahtarları, menüler, komutlar, event listener'lar ve asset çıktıları için karşılaştırma snapshot'ı al.
- Core-only, minimum ürün profili ve tam ürün profili ayrımını belgeleyen mimari karar kaydı oluştur.

Teslimat: bağımlılık envanteri, sahiplik tablosu, başlangıç test raporu ve mimari karar. Çıkış koşulu: incelenen her bağımlılığın bir sahibi ve geçiş işi olması. Kaynakların tümünü baştan yeniden yazma yapılmaz.

**Faz 1 — Provider ve container sözleşmelerini birleştir — P0; Faz 0 sonrası**

- Yeni provider sözleşmesini kesinleştir; binding ve read-only service çözümlemeyi ayır.
- Validator'ın interface adı son eki kontrolünü kaldır; yüklenmeyen/yanlış tipte provider için tipli hata üret.
- Migration süresince eski provider ve `App\Core\Container` uyarlaması ürün tarafındaki uyumluluk katmanında kalır. `Framework` bu katmana veya `App` namespace'ine bağımlı olmaz.
- Adapter yalnızca interface isimlerini eşleştirmez: eski route/view/translation DTO'larını ve davranışlarını da açıkça dönüştürür. Çift container kullanılıyorsa state'in kopyalanmadığı garanti edilir; kalıcı hedef tek runtime container'dır.
- PSR-11 exception tipleri ve `has/get` tutarlılığı düzeltilir; otomatik nesne oluşturma gerekiyorsa ayrı resolver/factory sözleşmesi tanımlanır.
- Scope temizliği somut `Container instanceof` kontrolünden lifecycle sözleşmesine alınır; global singleton yeni iş servislerinde kullanılmaz.

Teslimat: çalışan provider adapter'ı, contract testleri ve gerçek Forum provider'ı ile yeni boot doğrulaması. Çıkış koşulu: keşfedilen her aktif provider ya native sözleşmeli ya da açık adapter ile yüklenebilir; doğrulanan provider loader tarafından tip uyumsuzluğu nedeniyle reddedilmez.

**Faz 2 — Manifest, keşif ve bağımlılık grafiğini tekleştir — P0/P1; Faz 1 sonrası**

- `extension.json` için sürümlenmiş şema: canonical ID, extension type, package/contract version, provider, required/optional/conflict ilişkileri ve resources.
- Source kökleri host tarafından enjekte edilir; çekirdek `app/Modules` ve `app/Plugins` klasör adlarını varsaymaz. Local ve Composer sonuçları tek katalogda birleştirilir.
- Autoload yollarının paket köküne göre anlamı açık hale getirilir. Bugünkü proje-kökü biçimindeki yollar uyarlanır; `getAutoload()` alanı yalnızca taşınan metadata olarak bırakılmaz.
- Aynı ID'nin iki kaynaktan gelmesi, eksik provider/resource, geçersiz JSON, desteklenmeyen contract sürümü ve paket dışına çıkan path açık hata olur.
- 58 uzantının gerçek bağımlılıkları çıkarılır. Modülleri sırf başlangıç önceliğiyle sıralamak yerine required grafiği ve açık optional sıralama politikası kullanılır.
- Eksik required, sürüm uyuşmazlığı, aktif fakat kurulu olmayan ID ve cycle için tanımlı hata davranışı sağlanır. Optional uzantı yoksa tüketicinin davranışı ayrıca tanımlanır.
- `manifest.php`, isim konvansiyonu ve `config/modules.php` fallback'leri ölçülebilir geçiş süresi sonunda kaldırılır. Ürün profili aktif ID'leri tutabilir; provider kataloğu olmaz.

Teslimat: tek discovery catalog, manifest denetim komutu ve tüm paketlerde doğrulanmış dependency bilgisi. Çıkış koşulu: yeni namespace/dizinle eklenen paket merkezi listeye müdahale olmadan keşfedilir ve autoload edilir.

**Faz 3 — Katkıları gerçek HTTP/CLI/worker akışına kur — P0; Faz 1–2 sonrası**

- Route, middleware, translation, view, asset, command, event, schedule ve migration katkıları için açık sahiplik ve veri tipleri tanımla.
- Menüler, permissions, widget/slot bileşenleri, entity metadata ve CQRS handler kayıtları için mevcut registry'leri değerlendir; gereken katkı sözleşmelerini ekle.
- Contribution installer'ları router, event dispatcher, console registry ve diğer adaptörlere bağla. Toplamakla yetinme.
- Mevcut gelişmiş router/pipeline adaptörlenir; StandardRouter'a doğrudan geçip localized route, parametre, middleware, auth ve canonical URL davranışları kaybedilmez.
- HTTP, CLI ve worker aynı katalog, dependency planı ve lifecycle sırasını kullanır. Tüm register çağrıları bitmeden boot başlamaz.
- Bootstrap'tan ürün fallback rotaları, provider bazında yan etkiler ve root 404'ü başarılı yanıta çeviren ürün dışı varsayımlar temizlenir. Açılış sayfası ve health route katkı üzerinden gelir.

Teslimat: gerçek entry point üzerinden yeni runtime ve otomatik katkı kurulumu. Çıkış koşulu: testte elle `require` veya `addRoute` olmadan örnek extension endpoint'i çalışır; mevcut ürün route/CLI snapshot'ları korunur veya farkları gerekçelendirilir.

**Faz 4 — Ortak katmandaki ürün/plugin bilgisini sahiplerine taşı — P1; Faz 3 sonrası**

- DatabaseServiceProvider içindeki ürün repository ve application service binding'lerini ilgili provider'lara taşı.
- CqrsServiceProvider ve Console Kernel'deki ürün handler/komut kayıtlarını owner katkısına taşı.
- RouteCatalog aliaslarını Forum, IdentityAccess ve ilgili admin katkılarına taşı; `reset()` içindeki tekrarları da kaldır.
- ThreadWebController'daki attachment işlemleri için Forum'un tüketici portunu belirle; plugin bu portu uygular. İşlem sırası ve hata telafisi gerektiren akışlar kontrolsüz event yayınına çevrilmez. AI özet sunumu ayrı optional port/slot olur.
- PageBuilder'daki ForumOverview ve Blog sınıf kontrollerini component registry ve slot sahipliğiyle değiştir.
- TwoFactor ve Warning endpoint/middleware sınıflarını owner plugin içine taşı veya açık tüketici sözleşmesi üzerinden bağla.
- Experience provider'ın plugin repository aliaslarını ve Engagement/Moderation arasındaki çapraz bağımlılıkları çöz. Shared alanına taşınacak sözleşmeler gerçekten iki tarafın ortak dili olmalı.
- `app/helpers.php` içindeki SocialMedia/PluginManager erişimlerini owner katkısına taşı; core autoload ürün helper dosyasını yüklememeli.

Teslimat: dosya bazında tamamlanan sahiplik listesi. Çıkış koşulu: ortak runtime paketinde plugin concrete sınıfı, ürün route adı ve ürün tablosu referansı sıfır; modüller yalnızca ilan edilmiş sözleşmeler üzerinden ilişki kurar.

**Faz 5 — Aktivasyon, migration ve cache tutarlılığı — P1; Faz 2–3 sonrası**

- Kurulu, keşfedilmiş, aktif, devre dışı ve hatalı durumları birbirinden ayır. Modül/plugin için aynı canonical ID ve state mekanizmasını kullan.
- PluginManager'ı discovery, state persistence, dependency-aware lifecycle, katkı kurulumu ve migration orkestrasyonuna ayır; eski API geçici facade olur.
- Aktif olmayan uzantı register/boot edilmez. Devre dışı bırakmada route, middleware, view, translation, asset enqueue, command, listener, schedule, menü ve slot aynı revision'da kaybolur.
- Üzerine bağımlı aktif uzantı bulunan paketin tek başına kapatılması açık hata olur. Toplu kapatma gerekiyorsa bağımlılarla birlikte hesaplanan plan uygulanır.
- Uzun yaşayan worker mevcut işi bitirir; yeni revision sonraki işte veya worker yeniden başlatıldığında uygulanır. PHP sınıfını process içinden unload etme vaadi verilmez.
- State güncellemesinde revision karşılaştırması ve eşzamanlı yazma kontrolü kullan. State kaydı başarısızken arayüz başarı döndürmez; sessiz catch kaldırılır.
- Manifest içerikleri, package/contract sürümleri, deployment artifact/lock kimliği ve aktiflik revision'ı cache kimliğini belirler. Tenant'a göre aktiflik varsa tenant kapsamı ayrıca anahtara dahil edilir.
- Cache dosyası geçici dosya ve atomik rename ile yayınlanır; invalidation route/view/container/asset taraflarında birlikte ele alınır. Her HTTP isteğinde recursive tarama yerine deployment/aktivasyonda derleme yapılır.
- Migration web boot'tan çıkarılır; açık CLI/deployment adımında owner kayıtlarıyla çalışır. Devre dışı bırakmak verileri düşürmez. Uninstall veri temizliği ayrı ve açık bir işlemdir.
- DDL işlemlerinin her sürücüde rollback edilebildiği varsayılmaz; başarısız kurulumda eski state/snapshot korunur ve kısmi şema değişikliği için onarım/ileri migration yolu bulunur.

Teslimat: tutarlı state machine, cache derleyici ve migration akışı. Çıkış koşulu: tekrar aktivasyon çift listener/route üretmez; başarısız geçiş eski çalışan runtime'ı bozmaz; worker/tenant kapsamlarında state sızıntısı olmaz.

**Faz 6 — UI, asset ve metin sahipliği — P1/P2; Faz 4–5 ile bağlantılı**

- Plugin JS/CSS entry'leri, çevirileri ve template'leri ilgili pakete taşınır; tema ortak görünüm ve açık override sözleşmesini barındırır.
- Backend'in doğrulanmış katalog verisi build için JSON artifact olarak üretilir; frontend ikinci bir keşif ve ID kuralı icat etmez.
- Build sırasında kurulu paketlerin asset'lerini üretmek ile runtime'da yalnızca aktif katkıları sayfaya eklemek ayrılır. Aktiflik değişimi her defasında yeniden bundle üretmeyi gerektirmez.
- Asset entry çakışmaları açık hata verir; devre dışı uzantının JS init ve event listener'ları çalışmaz. SPA geçişleri için mount/unmount temizliği test edilir.
- Menü/header/sidebar ve view renderer doğrudan PluginManager kontrolü yapmaz; aktif contribution snapshot'ını tüketir.
- Kullanıcı/log metinleri owner translation catalog'larına taşınır; `en/tr/de` anahtar/placeholder paritesi doğrulanır. Kernel hata kodu/parametre taşır, sunum adaptörü çevirir.

Teslimat: kaynak sahipliği tamamlanmış paketler ve ortak asset kataloğu. Çıkış koşulu: plugin çıkartılan deployment build ve render olur; plugin etiketleri/metinleri/asset çağrıları geride kalmaz.

**Faz 7 — Bağımsız paket testi ve zorunlu CI kapıları — P0 olarak başlayıp son fazda tamamlanır**

- `framework/` kendi Composer bağımlılıkları ve test bootstrap'ıyla geçici ayrı projede kurulur. Root `vendor/autoload.php`, `App` namespace'i, `app/helpers.php`, ürün DB'si ve Redis olmadan test edilir.
- Framework PHPStan/lint/test kapsamına eklenir. Kaynak namespace kontrolüne PHP token/AST tabanlı import, FQCN, string class reference, dinamik üretim ve bağımlılık grafiği kontrolleri eklenir.
- Core-only, minimum ürün profili ve tam ürün profili ayrı CI işleri olur. Fiziksel paket yokluğu testleri gerçek çalışma ağacını silmeden geçici fixture/deployment içinde yapılır.
- Olumsuz kontrol fixture'ı ile sınır testine yasak bağımlılık yerleştirildiğinde testin gerçekten kırıldığı doğrulanır.
- Eski provider/manifest/registry/alias yollarının kullanımı sıfıra düşünce uyumluluk katmanı kaldırılır. Kalıcı geniş allowlist kullanılmaz.

Teslimat: çekirdek ayrı paket olarak test edilebilir ve tüm giriş noktaları aynı extension runtime'ı kullanır. Çıkış koşulu aşağıdaki kabul matrisiyle belirlenir.

Önerilen PR sırası: temel envanter ve regression fixture'ları → sözleşme/validator/container → manifest/autoload/dependency → katkı installer'ları ve bootstrap → provider sahipliği → plugin entegrasyon noktaları → lifecycle/cache/migration → UI/assets/i18n → eski katmanı kaldırma. Büyük fazlar modül/katkı türü bazında küçük PR'lara bölünür; her PR kendi testini ve geri dönüş yolunu taşır.

**6. Zorunlu kabul matrisi**

| Senaryo | Beklenen sonuç |
| --- | --- |
| Yalnızca framework ve ilan edilmiş bağımlılıkları | HTTP çekirdeği açılır; tanımsız rota 404 döner; ürün autoload'u/DB/Redis gerekmez. |
| Rasgele ID/namespace ve alışılmadık provider adıyla yeni paket | Paket metadata'sından keşfedilir; çekirdek/config provider listesine müdahale gerekmez. |
| Local ve Composer kaynakları | Aynı şema ve contribution contract testlerini geçer; duplicate ID açık hatadır. |
| Sadece komut sağlayan uzantı | Route/view sözleşmelerine zorlanmadan çalışır. |
| Gerçek Forum modülü ve ilan edilmiş bağımlılıkları | Yeni runtime üzerinden boot ve route dispatch başarılıdır. |
| Optional plugin fiziksel olarak yok | Tüketici sınıfları yüklenir; Null port veya boş slot tanımlı davranışı verir. |
| Required paket fiziksel olarak yok / sürümü uyumsuz | Kısmi register başlamadan anlaşılır dependency hatası oluşur. |
| Tüm ürün modülleri kaldırılmış fixture | Core-only testler geçer; ürün profili eksik dependency teşhisini verir. |
| Disable ve yeniden enable | Tüm katkılar tutarlı kaybolur/geri gelir; çift rota, schedule, listener oluşmaz. |
| Dependency cycle ve optional sıralama | Required cycle reddedilir; optional sıranın deterministik politikası test edilir. |
| Manifest veya paket içeriği değişmiş sıcak cache | Cache yenilenir; eski route/provider kullanılmaz. |
| Aktivasyonda provider/state/migration hatası | Yeni snapshot yayınlanmaz; başarısız işlem başarı gibi raporlanmaz. |
| Eşzamanlı aktivasyon ve worker işleri | Revision çatışması kontrol edilir; iş/istek tutarlı snapshot görür. |
| Alternatif container/state/router adaptörü | Aynı sözleşme testleri geçer; scope ve exception davranışı korunur. |
| Plugin silinmiş frontend build | Eksik import olmaz; ortak tema derlenir; aktif olmayan asset enqueue edilmez. |
| Tam ürün profili | Login, konu okuma/yazma, admin plugin yönetimi, localized URL ve kritik E2E akışları geçer. |

Son tamamlanma ölçütleri: framework'te ürün bağımlılığı 0; merkezi modül/plugin sınıf listesi 0; yeni extension eklemek için gereken core değişikliği 0; bildirilmeyen paket bağımlılığı 0; gerçek entry point'lerde ikinci keşif/aktiflik motoru 0. Sayı düşürmek için stringleri const/helper arkasına gizlemek kabul edilmez.

Performans: Faz 0'da boot p95, sıcak cache açılışı, discovery dosya erişimi ve bellek ölçülür. İlk bütçe önerisi aynı fixture ve ortamda p95/bellekte %10'dan büyük regresyon olmaması; gerçek eşik başlangıç ölçümüne göre sabitlenir. Sıcak cache HTTP açılışında recursive paket taraması olmaması ayrıca doğrulanır.

**7. Geçiş ve geri dönüş yaklaşımı**

Eski ve yeni metadata akışları ilk aşamada yan etkisiz karşılaştırılabilir; iki runtime'ın provider boot/migration/event işlemleri aynı süreçte birlikte çalıştırılmaz. Bootstrap geçişinde deployment düzeyinde tek runtime seçilir. Her aşamada route/translation/command snapshot farkları gözden geçirilir.

Uyumluluk adapter'larının sahibi, kapsadığı eski API ve kaldırılma koşulu yazılır. Framework ürünün eski sınıflarına alias veren katman haline getirilmez. State ve migration değişiklikleri eski sürümün okuyabileceği genişletici adımlarla başlar; veri silen şema değişiklikleri bu planın rutin geçiş adımlarına dahil değildir.

**8. Bu incelemede çalıştırılan doğrulamalar**

PHP CLI 8.5.10 ve PHPUnit 10.5.64 ile, uygulama DB bootstrap'ını çalıştırmadan:

```bash
vendor/bin/phpunit --no-configuration --bootstrap vendor/autoload.php --do-not-cache-result tests/Integration/Framework tests/Contract tests/Regression tests/Architecture/CoreIsolationBoundaryTest.php tests/Architecture/ModuleAutonomyArchitectureTest.php tests/Architecture/ProductDependencyBoundaryTest.php tests/Architecture/NoHardcodedPluginConditionTest.php
```

- Doğrulanan test kümesi: **42 test, 138 assertion başarıyla geçti**.
- Framework integration: Extension discovery, lifecycle, extensibility, isolation, migration coordinator testleri aktif.
- Contract suite: Container (PSR-11) ve Provider contract testleri geçiyor.
- Forum provider regression: LegacyProviderAdapter ile boot ediliyor, ancak route DTO dönüşümü ve gerçek HTTP dispatch doğrulaması eksik.
- Gerçek manifest/provider taraması: 58 keşif, 0 native framework provider (adaptör katmanı üzerinden çalışıyor).
- Manifest kaynak taraması: 58 manifestin tamamında `dependencies.required` boş. ForumOverview için eksik API route referansı mevcut.

İlk uygulanacak iş: Faz 1 kapsamında `LegacyProviderAdapter` içinde route DTO dönüşümünü çözmek, `RouteInstaller` ve `AppExtensionStateStore`'u düzeltmek, Forum HTTP dispatch testini eklemek ve ardından tek yaşam döngüsüyle büyük dosya sadeleştirmelerini (≤600 satır) gerçekleştirmektir.
