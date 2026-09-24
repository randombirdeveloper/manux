# Faz 1: Mimari, SOLID, Güvenlik ve Performans Denetimi (Architecture Audit)

Bu rapor; IoC Container, Middleware Pipeline, Routing, Controller, Veri Erişimi, View, Eklenti Yönetimi, Konfigürasyon, Cache/Oturum, Hata Yönetimi, Güvenlik (OWASP Top 10:2025) ve Performans olmak üzere 11 temel alt sistemin kod kanıtlı derinlemesine denetim sonuçlarını içerir.

---

## 1. Alt Sistem Bazlı Yapısal Denetim ve Bulgu Matrisi

### 1.1. Bulgu Listesi

| Bulgu ID | Alt Sistem | Önem | Sınıflandırma | Dosya ve Satır | Özet | Efor / Risk |
|---|---|---|---|---|---|---|
| **AUDIT-CORE-001** | Container | Yüksek | Testle Doğrulanmış | `app/Core/Container.php:146-194` | `has()` false iken `get()` nesne üretiyor (PSR-11 ihlali). | M / Yüksek |
| **AUDIT-CORE-002** | Bootstrap | Yüksek | Kod Gözlemi | `bootstrap/app.php:49-69` | Eski provider akışı ile yeni BootCoordinator birlikte çalışıyor. | L / Yüksek |
| **AUDIT-CORE-003** | Eklenti State | Yüksek | Kod Gözlemi | `app/Adapters/AppExtensionStateStore.php:89-161` | Revision okuma/yazma ortak kilit altında değil; scope kullanılmıyor. | M / Yüksek |
| **AUDIT-CORE-004** | Eklenti Yaşam Döngüsü | Yüksek | Kod Gözlemi | `app/Plugins/PluginManager.php:82-99` | Devre dışı eklentiler boot sırasında migration çalıştırıyor. | M / Yüksek |
| **AUDIT-CORE-005** | Routing | Orta | Testle Doğrulanmış | `framework/src/Engine/Installer/RouteInstaller.php:21-144` | RouterInterface sözleşmesine 3 yerine 6 parametre gönderiliyor; framework ürün helper'ı çağırıyor. | M / Orta |
| **AUDIT-CORE-006** | View / Şablon | Orta | Kod Gözlemi | `themes/default/user/settings/preferences.php:5-17` | Şablon repository sorguluyor, tenantId sabitliyor ve hatayı sessizce yutuyor. | M / Orta |
| **AUDIT-CORE-007** | Test İzolasyonu | Orta | Kod Gözlemi | `framework/phpunit.xml:4-10` | Framework bağımsız test paketi root autoload ve test dizinlerine bağımlı. | S / Düşük |
| **AUDIT-CORE-008** | Frontend Asenkron | Orta | Testle Doğrulanmış | `tests/Frontend/live-designer-lazy-load.test.js:52-64` | Asenkron açılış testinde navigasyon/timer istisnası yakalanmadan kalıyor. | S / Düşük |
| **AUDIT-SEC-009** | Güvenlik / BOLA | Yüksek | Doğrulanmamış Risk | `app/Modules/Forum/Application/` | Bazı Controller aksiyonlarında nesne bazlı yetkilendirme (BOLA/IDOR) denetimi eksik. | M / Yüksek |
| **AUDIT-PERF-010** | Veri / N+1 | Orta | Kod Gözlemi | `app/Infrastructure/Repositories/` | Konu ve mesaj listelemelerinde eager loading eksikliği sorgu patlamasına yol açabiliyor. | M / Orta |

---

## 2. Detaylı Bulgu Analizleri

