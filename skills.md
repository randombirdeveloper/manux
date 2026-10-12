# skills.md — Teknik Rehber

Bu dosya, projenin teknoloji yığınını, katmanlı mimari yapısını, i18n çeviri sistemini ve geliştirme standartlarını tanımlayan teknik bir rehberdir.

---

## 🛠️ Teknoloji Yığını

- **Dil**: PHP 8.3+ (`declare(strict_types=1);`)
- **Mimari**: Hexagonal (Ports & Adapters) / Clean Architecture + CQRS + Outbox Pattern + Manifest v3 Eklenti Sözleşmesi
- **HTTP ve Pipeline**: PSR-7 (`Psr7Request`, `Psr7Response`) ve PSR-15 Middleware zinciri + Trusted Proxies & Early Rate Limiting
- **Veritabanı ve Sürücü**: MariaDB 11.4+ (Prod/Dev), SQLite (`:memory:` & file - Test), PDO, Özel `EntityManager` ve QueryBuilder
- **API**: REST (/api/v1, /api/v2, /api/v3) ve GraphQL (/graphql)
- **Önbellek ve Dağıtık Kilit**: Redis Redlock & In-memory Fallback
- **Arama Motoru**: Meilisearch Driver & SQL LIKE Fallback
- **Test Çerçevesi**: Özel PHPUnit Uyumlu Test Runner (`tests/runner.php`), Vitest (Frontend), Playwright (E2E)
- **Konteynerleştirme & Araçlar**: Docker, Docker Compose, GNU Makefile, OpenAPI 3.0 Spec

---

## 📁 Klasör Yapısı ve Katman Sorumlulukları

```text
forumm/
├── app/
│   ├── Auth/                  # Kimlik doğrulama, JWT, OAuth ve şifre sıfırlama yöneticileri
│   ├── Console/               # CLI komutları ve komut arayüzleri
│   ├── Core/                  # Konfigürasyon, IoC Container, Uygulama çekirdeği
│   ├── Cqrs/                  # CommandBus, QueryBus, Command/Query işleyicileri
│   ├── Database/              # EntityManager, Migrasyon ve Seeder motoru
│   ├── Domain/                # Entity sınıfları, Value Object'ler, Domain Event'ler ve Repository Arayüzleri
│   ├── Events/                # Olay dinleyicileri (Subscribers) ve Dispatcher
│   ├── Exceptions/            # RFC7807 problem detayları hata yöneticisi
│   ├── Gamification/          # İtibar motoru ve BadgeEngine
│   ├── Http/                  # PSR-7 İstek/Yanıt, Router, Pipeline ve Middleware'ler
│   │   ├── Controllers/Api/V1 # API Denetleyicileri
│   │   └── Middlewares/       # İstek işleme middleware'leri (Rate limit, Auth, Logger vb.)
│   ├── I18n/                  # Çoklu dil çeviri motoru (Translator)
│   ├── Infrastructure/        # Repository somut implementasyonları ve dış servis adaptörleri
│   ├── Logging/               # Yapılandırılmış loglama motoru (Logger)
│   ├── Moderation/            # Sövgü filtresi, spam denetleme ve rapor yöneticisi
│   ├── Outbox/                # Outbox event işlemcisi
│   ├── Search/                # Arama motoru yöneticisi ve Meilisearch adaptörü
│   └── Security/              # Honeypot antispam, Audit Logger ve Güvenlik araçları
├── config/                    # Sistem yapılandırma dosyaları (cors, security, tenancy, auth vb.)
├── database/
│   ├── migrations/            # Tablo migrasyon dosyaları (23 tablo)
│   └── seeders/               # Örnek veri seed sınıfları
├── docs/                      # OpenAPI v3.0 spesifikasyonu (openapi.yaml)
├── lang/                      # i18n çeviri sözlükleri (en, tr, de)
├── routes/                    # Web ve API rota tanımları (web.php, api.php)
├── tests/                     # Birim, özellik ve entegrasyon testleri
└── Makefile                   # Geliştirici otomasyon komutları
```

---

## 🏛️ Clean Architecture ve Bağımlılık Kuralları

