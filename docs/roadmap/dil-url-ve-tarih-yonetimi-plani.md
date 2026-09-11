# Dil, URL ve tarih gösterimi: yönetim paneli uygulama planı

Tarih: 2026-09-11. Sürüm: 2. Durum: Plan bütünlük kontrolü tamamlandı; bu planın uygulaması başlamadı.

Sürüm 2, önceki kapsamı koruyarak ayar kombinasyonlarını, mevcut kurulumdan geçişi, admin istek sözleşmelerini, hata durumlarını, tenant/worker yaşam döngüsünü ve kalıcı yönlendirme sonrası geri alma sınırlarını tamamlar. Bölüm 2 kaynak incelemesinin tarihsel başlangıcıdır; uygulama başlangıcında yeniden doğrulanır.

## 1. Amaç ve önerilen karar

Yönetici iki temel davranışı birbirinden bağımsız seçebilmeli:

1. Sayfa adreslerinin sözcükleri görüntülenen arayüzün diliyle mi değişsin, yoksa belirli bir dilde sabit mi kalsın?
2. İnsanların gördüğü tarihler arayüz diline göre mi yazılsın, yoksa seçilen sabit biçimle mi gösterilsin?

Önerilen yeni kurulum profili: URL sözcükleri arayüz dilini izlesin, tüm genel web sayfalarında dil öneki bulunsun, tarihler dile uygun uzun biçimde gösterilsin. URL dilini sabitlemek isteyen yönetici için önerilen sabit dil İngilizcedir; Türkçe ve Almanca da seçilebilir. Bu ürün tercihidir, arama sıralaması artışı vaadi değildir.

Mevcut kurulumda özellik kodunun dağıtılması adresleri kendiliğinden değiştirmez. İlk açılış mevcut adresleri ve tarih davranışını koruyan uyumluluk profiliyle yapılır; yönetici yeni ayarları önizleyip kaydettiğinde geçiş gerçekleşir.

İngilizce tarih örneğinin doğru yazımı `21st of November 2026` şeklindedir; `21th` kullanılmaz. Daha sade varsayılan `21 November 2026` veya bölgesel tercihe göre `November 21, 2026` olur. Sıra ekli yazım ayrıca seçilebilir.

## 2. Kaynakta doğrulanan başlangıç durumu

| Alan | Mevcut kaynak davranışı | Yapılacak değişiklik |
| --- | --- | --- |
| URL üretimi | `route()` → `RouteCatalog` → `LocalizedPathResolver`; `href` ve `prefix_href` çeviri anahtarları çözülüyor | Arayüz dili, URL sözcük dili ve önek politikasını açık modele ayır |
| Rota eşleştirme | `resolveRegistrationPaths()` EN/TR/DE yollarını ve fallback yolları birlikte kaydediyor; dil öneki eklemiyor | Üretilen URL ile gelen isteğin aynı politika üzerinden çözülmesini sağla |
| Dil tespiti | `LocaleMiddleware` query, session, cookie ve header üzerinden seçim yapıyor; URL öneki okumuyor | Açık URL dilini güvenilir biçimde çöz ve öncelik sırasını tanımla |
| Dil seçici | `LanguageManager::getSwitchUrl()` query içine `lang` ekliyor | Aynı isimli rotayı hedef dilde üret; parametreleri ve sayfa bağlamını koru |
| Dil yapılandırması | `LanguageManager`, `config/localization.php` yapılandırmasını kullanıyor | Kurulum varsayılanları ile yönetilebilir sunum politikasını ayır |
| Tarih helper'ı | `format_localized_date()` Türkçe kısaltmaları elle yazıyor; diğer dillerde İngilizce `date('M j, Y')` üretiyor | Tek tarih biçimlendirme servisine uyumlu adapter yap |
| Tarih tekrarları | Postbit, konu başlığı, admin listeleri ve JS dışa aktarma farklı yollar kullanıyor | Bütün insan odaklı tarih alanları için envanter ve merkezi format rolleri |
| Yönetim ayarları | `AdminSettingsController`, `SettingService`, `SettingsSchemaManager` var; kaydetmede SuperAdmin denetimi uygulanıyor | Bölümlü ayar ekranı, doğrulama, sunucu önizlemesi ve revizyonlu kayıt |
| Ayar kapsamı | `SystemSetting` ve mevcut repository sözleşmesi açık tenant alanı içermiyor | Yeni politikayı tenant kapsamıyla açıkça sakla; global ayarı tenant ayarıymış gibi kullanma |
| Bootstrap | Rotalar `bootstrap/app.php` içinde locale middleware çalışmadan önce kaydediliyor | Tenant bağlamını politika seçiminden önce çöz; yalnız middleware eklemekle yetinme |
| Runtime | Docker PHP imajı `intl` kuruyor; Composer bunu açık gereksinim olarak bildirmiyor | PHP 8.3 uyumlu ICU kullanımı ve ortam kontrolü |

Kanonik rota çevirileri `app/Shared/Resources/lang/{tr,en,de}/routes.php` altında bulunuyor; `lang/{locale}/routes.php` uyumluluk katmanı ayrıca korunacak. Örnek mevcut değerler `/konu/{id}`, `/thread/{id}`, `/thema/{id}`. Tam adresler kayıtlı rota prefix'iyle birlikte üretilir; örnekler elle şablonlara yazılmaz.

Çalışma ağacında bu görevden önce birçok değişiklik bulunuyor. Bu belge önceki uygulamaları tamamlandı veya eksik ilan etmez. Uygulama başında delta kaydı ve ilgili dosyaların geri getirilebilir kopyası alınır; kullanıcı değişiklikleri sıfırlanmaz.

## 3. Kapsam ve kavramlar

| Kavram | Anlamı | Örnek |
| --- | --- | --- |
| Arayüz dili | Menü, düğme ve sistem metinlerinin dili | `tr`, `en`, `de` |
| URL sözcük dili | Adresteki sabit rota parçalarının dili | `konu`, `thread`, `thema` |
| Dil öneki | Sayfanın arayüz dilini adres üzerinde belirten bölüm | `/tr/`, `/en/`, `/de/` |
| Bölgesel tarih dili | Tarih sözcükleri ve sıralama için locale | `tr-TR`, `en-GB`, `en-US`, `de-DE` |
| Saat dilimi | Aynı zaman anının hangi yerel saatte gösterildiği | `Europe/Istanbul`, `UTC` |
| İçerik slug'ı | Kullanıcının konu/kategori adından üretilmiş parça | `topluluk-kurallari` |

URL dilini değiştirmek kullanıcıların yazdığı başlıkları veya içerik slug'larını otomatik çevirmek değildir. Mevcut ID/slug sözleşmeleri, post ankorları ve kayıtlar korunur. İçerik çevirisi bu teslimin kapsamında değildir.

URL ayarının kapsamı genel forum web rotalarıdır: ana sayfa, kategori, konu, arama, profil, bildirim, kaydedilen/takip edilen içerik ve uygun eklenti ekranları. Giriş/kayıt gibi tarayıcı sayfaları rota envanterinde açıkça sınıflandırılır.

API yolları, OAuth callback, webhook, sağlık/metrics uçları, asset adresleri ve makine sözleşmeleri bu URL ayarından etkilenmez. Admin URL'leri mevcut yönetim prefix'iyle kararlı kalır; admin arayüz dili değişebilir. `WEB` kapsamı tek başına yeterli olmadığından rota tanımına yerelleştirme politikası metadata'sı eklenir. İmzalı doğrulama/sıfırlama bağlantıları ayrı uyumluluk sözleşmesiyle ele alınır.

Tarih politikası forumun insan odaklı gösterimini kapsar. Admin tarihleri için “Forum ayarını kullan / Ayrı profil kullan” seçeneği bulunur. API'nin ham zaman alanları, loglar, imzalar, süre sonları ve veritabanındaki zaman değerleri yalnız sunum ayarı değişti diye değiştirilmez.

