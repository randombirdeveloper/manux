# Faz 5: Uygulama Yol Haritası, İş Paketleri ve Kalite Kapıları (Roadmap & Quality Gates)

Bu doküman; onaylanan denetim ve hedef mimari kararlarının ardından Faz 5 uygulama aşamasında yürütülecek 7 iş paketini, önceliklerini, efor/risk analizlerini ve kalite kabul kapılarını tanımlar.

---

## 1. İş Paketleri Özeti ve Uygulama Sırası

| Sıra | İş Paketi Kodu ve Adı | Öncelik | Efor | Risk | Bağımlılık |
|---|---|---|---|---|---|
| **1** | `WP-1`: Başlangıç Hataları ve Karakterizasyon Testleri | **P0** | M (3–5 Gün) | Orta | Yok |
| **2** | `WP-2`: Container Sözleşmeleri, Tek Bootstrap ve Pipeline | **P0** | L (6–10 Gün) | Yüksek | `WP-1` |
| **3** | `WP-3`: Plugin State Atomik CAS ve Migration Ayrımı | **P0** | L (6–8 Gün) | Yüksek | `WP-2` |
| **4** | `WP-4`: Controller / ViewModel ve Persistence Sınırları | **P1** | L (8–12 Gün) | Orta | `WP-2`, `WP-3` |
| **5** | `WP-5`: Seçilen Eklenti İyileştirmeleri ve Port Entegrasyonu | **P1–P2** | Modüler (M) | Orta | `WP-3` |
| **6** | `WP-6`: Tema Bileşenleri, WCAG AA ve 182 Şablon İyileştirmesi | **P1** | L (10–15 Gün) | Orta | `WP-4` |
| **7** | `WP-7`: Performans, Güvenlik, PHPStan (Max) ve Kapanış | **P0–P1** | M (4–6 Gün) | Orta | `WP-1` - `WP-6` |

*Efor Ölçeği:* **S:** 1–2 Mühendis-Günü, **M:** 3–5 Mühendis-Günü, **L:** 6–15 Mühendis-Günü.

---

## 2. Detaylı İş Paketleri (Work Packages)

### WP-1: Başlangıç Hataları ve Kritik Akış Karakterizasyon Testleri
- **Kapsam:**
  - `live-designer-lazy-load.test.js` içindeki yakalanmamış asenkron hatanın düzeltilmesi.
  - PHPUnit ve Vitest test paketlerinin tam izole ve temiz çalışır hale getirilmesi.
  - Login, logout, konu açma, mesaj yazma, arama, profil güncelleme ve eklenti yönetimi için uçtan uca karakterizasyon testleri yazılması.
- **Kabul Kriteri:** 2.473 PHPUnit testi ve 385 Vitest testi sıfır hata/istisna ile tamamlanır.

### WP-2: Container Sözleşmeleri, Tek Bootstrap ve Pipeline Sırası
- **Kapsam:**
  - `App\Core\Container`'ın PSR-11 `has()` ve `get()` davranışının düzeltilmesi (`AUDIT-CORE-001`).
  - `bootstrap/app.php` ve `bin/console`'un `AppBootCoordinator` etrafında tek composition root olarak birleştirilmesi (`AUDIT-CORE-002`).
  - PSR-15 Middleware zincirinin kısa devre, hata ve güvenlik başlığı sırasının kesinleştirilmesi.
- **Kabul Kriteri:** `ContainerTest` tüm PSR-11 assertion'larını geçer; CLI ve HTTP aynı provider yaşam döngüsünü paylaşır.

### WP-3: Eklenti State Atomik CAS, Katkı Yaşam Döngüsü ve Migration Ayrımı
- **Kapsam:**
  - `AppExtensionStateStore`'a `flock(LOCK_EX)` tabanlı atomik revizyon kontrolü (CAS) eklenmesi (`AUDIT-CORE-003`).
  - `PluginManager` içerisinden erken migration çağrısının kaldırılması; `php bin/console migrate` komutuna bağlanması (`AUDIT-CORE-004`).
  - `RouteInstaller` 6 parametre uyuşmazlığının `LocalizedRouteAdapter` ile çözülmesi (`AUDIT-CORE-005`).