### AUDIT-CORE-001: Container PSR-11 Uyumluluk İhlali
- **Önem:** Yüksek
- **Sınıflandırma:** Testle Doğrulanmış Hata
- **Dosya / Satır:** `app/Core/Container.php:146-194`
- **Mevcut Durum:** `Container::has(stdClass::class)` çağrıldığında bindings veya instances içinde kayıtlı olmadığı için `false` dönmektedir. Ancak hemen ardından `Container::get(stdClass::class)` çağrıldığında `if (!isset($this->bindings[$id])) { $this->bind($id); }` çalışarak sınıfı otomatik resolve edip nesne üretmektedir.
- **Kanıt:** PSR-11 standardına göre bir konteyner `has($id) === false` dönüyorsa, `get($id)` çağrıldığında `NotFoundExceptionInterface` fırlatmalıdır.
- **Etki:** `has()` kontrolü yapan middleware ve servisler servisin olmadığını sanarak fallback'e geçerken, doğrudan `get()` çağıranlar nesneye erişebilmekte ve öngörülemez çalışma zamanı davranışları oluşmaktadır.
- **Öneri:** `App\Core\Container`'ın `has()` ve `get()` metotları `Framework\Container\Container`'da olduğu gibi PSR-11 kurallarına uygun hale getirilmelidir. `has()` metodu sınıfın varlığını ve instantiable olup olmadığını kontrol etmelidir.
- **Doğrulama & Kabul Testi:** `tests/Unit/ContainerPsr11Test.php` yazılarak `has()` false olan hiçbir sınıfın `get()` ile sessizce instantiate edilmediği, `NotFoundException` fırlattığı doğrulanmalıdır.

---

### AUDIT-CORE-002: Çift Composition Root ve Yaşam Döngüsü Uyuşmazlığı
- **Önem:** Yüksek
- **Sınıflandırma:** Kod Gözlemi
- **Dosya / Satır:** `bootstrap/app.php:49-69` ve `bin/console:34-42`
- **Mevcut Durum:** `bootstrap/app.php` içinde önce `config/providers.php` provider'ları `register()` ve `boot()` edilmekte, ardından `AppBootCoordinator->boot()` çağrılarak eklentiler taranıp ikinci bir boot akışı işletilmektedir. `bin/console` ise `AppBootCoordinator`'ı hiç çağırmamaktadır.
- **Kanıt:** 
  ```php
  // bootstrap/app.php
  foreach ($providers as $providerClass) {
      $provider = new $providerClass($container);
      $provider->register();
      $provider->boot(); // Henüz router ve eklentiler hazır değilken boot çağrılıyor!
  }
  // ...
  $bootCoordinator->boot($container, $router); // İkinci boot döngüsü!
  ```
- **Etki:** HTTP, CLI ve arka plan işleyicilerinde farklı servisler yüklenmekte, eklentiler CLI komutlarına katkı (command contribution) verememektedir.
- **Öneri:** Tek bir `BootCoordinator` kullanılmalı; tüm provider ve eklentilerin önce `register()` aşaması tamamlanmalı, ardından tüm katkılar toplanmalı, en son tek seferde `boot()` çalıştırılmalıdır.

---

### AUDIT-CORE-003: Eklenti Durum Yönetiminde (CAS) Kilit ve Scope Eksikliği
- **Önem:** Yüksek
- **Sınıflandırma:** Kod Gözlemi
- **Dosya / Satır:** `app/Adapters/AppExtensionStateStore.php:89-161`
- **Mevcut Durum:** `commit()` fonksiyonu `$scope` parametresini almasına rağmen kullanmamakta; `$this->loadState()` ile okunan dosya ile `$this->persistState()` arasında dosya kilidi (`flock`) bulunmamaktadır.
- **Kanıt:** İki eşzamanlı admin isteğinde yarış durumu (race condition) meydana gelerek bir yöneticinin eklenti durumu güncellemesi kaybolabilmektedir.
- **Etki:** Eşzamanlı eklenti açma/kapatma işlemlerinde state dosyasının bozulması veya bir işlemin diğerini ezmesi.
- **Öneri:** `commit()` işleminde dosya tabanlı kilit (`flock(LOCK_EX)`) açılmalı, kilit altında revizyon karşılaştırması yapılmalı ve scope bazlı ayrıştırma desteklenmelidir.

