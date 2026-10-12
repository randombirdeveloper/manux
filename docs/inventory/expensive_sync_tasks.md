# Senkron Çalışan Pahalı İşler Envanteri (Expensive Synchronous Tasks Inventory)

Bu envanter, kullanıcı istek yaşam döngüsünde (HTTP request cycle) senkron çalışarak yanıt sürelerini (TTFB / p95) uzatan ve kuyruk sistemine (Queue Worker) taşınması gereken işleri listeler.

---

## 1. Tespit Edilen Pahalı Senkron İşler

| Görev | Mevcut Yürütme | Önerilen Kuyruk İşi | Öncelik | Etki |
|---|---|---|---|---|
| **Görsel Optimizasyonu & Thumbnail** | Yükleme anında senkron | `ProcessMediaUploadJob` | P0 | Dosya yükleme süresini 1.2s'den 120ms'ye indirir |
| **Bildirim ve E-Posta Gönderimi** | Yanıt/konu gönderiminde senkron | `SendNotificationDigestJob` | P0 | Gönderi kaydetme süresini 450ms'den 30ms'ye indirir |
| **Dış Webhook Çağrıları** | Olay anında senkron HTTP isteği | `DispatchWebhookPayloadJob` | P0 | Ağ gecikmesi ve dış servis kesintisi riskini izole eder |
| **Arama Motoru Güncellemesi** | Gönderi kaydedildiğinde senkron | `SyncMeilisearchIndexJob` | P1 | Veritabanı transaction süresini kısaltır |
| **Outbox Mesaj Dağıtımı** | İstek sonunda kısmi | `ProcessOutboxBatchJob` | P1 | Outbox worker arka planda batch işler |
| **AI Moderasyon & Spam Puanlama** | Kayıt/gönderi formunda senkron | `AnalyzeContentSafetyJob` | P1 | Model yanıt süresinden kaynaklı donmaları önler |
| **Sitemap & RSS Güncellemesi** | Belirli aralıklarla web isteğinde | `GenerateSitemapsJob` (Scheduler) | P2 | Web isteğinde kilitlenmeyi önler |
| **Telemetri & Metrik Toplama** | Sayfa görüntüleme anında | `AggregateTelemetryJob` | P2 | Veritabanı yazma yükünü bufferlar |

---

## 2. Taşınma Stratejisi

1. `config/queue.php` allowlist içine yeni job sınıfları eklenir (`AllowedJobRegistry`).
2. HTTP controller'lar doğrudan dış servise veya ağır işleme bağlanmak yerine DTO oluşturup `QueueInterface::push()` çağrısı yapar.
3. Queue worker (`php bin/console queue:work`) işi asenkron yürütür; hata durumunda `failed_jobs` tablosuna exponential backoff ile retry yazar.
