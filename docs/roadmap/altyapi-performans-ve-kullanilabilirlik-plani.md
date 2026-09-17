# Altyapı, performans ve kullanılabilirlik geliştirme planı

Tarih: 2026-09-12. Sürüm: 1. Durum: Kaynak incelemesine dayalı plan; bu belge kapsamında uygulama başlamadı.

## 1. Önerilen yön

Forumun mevcut modüler monolit yapısını koruyarak önce üretim kurulumu ve veri tutarlılığını sağlamlaştırmak, ardından en sık kullanılan sayfaları ve işlemleri ölçerek hızlandırmak önerilir. Kullanıcı açısından başarı; aradığı konuya daha çabuk ulaşmak, uzun konularda rahat gezinmek, yanıtını kaybetmeden göndermek ve yaptığı işlemin sonucunu anlayabilmektir.

Öncelik sırası: **güvenilir ölçüm → üretim ve cache doğruluğu → sorgular ve kuyruk → tarayıcı hızı → günlük kullanım → sürekli doğrulama**. İlk kullanıcı akışı ölçümleri başlangıçta alınır; kullanılabilirlik sorunları teknik çalışmalar boyunca izlenir.

PHP, MariaDB, Redis, mevcut arama adapter'ları, HTMX ve Vite üzerinde ilerlenir. Mikroservise geçiş, bütün arayüzü başka framework ile yazma veya yeni altyapı satın alma bu planın başlangıç çözümü değildir. Trafik ve kaynak ölçümleri gerektirirse kapasite adımı ayrıca seçilir.

Sunucu kapasitesi, gerçek trafik, eşzamanlı kullanıcı sayısı, veri büyüklüğü ve ekip kapasitesi verilmedi. Süreler tek geliştirici için tahmini iş günüdür; performans rakamları ölçülmüş sonuç olarak sunulmaz. Canlı ortam incelemesi ve kullanıcı testi bu teslimde yapılmadı.

## 2. Mevcut planlarla ilişki

- [Dil, URL ve tarih yönetimi](dil-url-ve-tarih-yonetimi-plani.md): dil politikası, alias, tarih biçimi ve tenant revizyonunun ayrıntılı sözleşmesi burada kalır. Bu plan cache, gezinme ve worker entegrasyonunu kapsar.
- [SEO ve PageSpeed](seo-pagespeed-ve-organik-buyume-plani.md): canonical, sitemap ve SEO işleriyle ortak ölçüm ve asset görevleri tek iş olarak yürütülür.
- [Özellik yol haritası](ozellik-ve-gelistirme-yol-haritasi.md): yeni ürün özellikleri yerine mevcut özelliklerin kalitesi önceliklendirilir.
- [Ana sayfa](ana-sayfa-tasarim-plani.md) ve [konu detayı](konu-detay-tasarim-plani.md): görsel kararlar bu belgelerle birleştirilir; Page Builder'da kayıtlı kullanıcı düzenleri korunur.

Belgeler arasında tarih ve tamamlanma iddiası farklılıkları var. Örneğin dil/URL planı uygulamanın başlamadığını söylerken çalışma ağacında ilgili servisler ve migration bulunuyor. Her iş için “kod var / gerçek akışa bağlı / davranış testi var / üretime benzer ortamda ölçüldü” durumu yeniden kaydedilir. Eski bir tamamlandı kaydı veya açık kutu tek başına bugünkü durumu belirlemez.

## 3. Kaynak incelemesinden çıkan başlangıç tablosu

Aşağıdaki gözlemler 12 Eylül çalışma ağacına aittir. Riskler kaynak üzerinden saptanmıştır; canlıda olay yaşandığı iddiası değildir.

