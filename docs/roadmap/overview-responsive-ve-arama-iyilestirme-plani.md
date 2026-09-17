# Overview responsive sekmeleri ve arama iyileştirme planı

Tarih: 2026-09-12. Sürüm: 1. Durum: Plan hazır; bu görevde uygulama başlamadı.

## 1. Kullanıcının istediği sonuç

**Overview:** Dar alanda aynı anda 2–3 okunabilir sekme görünsün; kalan sekmelere sağ/sol oklarla ulaşılsın. Yazılar ve ikonlar birbirinin üzerine binmesin. Dokunma, klavye, açık/kapalı panel ve Page Builder içindeki farklı genişlikler aynı davranışı korusun.

**Arama:** Forumun mevcut tasarım diliyle bütünleşmiş, mobilde rahat kullanılan bir sayfa; çalışan kapsam/filtre/sıralama/sayfalama; doğru konuya veya eşleşen mesaja götüren sonuçlar. Boş arama, sonuç yok, erişilemeyen konu ve servis hatası farklı durumlar olarak sunulsun.

İki çalışma ayrı teslim edilebilir. Arama işi yalnız görsel düzenleme değildir; controller → uygulama servisi → sorgu portu → veri erişimi → sonuç görünümü ve arama giriş noktaları birlikte ele alınır. İlk teslimin sınırları ve sonraki işler Bölüm 9'dadır.

## 2. Ekran görüntüsü ve kaynakta doğrulanan sorunlar

| Alan | Gözlem / kaynak kanıtı | Yapılacak iş |
| --- | --- | --- |
| Overview mobil sekmeler | `overview.css` 767px altında `flex: 1 1 0` ve `min-width: 0` kullanıyor; etiketler `white-space: nowrap` | Bütün sekmeleri aynı satıra sıkıştıran kural yerine 2/3 yuvalı kayan alan |
| Overview gezinme | `public/tabs.php` içinde tablist var; görünür önceki/sonraki okları yok | Tablist'in iki yanına bağımsız gezinme düğmeleri |
| Seçili sekme | `overview.js` ARIA/panel durumunu değiştiriyor; sekmeyi yatay görünür alana taşımıyor | Tıklama ve klavye seçiminde yalnız sekme alanını kaydır |
| Overview yenileme | `shell.php` otomatik yenilemenin URL ve hedefini ilk aktif sekmeye göre kuruyor | Sonradan seçilen sekmeyle yenileme hedefinin tutarlılığı |
| Arama görünümü | `search/results.php` boşluk, hizalama, genişlik ve tipografide Tailwind utility sınıflarına dayanıyor; StyleLoader forumda Tailwind'i dışlıyor | Mevcut token'ları kullanan semantic arama CSS'si |
| Arama formu | Sayfa `.search-form` kullanıyor; ortak `setupSearchCards()` yalnız `.search-card__form` bağlıyor | Ortak davranış sözleşmesi ve tek submit/validation sahibi |
| Sayfalama | Controller `total_pages` gönderiyor; şablon `$totalPages` okuyor; ViewRenderer doğrudan extract ediyor | Tek view-model alan sözleşmesi ve controller→HTML entegrasyon testi |
| Query oluşturma | Şablon/port bazı adreslere elle `?q=` veya `?page=` ekliyor | Dil query'sini de koruyan ortak URL üretimi |
| Sonuç eylemi | Görünüm her kartta “Mesaja Git” kullanabiliyor | Konu bağlantısı ve gerçek mesaj eşleşmesi eylemini ayır |
| Kapsam hatası | Geçersiz konu ID'sinde servis forum aramasına düşüyor; hata görünümünde “forum genelinde arandı” metni başka durumda da kullanılabiliyor | Kapsamı sessiz değiştirmeyen açık sözleşme |
| Arama maliyeti | Genel aramada sonuç döngüsünde `fetchMatchingPost()` ve `calculatePostSequenceNumber()` var | Eşleşme ve konum verilerini toplu getir |
| Arama sırası | Forum SQL'i `created_at DESC`, konu içi arama `id ASC` kullanıyor | Açık ve deterministik sıralama seçenekleri |
| Giriş noktaları | Tam arama `DatabaseSearchQueryPort`, hızlı arama `SearchManager`/ayrı provider kullanıyor | Aynı sorgu, izin ve hedef sözleşmesini paylaş; engine ayarının etkisini doğrula |
| Tenant/görünürlük | SQL'de `tenant_id = :tenantId OR tenant_id IS NULL` ve sınırlı özel konu kontrolü görülüyor | Null tenant mirası ve kategori/konu izinlerini ortak görünürlük kuralıyla doğrula |

Yerel `localhost:8080` üzerinde salt okunur tarayıcı incelemesi:

| Kontrol | 390 px | 768 px |
| --- | --- | --- |
| `/search?q=PHP` yanıtı | 200 | 200 |
| Arama input genişliği | 206 px | 206 px |
| Arama başlık kartı padding | 0 px | 0 px |
| Görünen sonuç kartı | 20 | 20 |
| Arama sayfalama bağlantısı | 0 | 0 |
| Overview sekme sayısı | 6 | 6 |
| Overview tablist alanı / scroll genişliği | 328 / 333 px | 670 / 670 px |

