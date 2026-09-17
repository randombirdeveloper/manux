# TestSprite ile Tüm Ürün İçin Kapsamlı Kullanıcı Deneyimi Test Planı

## 1. Yönetici Özeti ve Amaç

Bu doküman; Manux Forum platformu ve platforma bağlı 48 eklentinin tamamında ziyaretçi, üye, moderatör, yönetici ve süper yönetici rollerinin gerçekleştirdiği tüm kullanıcı yolculuklarını; başarılı akışlar, hata durumları, yetki sınırları, mobil kullanım ve erişilebilirlik boyutlarında doğrulayan, tekrar çalıştırılabilir ve izlenebilir bir test sisteminin mimarisini ve yürütme yönergesini tanımlar.

Platformun güvenilirliği, yalnızca teknik API yanıt kodlarıyla (HTTP 200) veya basit sayfa yüklemeleriyle sınırlı değildir. Gerçek kullanıcı deneyimi; veri tutarlılığı, oturum güvenliği, çift tıklama ve ağ kesintisi koruması, çoklu dil ve saat dilimi adaptasyonu, mobil dokunmatik tepkiler ve yardımcı teknolojilerle (ekran okuyucular) etkileşim gibi uçtan uca senaryolarla garanti altına alınır.

### Temel İlkeler ve Kapsam Sınırları
1. **Tam Kapsam:** Çekirdek forum özellikleri, yönetim paneli, moderasyon araçları ve tüm eklentiler kapsam dahilindedir.
2. **Kural Temelli Envanter:** Test sayısı yapay bir kota ile sınırlandırılmaz; sistemdeki gerçek ekran, işlem, rol ve durum kombinasyonlarının oluşturduğu matristen türetilir.
3. **Ürün Koduna Dokunmama İlkesi:** Test yürütümü sırasında tespit edilen ürün hataları, test beklentileri gevşetilmeden veya ürün kodu değiştirilmeden, somut kanıtlarıyla (ekran görüntüsü, konsol logları, ağ trafiği, hata kodları) hata günlüğüne (`testsprite_tests/ux-bug-backlog.md`) kaydedilir.
4. **İzole ve Tekrarlanabilir Ortam:** Testler, üretim benzeri derlenmiş varlıklarla çalışan yerel sunucu (`http://localhost:8080`), MariaDB ve Mailpit ortamında yürütülür.
5. **Çift Doğrulama:** Otomasyon testlerinin yanında, gerçek kullanıcılar ve moderatörlerle yürütülecek yapılandırılmış insan değerlendirmesi test sisteminin ayrılmaz bir parçasıdır.

---

## 2. Test Envanteri ve İzlenebilirlik Mimarisi

Sistemdeki her özellik ve rota 4 durumdan biriyle etiketlenir:
- **Uygulanmış (Implemented):** Kodda karşılığı bulunan ve aktif olarak çalışması beklenen akışlar.
- **Kısmen Uygulanmış (Partially Implemented):** Arayüzü veya arka planı hazır olan fakat belirli durumları henüz tamamlanmamış akışlar.
- **Kapalı Özellik (Disabled Feature):** Eklenti veya sistem ayarı ile devre dışı bırakılmış, kapalıyken doğru 404/erişim engeli vermesi beklenen akışlar.
- **Henüz Uygulanmamış (Not Implemented):** Yol haritasında planlanan ancak henüz kod tabanında bulunmayan özellikler.

### İzlenebilirlik Zinciri
Tüm kalite süreci birbiriyle bağlantılı dört temel dosya üzerinden yönetilir:

```
[İş ve Ürün Gereksinimi]
           │
           ▼
[testsprite_tests/ux-coverage-matrix.json]  <──>  [Rota Kataloğu & 48 Eklenti]
           │
           ▼
[testsprite_tests/ux-test-catalog.json]     (Ana Katalog: UX-<alan>-<no>)
      ┌────┴──────────────────────────┐
      ▼                               ▼
[TestSprite Frontend & Backend Planları]   [İnsan Değerlendirmesi Yönergeleri]
      │                               │
      ▼                               ▼
[Otomasyon Yürütme & Kanıtlar]             [Görev Başarı & Kolaylık Puanları]
      │                               │
      └──────────────┬────────────────┘
                     ▼
       [testsprite_tests/ux-bug-backlog.md]
```

---

## 3. Senaryo Sözleşmesi ve Zorunlu Alanlar

Katalogdaki her senaryo benzersiz bir `UX-<alan>-<numara>` kimliğine sahiptir (örneğin `UX-AUTH-001`, `UX-THREAD-003`, `UX-MOD-005`).

| Alan Adı | Tip | Tanım ve Zorunlu İçerik |
|---|---|---|
| `id` | String | Benzersiz senaryo kimliği (`UX-<alan>-<numara>`) |
| `requirement` | String | Kaynak iş gereksinimi ve kullanıcı açısından beklenen somut sonuç |
| `priority` | String | `P0` (Kritik güvenlik, veri kaybı, oturum), `P1` (Ana işlevler), `P2` (İkincil/görsel davranış) |
| `context` | Object | Rol, tenant (A/B), özellik profili, dil (TR/EN/DE), saat dilimi, tarayıcı, ekran çözünürlüğü |
| `preconditions` | Array | İhtiyaç duyulan test hesapları, kategori/konu kayıtları, izinler ve veri tabanı durumu |
| `steps` | Array | Kullanıcının gerçekleştireceği ardışık ve tekrarlanabilir adımlar |
| `verification` | Array | Sayfa üzerindeki görsel sonuç, DOM durumu, F5 sonrası kalıcılık, yan etkiler, diğer kullanıcının ekranı |
| `cleanup` | Array | Test sonrasında oluşturulan verilerin temizlenmesi ve ayarların varsayılana döndürülmesi |
| `evidence` | Object | Çalıştırma kimliği, ekran görüntüsü dosya yolu, ağ/konsol kaydı, sonuç durumu |

