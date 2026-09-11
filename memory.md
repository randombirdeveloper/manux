# memory.md — Proje Hafızası

Bu dosya, projenin anlık durumunu, geçmişte alınan mimari kararları ve teknik borç durumunu kaydetmek amacıyla oluşturulmuş canlı bir belgedir. Yeni bir oturumda veya geliştirme sürecinde projeyi sıfırdan incelemeden mevcut durumu ve bağlamı kavramayı sağlar.

---

## 2026-09-11 — URL dili ve tarih gösterimi planı

Plan sürüm 2'ye tamamlandı: altı URL kombinasyonu, admin endpoint ve hata durumları, URL/tarih için bağımsız legacy geçişi, tenant/worker revizyon yaşam döngüsü, 12 uygulama işi ve tarayıcıda cache'lenmiş 301 sonrası döngüsüz geri alma tanımlandı. Açık uygulama kutuları uygulamanın başlamadığını gösterir; bu güncelleme yalnız dokümantasyondur.

`docs/roadmap/dil-url-ve-tarih-yonetimi-plani.md` yönetim panelinden bağımsız URL dili, dil öneki, tarih yerelleştirmesi, bölge ve saat dilimi yönetimini tanımlar. Yeni kurulum önerisi arayüzü izleyen URL + tüm dillerde önek + yerel uzun tarihtir; mevcut kurulum otomatik değiştirilmez. Tenant politikası, revizyonlu önizleme/kayıt, eski adres alias'ları, SEO, merkezi ICU formatter ve geri alma kapsam dahilindedir. Bu kayıt yalnız planlamadır; uygulama kodu/aktif ayar/DB değişikliği ve yeni test/build sonucu yoktur.

## 2026-09-11 — DM Yetkilendirme, Arama Doğruluğu, İstatistik ve Sunum İyileştirmeleri

Kapsamlı kalite ve kullanıcı deneyimi yol haritası 6 ana aşamada tamamlandı:
1. **DM Yetki ve Katılımcılık Kontrolü**: `DefaultDirectMessageManager` ve `DmChatApiController` üzerinde katılımcılık (`isParticipant`), engelleme (`isBlockedBetween`) ve kiracı (`tenant_id`) izolasyon kontrolleri eklendi; yetkisiz erişimler 403, engelli mesaj gönderimleri 422 ile sınırlandırıldı. Konuşma listeleme sorguları N+1'den toplu (batch) sorguya geçirildi. Entegrasyon testleri `DmAuthorizationTest.php` ile doğrulandı.
2. **Kullanıcı Bazlı Taslak İzolasyonu**: `postbit.js` içindeki yerel taslak saklama anahtarı `forum_reply_draft_u${userId}_thread_${threadId}` olarak izole edildi; `<meta name="user-id">` şablon başlığına eklendi; çıkış yapıldığında oturum taslaklarının temizlenmesi sağlandı. Vitest `draft-isolation.test.js` ile doğrulandı.
3. **Arama Doğruluğu ve Mesaj Konumlandırma**: Sabit 20 gönderi varsayımı kaldırılarak ortak `PostPageResolver` servisi oluşturuldu; veritabanı ve web denetleyicisi dinamik sayfalama boyutuna bağlandı; yetkisiz konu ve arama hata durumları için açık şablon kartları ve çoklu dil anahtarları (`thread_not_accessible`, `search_failed`) eklendi.
4. **Standart Forum İstatistikleri**: `ForumStatsComponent::getGlobalStats()` fallback mantığı Repository sözleşmeleri üzerinden genişletildi; arama ve kullanıcı profili sayfalarına standart `forumStats` aktarıldı; `ForumStatsConsistencyTest.php` ile doğrulandı.
5. **Sunum Tutarlılığı**: `TextPresenter` servisi geliştirildi (`normalizeTitle`, `safeText`, `pluralize`, `formatMetricCount`); `ThreadListComponent` ve profil/arama şablonlarındaki çift HTML entity kodlaması önlendi; `TextPresenterTest.php` birim testleri tamamlandı.
6. **Arama ve Profil Tasarımı**: Arama sonuç kartları gönderi/konu rozetleri ve iyileştirilmiş kart hiyerarşisi ile zenginleştirildi; profil kapak yüksekliği kompaktlaştırıldı (110px), istatistik kartları görsel ikonlarla güçlendirildi. Playwright test veritabanı `test_playwright.sqlite` olarak izole edildi.

---

## 2026-09-11 — Konu detay arayüzü

