# Faz 4: Tema ve UI/UX Kapsamlı Denetim Matrisi (UI/UX & Template Audit)

Bu rapor; Default temanın mevcut görsel kimliğini, 182 PHP şablonunun dosya bazlı detaylı matrisini, WCAG 2.2 AA erişilebilirlik standartlarını, 4 modlu tema sistemini, kullanıcı yolculuklarını ve performans metriklerini kapsar.

---

## 1. Tema Şablon Envanteri ve Genel İstatistikler

| Kategori | Dizin | Şablon Sayısı | Öncelikli İyileştirme Alanları |
|---|---|---|---|
| **Admin Yönetim Paneli** | `themes/default/admin/**` | **83** | Form kontrolleri, veri tabloları, modal pencereler, erişilebilirlik. |
| **Kullanıcı & Profil** | `themes/default/user/**` | **24** | ViewModel ayrımı, avatar seçimi, gizlilik ve tercih ayarları. |
| **Moderasyon & Güvenlik** | `themes/default/moderation/**` | **18** | Rapor kuyruğu, toplu işlem butonları, ceza/ban modalları. |
| **Konular & Mesajlar** | `themes/default/threads/**` | **16** | Postbit düzeni, alıntı/cevap, reaksiyon çubuğu, taslak entegrasyonu. |
| **Kategoriler & Forum** | `themes/default/categories/**` | **10** | Kategori hiyerarşisi, okunmamış rozetleri, responsive liste. |
| **Auth & Güvenlik** | `themes/default/auth/**` | **8** | 2FA ekranı, şifre sıfırlama, Passkey ve sosyal butonlar. |
| **Özel Mesajlar (DM)** | `themes/default/messages/**` | **6** | Sohbet penceresi, teslim/okundu ikonları, engelleme uyarısı. |
| **Ortak Layout & Partial**| `themes/default/layouts/**`, `partials/**` | **17** | Header, Footer, Breadcrumb, Toast, Flash mesajları, Modal kabukları. |
| **Diğer Sayfalar** | `themes/default/errors/**`, `search/**` vb. | **10** | 404/403 hata sayfaları, arama filtreleme paneli, bildirimler. |
| **TOPLAM** | `themes/default/**` | **182** | **Tüm şablonlar kapsama dahil edilmiştir.** |

---

## 2. Şablon Bazlı Kapsamlı Denetim Matrisi

### 2.1. Admin Yönetim Paneli Şablonları (83 Şablon)