---

## 4. İzole Test Ortamı ve Altyapı Standartları

1. **Sunucu ve Servisler:**
   - Web Sunucusu: Nginx + PHP 8.3 FPM (`http://localhost:8080`), derlenmiş CSS/JS varlıklarıyla (`build/`).
   - Veritabanı: MariaDB (`manux` test şeması), utf8mb4 karakter seti.
   - E-posta Sunucusu: Mailpit (`http://localhost:8025`), SMTP port 1025.
   - Önbellek ve Kuyruk: Senkron (`sync`) ve Redis modları izole anahtarlarla çalıştırılır.
2. **Roller ve Test Hesapları:**
   - **Ziyaretçi (Guest):** Oturumu olmayan anonim kullanıcı.
   - **Doğrulanmamış Üye (Unverified):** Kayıt olmuş ancak e-postasını onaylamamış hesap.
   - **Üye A (`ahmet_yilmaz` / ID: 4):** Standart kullanıcı yetkilerine sahip ana test hesabı.
   - **Üye B (`user1` / ID: 5):** İkili etkileşimleri, engellemeleri ve çoklu kullanıcı senaryolarını test eden bağımsız hesap.
   - **Kısıtlanmış / Yasaklı Üye (`demo` / ID: 3):** Cezalı veya kısıtlı yetkili hesap.
   - **Kategori Moderatörü:** Yalnızca belirlenen kategori üzerinde yetkili moderatör.
   - **Global Moderatör (`moderator` / ID: 2):** Tüm forum genelinde moderasyon yetkisi olan hesap.
   - **Editör:** Bilgi bankası ve içerik düzenleme yetkilerine sahip hesap.
   - **Yönetici (`admin` / ID: 1):** Sistem ayarları ve kullanıcı yönetim yetkilerine sahip hesap.
   - **Süper Yönetici:** Tüm yetkileri elinde bulunduran en üst düzey hesap.
3. **Çoklu Tenant İzolasyonu:**
   - Sistem Tenant A ve Tenant B olmak üzere iki sanal tenant bağlamında test edilir.
   - Bir tenant üzerinde yapılan ayar değişikliği, özel mesaj veya içerik diğer tenant oturumlarında kesinlikle görünmez.
4. **Veri Kümeleri:**
   - Boş veri kümesi (Empty state doğrulamaları).
   - Normal veri kümesi (Standart forum akışları).
   - Yoğun veri kümesi (En az 3 sayfa dolduran sayfalama ve performans testleri).
   - Sınır durum veri kümesi (Aşırı uzun metinler, Unicode/Türkçe karakterler, özel semboller).

---

## 5. Zorunlu 24 Kullanıcı Deneyimi Test Paketi

### 1. `UX-NAV`: İlk Ziyaret ve Gezinme
- **UX-NAV-001 (P0):** Ana sayfa ilk yüklemesi, logo, ana menü öğeleri ve kategori listesinin DOM stabilitesi.
- **UX-NAV-002 (P1):** Kategori ağacında derin gezinme ve hiyerarşik breadcrumb doğruluğu.
- **UX-NAV-003 (P1):** Tarayıcı Geri/İleri butonları ile geçmişte gezinme ve kaydırma (scroll) pozisyonunun korunması.
- **UX-NAV-004 (P1):** Doğrudan derin bağlantıyla (deep link) bir konuya gidildiğinde sayfa yapısının eksiksiz yüklenmesi.
- **UX-NAV-005 (P1):** Sayfa F5 ile yenilendiğinde aktif menü ve gezinme durumunun kaybolmaması.
- **UX-NAV-006 (P0):** Var olmayan rotada 404 sayfasının gösterilmesi ve "Ana Sayfaya Dön" ile güvenli çıkış.
- **UX-NAV-007 (P0):** Yetkisiz rotada 403 sayfasının gösterilmesi ve kullanıcıyı çıkmaza sokmayan navigasyon.

### 2. `UX-GUEST`: Ziyaretçi Deneyimi
- **UX-GUEST-001 (P1):** Misafir kullanıcının halka açık kategorileri ve konuları takma ad olmadan okuyabilmesi.
- **UX-GUEST-002 (P0):** Giriş gerektiren bir aksiyona (yanıt yazma, beğeni, profil) tıklandığında `return_to` parametresiyle giriş ekranına yönlendirme.
- **UX-GUEST-003 (P0):** Giriş yapıldıktan sonra kullanıcının başladığı sayfaya/aksiyona otomatik geri dönmesi.
- **UX-GUEST-004 (P0):** Gizli, özel veya kısıtlı kategorilerin misafir kullanıcılara tamamen kapalı olması.
- **UX-GUEST-005 (P1):** Yetişkin/hassas içerikli konuların misafir kullanıcılara sansürlü veya uyarı ekranıyla sunulması (`AdultContentPlugin`).

### 3. `UX-REG`: Kayıt ve Doğrulama
- **UX-REG-001 (P0):** Standart kayıt formunun geçerli bilgilerle eksiksiz doldurulması ve başarılı kayıt oluşturulması.
- **UX-REG-002 (P1):** Çok adımlı kayıtta önceki adıma dönüldüğünde girilen verilerin form alanlarında korunması.
- **UX-REG-003 (P0):** Zayıf veya kurallara uymayan şifre girildiğinde anlık doğrulama hatalarının açıkça gösterilmesi.
- **UX-REG-004 (P0):** Kayıtlı bir e-posta veya kullanıcı adı girildiğinde mükerrerlik uyarısı verilmesi.
- **UX-REG-005 (P0):** Kayıt sonrası doğrulama e-postasının Mailpit kutusuna düşmesi ve onay linkine tıklanarak hesabın aktifleşmesi.
- **UX-REG-006 (P1):** Süresi dolmuş veya önceden kullanılmış doğrulama linkine tıklandığında bilgilendirici hata ekranı verilmesi.
- **UX-REG-007 (P1):** Doğrulama e-postasını yeniden gönder butonunun rate-limit kurallarına uygun çalışması.
- **UX-REG-008 (P0):** Yönetimden kayıtlar kapatıldığında kayıt sayfasının bilgilendirici mesajla formu gizlemesi.

