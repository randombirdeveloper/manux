# 2. Kök Dizin, Yapılandırma (`config/`), Bootstrap, CLI (`bin/`, `scripts/`) ve Doküman Dosyaları (Ne İşe Yarar?)


### 2.1 Kök Dizin Dosyaları
- **`.dockerignore`** (23 satır)
  - **Ne İşe Yarar**: Docker imajı derlenirken `vendor`, `node_modules`, `.git`, `storage` gibi gereksiz dizinlerin konteyner bağlamına kopyalanmasını engeller.
- **`.env.example`** (37 satır)
  - **Ne İşe Yarar**: Ortam değişkenleri şablon dosyası; veritabanı, Redis, Meilisearch, posta, JWT ve uygulama anahtarları için varsayılan örnek yapılandırmayı tanımlar.
- **`.gitignore`** (45 satır)
  - **Ne İşe Yarar**: Git tarafından takip edilmeyecek bağımlılık (`vendor`, `node_modules`), çalışma zamanı önbellek/log (`storage/*`) ve yerel ortam (`.env`) dosyalarını tanımlar.
- **`.htaccess`** (14 satır)
  - **Ne İşe Yarar**: Apache web sunucusunda gelen tüm istekleri güvenli şekilde `public/` dizinine yönlendiren kök yeniden yazma (rewrite) kurallarını içerir.
- **`.php-cs-fixer.dist.php`** (28 satır)
  - **Ne İşe Yarar**: PHP-CS-Fixer kod stili standartlarını (PSR-12, `declare(strict_types=1)`, sıralı importlar vb.) yapılandırır.
- **`CHANGELOG.md`** (610 satır)
  - **Ne İşe Yarar**: Projenin sürüm geçmişini ve her sürümde yapılan mimari/özellik değişikliklerini tutar (`ReleaseValidateCommand` tarafından doğrulanır).
- **`LICENSE`** (21 satır)
  - **Ne İşe Yarar**: Projenin açık kaynak lisans sözleşmesini (MIT Lisansı) içerir.
- **`Makefile`** (63 satır)
  - **Ne İşe Yarar**: Geliştirici ve CI otomasyon komutlarını (`make test`, `make check`, `make phpstan`, `make migrate`, `make seed`, `make cs` vb.) tanımlar.
- **`README.md`** (220 satır)
  - **Ne İşe Yarar**: Projenin detaylı tanıtımını, mimari özelliklerini, teknoloji yığınını, hızlı başlangıç adımlarını, Docker kurulumunu, eklenti kataloğunu ve geliştirici araçlarını içerir.
- **`agents.md`** (104 satır)
  - **Ne İşe Yarar**: Yapay zeka ajanları için zorunlu çalışma kurallarını (`memory.md` kontrol şartı, sıfır yorum, sıfır hardcoded metin, sıfır raw SQL, `BackedEnum` zorunluluğu, Clean Architecture) tanımlar.