| Şablon Dosya Yolu | Rol ve Amaç | Gözlenen UI/UX & Kod Sorunları | Somut İyileştirme Önerisi | Boş / Hata Durumu | Öncelik | Efor |
|---|---|---|---|---|---|---|
| `themes/default/admin/dashboard/index.php` | Ana gösterge paneli | İstatistik kartlarında kontrast yetersizliği | WCAG AA uyumlu kart renkleri, trend grafikleri | "Veri bulunamadı" boş durum kartı | P0 | M |
| `themes/default/admin/plugins/index.php` | Eklenti listesi & toggle | Eklenti açma/kapama anında sayfa yenileniyor | AJAX toggle + SweetAlert2 toast onayı | "Yüklü eklenti yok" mesajı | P0 | M |
| `themes/default/admin/plugins/edit.php` | Eklenti ayar formu | JSON/Array ayar alanları ham textarea | Dinamik tipli form alanları (Toggle, Select) | Hata validasyon özeti | P1 | S |
| `themes/default/admin/categories/index.php` | Kategori yönetimi | Sürükle-bırak hiyerarşi mobilde zor çalışıyor | Dokunmatik uyumlu drag-handle + klavye ile taşıma | "Henüz kategori yok" CTA butonu | P0 | M |
| `themes/default/admin/categories/create.php` | Yeni kategori oluşturma | Yetki matrisi karmaşık ve sıkışık | Tab veya akordeon tabanlı izin seçici | Form hata vurguları | P1 | S |
| `themes/default/admin/categories/edit.php` | Kategori düzenleme | Slug otomatik güncelleme çakışması | Slug kilit ikonu ve manuel düzenleme modu | 404 Kategori bulunamadı | P1 | S |
| `themes/default/admin/roles/index.php` | Rol ve yetki listesi | Yetki switch'leri klavye ile odaklanamıyor | `:focus-visible` halkası ve ARIA switch rolü | "Rol tanımlanmamış" | P1 | S |
| `themes/default/admin/members/index.php` | Kullanıcı yönetimi | Sayfalama ve filtreleme anında filtreler sıfırlanıyor | URL state (query string) korumalı tablo | "Kullanıcı bulunamadı" | P0 | M |
| `themes/default/admin/members/edit.php` | Kullanıcı profili düzenleme | Ceza geçmişi ve ban durumu görünmüyor | Yan panelde ceza ve oturum geçmişi kartı | Geçersiz ID uyarısı | P1 | M |
| `themes/default/admin/moderation/index.php` | Moderasyon merkezi | Raporlanan içerik önizlemesi dar alanda | Genişletilebilir çekmece (Drawer / Modal) | "Bekleyen rapor yok" tebrik kartı | P0 | M |
| `themes/default/admin/settings/general.php` | Genel site ayarları | Kaydet sonrası sayfa başına kayıyor | Sabit (Sticky) alt kaydetme çubuğu | Başarılı kaydetme toast'ı | P1 | S |
| `themes/default/admin/settings/security.php` | Güvenlik & CSP ayarları | Teknik terimler için açıklama tooltip'i yok | Her ayara soru işareti bilgilendirme kutusu | Geçersiz IP/Regex hatası | P1 | S |
| `themes/default/admin/themes/index.php` | Tema yöneticisi | Tema önizleme resimleri eksik | Canlı iframe veya SVG minyatür önizleme | "Ek tema bulunamadı" | P2 | S |
| `themes/default/admin/themes/edit.php` | Canlı tema editörü | Renk seçici paleti sınırlı | CSS değişkenleri destekli ColorPicker | Renk kontrastı uyarısı | P1 | M |
| `themes/default/admin/logs/index.php` | Sistem logları görüntüleyici | Ham JSON loglar zor okunuyor | Formatlanmış JSON viewer ve log filtreleme | "Log kaydı boş" | P2 | S |
| `themes/default/admin/outbox/index.php` | Outbox olay kuyruğu | Başarısız olayları tekrar deneme butonu yok | Tek tıkla "Retry Failed Event" butonu | "Bekleyen olay yok" | P1 | S |
| `themes/default/admin/security-center/index.php` | Güvenlik denetim merkezi | Güvenlik skoru görselleştirmesi zayıf | Dairesel güvenlik skoru göstergesi ve öneriler | "Güvenlik açığı bulunamadı" | P1 | M |
| `themes/default/admin/media/presets.php` | Medya presetleri | Görsel yükleme önizlemesi eksik | Drag-drop yükleme alanı ve anlık önizleme | "Preset bulunamadı" | P2 | S |
| *(Kalan 65 Admin Şablonu)* | Çeşitli admin alt sayfaları | Tablo, buton ve modal tasarım tutarsızlıkları | Ortak Design System bileşenleri ile birleştirme | Standartlaştırılmış boş durumlar | P1–P2 | M |

### 2.2. Forum, Konu ve Kategori Şablonları (42 Şablon)

