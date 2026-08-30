# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Kurumsal Çoklu Tema Mimarisi, Global Error Handler, Fatal Interceptor ve SQLite Kilit Dayanıklılığı** sunar.

---

## ✅ Tamamlanan Özellikler ve Modüller
- **Forum Yönetim Paneli (Admin Panel) & Özel CSS Framework (ui-framework.css)**:
  - **Özel Bağımsız UI Framework (`ui-framework.css`)**: Koyu/Açık mod destekli CSS token sistemi (`:root`, `[data-theme="dark"]`, `[data-theme="light"]`). Primary renk **Düz Kırmızı (`#E0233F`)** ve sıfır gradyan ilkesiyle uygulandı. Utility & Component (`btn`, `card`, `input`, `switch`, `badge`, `alert`, `tabs`, `accordion`, `table`, `modal`) sınıfları sağlandı. `/admin/ui-showcase` gösterim sayfası oluşturuldu.
  - **Sabit Veri Tablosu İskeleti (`DataTableComponent`)**: Tüm yönetim sayfalarında tablo kod tekrarını önleyen, dinamik başlık, biçimlendirme, aksiyon ve sayfalama destekli bileşen.
  - **Fonksiyon Tabanlı Süper Admin Kuralı (`SuperAdminGuard::isSuperAdmin`)**: Kod genelinde `isSuperAdmin($userId)` fonksiyonu üzerinden çalışan yetki ve ban kontrol koruması.
  - **Yerelleştirilmiş URL Rotaları & i18n Matrisi**: `lang/en/admin.php`, `lang/tr/admin.php`, `lang/de/admin.php` sözlükleri üzerinden `/admin/members`, `/admin/uyeler`, `/admin/mitglieder` gibi dil bazlı dinamik rota eşleşmesi.
  - **11 Yönetim Modülü**: Eklentiler, Temalar, Diller (Çeviri Editörü), Kategoriler, Konular (Moderasyon), Üyeler, Roller & İzinler (Akordeon UI + Arama + Tümünü Seç/Kaldır), İletişim Bilgileri, Sosyal Medya (Dinamik Liste), Özel Mesaj Denetimi ve Şema Tabanlı Sistem Ayarları (`SettingsSchemaManager`).
  - **Canlı Tema & Palet Widget'ı**: Header üzerinden renk paleti canlı önizleme, Dark/Light geçişi, "Veritabanına Kaydet" vs "Oturumda Kullan" seçenekleri.
- **Kapsamlı Proje Taraması, Performans ve Mimari İyileştirmeler**:
  - **Thread::$content Warning & Chunking Fix**: `AdminSearchController` üzerindeki tanımsız `$t->content` runtime uyarısı düzeltildi. `EntityManager`'a bellek dostu `chunk()` metodu eklenerek OOM riski engellendi.
  - **E-Posta Sürücü Mimari İzolasyonu (Sendmail Shell Error Fix)**: `MailChannel` katmanı `MailerInterface` ve `LogMailer` sürücüsüyle soyutlandı; MTA bulunmayan ortamlarda fırlatılan `sh: /usr/sbin/sendmail: not found` kabuk uyarısı tamamen giderildi.
  - **%100 Çoklu Dil (i18n) Uyumu & Sıfır Hardcoded Metin**: `ThreadApiController`, `ThreadController`, `AuthController` ve CLI sınıflarındaki ham metinler çeviri anahtarlarına bağlandı.
- **Etki Alanı (Domain) ve Katmanlı Mimarı**: `RepositoryInterface`, entity sınıfları (`Thread`, `Post`, `User`, `Category`, `Tag`, `Badge`, `Vote`, `Bookmark`, `ThreadSubscription`, `ConversationMessage` vb.) ve Value Object'ler (`Email`, `Slug`).
- **Global Error Handler & Domain Exception Architecture**: `GlobalErrorHandler`, özel exception hiyerarşisi, RFC 7807 problem detayları ve SQLite `SQLITE_BUSY` yeniden deneme mekanizması (`ConnectionRetryHandler`).
- **Test ve Otomasyon Araçları**: 247 adet başarılı birim ve entegrasyon testi (%100 başarı oranı), `Makefile` otomasyon komutları.

---

## 🚧 Şu An Üzerinde Çalışılan İş
- Forum yönetim paneli, özel UI CSS kütüphanesi, DataTable bileşeni, SüperAdmin Guard ve 11 adet modül geliştirmesi tamamlandı.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Düz (Solid) Kırmızı & Sıfır Gradyan** | Primary renk (`#E0233F`) tasarım standartları uyarınca her yerde tek tonlu solid kırmızı olarak uygulandı. |
| **Bağımsız UI CSS Framework (`ui-framework.css`)** | Admin panelinin dış kütüphanelere bağımlı olmadan tekrar kullanılabilir, hafif ve performanslı kendi UI sistemini çalıştırması. |
| **Reusable DataTable İskeleti (`DataTableComponent`)** | Tablo HTML kopyala-yapıştır tekrarını tamamen ortadan kaldırmak ve tüm liste sayfalarında standart görünüm sağlamak. |
| **Fonksiyonel SuperAdmin Kontrolü (`SuperAdminGuard`)** | `$user->id === 1` tarzı dağınık karşılaştırmaları engellemek; tüm yetki, ban ve panel kontrollerini `SuperAdminGuard::isSuperAdmin()` fonksiyonuna bağlamak. |
| **Yerelleştirilmiş URL Yapısı (Localized Routes)** | `/admin/members`, `/admin/uyeler`, `/admin/mitglieder` gibi çok dilli URL yönlendirmesini i18n anahtarları üzerinden desteklemek. |

---

## 📅 Son Güncelleme
- **Tarih**: 2026-08-30
- **Not**: Proje baştan sona taranarak `manyakplan.txt` mimari şartnamesi, `agents.md` ve `skills.md` kural setleri doğrultusunda denetlenmiştir. PHPStan Seviye 8 statik analizi 119 hatadan 0 hataya indirilmiş, dinamik property ve dönüş türü deprecation'ları giderilmiş, `Category`, `Badge`, `Role`, `Tag`, `ThreadPrefix`, `Token` CQRS işleyicileri ve eklenti servisleri katı tip güvenliğine kavuşturulmuştur. Tüm test süiti (**797 test, 6.591 assertion**) sıfır hata ve sıfır deprecation ile başarıyla tamamlanmıştır.