### 4. `UX-AUTH`: Giriş ve Hesap Kurtarma
- **UX-AUTH-001 (P0):** Kullanıcı adı veya e-posta ve doğru şifre ile başarılı oturum açma.
- **UX-AUTH-002 (P0):** Hatalı şifre denemesinde alan temizlenmeden anlaşılır hata mesajı gösterilmesi.
- **UX-AUTH-003 (P1):** "Beni Hatırla" seçildiğinde tarayıcı kapansa dahi oturum çerezinin korunması.
- **UX-AUTH-004 (P0):** Çıkış yapıldığında oturum çerezinin ve oturum kaydının sunucuda geçersiz kılınması.
- **UX-AUTH-005 (P0):** Şifre sıfırlama talebi gönderme, sıfırlama bağlantısını e-postadan açma ve yeni şifre belirleme.
- **UX-AUTH-006 (P0):** 2FA etkin hesaba girişte TOTP kod ekranının gelmesi ve doğru kodla erişim verilmesi (`TwoFactorAuthPlugin`).
- **UX-AUTH-007 (P1):** Cihaz kaybı durumunda acil durum kurtarma kodlarıyla hesaba erişilebilmesi.
- **UX-AUTH-008 (P1):** Aktif oturumlar listesinde diğer cihaz oturumlarını uzaktan sonlandırma.
- **UX-AUTH-009 (P1):** Uzun süre açık kalan formda oturum zaman aşımına uğradığında verilerin kaybolmadan yeniden giriş istenmesi.

### 5. `UX-HOME`: Ana Sayfa ve Keşif
- **UX-HOME-001 (P1):** Topluluk ve Senin İçin sekmeleri arasında akıcı geçiş ve sekme tercihinin tarayıcıda hatırlanması.
- **UX-HOME-002 (P1):** Overview sekmelerinde filtreleme (Son Konular, Trendler, Popüler, Yanıtsızlar).
- **UX-HOME-003 (P1):** Sonsuz kaydırma veya sayfalama sırasında kart tekilleştirme (aynı konunun mükerrer basılmaması).
- **UX-HOME-004 (P2):** Hiç konu olmayan bir kategoride görsel açıdan zengin boş durum (Empty State) gösterimi.
- **UX-HOME-005 (P1):** Okunmuş ve okunmamış konuların görsel olarak belirgin şekilde ayrışması.
- **UX-HOME-006 (P1):** Engellenen kullanıcılara ait konuların ana sayfa akışından otomatik olarak filtrelenmesi.

### 6. `UX-THREAD`: Kategori ve Konu Okuma
- **UX-THREAD-001 (P1):** Alt kategori listelemesi ve her kategorinin sayaç (konu, mesaj) doğruluğu.
- **UX-THREAD-002 (P1):** Kilitli, sabitlenmiş (pinned) ve çözüme kavuşmuş konuların uygun rozetlerle gösterilmesi.
- **UX-THREAD-003 (P1):** En az 3 sayfalık yoğun konuda sayfalandırma butonları ile ileri/geri gezinme.
- **UX-THREAD-004 (P1):** "İlk Okunmamış Mesaja Git" butonu ile doğrudan ilgili mesaja kaydırma.
- **UX-THREAD-005 (P1):** Mesaj ankor bağlantısına (`#post-123`) doğrudan tıklandığında hedeflenen mesajın vurgulanması.
- **UX-THREAD-006 (P2):** Aşırı uzun başlıklar, kod blokları ve tabloların sayfa taşması (overflow) yaratmadan zarifçe kırılması.

### 7. `UX-SEARCH`: Arama
- **UX-SEARCH-001 (P0):** Ana arama kutusuna yazıldığında canlı arama önerilerinin (instant suggestions) gecikmesiz açılması.
- **UX-SEARCH-002 (P1):** Canlı önerilerde klavye yukarı/aşağı ok tuşları ve Enter ile seçim yapılabilmesi.
- **UX-SEARCH-003 (P1):** Kategori, yazar, tarih ve etiket filtreleri birleştirilerek arama yapılması.
- **UX-SEARCH-004 (P1):** Arama parametrelerinin URL'ye yansıması ve URL kopyalanıp paylaşıldığında aynı sonucun açılması.
- **UX-SEARCH-005 (P1):** Türkçe özel karakterlerle (ç, ğ, ı, ö, ş, ü, İ) yapılan aramalarda doğru eşleşme sağlanması.
- **UX-SEARCH-006 (P1):** Eşleşme bulunamadığında kullanıcıya arama ipuçları sunan boş sonuç ekranı verilmesi.
- **UX-SEARCH-007 (P1):** Çok hızlı yazıldığında (fast typing) eski gecikmeli yanıtların yeni yanıtı ezmesini önleyen yarış durumu (race condition) koruması.

