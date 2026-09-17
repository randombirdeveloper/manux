# Genel Tasarım ve Kullanıcı Deneyimi (UX) Geliştirme Planı

Tarih: 17 Eylül 2026. Sürüm: 1.1. Durum: Uygulama Fazları ve İyileştirme Yol Haritası (Tüm Aşamalar Tamamlandı).

Bu belge; forum platformunun genel arayüz kalitesini, duyarlılığını (responsiveness), erişilebilirliğini ve kullanıcı deneyimini modern tasarım ilkeleri çerçevesinde uçtan uca standardize eden ana tasarım yol haritasıdır. Projedeki çekirdek izolasyonu ve dinamik modül mimarisi planı (`cekirdek-izolasyonu-dinamik-uzanti-solid-plani.md`) ayrı teknik kapsamda korunacak; bu plan doğrudan kullanıcı deneyimi, tema bileşenleri, yerleşim dengesi, sekme gezinmesi, header ve avatar etkileşimlerine odaklanır.

---

## 1. Mimari Standartlar ve Temel Tasarım İlkeleri

Platform genelinde geliştirilen tüm arayüz bileşenleri ve kullanıcı deneyimi katmanları depodaki kesin çalışma kurallarına (`agents.md`, `skills.md`, `.project-memory`) tavizsiz olarak tabidir:

1. **Sıfır Yorum Satırı Standardı**: Üretilen hiçbir şablon, CSS, JS veya PHP dosyasında `//`, `#`, `/* */` ya da `<!-- -->` yorum satırı yer alamaz. Kod, fonksiyonel isimlendirme ve küçük modüler fonksiyonlarla kendini ifade eder.
2. **Hardcoded Metin Yasağı ve Çoklu Dil (%100 i18n)**: Arayüzde yer alan her buton, etiket, ipucu (tooltip), form yeri tutucu (placeholder), hata mesajı ve erişilebilirlik özniteliği (`aria-label`, `title`) istisnasız `TR`, `EN` ve `DE` dil sözlüklerinden (`lang/` veya eklenti `Resources/lang/`) çağrılır.
3. **Temiz Mimari ve Ayrılmış Sorumluluk**: Sunum katmanı (UI/Theme) doğrudan veritabanı sürücülerine veya çekirdek iş modellerine bağımlı olamaz; veri akışı Component, DTO, View Model ve Query Port arayüzleri üzerinden akar.
4. **SweetAlert2 ve HTML5 Dataset Bildirimleri**: Kullanıcı geri bildirimlerinde tarayıcının yerel `alert()` veya `confirm()` pencereleri yerine dinamik SweetAlert2 ve `data-swal-*`, `data-confirm` öznitelikleri kullanılır.
5. **Erişilebilirlik ve WCAG 2.1 AA Uyumu**:
   - Tüm etkileşimli elemanlarda en az 44 × 44 px dokunma/tıklama alanı.
   - Metin ve yüzey arasında en az 4.5:1 kontrast oranı.
   - Klavye ile gezinimde görünür odak halkası (`:focus-visible`).
   - `(prefers-reduced-motion: reduce)` tercihi olan kullanıcılar için animasyonların devreden çıkarılması.
6. **Tasarım Token'ları (`tokens.css`)**: Koyu tema ve kırmızı aksan (`crimson`) ana kimliktir; açık tema ve alternatif renk aksanları sistem genelinde token'lar üzerinden dinamik beslenir. İkinci bir stil kütüphanesi veya harici CSS framework'ü eklenmez.

---

## 2. Hedef ve Mevcut Sorunun Nedeni

**Overview’da alana sığmayan sekmeler, sağ/sol oklarla görünür grup kadar kaydırılacak. Header menüleri tek satır kalacak; mevcut koyu/kırmızı görünüm ve alt kategori şeridi daha dengeli hale getirilecek.**

Kesinleşen davranışlar:

