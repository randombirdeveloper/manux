# Ana sayfa tasarım geliştirme planı

Tarih: 2026-09-10. Durum: Plan hazır; tasarım uygulaması başlamadı.

Başlangıç commit'i: `08c2eb2` — `chore: checkpoint current forum work before homepage redesign`.

Amaç: Koyu tema ve kırmızı marka rengini koruyarak tartışmaları öne çıkarmak, mobil sayfayı kısaltmak ve katılım eylemlerini görünür hale getirmek. Kullanıcının kabul ettiği sekiz tasarım önerisinin tamamı bu kapsamdadır.

Başlangıç commit'i mevcut kaynak, test, çeviri ve derleme değişikliklerini kaydeder. `scratch/` ve `tests/artifacts/` yerelde korunmuştur, commit kapsamında değildir. Bu kayıt veritabanı yedeği değildir. Mevcut değişikliklerde boşluk uyarıları görülmüştür; başlangıç durumunu aynen korumak için bu aşamada düzeltilmemiştir. Önceki test sonuçları bu oturumda yeniden doğrulanmamıştır.

## Hedef görünüm

| Alan | Masaüstü | Mobil |
| --- | --- | --- |
| Karşılama | Kısa başlık, açıklama, ana eylem ve küçük keşfet bağlantısı | Kompakt alan; tek ana buton ve metin bağlantısı |
| Giriş yapan kullanıcı | Kısa kişisel karşılama | Büyük karşılama kartı yerine tek kompakt satır |
| Ana içerik | Yaklaşık 70/30 iki sütun; tartışmalar ve yan sütun aynı üst hizada | Tek sütun; tartışmalar kategorilerden önce |
| Tartışmalar | Son tartışmalar başlığı; Yeni / Aktif / Popüler | Kaydırma gerektirmeyen üç sekme; görünür + Yeni konu |
| Kategoriler | Ana sütunda kategori listesi; yan sütunda kısa keşif bağlantıları | Tartışmaların altında sade liste |
| Topluluk bilgileri | Yan sütunda kısa duyuru ve üye özeti | Kategorilerden sonra duyuru, tek sıra üye özeti |
| İstatistik | Kompakt yatay özet | 2×2 küçük kart düzeni |
| Alt alan | Dengeli sütunlar | Kompakt bağlantı grupları, işlevsel bülten ve dil seçimi |

Masaüstü için başlangıç kırılımı 1024 px; altındaki genişlikler tek sütun. Mobil akış: üst menü → kısa karşılama → tartışmalar → kategoriler → duyuru → üyeler → istatistik → footer. Görsel sıralama, klavye ve ekran okuyucu sırasıyla uyumlu olacak.

## 1. Yerleşim ve Page Builder uyumu

- Aktif ana sayfa düzeninin kayıtlı mı varsayılan mı olduğu uygulama başında belirlenir; tenant, tema ve layout revision bilgileri kaydedilir. Kayıtlı düzen değişecekse mevcut JSON dışa aktarılır ve revizyon alınır.
- Varsayılan ana sayfa; karşılama ve altında ana/yan sütun olacak biçimde düzenlenir. Tartışma alanı ile duyuru/üye alanı aynı satırda başlar. Kategori listesi ana sütunda tartışmaların ardından gelir.
- Mevcut ana sayfaya yeni düzen, Page Builder'ın kaydetme/yayımlama ve revizyon mekanizmasıyla uygulanır. Özel widget içerikleri ve yöneticinin tanımladığı metinler korunur; diğer tenant düzenlerine toplu değişiklik yapılmaz.
- Renderer'ın istatistikleri alttaki bölüme taşıyan mevcut davranışı yeni yapıyla uyumlu hale getirilir. Overview otomatik yerleşimi ile açıkça eklenmiş widget aynı anda iki liste üretmez.
- Overview kapalıyken forumun mevcut konu listesi bileşeni ana içeriği sunar.