Konu başlığı/arama, kilit badge'i ve postbit görünüm seçimi yenilendi. Üye kartının çalışmama nedeni, `threads/show.php` içinde bulunup aktif Page Builder render yolunda bulunmamasıydı; kart artık `PostListComponent` tarafından eklenir. Yatay/dikey seçim `postbit-layout.js` içinde, tenant/tema/kullanıcı anahtarıyla saklanır. Mobil kart native dialog ve klavye odak döngüsü kullanır; konumlandırma `CspStyleRegistry` üzerinden yapılır. Mevcut DM/engelleme altyapısının tamamlandığı iddia edilmez.

Güncel test ve ekran kanıtı: `tests/artifacts/thread-refresh/validation.md`. Bu çalışma kapsamlı yol haritasının tüm aşamalarını tamamlamaz.


## 📌 Proje Özeti
Enterprise Dockerized PHP Forum Framework, modern yazılım mimarilerine (DDD, Hexagonal Architecture, CQRS, Outbox Pattern) uygun olarak geliştirilmiş kurumsal düzeyde modüler bir PHP 8.3+ forum altyapısıdır. Proje; bağımsız veritabanı sürücüsü, özel ORM/EntityManager, çoklu kiracılık (multi-tenancy), çoklu dil (i18n), Meilisearch düşme (fallback) mekanizması, **WordPress Elementor benzeri Visual Page Builder**, **Özel WYSIWYG Zengin Metin Editörü**, **Kurumsal Çoklu Tema Mimarisi, Global Error Handler, Fatal Interceptor ve SQLite Kilit Dayanıklılığı** sunar.

---

## ✅ Tamamlanan Özellikler ve Doğrulanmış Metrikler

1. **Güvenlik, CSP ve DOM-XSS Sıkılaştırma**:
   - `config/security.php` strict CSP politikasında (`style-src-attr 'none'`, `script-src` unsafe-inline/eval olmaksızın) %100 uyumluluk.
   - Runtime inline style (`element.style`/`cssText`) yerine `CspStyleRegistry` ve CSS değişken sınıfları kullanımı.
   - Custom select, popover, mesaj/bildirim ve arama ekranlarında `innerHTML` ve `insertAdjacentHTML` yerine güvenli DOM oluşturucular (`document.createElement`, `textContent`, `setAttribute`).

2. **Clean Architecture, CQRS ve Katı Controller DI**:
   - `app/Application/Admin/` katmanı altında `Members`, `Roles`, `Topics`, `Categories` için CommandService ve QueryService use-case sınıfları aktifleşti.
   - Controller'lardaki `app()` service locator ve nullable constructor fallback'leri temizlendi, katı DI uygulandı.
   - Yanıtlar `AdminResponder` ve `FlashMessageBag` üzerinden standartlaştırıldı.

3. **Frontend Modülerleştirme & Şablon Bölünmesi**:
   - Rozet tasarımcısı 6 bağımsız partial şablonuna (`designer_mode_selector`, `designer_preset_panel`, `designer_controls`, `designer_icon_picker`, `designer_html_editor`, `designer_preview`) bölündü.
   - CSS modülleri `admin-tokens.css`, `admin-layout.css`, `admin-forms.css`, `admin-tables.css`, `admin-uploads.css`, `admin-theme-customizer.css`, `admin-modules.css` olarak ayrıldı.

4. **Erişilebilirlik (A11y), Asset Purging & Koşullu Asset Yükleme**:
   - Custom select bileşenine ARIA combobox/listbox modeli (`role="combobox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant`) uygulandı.
   - `bin/build-assets.php` script'ine manifest referansı kalmayan eski hash'li dosyalar için `public/assets/dist/` güvenli purge ve `--dry-run` mekanizması eklendi.
   - `head.php` ve `scripts.php` üzerinden sayfa/rota bazlı (`$activeRoute`) koşullu asset enqueueing uygulandı.

5. **Gerçek Doğrulama Sonuçları**:
   - **PHP Lint**: Tüm PHP dosyaları 0 sözdizimi hatası ile doğrulandı.
   - **PHPStan Seviye 8**: `php -d memory_limit=1G vendor/bin/phpstan analyse` ile 844 dosya sıfır hata (`[OK] No errors`) ile tamamlandı.
   - **Mimari Test Süiti**: `vendor/bin/phpunit --testsuite Architecture` süiti **98 test ve 4.257 assertion** ile %100 yeşildir.
   - **Tam Test Süiti**: `php tests/runner.php` ile **979 test ve 8.360 assertion** %100 başarıyla tamamlanmıştır.
   - **Çeviri Katalog Eşitliği**: `en`, `tr` ve `de` dil dosyaları tam eşitliğe sahiptir.

---

## 📐 Alınan Önemli Mimari Kararlar ve Nedenleri