- Overview oku yalnızca sekme şeridini kaydıracak; seçili sekmenin içeriğini değiştirmeyecek.
- Görünür sekme sayısı componentin gerçek genişliğine ve mevcut sekme sayısına göre hesaplanacak.
- Koyu/kırmızı tasarım, popüler kategoriler ve “Yeni Konu Oluştur” alanı korunacak.
- Bu çalışma mevcut şablonlarla uygulanabilecek; büyük Twig/çekirdek dönüşümünün tamamlanmasını beklemeyecek.

### Kod İncelemesindeki Bulgular

| Alan | Bulgu | Yapılacak düzeltme |
|---|---|---|
| **Overview HTML** | Gerçek plugin şablonunda ok düğmeleri ve `data-overview-track` kapsayıcısı yok | Şablon, mevcut etkileşim koduyla aynı sözleşmeye getirilecek |
| **Overview yenileme** | Sekmelerde JavaScript’in beklediği `data-tab-key` yok | Seçili sekme ile otomatik yenileme hedefi eşleştirilecek |
| **Kaydırma hesabı** | İlk sekmenin genişliğinden adım hesaplanıyor; boşluklar hesaba katılmıyor | Gerçek sekme konumlarına göre kaydırılacak |
| **Responsive stiller** | Sekme boyutları hem viewport hem container kurallarıyla yönetiliyor | Component genişliğine dayanan tek düzen kullanılacak |
| **Header** | Linklerde genel `nowrap` kuralı yok; arama, menü ve hesap alanı aynı genişlik için yarışıyor | Daralma öncelikleri ve tek satır kuralı tanımlanacak |
| **Sayfalar arası fark** | Header düzeltmesi yalnızca konu detayına özel CSS’te bulunuyor | Ortak header stiline taşınacak |
| **Breakpointler** | Arama, menü ve mobil panel farklı eşiklerle yönetiliyor | CSS ve JS aynı görünüm durumunu kullanacak |
| **Topluluk üyeleri / Avatarlar** | Dar ekranlarda avatarların taşması veya gizlenme riski | Mevcut avatar görünümünü ve sayısını koruyarak hizalama ve erişilebilirliği iyileştirmek |
| **Test kapsamı** | Overview testi, gerçek şablonda bulunmayan okları örnek HTML’e kendisi ekliyor | Gerçek PHP çıktısı ve tarayıcı yerleşimi doğrulanacak |

Mevcut iki frontend test dosyasında 10 test geçti. Bu testler gerçek CSS yerleşimini ve ekrandaki taşmayı kanıtlamıyor; tarayıcı doğrulaması uygulamanın kabul koşulu olacaktır.

---

## 3. Overview: İçeriğe Göre Çalışan Oklu Sekme Şeridi

### 3.1. Görünüm

Taşma olduğunda:

```text
Genel Bakış                              + Yeni konu    ⌃
──────────────────────────────────────────────────────────
[‹]   [ Yeni ]   [ Aktif ]   [ Son Yanıtlar ]   [›]
──────────────────────────────────────────────────────────
                    Seçili sekmenin içeriği
```

Sonraki oka basıldığında:

```text
[‹]   [ Çok Yanıtlanan ]   [ Çok Görüntülenen ]   [ Yanıtsız ]   [›]
```

- **Okların Konumu**: Oklar sekmelerin üzerine binmeyecek; iki uçta kendilerine ayrılmış alanda bulunacak.
- **Dinamik Görünürlük**: Bütün sekmeler sığıyorsa iki ok da gizlenecek (`display: none`) ve sekmeler kullanılabilir alanı paylaşacak.
- **Taşma Durumu**: Taşma varsa iki ok alanı sabit kalacak; başlangıçta sol, sonda sağ ok `disabled` olacak.
- **Aktif Sekme**: Aktif sekmede mevcut kırmızı vurgu ve alt çizgi korunacak.
- **Kenar Geçişi**: Kaydırılabilir yönde hafif kenar geçişi kullanılacak; metin veya odak halkası kapatılmayacak.
- **Carousel Olmama Prensibi**: Otomatik kayan carousel veya sonsuz döngü kesinlikle olmayacak.