| Alan | Kaynakta görülen durum | Plana etkisi |
| --- | --- | --- |
| Çekirdek | Özel router/container, modüller, repository portları, CQRS ve Outbox mevcut | Yeni paralel altyapı yerine mevcut akışların sınırları ve maliyetleri iyileştirilecek |
| HTTP cache | `HttpCacheMiddleware` handler'ı çalıştırdıktan sonra gövde hash'iyle ETag hesaplıyor; HX/Cookie Vary ve özel yanıt kontrolleri var | 304 aktarımı azaltabilir; controller/DB maliyetinin azaldığı ayrıca ölçülmeli |
| HTTP başlıkları | Mevcut Vary varsa gerekli alanlar birleştirilmiyor; 304 ayrı yanıt olarak kuruluyor | Başlık birleştirme, validator karşılaştırması ve 304 metadata tutarlılığı incelenecek |
| Çok katmanlı cache | `TtlAwareAdapterInterface` ve TTL ≤ 0 silme davranışı eklenmiş | Eski rapordaki “yok” maddeleri tekrar uygulanmayacak; kalan süre sınırları doğrulanacak |
| TTL sınırı | Redis adapter'ı kalıcı kayıt için 0, süresi çok az kalmış kayıt için de 0 döndürebiliyor; L1 0'ı süresiz saklıyor | Son kullanma anı, bulunamama ve süresizlik ayrı temsil edilecek |
| Konu detayı | İlk okunmamış gönderi araması artık limit 1 kullanıyor | Eski “tüm gönderileri çekiyor” bulgusu güncel kabul edilmeyecek; sayfa konumu ve görünürlük doğrulanacak |
| Arama | `DatabaseSearchQueryPort::searchForum()` bazı sonuçlarda döngü içinde `fetchMatchingPost()` ve `calculatePostSequenceNumber()` çağırıyor | Yalnız mesaj gövdesiyle eşleşen sonuçlarda N+1 sorgu ölçümü öncelikli |
| Kuyruk | `RedisQueueDriver::pop()` işi `LPOP` ile alıyor; `QueueInterface` rezervasyon/ack sunmuyor | İş alındıktan sonra sert kapanmada kayıp riski için teslimat sözleşmesi kurulacak |
| Gecikmiş işler | `promoteDelayed()` ayrı `ZREM` ve `RPUSH` kullanıyor | İki adım arasındaki kesinti ve eşzamanlı worker senaryosu test edilecek |
| Üretim kurulumu | `docker-compose.prod.yml` ve Dockerfile `prod` hedefi var; Nginx'e yalnız config ve upload volume'u bağlanmış | Derlenmiş CSS/JS/tema dosyalarının web konteynerine taşınması sağlanacak |
| Üretim bağlantıları | Compose app/worker ortamında yalnız APP_ENV/APP_DEBUG açıkça verilmiş; `.dockerignore` gerçek `.env` dosyalarını dışlıyor | DB/Redis/arama/queue ayarlarının konteynerlere güvenilir aktarımı doğrulanacak |
| PHP kapasitesi | Dockerfile FPM için `pm.max_children=50` tanımlıyor | Sayı, worker bellek ölçümü ve DB bağlantı bütçesinden türetilecek |
| Tarayıcı | Vite entry'leri, bundle analiz komutu, `web-vitals` import'u, bildirim çekmecesi, Spotlight ve editör taslağı mevcut | Yeniden eklemek yerine yüklenme, etkileşim ve hata kurtarma davranışı iyileştirilecek |
| Ölçüm kanıtı | `RealFlowBenchmarkTest` servis/repository sorgularını sayıyor; yanıt testi doğrudan repository save yapıyor | Tam HTTP/auth/CSRF/Outbox ve şablon maliyeti için yeni ölçüm katmanı gerekli |
| Lighthouse | `LighthouseRunner` verilen metriklerin medyanını hesaplıyor; tarayıcı çalıştırmıyor | Raporlardaki skorlar ham Lighthouse çıktısı ve çalıştırma kaydıyla eşleştirilecek |
| CI | PHP 8.3, PHPStan, build, JS, E2E ve PHP test adımları var; Architecture ayrıca tekrar edebilir | Gerekli kapsam korunarak tekrarlar ve süre ölçülecek |

Başlangıç raporu `docs/performance/baseline_report.md`, manifest ve `tests/Performance/baseline/baseline_metrics.json` farklı tarih/ortam/kapsamlar içeriyor. Buradaki ms ve skorlar bu planın doğrulanmış başlangıç ölçümü değildir. Kaynağı bulunamayan değerler silinmeden tarihsel veya doğrulanmamış olarak etiketlenir.

## 4. Ölçüm ve başarı sözleşmesi

### 4.1. Ortam ve veri

Uygulama başında çalışma ağacı delta'sı ve değiştirilecek dosyaların geri getirilebilir kopyası alınır. Mevcut modified/untracked çalışmalar sıfırlanmaz. Testler ayrılmış veritabanı, Redis namespace'i ve upload alanıyla yürür; benchmark seed üretime veya günlük geliştirme verisine bağlanamaz.

İki tenant, TR/EN/DE, misafir/üye/moderatör, açık/özel/silinmiş içerik, ilk ve ileri sayfalar kullanılır. Hafif veri kümesine ek olarak önerilen büyük fixture 10 bin kullanıcı, 10 bin konu ve 100 bin mesajdır; bu bir üretim kapasitesi iddiası değildir. Az sayıdaki çok uzun konu ve yoğun bir tenant da eklenir.

Her rapor commit + çalışma ağacı fark özeti/hash, PHP/ICU/DB/Redis/tarayıcı sürümü, CPU/RAM sınırları, veri seed'i, önbellek durumu, komut, süre ve örnek sayısını taşır. PHP 8.3 uyumluluğu ayrıca kontrol edilir; yerel PHP 8.5 sonucu bu kontrolün yerine geçmez.

### 4.2. Ölçülecek akışlar