### 8. `UX-EDITOR`: Konu Oluşturma ve Editör
- **UX-EDITOR-001 (P0):** Zorunlu alanlar (başlık, kategori, içerik) eksiksiz girildiğinde konunun başarıyla yayınlanması.
- **UX-EDITOR-002 (P1):** Konu öneki (Prefix) ve etiketlerin (Tags) seçilip konuya eklenmesi (`TopicTemplatesPlugin`).
- **UX-EDITOR-003 (P1):** Zengin metin editöründe kalın, italik, liste, alıntı ve kod bloğu biçimlendirmelerinin çalışması (`RichEditorPlugin`).
- **UX-EDITOR-004 (P1):** İçerikte kullanıcı etiketleme (`@kullanici`) yapıldığında kullanıcı listesinin açılması ve mention eklenmesi.
- **UX-EDITOR-005 (P1):** Konu yayınlanmadan önce "Önizleme" sekmesinde biçimlendirmenin doğrulanması.
- **UX-EDITOR-006 (P0):** Zorunlu alanlar boş bırakıldığında formun sıfırlanmadan kırmızı hata mesajlarıyla kullanıcıyı uyarması.
- **UX-EDITOR-007 (P1):** Konu oluşturma ekranından "Vazgeç" dendiğinde güvenli onay penceresiyle önceki sayfaya dönülmesi.

### 9. `UX-DRAFT`: Taslak ve Gönderim Güvenilirliği
- **UX-DRAFT-001 (P0):** Kullanıcı yazı yazarken her 5 saniyede bir içeriğin yerel/sunucu taslağına otomatik kaydedilmesi (`TopicDraftPlugin`).
- **UX-DRAFT-002 (P0):** Tarayıcı sekmesi kapatılıp tekrar konu açma sayfasına girildiğinde "Kayıtlı taslak bulundu, geri yükle" uyarısı verilmesi.
- **UX-DRAFT-003 (P0):** Yazım esnasında internet bağlantısı kesildiğinde arayüzde "Çevrimdışı, taslak yerelde saklanıyor" bildiriminin belirmesi.
- **UX-DRAFT-004 (P0):** Kullanıcı aynı hesapla iki farklı sekmede farklı taslaklar açtığında içeriklerin birbirini ezmemesi.
- **UX-DRAFT-005 (P0):** "Yayınla" butonuna hızla çift tıklandığında (double-click) veya ağ gecikmesinde yalnızca TEK bir konunun oluşturulması (idempotency koruması).

### 10. `UX-MEDIA`: Dosya ve Medya
- **UX-MEDIA-001 (P1):** Sürükle-bırak veya dosya seçici ile aynı anda çoklu resim yükleme (`AttachmentPlugin`).
- **UX-MEDIA-002 (P1):** Yükleme esnasında yüzde bazlı ilerleme çubuğunun (progress bar) görünmesi.
- **UX-MEDIA-003 (P1):** Yükleme devam ederken kullanıcının tek bir yüklemeyi iptal edebilmesi.
- **UX-MEDIA-004 (P0):** İzin verilen boyutun üzerindeki dosyaların yüklenmesinin istemci ve sunucuda engellenmesi.
- **UX-MEDIA-005 (P0):** Tehlikeli dosya uzantılarının (.php, .sh, .exe, .svg içinde js) kesin olarak reddedilmesi.
- **UX-MEDIA-006 (P2):** Yüklenen resimlerin konunun içinde lightbox modal ile büyütülüp slayt olarak gezilebilmesi.
- **UX-MEDIA-007 (P0):** Gizli bir konuya yüklenen ek dosyanın doğrudan bağlantısına (URL) yetkisiz kullanıcıların erişememesi.

### 11. `UX-POST`: Mesaj Etkileşimleri
- **UX-POST-001 (P0):** Konu altına hızlı yanıt yazma ve mesajın sayfa yenilenmeden akışa eklenmesi.
- **UX-POST-002 (P1):** Başka bir mesajdan "Alıntı Yap" tıklandığında metnin editöre alıntı bloğu olarak aktarılması.
- **UX-POST-003 (P1):** Farklı mesajlardan "Çoklu Alıntı" seçilip tek bir yanıtta birleştirilmesi.
- **UX-POST-004 (P1):** Mesaj sahibinin mesajını düzenlemesi ve mesaj altında "Düzenlendi: [Zaman]" ibaresinin çıkması.
- **UX-POST-005 (P1):** Mesaj sahibinin mesajını silmesi (soft delete) ve mesaj yerine "Bu mesaj silindi" kartı gelmesi.
- **UX-POST-006 (P1):** Mesaja reaksiyon (beğeni, kalp, alkış vb.) verme, reaksiyonu değiştirme ve geri alma (`ReactionsPlugin`).
- **UX-POST-007 (P1):** Soru tipindeki konularda konu sahibinin veya moderatörün bir yanıtı "Çözüm" olarak işaretlemesi ve geri alabilmesi.
- **UX-POST-008 (P1):** Başka bir üye yanıt yazdığında açık ekranda gerçek zamanlı bildirim veya mesaj güncellemesi belirmesi.

### 12. `UX-POLL`: Anketler
- **UX-POLL-001 (P1):** Konu açılırken tek seçenekli veya çok seçenekli anket oluşturulması (`PollPlugin`).
- **UX-POLL-002 (P1):** Üyenin oy kullanması, oy oranlarının yüzde ve oy sayısı olarak güncellenmesi.
- **UX-POLL-003 (P1):** Anket ayarında izin verilmişse üyenin fikrini değiştirip oyunu geri alabilmesi/güncelleyebilmesi.
- **UX-POLL-004 (P1):** Anket süresi dolduğunda anketin otomatik olarak oylamaya kapanması ve yalnız sonuçların görünmesi.
- **UX-POLL-005 (P0):** Misafir veya yetkisiz kullanıcının oy kullanma butonlarının pasif/gizli olması.
- **UX-POLL-006 (P0):** Eşzamanlı iki sekmeden aynı ankete oy verilmeye çalışıldığında mükerrer oyun engellenmesi.