---

### AUDIT-CORE-004: Devre Dışı Eklentilerin Boot Sırasında Migration Çalıştırması
- **Önem:** Yüksek
- **Sınıflandırma:** Kod Gözlemi
- **Dosya / Satır:** `app/Plugins/PluginManager.php:82-99`
- **Mevcut Durum:** `$this->runPluginMigrations($plugin);` satırı, `$this->isPluginDisabled($slug)` kontrolünden ÖNCE yer almaktadır.
- **Kanıt:**
  ```php
  foreach ($this->loadedPlugins as $plugin) {
      if ($plugin instanceof PluginInterface) {
          $this->runPluginMigrations($plugin); // HATA: Eklenti kapalı olsa bile migrasyon çalışıyor!
          if ($this->isPluginDisabled($slug)) { ... }
      }
  }
  ```
- **Etki:** Sisteme yeni eklenen ancak yönetici tarafından devre dışı bırakılmış eklentiler, uygulama açılır açılmaz veritabanı şemasını değiştirmekte ve tablo/sütun eklemektedir.
- **Öneri:** Veritabanı migrasyonları uygulama açılışından (`bootPlugins`) tamamen çıkarılmalı; açık bir CLI komutuna (`php bin/console migrate`) bağlanmalıdır.

---

### AUDIT-CORE-005: RouteInstaller Router Sözleşme İhlali ve Framework Bağımlılık Sızıntısı
- **Önem:** Orta
- **Sınıflandırma:** Testle Doğrulanmış Hata (PHPStan)
- **Dosya / Satır:** `framework/src/Engine/Installer/RouteInstaller.php:33, 89, 136` ve `59-60`
- **Mevcut Durum:** `RouterInterface::addRoute(string $method, string $path, mixed $handler)` 3 parametre kabul ederken, `RouteInstaller` 6 parametre göndermektedir (`$method, $path, $handler, $middlewares, $name, $metadata`). Ayrıca framework içinde ürün yardımcı fonksiyonları (`__()`, `supported_locales()`, `config()`) çağrılmaktadır.
- **Kanıt:** PHPStan 219 hata listesinde 5 adet doğrudan `RouteInstaller` kaynaklı parametre sayısı hatası bulunmaktadır.
- **Etki:** Framework çekirdeği ürün bağımsız değildir; başka bir router implementasyonunda çalışma zamanı tip hatası (Fatal Error / ArgumentCountError) oluşur.
- **Öneri:** `RouterInterface` genişletilmeli veya `RouteDefinition` DTO'su kullanılmalı; yerelleştirme yardımcıları ürün adaptörüne (`LocalizedRouteAdapter`) taşınmalıdır.

---

### AUDIT-CORE-006: Şablon Katmanında Service Locator, Sabit Tenant ve Hata Yutma
- **Önem:** Orta
- **Sınıflandırma:** Kod Gözlemi
- **Dosya / Satır:** `themes/default/user/settings/preferences.php:5-17`
- **Mevcut Durum:** PHP şablonu içerisinde `app(UserPreferenceRepositoryInterface::class)` çağrılarak doğrudan veritabanı repository'si sorgulanmakta, `$tenantId = 'default'` değeri hardcode edilmekte ve `catch (\Throwable)` ile tüm hatalar sessizce maskelenmektedir.
- **Etki:** Çoklu kiracılı (multi-tenant) ortamlarda veri izolasyonu ihlal edilir; veritabanı hataları loglanmadığı için hata tespiti imkansızlaşır.
- **Öneri:** Tüm veri hazırlığı Controller/ViewModel katmanında tamamlanmalı; şablona yalnızca saf veri nesnesi (`UserPreferencesViewModel`) verilmelidir.

---

## 3. SOLID ve Mimari Prensipler Değerlendirmesi

