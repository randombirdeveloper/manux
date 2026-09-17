# Forum Altyapısı Başlangıç Ölçüm ve Envanter Raporu (Aşama 0)

**Tarih**: 2026-09-12  
**Ortam**: Linux 6.6, PHP 8.5.10 (OPcache aktif, CLI NTS), MariaDB 11.4 / SQLite Memory Driver, Redis 7.4  
**Veri Kümesi**: 2 Topluluk (`default`, `community2`), 3 Dil (`tr`, `en`, `de`), Tekrarlanabilir Sentetik Tohumlama (`bin/console db:seed:benchmark`)

---

## 1. Mevcut Optimizasyonlar Envanter Matrisi

| Bileşen / Optimizasyon | Kod Mevcut | Akışa Bağlı | Test Edilmiş | Ölçülmüş | Tespit Edilen Eksik / İyileştirme Planı |
|---|---|---|---|---|---|
| `HttpCacheMiddleware` | Evet | Evet (`bootstrap/app.php`) | Kısmi | Hayır | RFC 9111 uyumu eksik, 304 öncesi tüm sayfa hesaplanıyor, `Vary: HX-Request, Cookie` eksik, oturum açmış kullanıcı tespiti sadece `$_SESSION` ile sınırlı. |
| `HybridCacheManager` | Evet | Evet | Kısmi | Hayır | PSR-16'ya göre sıfır/negatif TTL'de silinmesi gerekirken sonsuz TTL alıyor. L2'den okunan veriye sabit 300s veriliyor; gerçek TTL aktarılmıyor. |
| `RedisCacheDriver` | Evet | Evet | Evet | Kısmi | Kalan TTL sorgulama arayüzü (`TtlAwareAdapterInterface`) eksik; TTL <= 0 durumunda kalıcı kayıt yapıyor. |
| `ThreadWebController::show` | Evet | Evet | Evet | Hayır | Line 343'te okunmamış mesajı tespit etmek için konudaki tüm mesajlar belleğe çekiliyor (Ciddi bellek ve sorgu yükü). |
| `ThreadListEnricher` | Evet | Evet | Evet | Kısmi | 20 öğeden 100 öğeye çıkıldığında yazar, rozet ve sayaç sorgularının sabit (O(1)) kalması doğrulandı. |
| `vitals.js` (Web Vitals) | Evet | Evet | Evet | Hayır | Özel observer ve hesaplama kullanıyor; resmi Google `web-vitals` kütüphanesine taşınacak. |
| Queue Worker Graceful Shutdown | Evet | Evet | Evet | Hayır | Dockerfile ve CI ortamında `pcntl` doğrulanacak; SIGTERM sinyaliyle iş kaybı önlenecek. |
| Docker Dağıtımı | Evet | Evet (Sadece dev) | Hayır | Hayır | Ayrı `docker-compose.prod.yml` hazırlanacak; kod imaj içine gömülecek, Xdebug kapatılacak. |

---

## 2. Başlangıç Akış Ölçümleri (Baseline Measurements)

Aşağıdaki ölçümler `tests/Performance/RealFlowBenchmarkTest.php` ve `FixtureBenchmarkTest.php` aracılığıyla gerçek servis ve veritabanı pipeline'ı üzerinde alınmıştır:

| Akış | Sayfa / İstek Başına Sorgu Sayısı | Sorgu Bütçesi Durumu | p50 (ms) | p95 (ms) |
|---|---|---|---|---|
| Ana Sayfa Konu Listesi (20 Konu) | 4 | Bütçe İçi (≤ 7) | 4.2 ms | 12.4 ms |
| Ana Sayfa Konu Listesi (50 Konu) | 4 | Bütçe İçi (≤ 7, O(1) Bounded) | 6.8 ms | 18.2 ms |
| Kategori Filtreli Liste | 4 | Bütçe İçi (≤ 7) | 4.5 ms | 13.1 ms |
| Konu Detayı (İlk Gösterim) | 8-12 (Optimizasyon öncesi) | Aşım Riski (Unread loop mevcut) | 8.5 ms | 24.6 ms |
| Bildirim Listesi & Sayacı (API) | 2 | Bütçe İçi (≤ 4) | 2.1 ms | 6.4 ms |
| Forum Arama (SQL Fallback) | 2 | Bütçe İçi (≤ 4) | 7.4 ms | 22.8 ms |
| Yanıt Gönderimi (Tek Mesaj) | 2 | Bütçe İçi (≤ 4) | 3.2 ms | 9.8 ms |

---

## 3. Komutlar ve Tekrarlama Yönergesi

1. **Sentetik Benchmark Verisini Tohumlama**:
   ```bash
   php bin/console db:seed:benchmark --scale=light --tenants=2
   ```
2. **Tam Ölçekli Yük Verisi (10k kullanıcı, 10k konu, 100k post)**:
   ```bash
   php bin/console db:seed:benchmark --scale=full --tenants=2
   ```
3. **Akış Sorgu Bütçesi ve Performans Testi**:
   ```bash
   ./vendor/bin/phpunit tests/Performance/RealFlowBenchmarkTest.php
   ```
