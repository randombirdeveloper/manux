# Konu detay sayfası: kapsamlı tasarım ve etkileşim planı

Tarih: 2026-09-11. Sürüm: 2. Durum: Plan hazır; bu sürümün tasarım uygulaması başlamadı.

Güncel kullanıcı kararı (2026-09-11): Konu detayının altındaki forum istatistikleri, diğer sayfalarda kullanılan standart `ForumStatsComponent` (`scope: global`) ile gösterilir. Bu alana özel kompakt varyant kullanılmaz; aşağıdaki kompakt istatistik önerilerinde bu karar esas alınır.

Bu plan, kullanıcının paylaştığı “Topluluk Kuralları ve Genel Bilgilendirme” ekranını esas alır. Ana hedef; konu başlığından mesaj okumaya, kullanıcıyla etkileşimden aramaya kadar tutarlı, şık ve rahat kullanılan bir konu detay deneyimi oluşturmaktır. Koyu tema ve kırmızı marka kimliği korunur; açık tema da aynı bileşen sistemiyle desteklenir.

Birincil kapsam konu detay sayfasıdır. Header, arama, kullanıcı kartı, footer ve tasarım tokenları ortak oldukları ölçüde kategori, tartışma listesi, arama sonuçları ve profil geçişleri de uyumlandırılır. Ana sayfa planının yerine geçmez; onunla ortak bileşenlerde tutarlı kalır.

## 1. Başlangıç durumu ve kapsam sınırı

- İnceleme anındaki HEAD: `8be7d256`. Çalışma ağacında konu detay, arama, postbit ve ortak tema dosyaları dahil çok sayıda kaydedilmemiş değişiklik vardır. HEAD tek başına mevcut ekranın tam yedeği değildir.
- Önceki kısa plan bu dosyanın sonunda tarihsel kayıt olarak aynen korunmuştur. Önceki “Uygulama aşamasında” ifadesi önceki çalışmaya aittir; bu kapsamlı sürümün tamamlandığını göstermez.
- Bu aşamada yapılan iş kaynak incelemesi ve planlamadır. Uygulama kodu, veritabanı, aktif eklentiler ve yayımlanmış Page Builder düzenleri değiştirilmez. Ekran görüntüsündeki görünüm ile mevcut çalışma ağacının tarayıcıda birebir eşleştiği henüz doğrulanmamıştır.
- Uygulama başında mevcut değişiklikler ayırt edilerek geri getirilebilir bir çalışma kaydı alınır; kullanıcı değişiklikleri sıfırlanmaz. Başlangıç ekranları aynı veriyle yeniden çekilir.
- Engelleme ve mesajlaşma, arayüze bağlanabilmeleri için gereken mevcut backend düzeltmeleriyle kapsam içindedir. Tüm mesajlaşma sistemini yeniden yazmak, yeni sosyal ağ özellikleri, yönetim panelini yeniden tasarlamak ve forum bilgi mimarisini değiştirmek bu planın kapsamı değildir.

## 2. Mevcut görünümün teşhisi

| Gözlem | Kullanıcı üzerindeki etkisi | Tasarım kararı |
| --- | --- | --- |
| Başlık, rozet, metadata, kilit kutusu ve arama aynı büyük karta yığılmış | Okumadan önce çok sayıda küçük öğeyi ayıklamak gerekiyor | Başlık alanını sadeleştir; konu araçlarını ayrı bir satırda grupla |
| Konu araması küçük bir girdi ve ayrı duran parlak buton gibi görünüyor | Bitmemiş bir form hissi ve zayıf hizalama | Ortak arama bileşeni; aynı yükseklikte girdi, ikon ve buton |
| Tek cümlelik mesajın altında büyük boşluk var | Mesaj alanı içerikten çok boş bir panel gibi görünüyor | Yazar panelini kısalt; sabit mesaj yüksekliğinden kaçın |
| Postbit'te istatistikler küçük ayrı kutulara bölünmüş | Yazar bilgisi parçalı ve kalabalık | Kalıcı kimlik özeti + açılan kartta ayrıntılar |
| Küçük ikonlar, ayırıcılar ve çok sayıda çerçeve birlikte kullanılıyor | Görsel hiyerarşi belirsizleşiyor | Yüzey, boşluk ve tipografiyle gruplama; az sayıda işlevsel ikon |
| Kilit durumu üstte ve altta tekrar ediyor | Aynı bilgi gereğinden fazla yer kaplıyor | Başlık yanında durum, editör konumunda tek açıklama |
| Kırmızı gezinme, kategori, buton ve çeşitli küçük öğelerde tekrarlanıyor | Ana eylem yeterince ayrışmıyor | Kırmızıyı ana eylem ve seçili duruma yoğunlaştır |
| Kullanıcıya doğrudan erişim ve üye işlemleri belirsiz | Mesaj gönderme ve engelleme keşfedilemiyor | Hover/focus/tıklama ile erişilebilir kullanıcı kartı |

Bunlar ekran görüntüsüne dayalı görsel tespitlerdir. CSS'nin tarayıcıda yüklenmemesi, asset manifest uyumsuzluğu veya ortak sınıf çakışması gibi teknik nedenler başlangıç denetiminde ayrıca doğrulanır; yalnız ekran görüntüsünden kesin neden çıkarılmaz.

## 3. Görsel yön: sakin, güçlü ve okumaya odaklı

Tasarımın karakteri: grafit arka plan üzerinde hafifçe ayrışan yüzeyler, güçlü fakat bağırmayan konu başlığı, cömert metin satır aralığı, az sayıda kırmızı ana eylem ve özenli mikro etkileşimler. Büyük degradeler, sürekli parlayan rozetler ve her bilgi için ayrı kart yerine düzenli bir okuma akışı kurulacak.

### 3.1. Tasarım tokenları ve ölçüler

Aşağıdaki değerler başlangıç tasarım hedefidir; gerçek font ve tarayıcı ölçümleriyle kesinleştirilir.

| Öğe | Masaüstü | Mobil |
| --- | --- | --- |
| Ana içerik | En fazla 1248 px; merkezde | 16 px kenar boşluğu, 360 px altında 12 px |
| Global header | Yaklaşık 68 px | Yaklaşık 60 px; açılan arama yüksekliği ayrı |
| Ana bölüm aralıkları | 24–32 px | 16–24 px |
| Konu başlığı | 32–36 px; 1.2–1.3 satır yüksekliği | 24–28 px; tam metin, kırpma yok |
| Mesaj metni | 17 px; 1.7 satır yüksekliği; yaklaşık 68–78ch | 16 px; 1.65–1.75 satır yüksekliği |
| Yardımcı metin | 13–14 px | 13–14 px; form girdisi en az 16 px |
| Yazar paneli | Varsayılan 176 px; açıkça kompakt | Mesajın üstünde yatay kimlik satırı |
| Avatar | 56 px; 14 px köşe | 44 px; 12 px köşe |
| Mesaj iç boşluğu | 24–28 px | 16–20 px |
| Kart köşeleri | 14–16 px | 12–14 px |
| Kontrol köşeleri | 10–12 px | 10–12 px |
| Etkileşim hedefleri | En az 44×44 px proje hedefi | En az 44×44 px proje hedefi |
| Kullanıcı kartı | Yaklaşık 320 px; ekran sınırlarına uyar | Alt panel; ekran genişliği ve güvenli alanlara uyar |

