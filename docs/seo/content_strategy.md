# Forum İçerik ve SEO Strateji Rehberi

## 1. Konu Kümeleri ve Hiyerarşi (Topic Clusters)
- **Ana Kategoriler (Pillar Content)**: Forumun ana sütunlarıdır. Geniş kapsamlı rehberler, sabitlenen başlangıç konuları ve dizin niteliğindeki içerikler bu alanlarda yer alır.
- **Alt Başlıklar ve Konular (Cluster Content)**: Spesifik problemler, soru-cevaplar ve detaylı tartışmalar. Her alt konu, ilgili ana kategoriye ve benzer konulara iç bağlantı (internal link) verir.
- **İç Bağlantılama**: `RelatedTopicsSuggester` altyapısı kullanılarak ilgili konular birbirine bağlanır. Bu sayede arama motoru botları taranabilirliği artırır ve sayfa otoritesi (link equity) doğal olarak dağılır.

## 2. Kalıcı ve Değerli İçerik (Evergreen Content) Standartları
- **Başlık Optimizasyonu**: Başlıklar açık, arama niyetine uygun (search intent) ve anahtar kelimeyi içeren formatta oluşturulmalıdır. Otomatik sayfalama son eki (Sayfa 2, Sayfa 3...) sistem tarafından eklenir.
- **Yapılandırılmış Veri**: Her tartışma konusu `DiscussionForumPosting`, çözülmüş konular `acceptedAnswer` ve kategoriler `CollectionPage` şemasıyla işaretlenir.
- **Görsel Optimizasyonu**: Konu içerisindeki ilk görsel LCP için `loading="eager"` ve `fetchpriority="high"` ile, liste ve alt gönderi görselleri `loading="lazy"` ve `decoding="async"` ile sunulur.

## 3. Çok Dilli SEO ve URL Yapısı
- **Prefix Tabanlı Rotalar**: Varsayılan dil (`tr`) kök URL'de, alternatif diller ise `/en/`, `/de/` önekleriyle sunulur.
- **Hreflang Bütünlüğü**: Her sayfa tüm desteklenen diller için kendini referans veren ve karşılıklı `hreflang` ile `x-default` etiketlerini üretir.
- **Canonical Standartı**: Sayfalamanın ilk sayfası (`page=1`) kök canonical URL'e normalize edilir; izleme parametreleri (`utm_*`, `ref`) temizlenir.