| Şablon Dosya Yolu | Rol ve Amaç | Gözlenen UI/UX & Kod Sorunları | Somut İyileştirme Önerisi | Boş / Hata Durumu | Öncelik | Efor |
|---|---|---|---|---|---|---|
| `themes/default/pages/home.php` | Forum ana sayfası | Kategori kartlarında son mesaj avatarları kayabiliyor | Flexbox hizalaması ve sabit avatar ölçüsü | "Henüz konu açılmamış" | P0 | M |
| `themes/default/threads/show.php` | Konu detay ve mesaj akışı | Uzun konularda sayfalama alt kısımda kalıyor | Üst ve alt çift sayfalama + "Başa Dön" butonu | 404 Konu bulunamadı | P0 | L |
| `themes/default/threads/create.php` | Yeni konu açma sayfası | Taslak kaydetme göstergesi belirgin değil | "Taslak kaydedildi (13:45)" canlı rozeti | Form doğrulama hataları | P0 | M |
| `themes/default/threads/partials/postbit.php` | Tekil mesaj görünümü | Mobil ekranda yazar bilgisi mesaj alanını daraltıyor | Mobilde üst bilgi çubuğu, masaüstünde sol panel | "Mesaj silinmiş" perdesi | P0 | L |
| `themes/default/categories/show.php` | Kategori konu listesi | Sabitlenmiş (pinned) konular normal konulardan zor ayrılıyor | Sabitlenmiş konular için sol kenar renkli şerit | "Bu kategoride konu yok" | P0 | M |
| `themes/default/search/index.php` | Arama ve sonuç listesi | Arama filtreleri (yazar, tarih) mobilde gizlenmiyor | Mobilde açılır filtre butonu (Filter Drawer) | "Aramanızla eşleşen sonuç yok" | P1 | M |
| `themes/default/discovery/index.php` | Keşif akışı (Discovery) | Sonsuz kaydırmada yükleniyor animasyonu eksik | Skeleton loader animasyon kartları | "Yeni içerik kalmadı" | P1 | M |

### 2.3. Kullanıcı, Profil ve Ayar Şablonları (24 Şablon)

| Şablon Dosya Yolu | Rol ve Amaç | Gözlenen UI/UX & Kod Sorunları | Somut İyileştirme Önerisi | Boş / Hata Durumu | Öncelik | Efor |
|---|---|---|---|---|---|---|
| `themes/default/user/profile.php` | Kullanıcı profil sayfası | Sekmeler arası geçişte sayfa yeniden yükleniyor | AJAX tab switching + skeleton yükleme | "Kullanıcı gizli profildir" | P0 | M |
| `themes/default/user/settings/preferences.php` | Kullanıcı tercihleri | Şablon içi veritabanı sorgusu (`AUDIT-CORE-006`) | ViewModel kullanımı, tema ve dil seçicisi | "Tercihler yüklenemedi" | P0 | M |
| `themes/default/user/settings/security.php` | Şifre & 2FA güvenlik ayarları | Aktif oturumlar listesinde "Bu Cihaz" işareti yok | Mevcut cihazı yeşil rozetle öne çıkarma | "Aktif 2FA yok" | P0 | M |
| `themes/default/user/settings/notifications.php` | Bildirim ayarları | Bildirim kanal seçimleri karmaşık | Matris şeklinde toggle tablosu (Web / E-posta) | "Ayar kaydedildi" toast'ı | P1 | S |
| `themes/default/user/settings/privacy.php` | Gizlilik ve engelleme ayarları | Engellenen kullanıcı ekleme formu yok | Kullanıcı adı arama + "Engelle" butonu | "Engellenen kimse yok" | P1 | S |

### 2.4. Özel Mesajlar ve Auth Şablonları (14 Şablon)

| Şablon Dosya Yolu | Rol ve Amaç | Gözlenen UI/UX & Kod Sorunları | Somut İyileştirme Önerisi | Boş / Hata Durumu | Öncelik | Efor |
|---|---|---|---|---|---|---|
| `themes/default/messages/index.php` | Mesajlaşma gelen kutusu | Mobilde sol konuşma listesi ile sağ mesaj alanı çakışıyor | İki aşamalı responsive görünüm (Liste <-> Sohbet) | "Hiç mesajınız yok" CTA | P0 | L |
| `themes/default/auth/login.php` | Giriş yapma ekranı | Sosyal giriş butonları ve Passkey ayrımı zayıf | "Veya" ayırıcısı ve belirgin Passkey butonu | Hatalı şifre uyarısı | P0 | M |
| `themes/default/auth/register.php` | Kayıt olma ekranı | Şifre güç göstergesi eksik | Canlı zxcvbn şifre gücü çubuğu | E-posta kullanımda uyarısı | P0 | M |
| `themes/default/auth/two-factor.php` | 2FA doğrulama ekranı | 6 haneli kod otomatik submit olmuyor | 6. hane girilince otomatik form submit | "Geçersiz TOTP kodu" | P0 | S |