- Başlangıç koyu paleti: sayfa `#0D1016`, içerik `#151A23`, yükseltilmiş yüzey `#1C2330`, ana metin `#EDF1F7`, yardımcı metin `#A7B1C2`, ana eylem kırmızısı `#D91643`. Bunlar ölçülmüş kontrast sonucu değil, öneri değerleridir.
- Açık temada aynı roller açık nötr yüzeyler ve koyu metinlerle karşılanır. Her duruma ait foreground/background çifti ayrıca ölçülür.
- Normal metinde en az 4.5:1; büyük metin ve gerekli kontrol sınırlarında en az 3:1 proje hedefi uygulanır. Placeholder ve hata metni de değerlendirmeye dahildir.
- 4/8/12/16/24/32/48 px boşluk ölçeği; yüzey, ayırıcı, odak ve gölge için sınırlı token seti kullanılır.
- Seçili durum yalnız renkle anlatılmaz. Çözüm, kilit ve sabitleme ikon + metinle ifade edilir.
- Mevcut font ailesi önce gerçek içerikle değerlendirilir. Yeni uzak font veya ikon kütüphanesi varsayılan bağımlılık olarak eklenmez.
- Hover geçişleri yaklaşık 140–180 ms; kart açılma geçişi hafif opaklık değişimiyle sınırlıdır. Azaltılmış hareket tercihinde animasyonlar kaldırılır.

### 3.2. Görsel kabul sahneleri

Aynı bileşenler önce şu üç sahnede tasarlanır: tek kısa mesajlı kilitli konu; uzun metin, kod ve alıntılı açık konu; çok sayfalı ve çözümü sonraki sayfada bulunan konu. Tasarım yalnız çok içerikli örnekte iyi görünüp kısa mesajda boşluk üretmemelidir.

## 4. Sayfa düzeni ve bilgi hiyerarşisi

Masaüstü akışı:

```text
Logo       [ Forumda ara…                          ]   Gezinme / Hesap

Ana Sayfa / Genel Tartışma
[Sabitlendi] [Kilitli]
Topluluk Kuralları ve Genel Bilgilendirme
admin · 31 Ağu 2026 · 0 yanıt · 230 görüntülenme

[ Bu konuda ara…                 ][Ara]     [Paylaş] [Yanıtla*]

┌────────────────┬───────────────────────────────────────────────┐
│ Avatar         │ 31 Ağu 2026, 07:17              #1  Bağlantı ⋯ │
│ admin          │                                               │
│ Rol            │ Mesaj içeriği                                 │
│ Üye bilgileri  │                                               │
│                │ Tepkiler                         Alıntıla*    │
└────────────────┴───────────────────────────────────────────────┘

Sayfalama (gerekiyorsa)
Yanıt editörü / Duruma uygun tek açıklama
Kompakt topluluk özeti
Footer
```

`*` Yanıtla ve Alıntıla, mevcut yanıt yetkisi ve konu durumuna göre sunulur. Kilitli örnekte etkin değildir.

Mobil akışı:

```text
Logo                      Arama / Hesap / Menü
Kategoriye dön
Durum etiketleri
Konu başlığı
Yazar · Tarih · Yanıt / Görüntülenme
[ Bu konuda ara…                     ][Ara]
[Paylaş] [Yanıtla*]

[Avatar] admin · Rol                 [Üye bilgileri]
Tarih                               #1  Bağlantı ⋯
Mesaj içeriği
Tepkiler / Alıntıla*

Sayfalama → Editör/durum → Kompakt footer
```

- Büyük bir yan widget sütunu eklenmez; ana dikkat konuşmada kalır.
- Konu başlığı geniş çerçeveli kutu yerine açık bir başlık bölgesinde yer alır. Araç çubuğu ince ayırıcı ve hafif yüzeyle mesajlardan ayrılır.
- 1024 px ve üzerinde solda yazar paneli; altında yatay yazar satırı varsayılandır. Global gezinmenin mobil menüye geçişi uzun EN/DE metinleriyle ölçülür; başlangıç adayı 1200 px'dir.
- Görsel sıra DOM ve klavye sırasıyla uyumlu kurulur. Çift masaüstü/mobil içerik kopyası ve yinelenen ID üretilmez.
- Mesaj kartının tamamı hover ile yükselmez; yalnız ilgili kontrol ve kullanıcı tetikleyicisi tepki verir.

## 5. Header, gezinme ve breadcrumb

- Logo, genel arama ve sağ kontroller aynı düşey eksene oturur. Parlak üst çizgi, ağır buton gölgesi ve her gezinme öğesine çerçeve uygulaması kaldırılır veya sakinleştirilir.
- Aktif gezinme öğesi hafif yüzey/alt çizgiyle ayırt edilir. Kayıt ana eylemi ve hesap kontrolleri net kalır.
- Genel arama masaüstünde yaklaşık 320–420 px esnek genişlikte, 44 px yükseklikte olur. Dar ekranda daralarak bozulmak yerine ayrı panelde açılır.
- Mobil arama menü içinde aranması gereken bir öğe olmaktan çıkar; header'da görünür bir arama düğmesi bulunur. Açıldığında girdi odaklanır; Escape ve kapatma düğmesiyle kapanır, odak tetikleyiciye döner.
- `/` kısayolu korunacaksa textarea, input, contenteditable ve IME yazımı sırasında tetiklenmez. Kısayol ipucu yalnız etkinse gösterilir.
- Breadcrumb tek satırlık sakin navigasyondur. Mobilde kategoriye dönüş önceliklidir; uzun hiyerarşi kontrollü kısaltılır, mevcut sayfa başlığı H1'de tam kalır.
- Header sabit kalıyorsa bağlantı hedefleri ve odaklanan öğeler altında gizlenmez. Mobil klavye açıldığında aşırı yüksek sabit katman oluşturulmaz.

Tamamlanma ölçütü: 320 px'de logo ve temel kontroller taşmaz; klavyeyle arama açılır/kapanır; aktif rota ve giriş durumu doğru görünür.

## 6. Konu başlığı, durumlar ve araç çubuğu

- Tek H1; başlık metni üst sınırlarla kesilmez. Çok uzun kelimeler ve URL benzeri başlıklar sayfayı genişletmez.
- Durum etiketleri küçük bir satırda; sabitlenmiş konu kırmızı parıltıyla değil sade iğne etiketiyle, kilit amber, çözüm yeşil ve metinle sunulur.
- Metadata: yazar, tarih, yanıt, görüntülenme. Her öğenin önüne renkli ikon konmaz. Kategori breadcrumb'da zaten görünüyorsa aynı bilgiyi tekrar eden büyük kategori rozeti eklenmez.
- TR sayımları “0 yanıt”, “1 konu”, “230 görüntülenme”; EN/DE kendi çoğul kurallarıyla oluşturulur. Tarihler ortak yerelleştirme akışından geçer.
- Araç çubuğu sırası: konu içi arama → paylaş → yanıtla. Sadece doğrulanmış mevcut takip/abonelik özelliği varsa “Takip et” ikincil eylemi eklenir; çalışmayan yer tutucu kullanılmaz.
- Paylaş: cihaz destekliyorsa paylaşım, alternatif olarak bağlantıyı kopyalama. İptal hata sayılmaz; kopyalama başarısızsa seçilebilir bağlantı sunulur.
- Kilitli konuda başlık yakınında “Kilitli” etiketi yeterlidir; editör yerinde “Bu konu yeni yanıtlara kapalı.” tek açıklaması vardır. Büyük sarı banner ve altta tekrar eden ikinci kutu birlikte kullanılmaz.
- Çözülmüş konuda “Çözüme git” doğru sayfa ve `#post-…` hedefine gider. Çözüm mevcut sayfada değilse boş ankora atlamaz.
- Sayfa üstündeki yanıt bağlantısı editöre odak taşır; taslak varsa korur. Misafir akışı mevcut giriş ve güvenli dönüş adresini kullanır.