1. **Domain Katmanı (`app/Domain`)**:
   - En iç katmandır. Entity'leri, Value Object'leri ve Domain Event'leri barındırır.
   - **YASAK**: Framework, HTTP isteği, PDO veya dış servis bağımlılığı alamaz.

2. **Application / CQRS Katmanı (`app/Cqrs`)**:
   - Kullanım senaryolarını (Use Case) orkestre eder.
   - Veritabanına `RepositoryInterface` arayüzleri üzerinden erişir.
   - Dış dünya detaylarını bilmez.

3. **Infrastructure Katmanı (`app/Infrastructure`, `app/Database`)**:
   - Veritabanı erişimi, dış HTTP servisleri veya disk işlemlerini gerçekleştirir.
   - Domain arayüzlerini (`ThreadRepositoryInterface` vb.) implemente eder.

4. **HTTP Katmanı (`app/Http`)**:
   - Dış dünyaya açılan adaptördür. İstekleri karşılar, DTO/Command oluşturur ve yanıt döner.

---

## 🌐 Çoklu Dil (i18n) Kullanım Rehberi

### Çeviri Dosyaları Konumu
Çeviriler `lang/{locale}/{domain}.php` dizininde yer alır:
- `lang/en/messages.php`, `lang/tr/messages.php`, `lang/de/messages.php`
- `lang/en/validation.php`, `lang/tr/validation.php`, `lang/de/validation.php`

### Çeviri Çağırma
Çeviriler `App\I18n\Translator` veya `config()` mekanizması üzerinden nokta notasyonu ile çağrılır:
```php
$translator->trans('messages.welcome', ['app_name' => 'Forum']);
$translator->trans('validation.required', ['field' => 'email']);
```

### Yeni Metin Ekleme Adımları
1. Gösterilecek metnin anahtar adını belirle (ör. `messages.thread_deleted`).
2. `lang/en/messages.php`, `lang/tr/messages.php` ve `lang/de/messages.php` dosyalarına karşılık gelen çevirileri ekle.
3. Koda sadece metin anahtarını (`messages.thread_deleted`) yaz; tırnak içinde ham metin gömme.

---

## ⚡ Sık Kullanılan Komutlar

```bash
# Test Paketini Çalıştırma
make test
php tests/runner.php

# Migrasyonları Çalıştırma
make migrate

# Veritabanını Örnek Veri ile Besleme
make seed

# Geliştirme Sunucusunu Başlatma
make dev

# Sözdizimi ve Statik Kontrol
make check
```

---

## 📐 Kod Stili ve Doğru / Yanlış Karşılaştırması

### 1. Yorum Satırı Standartı

❌ **YANLIŞ (Yorum satırı içeriyor)**:
```php
// User ID değerini kontrol et
if ($userId <= 0) {
    /* Hata fırlat */
    throw new InvalidArgumentException('Invalid user ID');
}
```

✅ **DOĞRU (Yorum satırı yok, kendini açıklayan kod)**:
```php
if ($this->isInvalidUserId($userId)) {
    throw new InvalidArgumentException($this->translator->trans('messages.error.invalid_user_id'));
}
```

### 2. Hardcoded Metin Standartı

❌ **YANLIŞ (Ham metin kod içine gömülmüş)**:
```php
return $this->jsonError('Kullanıcı bulunamadı', 404);
```

✅ **DOĞRU (i18n anahtarı üzerinden çağrılmış)**:
```php
return $this->jsonError($this->translator->trans('messages.error.user_not_found'), 404);
```

### 3. Clean Architecture Bağımlılık Standartı

❌ **YANLIŞ (Domain katmanı doğrudan veritabanı sürücüsüne veya HTTP isteğine erişiyor)**:
```php
class Thread
{
    public function saveToDb(PDO $pdo): void
    {
        $pdo->exec("INSERT INTO threads...");
    }
}
```

✅ **DOĞRU (Domain nesnesi veritabanından bağımsız, persistence repository tarafından yönetiliyor)**:
```php
class Thread
{
    public ?int $id = null;
    public string $title = '';
}
```