### 3.2. Görünür Sekme Sayısının Hesaplanması

Hesap viewport yerine **Overview’ın gerçek iç genişliğine** (`clientWidth`) dayanacak. Böylece geniş monitörde dar PageBuilder kolonuna yerleştirilen Overview da doğru çalışacak.

Başlangıç tasarım değerleri:

| Ölçü | Değer |
|---|---|
| Ok tıklama alanı | 44 × 44 px |
| Sekmeler ve kontrol alanları arasındaki boşluk | 8 px |
| Tercih edilen sekme minimum genişliği | Geniş componentte 160 px; 640 px altındaki componentte 120 px |
| Sekme minimum yüksekliği | 44 px |
| Uzun sekme etiketi | En fazla iki satır; tam metin erişilebilir ad olarak korunur |

Hesap sırası:

1. Ayarlar ve boş blok görünürlüğü uygulandıktan sonraki gerçek sekme sayısını al.
2. Oklar yokken bütün sekmelerin minimum genişlikle sığıp sığmadığını hesapla.
3. Sığıyorsa okları gizle; sekmeleri eşit dağıt (`flex: 1 1 0%`).
4. Sığmıyorsa iki okun ve boşluklarının genişliğini çıkar.
5. Kalan alana sığan tam sekme sayısını hesapla; en az bir sekme göster.
6. Sekme genişliğini bu sayıya göre eşitle.

Örneğin sekiz sekmeden üçü görünüyorsa ilk ok sonraki üçlü gruba ilerletecek. Son grupta kaydırma maksimum konumda duracak; gereksiz boş alan oluşmaması için önceki grubun bazı sekmeleri görünür kalabilecek.

Okların gösterilmesi ölçümü tekrar tekrar değiştirip titreme (layout thrashing / flicker) oluşturmayacak: taşma kararı, oklar çıkarılmış mevcut viewport’tan değil toplam kullanılabilir genişlikten hesaplanacak.

### 3.3. Kaydırma ve Etkileşim

- Kaydırma hedefi `ilk sekme genişliği × adet` yerine gerçek sekme başlangıç konumlarından (`offsetLeft` / `getBoundingClientRect`) hesaplanacak.
- Sağ/sol ok görünür grup kadar ilerleyecek.
- Son hedef geçerli kaydırma aralığına (`0` ile `maxScroll` arası) sınırlandırılacak.
- Native yatay scroll ve smooth davranışı kullanılacak; ek carousel kütüphanesi eklenmeyecek.
- Hızlı tekrar tıklamada hedef indeks takip edilecek (`_targetScroll`); yarım animasyon konumundan hesaplayarak sekme atlama oluşmayacak.
- Dokunma ve trackpad kaydırması çalışacak.
- Sayfanın dikey kaydırması yatay gezinmeye zorla çevrilmeyecek.
- Hareket azaltma tercihinde (`prefers-reduced-motion: reduce`) animasyon kapatılacak.

**Ok tıklaması aktif sekmeyi değiştirmez.** Kullanıcı başka sekmeyi seçtiğinde panel değişir ve seçilen sekme görünür alana alınır (`scrollTabIntoView`).

### 3.4. Şablon ve Yenileme Sözleşmesi

Gerçek plugin şablonuna şu öğeler eklenmiştir:

- `data-overview-track` kapsayıcısı.
- `data-overview-nav="prev|next"` düğmeleri.
- Sekmelerde `data-tab-key`.
- Her Overview örneğine özel tablist/panel kimlikleri (`$overviewId`).
- TR/EN/DE “Önceki sekmeler” (`prev_tabs`) ve “Sonraki sekmeler” (`next_tabs`) erişilebilir etiketleri.

Görünür sekme listesi ve başlangıçtaki aktif sekme bir kez hesaplanıp hem shell hem tabs şablonuna verilir. Böylece gizlenen boş bir sekme otomatik yenileme hedefi olarak kalmaz.