Tamamlanma ölçütü: açık/kilitli/çözülmüş konu durumları ayrışır; yalnız yetkili ve çalışan eylemler gösterilir; başlık ekranı kaplamadan ilk mesaja geçilir.

## 7. Postbit: mesajı öne çıkaran yazar alanı

### 7.1. Kalıcı kimlik özeti

- Masaüstü panelinde avatar, kullanıcı adı, tek ana rol ve “Üye bilgileri” tetikleyicisi bulunur. Mesaj sayısı/itibar/kayıt tarihi büyük kutular halinde sürekli tekrarlanmaz; ayrıntı karta taşınır.
- Yazarın özel unvanı mevcut ayar açıksa en fazla iki satırla gösterilir; tam içerik kartta okunabilir.
- Avatar ve kullanıcı adı gerçek profil bağlantısı olarak kalır. Yanlarındaki ayrı “Üye bilgileri” düğmesi kartı açar; profil bağlantısının normal tıklama davranışı bozulmaz.
- Kullanıcı adı iki satıra kadar kırılabilir. Silinmiş/anonim hesapta sahte profil adresi oluşturulmaz; mevcut olmayan istatistikler sıfırmış gibi sunulmaz.
- Avatar fallback rengi mümkünse değişmeyen kullanıcı ID'sinden belirlenir; kullanıcı adı değişince renk değişmez. Kimliği olmayan yazarda nötr fallback uygulanır.
- Rol rozeti gerçek rol sunumundan gelir; yalnız “admin” adına bakarak yönetici etiketi türetilmez. Yönetici tarafından düzenlenen rozet içeriği ve görünürlük ayarları korunur.
- Çevrimiçi nokta yalnız doğrulanmış ve görünmesine izin verilen çevrimiçi verisi varsa gösterilir. `is_active` hesabı çevrimiçi kabul edilmez; veri yoksa gri noktayla çevrimdışı iddiası da yapılmaz.

### 7.2. Mesaj gövdesi ve eylemler

- Tarih, mesaj numarası, bağlantı ve yetkili ek işlemler mesaj kolonunun üstünde tek sakin satırda bulunur. Mevcut mesaj ankorları ve kalıcı bağlantılar korunur.
- İçerik yüksekliği doğaldır. Tepkiler, kısa mesajdan kopup kartın en altına itilmez; mesaj sonundan yaklaşık 16–20 px sonra gelir. Sol kimlik özeti gereksiz yüksekliğin kaynağı olmamalıdır.
- Düz metin okunabilir satır uzunluğunda kalır; kod, tablo ve medya gerektiğinde mesaj kolonunun daha geniş alanını kullanabilir.
- Alıntı hafif yüzey ve ince sol çizgi; kod bloğu okunabilir monospace, yatay kaydırma ve çalışan kopyala kontrolü; tablolar kendi sarmalayıcısında taşma yönetimi kullanır.
- Görseller oranlarını korur, boyutlarıyla yer ayırır; ek dosya ve eklenti slotları korunur. Büyük dosya adı veya URL tüm sayfayı genişletmez.
- İmza mesajdan ince ayırıcıyla ayrılır; uzun imza erişilebilir “Devamını göster” ile açılır. Kırpılmış içeriğin içinde odaklanabilir gizli bağlantılar bırakılmaz.
- Tepkiler küçük kapsüller halinde fakat yeterli dokunma alanıyla; sayıları, seçili durumları ve erişilebilir adları vardır. Sıfır tepkili durumda tek “Tepki ver” kontrolü ve açılan seçici tercih edilir.
- Tepki seçmek için hover şart değildir. Tekrarlı gönderim engellenir; başarısız işlemde sayaç gerçeğe döner ve tekrar deneme sunulur.
- Alıntıla/Yanıtla metinli ikincil eylemlerdir. Düzenle/Sil/Bildir mevcut izinlere göre “Diğer işlemler” menüsündedir. Mesaj bildirme, kullanıcı engelleme ile aynı işlem gibi sunulmaz.
- Düzenlendi bilgisi ve çözüm vurgusu mevcut veriye bağlıdır. Hayali son düzenleme veya çevrimiçi bilgisi üretilmez.

### 7.3. Tema ve Page Builder uyumu

Mevcut `orientation`, `user_override_allowed`, `visible_user_fields`, `visible_actions` ve `signature_visible` seçenekleri korunur. Yeni kompakt görünüm varsayılanın geliştirilmesidir; kullanıcının yatay/dikey tercihi yok sayılmaz. Alanı kapatan yönetici ayarı hover kartında aynı alanın tekrar açığa çıkmasına yol açmaz; profil gizliliği de ayrıca uygulanır.

Tamamlanma ölçütü: kısa mesaj gereksiz yüksek panel üretmez; uzun içerik okunur; mevcut postbit seçenekleri, ankorlar ve eklenti slotları çalışır.

## 8. Kullanıcı kartı: hover, klavye ve mobil davranışı

### 8.1. Kartın içeriği

```text
[Avatar]  Kullanıcı adı                  [Kapat]
          Ana rol / kısa unvan

Mesaj sayısı       İtibar
Katılım tarihi     İzin verilen durum bilgisi

[ Profili görüntüle ]
[ Mesaj gönder      ]
──────────────────────────────────────────────
[ Engelle / Engeli kaldır ]
```

- Yaklaşık 320 px genişlik, 16 px iç boşluk, 16 px köşe, hafif gölge ve açık sınır. Ayrı bir profil sayfasının tüm içeriği karta taşınmaz.
- Mesaj gönder birincil kart eylemi; profil nötr bağlantı; engelle en altta ayrılmış ve sakin tehlike tonu ile sunulur.
- Aynı anda yalnız bir kullanıcı kartı açık olur. Aynı yazarın her mesajı için ayrı büyük gizli DOM ve ayrı veri isteği üretilmez.

### 8.2. Masaüstü etkileşimi

