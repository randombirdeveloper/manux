# Türk Anime TV tasarım arşivi

Kaynak: https://www.turkanime.tv/

Bu klasör, kaynağın veda ve alan adı portföyü sayfasının bağımsız tasarım referansıdır. Forumun teması, asset derlemesi, menüleri ve uygulama rotalarıyla bağlantısı yoktur.

## Açma

Mevcut geliştirme sunucusunda `/test/turkanime/index.html` adresini açın. Örneğin: http://localhost:8080/test/turkanime/index.html

Yalnızca bu arşivi ayrı bir sunucuda açmak için proje kökünden:

```bash
python3 -m http.server 8091 --bind 127.0.0.1 --directory public/test/turkanime
```

Ardından http://127.0.0.1:8091/index.html adresini ziyaret edin. Uygulamanın veritabanına veya build işlemine ihtiyaç yoktur.

## İçerik

- `index.html`: Kaynak sayfanın yerel dosya yollarına uyarlanmış önizlemesi.
- `source.html.txt`: İndirilen HTML kaynağı.
- `assets/css/`: Özgün tasarım CSS'i ve yerelleştirilmiş font tanımları.
- `assets/js/`: Değiştirilmeden saklanan özgün JavaScript.
- `assets/images/`, `assets/icons/`, `assets/fonts/`, `assets/audio/`: Yerel görseller, ikon, fontlar ve müzik.
- `manifest.json`: Kaynak URL'leri, UTC kayıt zamanı, dosya boyutları ve SHA-256 değerleri.
- `preview.js`: Önizlemede teklif formunun gönderilmesini engelleyen küçük yardımcı dosya.

Sakura, poster animasyonları, dil seçimi, müzik ve pencere etkileşimleri özgün dosyalardan çalışır. Teklif gönderimi devre dışıdır; CSP ayrıca ağ API isteklerini ve form gönderimlerini engeller. Sosyal paylaşım ve e-posta bağlantıları kaynak sitedeki dış hedeflerini korur. Önizlemenin açılması için dış CDN bağlantısı gerekmez.

Önizlemeye `noindex, nofollow, noarchive` eklendi. Bu klasör `public` altında olduğundan, dağıtıma dahil edilirse URL üzerinden erişilebilir; `noindex` erişim kontrolü sağlamaz.

Üçüncü taraf kaynak dosyaları referans olarak korunmuştur; bunlar forumun özgün kodu veya lisansı kapsamında değildir. Yeni bir uygulama bileşeni olarak çeviri sistemine taşınmamıştır.
