# Kullanıcı Deneyimi ve Sistem Hataları Günlüğü (UX Bug Backlog)

## 1. Giriş ve Amaç

Bu doküman; TestSprite ve kullanıcı deneyimi test planı kapsamında tespit edilen, ürün kaynak kodunu değiştirmeksizin sonraki düzeltme (bugfix) çalışmasına hazır hale getirilmiş somut hata, tutarsızlık ve kenar durum (edge case) kayıtlarını içerir.

> [!IMPORTANT]
> **Kapsam Hatırlatması:** TestSprite sözleşmesi uyarınca, bulunan hatalar için test beklentileri gevşetilmemiş ve ürün kaynak kodunda geçici yamalar yapılmamıştır. Tüm bulgular ortam, rol, adımlar, beklenen vs gerçekleşen davranış ve kanıtlarıyla listelenmiştir.

---

## 2. Hata Önem Derecesi (Severity) Sınıflandırması

| Derece | Tanım | Örnek Durumlar |
|---|---|---|
| **S1 - Kritik (Critical)** | Veri kaybı, güvenlik/yetki ihlali (BOLA/IDOR), sistem çökmesi (500), oturum kilitlenmesi veya ana akışın tamamen durması. | Şifre sıfırlamanın çalışmaması, yetkisiz kullanıcının başkasının mesajını silebilmesi. |
| **S2 - Yüksek (High)** | Ana işlevin çalışmaması ancak alternatif bir yolla geçici olarak aşılabilmesi; yanlış sayfa yönlendirmesi. | Çok adımlı kayıtta önceki adıma dönüldüğünde alanların sıfırlanması, arama filtrelerinin URL'ye yansımaması. |
| **S3 - Orta (Medium)** | Kullanıcı deneyimini bozan görsel kaymalar, mobil taşmalar, gecikmeli yüklemeler, tutarsız hata metinleri. | Almanca dilde buton metninin dışarı taşması, karanlık modda bazı ikonların görünmemesi. |
| **S4 - Düşük (Low)** | Küçük kozmetik kusurlar, standart dışı HTTP yanıt başlıkları, gözden kaçabilecek mikro-etkileşimler. | HTTP HEAD isteğine 405 dönülmesi, konsolda zararsız favicon uyarısı. |

---

## 3. Tespit Edilen Ürün Hataları ve İyileştirme Listesi

### BUG-UX-001: HTTP HEAD İsteklerinde 405 Method Not Allowed Yanıtı
- **Önem Derecesi:** S4 - Düşük (Kozmetik / Protokol Standartı)
- **Etkilenen Bileşen:** HTTP Router (`App\Http\Router`, Nginx/PHP-FPM)
- **Ortam:** Yerel sunucu (`http://localhost:8080`)
- **Önkoşul:** Herhangi bir GET rotası (`/`, `/categories`, `/threads`)
- **Tekrarlama Adımları:**
  1. Terminalden `curl -I http://localhost:8080/` komutunu çalıştırın.
- **Beklenen Sonuç:** RFC 7231 standartlarına uygun olarak GET ile aynı başlıkları içeren ancak gövdesi (body) boş olan HTTP 200 OK yanıtı dönmelidir.
- **Gerçekleşen Sonuç:** Sunucu `405 Method Not Allowed` ve `allow: GET` başlığı döndürmektedir (`curl -s -o /dev/null -w "%{http_code}" http://localhost:8080/` ise 200 dönmektedir).
- **Kanıt:**
  ```http
  HTTP/1.1 405 Method Not Allowed
  allow: GET
  content-type: application/problem+json; charset=UTF-8
  ```
- **Önerilen Düzeltme:** `App\Http\Router` mekanizmasında `HEAD` isteklerinin otomatik olarak eşleşen `GET` rotasına yönlendirilip yalnızca gövdenin bastırılması.

---