- Hassas işaretçide avatar/kullanıcı adı üzerinde yaklaşık 250 ms bekleyince kart açılır. Kullanıcı hızlıca üzerinden geçtiğinde açılmaz.
- İşaretçi tetikleyiciden karta geçerken kapanmaz; çıkışta yaklaşık 150–200 ms tolerans bulunur. Kart veya tetikleyici odaklıyken açık kalır.
- Görünür “Üye bilgileri” düğmesi Enter/Space ile açılır. `aria-expanded` ve `aria-controls` güncellenir; kapatma ve Escape odağı doğru tetikleyiciye döndürür.
- Hover ile açılma odağı çalmaz. Düğmeyle açılmada ilk anlamlı karta erişim sağlanır; masaüstü kartında gereksiz focus trap uygulanmaz.
- Kart ekran dışına taşmaz; sağ/sol ve yukarı/aşağı konumu kullanılabilir alana göre seçilir. Mesaj kartının `overflow` sınırında kesilmemesi gerekir.
- İçinde link ve buton olduğu için kart salt `tooltip` olarak işaretlenmez; adlandırılmış etkileşimli panel olarak uygulanır. Semantik seçim klavye ve ekran okuyucu davranışıyla birlikte doğrulanır.
- Dışarı tıklama, Escape, başka kart açılması veya tetikleyicinin HTMX ile kaldırılması kartı kapatır. Escape sonrası işaretçi yerinde kalınca kart hemen tekrar açılmaz.

### 8.3. Mobil etkileşimi

- Hover taklidi yapılmaz. Görünür üye bilgileri düğmesi alt paneli açar; avatar ve ad profil bağlantısı olarak kalır.
- Alt panel adlandırılmış modal dialog davranışı, kapat düğmesi, içeride odak yönetimi, arka planın etkileşime kapanması ve kapatınca odak iadesi içerir.
- Panel yüksekliği ekranla sınırlıdır; içerik kendi içinde kayar. Güvenli alanlar, yatay telefon kullanımı, sanal klavye ve yüzde 200 yakınlaştırma değerlendirilir.
- Karttan mesaj yazmaya geçerken üst üste iki modal biriktirilmez; kart kapanır ve mesaj alanı açılır.

### 8.4. Veri, yükleme ve hata durumları

- Temel kimlik bilgisi mümkünse mevcut toplu yazar verisinden gelir; ayrıntı ve eylem uygunluğu gerekiyorsa ilk açılışta tembel yüklenir.
- İstek/önbellek ayrımı tenant, görüntüleyen kullanıcı, hedef kullanıcı, dil ve izin durumunu dikkate alır. Başka oturumun eylemleri ortak önbellekten sunulmaz.
- Bekleme sırasında kısa bir yükleniyor alanı; hatada “Üye bilgileri yüklenemedi” ve tekrar dene; profil bağlantısı izinli ve mevcutsa erişilebilir kalır.
- A kartı yüklenirken B açılırsa A'nın geç gelen cevabı B'ye yazılmaz. Oturum değişimi ve engelleme sonrası ilgili cache geçersizleşir.
- JavaScript kapalıyken profil bağlantıları çalışır. JS gerektiren düğmeler ya alternatif işlevli akışa sahiptir ya da çalışırmış gibi gösterilmez.

Tamamlanma ölçütü: kullanıcıya fare, klavye ve dokunmayla eşdeğer eylem erişimi; sıfır taşma/kesilme; hızlı gezinmede yanlış kullanıcının görünmemesi.

## 9. Mesaj gönder ve engelle: gerçek işlem sözleşmesi

### 9.1. Kaynak incelemesinde bulunanlar

- `DirectMessagePlugin`, sohbet popover şablonu, `DmChatApiController` ve `/api/v1/dm/*` endpoint tanımları mevcut. Kullanıcı kartından çalışan bir açma sözleşmesi incelenen postbit/header kodunda görülmedi; çalışma zamanında ayrıca doğrulanacak.
- `UserBlockPlugin`, `UserBlockApiController`, `UserBlockManager` ve block/unblock endpoint tanımları mevcut. “Henüz action yok” talebi, postbit'e bağlanacak gerçek kullanıcı eylemi olarak ele alınır; altyapı tamamen yok varsayılmaz.
- Etkin tenant'ta eklentilerin açık olması, rotaların yüklenmesi ve bu akışların uçtan uca çalışması henüz doğrulanmadı.
- `DmChatApiController::resolveUserId()` oturum bulunamadığında `1` döndürüyor. Yeni eylem bağlanmadan önce misafir için kimlik üretmeyen ortak kimlik çözümlemesine geçirilmesi zorunlu bağımlılıktır.
- `DefaultDirectMessageManager` içindeki mesaj okuma/gönderme akışları için konuşma katılımcılığı, tenant ve engel kontrolleri ayrıca doğrulanmalı; endpoint bulunması bunların doğru uygulandığını kanıtlamaz.

### 9.2. Kullanıcı durumuna göre görünür eylemler

| Durum | Profil | Mesaj gönder | Engelle |
| --- | --- | --- | --- |
| Misafir | İzin verilen profil | Giriş ve güvenli dönüş akışı | Doğrudan işlem yok; üyelik gerekiyorsa açıklama |
| Kendi hesabı | Kendi profili | Gösterilmez | Gösterilmez |
| Başka aktif üye, izin var | Açılır | Alıcısı seçilmiş yazma alanı | Onay akışı açılır |
| Mesajlaşma izni yok | Gizlilik kuralına göre | Gerekçeli kullanılamaz durum | Bağımsız engelleme iznine göre |
| Görüntüleyen hedefi engellemiş | Politika izin veriyorsa | Engel politikasına göre | “Engeli kaldır” |
| Karşı tarafın kısıtı var | Politika izin veriyorsa | Genel erişilemiyor açıklaması | Karşı tarafın özel engel durumu ifşa edilmez |
| Silinmiş/erişilemeyen hesap | Uygun anonim sunum | Gösterilmez | Gösterilmez |
| İlgili eklenti kapalı | Profil çalışır | İşlevsiz buton gösterilmez | İşlevsiz buton gösterilmez |

### 9.3. Mesaj gönder akışı

1. Eylem uygunluğu sunucuda belirlenir; istemci görünürlüğü yetki yerine geçmez.
2. “Mesaj gönder” alıcının adı ve avatarı görünen mevcut sohbet/yazma arayüzünü açar. Arayüzü açmak veya kullanıcı kartı üzerinde gezinmek kendiliğinden mesaj göndermez, boş konuşma oluşturmaz.
3. Yazma alanı net placeholder, gönder/kapat kontrolleri, yükleniyor ve hata durumlarına sahip olur. Mobilde klavye giriş alanını kapatmaz.
4. Gerçek gönderimde oturum, CSRF, hedef hesap, konuşma katılımcılığı, tenant, mesajlaşma izni, engel ve hız sınırı kontrol edilir.
5. Başarı yalnız doğrulanmış sunucu cevabından sonra gösterilir. Hata ve bağlantı kesilmesinde metin kaybolmaz; belirsiz ağ sonucunda kör tekrar ile çift mesaj üretilmesi önlenir.
6. Girişten dönüş yalnız güvenli aynı-site adresine yapılır. Eylem niyeti korunabilir; mesaj otomatik gönderilmez.

### 9.4. Engelle/engeli kaldır akışı