Başlıca dosyalar: `app/Modules/Experience/Infrastructure/Persistence/DatabasePageLayoutRepository.php`, `app/View/PageBuilder/PageBuilderRenderer.php`, `app/View/PageBuilder/LayoutManager.php`, `themes/default/assets/css/layout.css`.

Tamamlanma ölçütü: Hem varsayılan hem kayıtlı ana sayfada doğru sıra; tek tartışma listesi ve tek istatistik alanı; özel düzenin revizyondan geri getirilebilmesi.

## 2. Karşılama ve katılım eylemleri

- Varsayılan başlık “Topluluğun gündemine katıl”; kısa açıklama, “Topluluğa katıl” ana butonu ve “Kategorileri keşfet” metin bağlantısı kullanılır. Masaüstü illüstrasyonu dengeli boyutta kalır, mobilde gizlenir.
- Giriş yapan kullanıcıda güvenilir oturum kimliğiyle kompakt karşılama gösterilir; kullanıcı adının eksikliği misafir görünümüne dönmeye yol açmaz.
- Tartışma başlığının yanında mobilde de görünen “+ Yeni konu” eklenir. Üye mevcut konu oluşturma rotasına, misafir mevcut giriş ve dönüş akışına yönlendirilir; yetki kontrolü korunur.
- Header'daki giriş/kayıt ve mobil menü kontrolleri dar ekranda taşmadan kullanılabilir kalır. Yeni konu butonu tema özelleştiriciyle çakışan sabit bir düğmeye dönüştürülmez.

Başlıca dosyalar: `app/View/Components/HeroComponent.php`, `app/Plugins/ForumOverviewPlugin/Resources/views/public/shell.php`, `themes/default/partials/header.php`, `themes/default/partials/header-mobile-menu.php`, `themes/default/assets/css/community.css`, `themes/default/assets/css/layout.css`.

Tamamlanma ölçütü: Misafir ve üye görünümü farklı; mobilde ikinci büyük hero butonu yok; yeni konu eylemi görünür ve doğru hedefe gider.

## 3. Tartışma sekmeleri ve konu satırları

- Ana sayfa başlığı “Son tartışmalar”; sekmeler “Yeni”, “Aktif”, “Popüler” olur. Ana sayfaya özel görünüm ayarları kullanılarak eklentinin diğer sayfalardaki yönetilebilir blokları korunur.
- Yeni: konu oluşturma zamanına göre en yeni konular. Aktif: görünür son ileti veya konu oluşturma zamanına göre sıralanan, her konunun bir kez yer aldığı liste. Popüler: mevcut yapılandırılabilir dönem içinde yanıt sayısına göre konular.
- Mevcut `recent_replies` yanıt satırları döndürdüğünden yalnız etiket değiştirilmez. Aktif konu sorgusu eklentinin query portu ve veri servisi üzerinden eklenir; yetki, tenant ve kategori filtreleri ile önbellek ayrımı korunur.
- Yeni üyeler üye özetine, en çok mesaj yazanlar ve itibar liderleri liderlik sayfasına, toplamlar istatistik bölümüne yönlendirilir. Görüntülenme sayıları konu metadatasında kalır.
- Başlıklar mobilde iki satıra kadar gösterilir; yazar/kategori/tarih ikinci önceliktedir. Yanıt sayısı belirgin, görüntülenme sayısı daha sakindir. Uzun başlıklar, uzun kullanıcı adları ve boş listeler ele alınır.
- Avatarsız kullanıcılar için kimliğe göre kararlı, dengeli bir renk paleti kullanılır; gerçek avatarlar korunur. Renk tek başına durum veya rol anlamı taşımaz.
- Sekmelerin mevcut ARIA ilişkileri ve klavye dolaşımı korunur; HTMX/SPA ile içerik yenilendiğinde olaylar çoğalmaz.

