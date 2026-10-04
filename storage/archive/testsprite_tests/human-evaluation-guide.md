# Yapılandırılmış İnsan Değerlendirmesi Yönergesi ve Protokolü (Human Evaluation Guide)

## 1. Amaç ve Değerlendirme Metodolojisi

Bu yönerge, otomatik TestSprite ve Playwright testlerinin ötesinde; gerçek kullanıcıların, moderatörlerin ve yöneticilerin arayüzle kurduğu etkileşimi, bilişsel yükü, gezinme akıcılığını ve erişilebilirlik deneyimini ölçmek amacıyla hazırlanmıştır.

### Temel Prensipler
- **Yönlendirici İpucu Vermeme (No Leading Hints):** Kolaylaştırıcı (moderator), katılımcıya buton yeri veya menü hiyerarşisi hakkında kesinlikle ipucu vermez. Kullanıcıya yalnızca gerçek hayat hedefini belirten senaryo metni teslim edilir.
- **Sesli Düşünme Protokolü (Think-Aloud Protocol):** Katılımcı ekranda ne aradığını, ne beklediğini ve neden tıkladığını sesli olarak ifade eder.
- **Doğal Ortam ve Gerçek Cihazlar:** Masaüstü tarayıcılarının yanında gerçek iOS Safari (iPhone) ve Android Chrome cihazları kullanılır.
- **Yardımcı Teknolojiler:** Görme engelli veya az gören kullanıcı simülasyonu için Safari/VoiceOver ve Firefox/NVDA ekran okuyucularıyla ana yolculuklar test edilir.

---

## 2. Katılımcı Profilleri ve Kotası

Toplam **9 katılımcı** ile birebir değerlendirme oturumları gerçekleştirilir:

| Kod | Rol | Profil ve Beklenti |
|---|---|---|
| **P1** | Ziyaretçi / Yeni Kullanıcı | İlk defa foruma giren, kayıt olma ve temel arama akışını deneyimleyen kullanıcı. |
| **P2** | Aktif Topluluk Üyesi | Günlük tartışmalara katılan, zengin editör, alıntı, anket ve yer imlerini kullanan üye. |
| **P3** | Mobil Öncelikli Üye | Yalnızca akıllı telefon (iOS/Android) üzerinden foruma giren, dokunmatik ve sanal klavye kullanan üye. |
| **P4** | Erişilebilirlik Kullanıcısı | Klavye ve ekran okuyucu (NVDA/VoiceOver) ile gezinmeyi tercih eden kullanıcı. |
| **P5** | Çok Dilli / Yabancı Üye | Forumu İngilizce ve Almanca dillerinde, farklı saat diliminde kullanan üye. |
| **M1** | Kategori Moderatörü | Belirli kategorilerde konu taşıma, kilitleme ve onaylama yetkisine sahip moderatör. |
| **M2** | Global Moderatör | Rapor kuyruğunu yöneten, kullanıcı uyarı ve yasaklama işlemlerini yürüten moderatör. |
| **A1** | Sistem Yöneticisi (Admin) | Kategori hiyerarşisi, genel ayarlar ve kullanıcı rollerini yöneten idari kullanıcı. |
| **A2** | Süper Yönetici | Eklenti yaşam döngüsü, bakım modu, yedekleme ve denetim loglarını yöneten yönetici. |

---

## 3. Görev Senaryoları ve Başarı Kriterleri

### A. Ziyaretçi ve Üye Görevleri (P1 - P5)

#### Görev 1: Kayıt ve Hesap Onayı
- **Senaryo:** "Bir teknoloji sorununuz var ve foruma kaydolup soru sormak istiyorsunuz. Yeni bir hesap oluşturun ve gelen e-postayı onaylayarak hesabınızı aktif hale getirin."
- **Başarı Kriteri:** Formun eksiksiz doldurulması, Mailpit'ten gelen bağlantının tıklanması, oturumun açılması.
- **Kritik Hata:** Kayıt formunun sebepsiz sıfırlanması, doğrulama linkinin 500 vermesi.