1. “Engelle” tıklandığında hedef kullanıcının adıyla kısa onay açılır. Etkiler aktif `block_prevent_dms`, `block_hide_replies`, `block_hide_profile` ayarlarından türetilir; uygulanmayan davranış vaat edilmez.
2. Önerilen metin yapısı: “{kullanıcı} adlı üyeyi engelle” + aktif kuralları açıklayan kısa metin + “Vazgeç / Engelle”.
3. Onaydan sonra tek istek gönderilir; işlem süresince tekrar gönderim engellenir. Başarıda eylem “Engeli kaldır” olur ve sayfadaki aynı kullanıcıya ait kartlar güncellenir.
4. Gizlenecek yanıtlar için öneri, mesaj sırasını ve ankorunu koruyan kompakt “Engellediğiniz üyeye ait içerik” satırıdır. “Bu mesajı göster” yalnız içerik yetkisi ve mevcut engel politikası izin veriyorsa sunulur; kalıcı engeli kaldırmaz.
5. Engeli kaldırma mevcut servis üzerinden yürür. Başarı sonrası gizlenen alanlar ve mesaj eylemi yeniden değerlendirilir; odak kaldırılan düğümde bırakılmaz.
6. Limit dolu, hedef bulunamadı, yetki değişti, oturum sona erdi ve ağ hatası ayrı anlaşılır durumlar olur. Başarısız işlem başarılıymış gibi gösterilmez.
7. Engel ilişkisi sayfa yenilendiğinde korunur. Diğer tenant, kendi hesabı, yinelenen istek ve yetkisiz hedef erişimi test edilir.

Backend hazır olmadan görsel önizlemede bu eylemler açıkça örnek durumdur; ürün arayüzünde sahte başarı bildirimi veya boş `href="#"` eylemi kullanılmaz.

## 10. Genel arama, konu içi arama ve sonuç ekranı

### 10.1. Ortak arama tasarımı

- Tek görsel form ailesi: ince sınır, sakin yüzey, hizalı ikon, görünür odak, aynı yükseklikte “Ara” düğmesi ve sorgu varsa temizleme kontrolü.
- Genel arama “Forumda ara…”, konu araması “Bu konuda ara…”; erişilebilir adları da farklıdır. Placeholder tek başına label yerine kullanılmaz.
- Konu araması masaüstünde yaklaşık 360–440 px, mobilde tam satırdır. Gönderme düğmesi küçük absolute konumlandırılmış yazı gibi durmaz; 44 px hedefini korur.
- Enter ve düğme aynı GET akışını kullanır. Boş/sadece boşluk sorgusu için girdi yanında kısa açıklama; sayfa kayması veya büyük popup yoktur.
- İlk teslimde mevcut GET araması önceliklidir. Canlı öneri ayrı geliştirme olarak ancak çalışan veri kaynağı ve klavye modeliyle eklenir; otomatik tamamlama varmış gibi panel çizilmez.

### 10.2. Rota ve sonuç davranışı

- Mevcut `search.results` ve `/search?q=…&scope=forum|thread&thread_id=…&page=…` sözleşmesi esas alınır. URL'ler rota yardımcılarından üretilir; dil önekleri elle varsayılmaz.
- Konu içi aramada sorgu, scope ve thread_id sayfalama/geri dönüş boyunca korunur. Geçersiz veya erişilemeyen konu bağlamında sessizce tüm forum sonuçlarını göstermemek hedeflenir; anlaşılır geçersiz bağlam durumu tanımlanır.
- Sonuç başlığı “Bu konuda ‘…’ için sonuçlar” gibi kapsamı açıklar. Kullanıcı tek eylemle “Tüm forumda ara” seçebilir; kapsam kendiliğinden değişmez.
- Sonuç satırı: konu başlığı veya mesaj bağlamı, yazar/tarih, kısa eşleşme özeti ve doğru mesaj bağlantısı. Eşleşme vurgusu mevcut HTML'yi bozmaz, kullanıcı sorgusu güvenli metin olarak işlenir.
- Bulunan mesaj başka sayfadaysa sonuç bağlantısı doğru sayfa ve mesaj ankoruna gider. Geri gelindiğinde sorgu, kapsam ve sonuç sayfası korunur.
- Boş sonuç, başlangıç/boş sorgu, geçersiz sorgu ve servis hatası ayrı tasarlanır. Sonuç yokken hayali popüler içerikler eklenmez.
- Sadece desteklenen sıralama ve filtreler sunulur. Yazar/tarih filtresi veya “ilgililik” sıralaması veri katmanında yoksa kapsam genişletme olarak ayrıca belirtilir.
- `DatabaseSearchQueryPort` ve servis katmanında tenant, kategori/konu görünürlüğü, silinmiş içerik ve sayfalama doğrulanır. Sayı ve snippet'ler de görünürlük kurallarını ihlal etmez.

Tamamlanma ölçütü: iki arama aynı tasarım dilinde, farklı ve anlaşılır kapsamda çalışır; kullanıcı doğru mesajı bulur ve bağlamını kaybetmez.

## 11. Yanıt editörü, sayfalama ve uzun konuşmalar

- Editör mesaj akışının devamı gibi görünür: kısa başlık, düzenli araç çubuğu, rahat metin alanı, ekler, önizleme ve sağda belirgin “Yanıtı gönder”.
- Biçimlendirme düğmelerinin erişilebilir adları ve seçili durumları vardır. Mobilde taşan araçlar düzenli ikinci satıra veya anlamlı ek menüye alınır.
- Alıntı eylemi mevcut metni silmez; editöre ekleyip odak taşır. Birden fazla alıntı, HTMX yenileme ve önizleme geçişi taslağı korur.
- Yerel taslak anahtarı kullanıcı/tenant/konu ayrımını korur; ortak cihazda başka hesabın taslağı açılmaz. Saklama ve temizleme davranışı mevcut sistemle uyumlu doğrulanır.
- Kilitli, misafir ve yanıt yetkisi olmayan üyede ayrı, kısa durum bileşeni gösterilir. Konunun kilitli olması kullanıcıya özel mesaj izniyle karıştırılmaz.
- Sayfalama yalnız birden fazla sayfa varsa görünür. Üstte kompakt, altta tam gezinme kullanılabilir; mobilde önceki/sonraki ve sayfa bilgisi yeterli kalır.
- Mesaj numarası sayfa başında tekrar `#1` olmaz; silinmiş/gizlenmiş mesaj ve çözüm sıçraması mevcut sıralama sözleşmesine göre yönetilir.
- Otomatik sonsuz kaydırma bu teslimin varsayılanı değildir; paylaşılabilir sayfa URL'leri ve geri dönüş davranışı korunur.
- Canlı yeni yanıt varsa kullanıcı okurken sayfa zıplamaz; kontrollü “Yeni yanıtları göster” akışı değerlendirilir. Mevcut realtime desteği kapalıysa gösterilmez.

## 12. Footer ve ortak ekranların uyumu

- İstatistikler ince tek satır; mobilde gerekirse 2×2 kısa özet. Büyük bir ikinci dashboard gibi görünmez.
- Footer marka, kısa bağlantılar ve bülten/dil alanlarından oluşur. Mobilde uzun marka açıklaması kısalır; grup boşlukları azaltılır.
- Bülten mevcut gerçek gönderim ve SweetAlert2/dataset bildirim akışını korur. Form hata, başarı ve tekrar gönderim durumları aynı tasarım dilindedir.
- Dil seçimi mevcut sayfa bağlamını mümkün olduğu ölçüde korur; sosyal bağlantılar gerçek hedeflere gider.
- Tema özelleştirici, başa dön ve DM paneli için ortak katman/yerleşim kuralları tanımlanır. Aynı köşede üst üste duran üç sabit buton oluşturulmaz; modal açıkken arkadaki kayan kontroller etkileşim almaz.
- Ortak header, arama ve token değişimleri ana sayfa, kategoriler, konu listesi, arama sonuçları ve profil ekranında örneklerle kontrol edilir. Kullanıcı kartının diğer listelere yayılması konu detay kabulünden sonra aynı bileşenle yapılabilir.

