# Faz 2: Kademeli Refaktör ve Geçiş Planı (Refactor & Migration Plan)

Bu doküman; mevcut mimariden hedef mimariye geçiş sırasında sistemin kesintiye uğramamasını, 2.473 testin her aşamada yeşil kalmasını ve geriye dönük uyumluluğun korunmasını sağlayan atomik adımları tanımlar.

---

## 1. Eski -> Yeni Dosya Eşleme Tablosu

| Eski Bileşen / Dosya | Yeni Hedef Konum | Rol ve Değişiklik Özeti |
|---|---|---|
| `app/Core/Container.php` | `app/Adapters/LegacyContainerAdapter.php` -> `Framework\Container\Container` | PSR-11 uyumlu çekirdek container kullanılır; eski facade çağrıları adaptör üzerinden iletilir. |
| `bootstrap/app.php` | `bootstrap/app.php` (Sadeleştirilmiş) | Çift provider akışı kaldırılır, tüm başlatma `AppBootCoordinator` üzerinden tek seferde yürütülür. |
| `bin/console` | `bin/console` (Unified Boot) | CLI da `AppBootCoordinator` kullanarak eklenti komutlarını otomatik keşfeder. |
| `framework/src/Engine/Installer/RouteInstaller.php` | `app/Adapters/Routing/LocalizedRouteInstaller.php` | Ürün yerelleştirme yardımcıları (`__()`, `supported_locales()`) framework dışına alınır. |
| `app/Plugins/PluginManager.php` | `app/Adapters/LegacyPluginManagerAdapter.php` | Migration çalıştırma sorumluluğu CLI'a devredilir; snapshot tabanlı yönetim kullanılır. |
| `themes/default/user/settings/preferences.php` | `themes/default/user/settings/preferences.php` + `UserPreferencesViewModel` | Şablon içi veritabanı sorguları ViewModel katmanına taşınır. |

---

## 2. Atomik Uygulama Sırası ve Adımları

```mermaid
graph TD
    S1[Adım 1: Karakterizasyon ve Emniyet Testleri] --> S2[Adım 2: Container PSR-11 & BootCoordinator Birleştirme]
    S2 --> S3[Adım 3: Eklenti State Atomic CAS & Migration İzolasyonu]
    S3 --> S4[Adım 4: RouteInstaller Sözleşme & Adaptör Ayrımı]
    S4 --> S5[Adım 5: Şablon Katmanı ViewModel Dönüşümü]
    S5 --> S6[Adım 6: PHPStan Temizliği & Final Doğrulama]
```

### Adım 1: Karakterizasyon ve Emniyet Testleri (Safety Net)
- **Hedef:** Refaktör öncesinde kritik akışları garanti altına alan uçtan uca testleri çalıştırmak.
- **Kapsam:** Login, konu açma, mesaj gönderme, profil güncelleme, admin eklenti toggle.
- **Komut:** `php vendor/bin/phpunit` & `npm run test:unit`

### Adım 2: Container PSR-11 ve Unified Bootstrap
- **Hedef:** `App\Core\Container`'ın `has()` ve `get()` tutarsızlığını gidermek; `bootstrap/app.php` ve `bin/console`'u tek `AppBootCoordinator` akışında toplamak.
- **Değişiklik:** `App\Core\Container`'ı `Framework\Container\Container` sözleşmesine uyumlu hale getirmek.
- **Doğrulama:** `php vendor/bin/phpunit tests/Unit/ContainerTest.php`

### Adım 3: Eklenti State Store Atomic CAS ve Migration Ayrımı
- **Hedef:** `AppExtensionStateStore`'a `flock(LOCK_EX)` tabanlı atomik commit eklemek; `PluginManager` içindeki erken migration çağrısını CLI'a taşımak.
- **Değişiklik:** `AppExtensionStateStore.php` ve `PluginManager.php`.
- **Doğrulama:** `php vendor/bin/phpunit tests/Integration/AppExtensionStateStoreTest.php`

### Adım 4: RouteInstaller ve Router Sözleşmesi Düzeltmesi
- **Hedef:** 6 parametre uyuşmazlığını gidermek, framework içindeki `__()` helper çağrılarını kaldırmak.
- **Değişiklik:** `framework/src/Engine/Installer/RouteInstaller.php` ve `app/Adapters/Routing/LocalizedRouteAdapter.php`.
- **Doğrulama:** `php vendor/bin/phpstan analyse framework/src/Engine/Installer/RouteInstaller.php`

### Adım 5: Şablon ViewModel Dönüşümü
- **Hedef:** Şablon içi veritabanı çağrılarını (`preferences.php` vb.) kaldırıp Controller'dan ViewModel ile beslemek.
- **Değişiklik:** `app/Http/Controllers/Web/UserPreferencesController.php`, `themes/default/user/settings/preferences.php`.
- **Doğrulama:** `php vendor/bin/phpunit tests/Integration/Experience/UserThemePreferenceApiControllerTest.php`

### Adım 6: Statik Analiz (PHPStan) ve Regresyon Kapanışı
- **Hedef:** 219 PHPStan hatasını kategori kategori çözmek, PHPStan seviyesini yükseltmek.
- **Komut:** `php vendor/bin/phpstan analyse --memory-limit=1G`

---

## 3. Geri Alma (Rollback) Stratejisi

Her atomik adım izole bir git commit'i olarak uygulanacaktır. Herhangi bir adımda test veya statik analiz başarısız olursa:
1. `git stash` veya `git checkout -f <onceki-commit>` ile ilgili adım anında geri alınır.
2. State dosyası bozulmalarına karşı `storage/framework/extensions.json.bak` yedeği devreye sokulur.
3. Veritabanı şema değişiklikleri için her migrasyona karşılık gelen `down()` metodu işletilir.