Bu ölçümler görüntü sorununu destekler. Sadece 20 sonuç görmek tek başına daha fazla sayfa bulunduğunu kanıtlamaz; sayfalama alan uyuşmazlığı ayrıca kaynakta doğrulanmıştır. Bu inceleme yük testi, tüm cihaz matrisi veya yetki denetimi değildir. Ekran görüntüsündeki sayısal istatistikler test içeriği olarak değerlendirilir; tasarıma sabit veri yazılmaz.

## 3. Overview için kesin davranış

### 3.1. Yerleşim

Genişlik kararı tarayıcıdan çok **Overview bileşeninin kullanılabilir iç genişliğine** dayanır. Böylece masaüstündeki dar sidebar/Page Builder kolonunda da sekmeler okunabilir kalır.

| Bileşen iç genişliği | Davranış |
| --- | --- |
| 480 px altı | Aynı anda 2 sekme yuvası; iki yanda ok alanı |
| 480–767 px | Aynı anda 3 sekme yuvası; iki yanda ok alanı |
| 768 px ve üstü | Sekmeler okunabilir genişlikte sığıyorsa tümü; taşarsa 3 yuvalı ok gezinmesi |
| Sekme sayısı 1–3 ve tamamı sığıyor | Gereksiz oklar ve boş yuvalar gösterilmez |

Yuvalar eşit genişlikte, sekmeler shrink edilmeyecek şekilde kurulur. Oklar 44×44 px dokunma alanına sahip olur; metin alanının üstüne bindirilmez. Sekme yüksekliği en az 44 px, uzun çeviride iki satıra yetecek kadar olur. İkon küçülmez; ikon/metin aralığı korunur. Uzun kelimeler kontrollü kırılır; TR/EN/DE etiketleri okunabilsin diye yazı boyutu giderek küçültülmez. Özel uzun etiketlerde erişilebilir tam ad korunur.

Mobil temsili görünüm:

```text
Overview                    [Yeni konu] [⌃]
─────────────────────────────────────────
[‹]  [Yeni konular] [Aktif konular]    [›]
─────────────────────────────────────────
Konu satırları ve mevcut sayaçlar
```

Yatay alan `min-width: 0` ve bileşen içinde overflow ile sınırlandırılır. Sayfanın tamamında yatay taşma oluşmaz. Oklar etkinleştiğinde görsel scrollbar gizlenebilir; JS çalışmıyorsa doğal yatay kaydırma görünür ve kullanılabilir kalır.

### 3.2. Ok, dokunma ve seçim

- Oklar **sekme şeridini** bir sonraki/önceki gruba taşır; panel seçimini kendiliğinden değiştirmez. İki yuvada bir, üç yuvada iki sekme ilerletilerek önceki gruptan bir sekme bağlamı korunur. Son konum tam sekmeye hizalanır.
- Bir sekmeye tıklamak onu etkinleştirir ve ilgili paneli gösterir. İlk yükleme, klavye seçimi ve yeniden boyutlandırmada seçilen sekme gerektiğinde görünür alana alınır.
- Kullanıcının ok veya parmakla başka sekmeleri araştırması sırasında aktif panel aynı kalabilir; otomatik “aktif sekmeye geri zıplama” yapılmaz.
- İlk konumda önceki, son konumda sonraki ok `disabled` olur. Sınırdaki ok alanı korunarak satır sıçraması engellenir. Oklar döngü yapmaz; basılı tutma/otomatik oynatma yoktur.
- Dokunarak yatay kaydırma ve trackpad desteklenir. Dikey sayfa kaydırması engellenmez. Scroll sonrası ok durumu yeniden hesaplanır.
- Resize, yön değiştirme, font yüklenmesi, sekme sayısı değişmesi ve kapalı panelin açılması ölçümü yeniler. Görünmeyen panelin sıfır genişliği kalıcı hesap olarak saklanmaz.

### 3.3. Klavye, erişilebilirlik ve JS kapalı durum

