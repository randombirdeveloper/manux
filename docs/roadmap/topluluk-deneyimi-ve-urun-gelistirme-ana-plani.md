# Manux: Topluluk Deneyimi ve Ürün Geliştirme Ana Planı (G01 – G13)

Tarih: 2026-09-13. Sürüm: 1.0. Durum: Tamamlandı (Tüm paketler G01–G13 başarıyla uygulandı ve doğrulandı).

Bu belge; kaynak incelemesinde tespit edilen davranış ve izolasyon hatalarını gideren, mevcut forum yeteneklerini tamamlayan, arayüzü sadeleştiren ve 4 yeni yeteneği (Kişisel Akış, Koleksiyonlar, Kaydedilmiş Aramalar, Bilgi Bankası) mevcut PHP 8.3+, DDD/CQRS, Repository, Outbox, tema ve Page Builder altyapısı üzerinde hayata geçiren ana geliştirme ve izleme belgesidir.

---

## 1. Kesinleşen Ürün ve Mimari Kararları

- **Sekmeler:** Üyeler ana sayfada “Senin için / Topluluk” sekmeleri arasında geçiş yapabilir. Varsayılan açılış sekmesi “Topluluk”tur; üye açılış tercihini değiştirebilir.
- **Özellik Bayrakları:** Kişisel Akış, Koleksiyonlar/Notlar, Kaydedilmiş Aramalar ve Bilgi Bankası topluluk (tenant) bazında yönetici tarafından açılır; hem mevcut hem yeni kurulumlarda başlangıçta KAPALIDIR.
- **Bilgi Bankası İş Akışı:** Üye kabul edilmiş çözümden rehber önerir, yetkili editör inceler ve yayımlar. Her rehber tek içerik diline sahiptir.
- **Kaydedilmiş Arama Bildirimleri:** Yeni eşleşmeler bildirim merkezine gelir; e-posta özeti kullanıcı isteğine bağlıdır.
- **Gizlilik:** Koleksiyonlar, özel notlar ve kaydedilmiş aramalar tamamen kişiye özeldir.
- **Tasarım:** Mevcut koyu tema, kırmızı vurgu, açık/sistem tema seçenekleri ve tasarım token'ları (`tokens.css`) korunur; ikinci bir stil kütüphanesi eklenmez.
- **Yerelleştirme:** Tüm yeni arayüz metinleri, hata mesajları, yardım metinleri ve ARIA etiketleri TR / EN / DE olarak hazırlanır.

---

## 2. Tek Durum Tablosu (Status Inventory)

| Paket | Tanım | Kod Mevcut | Gerçek Akışa Bağlı | Test Edilmiş | Ölçülmüş | Yayıma Hazır |
|---|---|---|---|---|---|---|
| **G01** | Başlangıç kaydı ve tek durum tablosu | [x] | [x] | [x] | [x] | [x] |
| **G02** | Ortak topluluk bağlamı ve veri erişim doğruluğu | [x] | [x] | [x] | [x] | [x] |
| **G03** | Dil, URL ve tarih politikasının tamamlanması (L01-L12) | [x] | [x] | [x] | [x] | [x] |
| **G04** | Bildirim merkezi, kalıcı tercihler ve teslimat | [x] | [x] | [x] | [x] | [x] |
| **G05** | Gelişmiş arama ve sonuç deneyimi | [x] | [x] | [x] | [x] | [x] |
| **G06** | Konu şablonları, taslak ve gönderim güvenilirliği | [x] | [x] | [x] | [x] | [x] |
| **G07** | Moderasyon çalışma ekranı | [x] | [x] | [x] | [x] | [x] |
| **G08** | Ortak tasarım, ana sayfa ve mobil gezinme | [x] | [x] | [x] | [x] | [x] |
| **G09** | “Senin için” kişisel akışı | [x] | [x] | [x] | [x] | [x] |
| **G10** | Koleksiyonlar ve özel notlar | [x] | [x] | [x] | [x] | [x] |
| **G11** | Kaydedilmiş aramalar ve yeni eşleşmeler | [x] | [x] | [x] | [x] | [x] |
| **G12** | Editör onaylı bilgi bankası | [x] | [x] | [x] | [x] | [x] |
| **G13** | Bağımlılık, derleme ve performans güncellemesi | [x] | [x] | [x] | [x] | [x] |

---

## 3. Teslim Aşamaları

1. **Aşama 0 — Başlangıç:** G01 envanteri ve tek durum tablosu.
2. **Aşama 1 — Acil Doğruluk:** G02 (Tenant ve API izolasyonu) & G04 (Bildirim DOM ve API veri sızıntısı düzeltmesi).
3. **Aşama 2 — Ortak Temel:** G03 (L01-L12 URL ve tarih sözleşmesi), G04 (Kalıcı tercihler & digest teslimatı), G13 (Vite 8.3 & Vitest 4 güncellemesi).
4. **Aşama 3 — Mevcut Deneyim:** G05 (Gelişmiş arama ve filtreler), G06 (Konu şablonları & taslak güvenilirliği), G07 (Moderasyon çalışma ekranı & notlar), G08 (Mobil alt bar, overview sekmeleri & tipografi).
5. **Aşama 4 — Kişisel Özellikler:** G09 (Kişisel akış & açılış tercihi), G10 (Koleksiyonlar & özel notlar).
6. **Aşama 5 — Arama Takibi:** G11 (Kaydedilmiş aramalar & 15 dk eşleşme tarayıcısı).
7. **Aşama 6 — Bilgi Bankası:** G12 (Editör onaylı bilgi bankası & çözümden rehber önerisi).
8. **Aşama 7 — Teslim Kapanışı:** G13 (Performans bütçesi, N+1 sorgu denetimleri, tam test süiti ve raporlama).