## 4. Yönetim paneli: Dil, bağlantılar ve tarihler

Mevcut ayarlar ekranına bağlantısı olan, dil yönetiminden de erişilen bir bölüm hazırlanır. Etkin topluluk ve kayıt kapsamı üstte açıkça görünür. Üç panel kullanılır: “Bağlantılar”, “Tarih ve saat”, “Önizleme ve değişiklikler”.

### 4.1. Bağlantı ayarları

| Kontrol | Seçenekler | Davranış |
| --- | --- | --- |
| URL dili | Arayüz dilini izle / Sabit dil kullan | Sabit seçilirse alt dil seçicisi açılır |
| Sabit URL dili | Kurulu ve geçerli rota kataloğu olan diller; başlangıç EN/TR/DE | EN önerilir; yönetici TR veya DE seçebilir |
| Adreste dil öneki | Her dilde / Varsayılan dil hariç / Kullanma | Sözcük dilinden bağımsızdır |
| URL varsayılan arayüz dili | Etkin dillerden biri; başlangıç mevcut varsayılan | Öneksiz kanonik sayfanın dilini belirler; eksik katalog fallback'iyle karıştırılmaz |
| Eski bağlantılar | Korunan adresler ve hedefleri, salt okunur liste | Yöneticiye kırılacak/çakışan adres raporu gösterilir |

Örnek tablo, route tanımlarından üretilecek temsili çıktı:

| Politika | Türkçe arayüz | İngilizce arayüz | Almanca arayüz |
| --- | --- | --- | --- |
| Arayüzü izle + her dilde önek | `/tr/konu/42` | `/en/thread/42` | `/de/thema/42` |
| Sabit İngilizce + her dilde önek | `/tr/thread/42` | `/en/thread/42` | `/de/thread/42` |
| Sabit Türkçe + her dilde önek | `/tr/konu/42` | `/en/konu/42` | `/de/konu/42` |
| Arayüzü izle + TR varsayılanda önek yok | `/konu/42` | `/en/thread/42` | `/de/thema/42` |
| Arayüzü izle + hiçbir dilde önek yok | `/konu/42` | `/thread/42?lang=en` | `/thema/42?lang=de` |
| Sabit İngilizce + önek yok | `/thread/42` | `/thread/42?lang=en` | `/thread/42?lang=de` |

Öneksiz örneklerde TR varsayılan kabul edilmiştir. Önek kullanılmadığında varsayılan dışındaki dili açıkça temsil etmek için normalize `lang` parametresi kullanılır; çevrilmiş yolun dili tek başına anlaşılabilse de üretim sözleşmesi tutarlı tutulur. Böylece aynı URL farklı cookie yüzünden farklı kanonik dil iddiası taşımaz. Sabit URL dili İngilizce olsa bile öneksiz varsayılan sayfanın arayüz dili Türkçe olabilir. Eksik `lang` ile gelen tanınmış çevrilmiş eski adres, kendi dilinin açık kanonik adresine normalize edilir.

Serbest metinle rota sözcüğü düzenleme ilk teslimin kapsamı değildir; mevcut çeviri editörünün `routes.*` değişiklikleri de doğrulama/revizyon sürecinden geçmelidir. Normal çeviri kaydıyla yönlendirme geçmişi atlanamaz. Eksik rota çevirisinde sessizce karışık dilde adres yayınlanmaz; yeni profilin etkinleştirilmesi hata listesiyle durdurulur.

### 4.2. Tarih ve saat ayarları

| Kontrol | Seçenekler | Önerilen başlangıç |
| --- | --- | --- |
| Tarih yerelleştirme | Arayüz diline göre / Sabit tarih dili / Dilden bağımsız sayısal | Arayüz diline göre |
| Sabit tarih dili | TR, İngiliz İngilizcesi, Amerikan İngilizcesi, DE | Yalnız sabit modda görünür |
| Dil → bölge eşlemesi | `tr→tr-TR`, `en→en-GB` veya `en-US`, `de→de-DE` | `en-GB` önerilir |
| Tarih uzunluğu | Kısa / Orta / Uzun / Haftanın günüyle tam | Uzun |
| Sayısal biçim | `2026-09-21`, `21.09.2026`, `09/21/2026` | Dilden bağımsız modda `2026-09-21` |
| Saat biçimi | Dile göre / 24 saat / 12 saat | Dile göre |
| Saniye | Gizle / Göster | Forumda gizle |
| İngilizce sıra eki | Kapalı / `21st of November 2026` | Kapalı; yalnız İngilizce metinli tarihte |
| Gösterim saat dilimi | IANA saat dilimleri arasında arama | Kurulumun doğrulanmış mevcut değeri |
| Göreli zaman | Kapalı / İlk 24 saat / İlk 7 gün | İlk teslimde kapalı |
| Admin tarih profili | Forumdan devral / Ayrı profil | Forumdan devral |

“Tarih yerelleştirme kapalı” ham veritabanı metnini göstermek anlamına gelmez; seçilen sayısal biçim uygulanır. Arayüz dilini izleyen URL ile sabit tarih biçimi veya sabit İngilizce URL ile Türkçe tarih birlikte kullanılabilir.

İlk teslimde keyfi PHP/ICU format kodu yazma alanı sunulmaz. Hazır stiller, bölge, 12/24 saat ve sıra eki seçenekleri istenen görünümü karşılar. İleride gelişmiş desen eklenirse ayrı doğrulama ve önizleme gerekir.

### 4.3. Tarih örnekleri

| Profil | Örnek görünüm |
| --- | --- |
| Türkçe, uzun | `21 Eylül 2026` |
| İngilizce, Birleşik Krallık | `21 September 2026` |
| İngilizce, ABD | `September 21, 2026` |
| Almanca, uzun | `21. September 2026` |
| Sayısal ISO benzeri görünüm | `2026-09-21` |
| İngilizce sıra ekli | `21st of November 2026` |
| Türkçe tarih ve 24 saat | `21 Eylül 2026, 14:35` |

Bunlar hedef örneklerdir; boşluk ve noktalama ICU sürümüne göre doğrulanır. Farklı ay gösteren sıra eki örneği diğerleriyle aynı zaman anı olarak sunulmaz. Canlı önizlemede bütün diller aynı örnek zaman anını kullanır.

### 4.4. Önizleme ve kaydetme

1. Kayıtlı profil ve taslak seçimler ayrı tutulur; seçim değişince canlı site etkilenmez.
2. Sunucu önizlemesi aynı resolver/formatter servislerini kullanır. TR/EN/DE URL ve tarih örnekleri yan yana gösterilir.
3. Örnekler ana sayfa, arama (`q`, `scope`, `page`), konu, profil ve post hedefini kapsar. Tarihte sabit örnek, gece yarısı ve yaz saati geçiş örneği bulunur.
4. Eski → yeni adres tablosu, çakışmalar, eksik çeviriler ve değişen ayarlar gösterilir. Önizleme salt okunurdur.
5. “Kaydet ve uygula” sunucuda yeniden doğrular; kayıt revizyonu değişmişse 409 ve güncel fark sunar. Önizlemeden sonra değişen tenant/eklenti/dil kataloğu tekrar kontrol edilir.
6. URL değişimi mevcut adresleri etkiliyorsa proje standardı SweetAlert2/dataset üzerinden somut değişiklik özetiyle onay verilir. Yalnız tarih sunumu değişiyorsa gereksiz ikinci onay yoktur.
7. Başarıdan sonra yeni revizyon, kapsam, eski adreslerin korunma durumu ve önizleme örnekleri görünür. Hatalı kayıtta form seçimleri kaybolmaz.

## 5. URL çözümleme ve dil değiştirme sözleşmesi

### 5.1. Tek karar akışı

İstek için güvenilir host/topluluk eşlemesi → tenant politika revizyonu → kanonik rota/alias eşleştirme → arayüz dili → yetki/controller → aynı politikayla link üretimi.