Tablist etiketi, `role=tab`, `aria-selected`, `aria-controls`, `aria-labelledby` ve tek `tabindex=0` korunur. Sağ/sol tuşlar sekmeler arasında, Home/End ilk/son sekmeye geçer. İçerik ilk render'da hazır olduğu için mevcut otomatik aktivasyon sürer. Ok düğmeleri tablist'in dışında, yerelleştirilmiş “Önceki sekmeleri göster / Sonraki sekmeleri göster” adlarıyla bulunur. [WAI-ARIA sekme örüntüsü](https://www.w3.org/WAI/ARIA/apg/patterns/tabs/)

Yalnız şeridin yatay konumu değiştirilir; bütün sayfa seçilen sekmeye doğru dikey sıçramaz. `scrollIntoView()` kullanılırsa üst scroll alanlarını da etkileyebildiği dikkate alınır; bileşen içi kaydırma önceliklidir. Reduced-motion açıkken hareket anlık olur. [MDN scrollIntoView](https://developer.mozilla.org/en-US/docs/Web/API/Element/scrollIntoView)

JS kapalıyken sekme içerikleri başlıklarıyla normal akışta erişilebilir sunulur; gizli panellerde içerik hapsedilmez. JS başarılı başladığında tab/tabpanel modeli ve oklar etkinleşir. Bunun için sayfa yüklenirken içerik parlaması ve CSP'ye uygun başlangıç sınıfı ayrıca doğrulanır. Yeni inline script/style veya inline event eklenmez.

### 3.4. Overview yaşam döngüsü

`initOverview()` hem verilen kök öğeyi hem alt öğelerini kapsar; aynı öğe için ikinci listener/observer oluşturmaz. HTMX swap sonrasında mevcut aktif sekme hâlâ etkinse korunur, kaldırılmışsa ilk geçerli sekme seçilir. Collapse durumu mevcut tenant + instance anahtarıyla korunur.

Otomatik yenileme yalnız seçili panelin doğru sekme URL'sini hedefler; eski yanıt yeni seçimin panelini ezmez. Kapalı panelde/gizli sekmede gereksiz yenileme durdurulur; yeniden açılınca mevcut ayara uygun devam eder. Observer, istek ve timer'lar HTMX cleanup'ta bırakılır. Birden fazla bileşen örneği birbirinin oklarını/panellerini değiştiremez.

Bu teslim sekme içeriklerini ilk yüklemede sunmaya devam eder; yeni lazy veri motoru gerektirmez. `columns` düzeni, yönetici sekme sırası/etkinliği, sayaçlar ve kayıtlı Page Builder düzenleri korunur.

## 4. Arama sayfasının hedef tasarımı

### 4.1. Bilgi sırası ve responsive düzen

1. “Forumda ara” başlığı ve kısa yardım; sonuç geldiğinde sorguyu ve sonucu açıklayan özet.
2. Görünür label, büyüteç, tam genişlikli input, temizle ve Ara düğmesi.
3. Kapsam, kategori ve sıralama kontrolleri; etkin seçimlerin anlaşılır özeti.
4. Sonuç sayısı/aralık ve sonuç listesi ya da uygun boş/hata durumu.
5. Sayfalama; isteğe bağlı yardımcı içerik bundan sonra.

**320–479 px:** 16px sayfa kenarı; input tam satır, Ara düğmesi bir alt satırda tam genişlik; kartlar 16px iç boşluk; başlık yaklaşık 24px. **480–767 px:** yeterli alanda input ve Ara yan yana; filtreler taşmadan sarılır. **768px ve üzeri:** arama formu tek satır, kontroller düzenli satır; sonuç alanı okunabilir genişlikte, ortak site-container ile hizalı. Sabit 206px input kalmaz.

Tüm ölçüler mevcut tasarım token'larıyla ifade edilir. Arama formu için `search-page__*`, `search-form__*`, sonuç için `search-result__*` gibi sınıflar önerilir; ana tema stil paketinde tek sahiplik sağlanır. Dark/light tema desteklenir. Header, popüler kategoriler ve alt gezinmeyle çakışan ek sabit bar yapılmaz.

Mobil temsili görünüm:

```text
Forumda ara
Konu ve mesajlarda arama yapın

[⌕ Arama ifadesi                    ×]
[                Ara                 ]
[Tüm forum ▾] [Kategoriler ▾] [Sırala ▾]

“PHP” için 42 konu · 1–20 gösteriliyor
─────────────────────────────────────
Konu başlığı
Eşleşen içeriğin kısa ve vurgulu özeti…
Kategori · Yazar · Tarih
[Konuyu aç]       [Eşleşen mesaja git]
─────────────────────────────────────
[Önceki]       1 / 3         [Sonraki]
```

42 ve diğer rakamlar yalnız şema örneğidir. Ekran görüntüsündeki büyük Forum İstatistikleri kartı mobil arama akışının önünden çıkarılır; arama sayfasında varsayılan olarak gösterilmez. Bu sayfaya özgü tercih diğer sayfalardaki istatistik veya Page Builder kayıtlarını değiştirmez. Masaüstünde yardımcı alan kullanılırsa sonuçlardan sonra ve ikincil ağırlıkta bulunur. Footer normal akışta kalır; ekranı doldurmak için yapay büyük boşluk eklenmez.

### 4.2. Sonuç kartı

- Başlık tıklanabilir ve tam metne erişilebilir; uzun başlık/URL yatay taşma yaratmaz. Konu ve mesaj sonucu ayrımı açık olur.
- Genel forum aramasında bir konu tek karttır; toplam sayısı benzersiz görünür konu sayısıdır. Konu içi aramada her eşleşen mesaj ayrı karttır; toplam mesaj sayısıdır.
- Başlık bağlantısı konuyu açar. Mesaj eşleşmesi varsa ayrıca doğru sayfa + `#post-ID` hedefine giden eylem sunulur. Gerçek mesaj hedefi olmayan kart “Mesaja git” demez.
- Özet, eşleşme çevresinden seçilen 2–3 satır metindir. Markdown/BBCode/HTML görüntü artıkları uygun sunum katmanında temizlenir. Arama terimleri güvenli metin parçaları olarak `<mark>` ile vurgulanır; kullanıcı metni HTML olarak birleştirilmez.
- Kategori, yazar ve merkezi tarih biçimi ikincil satırdadır; `<time>` makine değeri ile görünen tarih ayrılır. Mobilde meta alanları sarılır; ikonlar erişilebilir metnin yerine geçmez.
- Sayaçlar yalnız gerçek ve yetkili sonuçlardan gelir. Yüklenirken eski sonuç adedi yeni sorguya aitmiş gibi gösterilmez.

## 5. Arama işlemlerinin kesin sözleşmesi

### 5.1. Girdi ve URL

İsimli `search.results` GET rotası ana giriş olarak korunur. Sunucunun normalize ettiği bir arama isteği DTO'su ve tek sonuç/view-model sözleşmesi kullanılır. Önerilen sonuç alanları `query`, `scope`, `thread_id`, `filters`, `sort`, `results`, `total`, `page`, `per_page`, `total_pages`, `state` ve çevrilebilir hata kodudur. Serbest array anahtarlarının controller/şablon arasında farklı adlara dönüşmesi önlenir.

| Girdi | Önerilen ilk teslim kuralı |
| --- | --- |
| `q` | Scalar UTF-8 metin; kenar boşlukları temizlenir, ardışık boşluklar birleştirilir; önerilen üst sınır 200 karakter, en fazla 8 arama terimi |
| Boş sorgu | İlk açılış ve temizleme için başlangıç durumu; DB araması çalışmaz, “0 sonuç”/hata bildirimi gösterilmez |
| Tek karakter | Açık submit ile desteklenir; hızlı öneri için en az 2 karakter gerekir |
| `scope` | `forum` veya `thread`; bilinmeyen değer 422 alan hatası |
| `thread_id` | Thread kapsamı için pozitif tam sayı zorunlu; eksik/bozuk değer 422; forum kapsamına geçiş kullanıcı eylemidir |
| `category_id` | Forum kapsamında görünür kategorilerden isteğe bağlı filtre; yetkisiz ID başka kategori adını ifşa etmez |
| `sort` | Forum: `relevance` varsayılan, `newest`, `oldest`; konu içi: mesaj sırasına göre `oldest` varsayılan, `newest`, `relevance` |
| `page` | Pozitif tam sayı; eksikse 1; bozuk/aşırı değerler kontrollü doğrulama; sayfa başına 20 sonuç |
| `lang` / `locale` | Mevcut URL/dil politikasıyla çözülür; link oluştururken kaybolmaz veya ikinci `?` üretilmez |

Dizi girdileri (`q[]=...`), yinelenen kritik parametreler, aşırı uzun sorgu ve negatif/sayısal olmayan ID'ler PHP cast uyarısıyla geçiştirilmez. Arama DTO'sunun allowlist'i ve mevcut tracking/locale parametreleri birlikte tanımlanır. Yeni arama/kapsam/filtre/sıra seçimi sayfayı 1'e döndürür.

Sayfa sayısı pozitif ve istenen sayfa son sayfayı aşıyorsa son geçerli sayfaya 302 ile normalize edilir; hiç sonuç yoksa sayfa 1 sonuç-yok durumuna normalize edilir. Aynı sorguyu tekrar tekrar çalıştıran veya yönlendirme döngüsü üreten akış kurulmaz. Çok büyük OFFSET çalıştırılmadan toplam/geçerlilik kontrol edilir. Silme nedeniyle sayfa azalması tarayıcı geri davranışıyla test edilir.

Query parametreleri route helper + güvenilir query builder ile birleştirilir. Dil değişiminde arama ifadesi, kapsam, izinli filtre ve sayfa korunur. Sonuçtan geri dönünce URL ve form aynı seçimleri gösterir. Form GET ile JS kapalıyken de kullanılabilir.

### 5.2. Aramanın anlamı ve sıralama

İlk teslimde normal çok kelimeli sorgu, bütün terimlerin aynı sonuç belgesinin aranabilir alanlarında bulunmasını gerektirir. Forumda belge konu başlığı + gövdesi + görünür yanıtlarıdır; konu içi aramada ilgili mesajdır. Bu karar yardım metninde açıklanır. İleri `AND/OR`, regex ve tırnaklı özel sorgu dili ilk teslimde yoktur; desteklenmeyen sözdizimi destekleniyormuş gibi gösterilmez.

Önerilen uygunluk sırası: başlığın sorguyla tam eşleşmesi → başlıkta tam ifade → başlıkta terim eşleşmeleri → konu gövdesi → yanıt metni. Eşitlikte tarih ve ID ile deterministik sıra uygulanır. SQL ve arama motoru aynı izin/görünürlük ve toplam sözleşmesini uygular; skorların birebir aynı olması şart değildir, ortak relevance fixture'ındaki beklenen öncelikler sağlanır.

Türkçe I/İ/ı/i, çağrı/cagri gibi aksan varyantları, Almanca karakterler ve çok baytlı metin veri kaybı olmadan test edilir. Mevcut `SearchNormalizer` bütün noktalama işaretlerini kaldırdığı için C++, C#, .NET, PHP 8.3 ve hata kodları için olduğu gibi bütün akışa uygulanmaz. Ürünce anlamlı noktalama korunur. `%`, `_` ve escape karakteri SQL LIKE içinde kullanıcı wildcard'ı değil literal arama metni olarak ele alınır; parametrizasyon ve driver'a uygun escape birlikte uygulanır.

Tam arama, header araması, ana sayfa arama kartı, Spotlight, mobil arama ve konu içi arama aynı normalize query ve hedef URL sözleşmesine bağlanır. Hızlı öneri az sayıda başlık gösterebilir; tam arama mesajları da aradığından sonuç adetleri eşit olmak zorunda değildir. “Tüm sonuçları göster” girilen sorgu ve kapsamı korur.

### 5.3. Erişim, hata ve güvenlik

Tenant güvenilir request bağlamından; kullanıcı ve izin bilgisi doğrulanmış principal'dan alınır. Eksik bağlam sessizce tenant 1'e düşmez. Filtreleme SQL/motor sorgusu ve toplam sayımı aşamasında uygulanır; sayfa alındıktan sonra kart gizlemek tek başına yeterli değildir.

Özel kategori/konu, moderasyon kuyruğu, soft-delete ve kapalı içerik için ortak forum görünürlük politikası kullanılır. Null tenant kayıtlarının miras/paylaşım anlamı uygulama öncesi belgelenir; genel `OR tenant_id IS NULL` ifadesi bütün tenantlara erişim gerekçesi sayılmaz. Hızlı öneri, snippet, sonuç sayısı ve cache de aynı gizlilik sınırındadır. Erişilemeyen ve bulunmayan konu aynı nötr 404 davranışını kullanır; otomatik forum araması yapılmaz.

Arama logları mevcut recorder sözleşmesinde incelenir; ham sorgular kişisel bilgi içerebileceği için telemetry'ye kontrolsüz aktarılmaz. Hata logu request ID, ilgili hata kodu ve sınırlı teknik bağlam taşır; kullanıcıya SQL, token veya özel içerik verilmez. Hata mesajları ve log anahtarları proje i18n standardına uyar.

## 6. Arama durumları ve etkileşim

| Durum | Görünüm ve işlem | HTTP sözleşmesi |
| --- | --- | --- |
| İlk açılış / boş sorgu | Açıklayıcı kısa başlangıç alanı; örnek arama önerisi; input kullanılabilir | 200, arama sorgusu yok |
| Geçersiz girdi | Alan işaretleme + erişilebilir yardım; seçimler korunur | 422 |
| Aranıyor | Sabit boyutlu hafif yükleme göstergesi; form ve sonuç bölgesi ayırt edilir | İstek sürer |
| Sonuç var | Sorgu, toplam, gösterilen aralık, sonuç kartları ve sayfalama | 200 |
| Sonuç yok | Farklı terim veya filtre temizleme; erişim kapsamı sessiz değişmez | 200 |
| Konu erişilemiyor | Nötr metin ve açık “Tüm forumda ara” eylemi | 404 |
| Sınır aşıldı | Bekleme bilgisi; mevcut sorgu korunur | 429 ve uygun Retry-After |
| Arama servisi geçici sorunlu | Tekrar dene; boş sonuç gibi sunulmaz | 503; beklenmedik hata 500 |
| Kapsam değiştirme | Thread→forum için query korunur, thread ID çıkarılır, page=1 | Yeni normal GET |

Başlangıç/sonuç-yok alanları içerik durumudur. İşlem hata/başarı/onay bildirimleri SweetAlert2 + dataset sistemini kullanır; native alert/confirm ve her tuşta toast yoktur. Label, `aria-describedby`, `aria-invalid`, uygun `aria-busy` ve kısa `aria-live=polite` sonuç özeti sağlanır.

İlk olarak tam GET gezinmesi uçtan uca çalışır. Ardından proje HTMX yapısıyla yalnız arama sonuç/form durum alanı için kısmi yenileme eklenir; footer, header ve tüm layout parçası sonuç bölgesine basılmaz. Tam ve HTMX yanıtı aynı view-model'i kullanır ve cache'te ayrılır.

Yeni submit önceki isteği iptal eder veya eski cevabı request kimliğiyle eler. Yanıt sırası ters gelse de son sorgu kazanır. Enter ve buton çift istek üretmez. Yazarken tam arama otomatik gönderilmez; hızlı önerilerde yaklaşık 300ms debounce, IME composition desteği, AbortController ve minimum karakter kuralı uygulanır. Popstate/geri/ileri URL, form, filtre ve sonucu birlikte geri getirir.

Kısmi sonuç yenilemesinde input odağı ve mobil klavye gereksiz yere kaybolmaz. Yeni arama sonrası kullanıcıya sonuç özeti okunur; sayfalama sonrası sonuç başlangıcına kontrollü odak/gezinme verilir. Temizle düğmesi sorguyu temizleyip başlangıç durumuna döner, geçerli kapsamı korur. Yenileme sırasında eski içeriğin yeni sorgunun sonucu olmadığı görsel olarak anlaşılır.

## 7. Veri erişimi ve performans

Arama istek DTO'su, sonuç modeli ve görünürlük kuralları Application/port sınırında tanımlanır. SQL, collation/LIKE, full-text ve motor ayrıntıları infrastructure adapter'ında kalır. Composition root servis bağlarını kurar; Application somut DB adapter'ını fallback olarak oluşturmaz.

Genel sonuçlarda eşleşen mesajlar ve post sayfa konumları toplu sorgulanır. Konu içi aramanın mevcut batch konum hesabındaki tekil fallback'in hangi durumda çalıştığı ölçülür. Sayfa konumu gerçek konu görüntüleme sırası, görünür mesajlar, çözümün üstte gösterilmesi ve yapılandırılmış per-page değeriyle uyumludur; ayrı ve çelişen konum formülleri çoğaltılmaz.

20/50/100 sonuçluk test servis çağrılarında sorgu sayısı sonuç başına büyümemeli; bu ölçüm 100 sonuçluk yeni UI seçeneği anlamına gelmez. Veri büyüklüğüne göre sorgu süresi, okunan satır, peak bellek ve tam HTTP süresi raporlanır. İndeksler mevcut migration envanteri ve MariaDB sorgu planına göre eklenir; yalnız indeks var diye `%metin%` araması hızlanmış sayılmaz.

Meilisearch ayarı varsa tam arama gerçekten bu ayarı izliyor mu doğrulanır. SQL adapter'ı desteklenmeye devam eder. Motor kesintisinde yalnız yapılandırılmış SQL fallback çalışır; maliyeti sınırlıdır, kullanıcı yetkileri aynıdır. Yeniden indeksleme gerekiyorsa yetki/tenant alanları ve eski indeksle geçiş planı dahil edilir. Yeni motor zorunlu bağımlılık yapılmaz.

Cache gerekiyorsa tenant + görünürlük/izin revizyonu + query/filtre/sort/page + locale/politika bağlamı birlikte ayrılır. Gizlilik değişikliği ve silme sonrası eski özel sonuçlar servis edilmez. Query başına pahalı forum istatistikleri sorgusu arama yanıtını büyütmez. Başlangıç ölçümü olmadan ms veya yüzde hız kazanımı vaat edilmez.

## 8. Dosya ve sorumluluk haritası

| Alan | Mevcut dosyalar / önerilen ek | İş |
| --- | --- | --- |
| Sekme HTML | `app/Plugins/ForumOverviewPlugin/Resources/views/public/tabs.php` | Oklar, erişilebilir tablist ve JS kapalı içerik |
| Overview kökü | Aynı dizinde `shell.php`; `ForumOverviewPublicController` | Aktif panel/refresh, örnek kimliği ve locale |
| Overview CSS/JS | `themes/default/assets/css/overview.css`, `themes/default/assets/js/core/overview.js` | 2/3 yuva, kaydırma, sınırlar, resize ve cleanup |
| Arama görünümü | `themes/default/search/results.php` | Semantic form, durumlar, sonuç ve sayfalama parçaları |
| Arama stili | Önerilen `themes/default/assets/css/search.css`; `style.css` import'u | Tek stil sahipliği, responsive/light/dark |
| Arama JS | Önerilen `themes/default/assets/js/search.js`; `core/app.js`, header/Spotlight bağlantıları | Form, query, iptal ve HTMX sözleşmesi |
| HTTP | `app/Modules/Discovery/Infrastructure/Http/Controllers/SearchResultsController.php` | Girdi doğrulama, doğru durum kodları, tek view-model |
| Uygulama | Discovery `SearchQueryService`, `SearchQueryPortInterface`; önerilen request/result DTO'ları | Filtre/sıra/kapsam ve sonuç alan sözleşmesi |
| Veri | `DatabaseSearchQueryPort`, `app/Database/Search/DatabaseSearchService.php` | Batch sonuçlar, görünürlük, sayım ve sıra |
| Ortak arama | `SearchManager`, `SearchNormalizer`, `DefaultInstantSearchProvider`, `DefaultSpotlightSearchProvider` | Giriş noktaları ve engine tutarlılığı |
| Sunum ve link | `PostPageResolver`, `TextPresenter`, tarih/route helper'ları | Aynı hedef, güvenli başlık/snippet ve tarih |
| Kataloglar | ForumOverview `Resources/lang/{tr,en,de}/plugins.php`; Discovery `Resources/lang/{tr,en,de}/search_engine.php` | Önce label/yardım/aria/durum/hata çevirileri |
| Test | Overview Unit/Integration, SearchAccuracy ve frontend/E2E testleri | Gerçek servis ve tarayıcı kanıtı |

İsimler öneridir; mevcut uygun soyutlamalar tekrar kullanılır. Forumdaki ortak `.card`, `.btn` veya tüm input'ların davranışı arama sayfası için global override ile değiştirilmez.

## 9. Kapsam ve mevcut planlarla bağ

İlk teslim: Overview 2/3 sekme ve oklar; mobil arama tasarımı; query/kapsam/kategori/sıralama; doğru sayfalama; sonuç/mesaj hedefleri; Türkçe/Almanca karakterler; hata/görünürlük; mevcut hızlı arama girişlerinin uyumu; HTMX ve JS kapalı temel akış. Overview admin'e ikinci bir sekme listesi veya yeni ayar zorunluluğu eklenmez.

Sonraki teslim olarak ayrılanlar: yazar/tarih aralığı/etiket filtreleri, kayıtlı aramalar, kullanıcıya özel geçmiş, gelişmiş operatörler, typo düzeltme/synonym editörü, anlamsal/AI arama, sonsuz kaydırma ve yeni arama motoru kurulumu. Bunlar ilk düzeltmenin tamamlanma koşulu değildir.

[Ana sayfa planı](ana-sayfa-tasarim-plani.md) Overview içeriği ve yerleşim kararlarında; [altyapı planı](altyapi-performans-ve-kullanilabilirlik-plani.md) P02/U01 performans ve arama akışında; [dil/URL planı](dil-url-ve-tarih-yonetimi-plani.md) query/locale/ankor korumasında ortak kaynak olarak kullanılır. Örtüşen işler bir kez uygulanır. Arama SEO indexability/canonical kararı mevcut SEO politikasıyla korunur; her query için yeni indekslenebilir sayfa yayımlanması bu teslimin hedefi değildir.

## 10. Uygulama işleri ve sırası

| ID | Öncelik | İş | Bağımlılık ve tamamlanma kanıtı |
| --- | --- | --- | --- |
| OS01 | P0 | Delta/yedek, mevcut HTML ve iki tenant fixture'ı, arama akış envanteri | Önceki değişiklikler korunur; başlangıç görselleri ve test kapsamı kayıtlı |
| OS02 | P1 | TR/EN/DE metinler ve 390/768/1440 tasarım prototipi | OS01; örnek veriler etiketli, taşmayan form/sekme şeması |
| OS03 | P1 | Overview 2/3 yuvalı şerit ve oklar | OS02; sınır, dokunma, uzun etiket, klavye, resize kanıtı |
| OS04 | P1 | Overview HTMX/refresh/collapse/JS kapalı uyumu | OS03; seçili panel korunur, timer ve observer çoğalmaz |
| OS05 | P0 | Arama DTO/view-model, sayfalama ve güvenli URL üretimi | OS01; en az 45 sonuçla 3 sayfa controller→HTML testi |
| OS06 | P0 | Query/kapsam/görünürlük/hata sözleşmesi | OS05; hatalı girdi ve başka tenant sızıntısız; kapsam sessiz değişmez |
| OS07 | P1 | Kategori/sıralama, normalize arama ve batch mesaj hedefleri | OS06; relevance fixture'ı, SQL/motor uyumu, 20/50/100 sorgu ölçümü |
| OS08 | P1 | Arama semantic görünümü ve durum ekranları | OS02+OS05; derlenmiş asset ile light/dark mobil/desktop render |
| OS09 | P1 | Ortak arama girişleri, HTMX ve geri/ileri akışı | OS06–OS08; son istek kazanır, tek submit, query/kapsam korunur |
| OS10 | P1 | Kabul matrisi, build/test, sorgu raporu ve rollback | Önceki işler; önce/sonra kanıtı ve açık kalan kontrol listesi |

Önerilen teslimler: **1)** OS01–OS04 ile Overview; **2)** OS05/OS06/OS08 ile temel arama doğruluğu ve görünümü; **3)** OS07/OS09/OS10 ile arama kalitesi ve tam kabul. Veri sözleşmesi görsel entegrasyondan önce sabitlenir. Testler her işin içinde yazılır; OS10 yalnız son birleşik kontrol ve rapordur.