- Sekme seçildiğinde refresh URL’si (`hx-get`) ve panel hedefi (`hx-target`) birlikte güncellenir.
- Yalnızca okla gezinmek refresh hedefini değiştirmez.
- Gecikmiş eski yanıt yeni seçilen paneli ezmez.
- Daralt/aç (`data-overview-collapse`) işleminden sonra ölçüm yenilenir.
- Font yüklenmesi (`document.fonts.ready`), component resize (`ResizeObserver`) ve HTMX değişimi (`htmx:afterSwap`) sonrası durum güncellenir.
- Component kaldırıldığında (`htmx:beforeCleanupElement`) observer ve bekleyen animation frame temizlenir.
- Bir sayfadaki iki Overview bağımsız çalışır.
- Columns görünümü korunur.

JavaScript çalışmadığında sekme şeridi native yatay kaydırmayla erişilebilir kalır; gezinme düğmeleri çalışırmış gibi sunulmaz.

### 3.5. Klavye Davranışı

- Sağ/sol yön tuşları (`ArrowRight`, `ArrowLeft`) sekmeler arasında mevcut gezinmeyi sürdürür.
- `Home` ve `End` ilk/son sekmeye ulaşır.
- Klavyeyle seçilen sekme görünür alana alınır.
- Ok düğmeleri `button` niteliğindedir; `Enter`/`Space` ile çalışır.
- Odak halkası (`:focus-visible`) taşma kapsayıcısında kesilmez.
- Kaydırma sırasında odak gereksiz yere başka elemana taşınmaz.

---

## 4. Header: Tek Satırlı Menü ve Daha Dengeli Tasarım

### 4.1. Yerleşim

Üst bar dört açık alana ayrılmıştır:

```text
[Logo]   [Esnek arama alanı]   [Ana Sayfa · Kategoriler · Tartışmalar · Liderlik Tablosu]   [Tema · Hesap]
```

Alt şerit (`.mini-header`):

```text
[Popüler kategoriler: kategori bağlantıları…]                         [+ Yeni Konu Oluştur]
```

Menü ile hesap araçları aynı daralan grup içinde sıkıştırılmaz. Logo, arama, navigasyon ve hesap alanlarının genişlik sorumluluğu birbirinden ayrılmıştır.

### 4.2. “Ana Sayfa”nın Tek Satır Kalması

Bütün birincil menü öğelerinde:

- `white-space: nowrap !important; flex-shrink: 0;` uygulanır.
- Link ve ikonlar içerik genişliklerinin altına sıkışmaz.
- Linkler tek satır ve dikey ortalıdır (44 px asgari dokunma yüksekliği).
- Font küçültülerek veya “Ana Sayfa” metni yapay biçimde birleştirilerek çözüm aranmaz.
- Aynı kural “Liderlik Tablosu” ve diğer dillerdeki uzun karşılıklara da uygulanır.

Alan daraldığında öncelik sırası:

1. Arama alanı esneyerek küçülür (`min-width: 180px; max-width: 360px`).
2. Arama 180 px altına düşmek zorundaysa ikon düğmesine dönüşür (`#mobile-search-toggle`).
3. Menü ve hesap araçları hâlâ sığmıyorsa mevcut kompakt menü düzenine (`#mobile-menu-toggle`) geçilir.
4. Menü yazıları alt satıra düşmez veya kırpılarak kaybolmaz.

1200 px altı için kompakt düzen temeldir. Daha geniş ekranlarda uzun çeviri, kullanıcı adı veya ek navigasyon öğeleri nedeniyle alan yetmezse gerçek ölçüme dayanan kompakt durum uygulanır. Durum hesabı, saklanan navigasyonun doğal genişliğini de koruyarak açılıp kapanan bir ölçüm döngüsüne yol açmaz.

Kompakt düzen mevcut mobil menüyü kullanır; ikinci navigasyon listesi elle oluşturulmaz. Bütün bağlantılar mevcut header konfigürasyonundan gelmeye devam eder.

### 4.3. Görsel Düzenleme