- **`composer.json`** (58 satır)
  - **Ne İşe Yarar**: PHP paket bağımlılıklarını (PSR standartları, Twig, CommonMark, Symfony Mailer/HtmlSanitizer, PHPUnit, PHPStan) ve PSR-4 (`App\`, `Framework\`, `Database\Seeders\`, `Marketplace\`) otomatik yükleme kurallarını tanımlar.
- **`composer.lock`** (6021 satır)
  - **Ne İşe Yarar**: Kurulu Composer paketlerinin kilitlenmiş tam sürüm ve hash bilgilerini tutar.
- **`docker-compose.override.yml`** (5 satır)
  - **Ne İşe Yarar**: Yerel geliştirme ortamı için Docker Compose port ve servis üzerine yazma (override) ayarlarını içerir.
- **`docker-compose.prod.yml`** (67 satır)
  - **Ne İşe Yarar**: Üretim (Production) ortamı için optimize edilmiş Docker Compose konteyner topolojisini ve kaynak sınırlarını tanımlar.
- **`docker-compose.test.yml`** (20 satır)
  - **Ne İşe Yarar**: CI ve izole test çalıştırmaları için geçici veritabanı ve test servislerini ayağa kaldıran Docker Compose yapılandırmasıdır.
- **`docker-compose.yml`** (222 satır)
  - **Ne İşe Yarar**: Ana Docker Compose yapılandırması; PHP-FPM/Nginx, MariaDB, Redis, Meilisearch ve Mercure servislerini tanımlar.
- **`manux`** (6 satır)
  - **Ne İşe Yarar**: Kök dizinden CLI komutlarını (`php manux ...`) çalıştırmak için `bin/manux` betiğini çağıran yürütülebilir giriş dosyasıdır.
- **`memory.md`**
  - **Ne İşe Yarar**: Projedeki tüm dosyaların yerini, ne işe yaradığını, sınıflarını, metotlarını, enumlarını, tablolarını ve rotalarını içeren kanonik proje hafızasıdır.
- **`package-lock.json`** (3561 satır)
  - **Ne İşe Yarar**: Kurulu NPM paketlerinin kilitlenmiş tam sürüm ağacını tutar.
- **`package.json`** (60 satır)
  - **Ne İşe Yarar**: Frontend bağımlılıklarını (Vite, Vitest, Playwright, HTMX, Idiomorph, TipTap, Lowlight, SortableJS, Swiper) ve derleme/test scriptlerini (`npm run build`, `npm run test:unit`) tanımlar.
- **`phpstan.neon`** (33 satır)
  - **Ne İşe Yarar**: PHPStan Level 8 statik kod analizi kurallarını, taranacak dizinleri (`app`, `framework`) ve tip kontrol ayarlarını yapılandırır.
- **`phpunit.xml`** (54 satır)
  - **Ne İşe Yarar**: PHPUnit 10.5 test paketlerini (`Architecture`, `Unit`, `Feature`, `Integration`, `Performance`, `Regression`) ve test ortam değişkenlerini yapılandırır.
- **`playwright.config.js`** (33 satır)
  - **Ne İşe Yarar**: Playwright uçtan uca (E2E) tarayıcı testlerinin (`tests/E2E`) port, tarayıcı ve zaman aşımı ayarlarını yapılandırır.
- **`routes.manifest.json`** (8684 satır)
  - **Ne İşe Yarar**: Sistemdeki 652 HTTP rotasının (Web ve API) derlenmiş tam manifestosunu, izinlerini, kimlik doğrulama şemalarını ve denetleyici hedeflerini tutar.
- **`server.php`** (14 satır)
  - **Ne İşe Yarar**: PHP yerleşik geliştirme sunucusu (`php -S`) için statik dosya kontrolü yapan ve tüm dinamik istekleri `public/index.php` dosyasına ileten yönlendiricidir.
- **`skills.md`** (173 satır)
  - **Ne İşe Yarar**: Projenin teknoloji yığınını, katman sorumluluklarını, çoklu dil (i18n) kullanımını ve doğru/yanlış kod örneklerini açıklayan teknik rehberdir.
- **`vitest.config.mjs`** (10 satır)
  - **Ne İşe Yarar**: Frontend JavaScript birim testleri (`tests/Frontend`) için Vitest ve JSDOM ortamını yapılandırır.

### 2.2 Yapılandırma Dosyaları (`config/*.php`)
- **`config/ai.php`** (25 satır)
  - **Ne İşe Yarar**: Yapay zeka sağlayıcılarını (OpenAI, Claude, Ollama), API uç noktalarını, modelleri ve otomatik etiketleme/özetleme özelliklerini yapılandırır. | **Anahtarlar**: `enabled`, `auto_tag_enabled`, `provider`, `providers`, `openai`, `api_key`, `endpoint`, `model`, `claude`, `ollama`, ...
- **`config/api.php`** (17 satır)
  - **Ne İşe Yarar**: REST API sürüm öneklerini (`v1`, `v2`), hız sınırlamalarını (rate limit) ve kullanımdan kaldırma (deprecation/sunset) politikalarını yapılandırır. | **Anahtarlar**: `prefix`, `rate_limit`, `deprecation`, `v1`, `deprecated`, `sunset_date`, `v2`, `version`
- **`config/app.php`** (19 satır)
  - **Ne İşe Yarar**: Uygulama adını, çalışma ortamını (`env`), hata ayıklama modunu (`debug`), temel URL'yi, şifreleme anahtarını (`key`), saat dilimini ve varsayılan/desteklenen dilleri tanımlar. | **Anahtarlar**: `name`, `env`, `debug`, `url`, `key`, `timezone`, `locale`, `fallback_locale`, `supported_locales`
- **`config/auth.php`** (26 satır)
  - **Ne İşe Yarar**: Kimlik doğrulama koruyucularını (`jwt`, `session`), token geçerlilik sürelerini (`ttl`), şifre sıfırlama ve giriş denemesi kısıtlama (`throttle`) ayarlarını tanımlar. | **Anahtarlar**: `defaults`, `guard`, `passwords`, `guards`, `jwt`, `driver`, `algo`, `ttl`, `session`, `users`, `expire`, `throttle`, ...
- **`config/broadcasting.php`** (12 satır)
  - **Ne İşe Yarar**: Gerçek zamanlı olay yayını (Mercure SSE / Disabled) sürücülerini ve bağlantı ayarlarını yapılandırır. | **Anahtarlar**: `default`, `connections`, `disabled`, `driver`
- **`config/cache.php`** (16 satır)
  - **Ne İşe Yarar**: Önbellek sürücülerini (`file`, `array`, `redis`) ve dosya tabanlı önbellek dizin yollarını yapılandırır. | **Anahtarlar**: `default`, `stores`, `file`, `driver`, `path`, `array`
- **`config/community_taxonomy.php`** (73 satır)
  - **Ne İşe Yarar**: Topluluk forum bölümlerini (`community`, `daily`, `technology`, `culture`, `gaming`, `anime_general`, `anime_titles`) ve varsayılan kategori taksonomisini tanımlar. | **Anahtarlar**: `sections`, `community`, `daily`, `technology`, `culture`, `gaming`, `anime_general`, `anime_titles`, `categories`
- **`config/cors.php`** (12 satır)
  - **Ne İşe Yarar**: Cross-Origin Resource Sharing (CORS) izinli kaynakları, HTTP metotlarını, başlıkları ve kimlik bilgisi paylaşım kurallarını yapılandırır. | **Anahtarlar**: `allowed_origins`, `allowed_methods`, `allowed_headers`, `exposed_headers`, `max_age`, `supports_credentials`
- **`config/database.php`** (7 satır)
  - **Ne İşe Yarar**: Veritabanı bağlantı sürücüsünü (`mysql`/`mariadb` veya `sqlite`) ve temel bağlantı ayarlarını `EnvReader` üzerinden yapılandırır.
- **`config/extensions.php`** (30 satır)
  - **Ne İşe Yarar**: Eklenti ve modül keşif kaynaklarını (`platform`, `modules`, `plugins`, `official`, `themes`, `local`), imza doğrulama güvenliğini ve manifest önbelleğini yapılandırır. | **Anahtarlar**: `sources`, `platform`, `modules`, `plugins`, `official`, `themes`, `local`, `installed`, `composer`, `security`, `allow_unsigned`, `default_scope`, ...
- **`config/features.php`** (30 satır)
  - **Ne İşe Yarar**: Sistem özellik bayraklarını (GraphQL, tema mağazası, gerçek zamanlı yayın, S3 depolama, tepkiler, kulüpler vb.) açıp kapatmayı sağlar. | **Anahtarlar**: `graphql`, `enabled`, `driver`, `theme_marketplace`, `theme_licensing`, `realtime`, `s3_storage`, `reactions`, ...
- **`config/files.php`** (210 satır)
  - **Ne İşe Yarar**: Doğrudan `require` veya hardcoded dosya yolu yazımını önlemek için `FileLoader` ve `Path` tarafından kullanılan tüm sistem dosyalarının, Twig kısmi şablonlarının, rota dosyalarının ve ORM metadata dosyalarının kanonik takma adlarını (alias) tutar. | **Anahtarlar**: `vendor.autoload`, `bootstrap.app`, `routes.web`, `routes.api`, `routes.registry`, `routes.identity_access.auth_passkey_api`, `database.seeder`, `database.migrations`, `storage.database`, `storage.memory_db`, `storage.cache`, `storage.logs`, ...
- **`config/filesystems.php`** (13 satır)
  - **Ne İşe Yarar**: Dosya depolama disklerini (`local`, `s3`) ve kök dizin yollarını yapılandırır. | **Anahtarlar**: `default`, `disks`, `local`, `driver`, `root`
- **`config/graphql.php`** (7 satır)
  - **Ne İşe Yarar**: GraphQL API uç noktasının (`/graphql`) aktiflik durumunu yapılandırır. | **Anahtarlar**: `enabled`
- **`config/literal-allowlist.php`** (166 satır)
  - **Ne İşe Yarar**: String literal denetleyicisi (`bin/audit-string-literals.php`) için izin verilen teknik sabitleri (HTTP metotları, dil kodları, teknik başlıklar) gerekçeleriyle listeler. | **Anahtarlar**: `MANUX`, `category`, `rationale`, `owner`, `Manux`, `GET`, `POST`, `PUT`, `DELETE`, `PATCH`, `OPTIONS`, `HEAD`, ...
- **`config/localization.php`** (38 satır)
  - **Ne İşe Yarar**: Desteklenen dillerin (`tr`, `en`, `de`) etiket, ülke kodu, bayrak, metin yönü (`ltr`) ve aktiflik yapılandırmalarını tutar. | **Anahtarlar**: `default`, `fallback`, `locales`, `languages`, `tr`, `code`, `label`, `name`, `country`, `flag`, `direction`, `enabled`, ...
- **`config/logging.php`** (13 satır)
  - **Ne İşe Yarar**: Uygulama log kanallarını (`file`), log dosyası yolunu (`storage/logs/app.log`) ve minimum log seviyesini yapılandırır. | **Anahtarlar**: `default`, `channels`, `file`, `path`, `level`
- **`config/mail.php`** (16 satır)
  - **Ne İşe Yarar**: E-posta gönderim sürücüsünü (`smtp`), sunucu/port/şifreleme bilgilerini ve gönderici adresini yapılandırır. | **Anahtarlar**: `driver`, `smtp`, `host`, `port`, `username`, `password`, `encryption`, `from_address`, `from_name`
- **`config/media.php`** (25 satır)
  - **Ne İşe Yarar**: Medya yükleme boyut sınırlarını, izin verilen dosya uzantılarını, küçük resim (thumbnail) boyutlarını, WebP/AVIF kalite ayarlarını ve CDN önekini yapılandırır. | **Anahtarlar**: `driver`, `max_upload_size_mb`, `max_per_post`, `allowed_extensions`, `storage_path`, `thumbnails_path`, `temp_path`, `url_prefix`, `thumbnails`, `sizes`, `default_width`, `quality`, ...
- **`config/middleware.php`** (5 satır)
  - **Ne İşe Yarar**: HTTP istek boru hattı (pipeline) için ek özel middleware listesini döndürür.
- **`config/modules.php`** (8 satır)
  - **Ne İşe Yarar**: Devre dışı bırakılmış çekirdek modüllerin listesini (`disabled`) tutar. | **Anahtarlar**: `disabled`
- **`config/notifications.php`** (18 satır)
  - **Ne İşe Yarar**: Bildirim gönderim kanallarını (`mail`, `database`, `broadcast`) ve ilgili tablo/sunucu ayarlarını yapılandırır. | **Anahtarlar**: `channels`, `mail`, `host`, `port`, `database`, `table`, `broadcast`, `driver`
- **`config/performance_budgets.php`** (62 satır)
  - **Ne İşe Yarar**: Sayfa başına maksimum CSS/JS paket boyutu (KB), LCP süresi (ms), DOM eleman sayısı sınırı ve ürün hunisi performans hedeflerini tanımlar. | **Anahtarlar**: `global`, `mobile_first_load_max_kb`, `mobile_lcp_p75_max_ms`, `first_page_css_transfer_max_kb`, `core_js_transfer_max_kb`, `rich_editor_initial_max_kb`, `home_dom_elements_max`, `unanswered_topic_reduction_target_percent`, `first_response_time_improvement_target_percent`, `new_user_activation_target_percent`, `ci_feedback_reduction_target_percent`, `routes`, ...
- **`config/preload.php`** (41 satır)
  - **Ne İşe Yarar**: OPcache preloading ve erken yükleme için kritik çekirdek sınıfların listesini tanımlar. | **Anahtarlar**: `classes`
- **`config/providers.php`** (7 satır)
  - **Ne İşe Yarar**: Uygulama başlatılırken yüklenecek ek servis sağlayıcıların listesini tutar.
- **`config/queue.php`** (20 satır)
  - **Ne İşe Yarar**: Kuyruk sürücülerini (`sync`, `file`, `redis`), başarısız işler tablosunu ve güvenlik için çalıştırılmasına izin verilen `Job` sınıflarını (`allowed_jobs`) tanımlar. | **Anahtarlar**: `allowed_jobs`, `default`, `connections`, `sync`, `driver`, `file`, `path`, `failed`, `table`
- **`config/schedule.php`** (25 satır)
  - **Ne İşe Yarar**: Zamanlanmış görevlerin (yedekleme, site haritası üretimi, süresi dolan oturum temizliği, outbox işleme, özet e-posta) çalışma aralıklarını yapılandırır. | **Anahtarlar**: `lock_path`, `tasks`, `backup`, `enabled`, `sitemap`, `sessions`, `lifetime_days`, `outbox`, `digest`, ...
- **`config/search.php`** (13 satır)
  - **Ne İşe Yarar**: Arama motoru sürücüsünü (`sql`, `meilisearch`) ve SQL yedekleme (fallback) davranışını yapılandırır. | **Anahtarlar**: `default`, `fallback_to_sql`, `drivers`, `sql`, `driver`
- **`config/security.php`** (41 satır)
  - **Ne İşe Yarar**: Hız sınırlama (rate limit), CSRF token ömrü, güvenilir ters proxy IP/başlıkları (`trusted_proxies`, `trusted_headers`) ve HTTP güvenlik başlıklarını (CSP, HSTS, X-Frame-Options vb.) yapılandırır. | **Anahtarlar**: `rate_limit`, `max_attempts`, `decay_seconds`, `csrf`, `token_lifetime`, `header_name`, `trusted_proxies`, `trusted_headers`, `headers`, `X-Content-Type-Options`, `X-Frame-Options`, `X-XSS-Protection`, ...
- **`config/sidebar.php`** (10 satır)
  - **Ne İşe Yarar**: Yönetim paneli sol kenar çubuğu (sidebar) menü gruplarını `FileLoader::load('config.sidebar.content_and_members')` ve `FileLoader::load('config.sidebar.appearance_and_system')` alt yapılandırma dosyalarından birleştirerek döndürür.
- **`config/sidebar/content_and_members.php`** (160 satır)
  - **Ne İşe Yarar**: Yönetim paneli kenar çubuğunun `general`, `content` ve `members` menü gruplarını, rotalarını ve ikonlarını tanımlar.
- **`config/sidebar/appearance_and_system.php`** (252 satır)
  - **Ne İşe Yarar**: Yönetim paneli kenar çubuğunun `appearance`, `communication` ve `system` menü gruplarını, rotalarını ve ikonlarını tanımlar.
- **`config/tenancy.php`** (13 satır)
  - **Ne İşe Yarar**: Çoklu kiracı (Multi-tenancy) modunu, kiracı HTTP başlığını (`X-Tenant-ID`), varsayılan kiracıyı ve alan adı eşlemelerini yapılandırır. | **Anahtarlar**: `enabled`, `header`, `default_tenant`, `domain_mapping`, `tenant1.forum.local`, `tenant2.forum.local`

### 2.3 Bootstrap, Rotalar, Bin, Scripts, Build, Release, Docker ve Docs Dosyaları
#### `bootstrap/`
- **`index.php`** (7 satır)
  - **Ne İşe Yarar**: `DocumentRoot` değiştirilemeyen paylaşımlı web hosting ortamları için kök dizin giriş köprüsüdür; `bootstrap/autoload.php` dosyasını yükler ve isteği `FileLoader::load('public.index')` üzerinden `public/index.php` dosyasına iletir.
- **`bootstrap/autoload.php`** (23 satır)
  - **Ne İşe Yarar**: Composer CLI bulunmayan sunucularda dahi `Path`, `FileLoader` ve `NativeAutoloader` sınıflarını başlatarak tüm PSR-4 ad alanlarını ve yardımcı fonksiyonları yükleyen birleşik önyükleyicidir.
- **`bootstrap/app.php`** (11 satır)
  - **Ne İşe Yarar**: Uygulama önyükleme (bootstrap) dosyası; `bootstrap/autoload.php` önyükleyicisini yükler ve `ApplicationBootstrap` üzerinden HTTP/CLI çekirdeğini başlatır.

#### `routes/`
- **`routes/api.php`** (5 satır)
  - **Ne İşe Yarar**: Kök API rota giriş dosyası; modül ve eklenti API rotalarının `RouteRegistry` üzerinden yüklenmesini sağlar.
- **`routes/route_registry.php`** (7 satır)
  - **Ne İşe Yarar**: Merkezi rota kayıt defteri; modüllerin ve eklentilerin rota dosyalarını birleştirir.
- **`routes/web.php`** (5 satır)
  - **Ne İşe Yarar**: Kök Web rota giriş dosyası; modül ve eklenti Web rotalarının yüklenmesini sağlar.

#### `bin/`
- **`bin/ROLLBACK.sh`** (15 satır)
  - **Ne İşe Yarar**: Acil durum geri alma (rollback) kabuk betiği; son sağlam veritabanı yedeğini (`latest_good_backup.json`) geri yükler ve önbelleği temizler.
- **`bin/audit-inline-assets.php`** (300 satır)
  - **Ne İşe Yarar**: Şablon ve kaynak dosyalarda CSP'yi bozan inline `<style>`, `<script>` veya `style="..."` kullanımlarını denetleyen CLI kalite aracıdır.
- **`bin/audit-migration-prefixes.php`** (48 satır)
  - **Ne İşe Yarar**: Veritabanı migrasyon dosyalarının zaman damgası ve sıra öneklerinin benzersizliğini denetleyen CLI aracıdır.
- **`bin/audit-string-literals.php`** (2176 satır)
  - **Ne İşe Yarar**: Kaynak koddaki tüm string sabitlerini tarayarak i18n, `BackedEnum`, config veya secret store'a taşınması gereken hardcoded ifadeleri raporlayan kapsamlı AST denetleyicisidir.
- **`bin/audit-unlocalized-text.php`** (627 satır)
  - **Ne İşe Yarar**: Kullanıcıya görünen hardcoded metinleri ve çeviri sözlüklerinde eksik olan i18n anahtarlarını tespit eden katı denetim aracıdır.
- **`bin/backup-verify.php`** (96 satır)
  - **Ne İşe Yarar**: Yedekleme ve geri yükleme döngüsünü geçici bir dosya üzerinde çalıştırarak yedek bütünlüğünü doğrulayan CLI betiğidir.
- **`bin/backup.php`** (40 satır)
  - **Ne İşe Yarar**: `DatabaseBackupManager` kullanarak veritabanının JSON/SQL yedeğini `storage/backups` dizinine alan CLI betiğidir.
- **`bin/build-assets.php`** (225 satır)
  - **Ne İşe Yarar**: Vite derlemesi sonrasında statik varlıkların içerik hashlerini hesaplayan, `public/assets/manifest.json` dosyasını üreten ve eski derleme kalıntılarını temizleyen varlık derleme betiğidir.
- **`bin/console`** (16 satır)
  - **Ne İşe Yarar**: Ana CLI konsol giriş noktası; `ApplicationBootstrap::createConsoleKernel()` ile konsol komutlarını çalıştırır.
- **`bin/localize-urls.php`** (746 satır)
  - **Ne İşe Yarar**: Kod ve şablonlardaki hardcoded URL dizgelerini tarayarak `route()` / `localized_url()` yardımcılarına dönüştürülmesini denetleyen CLI aracıdır.
- **`bin/manux`** (6 satır)
  - **Ne İşe Yarar**: `bin/console` betiğini çağıran alternatif CLI giriş dosyasıdır.
- **`bin/quality-report.php`** (97 satır)
  - **Ne İşe Yarar**: Mimari, SQL, yorum satırı ve i18n denetimlerini tek seferde çalıştırıp `storage/reports/quality-report.json` raporunu üreten birleşik kalite betiğidir.
- **`bin/restore.php`** (55 satır)
  - **Ne İşe Yarar**: Belirtilen yedek dosyasını `DatabaseRestoreManager` aracılığıyla veritabanına geri yükleyen CLI betiğidir.
- **`bin/sql-audit.php`** (954 satır)
  - **Ne İşe Yarar**: Uygulama genelinde izin verilen çekirdek ORM sınıfları dışında ham SQL veya doğrudan PDO çağrısı yapılmasını engelleyen AST tabanlı SQL denetleyicisidir (`RawSqlAllowlistTest`).
- **`bin/strip-comments.php`** (571 satır)
  - **Ne İşe Yarar**: PHP, JS, CSS ve Twig dosyalarında yorum satırı bulunup bulunmadığını denetleyen (`--check`) ve temizleyen sıfır-yorum kuralı aracıdır.

#### `scripts/`
- **`scripts/build-release.php`** (303 satır)
  - **Ne İşe Yarar**: Paylaşımlı barındırma (shared hosting) ZIP paketini, imzalı resmi eklenti paketlerini, SHA-256 sağlama toplamlarını (`checksums.sha256`), CycloneDX SBOM (`bom.json`) ve provenance dosyalarını üreten sürüm derleme betiğidir.
- **`scripts/build-tokens.js`** (81 satır)
  - **Ne İşe Yarar**: Tema `tokens.json` dosyasındaki tasarım tokenlarını CSS değişkenlerine (`--*`) dönüştüren Node.js betiğidir.
- **`scripts/ops/mariadb-setup.sh`** (5 satır)
  - **Ne İşe Yarar**: MariaDB üzerinde geliştirme ve test veritabanlarını ve kullanıcı yetkilerini oluşturan kurulum betiğidir.

#### `build/`
- **`build/extension-entries.mjs`** (61 satır)
  - **Ne İşe Yarar**: Eklentilerin (`app/Plugins/*`) `extension.json` manifestlerindeki JS ve CSS varlık girişlerini tarayarak Vite derleme yapılandırmasına (`vite.config.mjs`) dinamik olarak ekleyen ES modülüdür.

#### `release/`
- **`release/manifest.json`** (49 satır)
  - **Ne İşe Yarar**: Projenin kanonik sürüm numarasını (`version`), sürüm kanalını (`stable`) ve minimum PHP/uzantı gereksinimlerini tutan sürüm manifestosudur.
- **`release/schema/release-manifest.schema.json`** (80 satır)
  - **Ne İşe Yarar**: `release/manifest.json` dosyasının yapısını doğrulayan JSON Schema tanımıdır.

#### `docker/`
- **`docker/apache/Dockerfile`** (5 satır)
  - **Ne İşe Yarar**: Bağımsız Apache HTTP sunucusu konteyner imajını derleyen Dockerfile tanımıdır.
- **`docker/apache/httpd-ha.conf`** (47 satır)
  - **Ne İşe Yarar**: Yüksek erişilebilirlik (HA) ortamında Apache HTTP sunucusu ve ters proxy/FastCGI yük dengeleme yapılandırmasıdır.
- **`docker/apache/httpd.conf`** (80 satır)
  - **Ne İşe Yarar**: Standart Apache HTTP sunucusu sanal ana bilgisayar (`VirtualHost`), `public/` belge kökü ve `mod_rewrite` yapılandırmasıdır.
- **`docker/compose/docker-compose.ha.yml`** (80 satır)
  - **Ne İşe Yarar**: Yüksek erişilebilirlik (High Availability) ve yük dengelemeli çoklu uygulama düğümü için Docker Compose yapılandırmasıdır.
- **`docker/compose/docker-compose.meilisearch.yml`** (30 satır)
  - **Ne İşe Yarar**: Meilisearch tam metin arama motoru servisini çalıştıran modüler Docker Compose dosyasıdır.
- **`docker/compose/docker-compose.mercure.yml`** (18 satır)
  - **Ne İşe Yarar**: Mercure gerçek zamanlı SSE (Server-Sent Events) yayın hub'ını çalıştıran modüler Docker Compose dosyasıdır.
- **`docker/compose/docker-compose.minio.yml`** (28 satır)
  - **Ne İşe Yarar**: S3 uyumlu nesne depolama (MinIO) servisini çalıştıran modüler Docker Compose dosyasıdır.
- **`docker/compose/docker-compose.redis.yml`** (31 satır)
  - **Ne İşe Yarar**: Redis önbellek, oturum ve kuyruk servisini çalıştıran modüler Docker Compose dosyasıdır.
- **`docker/compose/docker-compose.worker.yml`** (28 satır)
  - **Ne İşe Yarar**: Arka plan kuyruk işçilerini (`queue:work`) ve zamanlayıcıyı (`schedule:run`) çalıştıran modüler Docker Compose dosyasıdır.
- **`docker/nginx/Dockerfile`** (14 satır)
  - **Ne İşe Yarar**: Bağımsız Nginx web sunucusu konteyner imajını derleyen Dockerfile tanımıdır.
- **`docker/nginx/default.conf`** (99 satır)
  - **Ne İşe Yarar**: Geliştirme ve standart dağıtım ortamı için Nginx site yapılandırmasıdır.
- **`docker/nginx/nginx-ha.conf`** (110 satır)
  - **Ne İşe Yarar**: Yüksek erişilebilirlik (HA) ortamında birden fazla PHP-FPM/uygulama düğümü arasında yük dengeleme (upstream load balancing) yapan Nginx yapılandırmasıdır.
- **`docker/php/Dockerfile`** (76 satır)
  - **Ne İşe Yarar**: PHP 8.3 FPM, gerekli C uzantıları (`pdo_mysql`, `intl`, `gd`, `zip`, `redis`, `opcache`) ve Composer içeren uygulama imajı Dockerfile tanımıdır.
- **`docker/php/php-dev.ini`** (28 satır)
  - **Ne İşe Yarar**: Geliştirme ortamı için hata raporlama ve OPcache dosya zaman damgası doğrulama ayarlarını içeren PHP yapılandırmasıdır.

#### `docs/`
- **`docs/graphql/schema.graphql`** (111 satır)
  - **Ne İşe Yarar**: GraphQL API uç noktasının tip, sorgu (Query) ve mutasyon (Mutation) şema tanımıdır.
- **`docs/inventory/api_endpoints_v1_v2_v3.json`** (3515 satır)
  - **Ne İşe Yarar**: `inventory:routes` komutu tarafından üretilen, tüm API ve Web rotalarının envanter çıktısıdır.
- **`docs/inventory/file_line_count_backlog.json`** (138 satır)
  - **Ne İşe Yarar**: `inventory:code-metrics` komutu tarafından üretilen kaynak kod satır sayısı ve dosya boyutu metriği çıktısıdır.
- **`docs/inventory/plugin_dependency_graph.json`** (1966 satır)
  - **Ne İşe Yarar**: `inventory:plugins` komutu tarafından üretilen eklenti/modül bağımlılık grafiği ve çevrim analizi çıktısıdır.
- **`docs/marketplace-openapi.yaml`** (306 satır)
  - **Ne İşe Yarar**: Eklenti ve Tema Mağazası (Marketplace) mikroservisinin OpenAPI 3.0 spesifikasyonudur.
- **`docs/openapi.yaml`** (6266 satır)
  - **Ne İşe Yarar**: Ana Forum REST API'sinin OpenAPI 3.0 spesifikasyonudur (`RouteCatalogDriftTest` ve `/api/docs/spec` tarafından kullanılır).
- **`docs/performance/baseline-manifest.json`** (27 satır)
  - **Ne İşe Yarar**: Performans kıyaslama testleri (`FixtureBenchmarkTest`) için referans süre ve bellek eşiklerini tutan manifestodur.
- **`docs/performance/route_performance_budgets.json`** (79 satır)
  - **Ne İşe Yarar**: `performance:budget-check` komutu tarafından üretilen rota bazlı CSS/JS boyut ve bütçe doğrulama çıktısıdır.
- **`docs/permission-matrix.json`** (2496 satır)
  - **Ne İşe Yarar**: Tüm rotaların gerektirdiği izinleri ve kimlik doğrulama şemalarını eşleyen yetki matrisi artefaktıdır (`RouteCatalogDriftTest` tarafından doğrulanır).
- **`docs/screenshots/`**
  - **Ne İşe Yarar**: `README.md` ve dokümantasyonda kullanılan forum anasayfası (`homepage.png`), yönetim paneli anasayfası (`admin-dashboard.png`) ve admin giriş duvarı (`admin.png`) ekran görüntülerini tutar.

#### `.github/`
- **`.github/workflows/ci.yml`** (122 satır)
  - **Ne İşe Yarar**: GitHub Actions CI/CD iş akışı; testleri, PHPStan analizini, yorum/SQL/inline-asset/i18n denetimlerini ve derleme adımlarını otomatik çalıştırır.

---
