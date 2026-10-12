# Üretim Dağıtımı ve Geri Yükleme Rehberi (Production Deployment & Restore Runbook)

Bu doküman, kurumsal üretim profilinin dağıtımını, hizmet sürekliliğini, yedekleme politikalarını ve felaket kurtarma (DR) standartlarını tanımlar.

---

## 1. Standart Üretim Mimarisi

```text
Nginx (TLS Termination / Reverse Proxy)
  → PHP-FPM App (PHP 8.3+, OPcache, Strict Types)
  → MariaDB 11.4+ (Transactional Storage / InnoDB)
  → Redis 7.4+ (Sessions, Cache, Queues, Distributed Locks)
  → Queue Worker (Asynchronous Job Processing, Graceful SIGTERM)
  → Scheduler (Cron / Scheduled Tasks)
  → S3 / MinIO (Object Storage, Media & Static Files)
  → Meilisearch 1.6+ (Full-text Search with Typo Tolerance)
  → Prometheus / Structured Logs (Metrics & Alerting)
```

---

## 2. Dağıtım İlkeleri ve Sağlık Kontrolleri

1. **Sıfır Kesintili Dağıtım (Zero-Downtime Deployment)**:
   - Yeni container'lar başlatılmadan önce sağlık kontrolleri doğrulanır:
     - Liveness: `/health/liveness` (HTTP 200)
     - Readiness: `/health/readiness` (Veritabanı, Redis, Disk yazma hazır)
   - Bağımlılıklar hazır olmadan trafik yeni container'a yönlendirilmez.
2. **Kademeli Dağıtım Stratejisi**:
   - `Staging → %5 İç Kullanıcılar → %25 → %50 → %100 Genel Dağıtım`.
3. **Graceful Worker Kapatma**:
   - Dağıtım sırasında kuyruk worker'larına `SIGTERM` gönderilir.
   - Worker mevcut işi tamamlayana kadar bekler (`pcntl_signal` desteği).
   - İş kaybı yaşanmadan yeni container'daki worker devreye alınır.

---

## 3. Yedekleme Politikası ve Hedefleri

| Metrik | Hedef | Açıklama |
|---|---|---|
| **RPO (Kurtarma Noktası Hedefi)** | ≤ 15 dakika | Maksimum veri kaybı toleransı |
| **RTO (Kurtarma Süresi Hedefi)** | ≤ 60 dakika | Hizmetin ayağa kaldırılma süresi |
| **Veritabanı Yedekleri** | Günlük tam, 15 dk aralıkla binlog | Şifreli uzak depolama |
| **Medya Yedekleri** | S3 bucket versioning | Silinmeye karşı nesne kilidi |
| **Migrasyon Öncesi Snapshot** | Otomatik anlık yedek | Şema değişikliğinden hemen önce |

---

## 4. Otomatik Restore ve Parity Doğrulama

Her ay düzenli olarak otomatik geri yükleme tatbikatı çalıştırılır:

```bash
# 1. Yedeği al ve doğrula
php bin/console backup

# 2. İkinci izole test veritabanına geri yükle ve satır sayılarını doğrula
php bin/console backup:verify --target=test_restore_sandbox
```

Doğrulama başarısız olursa operasyon ekibine anında yüksek öncelikli P0 alarmı gönderilir.

---

## 5. Acil Geri Alma (Rollback) Tetikleyicileri

Aşağıdaki durumlarda dağıtım derhal durdurulur ve önceki sürüme dönülür:
- HTTP 5xx hata oranının %1 üzerine çıkması.
- p95 yanıt süresinin temel değerden %20 daha kötü olması.
- JavaScript konsol hata oranının eşik değeri aşması.
- Kuyruk bekleme süresinin 5 dakikayı aşması.
- DataSaver yanlış engelleme oranının %2'nin üzerine çıkması.