Bir geliştirici için planlama tahmini: başlangıç/prototip 1–2 gün, Overview 2–3 gün, arama sözleşmesi/veri 3–5 gün, görünüm/etkileşim 2–4 gün, birleşik doğrulama 2–3 gün; toplam **10–17 iş günü**. Tenant yetki veya motor entegrasyonunda ek açık çıkarsa tahmin OS01 sonunda güncellenir. Bu süre teslim garantisi değildir.

## 11. Kabul matrisi

### Overview

- 320/360/390/430/480/640/768/1024/1440 px; tam genişlik ve dar Page Builder kolonu. İç genişlik kuralına göre 2 veya 3 okunabilir sekme; geniş alanda taşmayan tüm sekmeler.
- 0/1/2/3/6/10 sekme, default sekmenin son grupta olması, boş blokların gizlenmesi, ikon açık/kapalı ve üç dilde uzun etiketler.
- Oklarla bütün sekmelere erişim; ilk/son sınır, hızlı tekrar tıklama ve swipe sonrası doğru disabled durumu. Sekme ve ok kutuları üst üste gelmez.
- Sağ/sol/Home/End, görünür odak, ekran okuyucu adı/panel ilişkisi; klavye aktivasyonunda hedef görünür. Dikey kaydırma konumu değişmez.
- Collapse→aç, resize/rotation, 200% zoom, font yüklenmesi, reduced-motion, JS kapalı erişim.
- Tek sayfada iki örnek ve 20 HTMX yenilemesi; aktif sekme, locale, timer sayısı ve cleanup; otomatik yenilemede gecikmiş cevap yanlış paneli değiştirmez.