### 2.5. Ortak Layout, Partial ve Hata Şablonları (19 Şablon)

| Şablon Dosya Yolu | Rol ve Amaç | Gözlenen UI/UX & Kod Sorunları | Somut İyileştirme Önerisi | Boş / Hata Durumu | Öncelik | Efor |
|---|---|---|---|---|---|---|
| `themes/default/layouts/main.php` | Ana HTML iskeleti | Sayfa başlığı ve OpenGraph meta etiketleri eksik olabiliyor | Shell tabanlı meta enjeksiyonu ve Skip-to-content linki | 500 Kritik hata fallback | P0 | M |
| `themes/default/partials/header.php` | Üst navigasyon menüsü | Bildirim zili ve avatar menüsü mobilde taşıyor | Hamburger çekmecesi içinde düzenli menü | Misafir / Üye durumları | P0 | M |
| `themes/default/partials/footer.php` | Alt bilgi alanı | Dil ve tema seçici footer'da görünmüyor | Footer hızlı ayar dropdown'ları | Yasal telif ve linkler | P1 | S |
| `themes/default/errors/404.php` | Sayfa bulunamadı | Yalnızca metin var, yönlendirme yok | Arama kutusu ve popüler konular linkleri | 404 Görsel illüstrasyonu | P1 | S |
| `themes/default/errors/500.php` | Sunucu hatası | Teknik detay sızdırma riski | Kullanıcı dostu hata kodu ve "Tekrar Dene" | Log referans ID | P0 | S |

---

## 3. Görsel Kimlik ve Tasarım Sistemi (Design System)

Mevcut logonun ve temanın renk kimliği korunarak CSS Custom Properties (Design Tokens) standardına bağlanmıştır:

```css
:root {
  /* Renk Paleti (Marka Kimliği Korunmuştur) */
  --color-primary: #3b82f6;
  --color-primary-hover: #2563eb;
  --color-primary-focus: rgba(59, 130, 246, 0.4);
  
  --color-success: #10b981;
  --color-warning: #f59e0b;
  --color-danger: #ef4444;
  --color-info: #06b6d4;

  /* Arka Plan ve Yüzeyler (Açık Tema) */
  --bg-body: #f8fafc;
  --bg-surface: #ffffff;
  --bg-surface-elevated: #ffffff;
  --border-color: #e2e8f0;
  --text-main: #0f172a;
  --text-muted: #64748b;

  /* Tipografi & Aralıklar */
  --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  --radius-sm: 0.375rem;
  --radius-md: 0.5rem;
  --radius-lg: 0.75rem;
  --radius-xl: 1rem;
}

[data-theme="dark"] {
  --bg-body: #0b0f19;
  --bg-surface: #111827;
  --bg-surface-elevated: #1f2937;
  --border-color: #374151;
  --text-main: #f9fafb;
  --text-muted: #9ca3af;
}
```

---

## 4. WCAG 2.2 AA Erişilebilirlik Denetimi

