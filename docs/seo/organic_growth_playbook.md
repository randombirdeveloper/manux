# Organik Büyüme ve Teknik SEO Operasyon Rehberi

## 1. Kullanıcı Bağlantıları ve Spam Önleme (UGC Links)
- Forum kullanıcılarının gönderilerinde ve imzalarında yer alan tüm harici bağlantılara `rel="nofollow ugc noopener"` otomatik olarak eklenir (`UgcLinkProcessor`).
- Dahili bağlantılar filtrelenmez; bu sayede forum içi PageRank dağılımı korunur.
- Spam içerikler ve şüpheli harici bağlantılar honeypot ve moderasyon filtreleri üzerinden izlenir.

## 2. Site Haritası (Sitemap) Yönetimi
- Site haritaları `storage/seo/sitemaps/{tenant_id}/` dizininde tenant izolasyonlu olarak saklanır.
- 45.000 URL üzerindeki sitemap'ler `sitemapindex` ile otomatik olarak parçalara bölünür (`SitemapBuilder`).
- `SitemapPublisher` atomik yazma işlemi uygular; arka plan üretiminde hata meydana gelirse önceki geçerli sitemap korunur.
- Arama botlarının sitemap talepleri dinamik veritabanı sorgusu üretmeden önbellekten 200 OK ile karşılanır.

## 3. Core Web Vitals ve RUM Telemetrisi
- Tarayıcı tarafında `vitals.js` kütüphanesi LCP, CLS, INP, TTFB ve FID metriklerini toplar.
- `navigator.sendBeacon` aracılığıyla `/api/v1/telemetry/web-vitals` uç noktasına örneklem oranına göre asenkron gönderilir.
- Yönetim panelindeki `AdminSeoAuditController` üzerinden teknik durum, sitemap geçerliliği ve performans göstergeleri izlenir.