### Arama doğruluğu

- Boş sorgu, tek karakter, yalnız whitespace, 200/201 karakter, dizi/tekrarlı parametre, bozuk UTF-8, `%`, `_`, `'`, HTML/script metni ve aşırı page.
- Başlık, konu gövdesi ve yalnız yanıt eşleşmesi; çok terimli arama; C++/C#/.NET/PHP 8.3, TR/DE karakterler ve aksan fixture'ı.
- En az 45 görünür sonuçla 1/2/3 sayfa; son sayfa, aralık, total_pages, ileri/geri, eşit tarihli kayıtlar ve silme sonrası son sayfa değişimi.
- Forum sonucu konu olarak tekilleşir; konu içi sonuç mesaj sayar. Bir konudaki çoklu eşleşme sayacı şişirmez.
- Kategori/konu izinleri; misafir/üye/moderatör; A/B tenant; null-tenant mirası, gizli/silinmiş/onay bekleyen kayıt. Başlık/snippet/toplam/öneri/cache hiçbirinde yetkisiz içerik görünmez.
- Konu içi arama, geçersiz scope/ID, erişilemeyen konu, açık forum kapsamına geçiş. Eski fallback bekleyen testler yeni sözleşmeye bilinçli uyarlanır.
- Mesaj sayfa boyutu 10/20, silinmiş mesajlar, üstte çözüm ve gerçek tarayıcıda `#post-ID` hedefi. Sonuca tıklama yanlış sayfaya düşmez.
- Motor açık/kapalı/kesinti, SQL fallback açık/kapalı, 429/503; hata “sonuç yok” olarak gizlenmez.