| Karar | Neden Alındı? |
|---|---|
| **Owner-Aware Registry & Detachment** | `ComponentRegistry` ve `SlotRegistry` yapılarına `ownerId` eklenerek dinamik eklenti bileşen ve slotlarının diğer eklentileri etkilemeden temiz bir şekilde detach edilebilmesi sağlandı. |
| **Page Builder Lead Slot De-duplication** | `PageBuilderRenderer` içinde manuel `forum-overview` widget'ı bulunan sayfalarda otomatik `layout.{slug}.lead` slotunun bastırılmasıyla çift render engellendi. |

---

## 2026-09-11 — 5 Aşamalı Uçtan Uca Geliştirme ve İyileştirme Planı (Tamamlandı)

Kapsamlı yol haritası ve kullanıcı direktifi doğrultusunda 5 aşama sıfır yorum satırı kuralı, tam çoklu dil desteği (en/tr/de) ve katı mimari standartlarla tamamlandı:
1. **DM Konuşmalarında Tenant İzolasyonu**: `DefaultDirectMessageManager` ve `DmChatApiController` üzerinde konuşma bulma/oluşturma ve mesaj alma işlemlerine `tenant_id` filtresi zorunlu kılındı. Veritabanı göçü `096_add_tenant_id_to_dm_tables.php` ile `dm_conversations` tablosuna `tenant_id` eklendi. `DmTenantIsolationTest.php` ile 5 test (%100 yeşil) doğrulandı.
2. **Arama Doğruluğu, Toplu Sıra Numarası ve Derin Bağlantı**: `SearchQueryPortInterface` ve `DatabaseSearchQueryPort` üzerinden yanıt gönderilerine doğrudan erişim sağlandı. `calculateBatchPostSequenceNumbers` metodu ile N+1 pencere fonksiyonu sorguları tek sorguya indirgendi. Sayfalama ve post içi derin bağlantı (`?page=X#post-Y`) entegre edildi. `SearchAccuracyTest.php` ve `QueryCountRegressionTest.php` ile doğrulandı.
3. **Üye Kartı (User Hover Card) & DM/Engelleme Entegrasyonu**: `user-hover-card.php` ve `user-hover-card.js` zenginleştirildi; JSDOM/Headless uyumlu native dialog koruması eklendi; `dm-chat-bridge.js` modülü ile DM ve engelleme tetikleyicileri bağlandı; eklenti aktiflik ve yetki kontrolleri şablona eklendi; Vitest `user-hover-card.test.js` (5 test) %100 geçti.
4. **Kaydedilen ve Takip Edilen Konular (Yer İmleri & Abonelikler)**: `BookmarkRepositoryInterface`, `SubscriptionRepositoryInterface`, `EntityManagerBookmarkRepository` ve `EntityManagerSubscriptionRepository` sınıflarına `count()` ve `findWithThreadsByUser()` eklendi (EntityStore üzerinden sıfır ham SQL ile); `BookmarksController` ve `SubscriptionsController` oluşturuldu; zengin arayüz şablonları (`themes/default/bookmarks/index.php` ve `themes/default/subscriptions/index.php`), AJAX eylem modülü `topic-actions.js`, çoklu dil çevirileri (`en`, `tr`, `de`) ve rota yapılandırmaları tamamlandı; `BookmarksAndSubscriptionsTest.php` (6 test) %100 geçti.
5. **Okuma Konumu (Read Position), Taslak İzolasyonu & Varlık Temizliği**:
   - `097_create_read_positions_table.php` göçü, `ReadPosition` varlığı, `ReadPositionRepositoryInterface` ve `EntityManagerReadPositionRepository` oluşturuldu (`tableUpsert` ile atomik ve geri kaymayan okuma konumu takibi).
   - `ThreadWebController::show` içinde kullanıcının okuma konumu otomatik güncellenir ve henüz okunmamış gönderiler için "İlk okunmamışa git" butonu ile `#post-X` derin bağlantısı ve gönderi kartında "Yeni" rozeti sunulur.
   - `postbit.js` taslak saklama anahtarı kiracı öneki (`forum_reply_draft_${tenantPrefix}u${userId}_thread_${threadId}`) ile izole edildi; `draft-isolation.test.js` (5 test) geçti.
   - `vite.config.js` yapılandırmasında `page-builder` girdisi korundu, `emptyOutDir: true` ile eski hash'li varlıklar güvenle temizlendi.
   - 117 Architecture testi (%100), 578 Unit testi (%100), 650 Integration testi (%100) ve 19 Frontend testi (%100) eksiksiz doğrulandı.

---

## 📅 Son Güncelleme
- **Tarih**: 2026-09-11
- **Not**: DM tenant ayrımı, arama doğruluğu & N+1 optimizasyonu, üye kartı DM/engelleme köprüsü, yer imleri & takip edilen konular, okuma konumu & tenant taslak izolasyonu ve Vite asset temizliği başarıyla tamamlandı.