| Akış | Sunucu ölçümü | Kullanıcı ölçümü |
| --- | --- | --- |
| Ana sayfa ve kategori | Toplam HTTP süresi, sorgu sayısı/süresi, satır ve bellek | İlk içerik, LCP, filtre ve geri tuşu |
| Uzun konu ve okunmamışa geçiş | Sayfalama, konum hesabı, render ve ek sorgular | Doğru mesaja ulaşma, kaydırma, editör tepkisi |
| Genel/konu içi arama | Başlık ve yalnız mesaj eşleşmesi, sayfa 1/ileri sayfa, fallback | Doğru sonucu bulma süresi, geç gelen sonuçların davranışı |
| Yanıt ve dosya yükleme | Gerçek HTTP → auth/CSRF → command → DB/outbox; upload ayrı | Taslak kurtarma, çift gönderim, görünür sonuç |
| Bildirim, DM ve profil | Liste/sayaç sorguları, payload, realtime/polling yükü | Okundu tutarlılığı, mesaj teslim durumu, geri dönüş |
| Admin ve Page Builder | Liste/filtre/export/önizleme maliyeti | Hata sonrası seçimler, mobil form, kaydedilmemiş değişiklik |

Soğuk/sıcak uygulama cache'i ve tarayıcı cache'i ayrı raporlanır. HTTP yükü önce tek istemci, sonra örneğin 5/20/50 eşzamanlı istemciyle kademeli artırılır; bu sayılar hedef kapasite değildir. Hata oranı, kuyruk birikmesi ve kaynak doygunluğu birlikte izlenir. Aşırı yükte test durdurma eşiği başlangıçta belirlenir.

Hız karşılaştırması aynı donanım/veri/iş yükünde, ısınma bölümü ayrılarak en az üç tekrar ile yapılır. HTTP testinde önerilen başlangıç koşusu 1 dakika ısınma + 5 dakika ölçümdür; istek sayısı raporlanır, az örnekle kuyruk yüzdelikleri hakkında kesin hüküm verilmez. SQLite sorgu mikrotesti, MariaDB üzerinde tam sayfa ölçümünün yerine geçmez.

### 4.3. Kabul hedefleri

| Ölçüt | Hedef ve yorum |
| --- | --- |
| Gerçek kullanıcı sayfa kalitesi | Mobil ve masaüstü ayrı p75: LCP ≤ 2,5 sn, INP ≤ 200 ms, CLS ≤ 0,1 |
| HTTP süreleri | Akış başına p50/p95; başlangıçta yavaş bulunan akışlarda aynı yükte p95'i en az %20 azaltma çalışma hedefi; kazanım garantisi değil |
| Regresyon | Aynı kontrollü ortamda kalıcı %10'dan büyük p95 kötüleşmesi inceleme tetikler; ortak CI makinesinin tek gürültülü koşusu tek başına karar olmaz |
| Liste ve arama sorguları | 20/50/100 öğe için sonuç başına ek sorgu oluşmaz; toplam satır, bellek ve SQL süresi de raporlanır |
| Konu büyüklüğü | Sabit sayfa boyutunda toplam konu uzunluğu kadar gönderi hydrate edilmez; sayfa/ankor doğruluğu korunur |
| Etkileşim | Kaydet/takip/reaksiyon tıklamasında önerilen ≤100 ms görsel geri bildirim; gerçek başarı yalnız sunucu cevabıyla kesinleşir |
| Kullanılabilirlik | İlk turdaki 5–8 temsilî kullanıcıyla görev tamamlama, süre, hata ve yardım ihtiyacı ölçülür; sonraki turda en sorunlu 3 görevin medyan süresinde %20 azalma çalışma hedefi |
| Güvenilirlik | Kayıp/çift iş etkisi ve tenant veri karışması olmaması hata enjeksiyonu senaryolarıyla kanıtlanır |