## 13. Uygulama mimarisi ve dosya haritası

| İş paketi | Mevcut giriş noktaları | Yapılacak iş |
| --- | --- | --- |
| Sayfa düzeni | `themes/default/threads/show.php`, `app/Http/Controllers/Web/ThreadWebController.php` | Veri akışını koruyarak semantik bölümleme ve kompakt sıra |
| Başlık/arama | `app/View/Components/Forum/ThreadHeaderComponent.php`, `SearchBoxComponent.php`, `BreadcrumbComponent.php` | Başlık, durum, araç çubuğu ve ortak form varyantları |
| Postbit | `themes/default/partials/postbit.php`, `themes/default/assets/css/postbit.css`, `themes/default/assets/js/postbit.js` | Kompakt yazar, mesaj gövdesi, eylemler ve mevcut seçenekler |
| Bileşen ayarları | `themes/default/postbit.schema.json`, `app/View/Components/Forum/PostListComponent.php` | Eski ayarlarla uyumlu yeni sunum/isteğe bağlı kart ayarları |
| Üye kartı | Yeni öneri: `themes/default/partials/user-hover-card.php`, `themes/default/assets/js/user-hover-card.js`, `themes/default/assets/css/user-hover-card.css` | Yeniden kullanılabilir görünüm ve yaşam döngüsü; mevcut eşdeğer bulunursa onu genişlet |
| Üye kartı verisi | Forum/IdentityAccess uygulama portu ve view model; isimleri uygulamada kesinleşecek | Toplu yazar verisi, görünür alanlar ve eylem uygunluğu; şablonda sorgu yok |
| Mesajlaşma | `app/Plugins/DirectMessagePlugin/`, `app/Http/Controllers/Api/V1/DmChatApiController.php`, `app/Infrastructure/Services/DefaultDirectMessageManager.php` | Kimlik/izin bağımlılıkları, alıcıyla açma sözleşmesi, gerçek gönderim |
| Engelleme | `app/Plugins/UserBlockPlugin/Controllers/UserBlockApiController.php`, `Services/UserBlockManager.php`, mevcut repository portları | Onay, işlem, kalıcı durum, izin ve içerik etkileri |
| Arama sonuçları | `app/Modules/Discovery/Application/Service/SearchQueryService.php`, `Application/Port/SearchQueryPortInterface.php`, `Infrastructure/Persistence/DatabaseSearchQueryPort.php`, `Infrastructure/Http/Controllers/SearchResultsController.php`, `themes/default/search/results.php` | Kapsam, görünürlük, sonuç satırları ve bağlam |
| Editör | `app/View/Components/Forum/ReplyEditorComponent.php`, `themes/default/assets/js/postbit.js` | Taslak, önizleme, alıntı ve mobil araçlar |
| Ortak tema | `themes/default/partials/header*.php`, `footer*.php`, `language-switcher.php`, `assets/css/tokens.css`, `layout.css`, `components.css`, `forum.css` | Ölçek, gezinme, footer ve tema varyantları |
| Page Builder | `app/View/PageBuilder/`, `app/Modules/Experience/Infrastructure/Persistence/DatabasePageLayoutRepository.php` | Varsayılan/kayıtlı düzen, bileşen tekrarı ve revizyon uyumu |
| Çeviri | Forum `threads.php`, Experience `theme.php`/`components.php`, Discovery `search_engine.php`, ilgili eklenti katalogları | TR/EN/DE metin ve placeholder eşliği |

Uygulama kuralları:

- Yeni CSS bileşen kapsamıyla yazılır; aynı selector'ı dosya sonlarında tekrar tekrar override ederek yeni tasarım kurulmaz. Kullanılmayan eski kurallar etkileri doğrulanarak temizlenir.
- Forum görünümü derlenmiş admin Tailwind utility'lerinin tesadüfen mevcut olmasına dayanmaz. Semantik tema sınıfları, tema Vite girişi ve manifest üzerinden yüklenir.
- Popover ve modal konumlandırması strict CSP'ye uygun olur. Inline `onclick`, kontrolsüz `style` atama ve güvensiz HTML birleştirme kullanılmaz; projenin mevcut stil kaydı ve güvenli DOM yöntemleri değerlendirilir.
- `postbit.js` mevcut alıntı/tepki/bildirme/editör akışını korur. Kart sorumluluğu ayrı modülde tutulur; HTMX/SPA başlatma idempotandır, cleanup tetikleyici ve zamanlayıcıları temizler.
- API istemcisi ve hata bildirimleri mevcut ortak sözleşmelerden geçer. UI'ya izin veriliyor görünmesi sunucuda denetimi atlatmaz.
- Yeni veri ihtiyacı port/service/repository sınırlarına uyar. Şablonda SQL, modüller arasında doğrudan tablo erişimi ve her post başına kullanıcı sorgusu eklenmez.
- Page Builder'da gerçek konu detay render yolu uygulama öncesi belirlenir. Kayıtlı düzen değişecekse tenant/tema/layout revision kaydı ve JSON dışa aktarımı alınır; diğer tenant düzenleri topluca güncellenmez.
- Yayımlanmış migration değiştirilmez; veri değişikliği gerçekten gerekiyorsa yeni migration hazırlanır. Görsel değişiklik için gereksiz şema değişikliği yapılmaz.

## 14. Uygulama aşamaları ve somut çıktılar

| Aşama | İş | Çıktı ve geçiş ölçütü | Bağımlılık |
| --- | --- | --- | --- |
| 0 | Başlangıç incelemesi | Kaydedilmemiş değişiklik kaydı, aktif tema/tenant/layout/eklenti bilgileri, aynı veriyle önce ekranları, ölçüm tablosu | Yok |
| 1 | Görsel prototip | 1440 ve 390 px açık/kilitli konu, açılmış kullanıcı kartı, mobil panel ve arama sonuç örneği | 0 |
| 2 | Token, header ve başlık | Kapsamlı tema sınıfları, hizalı arama, sade başlık/durum, ortak ekran kontrolü | 1 |
| 3 | Postbit ve mesaj içeriği | Kompakt kimlik paneli, doğal mesaj yüksekliği, okunabilir zengin içerik, seçenek uyumu | 2 |
| 4 | Kullanıcı kartı | Hover/klavye/dokunma, veri durumları, CSP ve yaşam döngüsü | 3 |
| 5 | Mesaj ve engelle eylemleri | Kimlik/katılımcılık/engel bağımlılıkları giderilmiş gerçek akışlar; eklenti kapalı durumları | 4 ve backend kontrolleri |
| 6 | Arama ve konuşma araçları | Genel/konu araması, sonuç ekranı, editör, sayfalama ve doğru mesaj hedefleri | 2–5 |
| 7 | Footer ve bütünlük | Kompakt alt alan, açık tema, çeviriler, ortak rota regresyonları | 6 |
| 8 | Doğrulama ve teslim | Ölçümler, önce/sonra ekranları, test/build raporu, geri alma adımları | 7 |