### Arama görünümü ve etkileşim

- Mobilde input kullanılabilir alanı doldurur; başlık/kart padding'i gerçek computed style ile doğrulanır. Tailwind yüklenmeden ve derlenmiş ana CSS ile düzenli görünüm.
- Boş, dolu, sonuç-yok, erişim-hata, doğrulama-hata ve servis-hata ekranları TR/EN/DE ve light/dark görünür.
- Enter/buton tek arama; temizle ve kapsam/filtre/sıralama değişimi; gecikmiş eski yanıt yeni aramayı ezmez; IME sırasında öneri yanlış anda gönderilmez.
- Geri/ileri, yenileme, paylaşılabilir URL, dil değişimi, query içeren route URL'si ve JS kapalı GET. Kısmi HTML içinde ikinci layout oluşmaz.
- Sonuç sonu/pagination/footer mobil alt barın altında kalmaz; mobil klavye form eylemini kapatmaz. Sayfa yatay taşmaz.
- Kullanıcıya ait kayıtlı Page Builder düzenleri değişmez; Overview columns ve diğer sayfa arama kartları regresyon yaşamaz.

## 12. Test, ölçüm ve teslim dosyaları

Mevcut girişler: `OverviewComponentTest`, `OverviewSettingsTest`, `ForumOverviewIntegrationTest`, `SearchAccuracyTest`, `DatabaseSearchFallbackTest`, `SearchManagerFallbackIntegrationTest`, `InstantSearchEngineTest`, `RealFlowBenchmarkTest`, `spotlight-modal.test.js` ve ilgili E2E sayfa testleri. Uygulamada Overview gezinme frontend testi ve gerçek controller→arama HTML entegrasyon testleri eklenir. Beklenen HTML'yi teste kopyalayıp aynı kopyayı doğrulama yapılmaz.