Tenant ID query veya kontrolsüz header'dan alınmaz. Rota başlatma tenant-aware hale getirilirken mevcut auth/CSRF zinciri korunur. Global mutable `RouteCatalog` veya `LanguageManager` singleton'ına tenant ayarı yazılmaz; uzun yaşayan worker'da A topluluğunun ayarı B'ye taşınamaz.

Dil belirleme kuralları:

- Önekli kanonik URL'de önek sayfanın dilini belirler. Cookie veya `Accept-Language` bunu sessizce değiştirmez.
- `?lang=` / `?locale=` geçerli açık dil değiştirme niyeti olarak alınır; çelişen önek varsa içerik yanlış dilde render edilmeden hedef dilin kanonik URL'sine geçici yönlendirme yapılır. Geçiş parametresi önekli modda temizlenir.
- Öneksiz modda normalize `lang` hedef dili açıkça temsil eder; varsayılan dilde gereksiz parametre kaldırılır. Çevrilmiş yolun dili ile query çelişirse tek kanonik adrese normalize edilir.
- Dilin belirsiz olduğu `/` veya diller arasında aynı yazılan yollar varsayılan dili temsil eder. Session/cookie/header tercihi sayfa üzerinde dil önerisi için kullanılabilir; crawler veya kullanıcıyı otomatik kalıcı yönlendirmeye zorlamaz.
- Eski çevrilmiş yollar ancak katalogda tek anlama geliyorsa dilini taşıyan alias olarak tanınır. Belirsiz yollar varsayılan dil üzerinden eşlenir; başka sayfaya sessizce tahmin edilmez.
- Bilinmeyen önek, devre dışı dil ve geçersiz locale ayrı doğrulanır. Güvenli fallback yalnız tanımlı dil kapatma eşlemesiyle yapılır; aksi durumda 404/uygun hata olur.

### 5.2. Dil seçicisinde bağlam koruma

Dil değiştirme, path üzerinde metin değiştirmek yerine eşleşen rota adı + doğrulanmış parametreler + hedef dil ile yapılır. `q`, `scope`, `thread_id`, `page`, izinli filtre ve sıralama korunur. `lang`/`locale` çoğaltılmaz. Hassas tokenlar gelişigüzel taşınmaz.

Tarayıcı fragment'i sunucuya ulaşmadığından `#post-123` koruması istemcide ayrıca yapılır; sunucunun hash'i okuyabildiği varsayılmaz. JS kapalıyken sayfa ve sorgu korunur; fragment davranışı belgelenir. Editörde kaydedilmemiş metin varsa mevcut taslak akışı korunur. HTMX gezinmesinde URL, `html[lang]`, başlık, tarih profili ve bileşen yaşam döngüsü birlikte güncellenir; güvenilir kısmi yenileme yoksa tam gezinme yapılır.

### 5.3. Eski bağlantılar ve değişen ayarlar

- Eski GET/HEAD adresleri isimli rota ve parametrelerine çözülerek güncel kanonik hedefe 301 yönlendirilir. Dil tercihine bağlı geçişler 302 kullanır; kalıcı yönlendirme cookie'ye göre değişmez.
- Rota sözcükleri, prefix ve dil ayarı aynı anda değiştiğinde en fazla tek uygulama yönlendirmesi hedeflenir. A→B→C zinciri yerine alias doğrudan güncel hedefi üretir.
- POST/PUT/PATCH/DELETE istekleri genel URL düzeltme middleware'iyle yönlendirilmez. Eski form action alias'ları aynı auth/CSRF/izin zinciriyle aynı handler'a gider; işlem sonrası yeni GET adresine PRG uygulanır.
- İmzalı URL'nin yolu değiştirilmeden özgün imza doğrulanır. Süresi dolmamış doğrulama, şifre sıfırlama ve abonelikten çıkma linklerinin çalışması kabul kriteridir. Hassas parametreler önizleme/audit çıktısında maskelenir.
- Rota çakışması yalnız tam path string'iyle ölçülmez: aynı HTTP yöntemi, dinamik parametreler, statik/dinamik öncelik, trailing slash, uygulama alt dizini, Unicode ve percent-encoding değerlendirilir.
- Alias başka bir güncel sayfanın kanonik yolunu gölgeliyorsa yeni profil etkinleşmez. Parametre adı/sayısı ve regex kısıtları çeviriler arasında korunur.
- Önceki alias'lar otomatik silinmez. Silinen içerik 404/410 davranışını korur; anasayfaya toplu yönlendirme yapılmaz. Devre dışı eklentinin alias'ı eklentiyi tekrar etkinleştirmez.

### 5.4. SEO ve önbellek