Başlıca dosyalar: `app/Plugins/ForumOverviewPlugin/Components/ForumOverviewComponent.php`, `DTO/OverviewSettings.php`, eklentinin `Enums/OverviewBlock.php`, query portu, `Infrastructure/Persistence/DatabaseOverviewQueryPort.php`, `Infrastructure/Services/OverviewDataService.php`, `Infrastructure/Services/DefaultOverviewAvatarProvider.php`, `Resources/views/public/tabs.php`, `Resources/views/partials/topic_row.php`, `themes/default/assets/js/core/overview.js`, `themes/default/assets/css/overview.css`.

Tamamlanma ölçütü: Üç sekme mobilde sığar; Aktif listesinde aynı konu tekrarlanmaz; sıralama etiketlerle tutarlıdır; erişilemeyen konular görünmez.

## 4. Kategori, duyuru, üyeler ve istatistik

- Kategori alanındaki iç içe kartlar azaltılır; ikon, isim, kısa açıklama ve kompakt sayaç düzeni kurulur. Gereksiz çerçeveler yerine boşluk ve ince ayırıcılar kullanılır.
- Duyuru kısa tutulur; uzun içerik erişilebilir bir genişletme kontrolüyle tamamına açılır.
- Mobil üye alanı tek avatar sırasına iner. “Tümünü gör” gerçek bir üye dizini rotası varsa oraya gider; yoksa aynı bileşende genişletme kontrolü olur. Ölü bağlantı eklenmez.
- Mevcut `ActiveMembersComponent` çevrimiçi kişileri değil, `is_active` hesaplarını listeliyor. Kaynak değişmedikçe başlık “Topluluk üyeleri” olur; gösterilen avatar sayısı toplam veya çevrimiçi üye sayısı gibi sunulmaz.
- İstatistikler mobilde 2×2 düzene alınır. Son kaydolan üyenin parlama/özel çerçevesi kaldırılır; uzun adlar ve büyük sayılar taşmaz.

Başlıca dosyalar: `app/View/Components/Forum/CategoryListComponent.php`, `AnnouncementComponent.php`, `ActiveMembersComponent.php`, `ForumStatsComponent.php`, `themes/default/partials/forum-statistics.php`, `themes/default/assets/css/community.css`, `themes/default/assets/css/forum.css`, `themes/default/assets/css/sidebar.css`.

Tamamlanma ölçütü: Mobilde tek sıra üye özeti ve 2×2 istatistik; açık veri anlamları; kategori bağlantıları ve genişletmeler çalışır.

## 5. Görsel sistem, tipografi ve metinler

- Ana sayfa başlıkları ve boşlukları tutarlı ölçeğe bağlanır. Konu başlıkları için 16–18 px, yardımcı metinler için 13–14 px başlangıç değeri kullanılır; gerçek cihaz görünümüne göre ayarlanır.
- İkincil metin kontrastı güçlendirilir. Kırmızı ana eylem, seçili sekme ve önemli bildirimlerde yoğunlaşır; yardımcı ikonlar nötrleşir. Kart içinde tekrar eden ikon kutuları ve çerçeveler azaltılır.
- Normal metin için en az 4.5:1 kontrast ve etkileşimli hedeflerde en az 44×44 px proje hedefi doğrulanır. Odak görünürlüğü, yüzde 200 yakınlaştırma ve azaltılmış hareket tercihi kontrol edilir.
- “Forum Overview”, “2 Kategoriler”, “1 Konular” gibi ifadeler düzeltilir. Türkçede sayılardan sonra “kategori”, “konu”, “yanıt” kullanılır; EN/DE çoğul kuralları kendi dil yapısıyla uygulanır.
- Yeni başlık, buton, boş durum, tooltip ve aria-label önce ilgili modül/eklenti TR/EN/DE kataloglarına eklenir. Yönetici tarafından girilmiş özel metinler otomatik çeviriyle değiştirilmez.
- Açık tema ve mevcut vurgu rengi seçenekleri de korunur. Ana sayfa değişiklikleri bileşen kapsamıyla sınırlanır; ortak token değişirse diğer ekranlar kontrol edilir.

