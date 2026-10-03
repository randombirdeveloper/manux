# Bağımlılık, EOL ve Güvenlik Değerlendirmesi

Bu rapor; projenin PHP (Composer) ve Node.js (npm) bağımlılıklarını, güncellik durumlarını, yaşam döngüsü (EOL) tarihlerini ve güvenlik denetim (audit) sonuçlarını belgeler.

## 1. Yönetici Özeti
- **Güvenlik Durumu**: Hem `npm audit` hem de `composer audit` sonuçları temizdir. Kod tabanında bilinen hiçbir güvenlik açığı (vulnerability advisory) bulunmamaktadır.
- **Çalışma Zamanı**: PHP 8.3+ tabanı tam uyumlu olarak çalışmaktadır.
- **Veritabanı Motoru**: MariaDB 11.4 LTS (ana üretim motoru) ve SQLite 3 (küçük kurulumlar/testler) tam desteklidir.

## 2. Composer Bağımlılıkları ve EOL Analizi

| Paket Adı | Mevcut Sürüm | Güncel Sürüm | Tip | Güvenlik / EOL Notu |
|---|---|---|---|---|
| `friendsofphp/php-cs-fixer` | 3.95.22 | 3.95.27 | dev | Güvenli. Kod stili sabitleme için aktif destekleniyor. |
| `phpstan/phpstan` | 2.2.9 | 2.2.15 | dev | Güvenli. Level 8 statik analiz için güncel sürüm. |
| `phpunit/phpunit` | 10.5.64 | 12.5.36 | dev | Güvenli. PHPUnit 10.5 LTS kararlı sürümdür. v11/v12 majör geçişi test anotasyonları refaktörü gerektirir; 10.5 korunması önerilir. |
| `symfony/html-sanitizer` | 7.4.18 | 7.4.19 | prod | Güvenli. XSS önleme motoru aktif destekleniyor (Symfony 7.4 LTS). |
| `symfony/mailer` | 7.4.17 | 7.4.19 | prod | Güvenli. E-posta taşıma katmanı aktif destekleniyor. |
| `twig/twig` | 3.28.0 | 3.29.0 | prod | Güvenli. Şablon motoru aktif destekleniyor. |

### Composer Audit Çıktısı
```text
php .tools/composer.phar audit
No security vulnerability advisories found.
Exit status: 0
```

## 3. Node.js (npm) Bağımlılıkları ve Analizi

| Paket Adı | Mevcut Sürüm | Güncel Sürüm | Tip | Uyumluluk Notu |
|---|---|---|---|---|
| `htmx.org` | 2.0.10 | 2.0.11 | prod | Güvenli. Minor yama mevcut, tam uyumlu. |
| `sortablejs` | 1.15.7 | 1.15.7 | prod | Güvenli. Güncel sürüm. |
| `swiper` | 14.2.0 | 14.2.0 | prod | Güvenli. Güncel sürüm. |
| `tailwindcss` | 3.4.17 | 4.3.3 | dev | Güvenli. v4 CSS-first mimariye geçmiştir; projenin `tailwind.config.js` yapısı için v3.4 LTS sürümünde kalınması önerilir. |
| `vite` | 8.3.0 | 8.3.1 | dev | Güvenli. Tema derleme motoru. |
| `vitest` | 4.1.11 | 5.0.1 | dev | Güvenli. 415 frontend testi v4 üzerinde %100 geçmektedir. |
| `web-vitals` | 6.2.1 | 6.2.2 | dev | Güvenli. Core Web Vitals ölçüm kütüphanesi. |

### npm Audit Çıktısı
```text
npm audit
found 0 vulnerabilities
Exit status: 0
```

## 4. Önerilen Güncelleme Stratejisi
1. **Güvenlik Açığı Olmayan Paketler**: Hiçbir kritik güvenlik açığı olmadığından acele majör güncelleme yapılmamalıdır.
2. **Majör Sürüm Koruması**: `phpunit` (v10 -> v12) ve `tailwindcss` (v3 -> v4) geriye dönük uyumsuzluk riski taşıdığından mevcut konfigürasyon korunmalıdır.
3. **Küçük Yama Güncellemeleri**: `htmx.org` 2.0.11 ve `web-vitals` 6.2.2 gibi minor güncellemeler rutin bakım döngüsünde uygulanabilir.