### 13. `UX-PROFILE`: Profil ve Sosyal İlişkiler
- **UX-PROFILE-001 (P1):** Kullanıcı profilini görüntüleme, biyografi, sosyal bağlantılar ve istatistiklerin incelenmesi.
- **UX-PROFILE-002 (P1):** Avatar ve profil kapak resmi yükleme, önizleme ve kaydetme.
- **UX-PROFILE-003 (P1):** Profil dekorasyonları ve çerçeve seçimi (`ProfileDecorationPlugin`).
- **UX-PROFILE-004 (P1):** Bir kullanıcıyı takip etme veya arkadaşlık isteği gönderme (`SocialRelationsPlugin`).
- **UX-PROFILE-005 (P0):** Bir kullanıcıyı engelleme (`UserBlockPlugin`); engellenen kullanıcının profilde "Engellendi" olarak listelenmesi.
- **UX-PROFILE-006 (P0):** Engellenen kullanıcının konulardaki mesajlarının varsayılan olarak gizlenmesi.
- **UX-PROFILE-007 (P2):** Kullanıcı adı üzerine gelindiğinde mini hover profil kartının gecikmesiz açılması.
- **UX-PROFILE-008 (P1):** Profil ziyaretçileri listesinde son ziyaret eden kullanıcıların gösterilmesi (`ProfileVisitorsPlugin`).

### 14. `UX-DM`: Özel Mesajlar
- **UX-DM-001 (P0):** Başka bir üyeye yeni özel konuşma başlatma (`DirectMessagePlugin`).
- **UX-DM-002 (P1):** Alıcı alanında otomatik tamamlama ile doğru üyenin bulunması.
- **UX-DM-003 (P0):** Mesaj gönderme, karşı tarafın mesajı okuması ve "Görüldü" durumunun yansıması.
- **UX-DM-004 (P0):** Engellenmiş bir kullanıcıya özel mesaj gönderilmek istendiğinde sistemin işlemi engellemesi.
- **UX-DM-005 (P0):** Konuşma katılımcısı olmayan üçüncü bir kullanıcının veya farklı tenant kullanıcısının mesajlara kesinlikle erişememesi.
- **UX-DM-006 (P1):** Özel mesaj konuşmaları içinde dosya eki paylaşımı ve yetki kontrolü.

### 15. `UX-NOTIF`: Bildirim ve Abonelikler
- **UX-NOTIF-001 (P0):** Kullanıcıya yeni bildirim geldiğinde zil ikonundaki okunmamış sayacının anlık artması.
- **UX-NOTIF-002 (P1):** Bildirim çekmecesinin açılması ve "Tümünü Okundu İşaretle" aksiyonunun sayacı sıfırlaması.
- **UX-NOTIF-003 (P1):** Bildirime tıklandığında ilgili konudaki tam mesaja derin bağlantı (deep link) ile odaklanılması.
- **UX-NOTIF-004 (P1):** Konu detay sayfasından konuya abone olma ve abonelikten çıkma (`ThreadSubscriptionsPlugin`).
- **UX-NOTIF-005 (P1):** Kullanıcı bildirim tercihlerinden (e-posta, web push, site içi) kanal bazlı ayar yapabilmesi.
- **UX-NOTIF-006 (P0):** Web push bildirim izni isteme, izin verme ve tarayıcıda bildirim alma simülasyonu (`WebPushPlugin`).

### 16. `UX-BOOKMARK`: Kaydetme ve Kişisel Araçlar
- **UX-BOOKMARK-001 (P1):** Bir konuyu veya mesajı yer imlerine ekleme ve yer imlerinden çıkarma (`BookmarksPlugin`).
- **UX-BOOKMARK-002 (P1):** Profil altındaki Yer İmleri sayfasında yeni koleksiyon oluşturma, adını değiştirme ve silme.
- **UX-BOOKMARK-003 (P1):** Kayıtlı bir yer imini başka bir koleksiyona taşıma.
- **UX-BOOKMARK-004 (P1):** Yer imine kişisel özel not ekleme ve notun sadece ilgili kullanıcıya görünmesi.
- **UX-BOOKMARK-005 (P1):** Arama sayfasında bir sorguyu "Aramayı Kaydet" ile kaydetme (`SavedSearchPlugin`).
- **UX-BOOKMARK-006 (P1):** Silinmiş bir konu yer imlerinde yer alıyorsa, tıklandığında bozuk sayfa yerine bilgilendirici durum verilmesi.

### 17. `UX-KB`: Bilgi Bankası
- **UX-KB-001 (P1):** Kabul edilmiş çözüm yanıtı olan bir konunun "Bilgi Bankasına Öner" butonuyla önerilmesi (`KnowledgeBasePlugin`).
- **UX-KB-002 (P1):** Editör rolündeki kullanıcının moderasyon/editör kuyruğunda bekleyen makaleleri incelemesi.
- **UX-KB-003 (P1):** Makalenin editör tarafından düzenlenmesi, onaylanması ve halka açık bilgi bankasında yayınlanması.
- **UX-KB-004 (P0):** Taslak halindeki bilgi bankası makalelerinin standart üyelere görünmemesi.
- **UX-KB-005 (P1):** Bilgi bankası makalesinden kaynak foruma yönlendiren referans bağlantısının doğruluğu.