| Öğe | Hedef |
|---|---|
| **Üst bar** | Masaüstünde 64 px, kompakt görünümde 60 px minimum yükseklik |
| **Ana hizalama** | Sayfa ve alt kategori şeridiyle aynı container kenarları |
| **Menü yazısı** | 13 px, orta/yarı kalın ağırlık, tek satır |
| **Menü etkileşim alanı** | En az 44 px yükseklik |
| **İkonlar** | Tutarlı boyut ve metinle aynı dikey merkez |
| **Aktif link** | Hafif kırmızı yüzey ve belirgin metin; hover’dan ayrılan görünüm |
| **Arama** | 40 px yüksekliğinde; 180–360 px aralığında esneyen alan |
| **Butonlar** | Tutarlı yükseklik, padding ve köşe yarıçapı |
| **Ayırıcılar** | İnce border; ağır gölge yerine hafif derinlik |
| **Animasyonlar** | Renk/arka plan/border için 140–180 ms; yerleşim animasyonu yok |

Kırmızı vurgu logo, aktif bağlantı ve birincil eylemlerde yoğunlaşır. Her menü öğesi ayrı bir buton kadar baskın görünmez.

Arama kısayolu input yazısıyla çakışmaz; sağ padding (42 px) ayrılır. Kısayol (`⌘K`) bir düğme olarak sunulur ve tıklanabilir durumdadır.

Misafir görünümünde “Giriş Yap” ikincil (`btn--ghost`), “Kayıt Ol” birincil (`btn--primary`) eylem olarak kalır. Üye görünümünde bildirim ve avatar alanı aynı dikey hizaya oturur. Uzun kullanıcı adı sınırlandırılır (`max-width: 120px; text-overflow: ellipsis;`); tam ad hesap menüsünde erişilebilir kalır.

### 4.4. Alt Kategori Şeridi ve Sticky Davranış

- Alt şerit (`.mini-header`) yaklaşık 48 px minimum yüksekliğinde, üst bara göre daha sakin bir yüzeydir.
- Kategori bağlantıları tek satır kalır (`white-space: nowrap`).
- Fazla kategori, kendi yatay alanında kaydırılabilir (`overflow-x: auto; scrollbar-width: none;`).
- “Yeni Konu Oluştur” düğmesi `flex-shrink: 0;` ile sabit kalır; kategori alanı bu düğmenin altına taşmaz.
- Tema renkleri mevcut tokenlardan gelir; light tema da doğrulanmıştır.
- Sticky davranışı mevcut ayarı izler (`.site-header--sticky`).
- Açılır hesap menüleri ve arama katmanı header’ın overflow kuralıyla kesilmez.
- Kullanıcıya ait kayıtlı PageBuilder header tasarımları yeniden yazılmaz; değişiklik varsayılan tema header’ına uygulanır.

---

## 5. Topluluk Üyeleri ve Avatar Kararının Güncellenmesi

### 5.1. Avatar ve Üye Görünümü Kesin Kararı

> **Topluluk üyeleri ve avatarlar:** Baş harf avatarları mevcut tasarımın korunacak parçalarındandır. Avatarların sayısı azaltılmayacak; mevcut gösterim adedi, sıralama ve “Tümünü gör” davranışı korunacak. İyileştirmeler hizalama, boşluk, renk kontrastı, klavye odağı ve erişilebilir kullanıcı adlarıyla sınırlı olacak. Dar ekranlarda avatarlar gizlenmek yerine yeni satırlara geçecek.

- **İnceleme Tablosundaki Hedef**: Mevcut avatar görünümünü ve sayısını koruyarak hizalama ve erişilebilirliği iyileştirmek.
- **Kaldırılan Öneriler**: Daha az avatar, baş harf avatarlarının sınırlı bilgi vermesi veya en fazla altı avatar gösterilmesi yönündeki öneriler kaldırılmıştır.
- **Baş Harf Avatarları**: Gerçek görseli bulunmayan üyeler için baş harf avatarları (`community-member__avatar--fallback`) korunur; aydınlık ve karanlık temada harf kontrastı (en az 4.5:1) garanti edilir.
- **Duyarlı Akış**: Dar ekranlarda veya mobil görünümde avatarlar kullanıcıyı kısıtlamayacak ve yatayda kaybolmayacak şekilde çok satırlı esnek ızgaraya (`flex-wrap: wrap`) açılır.
- **Tümünü Gör / Daha Az Göster**: Aktif üye widget'ındaki 6'dan fazla üyede çalışan toggle mekanizması (`data-members-toggle`) TR/EN/DE çoklu dil desteğiyle korunur.