Kanonik URL, hreflang, sitemap, OpenGraph URL'si, feed ve paylaşım bağlantıları ortak resolver'ı kullanır. Dil varyantları gerçekten sunuluyorsa karşılıklı ve kendini içeren hreflang üretilir; `x-default` gerçek varsayılan/hedef seçim sayfasını gösterir. Dil değiştirmek kullanıcı içeriğini çevirmiş gibi gösterilmez. Yerelleştirilmiş sayfalar için ayrı URL kullanımı ve açık dil seçici yaklaşımı [Google çok dilli site rehberi](https://developers.google.com/search/docs/specialty/international/managing-multi-regional-sites) ile uyumludur.

Önek yokken ayrı dil sayfasını temsil eden `lang` parametresi kanonik/hreflang üretiminden körlemesine çıkarılmaz. Tek içerik/dil için yinelenen URL ve gerçekten farklı dil sayfası ayrımı test edilir. İşaretleme kuralları [Google hreflang belgeleri](https://developers.google.com/search/docs/specialty/international/localized-versions) üzerinden doğrulanır.

Cache anahtarı tenant, politika revizyonu, rota kataloğu revizyonu, locale ve gerekiyorsa izin/görüntüleyen bağlamını içerir. Aynı URL'nin kullanıcıya özel bölümünü ortak cache'e koyma sorunu ayrıca korunur. Sayfa/layout cache, rota cache, dil listesi ve sitemap üretimi yeni revizyonla tutarlı hale gelir. Devreye almada yeni router derlenmeden yeni link üretilmez.

## 6. Tarih biçimlendirme sözleşmesi

### 6.1. Ortak servis

`DateTimeFormatterInterface` ve PHP `IntlDateFormatter` kullanan adapter önerilir. Uygulama katmanı `DateTimeInterface`/açık zaman değeri, locale, saat dilimi ve sunum rolü verir; formatter şablon veya veritabanı sorgusu yapmaz. ICU locale tabanlı biçimlendirme ve zaman dilimi sağlar. PHP 8.3 desteği korunur; PHP 8.4'te eklenen `IntlDateFormatter::PATTERN` sabitine dayanılmaz. [PHP IntlDateFormatter belgesi](https://www.php.net/manual/en/class.intldateformatter.php)

Roller: `date`, `date_time`, `time`, `relative`, `machine`. Konu listesi/başlık/profilde date; mesaj ve DM'de date_time; teknik dışa aktarmada machine kullanımı açık bir tüketici tablosunda tutulur. `format_localized_date()` geçiş boyunca ortak servisi çağıran uyumluluk helper'ı olur; yeni ay tabloları kopyalanmaz.

İngilizce ordinal ayrı ve test edilmiş sunum stratejisidir: 1st/2nd/3rd, 4th; 11th/12th/13th; 21st/22nd/23rd/31st. Çıktı çeviri şablonuyla birleştirilir; İngilizce eki Türkçe veya Almancaya uygulanmaz. PHP format karakterleri ICU desenleriyle karıştırılmaz.

### 6.2. Zaman anı ve saat dilimi

- Yeni formatter'da kaynak zaman dilimi açıkça belirtilir; `strtotime()` ile sunucunun saat dilimine sessizce dayanılmaz.
- `config/app.php` UTC belirtse de mevcut offset'siz kayıtların gerçekten UTC olduğu varsayılmaz. Yazma yolları, PHP runtime ve DB session timezone uygulama öncesinde örnek kayıtlarla karşılaştırılır.
- Mevcut tarihlerin UTC'ye veri dönüşümü bu sunum ayarının yan etkisi olamaz. Gerekirse ayrı veri düzeltme planı hazırlanır. Yeni zaman anları için kanonik UTC sözleşmesi doğrulanır.
- Yalnız takvim günü olan alanlar (örneğin doğum tarihi) saat dilimi dönüşümünden geçirilmez; gece yarısında bir gün kaymaz.
- Dil saat dilimi seçmez: Almanca arayüz + İstanbul saati geçerlidir. Saat dilimi değişimi veriyi değil gösterimi değiştirir.
- İlk teslimde tenant gösterim saat dilimi esas alınır. Kullanıcı/cihaz saat dilimi tercihinin eklenmesi ayrı kapsamdır; tarayıcıya göre sessiz saat farkı üretilmez.
- Boş, geçersiz ve sıfır tarihler çevrilmiş nötr değer verir; geçersiz ham string HTML'ye basılmaz. 1970 öncesi geçerli tarih yalnız timestamp negatif diye reddedilmez.
- `<time datetime="...">` makine tarafından okunabilir offset'li değer taşır; görünen metin yereldir. HTML escaping sunum sınırında uygulanır.

### 6.3. JS, göreli zaman ve asenkron işler

Sunucu ilk görünümü üretir. JS güncellemesi gerekiyorsa güvenli dataset/JSON ile locale, timezone, onaylı seçenekler ve politika revizyonu aktarılır. Tarayıcı `Intl.DateTimeFormat` eşlemesi test edilir; ICU özel desenleri doğrudan JS'ye verilmez. Sıra ekli görünüm aynı iş kuralını paylaşır veya sunucunun ürettiği metni kullanır.

Göreli zaman seçilmişse mevcut `ClockInterface` ile deterministik hesaplanır. “Dün” takvim gününe göre seçilen saat diliminde değerlendirilir; her zaman son 24 saat anlamına gelmez. Gelecek tarih, DST ve eşik aşımında mutlak tarihe dönüş test edilir. Tam tarih dokunma ve klavyeyle de erişilebilir olur; yalnız hover tooltip'ine bırakılmaz. Tek ortak zamanlayıcı, görünür öğeler ve HTMX cleanup kullanılır.

Bildirim, e-posta ve digest işleri locale/tenant bağlamını alıcıdan alır; worker'ın önceki istekte kalan global dilini kullanmaz. Üretilmiş gönderinin geçmişteki görünümü geriye dönük yeniden yazılmaz. API timestamp alanları ve feed/sitemap/JSON-LD makine tarihleri mevcut standart sözleşmelerinde kalır. İnsan odaklı export yerelleştirilebilir; teknik export açık UTC/ISO biçimini korur.

## 7. Veri modeli, yetki ve atomik kayıt

Mevcut global `SettingsRepositoryInterface` sessizce tenant varmış gibi kullanılmayacak. Önerilen çözüm Operations modülünde ayrı `LocalizationPolicyRepositoryInterface`; yeni `localization_policies` tablosunda tenant başına tek etkin politika, şema sürümü ve optimistic revision. Politika değişiklik geçmişi ile rota alias geçmişi ayrı kayıtlar olarak saklanır. Mevcut tenant ayar altyapısında aynı garantiler bulunursa uygulama aşaması 0'da belgelenerek tekrar tablo açılmadan kullanılabilir.

Önerilen alanlar/sözleşme:

| Alan | Değer/amaç |
| --- | --- |
| `tenant_id`, `revision`, `schema_version` | Kapsam, eşzamanlı kayıt ve şema uyumu |
| `url.behavior_version`, `date.behavior_version` | Her alan için bağımsız `legacy` veya `managed` geçişi |
| `url.mode`, `url.fixed_locale`, `url.prefix_mode` | `follow_interface\|fixed`, dil, `all\|except_default\|none` |
| `url.default_locale`, `url.catalog_revision` | Öneksiz varsayılan ve onaylanmış rota kataloğu |
| `date.mode`, `date.fixed_locale`, `date.locale_map` | `interface\|fixed_locale\|numeric`, bölgesel eşlemeler |
| `date.style`, `date.numeric_pattern`, `date.english_ordinal` | Onaylı görünüm enum'ları |
| `date.hour_cycle`, `date.show_seconds`, `date.timezone` | Saat profili |
| `date.relative_window`, `admin.inherit`, `admin.date_profile` | Göreli gösterim ve admin override |
| `updated_by`, `updated_at` | Aktör ve zaman; audit olayıyla ilişki |

Alias kaydı tenant + HTTP yöntemi + eski path şablonu + rota adı + parametre sözleşmesi + eski dil bağlamını taşır. Keyfi dış hedef URL saklamak yerine kanonik rota kimliği saklanır. Geçmiş profile dönüş de yeni revizyon üretir.

Kaydetme transaction'ı politika, alias değişiklikleri ve audit/outbox kaydını birlikte yazar. Yeni rota kümesi önceden derlenip doğrulanır; başarısız derlemede eski revizyon etkin kalır. Cache invalidation hatası için sürümlü anahtarlar ve yeniden deneme vardır; kalıcı kayıt ile çalışan router farklı sürümlerde kalamaz.

Yetkiler mevcut RBAC ve SuperAdmin kuralıyla uyumlu tasarlanır. İlk teslim mevcut yetkiyi genişletmez; seçilmiş tenantın dışında yazma sunucuda reddedilir. Tenant yöneticisine delegasyon istenirse ayrı izin tanımlanır. Önizleme, kayıt ve geri alma auth/izin/CSRF sözleşmesine uyar. GET isteği kayıt veya cache temizliği yapmaz.

Değiştirilen alanlar allowlist ile alınır; devre dışı inputların eksik gelmesi diğer ayarları sıfırlamaz. Dil kapatma, varsayılan dili değiştirme veya `routes.*` düzenleme aynı policy validation akışına bağlanır. Sabit URL dili kullanılan bir katalog doğrulama olmadan kaldırılamaz.

Yeni migration numarası uygulama başlangıcında güncel envanterden seçilir; yayımlanmış migration değiştirilmez. MariaDB/SQLite, fresh/upgrade ve kontrollü rollback senaryoları hazırlanır. Mevcut tarih/konu kayıtları ve Page Builder düzenleri değiştirilmez.

## 8. Dosya ve sorumluluk haritası

| Alan | Mevcut giriş noktaları | Planlanan iş |
| --- | --- | --- |
| Rota politikası | `app/Core/Routing/{RouteCatalog,RouteDefinition,LocalizedPathResolver,RouteRegistrar}.php` | Metadata, politika bağlamı, ortak ileri/ters URL çözümü |
| Bootstrap ve dil | `bootstrap/app.php`, `app/Http/Middlewares/LocaleMiddleware.php`, `app/I18n/LanguageManager.php`, `config/localization.php` | Tenant önce çözümü, dil önceliği ve statik durum izolasyonu |
| Dil seçici | `app/helpers.php`, `themes/default/partials/language-switcher.php` | Aynı rota ve query/fragment koruması |
| Admin | `AdminSettingsController`, `SettingService`, `SettingsSchemaManager`, `admin/settings/index` görünümü | Bölüm bağlantısı, profil formu, önizleme ve kayıt |
| Dil yönetimi | `AdminLanguageController`, `LanguageAdminService`, çeviri override akışı | Dil kaldırma/rota çevirisi değişiminde tutarlılık denetimi |
| Yeni uygulama servisleri | Operations altında önerilen `LocalizationPolicyQueryService`, `LocalizationPolicyCommandService` | DTO, doğrulama, revizyon, transaction ve audit |
| Yeni persistence | Operations repository portu ve infrastructure adapter | Tenant politika, revizyon ve alias kayıtları |
| Tarih servisi | Önerilen `DateTimeFormatterInterface`, ICU adapter; `app/helpers.php` | Merkezi sunum ve uyumluluk helper'ı |
| Forum tüketicileri | `ThreadHeaderComponent`, `ThreadListComponent`, `CategoryListComponent`, `partials/postbit.php`, arama/profil/DM/bildirim şablonları | Format rolleri ve semantik time etiketleri |
| Admin tüketicileri | Dashboard, üyeler, konular, audit/liste bileşenleri, `admin-table-export.js` | İnsan/makine tarihi ayrımı |
| SEO ve asenkron | `SeoManager`, `SitemapGenerator`, `OpenGraphBuilder`, `StructuredDataBuilder`, feed ve bildirim işleri | Aynı kanonik resolver, açık locale/tenant ve değişmeyen makine zamanı |
| Çeviri | `app/Modules/Operations/Resources/lang/{tr,en,de}/admin.php`, ilgili tema katalogları | Önce label, yardım, hata, onay ve aria anahtarları |

Yeni sınıf/dosya isimleri öneridir. Application katmanı somut SQL/ICU/router adapter'larını doğrudan oluşturmaz; composition root arayüz bağlarını kurar. Şablon başına veya tarih/link başına ayar sorgusu eklenmez; istek başına politika snapshot'ı paylaşılır.

## 9. Uygulama aşamaları

| Aşama | İş | Somut çıktı ve tamamlanma koşulu |
| --- | --- | --- |
| 0 | Envanter ve başlangıç kaydı | Çalışma ağacı delta'sı; gerçek rota/alias/eklenti listesi; timestamp kaynakları; mevcut URL ve tarih örnekleri |
| 1 | Politika ve ayar ekranı prototipi | Bağlantı/tarih kontrolleri, üç dil örnekleri, bağımlı alanlar; örnek veriler açıkça etiketli |
| 2 | Veri, doğrulama ve yetki | Tenant repository, yeni migration gerekiyorsa manifest, DTO/enum, revision, audit ve salt okunur önizleme |
| 3 | Merkezi tarih servisi | ICU adapter, ordinal/göreli davranış, timezone; helper uyumu ve tüketici dönüşümü |
| 4 | URL resolver ve dil bağlamı | Üretim/eşleştirme birliği; bootstrap izolasyonu; prefix/sabit dil; çakışma kontrolü |
| 5 | Geçiş ve SEO | Alias, güvenli yöntem ayrımı, imzalı linkler, dil seçici, canonical/hreflang/sitemap ve cache revizyonu |
| 6 | Admin tam entegrasyonu | Önizleme→doğrulama→kayıt→yenileme; eşzamanlı kayıt hatası ve önceki profile dönüş |
| 7 | Doğrulama ve teslim | İki tenant matrisi, üç dil ekranları, test/build raporu, önce/sonra URL listesi, geri alma provası |

Tarih servisi ile URL servisi ortak politika/veri sözleşmesinden sonra bağımsız iş paketleridir. Yeni URL politikası aşama 5 tamamlanmadan etkinleştirilmez. Kodun dağıtımı ile yönetici ayarının uygulanması ayrı olaylardır.

## 10. Test ve kabul matrisi

### 10.1. URL ve dil

- İki tenant; TR/EN/DE; arayüzü izleyen/sabit üç dil; üç önek politikası; farklı varsayılan dil. Aynı process içinde A→B→A ve farklı worker cache senaryosu.
- Her aktif yerelleştirilebilir isimli rota için `üret → eşleştir → aynı rota/parametre` özelliği; API/admin/özel teknik yolların değişmemesi.
- Genel ve konu araması, sayfalama/filtre, slug/ID, Türkçe karakter, encoded slash, alt dizin kurulumu, trailing slash, root, statik/dinamik rota çakışmaları.
- Eski GET/HEAD tek yönlendirme; eski formdan tek mutasyon; CSRF ve auth korunması; açık yönlendirme ve döngü olmaması.
- Cookie ile çelişen önek, query ile açık dil değişimi, bilinmeyen/devre dışı dil, eksik çeviri ve eklenti açma/kapatma.
- Canonical ve karşılıklı hreflang, sitemap, paylaşım, feed, güvenli giriş dönüşü ve süresi dolmamış imzalı linkler.
- Dil seçimi sonrası aynı konu/sayfa/arama ve mümkün olduğunda post ankoru; HTMX ve JS kapalı gezinme.

### 10.2. Tarih ve saat

- Aynı zaman anında TR, en-GB, en-US, DE; tarih/saat rolleri, sayısal mod, 12/24 saat, saniye ve admin override.
- 1/2/3/4/11/12/13/21/22/23/31 ordinal; ay/yıl sınırı, 29 Şubat, 1970 öncesi, boş ve bozuk tarih.
- UTC ile İstanbul arasında gün değişimi; Europe/Berlin yaz saati başlangıcı/bitişi; date-only alanın değişmemesi.
- Sabit clock ile göreli eşik, gelecekteki zaman, dün/bugün; tam tarih erişilebilirliği.
- PHP ilk render ve JS/HTMX sonrası aynı politika; API/makine çıktıları ve ham DB kayıtları aynı kalır.
- Aynı kullanıcının farklı dilleri/saat profilleriyle cache karışmaması; worker görevleri arasında locale sızıntısı olmaması.

### 10.3. Yönetim ve kalite

- Yetkisiz önizleme/kayıt/geri alma, başka tenant hedefleme, geçersiz enum/locale/timezone, stale revision (409), başarısız transaction ve önizleme-kayıt arasında katalog değişimi.
- 390/1440 px admin formu; klavye odağı, label/aria, koşullu alanlar, uzun Almanca metin, hata sonrası seçim koruması; SweetAlert2/dataset ve strict CSP.
- Politika link/tarih başına sorgulanmaz. Soğuk/sıcak cache ölçümünde 20 ve 100 tarih/link eklenmesi ayar sorgularını doğrusal artırmaz. Rota kümesi her linkte yeniden derlenmez.

Mevcut test girişleri: `LanguageManagerTest`, `LocaleMiddlewareTest`, `TranslatorPluralAndLocaleTest`, `ExhaustiveRouteMatrixContractTest`, `FeatureSnapshotParityTest`, `RouteRegistryContractTest`, `HreflangParityTest`, `SeoSystemTest`, ayar ve çeviri testleri. Bunlar yeni davranışlara uyarlanır; planlanmış yeni policy/formatter/alias entegrasyon testleri gerçek servisleri kullanır. Beklenen HTML'yi teste kopyalayarak aynı kopyayı doğrulama yapılmaz.

İlgili testlerden sonra `npm run test:js`, `npm run build`, `vendor/bin/phpunit`, `composer phpstan` ve ayrılmış test veritabanında Playwright çalıştırılır. Tam PHP süiti Architecture'ı içeriyorsa tekrar çalıştırılmaz. Snapshot güncellemesi gerçek rota/URL sözleşmesi incelendikten sonra yapılır; yalnız testi yeşile çevirmek amacıyla kör güncellenmez. PHP 8.3 ve dağıtımın ICU sürümü doğrulanır.

## 11. Teslim, geçiş ve geri alma

1. Admin ekranının bağlantı ve tarih panelleri; TR/EN/DE canlı örnekleri; başarılı/hatalı kayıt ve revizyon çakışması ekranları.
2. Eski/yeni URL envanteri, korunmuş alias'lar, rota çakışma raporu ve SEO örnekleri.
3. Tarih alanlarının tüketici matrisi; eski/yeni çıktı; kaynak zaman dilimi doğrulaması ve değişmeyen DB değerleri.
4. Test komutları, güncel sonuçlar, koşulamayan kontroller, sorgu/cache ölçümleri ve migration provası.
5. CHANGELOG, proje hafızası, ilgili indeks/manifest ve uygulama commit'lerine ait geri alma notları.

Geri alma, önceki profilin yeni revizyon olarak etkinleştirilmesidir. Önceki ve son yayınlanan adreslerin alias geçmişi korunur; router/cache aynı revizyonla yenilenir. Kalıcı yönlendirme uygulanmış adreslerde Bölüm 17'deki döngüsüz geri alma istisnası esas alınır. Kod rollback'i gerekiyorsa yeni ayar şemasını okuyabilen uyumluluk sürümü kullanılır. Tabloyu drop etmek ilk geri alma yöntemi değildir. Sunum değişikliği hiçbir kullanıcı tarihi, mesajı veya içeriğini geri yazmaz.

Tarayıcıların önceden cache'lediği kalıcı yönlendirmeler sunucudan silinemez. Bu nedenle ilk geçiş staging'de doğrulanır; canlıda geri dönüş, yeni adreslerin de çalışmasını sağlayan alias sözleşmesiyle yapılır.

## 12. Ayar kombinasyonları ve kesin varsayılanlar

### 12.1. URL kombinasyonlarının tam davranışı

`follow_interface|fixed` seçimi ile `all|except_default|none` önek seçiminin altı kombinasyonu desteklenir. Sabit modda her geçerli rota dili bu altı kombinasyonun ilgili üçüne uygulanabilir. Sabit dil değiştirmek prefix'in arayüz dilini değiştirmez. Örneğin Almanca kullanıcı için sabit İngilizce adres `/de/thread/42` olabilir.

- `all`: varsayılan dahil her arayüz dili öneklidir. `/` yalnız tanımlı varsayılan dilin ana sayfasına yönlenir; rastgele session diline kalıcı yönlenmez.
- `except_default`: varsayılan dil öneksizdir; diğer diller öneklidir. Varsayılan dil için yazılmış gereksiz önek aynı sayfanın öneksiz kanonik hedefine gider.
- `none`: hiçbir dilde önek yoktur; varsayılan dışı dil `lang` ile açıkça taşınır. `?locale=` ve büyük/küçük harf varyantları normalize edilir. Query'nin diğer geçerli alanları korunur.
- Aynı rota çevirisi birden fazla dilde aynıysa rota kimliği değişmez. Farklı iki rota aynı yöntem/yola çözülüyorsa profil geçersizdir. Parametre dili, kimlik veya yetki belirlemek için kullanılmaz.
- URL'deki `tr`, `en`, `de` arayüz dili kodlarıdır. Tarih bölgesi `en-GB` seçildi diye URL otomatik `/en-GB/` olmaz.

Yeni kurulum varsayılanları: `url.mode=follow_interface`, `url.prefix_mode=all`, URL varsayılanı kurulumun seçilmiş arayüz dili; kullanılmayan sabit URL seçimi `en`. Tarihte `date.mode=interface`, `date.style=long`, `hour_cycle=locale`, saniye/ordinal/göreli kapalı; admin devralır. Saat dilimi doğrulanmış kurulum değeri, değer yoksa UTC olur; Türkçe kurulum olduğu için otomatik İstanbul saati varsayılmaz. Yöneticinin seçebileceği İstanbul profili önizlemede bulunur.

### 12.2. Birbiriyle bağımlı tarih alanları

| Seçim | Etkin kontroller | Etkisiz kontrollerin davranışı |
| --- | --- | --- |
| Arayüz diline göre | Bölgesel eşleme, uzunluk, saat biçimi, uygun ordinal | Sabit tarih dili kayıtlı kalır ama uygulanmaz |
| Sabit tarih dili | Sabit bölgesel locale, uzunluk, saat biçimi, uygun ordinal | Arayüz eşlemesi uygulanmaz |
| Sayısal | Sayısal desen, 12/24 saat, saniye, saat dilimi | Metinli uzunluk, locale ay adları, ordinal ve göreli zaman uygulanmaz |
| Admin devralır | Forumdan hesaplanan salt okunur önizleme | Ayrı admin profili silinmez; yeniden seçilene kadar kullanılmaz |
| İngilizce ordinal açık | İngilizce uzun/tam metinli tarihler | TR/DE ve kısa/orta stillerde normal yerel biçim; önizlemede açıkça belirtilir |

Sayısal modda `hour_cycle=locale` seçilmişse çıktı bağımsızlığını korumak için efektif değer 24 saattir; ekran bu sonucu gösterir. Sayısal modda göreli tarih üretilmez; “3 saat önce” zaten dile bağlı bir sunumdur. Metinli modda göreli zamanın cümle dili efektif tarih locale'idir. Yönetici isterse arayüzü Türkçe, sabit tarihi İngilizce seçebilir; önizleme bunun etkisini gösterir.

`date_only` değerler her modda yalnız takvim günü olarak kalır. 12 saat biçiminde öğleden önce/sonra bilgisi zorunludur; saat `02:35` gibi belirsiz bırakılmaz. Locale'in doğal rakam/takvim sistemi ile ISO sayısal profil karıştırılmaz; ilk teslim Gregoryen takvim ve TR/EN/DE ile sınırlıdır.

### 12.3. Dil yönetimiyle ilişki

Kurulu dillerin kaynağı `LanguageManager` ve localization yapılandırmasıdır; bu özellik ikinci bağımsız “etkin dil listesi” oluşturmaz. URL varsayılan dili bir sunum politikasıdır; çeviri anahtarı bulunamadığında kullanılan `fallback` dili ayrı kalır. Varsayılan dil ile sabit rota dili farklı olabilir.

Yeni dil kurulumu, etkin dilin kapatılması, varsayılanın değiştirilmesi ve rota çeviri override'ı politika revizyonunu etkileyen işlemlerdir. Etkin bir dilin devre dışı bırakılması gerekiyorsa yönetici önizlemede yerine geçecek dili seçer. Kullanıcıların kayıtlı dil tercihleri zorla silinmez; geçersiz tercih efektif varsayılana düşer ve yeniden seçim yapılabilir. Tarih bölgesi bulunmayan yeni dil için doğrulanmış locale eşlemesi istenir.

## 13. Yönetim ekranının tam işlem ve hata sözleşmesi

### 13.1. Ekran yerleşimi

Üstte sayfa başlığı, seçili topluluk, etkin revizyon ve son güncelleyen kişi/tarih bulunur. Bağlantılar ve Tarih/saat bölümleri tek formun parçalarıdır; ortak taslak üzerinden önizlenir. Sağda veya mobilde altta örnekler ve değişiklik özeti vardır. Alt eylemler “Değişiklikleri önizle”, “Kaydet ve uygula”, “Değişiklikleri sıfırla” ve geçmiş panelinde “Bu sürüme dön” şeklindedir.

Bir ayar değişmediğinde kaydet devre dışıdır. Taslak, aynı anda başka tenantı düzenlemeye geçildiğinde yanlış tenant formuna taşınmaz. Kaydetme sırasında tekrar gönderim engellenir. Önizleme sonucunun eski bir isteğe ait olması durumunda yeni seçimi ezmesine izin verilmez. Başarılı önizleme tek başına kayıt garantisi sayılmaz.

Alan doğrulaması `aria-invalid` ve `aria-describedby` ile erişilebilir açıklamaya bağlanır; hata özeti/başarı/onay mevcut SweetAlert2/dataset sistemini kullanır. Bilgi metni ile işlem bildirimi ayrılır; her seçimde toast üretilmez. Native `alert`/`confirm`, inline event veya stil eklenmez. Form JS kapalıyken sunucu üzerinden önizleme ve kayıt akışını sürdürebilir; URL değişikliği onayı bu durumda yetkili sunucu onay adımıyla karşılanır.

### 13.2. İsimli admin işlemleri

Aşağıdaki adlar öneridir; gerçek admin prefix'i rota yardımcılarından üretilir, şablona `/admin` sabitlenmez.

| İşlem | Önerilen rota adı / yöntem | Girdi ve sonuç |
| --- | --- | --- |
| Ekranı aç | `admin.localization.index`, GET | Yetkili tenantın etkin profili, revizyonu ve seçenekleri |
| Önizle | `admin.localization.preview`, POST | Taslak ayarlar + temel revizyon; kayıt yapmadan normalize profil, örnekler ve hatalar |
| Kaydet | `admin.localization.update`, POST | Onaylanmış taslak + beklenen revizyon + işlem kimliği; tekrar doğrulama ve atomik kayıt |
| Geçmiş | `admin.localization.history`, GET | Yetkiyle sınırlı, sayfalı revizyon/fark listesi |
| Önceki sürümü önizle | Aynı preview servisi | Geçmiş profil güncel rota kataloğuyla yeniden doğrulanır |
| Geri al | `admin.localization.restore`, POST | Hedef geçmiş revizyon + mevcut beklenen revizyon; yeni kayıt üretir |

Tenant, yetkili request bağlamından gelir; formdaki tenant alanı yetki kaynağı değildir. Önizleme örnek URL'leri tıklanabilir metin olarak üretir; keyfi URL'ye sunucudan HTTP isteği yapmaz. İstek payload'ı şema sürümü taşır; bilinmeyen alanlar kontrollü hata verir. Birbiriyle çelişen `lang` ve `locale` gibi yinelenen query girdileri rastgele öncelikle yorumlanmaz, açık normalizasyon/ret kuralıyla ele alınır.

| Durum | Sonuç ve kullanıcı davranışı |
| --- | --- |
| Geçersiz dil/saat dilimi/desen/eksik çeviri | 422; alan/rota bazında çevrilmiş hata; taslak korunur |
| Çakışan rota veya alias | 422; çakışan rota adları ve yolları; canlı profil değişmez |
| Yetki yok / başka tenant | 403; hedef profil ve geçmiş verisi ifşa edilmez |
| Oturum süresi doldu | Mevcut admin giriş akışı veya JSON istemcisinde 401; otomatik kayıt tekrarı yapılmaz |
| Beklenen revizyon veya katalog değişmiş | 409; etkin sürümle fark ve yeniden önizleme |
| Aynı işlem kimliğiyle aynı kayıt tekrarı | Önceki başarılı sonuç; ikinci revizyon/audit üretilmez |
| Aynı işlem kimliğiyle farklı payload | 409; belirsiz değişiklik uygulanmaz |
| DB/rota derleme altyapı hatası | 5xx; eski profil çalışır, teknik ayrıntı request ID ile loglanır |

DB commit gerçekleşmişken tarayıcı bağlantısı koparsa ekran etkin revizyonu/işlem sonucunu sorgulayarak uzlaşır. Kullanıcıya kör tekrar yaptırılmaz. Tam HTML akışında başarı sonrası 303 ile ayar ekranına dönülür; JSON akışında durum ve yeni revision döner. Kayıtlı profil metinleri, hata kodu karşılıkları ve audit açıklamaları TR/EN/DE kataloglarında bulunur.

## 14. Rota, tema ve eklenti entegrasyonunun tamamlanması

Rota metadata'sı en az `localized_public`, `stable_admin`, `stable_machine`, `signed_browser` ayrımını ifade eder. Başlangıç envanteri her rotaya bir sınıflandırma atar; karar yalnız isim prefix'ine veya `/api` string'ine bırakılmaz. Yeni eklenti rotası metadata belirtmiyorsa eski kararlı yolu korunur ve yönetici raporunda inceleme gerektiren öğe olarak görünür; sessizce yeni yerelleştirme davranışı verilmez.

Her rota için ad, yöntem, parametre kısıtları, eklenti sahibi, auth/permission, kanonik yollar ve alias'lar aynı derlenmiş girdide tutulur. Alias eşleştirme özgün rota kimliğini kaybetmez; middleware'ler eski URL'de de aynı izinleri uygular. Route name değişikliği bu teslimin bir parçası değildir.

Tema/JS envanteri özellikle elle yazılmış `/threads/`, `/search`, `/user/` ve pathname regex'lerini arar. API yollarının kararlılığı korunur; yalnız genel web hedefleri route helper'dan dataset'e aktarılır. Taslak anahtarı, alıntı hedefi ve konu ID'si URL sözcüğünden regex ile çıkarılmaz; sunucunun doğrulanmış veri alanlarından okunur. Böylece `/tr/konu/42` geçişi editör davranışını bozmaz.

Page Builder varsayılan ve kayıtlı düzenlerinde iç linkler rota referansı taşıyorsa yeniden resolver'dan üretilir. İçeriğe elle yazılmış eski URL'ler topluca metin değişimiyle yeniden yazılmaz; alias sayesinde çalışır. Sayfa cache anahtarları yeni revizyonu kapsar. Plugin açma/kapatma ve çeviri değişikliği sonrası router rebuild/preview aynı çakışma kurallarından geçer.

URL'de kimlik doğrulama token'ı, imzalı query veya harici callback olan sayfalarda genel dil değiştirici tüm parametreleri kopyalamaz. Gerekirse güvenli giriş/hesap ekranına dönüş sunar. Tarih gösterimi HTTP `Date`, cookie `Expires`, JWT `exp`, cache TTL, rate-limit zamanları ve queue gecikmelerini değiştirmez.

## 15. İlk geçiş, dağıtık çalışma ve ortam sözleşmesi

### 15.1. Uyumluluk profilinin somut davranışı

İlk sürümde ayrı `url.behavior_version=legacy|managed` ve `date.behavior_version=legacy|managed` alanları bulunur. Bunlar yeni kurulum/upgrade sırasında sistem tarafından seçilir; sıradan kullanıcı ayarı olarak gösterilmez. Eski davranışın `follow_interface+none` ile birebir aynı olduğu varsayılmaz: legacy mod eski cookie/query dil seçimini ve mevcut URL üretimini korur.

Yalnız tarih ayarı değiştirilirse tarih managed moda geçer; URL legacy kalır. Yalnız URL ayarı değiştirilirse tarih legacy kalır. Böylece ilgisiz bir ayarın kaydedilmesi eski adresleri veya tarihleri istemeden dönüştürmez. Admin önizlemesi etkin her alanın uyumluluk durumunu anlaşılır biçimde gösterir.

Migration geçmiş kayıtların tarihini veya URL'sini güncellemez; eski tenantlar için uyumluluk metadata'sı ve başlangıç snapshot'ı oluşturur. Yeni kurulum seçilmiş varsayılanlarla managed başlar. Politikası bulunmayan mevcut tenant için GET sırasında DB kaydı yaratılmaz; salt okunur legacy fallback kullanılır. Tenancy kapalı kurulumda mevcut doğrulanmış varsayılan tenant bağlamı kullanılır; kullanıcı kontrollü veya rastgele `0` tenant üretilmez.

### 15.2. Revizyon etkinleştirme sırası

1. Yeni profil, katalog ve alias kümesi için revizyonu değişmeyen aday hazırlanır.
2. Söz dizimi/çakışma doğrulanır; router derlemesi tamamlanır. Başarısız aday etkin pointer'ı değiştirmez.
3. Tenantın mevcut revision değeri transaction içinde karşılaştırılır; politika/geçmiş/alias/audit birlikte kaydedilir ve yeni etkin revision atomik seçilir.
4. Her yeni istek etkin revision'ı güvenilir kaynaktan alır ve istek boyunca aynı snapshot'ı kullanır. Eski başlayan istek eski snapshot'la bitebilir; ürettiği eski adresler alias'larla çalışır.
5. Worker'da seçilen revision yoksa yalnız o revision derlenir/yüklenir; başka tenantın veya rastgele son cache'in router'ı kullanılmaz. Yüklenemeyen yeni revision için uygun hizmet hatası ve izlenebilir log oluşur.
6. Sitemap gibi türev işler outbox üzerinden revision ile yürür; eski revision işi yeni çıktının üstüne yazamaz. Tamamlanmamış türev işler admin durumunda gösterilir.

Tüm worker'ların aynı anda yeniden başlatılmasına dayanılmaz. Etkin revision seçimi tek güvenilir kaynağa dayanır; süresi dolana kadar eski pointer kullanan kontrolsüz cache olmaz. Cache anahtarları temizleme başarısına değil sürüme göre ayrılır. Alias ve eski router artifact saklama politikası devam eden istekler ve önceki dağıtımın geri dönüş süresini dikkate alır.

### 15.3. Saat altyapısı ve fallback

Desteklenen üretim ortamında `ext-intl` gereksinimi Composer/platform doğrulamasına ve health kontrolüne eklenir. ICU ve timezone database sürümleri test raporunda kaydedilir. Eksik Intl ile yerel tarih özelliği başarılıymış gibi etkinleştirilmez; mevcut legacy görüntü korunur ve admin teşhisi sunulur. Managed profilde beklenmedik formatter hatası nötr çevrilmiş değer ve izlenebilir log üretir; özel verinin veya hatalı tarihin ham çıktısı yayınlanmaz.

Formatter instance cache'i efektif locale, timezone, calendar, stil, saat döngüsü ve ordinal ayırımıyla tutulur; mutable instance başka istek için yerinde değiştirilmez. Zaman dilimi veya ICU güncellemesi sonrasında tarih snapshot farkı davranış incelemesiyle kabul edilir, kör güncelleme yapılmaz.

## 16. Somut iş listesi ve tamamlanma kanıtları

Bu liste Bölüm 9'daki aşamaları uygulanabilir işlere böler. Kutular uygulama kanıtı olmadan işaretlenmez.

- [ ] L01 — Rota/dil/tarih tüketici envanteri, çalışma ağacı yedeği, iki tenant fixture'ı ve mevcut davranış snapshot'ı.
- [ ] L02 — Yönetim ekranı örneği; altı URL kombinasyonu, tarih seçenekleri, mobil görünüm ve tüm i18n anahtarları.
- [ ] L03 — Immutable politika DTO/enum'ları, repository portu, gerektiğinde yeni migration/metadata ve legacy upgrade profili.
- [ ] L04 — Preview/save/history/restore use-case'leri; auth/CSRF, revision, idempotency, transaction ve audit.
- [ ] L05 — ICU formatter, date-only/zaman anı ayrımı, ordinal, göreli görünüm, JS uyumu ve helper adapter'ı.
- [ ] L06 — Tema/admin/eklenti tarih tüketicilerinin merkezi servise geçişi; API/log/DB zamanlarının korunması.
- [ ] L07 — Rota metadata'sı, tenant-before-routing, kanonik üretim/eşleştirme, prefix ve dil önceliği.
- [ ] L08 — Alias geçmişi, form ve imzalı link uyumu, çakışma doğrulaması, dil seçicisinde query/fragment.
- [ ] L09 — Pathname regex ve sabit web linklerinin temizliği; editör/taslak/HTMX/Page Builder regresyonları.
- [ ] L10 — Canonical/hreflang/sitemap/feed/share, revision cache ve worker geçiş testleri.
- [ ] L11 — Formun gerçek servislerle entegrasyonu; hata/başarı/409/ağ kesintisi/geri alma akışları.
- [ ] L12 — Tam doğrulama komutları, önce/sonra kanıtları, dokümantasyon, migration ve rollback provası.

Asgari kabul örnekleri:

| Senaryo | Beklenen kanıt |
| --- | --- |
| EN sabit URL, TR arayüz, yerel uzun tarih | İngilizce yol + Türkçe sistem metni + `21 Eylül 2026` aynı ekranda |
| UI dilini izleyen yol, DE arayüz, sayısal tarih | Almanca yol + `2026-09-21`; güncel URL tekrar açıldığında aynı dil |
| Yalnız tarih ayarı kaydı | Önceki tüm URL üretimi/eşleştirmesi aynen korunur |
| Yalnız URL ayarı kaydı | Ham tarih kayıtları ve legacy tarih görünümü değişmez |
| A ve B tenantlarında farklı profil | Aynı worker ve aynı kullanıcıyla A→B→A doğru sonuç; ayar/cache sızıntısı yok |
| Ayar değişirken eski form gönderimi | Bir kayıt oluşur; CSRF/auth korunur; sonuç yeni kanonik sayfaya döner |
| Kayıt sonrası ağ kesintisi | İkinci audit/revision oluşmadan kayıt sonucu yeniden okunur |
| Eski konu linkinde query ve post hedefi | Doğru sayfa/arama bağlamı; tarayıcı testinde doğru mesaj |
| 100 link ve 100 tarih renderı | Politika okuması istek başına sabit kalır; ayar sorgusu N+1 olmaz |
| Geçmiş profile dönüş | Güncel çakışma kontrolü ve yönlendirme döngüsü olmadan içerik erişimi |

Test fixture tarihleri, locale ve timezone açık sabitlerle belirlenir. Performans süre hedefi mevcut ortamda başlangıç ölçümü alınarak raporlanır; yalnız plan üzerinden ms veya yüzde kazanım vaat edilmez. Kabul kanıtı dosyaları önerilen `tests/artifacts/localization-policy/` altında tutulur; secret/session token ve gerçek kullanıcı içeriği ekran/loglara alınmaz.

## 17. Geri alma ve kalıcı yönlendirme sınırının tamamlanması

301 cache'i nedeniyle eski A adresi tarayıcıda B'ye yönlenmişken geri almada B→A yönlendirmesi eklemek döngü oluşturabilir. Bu nedenle geri alma, yayınlanmış yönlendirmelerin tersini körlemesine üretmez.

Geri alma önizlemesi yönlendirme geçmişini inceler. A→B kalıcı geçişi yayımlanmışsa B adresi gerektiğinde doğrudan 200 içerik sunan uyumluluk yolu olarak korunur; yeni profile göre canonical A gösterilebilir. B'den A'ya zorunlu yönlendirme eklenmez. Bu, normal geçişteki “eski GET adresini 301 yap” kuralının belgelenmiş istisnasıdır. Kanonik metadata ile HTTP yönlendirmesinin farklı görevleri olduğu testlerde korunur.

İlk etkinleştirmeden önce staging'de aynı URL envanteri doğrulanır. Canlıdaki ilk profil değişiminin kabulü tamamlanmadan eski alias'lar veya router artifact'ları temizlenmez. Genel sistem yedeği almak tek başına rollback kanıtı değildir; cache'lenmiş yönlendirmeyi taklit eden tarayıcı ve eski form/imzalı link senaryoları ayrıca çalıştırılır.

Geri alma eski kod sürümüne dönmeyi gerektiriyorsa önce uyumlu politika revision'ı seçilir; yeni tabloyu tanımayan sürüm için read fallback doğrulanır. Veri migration'ı down işlemi kullanıcı içeriğini silmez; geçmiş/alias tablosu silinecekse dışa aktarım ve etkisi ayrıca raporlanır. İlk tercih yalnız profil rollback'idir.

## 18. Bu planlama tesliminin doğrulaması

Bu belge mevcut kaynaklar ve ilk sürümde incelenen resmî PHP/Google belgeleri temel alınarak hazırlanmıştır. Sürüm 2'de plan içi tutarlılık incelenmiş; öneksiz URL kombinasyonları, bağımlı tarih seçenekleri, yönetim endpoint/hata sözleşmeleri, legacy geçişi, dağıtık revision davranışı, uygulama kontrol listesi ve geri alma sınırları tamamlanmıştır.

Uygulama kodu, aktif ayarlar, veritabanı, dil katalogları ve yayımlanmış Page Builder düzenleri bu görevde değiştirilmemiştir. Yeni test/build çalıştırılmamıştır; önceki oturumun test sonuçları bu özellik için kanıt değildir. Dokümanın bölüm sırası, tablo biçimi, gerekli kararları içermesi, whitespace ve dokümantasyon hash kayıtları kontrol edilir. Açık uygulama kutuları planın eksik olduğunu değil, uygulamanın henüz başlamadığını gösterir.