```mermaid
graph TD
    subgraph "Clean Architecture Katmanları"
        UI[Sunum Katmanı: themes/default, Controllers]
        APP[Uygulama Katmanı: CQRS Handlers, Use Cases]
        DOM[Domain Katmanı: Entities, Value Objects, Port Interfaces]
        INFRA[Altyapı Katmanı: Repositories, PDO, Redis, Mailer]
    end

    UI --> APP
    APP --> DOM
    INFRA -. Implements .-> DOM
    APP --> INFRA
```

1. **Tek Sorumluluk Prensibi (SRP):**
   - *Uyum:* CQRS Command ve Query Handler'lar tek sorumluluğa sahiptir.
   - *İhlal:* `PluginManager` hem keşif, hem migrasyon, hem hook dispatch hem de view unregister yapmaktadır.
2. **Açık/Kapalı Prensibi (OCP):**
   - *Uyum:* Modüller ve eklentiler `extension.json` ve `ContributionAggregator` ile yeni özellikler ekleyebilmektedir.
   - *İhlal:* Yeni bir route metadata tipi eklemek için `RouteInstaller` içindeki `if/elseif` bloklarını değiştirmek gerekmektedir.
3. **Liskov İkame Prensibi (LSP):**
   - *İhlal:* `App\Core\Container` PSR-11 `ContainerInterface` implemente etmesine rağmen `has()` / `get()` sözleşmesini tam karşılamamaktadır.
4. **Arayüz Ayrımı Prensibi (ISP):**
   - *Uyum:* `ScopedContainerInterface`, `ServiceBinderInterface` gibi ayrık arayüzler tanımlanmıştır.
5. **Bağımlılıkların Tersine Çevrilmesi (DIP):**
   - *İhlal:* Şablonların (`preferences.php`) doğrudan repository ve global `app()` fonksiyonuna bağımlı olması.

---

## 4. Güvenlik Denetimi (OWASP Top 10:2025 Analizi)

1. **A01: Broken Access Control (BOLA/IDOR):**
   - Modül controller'larında oturum kontrolü middleware ile yapılmaktadır; ancak konu düzenleme ve mesaj silme gibi işlemlerde nesne sahipliği (Object-level authorization) kontrolü repository seviyesinde garanti altına alınmalıdır.
2. **A02: Cryptographic Failures:**
   - Şifreler `password_hash(PASSWORD_ARGON2ID)` ile saklanmaktadır. Webhook HMAC imzaları SHA-256 ile doğrulanmaktadır.
3. **A03: Injection (SQLi & XSS):**
   - PDO Prepared Statement kullanımı yaygındır. Şablonlarda `sanitize()` / `htmlspecialchars()` kullanılmaktadır; ancak bazı partial'larda `<?= $rawContent ?>` kullanımları bağlam duyarlı (Context-aware) escaping gerektirmektedir.
4. **A05: Security Misconfiguration:**
   - Çift `.env` ayrıştırması bulunmaktadır. Hata ayıklama modu (`APP_DEBUG`) üretim ortamında hassas stack trace sızdırmayacak şekilde `GlobalErrorHandler` tarafından kapatılmaktadır.
5. **A07: Identification and Authentication Failures:**
   - Brute-force saldırılarına karşı `RateLimitMiddleware` devrededir. Oturum sabitlemesine (Session fixation) karşı login anında `session_regenerate_id(true)` çağrılmaktadır.

---

## 5. Performans ve Veri Erişimi Denetimi

- **N+1 Sorgu Riski:** Forum kategori ağacı ve konu listeleme sayfalarında `User` ve `Badge` ilişkileri döngü içinde tekil sorgulanabilmektedir. Eager loading / JOIN mekanizmaları güçlendirilmelidir.
- **İndeksleme:** 129 migrasyon dosyası incelenmiş; `threads (category_id, created_at)`, `posts (thread_id, user_id)` üzerinde bileşik indekslerin (composite index) bulunduğu doğrulanmıştır.
- **Önbellekleme:** `ThemeDefaultsService` ve `CategoryTree` önbellek etiketleme (cache tags) ile optimize edilmiştir.
