> Son güncelleme: 2026-09-02

# Klasör Yapısı

```text
app/
  Application/{Admin,Auth,Contracts,Data,Services} # Admin use-case, DTO, CQRS servisleri ve port/sözleşmeler
  Assets/                                     # Asset pipeline, minifier, integrity ve manifest yöneticisi
  Auth/{Contracts,OAuth,Policies}             # JWT, oturum, OAuth sağlayıcıları, yetki politikaları
  Cache/                                      # PSR-6, Redis, dosya/memory cache sürücüleri
  Console/Commands/                           # CLI kernel ve komutlar
  Core/                                       # App, Config, DI Container, provider temeli
  Cqrs/{Commands,Queries,Outbox,Projections}  # Komut/sorgu bus'ları ve outbox akışı
  Database/{Attributes,Schema}                 # Connection, EntityManager, migration, custom ORM
  Domain/{Entities,Enums,Events,Repositories,Specifications,ValueObjects}
                                               # İş modeli ve kalıcı altyapıdan bağımsız kurallar
  Form/{Contracts,Renderers,Fields}            # FormBuilder, tipli alan DTO'ları ve renderer bileşenleri
  Http/{Controllers/{Admin,Api,Web},Middlewares,Pagination,Responders,View}
                                               # HTTP denetleyicileri, responder'lar, ViewModel ve middleware'ler
  Infrastructure/{Authorization,Documentation,Http,Monitoring,OAuth,Persistence,Queue,Services}
                                               # Repository ve dış sistem adapter'ları
  Plugins/<PluginAdı>/                         # Takılabilir özellik paketleri
  Providers/                                   # Uygulama servis kayıtları
  Queue/{Jobs,drivers}/                        # Kuyruk sözleşmesi, işler, worker ve sürücüler
  Security/, Search/, Storage/, Realtime/      # Çapraz altyapı alanları
  Table/{Contracts,Renderers,Columns,BulkAction}# TableBuilder, tipli kolon DTO'ları, renderer ve bulk action strategy
  View/{Components,DataBinding,Editor,Form,PageBuilder,Theme}
                                               # Tema, şablon, komponent ve builder altyapısı
  Webhooks/                                    # Hedef doğrulama ve teslimat
bootstrap/app.php                              # HTTP uygulaması ve global pipeline kurulumu
routes/{route_registry.php,web.php,api.php}    # Tek rota kaynağı ve scope bazlı kayıt
config/*.php                                   # Ortamdan okunan çalışma zamanı yapılandırması
database/{migrations,seeders}/                 # Şema evrimi ve örnek veri
themes/{default,light}/                         # PHP görünüm şablonları; default admin/web teması
public/{index.php,assets,uploads}/              # Web root, üretilmiş asset manifesti ve yüklemeler
resources/assets/{css,js}/                      # Modüler frontend JS/CSS kaynakları
lang/{en,tr,de}/                                # Anahtar bazlı çeviri katalogları (100% parity)
tests/{Architecture,Unit,Feature,Integration,Support,Fixtures}/
                                               # PHPUnit testleri, boundary/i18n/CSP/XSS guardrail'leri
docs/{architecture.md,openapi.yaml,deployment.md,audit/}
                                               # Teknik ve API dokümantasyonu
plugins/SampleAnnouncement/                     # Harici örnek Composer eklentisi
docker/                                         # PHP/Nginx imaj konfigürasyonu
```

## Konvansiyonlar

- Bir PHP tipinin çoğunlukla kendi PSR-4 dosyası vardır; sınıf adları PascalCase, metodlar camelCase'dir.
- Uygulama katmanı `*Interface` portları tanımlar; `Infrastructure`daki `Default*` ve `EntityManager*Repository` sınıfları adapter'lardır.
- CQRS'te `*Command`/`*Handler` ve `*Query`/`*Handler` çiftleri alan klasörlerinde tutulur.
- Eklentiler `<Ad>Plugin` kök sınıfı ile kayıt olur; destek sınıfları `Controllers`, `Services`, `Entities`, `Components`, `Migrations` altındadır.
- Görünüm dosyaları `themes/<theme>/<feature>/*.php`; çeviriler `lang/<locale>/<namespace>.php` düzenindedir.
- `public/assets/dist` ve `storage/` çalışma/derleme çıktısıdır; `.tools/` yerel araç ve servis verileri içerir.