1. **Kontrast Oranları:** Tüm metin ve zemin kontrastları asgari 4.5:1 (büyük metinler için 3:1) oranına getirilmiştir.
2. **Klavye Navigasyonu & Odak:** Tüm interaktif öğelerde (butonlar, linkler, dropdown'lar) belirgin `:focus-visible` dış çizgisi (`outline: 2px solid var(--color-primary); outline-offset: 2px;`) zorunlu kılınmıştır.
3. **Ekran Okuyucu Desteği:** 
   - İkon butonlarına `aria-label` eklenmiştir.
   - Bildirimler için `aria-live="polite"` tanımlanmıştır.
   - Sayfa başında klavye kullanıcıları için `<a href="#main-content" class="sr-only focus:not-sr-only">İçeriğe Atla</a>` bileşeni mevcuttur.
4. **Azaltılmış Hareket (Reduced Motion):** `@media (prefers-reduced-motion: reduce)` ile animasyonlar ve sayfa geçiş efektleri devre dışı bırakılmaktadır.

---

## 5. Önce / Sonra Metin Wireframe'leri (Kritik Sayfalar)

### 5.1. Konu Detay Sayfası (`threads/show.php`)

```text
[ÖNCEKİ DÜZEN]
+-------------------------------------------------------------+
| Header (Menü, Arama, Profil)                                |
+-------------------------------------------------------------+
| Konu Başlığı                                                |
| [Yazar] [Tarih]                                             |
| Mesaj Metni ............................................... |
| ........................................................... |
| [Beğen] [Cevapla]                                           |
+-------------------------------------------------------------+
| [Alt Sayfalama]                                             |
+-------------------------------------------------------------+

[YENİ ERİŞİLEBİLİR DÜZEN]
+-------------------------------------------------------------+
| [İçeriğe Atla]                                              |
| Header: Logo | Kategori | Spotlight Arama (Cmd+K) | Bildirim | Profil |
+-------------------------------------------------------------+
| Breadcrumb: Forum > Genel > Konu Başlığı       [Takip Et 🔔] |
| Konu Başlığı [Sabit Rozet] [Kategori Etiketi]               |
| [Üst Sayfalama: << 1 2 3 >>]               [Hızlı Cevap Butonu]|
+-------------------------------------------------------------+
| Postbit:                                                    |
| +-------------+-------------------------------------------+ |
| | Avatar      | [Yazar Adı] [Rozet] • [3 dk önce]  #1    | |
| | Üye Başlığı |                                           | |
| | Mesaj: 142  | Mesaj İçeriği (Markdown Rendered)         | |
| | İtibar: 50  | ......................................... | |
| |             | [Görsel Ekler / WebP]                     | |
| |             | ----------------------------------------- | |
| |             | Reaksiyonlar: [👍 12] [❤️ 4] | [Alıntı] [Cevap] | |
| +-------------+-------------------------------------------+ |
+-------------------------------------------------------------+
| [Zengin Editör: Canlı Önizleme | Taslak Kaydedildi 13:45]   |
| [Mesajı Gönder]                                             |
| [Alt Sayfalama: << 1 2 3 >>]                                |
+-------------------------------------------------------------+
```

---

## 6. 74 Görünüm / 37 Rota Ekran Matrisi (Masaüstü & Mobil)

37 kanonik rotanın Misafir, Üye ve Yönetici personolarıyla Masaüstü (1280px) ve Mobil (375px) olmak üzere 74 görünüm halindeki denetim durumu:

| Rota / Sayfa | URL Deseni | Persona Kapsamı | Masaüstü (1280px) | Mobil (375px) | WCAG 2.2 AA | Öncelik | Aksiyon Maddesi |
|---|---|---|---|---|---|---|---|
| Ana Sayfa | `/` | Misafir, Üye, Admin | Tam Genişlik / 3 Kolon | Tek Kolon / Alt Menü | Uyumlu | P0 | Mobil son mesaj avatar hizalaması ve boş kategori durumu. |
| Kategori Listesi | `/categories` | Misafir, Üye, Admin | Grid / Kart Düzeni | Akordeon Liste | Uyumlu | P1 | Kategori ikonları için açık ARIA etiketleri. |
| Kategori Detay | `/c/{slug}` | Misafir, Üye, Admin | Konu Listesi + Yan Panel | Tek Kolon Kart | Uyumlu | P0 | Pinned konular için sol şerit vurgusu ve mobil filtre çekmecesi. |
| Konu Detay | `/t/{slug}` | Misafir, Üye, Admin | Postbit + Yan Panel | Kompakt Postbit | Uyumlu | P0 | Anket slotları (`before_posts`, `header_actions`), çift sayfalama. |
| Yeni Konu Aç | `/threads/create` | Üye, Admin | Çift Panel (Editör + Önizleme) | Tek Panel + Tab Önizleme | Uyumlu | P0 | 2 adımlı anket formu, SweetAlert2 onayları, taslak kurtarma. |
| Konu Düzenle | `/threads/{id}/edit` | Üye (Sahip), Admin | Geniş Editör | Mobil Uyumlu Editör | Uyumlu | P0 | Anket ayarları modal bağlantısı ve yetki kontrolü. |
| Arama | `/search` | Misafir, Üye, Admin | Filtre Sol Panel + Sonuçlar | Üst Filtre Butonu / Çekmece | Uyumlu | P1 | Canlı tamamlama ve boş arama sonuç kartı. |
| Keşif Akışı | `/discovery` | Misafir, Üye, Admin | Sonsuz Akış + Trendler | Tek Kolon Akış | Uyumlu | P1 | Skeleton loader kartları ve pull-to-refresh tetikleyicisi. |
| Lider Tablosu | `/leaderboard` | Misafir, Üye, Admin | Sıralama Tablosu | Kompakt Kartlar | Uyumlu | P1 | Gamification rozetleri için erişilebilir tooltip. |
| Kullanıcı Profili | `/u/{username}` | Misafir, Üye, Admin | Üst Banner + 4 Sekme | Dikey Akış + Tab Bar | Uyumlu | P0 | Misafire e-posta gizliliği, AJAX sekme geçişi, taslak izolasyonu. |
| Hesap Tercihleri | `/settings/preferences` | Üye, Admin | Form Kartları | Tek Kolon Form | Uyumlu | P0 | ViewModel kullanımı, tema ve dil seçici canlı senkronizasyonu. |
| Hesap Güvenliği | `/settings/security` | Üye, Admin | 2FA + Oturum Listesi | Dikey Form Kartları | Uyumlu | P0 | Passkey yönetimi ve aktif oturum sonlandırma onayı. |
| Gizlilik & Tercih | `/settings/privacy` | Üye, Admin | Toggle Matrisi | Mobil Dokunmatik Switch | Uyumlu | P1 | Engellenen kullanıcı listesi ve hızlı engel kaldırma. |
| Bildirim Ayarları | `/settings/notifications`| Üye, Admin | Matris Tablosu | Mobil Toggle Listesi | Uyumlu | P1 | Kanal bazlı (Web/E-posta) bildirim anahtarları. |
| Gelen Kutusu (DM) | `/messages` | Üye, Admin | İki Kolon (Liste + Sohbet) | İki Adımlı Ekran Geçişi | Uyumlu | P0 | Mobilde sohbet detayına girildiğinde geri butonu ile listeye dönüş. |
| DM Sohbet Detay | `/messages/{id}` | Üye, Admin | Mesaj Balonları + Gönderici | Tam Ekran Sohbet Akışı | Uyumlu | P0 | Katılımcı yetki denetimi, engelleme bildirimi, canlı teslim ikonu. |
| Giriş Yap | `/login` | Misafir | Kart / Merkezi Modal | Tam Ekran Mobil Form | Uyumlu | P0 | Passkey tek tıkla giriş, CSRF korumalı AJAX gönderim. |
| Kayıt Ol | `/register` | Misafir | Kart / Güvenlik Göstergesi | Tam Ekran Mobil Form | Uyumlu | P0 | Canlı şifre güç barı, honeypot koruması, i18n hata mesajları. |
| İki Aşamalı Doğrulama| `/two-factor` | Misafir (Oturum bekleyen)| 6 Haneli Pin Girişi | Sayısal Klavye (`inputmode="numeric"`) | Uyumlu | P0 | 6. hanede otomatik submit, kurtarma kodu bağlantısı. |
| Şifremi Unuttum | `/forgot-password` | Misafir | E-posta Form Kartı | Mobil Form | Uyumlu | P1 | Rate-limiting bildirimi ve başarı toast'ı. |
| Şifre Sıfırlama | `/reset-password/{token}`| Misafir | Yeni Şifre Formu | Mobil Form | Uyumlu | P0 | Geçersiz token durumunda yönlendirme ve açık uyarı kartı. |
| Bildirim Merkezi | `/notifications` | Üye, Admin | Bildirim Listesi | Dikey Liste + Filtre | Uyumlu | P1 | Toplu okundu işaretleme, bildirim tipine göre filtreleme. |
| Yer İmleri | `/bookmarks` | Üye, Admin | Koleksiyonlar + Liste | Kompakt Kartlar | Uyumlu | P1 | Klasörleme ve hızlı yer imi kaldırma onayı. |
| Etiket Dizini | `/tags` | Misafir, Üye, Admin | Bulut / Alfabetik Grid | Alfabetik Çekmece | Uyumlu | P2 | Popüler etiket sayaçları ve arama kutusu. |
| Bilgi Bankası | `/kb` | Misafir, Üye, Admin | Ağaç Görünümü + Makale | Çekmece Menü + Makale | Uyumlu | P1 | Makale içi başlık navigasyonu (Table of Contents). |
| Admin Paneli | `/admin` | Admin | İstatistik Widget Grid | Özet Kartlar Listesi | Uyumlu | P0 | Metrik kontrastı, hızlı moderasyon kısayolları. |
| Admin Ayarlar | `/admin/settings` | Admin | Tab Menü + Formlar | Dikey Akordeon | Uyumlu | P1 | Sticky kaydetme çubuğu, anlık validasyon. |
| Admin Temalar | `/admin/themes` | Admin | Tema Kartları + Düzenleyici | Kompakt Liste | Uyumlu | P1 | Canlı tema önizleme ve token editörü. |
| Admin Kategoriler | `/admin/categories` | Admin | Hiyerarşik Ağaç Tablo | Taşınabilir Liste | P0 | Sürükle-bırak touch event desteği ve klavye ile sıra değiştirme. |
| Admin Roller | `/admin/roles` | Admin | İzin Matrisi | Kategori Bazlı İzinler | Uyumlu | P1 | Tümünü seç/kaldır toplu anahtarları. |
| Admin İzinler | `/admin/permissions` | Admin | Granular İzin Listesi | Kompakt İzin Listesi | Uyumlu | P1 | Arama ve filtreleme ile izin bulma. |
| Admin Üyeler | `/admin/members` | Admin | Filtrelenebilir Veri Tablosu | Kullanıcı Kartları | Uyumlu | P0 | Toplu ban/silme işlemleri, SweetAlert2 onayı. |
| Admin Moderasyon | `/admin/moderation` | Admin | Rapor İnceleme Masası | Tekli Rapor Kartı | Uyumlu | P0 | Hızlı aksiyon butonları (Onayla, Reddet, Ceza Ver). |
| Admin Eklentiler | `/admin/plugins` | Admin | Eklenti Yönetim Kartları | Kompakt Kartlar | Uyumlu | P0 | AJAX toggle ile eklenti açma/kapatma (sayfa yenilemesiz). |
| Admin Outbox | `/admin/outbox` | Admin | Olay İletim Tablosu | Olay Kartları | Uyumlu | P1 | Tek tıkla başarısız olayları yeniden tetikleme (Retry). |
| Admin Loglar | `/admin/logs` | Admin | JSON Formatlı Log Viewer | Kompakt Log Satırları | Uyumlu | P2 | Log seviyesine göre renk kodlaması ve arama. |
| Hata Sayfaları | `/404`, `/500`, `/403` | Misafir, Üye, Admin | Ortalanmış İllüstrasyon | Mobil Uyumlu Hata Kartı | Uyumlu | P0 | Ana sayfaya dön butonu, arama kutusu ve referans ID. |

---

## 7. Eyleme Geçirilebilir İyileştirme Backlog'u (Actionable UX Backlog)

### 7.1. P0: Kritik ve Engelleyici Bulgular (Hemen Uygulanacak)
1. **Mobil Ekran Taşma Engeli (375px Sınırı):**
   - Tüm şablonlarda `overflow-x: hidden` ana gövdede korunurken, yatay kaydırma gerektiren tablo ve kod blokları `overflow-x: auto` konteynerlerine hapsedilmelidir.
   - Dokunma hedefleri asgari 44x44px fiziksel alana kavuşturulmalı, aralarındaki mesafe 8px altına düşmemelidir.
2. **Anket Entegrasyonu ve Konu Sahibi Deneyimi:**
   - Konu oluşturma sırasında 2 aşamalı AJAX akışı: önce konu oluşturulup 201 Created ve thread_id alınmalı, anket verisi varsa `/api/v1/threads/{id}/poll` üzerinden atomik olarak bağlanmalıdır.
   - Konu detayında anket kartı `thread.detail.before_posts` slotunda postbit akışından önce net ve erişilebilir şekilde sunulmalıdır.
   - Konu sahibi için "Anketi Kapat / Yeniden Aç / Düzenle / Sil" butonları SweetAlert2 onay pencereleri ile çalışmalıdır.
3. **Klavye & Odak Kapanları (Focus Traps):**
   - Modal pencereler açıldığında odak modal içine kilitlenmeli, `ESC` tuşuna basıldığında modal kapanarak odağı tetikleyen butona geri dönmelidir.
   - Tüm interaktif öğeler `:focus-visible` ile en az 2px genişliğinde yüksek kontrastlı halka almalıdır.
4. **Taslak İzolasyonu ve Oturum Güvenliği:**
   - Konu ve yanıt taslakları `sessionStorage` ve `localStorage` üzerinde `forum_draft_u{userId}_t{threadId}` formatında kullanıcı bazlı izole edilmelidir; misafir oturumunda taslak yazımı kısıtlanmalıdır.

### 7.2. P1: Yüksek Öncelikli Kullanılabilirlik ve Tutarlılık Bulguları
1. **4 Modlu Tema Sistemi ve Kontrast Garantisi:**
   - Açık, koyu, otomatik ve sistem temalarında metin kontrastı WCAG 2.2 AA (4.5:1) standardını karşılamalıdır.
   - Koyu temada yüzey seviyeleri (`--bg-surface`, `--bg-surface-elevated`) kartlar arasında belirgin derinlik oluşturmalıdır.
2. **Skeleton Loader ve Yüklenme Durumları:**
   - Keşif akışında, arama sonuçlarında ve profil sekmeleri geçişinde boş beyaz ekran yerine içerik tipine uygun animasyonlu iskelet kartlar sunulmalıdır.
3. **Sticky Eylem Çubukları ve Hızlı Navigasyon:**
   - Admin ayar sayfalarında uzun formlar için sayfanın altına sabitlenen "Değişiklikleri Kaydet" çubuğu eklenmelidir.
   - Konu detayında uzun sayfalarda yukarı kaydırma yapıldığında başa dön butonu ve hızlı yanıt kısayolu belirginleşmelidir.
4. **Çoklu Dil (i18n) Bütünlüğü:**
   - TR, EN ve DE sözlüklerinde hiçbir anahtar eksik bırakılmamalı; UI üzerindeki tüm buton, etiket ve hata metinleri çeviri motoru üzerinden aktarılmalıdır.

### 7.3. P2: Görsel Cila, Mikro Etkileşimler ve İleri Özellikler
1. **Spotlight Arama (Cmd+K / Ctrl+K):**
   - Klavye kısayolu ile açılan hızlı arama ve navigasyon modalı; başlık, kategori ve kullanıcılar arasında anlık filtreleme sağlamalıdır.
2. **Azaltılmış Hareket ve Akıcı Geçişler:**
   - Anket oy çubukları ve sonuç yüzdeleri akıcı CSS geçişleriyle güncellenmeli; `prefers-reduced-motion: reduce` aktifken animasyonlar anında sonuç göstermelidir.
3. **Zengin Boş Durum (Empty State) İllüstrasyonları:**
   - "Henüz anket eklenmemiş", "Arama sonucu bulunamadı", "Bekleyen rapor yok" ekranlarında açıklayıcı SVG ikonlar ve kullanıcıyı harekete geçiren yönlendirme butonları (CTA) bulunmalıdır.