### 18. `UX-GAMIFY`: Oyunlaştırma
- **UX-GAMIFY-001 (P1):** Konu açma ve çözüm üretme işlemlerinde kullanıcının itibar puanının artması.
- **UX-GAMIFY-002 (P1):** Belirli kriterler sağlandığında kullanıcıya otomatik rozet tanımlanması (`BadgePlugin`).
- **UX-GAMIFY-003 (P1):** İtibar mağazasından (`ReputationStorePlugin`) puan karşılığı ürün/unvan satın alma.
- **UX-GAMIFY-004 (P0):** Yetersiz bakiye durumunda satın alma işleminin engellenmesi.
- **UX-GAMIFY-005 (P0):** Satın al butonuna hızlıca mükerrer basıldığında çift bakiye düşüşünün (double-spending) önlenmesi.
- **UX-GAMIFY-006 (P1):** Belirli bir itibar puanı veya rozet karşılığı açılan kilitli konu içeriğinin doğrulanması (`ReputationContentConcealPlugin`).

### 19. `UX-MOD`: Moderasyon
- **UX-MOD-001 (P0):** Kullanıcının uygunsuz bir konuyu veya mesajı sebep belirterek raporlaması.
- **UX-MOD-002 (P0):** Moderatör kontrol panelinde rapor kuyruğunun listelenmesi ve filtrelerin çalışması.
- **UX-MOD-003 (P1):** Bir raporun belirli bir moderatöre atanması ve durumunun (İnceleniyor, Çözüldü, Reddedildi) güncellenmesi.
- **UX-MOD-004 (P0):** Moderatörün konuyu başka bir kategoriye taşıması ve eski kategoride opsiyonel yönlendirme bırakması.
- **UX-MOD-005 (P0):** Moderatörün konuyu kilitlemesi ve kilitli konuya standart üyelerin yanıt yazamaması.
- **UX-MOD-006 (P0):** Moderatörün kullanıcıya resmi uyarı vermesi ve ceza puanı uygulaması (`WarningSystemPlugin`).
- **UX-MOD-007 (P0):** Kullanıcıyı süreli veya kalıcı yasaklama (ban); yasaklanan kullanıcının foruma girişinde yasak ekranı görmesi.
- **UX-MOD-008 (P0):** Kategori moderatörünün yetkisi olmayan başka bir kategoride işlem yapmasının engellenmesi.
- **UX-MOD-009 (P0):** Gerçekleştirilen tüm moderasyon aksiyonlarının Denetim Günlüğüne (Audit Log) eksiksiz yazılması.

### 20. `UX-ADMIN`: Yönetim Paneli
- **UX-ADMIN-001 (P0):** Yönetim paneli gösterge tablosunun (Dashboard) yüklenmesi, istatistik kartlarının doğruluğu.
- **UX-ADMIN-002 (P0):** Kullanıcı listeleme, arama, rol değiştirme ve kullanıcı detayını düzenleme.
- **UX-ADMIN-003 (P0):** Roller ve İzinler matrisinde bir role yeni izin ekleme veya izni kaldırma.
- **UX-ADMIN-004 (P0):** Kategori ağacında sürükle-bırak veya sıra numarası ile kategori hiyerarşisini güncelleme.
- **UX-ADMIN-005 (P1):** Sistem genel ayarlarını (site adı, e-posta, kayıt durumu) güncelleme ve kalıcılığı doğrulama.
- **UX-ADMIN-006 (P1):** Dil ve çeviri yönetiminde bir çeviri anahtarını değiştirme ve ön yüzde sonucunu görme.
- **UX-ADMIN-007 (P1):** Arama dizinini (Search Index) panelden yeniden oluşturma işlemini tetikleme.
- **UX-ADMIN-008 (P0):** Sistem logları ve denetim kayıtlarını filtreleme ve dışa aktarma.
- **UX-ADMIN-009 (P0):** Veritabanı yedekleme işlemini başlatma ve yedek dosyasının oluştuğunu doğrulama.
- **UX-ADMIN-010 (P0):** Bakım modunu (Maintenance mode) açma; standart üyelerde bakım ekranı çıkarken yöneticinin erişebilmesi.

### 21. `UX-THEME`: Tema ve Canlı Tasarım
- **UX-THEME-001 (P1):** Kullanıcı arayüzünde Açık / Koyu / Sistem teması geçişi ve tercihin oturumda korunması.
- **UX-THEME-002 (P1):** Sidebar ve tam genişlik düzenleri arasında geçiş.
- **UX-THEME-003 (P1):** Sayfa Oluşturucu (`PageBuilderPlugin`) ile ana sayfaya yeni blok ekleme, blok sırasını değiştirme.
- **UX-THEME-004 (P1):** Canlı tasarım önizleme modu ile masaüstü, tablet ve mobil görünümlerini simüle etme.
- **UX-THEME-005 (P1):** Yapılan tasarım değişikliklerini taslak kaydetme ve "Yayınla" butonuyla canlıya alma.
- **UX-THEME-006 (P0):** Canlı tasarım revizyon geçmişinden eski bir revizyona geri dönme (revert).
- **UX-THEME-007 (P1):** İki yönetici aynı anda sayfayı düzenlemeye çalıştığında çakışma (concurrency lock) uyarısı verilmesi.

### 22. `UX-PLUGIN`: Eklenti Yaşam Döngüsü
- **UX-PLUGIN-001 (P0):** Kurulu 48 eklentinin listede durumları (aktif/pasif) ve versiyonlarıyla listelenmesi.
- **UX-PLUGIN-002 (P0):** Tek bir eklentiyi kapatma; eklenti kapandığında menü öğelerinin ve rotalarının 404/gizli hale gelmesi.
- **UX-PLUGIN-003 (P0):** Kapatılan eklentiyi yeniden açma; eklentiye ait önceki verilerin eksiksiz korunmuş olması.
- **UX-PLUGIN-004 (P1):** Çoklu eklenti seçerek toplu açma veya toplu kapatma işlemi uygulama.
- **UX-PLUGIN-005 (P1):** Eklenti ayarları sayfasına giderek ayarları düzenleme ve kaydetme.
- **UX-PLUGIN-006 (P0):** Bağımlılığı olan bir eklenti kapatılmak istendiğinde sistemin bağımlılık uyarısı vermesi.
- **UX-PLUGIN-007 (P1):** AI asistan veya harici webhook eklentilerinde dış servis kesintiye uğradığında arayüzün çökmeden hata vermesi.