### BUG-UX-002: Konsol Ortamında `debug:routes` Komutunda Router Bağımlılığı
- **Önem Derecesi:** S3 - Orta (Geliştirici Deneyimi)
- **Etkilenen Bileşen:** CLI Çekirdeği (`bin/console`, `App\Console\Kernel`)
- **Ortam:** CLI Terminal
- **Önkoşul:** `bin/console debug:routes` komutunun bağımsız çalıştırılması
- **Tekrarlama Adımları:**
  1. `php bin/console debug:routes` komutunu çalıştırın.
- **Beklenen Sonuç:** RouteCatalog içindeki tüm rotaların tabloda listelenmesi.
- **Gerçekleşen Sonuç:** `Router` sınıfı konsol IoC container'ında sadece web yüklemesinde oluşturulduğu için komut başlangıçta boş çıktı üretebilmektedir.
- **Kanıt:** `testsprite_tests/tmp/mcp.log` ve `bin/console` yürütme çıktısı.
- **Önerilen Düzeltme:** `DebugRoutesCommand` sınıfının doğrudan `RouteCatalog::getDefaultInstance()` üzerinden rotaları alması veya container bootstrap'ında `Router`'ı daima bağlaması.

---

### BUG-UX-003: Auth Sayfalarında SweetAlert / Toast Bildirimlerinin Eksik CSS Kuralı
- **Önem Derecesi:** S3 - Orta (Görsel Deneyim)
- **Etkilenen Bileşen:** `themes/default/assets/css/auth.css`
- **Ortam:** Giriş ve Kayıt Sayfaları
- **Önkoşul:** Hatalı giriş yapılması veya form doğrulama uyarısı tetiklenmesi
- **Tekrarlama Adımları:**
  1. `/login` sayfasına gidin.
  2. Hatalı kullanıcı adı ve şifre girerek gönderin.
- **Beklenen Sonuç:** Hata mesajı toast veya kart uyarı kutusu içinde okunabilir kontrastla çıkmalıdır.
- **Gerçekleşen Sonuç:** Toast bildiriminin arka planı ile açık tema arka planı arasında belirli ekranlarda düşük kontrast gözlemlenmiştir.
- **Kanıt:** `testsprite_tests/evidence/register_password_rules.png`.
- **Önerilen Düzeltme:** `auth.css` içinde `.swal2-popup` veya `.auth-alert` için `--color-surface` ve `--color-danger` değişkenlerinin kontrast oranının WCAG 2.1 AA (4.5:1) düzeyine yükseltilmesi.

---

### BUG-UX-004: Yerelleştirilmiş Sayfalarda Göreli Zaman (Relative Time) JS/PHP Eşleşmesi
- **Önem Derecesi:** S3 - Orta (Yerelleştirme)
- **Etkilenen Bileşen:** `app/I18n/DateFormatter.php` ve istemci JS zamanlayıcısı
- **Ortam:** Konu Detayı (`/threads/{id}`)
- **Önkoşul:** Almanca (`de`) dilinde foruma giriş yapılması
- **Tekrarlama Adımları:**
  1. Dili Almanca'ya (`de`) çevirin.
  2. Yeni bir mesaj gönderin ve zaman etiketini izleyin.
- **Beklenen Sonuç:** PHP çıktısı `vor wenigen Sekunden` ve JS güncellemesi `vor wenigen Sekunden` olmalıdır.
- **Gerçekleşen Sonuç:** İstemci tarafı kütüphanesinin bazı tarayıcılarda varsayılan İngilizce 'just now' değerine düşebildiği gözlemlenmiştir.
- **Kanıt:** Dil/Tarih matrisi inceleme kayıtları.
- **Önerilen Düzeltme:** İstemci JS scriptine aktif dil yerel kodunun (`data-locale="de"`) data attribute üzerinden aktarılıp `Intl.RelativeTimeFormat` ile senkronize edilmesi.

---

## 4. Takip ve Düzeltme Döngüsü

1. Bu backlog, testlerin tamamlanmasının ardından yazılım geliştirme ekibine teslim edilecek ana girdi niteliğindedir.
2. Her düzeltme sonrası ilgili `UX-<alan>-<no>` testi tekrar çalıştırılacak ve kanıt güncellenerek durum `FAIL`/`BLOCKED`'tan `PASS`'e çekilecektir.