#### Görev 2: Arama ve Konu Açma
- **Senaryo:** "'Docker PHP kurulumu' hakkında önceden açılmış konu arayın. Bulamadığınızı varsayarak 'Genel Tartışma' kategorisinde kod bloğu içeren yeni bir konu oluşturun."
- **Başarı Kriteri:** Canlı arama önerilerinin incelenmesi, editörde kod biçimlendirmesinin yapılması ve konunun yayınlanması.
- **Kritik Hata:** Editör içeriğinin kaybolması, kod bloğunun bozuk render edilmesi.

#### Görev 3: Yanıt Yazma, Çözüm Seçme ve Yer İmi
- **Senaryo:** "Açtığınız konuya gelen yanıtlardan birini 'Çözüm' olarak işaretleyin. Bu konuyu daha sonra tekrar bulabilmek için yer imlerinize özel bir notla kaydedin."
- **Başarı Kriteri:** Çözüm butonuna tıklanması, yer imi eklenmesi ve profil altındaki yer imleri sayfasında doğrulanması.
- **Kritik Hata:** Yer imi notunun kaydedilmemesi, profil sidebarının bozuk görünmesi.

#### Görev 4: Mobil Kesinti ve Taslak Güvenliği (P3)
- **Senaryo:** "Telefonunuzda bir konuya uzun bir yanıt yazarken telefonunuzu uçak moduna alın (veya WiFi'ı kapatın). Ağ geri geldiğinde yanıtınızı yayınlayın."
- **Başarı Kriteri:** Ağ kesildiğinde taslağın kaybolmaması, ağ geldiğinde tek tıkla mesajın yayınlanması.
- **Kritik Hata:** Sayfanın beyaz ekranda kalması, mükerrer mesaj gönderilmesi.

#### Görev 5: Ekran Okuyucu ile Gezinme (P4)
- **Senaryo:** "Monitörü kapatarak/yalnızca sesli okuyucu ile ana menüyü gezin, bir konuyu açın ve yanıt kutusuna odaklanarak mesaj yazın."
- **Başarı Kriteri:** Tüm buton ve linklerin erişilebilir adlarının (aria-label) okunması, form alanlarında etiketlerin duyulması.
- **Kritik Hata:** Odak tuzağı (focus trap), etiketsiz ikon butonlar.

---

### B. Moderatör Görevleri (M1 - M2)

#### Görev 6: Rapor İnceleme ve İçerik Gizleme
- **Senaryo:** "Moderatör kontrol paneline girin, bekleyen raporları listeleyin. Spam olarak raporlanmış mesajı inceleyin, mesajı gizleyin ve raporu 'Çözüldü' yapın."
- **Başarı Kriteri:** Moderasyon kuyruğuna erişim, mesajın gizlenmesi, durumun güncellenmesi.
- **Kritik Hata:** İşlem butonlarının yetkisiz hata vermesi, mesajın iki taraflı gizlenmemesi.

#### Görev 7: Konu Taşıma, Kilitleme ve Uyarı Uygulama
- **Senaryo:** "Yanlış kategoride açılmış bir tartışma konusunu 'Yardım' kategorisine taşıyın, konuyu kilitleyin ve konu sahibine 'Yanlış Kategori' gerekçesiyle 1 uyarı puanı verin."
- **Başarı Kriteri:** Konu taşıma diyalogunun tamamlanması, kilit simgesinin belirmesi, kullanıcı profiline uyarı kaydının düşmesi.
- **Kritik Hata:** Taşıma sonrası eski URL'nin 500 vermesi, kilitli konuya mesaj yazılabilmesi.

---

### C. Yönetici Görevleri (A1 - A2)

#### Görev 8: Kategori Hiyerarşisi ve Yetki Matrisi (A1)
- **Senaryo:** "'Yapay Zeka' adında yeni bir ana kategori açın, altına 'Model Eğitimi' adında alt kategori ekleyin ve sırasını en üste taşıyın."
- **Başarı Kriteri:** Kategori oluşturma, hiyerarşi belirleme ve ana sayfada doğru sırada görüntüleme.
- **Kritik Hata:** Sürükleme esnasında kategori yapısının bozulması, sıranın kaydedilmemesi.

