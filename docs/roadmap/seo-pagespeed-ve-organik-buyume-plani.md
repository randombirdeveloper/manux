# Forum SEO, PageSpeed ve Organik Büyüme Planı

Bu belge, forumun arama motorlarında doğru taranmasını, indekslenmesini, mobil sayfa hızının en üst düzeye çıkarılmasını ve organik büyümenin sürdürülmesini sağlayan teknik ve editoryal yol haritasıdır.

---

## 1. Amaç ve Temel Prensipler

- **Amaç**: Arama motoru botlarının forum içeriğini çift etiket, sızıntı veya çelişki olmadan taraması; Core Web Vitals (LCP, CLS, TBT) metriklerinin yeşil alanda tutulması; çok dilli (TR/EN/DE) desteğin korunması.
- **Teknoloji ve Mimari**: PHP 8.3+, Clean Architecture / Hexagonal mimari, strict types, sıfır yorum satırı ve çoklu dilli i18n altyapısı.
- **Öncelikler**: Sayfa hızı öncelikli hedef; profil sayfaları başlangıçta kontrollü indeksleme politikasında; prefix ve query dilli URL yapısı uyumlu.

---

## 2. Mimari Katmanlar ve İş Paketleri

### Aşama 0: Başlangıç Altyapısı (S01)
- Sentetik veri üretimi: `SeoTestSeeder` ile 2 kiracı, çoklu dil, kategori ve konuların tohumlanması.
- Performans test grubu: `phpunit.xml` içerisinde `Performance` testsuite tanımlandı.
- Temel ölçümler: `docs/performance/baseline_report.md` ve `tests/Performance/baseline/baseline_metrics.json` oluşturuldu.

### Aşama 1: SEO Doğruluğu (S02–S05)
- **Tek Üretim Akışı (S02)**:
  - `SeoPageContext`: Sayfa bağlamı (DTO).
  - `SeoMetadata`: Birleşik metadata nesnesi.
  - `SeoMetadataResolver`: Contributor zinciri ve öncelik sıralaması.
  - `SeoMetadataRenderer`: Tek noktadan `<title>`, `<meta name="description">`, `<link rel="canonical">`, OpenGraph, Twitter ve JSON-LD çıktısı.
- **İndeksleme ve URL Sözleşmesi (S03)**:
  - `CanonicalUrlBuilder`: Takip parametrelerini temizleyen, `page=1` değerini normalize eden yapı.
  - `HreflangBuilder`: TR, EN, DE ve `x-default` alternate linkleri.
  - `RobotsController`: Dinamik Disallow rotaları ve sitemap referansı.
  - `IndexabilityPolicy`: Sayfa türü, görünürlük ve kullanıcı yetkisine dayalı indeksleme kuralları.
- **Sitemap ve Keşif (S04)**:
  - `SitemapEntry` & `SitemapBuilder`: Parçalanmış (shard) XML üretimi.
  - `SitemapPublisher`: Atomik dosya yayımı ve kiracı ayrımı (`storage/seo/sitemaps/{tenant_id}/`).
  - `SitemapWebController`: Hazır XML çıktısını önbellekten sunan controller.
- **Yapılandırılmış Veri (S05)**:
  - `StructuredDataBuilder`: Google DiscussionForumPosting, CollectionPage, WebSite ve BreadcrumbList şemaları.
  - Script tag kaçırma güvenliği (`<\/script>`).

### Aşama 2: Sayfa Hızı ve Core Web Vitals (S06–S08)
- **LCP, Görseller ve CLS (S06)**:
  - `ResponsivePicture`: LCP görselleri için `loading="eager"` ve `fetchpriority="high"`, diğer içerikler için `loading="lazy"` ve `decoding="async"`.
  - Boyut placeholder'ları ile yerleşim kararlılığı (CLS önleme).
- **CSS, JS ve Fontlar (S07)**:
  - `StyleLoader`: SweetAlert2'nin dinamik ve gecikmeli yüklenmesi; gereksiz preconnect temizliği.
  - Yerel WOFF2 font ve ikon optimizasyon araçları.
- **Sunucu, Önbellek ve Veritabanı (S08)**:
  - `HttpCacheMiddleware`: RFC 9111 ETag, 304 Not Modified, hash'li varlıklara `immutable` önbellek ve optimize `Vary` başlıkları.
  - `SeoDataPreloader`: Kategori ve konularda N+1 sorgu engelleyici toplu veri yükleme.

### Aşama 3: Yönetim ve Saha Ölçümü (S09)
- **Web Vitals Beacon (RUM)**:
  - `POST /api/v1/telemetry/web-vitals` uç noktası ve `WebVitalsController`.
  - `vitals.js`: Tekil başlatma ve sunucuya beacon gönderimi.
- **SEO Denetim Paneli**:
  - `AdminSeoAuditController`: Teknik durum, indeksleme dağılımı ve sitemap durum kontrolü.
  - `app/Shared/Resources/lang/{tr,en,de}/seo.php` yerelleştirilmiş dil anahtarları.

### Aşama 4: Organik Büyüme (S10–S11)
- `RelatedTopicsSuggester`: Kategori bazlı iç bağlantı önerileri.
- `UgcLinkProcessor`: Kullanıcı harici bağlantılarına `rel="ugc nofollow noopener"` ekleme.
- Editoryal strateji belgeleri ve şablonlar.

---

## 3. Doğrulama ve Test Standartları

- PHPUnit: `php tests/runner.php` ile 1700+ testin tamamı yeşil.
- JS / Vitest: `npm run test:js` ile tüm frontend testleri yeşil.
- Statik Analiz: `vendor/bin/phpstan analyse` Seviye 8 sıfır hata.
- Mimari Kuralları: Sıfır yorum satırı, sıfır hardcoded metin, temiz katman sınırları.