- Çeviri anahtarları her aşamada görünür koddan önce eklenir.
- Aşama 1 önizlemesi gerçek bileşenlere taşınabilir HTML/CSS ile hazırlanır. Görsel beğeni değerlendirmesi başlık hiyerarşisi, postbit yoğunluğu ve kart davranışı üzerinden yapılır; yalnız renk numunesi teslim edilmez.
- Her aşama sonunda kısa durum ve kanıt kaydı tutulur. Uygulama sırasında fark edilen mevcut sorun ile yeni değişikliğin yol açtığı hata ayrı raporlanır.
- Değişiklikler anlamlı uygulama commit'lerine ayrılır; mevcut kullanıcı değişiklikleri bu plana aitmiş gibi topluca commit edilmez. Bu planlama aşaması commit veya yayına alma adımı içermez.
- Takvim, backend bağımlılıkları doğrulanmadan kesin gün sayısıyla vaat edilmez. En belirsiz paket mesaj/engel entegrasyonudur; görsel prototip bunun tamamlanmasını beklemeden hazırlanabilir.

## 15. Doğrulama matrisi

### 15.1. Görsel ve erişilebilirlik kapsamı

- Genişlikler: 320, 390, 587, 768, 1024, 1440 ve 1920 px. İlk/son mesaj, çok uzun başlık, uzun kullanıcı adı, eksik avatar, uzun unvan, sıfır/büyük sayılar, kod, tablo, görsel ve ek dosya.
- Koyu/açık tema ve mevcut vurgu seçenekleri; TR/EN/DE; misafir/üye/kendi mesajı/moderatör; açık/kilitli/çözülmüş; kısa/uzun/çok sayfalı konu.
- Tüm kombinasyonları körlemesine çoğaltmak yerine her genişlikte reflow, temsilî genişliklerde dil/tema/rol durumları ve riskli kesişimler doğrulanır. Özellikle 320 px + DE + uzun kullanıcı adı zorunludur.
- Klavyeyle tüm eylemlere erişim, görünür odak, yüzde 200 yakınlaştırma, azaltılmış hareket, ekran okuyucu adları, modal odak iadesi ve dokunma hedefleri.
- İzin verilen kod/tablo sarmalayıcıları dışında belge yatay taşması sıfır olur. Kart, açılır menü ve arama paneli de bu ölçüme dahildir.

### 15.2. İşlevsel kontroller

- Hover gecikmesi, kart içine geçiş, Escape, dışarı tıklama, mobil panel, hızlı A→B kullanıcı geçişi, HTMX sonrası tek olay/istek.
- Mesaj gönder: gerçek alıcı, misafir, kendi hesabı, engel, oturum süresi dolması, başka konuşma ID'si, başka tenant, hata sonrası metnin korunması.
- Engelle: onay/iptal, engeli kaldırma, limit, tekrarlı tıklama, yenileme sonrası kalıcılık, aynı yazarın tüm kartları ve yanıt görünürlüğü.
- Arama: kapsamın korunması, Türkçe karakter, boş sorgu, sonuç yok, sayfalama, görünmeyen konu, güvenli snippet, doğru mesaj sayfası ve geri tuşu.
- Alıntı, tepki, düzenleme/silme/bildirme, çözüm sıçraması, paylaşım/kopyalama, taslak/önizleme, bülten ve dil seçimi.
- Varsayılan/kayıtlı Page Builder düzenleri; iki postbit yönü; kullanıcı override'ı; gizlenmiş alanlar; DirectMessage/UserBlock açık ve kapalı.

### 15.3. Test ve derleme planı

- Mevcut `tests/E2E/pages/thread-detail.spec.js` ve `thread-view.spec.js` davranış odaklı güncellenir. Mevcut 184 px panel / 64 px avatar beklentileri yeni tasarım kararlarıyla değiştirilir; yalnız eski piksel değerini tutturmak hedef olmaz.
- `tests/E2E/theme-audit.spec.js`, kategori/konu listesi ve ana sayfa kontrolleri ortak tema etkilerini doğrular. Üye kartı ve arama için gerçek sayfa akışlarını kullanan yeni E2E senaryoları eklenir.
- PHPUnit: `tests/Integration/Web/ThreadWebControllerFlowTest.php`, `tests/Integration/Experience/ForumScreensPageBuilderIntegrationTest.php` ve ilgili mesaj/engel/arama servisleri. Yetki, kimlik, tenant ve sorgu davranışı yalnız JS mock'uyla sınanmaz.
- JS testleri özellikle timer, odak/cleanup, geç gelen cevap, çift gönderim ve hata sonrası durum yönetimini kapsar. HTML'yi teste kopyalayıp aynı kopyayı doğrulayan test eklenmez.
- İlgili kontrollerden sonra `npm run build`, `npm run test:js`, `vendor/bin/phpunit`, `vendor/bin/phpunit --testsuite Architecture`, `composer phpstan` ve repo çeviri eşlik kontrolleri çalıştırılır; mimari süit tam koşuda zaten çalışmışsa sebepsiz tekrar edilmez.
- Playwright, yapılandırması doğrulanmış ayrılmış test veritabanında çalıştırılır. Mevcut kullanıcı verisi sıfırlanmaz; test seed/cache işlemleri gelişi güzel gerçek ortama yöneltilmez.
- Strict CSP konsol ihlalleri, manifestten asset yüklenmesi ve forumun Tailwind bağımsızlığı kontrol edilir. Kaynaklarla derleme çıktıları birlikte teslim edilir.

## 16. Ölçülebilir kabul kriterleri ve teslim

| Ölçüm | Hedef | Kanıt |
| --- | --- | --- |
| İlk mesajın metnine erişim | Aynı veri ve viewport'ta üst bölüm yüksekliğinde başlangıca göre en az %15 azalma tasarım hedefi; uzun başlıkta okunabilirlik öncelikli | Önce/sonra koordinat tablosu |
| Kısa mesaj yoğunluğu | Yapay min-height ve alta itilmiş tepki boşluğu yok; metin-tepki arası yaklaşık 16–20 px | Tek cümleli konu ekranı ve DOM ölçümü |
| Mobil sayfa uzunluğu | Aynı kısa konu/aynı içerikle toplam yükseklikte en az %10 azalma tasarım hedefi | 390 px tam sayfa önce/sonra |
| Metin okunabilirliği | Belirlenen kontrast ve tipografi hedefleri sağlanmış | Koyu/açık tema ölçümü |
| Yatay taşma | Belge düzeyinde 0; kod/tablo kendi içinde kayabilir | Genişlik matrisi |
| Kullanıcı kartı | Fare, klavye ve mobilde tüm izinli işlemlere erişim; kesilme yok | E2E ve kısa etkileşim kaydı |
| Gerçek işlemler | Mesaj ve engel durumu sunucu cevabıyla tutarlı; yanlış kullanıcı/tenant erişimi yok | Entegrasyon + E2E sonuçları |
| Yenileme davranışı | HTMX/SPA sonrası çift listener, çift modal veya çift istek yok | Yaşam döngüsü senaryoları |
| Performans | Kart kapalıyken her mesaj için ek istek yok; mevcut yazar toplu yüklemesinde N+1 artışı yok | Ağ ve sorgu karşılaştırması |
| Asset bütçesi | Mevcut CSS gzip 50 kB proje bütçesi korunur; ölçüm kapsamı raporda açıkça belirtilir | Aynı asset setiyle önce/sonra gzip ölçümü |
| Düzen uyumu | Varsayılan/kayıtlı düzen ve postbit ayarları doğru; çift başlık/arama/liste yok | Page Builder testleri |