LCP/INP/CLS eşikleri ve p75 değerlendirmesi [Google Web Vitals rehberine](https://web.dev/articles/vitals) dayanır. TBT laboratuvar teşhisidir; INP yerine saha metriği olarak sunulmaz. Diğer yüzdeler bu proje için önerilen başlangıç hedefleridir. Yeterli saha örneği yoksa rapor “veri yetersiz” gösterir.

## 5. Altyapı ve güvenilirlik işleri

### A01 — Tekrarlanabilir üretim paketi · P0 · 2–4 gün

`docker-compose.prod.yml`, `docker/php/Dockerfile`, `docker/nginx/default.conf`, asset manifestleri ve health akışı birlikte ele alınır. CI bir kez asset üretir; PHP ve Nginx aynı release kimliğine ait dosyaları kullanır. Nginx için statik dosyaları içeren imaj veya sürümlü artifact yaklaşımı seçilir. Boş sunucuda geliştirici dizinine bağımlı olmadan kurulum denenir.

App ve worker'a gereken DB, Redis, queue ve arama ayarları açıkça aktarılır; sırlar imaja gömülmez. Uygulamanın sessizce yanlış DB veya sync queue fallback'ine geçmesi readiness/config doğrulamasında görünür olur. Mevcut Nginx config yalnız 80 dinliyor; 443 port yayını tek başına HTTPS sağlamadığından TLS sonlandırma noktası dağıtım sözleşmesinde belirtilir.

İmaj etiketleri/digestleri, extension gereksinimleri, desteklenen sürümler ve güncelleme takvimi kaydedilir. FPM çocuk sayısı, FPM'e ayrılan RAM / yoğun isteklerde ölçülen worker belleği üzerinden emniyet payıyla başlatılır; CPU ve DB bağlantı sınırıyla düşürülür. Sabit 50 değeri her sunucuya uygulanmaz. `pm.max_children` eşzamanlı istek sınırını belirler. [PHP FPM yapılandırması](https://www.php.net/manual/en/install.fpm.configuration.php)

**Kabul:** Temiz staging kurulumu, CSS/JS/font ve upload erişimi, app/worker servis bağlantıları, health/readiness, restart sonrası veri sürekliliği ve önceki release'e dönüş kanıtlanır. Başlangıçta P0 konuları kapanmadan canlıya geçiş önerilmez.

### A02 — Güvenilir kuyruk teslimatı · P0 · 3–5 gün

`QueueInterface`, Redis/file/sync adapter'ları, `Worker`, Outbox ve iş üreticileri için teslimat sözleşmesi çıkarılır. Redis'te iş atomik olarak bekleyen listeden işlenen listeye alınır; başarılı işlemden sonra ack edilir. Rezervasyon süresi, heartbeat, sahiplik, yeniden alma ve azami deneme davranışı tanımlanır. Mevcut liste tabanlı yapıda LMOVE yaklaşımı değerlendirilebilir. [Redis güvenilir kuyruk örüntüsü](https://redis.io/docs/latest/commands/lmove/)

Tek başına ack tam olarak bir kez yan etki garantisi vermez. Her iş tenant + iş/olay kimliğiyle tekrar yürütmeye dayanır; dış teslimatlarda sağlayıcı idempotency desteği veya uzlaştırma kaydı kullanılır. Gecikmiş kuyruğa taşıma atomik yapılır. Outbox'ın işlendi işareti kalıcı teslimat kabulünden önce yazılmaz.

**Kabul:** İş alındıktan sonra SIGKILL, işlem tamamlandıktan sonra ack öncesi kesinti, iki worker yarışı, Redis kopması ve timeout denenir. İş kaybolmaz; tekrar deneme ikinci kayıt/puan/bildirim etkisi yaratmaz veya dış sağlayıcı belirsizliği açıkça uzlaştırılır. Payload şeması değişirse mevcut bekleyen işler tüketilir veya uyumlu dönüştürülür; kuyruk temizlenerek geçiş yapılmaz.

### A03 — Cache sözleşmesi ve tenant izolasyonu · P0 · 3–5 gün

TTL katmanında “süresiz / bulunamadı / kalan süre / hata” ayrımı açıklaştırılır. Süresi dolmak üzere olan L2 kaydı L1'de sonsuza uzatılamaz. Tekil ve batch API'ler, false/null değerleri ve hata dönüşleri aynı sözleşmeyi uygular. PSR-16'da sıfır/negatif TTL silme davranışıdır. [PSR-16](https://www.php-fig.org/psr/psr-16/)

Cache kapsamı tenant, locale, gerekli politika/katalog/layout revizyonu ve görünürlük bağlamıyla belirlenir. Cache kullanıcısına göre değişen veri için açık bir politika kullanır; hassasiyet yalnız anahtarın metninden tahmin edilmez. İzin, oturum ve gizlilik değişikliği eski değer sunma toleransının dışında tutulur. Birden fazla worker'da L1 invalidation/revizyon davranışı test edilir.

HTTP cache için rota metadata'sı, kişiselleştirilmiş yanıt, CSRF/session, Vary birleştirme, ETag listesi/weak validator ve 304 başlıkları ele alınır. Bütün sayfanın hesaplanmasını önleyen cache yalnız gerçekten paylaşıma uygun akışta değerlendirilir. Güvenlik middleware'leri atlanmaz. [HTTP cache standardı](https://www.rfc-editor.org/rfc/rfc9111.html)

**Kabul:** Aynı process ve farklı worker'larda A→B→A tenant geçişi, üye/misafir, HX/tam HTML, izin iptali, logout, TTL son saniyesi, Redis kesintisi ve içerik güncellemesi doğru sonuç verir. Anonim cache testinde kullanıcıya özgü token/metin bulunmaz.

### A04 — İşletim, izleme ve geri yükleme · P1 · 2–4 gün

Mevcut `TracingMiddleware`, `MetricsCollector`, `QueryProfiler`, `PerformanceBudget`, `AlertManager`, readiness ve backup servisleri ortak gösterge tablosuna bağlanır. Akış başına p95/hata, yavaş sorgu, FPM bekleyen istek, DB bağlantısı, Redis gecikmesi/eviction, kuyruk yaşı/başarısız iş ve disk büyümesi izlenir. Metrik etiketleri rota adı gibi sınırlı kümeler olur; kullanıcı ID'si veya ham URL/sorgu metni kullanılmaz.

Cache ile kalıcı kuyruk/session verilerinin Redis bellek ve eviction ihtiyaçları ayrılır; yalnız farklı Redis DB numarası kaynak izolasyonu sayılmaz. Scheduler'ın birden fazla sunucuda aynı işi başlatmaması ve worker işinden sonra tenant/locale/container durumunun temizlenmesi doğrulanır.

DB, upload, ayar ve Page Builder düzenlerini kapsayan yedek ayrı ortama geri yüklenir. Veri kaybı toleransı (RPO) ve ayağa kalkma süresi (RTO) işletme ihtiyacından seçilir; prova sonucu gerçek süreyle raporlanır. Depolama, log, telemetry ve başarısız iş saklama süreleri tanımlanır.

**Kabul:** Bir servis kesintisi teşhis edilebilir; kuyruk durmuşken readiness/uyarı davranışı anlamlıdır; geri yüklenen forumda içerik ve ekler açılır. Bildirim/DM/token içeriği ölçüm çıktısına sızmaz.

## 6. Mevcut özellikleri hızlandırma işleri

### P01 — Gerçek akış benchmark'ı · P0 · 2–3 gün

Bölüm 4 uygulanır. Mevcut testlerin neyi ölçtüğü etiketlenir: SQL mikrotesti, repository/servis testi, HTTP yük testi veya tarayıcı testi. `LighthouseRunner` hesaplayıcısına ek olarak gerçek tarayıcı koşusundan ham JSON/HTML çıktısı saklanır. JSON'daki hazır sayıların kendisini test etmek performans kanıtı sayılmaz.

**Kabul:** Ana sayfa, kategori, uzun konu, arama, yanıt, bildirim ve DM için tekrar üretilebilir başlangıç tablosu; darboğazların toplam gecikmeye katkısı; ilk üç uygulama önceliği.

### P02 — Arama ve liste sorguları · P1 · 3–5 gün

`DatabaseSearchQueryPort`, `DatabaseSearchService`, `ThreadListEnricher`, bildirim/DM repository'leri ve `PostPageResolver` üzerinde profil alınır. Özellikle yalnız mesaj içeriği eşleşen 20/50/100 sonuç için snippet ve mesaj konumu toplu alınır. Liste verisi gerekli kolonlarla ve sınırlı sayıda kayıtla taşınır; tüm entity koleksiyonunu belleğe alma kaldırılırsa aynı yetki/görünürlük kuralları korunur.

Mevcut `101_*` ve `104_*` indeks migration'ları incelenir; numara rezervasyonu yapılmaz. Yeni indeks yalnız gerçek WHERE/JOIN/ORDER BY ve seçicilik planından çıkarılır. MariaDB EXPLAIN ile önce/sonra erişim planı, okunan satır ve yazma maliyeti kaydedilir. [MariaDB EXPLAIN](https://mariadb.com/docs/server/reference/sql-statements/administrative-sql-statements/analyze-and-explain-statements/explain)

Derin sayfalama pahalıysa DM/bildirim gibi akışlarda cursor değerlendirilir; forumun numaralı sayfa ve post ankoru sözleşmesi korunur. Eşit tarihli kayıtlar için ID ile kararlı sıralama sağlanır. Meilisearch kullanımı ancak gerçek SearchQuery akışına ve yetki filtrelerine bağlı olduğu doğrulanarak genişletilir. SQL fallback hız sınırı, timeout ve açık hata davranışı belirlenir; yavaş sorgu gerçek “sonuç yok” gibi sunulmaz.

**Kabul:** Sorgu sayısı sonuç başına büyümez; sorgu süresi ve satır sayısı bütçededir. Başlık/mesaj, TR karakterleri, silinmiş/özel içerik, başka tenant ve ileri sayfa testleri geçer. Arama sonucu doğru sayfa ve mesaja gider.

### P03 — Bootstrap, render ve ortak veriler · P2 · 2–4 gün

`bootstrap/app.php`, `Container`, `RouteCatalog`, `LanguageManager`, ayarlar, layout ve plugin boot maliyeti ayrı ölçülür. Reflection cache ve statik rota haritası mevcut olduğundan yeni bir kopyası yapılmaz. İstek içinde aynı ayar/izin/çeviri/layout verisi tekrar okunuyorsa uygun snapshot veya toplu sorgu kullanılır.

HTML dönüştürme, Markdown/BBCode, rozet ve SEO verisi pahalıysa ölçülen bölüm cache edilir; içerik, izin, tema ve parser revizyonuyla invalidation tanımlanır. Plugin maliyetleri açık/kapalı karşılaştırılır. Boot sırasında migration veya dış ağ çağrısı varsa kontrollü lifecycle/CLI aşamasına taşınır. Uygulama katmanına doğrudan SQL eklenmez.

**Kabul:** 100 link/tarih/bileşen ayar sorgusunu doğrusal artırmaz; tenant ve locale geçişinde eski snapshot kalmaz; render maliyeti ölçülebilir azalır. Ölçülemeyen kazanç için karmaşıklık eklenmez.

### P04 — Yanıt gönderme, medya ve arka plan yükü · P1 · 3–5 gün

Yanıt kaydında zorunlu transaction/yetki işlemleri ile e-posta, arama indeksleme, webhook, thumbnail ve pahalı istatistik işleri ayrılır. Güvenilir kuyruk sözleşmesi tamamlandıktan sonra uygun yan işler asenkronlaştırılır. Güvenlik ve yayın öncesi zorunlu moderasyon kontrolü taşınırken içerik görünürlük durumu açık tutulur.

Upload sırasında dosya boyutu, MIME ve sahiplik doğrulanır; dosya işleniyorsa görünür “işleniyor” durumu ve tekrar deneme sunulur. Kullanılmayan/geçici dosya temizliği retention ile yürür. Medyanın varyantları ihtiyaca göre üretilir; özel ekler public asset cache'ine açılmaz.

**Kabul:** Kullanıcı bir kez yanıt oluşturur; yeniden deneme ikinci mesaj yaratmaz. E-posta/arama servisi geçici kapalıyken kabul edilmiş içerik kaybolmaz. Thumbnail ve indeks gecikmesi ölçülür; ham dosya ve kayıt tutarlıdır.

### P05 — Tarayıcı yükü ve etkileşim · P1 · 3–5 gün

`npm run build:analyze`, StyleLoader, Vite manifesti, tema entry'leri ve ağ kaydıyla gerçek yükleme grafiği çıkarılır. Vite ve eski asset hattının aynı JS/CSS'yi iki kez yüklemesi engellenir. Editör, kod boyama, büyük modal ve Page Builder kodu yalnız ihtiyaç olan sayfada yüklenir. Ortak modüllerin iki kez başlatılması ve HTMX sonrası çoğalan listener/timer'lar temizlenir.

İlk ekranda LCP öğesi belirlenir; önemli görsel gereksiz lazy yüklenmez, diğer görsellere boyut ve uygun responsive varyant verilir. Font/ikon, sıkıştırma ve cache süreleri gerçek kullanım üzerinden ayarlanır. Değişebilir `/themes/` dosyalarına immutable verme davranışı sürümlü URL sözleşmesiyle düzeltilir. Skeleton yalnız gerçek bekleme anında kullanılır; hızlı içeriği göstermeyi geciktirmez.

`web-vitals` hattının gerçek endpoint, örnekleme, metrik kimliği ve release bilgisiyle çalıştığı doğrulanır. HTMX geçişleri tam sayfa saha metriği gibi yeniden adlandırılmaz; bileşen geçişleri ayrı ölçülür.

**Kabul:** 390/1440 px ve düşük güçlü mobil profilde önce/sonra ağ/CPU kaydı bulunur; yinelenen asset yoktur; 20 HTMX geçişinden sonra listener/polling ve bellek kontrolsüz büyümez. CSP ve manifest doğrulamaları geçer.

## 7. Kullanışlılık işleri

Mevcut ekranlar için aşağıdaki hedefler uygulanır; bu listedeki davranışlar şu an eksik olduğu varsayılan özellikler değil, doğrulanacak ve gerektiğinde iyileştirilecek kabul sözleşmeleridir.

| İş | Kullanıcıya etkisi ve yapılacaklar | Kabul kanıtı | Tahmin |
| --- | --- | --- | --- |
| U01 · Arama ve keşif · P1 | Genel/konu içi kapsam açık; filtreler görünür; yazarken önceki istek iptal edilir; boş sonuçta filtre sıfırlama ve anlamlı öneri | Arama→sonuç→geri dönüşte query/sayfa korunur; yavaş eski cevap yeni sonucu ezmez; klavye kullanımı | 2–3 gün |
| U02 · Konu ve editör · P1 | Okunmamışa git, kalıcı mesaj bağlantısı, alıntı, yanıt ve çözüm eylemleri anlaşılır; taslak durumu, upload ilerlemesi, ağ hatasından kurtarma | Ağ kopması, çift tık, session süresi dolması ve sayfa yenilemede metin kaybı/çift mesaj yok; taslak tenant+kullanıcı+konu kapsamlı | 3–5 gün |
| U03 · Bildirim ve DM · P1 | Okundu sayacı, liste ve realtime uzlaşır; mevcut tercihlerin anlamı açık; gönderiliyor/gönderildi/hata durumları ayırt edilir | Tek olay tek görünür bildirim etkisi; başka sekmede okundu değişimi uzlaşır; gizli sekmede gereksiz sorgu azalır | 2–4 gün |
| U04 · Profil ve mobil gezinme · P2 | Sosyal eylemlerde açık durum ve hata geri alma; mobil alt çubuk klavye/editörü kapatmaz; misafir/üye seçenekleri anlaşılır | 320/390/768/1440 px, uzun DE metni, büyük yazı, klavye ve ekran okuyucuyla temel görevler | 2–3 gün |
| U05 · Admin ve Page Builder · P2 | Ayarları bulma, filtre/sıralama koruma, toplu işlem özeti, hata sonrası seçim ve kaydetmeden ayrılma akışı | Yetkiye göre eylemler; eşzamanlı değişiklik anlaşılır; mevcut kayıtlı layout korunur; ağır export sınırlı/parçalı veya kuyrukta | 2–4 gün |

Başarı/hata/onay metinleri projenin SweetAlert2 + dataset akışını kullanır. Alan label/aria, boş durum ve yardım metinleri TR/EN/DE kataloglarına önce eklenir. Modal odak yönetimi, Escape ile kapanma, odağın tetikleyiciye dönmesi, görünür odak ve reduced-motion tercihi doğrulanır. Renk veya yalnız hover bilgiyi anlamanın tek yolu olmaz.

İyimser güncelleme yalnız geri alınabilir eylemlerde kullanılır; başarısız istek önceki duruma döner ve yeniden deneme sunar. Çakışan iki istek, logout, engelleme ve gizlilik değişikliği sunucu durumuyla uzlaştırılır. Realtime kullanılamadığında sınırlı ve geri çekilen polling uygulanır; her widget bağımsız sık timer başlatmaz.

İlk kullanıcı turunda beş görev önerilir: konu bul, ilk okunmamışı aç, alıntılı yanıt ve ek gönder, bildirimin ait olduğu mesaja git, bir ayarı bulup değiştir. Görev süresi/başarı ve yardım ihtiyacı kaydedilir; küçük örneklem istatistiksel ürün geneline kanıt gibi sunulmaz. En sık görülen üç engel ikinci turdan önce çözülür.

## 8. Kalite, teslim ve uygulama sırası

### Q01 — CI ve regresyon bütçeleri · P1 · 2–3 gün

Mevcut `.github/workflows/ci.yml` üzerinde aynı kapsamı tekrar çalıştıran adımlar kaldırılır; testler gerçek bağımlılıklarına göre ayrılır. Architecture tam PHP süitine dahilse ayrıca tekrar koşturulmaz. Build aynı artifact'i test ve dağıtıma taşır. PHP/Node/extension sürümleri doğrulanmış destek matrisiyle sabitlenir; sürüm yükseltmesi ayrı değişiklik olarak test edilir.

Her PR için ilgili davranış testleri ve deterministik sorgu/asset bütçeleri kullanılır. MariaDB/Redis entegrasyonu, yük, Lighthouse ve daha uzun tarayıcı koşuları uygun ayrı işte çalışır; performans testi sırf kısa sürsün diye etkisiz fixture'a dönüştürülmez. Bağımlılık denetimi ve migration checksum kontrolü korunur.

### Q02 — Kontrollü yayın ve geri alma · P1 · 1–2 gün

Bir değişiklik paketi tek problem, önce/sonra ölçüm ve geri alma notu taşır. Cache/router revizyonu ve asset manifesti aynı release ile tutarlı olmalıdır. Riskli cache, yeni kuyruk ve arama yolları staging'de doğrulanır, ardından sınırlı kapsamda etkinleştirilir. Hata/veri tutarsızlığında eski uygulama yolu seçilir; kuyrukta bekleyen yeni payload'lar için uyumluluk korunur.

Şema değişikliğinde önce eski/yeni kodla uyumlu ekleme, sonra geçiş, gerekirse sonraki release'de temizlik yapılır. Yayımlanmış migration değiştirilmez. İndeks geri alma ayrı migration'dır. URL değişimi gerekiyorsa dil/URL planındaki kalıcı yönlendirme döngüsü sınırı uygulanır. Genel veritabanı geri yüklemesi rutin kod rollback yöntemi değildir.

### Önerilen aşamalar

| Sıra | İşler | Çıkış koşulu |
| --- | --- | --- |
| 0 | P01 ve ilk kullanıcı görev turu | Doğrulanmış başlangıç tablosu, ölçülecek en yavaş akışlar ve kullanım engelleri |
| 1 | A01, A02, A03 | Üretim artifact'i, kuyruk teslimatı ve cache/tenant doğruluğu |
| 2 | P02, P04, A04 | En pahalı sorgular ve yanıt akışı iyileşmiş; izleme ve restore provası var |
| 3 | P05, U01, U02 | Mobil yük ve arama/yanıt görevi iyileşmiş |
| 4 | U03–U05, ölçüm gerekli gösterirse P03 | Bildirim/DM/admin davranışları tutarlı; kalan render maliyeti azaltılmış |
| 5 | Q01, Q02 ve ikinci kullanıcı turu | Regresyon kapıları, önce/sonra raporu ve geri alma provası |

Q01 kontrolleri ilk değişiklikten itibaren kademeli devreye girer; bütün test altyapısı son aşamaya bırakılmaz. A04 gözlemlenebilirlik için başlangıçtan itibaren destek verir. Tablo mantıksal bağımlılık sırasıdır.

İş tahminlerinin toplamı **37–64 geliştirici iş günüdür**; bunlar kapasite planlama aralığıdır, teslim sözü değildir. Kullanıcı görüşmelerinin takvim beklemesi ve canlı gözlem süresi bu toplama dahil değildir. Birden fazla işin aynı mevcut değişiklikle karşılanması süreyi düşürebilir. İlk odak paketi P01+A01+A02+A03+P02 yaklaşık **13–22 iş günü** tutar. İlk ölçümden sonra kapsam ve tahmin yenilenir; doğrulanmış işi tekrar yapmak için süre ayrılmaz.

## 9. Doğrulama ve tamamlanma kanıtı

İlgili değişikliklerin testleri önce çalışır. Entegrasyon tesliminde gerçek komutlar:

```bash
npm run test:js
npm run build
vendor/bin/phpunit
composer phpstan
npm run test:e2e
```

Performans/inceleme için mevcut girişler `npm run build:analyze`, `tests/Performance/RealFlowBenchmarkTest.php`, `FixtureBenchmarkTest.php`, `QueryCountRegressionTest.php`; bunların kapsam sınırları Bölüm 3–4'te açıklanmıştır. Gerçek HTTP yük ve Lighthouse çalıştırma yöntemi P01'de eklenip komutuyla belgelenir. Henüz bulunmayan script hazırmış gibi gösterilmez.

PHP testleri Architecture'ı içeriyorsa aynı süit ayrıca çalıştırılmaz. Playwright ayrılmış test DB'sinde yürütülür. MariaDB/SQLite fresh/upgrade migration testleri, Redis gerçek bağlantı testleri ve iki tenant izolasyonu ilgili paketlerde zorunludur. Bir kontrol koşulamadıysa nedeni ve açık kabul maddesi yazılır; eski oturumun yeşil sonucu yeni değişikliğe kanıt olmaz.

Önerilen kanıt klasörü `tests/artifacts/infrastructure-performance/`: ortam/seed manifesti, ham HTTP ölçümleri, sorgu planları, Lighthouse raporları, tarayıcı izleri, görev karşılaştırması, failure/restore ve rollback notları. Gizli token, session, DM içeriği ve gerçek kullanıcı verisi alınmaz.

Her işin tamamlanması için uygulama commit/diff'i, ilgili test sonucu, önce/sonra ölçümü veya davranış kanıtı, kullanıcıya etkisi ve geri alma yolu bulunmalıdır. Hız kazancı göstermeyen değişiklik yalnız doğruluk/işletim kazanımı varsa o gerekçeyle tutulur. Skor iyileşmesi tek başına bütün ürünün hızlandığı anlamına gelmez.

## 10. Takip listesi

- [ ] P01 — Gerçek akış başlangıç ölçümü ve tarihsel raporların kapsam eşlemesi.
- [ ] A01 — Temiz üretim kurulumu, statik dosyalar, ortam aktarımı ve kapasite ayarı.
- [ ] A02 — Rezervasyon/ack, idempotency, kesinti ve eski kuyruk geçişi.
- [ ] A03 — TTL sınırları, HTTP cache ve tenant/worker izolasyonu.
- [ ] A04 — İzleme, kaynak sınırları, scheduler ve yedekten dönüş.
- [ ] P02 — Arama/liste N+1, sorgu planı ve sayfalama doğruluğu.
- [ ] P03 — Ölçümle gerekli bulunan bootstrap/render işleri.
- [ ] P04 — Yanıt, medya ve arka plan işleri.
- [ ] P05 — Asset, mobil yük ve HTMX yaşam döngüsü.
- [ ] U01 — Arama ve keşif.
- [ ] U02 — Konu ve editör.
- [ ] U03 — Bildirim ve DM.
- [ ] U04 — Profil ve mobil gezinme.
- [ ] U05 — Admin ve Page Builder.
- [ ] Q01 — CI kapsamı ve regresyon bütçeleri.
- [ ] Q02 — Kontrollü yayın, uyumluluk ve geri alma.
- [ ] İlk/ikinci kullanıcı turu ve ölçümlü karşılaştırma.

Bu teslim yalnız plan ve dokümantasyon kayıtlarını ekler. Uygulama, aktif ayarlar, veritabanı ve yayınlanmış düzenler değiştirilmedi; test/build veya yük testi çalıştırılmadı. Kaynak yolları, planın iç tutarlılığı, Markdown tabloları ve dokümantasyon hashleri kontrol edilir.