Başlıca dosyalar: `themes/default/assets/css/tokens.css`, `base.css`, `components.css`, `overview.css`, `community.css`; Experience modülünün ve Forum Overview eklentisinin `Resources/lang/{tr,en,de}` katalogları.

Tamamlanma ölçütü: Türkçe arayüzde karışık dil ve hatalı sayaç metni yok; katalog anahtar/placeholder eşliği sağlanır; karanlık/açık modda metinler okunur.

## 6. Footer ve son mobil düzenlemeler

- Mobilde marka açıklaması kısalır, hızlı bağlantılar kompakt gruplanır; sosyal bağlantılar ve dil seçimi gereksiz dikey boşluk oluşturmaz.
- Bülten formu çalışır durumda kalır; dar ekranda giriş alanı ve buton taşmaz. Mevcut SweetAlert2/dataset bildirim akışı korunur.
- Tema özelleştirici, başa dön ve yeni konu kontrollerinin çakışmadığı doğrulanır. Mobil arama menüden kolay erişilebilir kalır.

Başlıca dosyalar: `themes/default/partials/footer-content.php`, `footer.php`, `language-switcher.php`, `themes/default/assets/css/layout.css`, `components.css`.

Tamamlanma ölçütü: Aynı içerik ve ekran ölçüsünde başlangıca göre daha kısa mobil sayfa; footer eylemlerinde işlev kaybı yok.

## 7. Doğrulama ve teslim

- Uygulama öncesi aynı veriyle masaüstü/mobil tam sayfa görüntüleri, ilk konu satırının dikey konumu ve toplam sayfa yüksekliği kaydedilir; sonrası bunlarla karşılaştırılır. İlk tartışmaya erişim ve yardımcı alanların kapladığı yükseklik iyileşmelidir.
- 320, 390, 587, 768, 1024, 1440 ve 1920 px genişliklerde yatay taşma kontrol edilir. Misafir/üye, TR/EN/DE, açık/koyu tema, boş/dolu liste ve uzun içerik senaryoları kapsanır.
- Mevcut PHPUnit Overview ayar/bileşen/avatar testleri ve Page Builder entegrasyon testleri güncellenir. Aktif liste için tekilleştirme, sıralama ve görünürlük; kayıtlı düzen için çift widget ve revizyon davranışı test edilir.
- `tests/E2E/pages/home.spec.js` ve `tests/E2E/theme-audit.spec.js` üzerinden sekmeler, yeni konu, kategori, üye genişletme, footer ve reflow doğrulanır. Aynı davranışı yalnız HTML kopyalayarak sınayan testler eklenmez.
- İlgili testler sonrası `npm run build`, `npm run test:js`, PHPUnit, çeviri/mimari kontroller ve PHPStan çalıştırılır. Playwright uygun test veritabanında çalıştırılır; mevcut kullanıcı verileri sıfırlanmaz. Güncel sonuçlar raporlanır.
- Strict CSP, manifest üzerinden asset çözümleme, forumun Tailwind bağımsızlığı ve mevcut CSS gzip 50 kB bütçesi korunur. Derleme çıktıları kaynaklarla birlikte güncellenir.
- Önce/sonra görüntüleri ve her aşamanın kontrol sonuçları teslim edilir. CHANGELOG ve proje hafızası gerçek değişikliklerle güncellenir. Aşamalar ayrı commit'lerle kaydedilir.

Uygulama sırası: 1 → 2 → 3 → 4 → 5 → 6 → 7. Çeviri anahtarları ilgili aşamada kullanıcıya görünen koddan önce eklenir. Yayımlanmış migration dosyaları değiştirilmez; gerekiyorsa yeni migration kullanılır.

Geri alma: Kod değişiklikleri ilgili uygulama commit'lerinin revert edilmesiyle; kayıtlı ana sayfa düzeni Page Builder revizyonu veya dışa aktarılan JSON ile geri alınır. `08c2eb2` kaynak kod için başlangıç referansıdır.
