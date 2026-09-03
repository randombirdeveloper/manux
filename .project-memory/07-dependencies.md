> Son güncelleme: 2026-09-01

# Bağımlılıklar

## PHP üretim bağımlılıkları (`composer.json`)

| Paket | Sürüm | Kullanım |
|---|---|---|
| PHP | `>=8.3` (platform `8.3.0`) | Çalışma zamanı |
| `psr/cache`, `psr/simple-cache` | `^3.0` | Cache sözleşmeleri |
| `psr/container` | `^2.0` | DI container sözleşmesi |
| `psr/event-dispatcher` | `^1.0` | Event sözleşmesi |
| `psr/http-*` | `^1.0` / `^1.1` / `^2.0` | HTTP client/factory/message/server middleware-handler sözleşmeleri |
| `psr/log` | `^3.0` | Logger sözleşmesi |
| `symfony/mailer` | `^7.3` | E-posta gönderimi |

## Geliştirme/asset bağımlılıkları

| Paket | Sürüm | Kullanım |
|---|---|---|
| `phpunit/phpunit` | `^10.5` | Test |
| `phpstan/phpstan` | `^2.2` | Statik analiz (`phpstan.neon`) |
| `friendsofphp/php-cs-fixer` | `^3.40` | Kod biçimleme |
| `tailwindcss` | `^3.4.17` | CSS derleme |
| `cross-env` | `^10.1.0` | NPM script ortam değişkeni uyumluluğu |

## Çalışma servisi bağımlılıkları

Docker tanımı MariaDB 11, Redis 7 Alpine, Meilisearch v1.6, Nginx Alpine, MinIO, Mercure, Mailpit ve PHP uygulama/worker konteynerlerini kullanır. Bunlar Composer paketleri değildir; endpoint/anahtarların `.env` ile verilmesi gerekir.

## Risk notları

- Bağımlılık sürümleri caret aralığıyla tanımlı; yeniden kurulumda minor güncellemeler gelebilir. Kesin çözüm `composer.lock` ve (varsa) lock dosyasıyla sağlanır; lock içerikleri analiz edilmedi.
- `phpmyadmin/phpmyadmin:latest`, `minio/minio:latest` ve `dunglas/mercure` sabit sürüme pinlenmemiş Docker imajlarıdır; tekrarlanabilir dağıtım için sürüm sabitlemesi değerlendirilmeli.
- README'deki test sayısı güncel kaynak test envanteriyle uyuşmuyor.
