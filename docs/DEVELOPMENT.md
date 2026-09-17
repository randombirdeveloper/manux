# Yerel Geliştirme Rehberi (Development Guide)

Bu rehber, projenin yerel ortamda kurulumu, servislerin ayağa kaldırılması ve testlerin çalıştırılması adımlarını açıklar.

---

## 1. Sistem Gereksinimleri

- PHP 8.3 veya üzeri (PDO SQLite, PDO MySQL, cURL, MBString, Intl, OpenSSL uzantıları aktif)
- Composer 2.x
- Docker & Docker Compose (MariaDB, Redis, Meilisearch, Mercure, Mailpit için)
- Node.js 18+ (Frontend derleme ve E2E testleri için)

---

## 2. Kurulum ve Başlangıç

### Ortam Değişkenleri
```bash
cp .env.example .env
```

### Bağımlılıkların Kurulumu
```bash
composer install
npm install
```

### Docker Servislerinin Başlatılması
```bash
docker compose up -d
```

### Veritabanı Migrasyonları ve Seed
```bash
php bin/console db:migrate
php bin/console db:seed
```

### Geliştirme Sunucusu
```bash
php -S 0.0.0.0:8080 -t public
```

---

## 3. Test ve Kalite Kontrol Komutları

### PHPUnit Test Süiti
```bash
php tests/runner.php
# veya
vendor/bin/phpunit
```

### Mimari Doğrulama Testleri
```bash
vendor/bin/phpunit tests/Architecture
```

### PHPStan Seviye 8 Statik Analiz
```bash
composer phpstan
# veya
vendor/bin/phpstan analyse --memory-limit=1G
```

### Frontend Birim Testleri (Vitest)
```bash
npm run test
```

### E2E Testleri (Playwright)
```bash
npx playwright test
```

---

## 4. Servis Portları

| Servis | Port | Açıklama |
|---|---|---|
| Web (Forum) | `8080` | Nginx / PHP Web Arayüzü |
| MariaDB | `3306` | Veritabanı |
| phpMyAdmin | `8081` | Veritabanı Yönetimi |
| Redis | `6379` | Dağıtık Kilit & Önbellek |
| Meilisearch | `7700` | Tam Metin Arama |
| Mercure | `3000` | Gerçek Zamanlı SSE |
| Mailpit | `8025` | E-posta Arayüzü & SMTP (1025) |
| MinIO | `9000` / `9001` | S3 Depolama & Konsol |