#### Görev 9: Eklenti Yönetimi ve Bakım Modu (A2)
- **Senaryo:** "'Anket' eklentisini kapatın, ön yüzde anket butonunun gizlendiğini doğrulayın. Ardından sistemi 5 dakikalığına Bakım Moduna alın."
- **Başarı Kriteri:** Eklenti pasifleştirme sonrası rota kontrolü, bakım modunun devreye girmesi ve yöneticinin siteyi gezebilmesi.
- **Kritik Hata:** Eklenti kapanınca tüm sayfanın çökmesi, bakım modunda yöneticinin de dışarıda kalması.

---

## 4. Ölçüm Metrikleri ve Puanlama Tablosu

Her görev için kolaylaştırıcı tarafından aşağıdaki veriler kaydedilir:

1. **Görev Başarısı (Task Success):**
   - `Tam Başarılı`: Yardımsız ve hatasız tamamlandı.
   - `Kısmi Başarılı`: Küçük tereddütlerle, yardımsız tamamlandı.
   - `Başarısız`: Kullanıcı vazgeçti veya kritik sistem hatasına takıldı.
2. **Tamamlanma Süresi (Time on Task - saniye cinsinden):**
   - Görevin başladığı an ile bittiği an arasındaki süre.
3. **Yanlış Adım Sayısı (Number of Errors / Misclicks):**
   - Yanlış menüye tıklama, geri dönme, hata mesajı tetikleme sayısı.
4. **Yardım İhtiyacı (Assistance Required):** `Evet` / `Hayır`.
5. **Tek Soru Kolaylık Puanı (Single Ease Question - SEQ):**
   - "Bu görevi tamamlamak sizin için ne kadar kolay veya zordu?"
   - 1 (Çok Zor) ile 7 (Çok Kolay) arası Likert ölçeği.

---

## 5. Değerlendirme Formu Şablonu

```markdown
### Katılımcı Değerlendirme Formu: [P1 - Ziyaretçi]

- **Tarih & Saat:** 2026-09-14 16:30
- **Cihaz & Tarayıcı:** Masaüstü (Chromium, 1440x900)
- **Ekran Okuyucu:** Kapalı

| Görev No | Görev Adı | Sonuç (Başarı/Kısmi/Başarısız) | Süre (sn) | Hatalı Tıklama | SEQ Skoru (1-7) | Gözlemlenen Sorunlar / Notlar |
|---|---|---|---|---|---|---|
| G1 | Kayıt ve E-posta Onayı | Tam Başarılı | 48s | 0 | 6/7 | Şifre kuralları gayet açık. |
| G2 | Arama ve Konu Açma | Tam Başarılı | 72s | 1 | 6/7 | Canlı öneriler çok hızlı. |
| G3 | Yanıt ve Yer İmi | Tam Başarılı | 35s | 0 | 7/7 | Profil sol menüsü çok rahat. |
| G4 | Mobil Kesinti (Varsa) | - | - | - | - | Masaüstü oturumu. |
| G5 | Ekran Okuyucu (Varsa) | - | - | - | - | Standart oturum. |

**Katılımcının Genel Yorumları:**
"Arayüz koyu modda çok temiz görünüyor. Sayfalar arası geçişlerde bekleme süresi yok denecek kadar az."
```

---

## 6. Pilot Kabul ve Geçiş Kriterleri

İnsan değerlendirmesi aşamasının başarıyla tamamlanmış sayılması için aşağıdaki kalite eşiklerinin sağlanması zorunludur:

| Metrik | Hedef Değer | Durum |
|---|---|---|
| **Ana Görevlerde Yardımsız Tamamlama Oranı** | >= %90 | Zorunlu Eşik |
| **Medyan Kolaylık Puanı (SEQ)** | >= 5.0 / 7.0 | Zorunlu Eşik |
| **Kritik Erişim Engeli (Blocker)** | 0 (Sıfır) | Kesin Kural |
| **Veri Kaybı Vakası (Data Loss)** | 0 (Sıfır) | Kesin Kural |
| **WCAG 2.1 AA Kritik İhlal** | 0 (Sıfır) | Kesin Kural |

> Katılımcı oturumları fiilen yürütülüp formları doldurulmadan insan değerlendirmesi tamamlandı sayılamaz.