---

## 6. Ana Sayfa, Konu Detayı ve Mobil Tasarım

### 6.1. Ana Sayfa Yerleşimi
- **Karşılama Kartı (Hero)**: Misafir kullanıcıda kısa başlık, topluluğa katıl ana butonu ve kategorileri keşfet bağlantısı; giriş yapan kullanıcıda tek satırlık kompakt kişisel karşılama.
- **Tartışma Listesi**: "Son tartışmalar" başlığı altında "Yeni", "Aktif", "Popüler" sekmeleri. Aktif listesinde aynı konunun mükerrer yer alması engellenir.
- **İstatistikler**: Masaüstünde yatay özet bant, mobil cihazlarda 2 × 2 kompakt kart düzeni.
- **Footer**: Masaüstünde dengeli bağlantı sütunları, mobilde kompakt gruplar; bülten aboneliği formu ve çoklu dil seçici taşma olmadan sunulur.

### 6.2. Konu Detay Sayfası (Thread Detail)
- **Tek Sütun Postbit Kart Standardı**: Eski geniş sol panel yerine, mesaj üstünde kompakt yazar başlığı (44 px avatar, kullanıcı adı, rozet, unvan, tarih ve kalıcı bağlantı).
- **Çözüm Vurgusu**: Kabul edilen çözümler belirgin kenarlık ve zümrüt yeşili onay ikonuyla kart içinde öne çıkarılır.
- **Taslak Güvenliği**: Yanıt yazma alanında istemci taraflı otomatik taslak saklama (kullanıcı ve konu bazında izole anahtar).

### 6.3. Mobil Gezinme
- **Mobil Çekmece Menüsü**: Soldan/sağdan açılan akıcı menü; klavye odağı (`focus trap`), `Escape` ile kapanma ve dokunmatik jest desteği.
- **Mobil Alt Gezinme Barı**: Ekranın en altına sabitlenen 56 px yüksekliğinde bar; Ana Sayfa, Arama, Yeni Konu, Bildirimler ve Profil kısayolları; iOS/Android güvenli alan payı (`env(safe-area-inset-bottom)`).

---

## 7. Uygulama Sırası ve Kod Düzeni

```mermaid
flowchart TD
    A1[Aşama 1: Gerçek Çıktıyla Başlangıç Doğrulaması] --> A2[Aşama 2: Overview Şablonu ve Gezinme]
    A2 --> A3[Aşama 3: Header Düzeni ve Nowrap]
    A3 --> A4[Aşama 4: Sorumluluklara Göre Sadeleştirme]
    A4 --> A5[Aşama 5: Build, Testler ve Yayın]
```

### Aşama 1 — Gerçek Çıktıyla Başlangıç Doğrulaması

- Kullanıcının ekran görüntüsüne karşılık gelen masaüstü görünüm yeniden üretildi.
- PHP’nin kaç sekme ürettiği ve kaçının görünür olduğu ayrı ölçüldü.
- Aktif tema override’ı ve yüklenen asset manifesti doğrulandı.
- Misafir/üye header ekranları incelendi.
- Mevcut değişiklikleri koruyarak ilgili HTML/CSS/JS farkları çıkarıldı.

**Çıkış:** Sorunun kaynak şablon, CSS ve yüklenen bundle düzeyinde tekrar üretilebilmesi sağlandı.

### Aşama 2 — Overview Şablonu ve Gezinme