Yüzdesel hedefler başlangıç ölçümü alınmadan kazanım olarak raporlanmaz. Yerel mevcut durum hedefle çelişiyorsa neden ve önerilen ayar kayda geçirilir; okunabilirliği bozarak sayfa yüksekliği düşürülmez.

Teslim paketi:

1. 1440 px ve 390 px açık/kilitli konu tam sayfa önce/sonra ekranları; 320 px taşma örneği; açık tema ve uzun içerik örneği.
2. Açık masaüstü kullanıcı kartı, mobil üye paneli, mesaj yazma, engelleme onayı/başarısı/hatası ve konu arama sonuç ekranları.
3. İlk mesaj konumu, kısa mesaj yüksekliği, toplam sayfa yüksekliği, istek/sorgu farkı ve asset boyutu karşılaştırması.
4. Çalıştırılan komutlar, güncel test sonuçları, koşulamayan kontroller ve somut engeller. Geçmiş `memory.md` metrikleri yeni doğrulama gibi sunulmaz.
5. Gerçek değişiklikleri anlatan CHANGELOG ve proje hafızası güncellemesi; uygulama commit'leri ve geri alma notları.

Geri alma: uygulama commit'leri kontrollü revert edilir. Kayıtlı Page Builder düzeni ilgili revizyon veya dışa aktarılan JSON ile geri alınır. Yeni veri migration'ı varsa geri dönüş etkisi ayrıca değerlendirilir; kod revert'i kullanıcı mesajlarını ya da engel ilişkilerini otomatik silmez.

## 17. Uygulama öncesi netleştirilecek teknik noktalar

Bu maddeler kullanıcıdan tasarım tarifi bekleyen sorular değildir; uygulamanın ilk inceleme paketinde kaynak ve çalışma zamanı üzerinden çözülecek işlerdir.

- Hangi tenant, tema ve Page Builder düzeni konu detayını render ediyor? Kaydedilmemiş kaynaklar ile aktif asset manifest aynı sürümü mü gösteriyor?
- `direct_message` ve `user_block` etkin mi? DM popover'ı hangi olay/API üzerinden açılıyor; mevcut ortak arayüz kullanılabilir mi?
- Görüntüleyen kullanıcının gerçek kimliği, konuşma katılımcılığı ve tenant sınırı tüm yeni eylemlerde aynı doğrulanmış kaynaktan mı geliyor?
- Engel ayarları profil, yanıt ve mesajlaşma okuma/yazma yollarında fiilen uygulanıyor mu? Karttaki açıklama ile gerçek davranış eşleşiyor mu?
- Üye kartında kullanılacak toplu yazar verisi rol, gizlilik ve istatistikleri doğru sunuyor mu? Görünür alan ayarları nasıl aktarılıyor?
- Konu içi sonuçtan doğru mesaj sayfasına dönüş için mevcut locator/sayfalama sözleşmesi yeterli mi?

---

## Ek A — Önceki kısa planın tarihsel kaydı

Aşağıdaki metin önceki sürümün aynen saklanan içeriğidir. Yeni tasarım kararlarında yukarıdaki sürüm 2 esas alınır; eski ölçüler ve durum satırı güncel hedef olarak yorumlanmaz.

# Konu detay sayfası ve ortak forum tasarımını yenileme planı

Tarih: 2026-09-10. Durum: Uygulama aşamasında.

Amaç: Konu okumayı merkeze alan, grafit yüzeyler, kontrollü kırmızı vurgu, güçlü tipografi ve solda 184 px zarif üye paneli kullanan modern bir forum tasarım dili oluşturmak.

## Hedef Görünüm ve Ölçüler

| Alan | Masaüstü (>= 1024 px) | Tablet / Mobil (< 1024 px) |
| --- | --- | --- |
| İçerik Genişliği | En fazla 1280 px; ortalı | 16 px dış boşluk (360 px altında 12 px) |
| Header | 72 px; logo, arama ve navigasyon aynı hizada | 60 px; tam genişlik arama açılır paneli, 1200 px altında mobil menü |
| Breadcrumb | Sade navigasyon satırı | Kompakt; üst kategori belirgin |
| Konu Başlığı | 32 px / 1.25 satır yüksekliği, tek sakin kart | Tablet 28 px, mobil 24 px; başlıkta kesme veya kaydırma yok |
| Yazar Paneli (Postbit) | 184 px sol panel; 64 px avatar, 2 sütun mesaj/itibar | Mesaj üstünde yatay satır; 44 px avatar, açılabilir "Üye bilgileri" |
| Mesaj Metni | 17 px gövde, ~1.7 satır yüksekliği, ~85ch genişlik | 16 px gövde, taşmayan tablolar ve yatay kaydırmalı kod blokları |
| Kilit Bildirimi | Başlık altında tek kısa açıklama | Editörde sade kapanış metni; mükerrer uyarı kutusu yok |
| Arama | Genel ("Forumda ara…") ve konu içi ("Bu konuda ara…") | Konu araç çubuğunda tam satır arama girdisi; çalışan `/search` sayfası |
| İstatistikler | Kompakt tek satır yatay özet | 2×2 küçük kart düzeni |
| Alt Alan (Footer) | 3 dengeli sütun (marka, hızlı bağlantılar, bülten & dil) | Kompakt gruplar; çalışan bülten ve erişilebilir kontroller |

## Uygulama Kapsamı

1. **Görsel Sistem ve Tipografi**: Grafit yüzey tokenları, kontrollü kırmızı vurgular, 14 px kart ve 10 px kontrol köşeleri, 44×44 px minimum dokunma hedefleri.
2. **Header & Mobil Menü**: 72 px desktop / 60 px mobile header, mini-header şeridinin konu detayında gizlenmesi, 1200 px kırılımı.
3. **Breadcrumb & Başlık**: Kart çerçevesinden arındırılmış sade breadcrumb, tekil durum bildirimleri, yerelleştirilmiş tarihler.
4. **Postbit & Editör**: 184 px sol panel, deterministik avatar arka planları, sade çözüm vurgusu, idempotan JS yönetimi, taslak koruma.
5. **Discovery Arama Modülü**: Clean Architecture arayüzü (`search.results`), `/search?q=…&scope=forum|thread&thread_id=…&page=…` sözleşmesi, sorgu düzeyinde yetki/tenant izolasyonu, 20 sonuç/sayfa.
6. **Kompakt İstatistik & Footer**: Tek satır/2×2 kompakt istatistik varyantı, dengeli footer sütunları.
7. **Doğrulama**: PHPUnit, PHPStan Seviye 8, Mimari testleri, Vitest ve Playwright E2E testleri.