- **Kabul Kriteri:** Eşzamanlı 50 paralel state yazma testinde tek bir state bozulması yaşanmaz; devre dışı eklentiler migration çalıştırmaz.

### WP-4: Controller / ViewModel ve Persistence Sınırları
- **Kapsam:**
  - Şablon katmanındaki doğrudan repository çağrılarının (`preferences.php` vb. `AUDIT-CORE-006`) kaldırılması.
  - Controller'ların saf HTTP girdi/çıktı adaptörlerine dönüştürülmesi; iş mantığının CQRS handler'lara taşınması.
  - Şablonlara yalnızca tip güvenli `ViewModel` nesnelerinin aktarılması.
- **Kabul Kriteri:** Hiçbir `.php` şablonu içinde `app()`, `Container::getInstance()` veya PDO repository çağrısı kalmaz.

### WP-5: Seçilen Eklenti İyileştirmeleri ve Port Entegrasyonları
- **Kapsam:**
  - 17 aday özellik arasından önceliklendirilen Passkey, 2FA kurtarma, Taslak oto-kayıt, Gelişmiş Arama ve Webhook eklentilerinin modernize edilmesi.
  - Modül portlarının (`AuthenticationPortInterface`, `SearchDriverInterface`, `MediaStoragePortInterface`) güçlendirilmesi.
- **Kabul Kriteri:** Eklentiler kapatıldığında çekirdek sistem hatasız fallback sağlar.

### WP-6: Tema Bileşenleri, WCAG 2.2 AA ve 182 Şablon İyileştirmesi
- **Kapsam:**
  - 182 şablonun Design Tokens ve ortak HTML5/TailwindCSS bileşenlerine (`Button`, `Modal`, `Table`, `Form`, `Toast`) bağlanması.
  - WCAG 2.2 AA kontrast, klavye `:focus-visible` ve ekran okuyucu `aria-*` etiketlerinin tamamlanması.
  - SweetAlert2 ve `dataset` bildirimlerinin standartlaştırılması.
- **Kabul Kriteri:** Lighthouse / Axe erişilebilirlik skoru >= 95; tüm şablonlarda boş/yükleniyor/hata durumları eksiksiz çalışır.

### WP-7: Performans, Güvenlik, PHPStan (Max) ve Dokümantasyon Kapanışı
- **Kapsam:**
  - 219 PHPStan hatasının sıfırlanması ve seviyenin `level: max` seviyesine çıkarılması.
  - N+1 sorguların eager loading ile optimize edilmesi, benchmark p95 yanıt süresinin ölçülmesi.
  - `CHANGELOG.md`, mimari rehberler ve OpenAPI dokümanlarının güncellenmesi.
- **Kabul Kriteri:** PHPStan 0 hata, OWASP denetimi temiz, test süresi başlangıç değerini aşmaz.

---

## 3. Kalite Kapıları ve Kabul Kriterleri (Quality Gates)

```mermaid
graph LR
    QG1[Kapı 1: Karakterizasyon Testleri %100 Yeşil] --> QG2[Kapı 2: Tek Bootstrap & State Atomik CAS]
    QG2 --> QG3[Kapı 3: Şablon ViewModel Ayrımı]
    QG3 --> QG4[Kapı 4: WCAG 2.2 AA & 182 Şablon Onayı]
    QG4 --> QG5[Kapı 5: PHPStan 0 Hata & Final Release]
```

1. **İzolasyon Profili Testi:** Core-only, Minimum Product ve Full Product profilleri ayrı ayrı test edilir.
2. **Kritik Akış Regresyonu:** Login, Logout, Konu Yazma, Özel Mesajlaşma ve Eklenti Yönetimi regresyon testlerinden tam not almalıdır.
3. **Eşzamanlılık ve Dayanıklılık:** 50 eşzamanlı worker/iş parçacığı altında state revizyonu ve önbellek kilitleri test edilir.
4. **Statik Analiz Kapısı:** `php vendor/bin/phpstan` sıfır hata ile tamamlanmalıdır.
5. **Erişilebilirlik Kapısı:** Otomatik erişilebilirlik tarayıcısı ile manuel klavye testi birlikte onaylanmalıdır.