- Eksik track/düğme/data nitelikleri gerçek şablona eklendi (`tabs.php`).
- Görünür sekme (`$visibleTabs`) ve aktif panel (`$activeTab`) hesabı `shell.php` üzerinde tekleştirildi.
- Grup hesabı ve gerçek konuma dayanan kaydırma (`overview.js`) uygulandı.
- Resize, collapse, font ve HTMX yaşam döngüsü tamamlandı.
- Sekme boyutlarını yöneten çakışan viewport/container kuralları kaldırıldı (`tabs.css`).

**Çıkış:** Aktif tüm sekmelere okla erişim; tıklamalar içerik seçimini kendiliğinden değiştirmiyor.

### Aşama 3 — Header Düzeni

- Navigasyon hesap araçlarından ayrıldı (`header-nav.php`).
- Tek satır (`white-space: nowrap !important;`) ve daralma öncelikleri uygulandı (`header.css`).
- Arama ve kompakt menü görünüm durumları CSS/JS arasında birleştirildi.
- Konu detayına özel header düzeltmesi ortak stile taşındı; `forum.css` yamaları temizlendi.
- Menü, arama, logo, hesap ve kategori şeridinin görsel ölçüleri eşitlendi.

**Çıkış:** Ana sayfa ve konu detayında tutarlı, taşmayan header elde edildi.

### Aşama 4 — Sorumluluklara Göre Sadeleştirme

- Overview gezinme/ölçüm kodu collapse ve veri yenileme kodundan ayrıldı.
- Overview sekme geometrisi tek CSS kaynağında tutuldu (`tabs.css`).
- Genel community stillerindeki tekrarlanan sekme kuralları temizlendi.
- Header CSS’i temel yerleşim, navigasyon/arama ve kompakt görünüm sorumluluklarına bölündü.
- Header JS’te genişlik ölçümü ile mevcut menü/dropdown yaşam döngüsü ayrı küçük işlevlerde tutuldu.
- Hedef 400, üst sınır 600 satır kuralı korundu (`header.css` 551 satır, `overview.js` 356 satır).
- Yeni backend API, veritabanı migration’ı veya yönetici ayarı gerekmedi. DOM sözleşmesi genişletildi; mevcut route ve plugin ayarları korundu.

### Aşama 5 — Build ve Yayın

- İlgili testlerden sonra asset build alındı (`npm run build`).
- Gerçek sayfa derlenmiş asset’lerle doğrulandı.
- Masaüstü ve mobil görüntüleri kontrol edildi.
- HTML, CSS, JS ve asset manifesti aynı sürümde senkronize edildi.

---

## 8. Test ve Kabul Kriterleri

### 8.1. Overview Test Kriterleri

- **0, 1, 2, 3, 6 ve 10 Görünür Sekme**: Farklı sekme sayılarının doğru render edilmesi.
- **Geniş ve Dar Alan**: Bütün sekmelerin sığdığı geniş alan ve yalnızca 1–3 sekmenin sığdığı dar kolonlarda hesap doğruluğu.
- **Ok Durumları**: İlk, orta ve son grup; hızlı tekrar tıklama; swipe sonrası ok durumları.
- **Kaydırma Yönü**: Sağ oka basınca yatay kayma; sol oka basınca geri dönüş.
- **Aktif Panel Korunması**: Ok tıklamasından sonra aktif panelin değişmemesi.
- **Varsayılan Sekme Konumu**: Varsayılan sekmenin son grupta olması durumu.
- **Boş Blok Yönetimi**: Boş blok gizleme sonrası geçerli aktif panel ve refresh hedefi.
- **Yaşam Döngüsü**: Resize, font yüklenmesi (`document.fonts.ready`), daralt/aç ve 200% zoom.
- **Erişilebilirlik ve Hareket**: Reduced motion ve JavaScript kapalı davranış.
- **Çoklu Örnek**: İki Overview örneği ve tekrarlı HTMX yenilemesi.
- **Gecikmiş Yanıt Koruması**: Gecikmiş refresh cevabının yanlış panele yazılmaması.

### 8.2. Header Test Kriterleri