### 23. `UX-I18N`: Dil, URL ve Tarih
- **UX-I18N-001 (P0):** Sayfadayken dil seçiciden TR, EN, DE geçişi yapıldığında aynı içerik ve sayfada kalınması.
- **UX-I18N-002 (P1):** Yerelleştirilmiş URL politikası (örneğin `/tr/kategoriler` ve `/en/categories`) rotalarının doğruluğu.
- **UX-I18N-003 (P1):** Eski formatlı veya öneksiz linklerin uygun yerelleştirilmiş adrese yönlendirilmesi (301/302).
- **UX-I18N-004 (P1):** Göreli zaman etiketlerinin ("az önce", "10 dakika önce", "dün") seçili dilde doğru görüntülenmesi.
- **UX-I18N-005 (P1):** Farklı saat dilimlerindeki (UTC, Europe/Istanbul, Europe/Berlin) kullanıcılar için mesaj tarihlerinin yerel saate çevrilmesi.
- **UX-I18N-006 (P1):** Berlin yaz/kış saati geçişi ve artık gün (29 Şubat) sınır durumlarında tarih gösterim tutarlılığı.

### 24. `UX-RESIL`: Dayanıklılık ve Güvenli UX
- **UX-RESIL-001 (P0):** Aşırı yavaş ağda (Slow 3G) istek yapılırken kilitlenmeyen veya sonsuz dönmeyen loading göstergesi.
- **UX-RESIL-002 (P0):** Sunucu 500 veya 503 döndüğünde ham sistem hatası yerine kullanıcı dostu hata ekranı ve "Yeniden Dene" butonu sunulması.
- **UX-RESIL-003 (P0):** Form gönderiminde CSRF token süresi dolduğunda form verisi kaybolmadan şeffaf token yenileme veya oturum tazeleme sunulması.
- **UX-RESIL-004 (P0):** İzin verilen dosya boyutunu aşan bir istekte sunucu 413 döndüğünde anlaşılır hata mesajı verilmesi.
- **UX-RESIL-005 (P0):** Rate limit sınırına ulaşıldığında (HTTP 429) "Çok fazla istek yapıldı, lütfen [X] saniye bekleyin" sayacının çıkması.
- **UX-RESIL-006 (P0):** Kullanıcının yetkisi sayfayı açık tutarken iptal edildiğinde yapılan ilk işlemde 403 uyarısının verilmesi.

---

## 6. Paketler Arası 6 Zorunlu Çapraz Kullanıcı Yolculuğu

### UX-JOURNEY-001: Ziyaretten Çözüme Uçtan Uca Yolculuk
1. Ziyaretçi forum ana sayfasına gelir, kategorileri inceler.
2. "Kayıt Ol" sayfasına gider, formu doldurur.
3. Mailpit'e düşen aktivasyon e-postasındaki bağlantıya tıklar ve hesabı doğrulanır.
4. Arama çubuğunu kullanarak sorunuyla ilgili önceden açılmış konu arar.
5. Benzer konu bulamaz ve ilgili kategoride yeni bir "Soru" konusu açar.
6. İkinci üye (`user1`) sisteme girer, konuyu görür ve açıklayıcı bir çözüm yanıtı yazar.
7. İlk üyeye anlık bildirim düşer; bildirime tıklayarak doğrudan yanıta ulaşır.
8. İlk üye yanıtı "Çözüm Olarak İşaretle" aksiyonu ile kabul eder; konu başlığı yeşil onay rozeti alır.

### UX-JOURNEY-002: Mobil Ağ Kesintisi ve Taslak Güvenliği
1. Mobil görünümde (390×844) oturum açılır.
2. "Yeni Konu" editörüne girilir, uzun bir içerik yazılır ve resim eklenir.
3. Arka planda taslağın otomatik kaydedildiği doğrulanır.
4. Dosya yüklenirken ağ kesintisi simüle edilir (Offline modu).
5. Arayüzün veri kaybetmediği, "Bağlantı koptu" uyarısı verdiği gözlemlenir.
6. Ağ tekrar açılır; dosya yüklemesi tamamlanır.
7. Form gönderilir; ağ gecikmesine rağmen sisteme yalnız TEK bir konu kaydedildiği doğrulanır.

### UX-JOURNEY-003: Kayıtlı Arama ve Özel Not Akışı
1. Üye özel filtrelerle bir arama yapar (örneğin "Docker PHP 8.3").
2. Bu aramayı "Aramayı Kaydet" butonu ile kişisel profiline kaydeder.
3. Farklı bir kullanıcı bu anahtar kelimeleri içeren yeni bir konu açar.
4. Zamanlanmış arama görevi (cron) çalıştığında ilk kullanıcıya yeni eşleşme bildirimi gelir.
5. Kullanıcı bildirime tıklar, konuyu açar ve "Yer İmlerine Ekle" diyerek özel koleksiyonuna kaydeder.
6. Yer imine "İncelemem gereken sunucu ayarı" şeklinde özel bir not iliştirir ve kalıcılığını doğrular.

### UX-JOURNEY-004: Raporlama, Moderasyon ve İtiraz Döngüsü
1. Standart üye forumdaki bir mesajı "Spam/Uygunsuz" gerekçesiyle raporlar.
2. Moderatör panelindeki Moderasyon Kuyruğuna rapor düşer.
3. Moderatör içeriği inceler, mesajı gizler (hide) ve içerik sahibine ceza puanı/uyarı verir.
4. İçerik sahibi oturumunda mesajının gizlendiğini ve profilinde uyarı aldığını görür.
5. Moderatör yanlış işlem yaptığını fark ederek işlemi geri alır (revert).
6. Mesajın orijinal haline döndüğü ve uyarının kayıttan düştüğü iki taraflı doğrulanır.