İlgili testler geçince entegrasyon tesliminde:

```bash
npm run test:js
npm run build
vendor/bin/phpunit
composer phpstan
npm run test:e2e
```

Tam PHP süiti Architecture'ı içeriyorsa tekrar çalıştırılmaz. E2E/fixture/performans işleri ayrılmış MariaDB/SQLite ve Redis namespace'inde çalışır; mevcut Playwright ayarının gerçekten ayrılmış DB'ye bağlandığı her koşudan önce doğrulanır. Yerel geliştirme veritabanı seed/temizlik hedefi yapılmaz.

Önerilen kanıt alanı `tests/artifacts/overview-search/`: viewport/dil/tema etiketli önce/sonra görüntüler, test raporu, istek/sorgu sayısı, p50/p95 ve koşul manifesti. 20/50/100 sonuçta sorgu sayısı sabit sınırda kalmalı; satır/memory ve SQL planı ayrıca değerlendirilmelidir. Kaynak süresi ile ağ/tam HTTP süresi karıştırılmaz. Token/session ve özel içerik artifact'e alınmaz.

Teslim: Overview okunabilirlik ve bütün sekmelere erişim videosu/iz kaydı; arama durum ekranları; doğru sayfa/mesaj bağlantısı; iki tenant görünürlük matrisi; önce/sonra ölçüm; test/build sonuçları ve koşulamayan kontroller; CHANGELOG, proje hafızası ve hash/indeks kayıtları.

## 13. Geri alma ve bu planın doğrulaması

Overview HTML/CSS/JS aynı release içinde geri alınır; ayrı sürümler birbiriyle karıştırılmaz. Arama controller/view-model/template sözleşmesi birlikte geri alınır. Asset manifesti önceki release ile eşlenir. Yeni indeks/arama alanı gerekiyorsa ek migration ile yürür; yayınlanmış migration veya mevcut içerik değiştirilmez. İndeks/reindex rollback'i kullanıcı mesajlarını silmez. Sayfa/layout cache gerekiyorsa yalnız ilgili revizyonla yenilenir.

Bu plan kullanıcı ekran görüntüleri, hedefli kaynak incelemesi, yerel 390/768 px tarayıcı gözlemi ve yukarıda bağlanan erişilebilirlik belgeleriyle hazırlanmıştır. Bu görevde uygulama kodu, CSS/JS, aktif ayar, migration veya kayıtlı düzen değiştirilmedi. Yeni test/build/yük testi çalıştırılmadı. Doküman bağlantıları, tablo yapısı, iş numaraları ve dokümantasyon hashleri kontrol edilir. Önceki oturumların başarılı testleri bu planın uygulama kanıtı değildir.