- **Ekran Çözünürlükleri**: 360, 390, 768, 1024, 1200, 1280, 1440 ve 1920 px ekranlar.
- **Diller ve Durumlar**: TR/EN/DE; misafir, üye ve uzun kullanıcı adı senaryoları.
- **Genişlik Sınırları**: Ek navigasyon öğeleriyle gerçek genişlik sınırı.
- **Tek Satır Doğrulaması**: “Ana Sayfa” ve “Liderlik Tablosu” için tarayıcıda gerçek tek satır kontrolü.
- **Çakışma Önleme**: Arama, menü ve hesap alanları arasında çakışma olmaması.
- **Sayfa Bütünlüğü**: Ana sayfa ve konu detayında aynı header kuralları.
- **Etkileşim**: Light/dark tema, klavye odakları, Escape ve dropdown kullanımı.
- **Odak Yönetimi**: Menü modu değişince görünmeyen düğmede odak kalmaması.
- **Yatay Taşma**: Sayfa düzeyinde yatay scrollbar oluşmaması (`overflow-x: hidden` gerektirmeden doğal sığma).

### 8.3. Testlerin Gerçek Sorunu Yakalaması

- Frontend algoritma testleri korunmuştur; ayrıca PHP’nin gerçekten ürettiği HTML’de track, oklar ve sekme anahtarları doğrulanmaktadır.
- Tarayıcı testinde Overview bulunamazsa test sessizce atlanmaz; gerekli fixture eksikliği hata kabul edilir.
- JSDOM testleri kaydırma hesabı ve yaşam döngüsünü; Playwright testleri gerçek genişlik, görünürlük, satır kırılması ve animasyon sonundaki konumu doğrular.

**Tamamlanma Koşulu:** Masaüstünde hiçbir etkin Overview sekmesi erişilemez kalmıyor; oklar yalnızca gerektiğinde görünüyor; header etiketleri tek satır kalıyor; arama ve hesap işlevleri korunarak iki şerit daha dengeli görünüyor.

---

## 9. Uygulama ve Doğrulama Durum Özeti

| Faz | Yapılan İşlemler | Doğrulama & Test Durumu |
|---|---|---|
| **Aşama 1: Analiz ve Doğrulama** | Gerçek PHP şablonu ile JS etkileşim kodu arasındaki sözleşme farkları tespit edildi. Eklenti şablonunda eksik olan track kapsayıcısı, gezinme butonları ve `data-tab-key` nitelikleri belirlendi. | Sözleşme analizi tamamlandı, gereksinimler netleştirildi. |
| **Aşama 2: Overview Şablonu ve JS Gezinme** | `tabs.php`, `shell.php`, `overview.js` ve `tabs.css` güncellendi. `visibleTabs` tekilleştirildi, `_targetScroll` ile ardışık tıklama koruması ve `getTabOffset` konum hesabı eklendi. | `overview-tabs.test.js` (8/8 test passed) |
| **Aşama 3: Header Tek Satır ve 4 Bölge** | `header-nav.php`, `header.css` güncellendi. Menü öğelerine `white-space: nowrap !important;` ve 44 px dokunma yüksekliği verildi. Arama esnemesi (180–360 px) ve daralma öncelikleri bağlandı. | `header-lifecycle.test.js` (5/5 test passed), Playwright E2E passed |
| **Aşama 4: Topluluk Avatarları ve Sadeleştirme** | Avatar azaltma/kesme önerileri kaldırıldı. Baş harf avatarları korundu. Mobilde `flex-wrap: wrap` ile yeni satıra geçiş sağlandı. "Tümünü gör" toggle mekanizması korundu. | `ActiveMembersComponentTest.php` (5/5 test passed), `community-members.test.js` (4/4 test passed) |
| **Aşama 5: Build, Testler ve Yayın** | Tüm frontend unit testleri (173/173 test), PHPUnit testleri (2,196 test), E2E testleri ve Vite asset build başarıyla çalıştırıldı. | %100 Yeşil, Sıfır Hata |