### UX-JOURNEY-005: Dil/Tarih Değişimi ve Tenant İzolasyonu
1. Yönetici, yönetim panelinde dil ve tarih formatı ayarlarını günceller (Almanca ve 24 saatlik format).
2. Değişiklikleri önizler ve yayınlar.
3. Tenant A üyesi arayüzünde tarih formatının güncellendiğini teyit eder.
4. Eski dildeki bir linke tıkladığında yeni yerelleştirilmiş URL'ye yönlendirildiği görülür.
5. Tenant B kullanıcısıyla giriş yapılır; Tenant A'da yapılan ayar değişikliklerinin Tenant B'ye kesinlikle yansımadığı kanıtlanır.

### UX-JOURNEY-006: Canlı Tasarım, Mobil Uyum ve Revizyon Geri Alma
1. Yönetici Page Builder arayüzüne girer, ana sayfa düzenine yeni bir "Öne Çıkan Konular" bloğu ekler.
2. Taslağı önizler ve masaüstü/mobil görünümünü kontrol ederek yayınlar.
3. İkinci bir yönetici eşzamanlı olarak aynı sayfayı açıp blok sırasını değiştirmeye çalıştığında çakışma uyarısı alır.
4. Sayfa yayınlandıktan sonra arayüzde bir kayma tespit edilir.
5. Yönetici Revizyon Geçmişi (Revision History) sekmesine gider ve bir önceki revizyona geri döner.
6. Arayüzün hatasız şekilde eski stabil düzenine kavuştuğu onaylanır.

---

## 7. Cihaz, Dil ve Erişilebilirlik Standartları

### Çözünürlük ve Cihaz Profilleri
- **Masaüstü:** 1440×900 (Temel çalışma), 1920×1080.
- **Mobil:** 390×844 (Temel mobil akış), 360×800, 320×740 (Küçük ekran yeniden akış - reflow denetimi).
- **Tablet:** 768×1024 (Dikey ve yatay görünüm).
- **Mobil Davranışlar:** Sanal klavye açıldığında input alanlarının gizlenmemesi, sabit alt menü (mobile bottom bar) stabilitesi, dokunma hedeflerinin minimum 44×44 CSS pikseli olması.

### Dil ve Saat Dilimi Standartları
- Tüm ekranlarda Türkçe (TR), İngilizce (EN) ve Almanca (DE) dil desteği.
- Metin taşması denetimi: Almanca uzun kelimelerde (örneğin "Benutzerkonfiguration") buton ve kart sınırlarının bozulmaması.
- Saat dilimi doğrulamaları: UTC, Europe/Istanbul (+03:00) ve Europe/Berlin (+01:00 / +02:00) saat dilimleri arasında gün dönümü ve DST geçişlerinin test edilmesi.

### Erişilebilirlik (WCAG 2.1 AA) ve İnsan Değerlendirmesi
- **Otomatik Denetimler:**
  - Form alanlarında `<label>` veya `aria-label` zorunluluğu.
  - Metin ve arka plan arasında en az 4.5:1 kontrast oranı.
  - Modal pencerelerde odak yakalama (focus trap) ve `Escape` tuşuyla kapanma.
  - Dinamik içerik güncellemelerinde `aria-live` bölgeleri.
- **İnsan Değerlendirmesi:**
  - 5 Ziyaretçi/Üye, 2 Moderatör ve 2 Yönetici katılımcısıyla yönlendirici ipucu verilmeden görev tamamlama oturumları.
  - Başarı Kriteri: Görev tamamlama oranı >= %90, Medyan Kullanılabilirlik Puanı >= 5/7, kritik erişim engeli veya veri kaybı 0.
  - Ekran okuyucu testleri: Safari/VoiceOver ve Firefox/NVDA ile ana gezinme ve konu açma akışlarının işitsel olarak tamamlanabilmesi.

---

## 8. Kalite Kapıları, Durum Kodları ve Tamamlanma Ölçütleri

### Senaryo Sonuç Kodları
- `PASS`: Tüm doğrulama adımları ve yan etki kontrolleri eksiksiz geçti.
- `FAIL`: Beklenen davranışla gerçekleşen davranış arasında uyumsuzluk veya hata tespit edildi.
- `BLOCKED`: Başka bir sistem hatası veya bağımlılık sebebiyle senaryo adımları tamamlanamadı.
- `NOT_RUN`: Henüz çalıştırılmamış senaryo.
- `NOT_APPLICABLE`: Sistem konfigürasyonu gereği geçerli olmayan, gerekçelendirilmiş durum.

### Tamamlanma Ölçütleri
1. Envanterdeki tüm ekran, işlem ve rol sınırlarının %100'ü benzersiz bir `UX-*` kimliği veya gerekçeli `NOT_APPLICABLE` ile eşleştirilmiş olmalıdır.
2. Tüm uygulanabilir testler için çalıştırılabilir TestSprite/Playwright otomasyon kodu veya yapılandırılmış insan değerlendirme yönergesi teslim edilmelidir.
3. TestSprite frontend ve backend planları, sistemin kabul ettiği şemaya uygun şekilde güncellenmeli ve mevcut konfigürasyon (`testsprite_tests/tmp/config.json`) bozulmadan korunmalıdır.
4. Tespit edilen tüm ürün hataları, önem derecesi ve somut kanıtlarıyla `testsprite_tests/ux-bug-backlog.md` dosyasına kaydedilmelidir.
