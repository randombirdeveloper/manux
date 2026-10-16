# Manux Extension Platform v4 Geliştirici Kılavuzu

Manux'ta plugin, modül ve tema aynı `extension.json` sözleşmesini, aynı yaşam döngüsünü ve aynı güvenlik politikasını kullanır. Eski `plugin.json`, `theme.json`, `plugin:*` komutları ve `App\Plugins\Plugin` taban sınıfı desteklenmez.

## Beş dakikada ilk eklenti

Geliştirme ortamında yerel ve imzasız paketleri açın:

```dotenv
EXTENSIONS_ALLOW_UNSIGNED=true
```

Web rotası, view, çeviri, CSS, JavaScript, provider ve test içeren bir paket oluşturun:

```bash
php bin/console extension:make WelcomeBanner --type=plugin --preset=web
php bin/console extension:validate welcome_banner
php bin/console extension:enable welcome_banner
php bin/console extension:info welcome_banner --json
```

Oluşan paket `extensions/local/welcome_banner/` altındadır. Web preset'i `/extensions/welcome_banner` rotasını da oluşturur.

`EXTENSIONS_ALLOW_UNSIGNED` varsayılan olarak `false` değerindedir. Bu ayarı production ortamında açmayın; dağıtılan paketleri imzalayın.

## Dizin standardı

```text
extensions/local/welcome_banner/
├── extension.json
├── src/
│   ├── WelcomeBannerProvider.php
│   └── Http/WelcomeBannerController.php
├── routes/web.php
├── resources/
│   ├── lang/{en,tr,de}/welcome_banner.php
│   ├── views/index.php
│   └── assets/{css,js}/
└── tests/WelcomeBannerTest.php
```

Yerel ve sonradan kurulan paketler sırasıyla `extensions/local` ve `extensions/installed` altında bulunur. `app/Plugins`, `app/Modules`, `extensions/platform`, `extensions/official` ve `themes` birinci parti kaynaklardır.
Composer, yerel ve sonradan kurulan paket kaynakları aynı imza politikasına tabidir. Yalnızca uygulamayla birlikte dağıtılan birinci parti kaynaklar güvenilir kabul edilir.

## Zorunlu manifest sözleşmesi

Her paket yalnızca `extension.json` kullanır. `resources` ve `contributions` altındaki tüm kategoriler, boş olsalar bile bulunur.
Makine tarafından okunabilir sözleşme `framework/schemas/extension-schema-v4.json` dosyasındadır.

```json
{
  "id": "welcome_banner",
  "name": "Welcome Banner",
  "type": "plugin",
  "version": "1.0.0",
  "contractVersion": "4.0",
  "author": "Developer",
  "description": "Welcome banner extension",
  "provider": "Extensions\\Local\\WelcomeBanner\\WelcomeBannerProvider",
  "activation": {"mode": "opt_in", "mutable": true},
  "dependencies": {"required": [], "optional": [], "conflicts": []},
  "requires": {"framework": "^2.0", "php": ">=8.3", "extensions": [], "packages": []},
  "autoload": {"psr-4": {"Extensions\\Local\\WelcomeBanner\\": "src/"}},
  "resources": {
    "config": null,
    "routes": [],
    "translations": [],
    "views": [],
    "assets": []
  },
  "contributions": {
    "commands": [],
    "middlewares": [],
    "listeners": [],
    "permissions": [],
    "menus": [],
    "schedules": [],
    "slots": [],
    "healthChecks": [],
    "seo": [],
    "sitemaps": []
  },
  "capabilities": []
}
```

Kurallar:

- `id` küçük harfli `snake_case` olmalıdır.
- `type`, `plugin`, `module`, `theme` veya `platform` olabilir.
- `contractVersion` tam olarak `4.0` olmalıdır.
- `always` aktivasyon modu kullanılıyorsa `mutable` değeri `false` olmalıdır.
- Kaynak yolları paket dizinine göreli olmalı ve `..` içermemelidir.
- Kaynak girdileri string değil nesne olmalıdır.

## Provider yaşam döngüsü

Provider doğrudan `ExtensionProviderInterface` uygulayabilir veya boş varsayılanlar için `AbstractExtensionProvider` sınıfını genişletebilir.

```php
<?php

declare(strict_types=1);

namespace Extensions\Local\WelcomeBanner;

use Framework\Contracts\Extension\AbstractExtensionProvider;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

final class WelcomeBannerProvider extends AbstractExtensionProvider
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(BannerService::class, BannerService::class);
        $context->tag(BannerService::class, 'content_block.contributor');
    }

    public function boot(RuntimeContext $context): void
    {
    }
}
```

`register()` yalnızca servis bağlama ve katkı tanımlama içindir. `boot()` aktif paketlerin runtime entegrasyonu içindir. Dosya yazma, migration veya ağ isteği boot sırasında yapılmamalıdır.

## Deklaratif ve provider kaynakları

Yeni paketlerde `registration` değeri `declarative` kullanılır. Platform, kaynağı otomatik olarak doğru installer'a bağlar.

```json
{"path": "resources/views", "namespace": "welcome_banner", "registration": "declarative"}
```

Yerleşik paketlerin provider tarafından kaydettiği kaynaklar `registration: "provider"` olarak işaretlenir. Bu değer aynı kaynağın iki kez kurulmasını engeller. Yeni paketlerde ancak gerçekten programatik kayıt gerekiyorsa kullanılmalıdır.

Desteklenen manifest bağlantıları:

- `resources.routes`: web, API veya admin rota dosyaları
- `resources.translations`: locale dizini ve namespace
- `resources.views`: view dizini ve namespace
- `resources.assets`: benzersiz handle'a sahip style/script
- `contributions.commands`, `middlewares`, `permissions`
- `contributions.listeners`, `menus`, `schedules`, `slots`, `healthChecks`
- `contributions.seo`, `sitemaps`

Güncel slot, hook, event ve servis etiketlerini ezberlemek yerine katalogdan okuyun:

```bash
php bin/console extension:points
php bin/console extension:points --json
```

## Bağımlılık ve aktivasyon

`dependencies.required` etkinleştirme sırasını belirler. Eksik zorunlu bağımlılık etkinleştirmeyi engeller. `conflicts`, birlikte çalışamayacak paketleri tanımlar. Etkin bir paketin zorunlu bağımlılığı devre dışı bırakılamaz.

Aktivasyon modları:

- `always`: platform bileşeni, değiştirilemez
- `default`: varsayılan etkin, kapatılabilir
- `opt_in`: varsayılan kapalı, açılabilir

## İmzalama ve paketleme

Dağıtımdan önce sıra şöyledir:

```bash
php bin/console extension:validate welcome_banner
php bin/console extension:sign extensions/local/welcome_banner --key=/secure/private-key.pem --key-id=publisher-2026
php bin/console extension:package welcome_banner --out=storage/packages/welcome_banner-1.0.0.zip
```

İmza `extension.json` içindeki `integrity` bloğuna yazılır ve paket dosyalarının kanonik digest'ini kapsar. İmzadan sonra herhangi bir dosya değişirse yeniden imzalama gerekir. Private key repoya eklenmemelidir.

Kurulum, güncelleme ve kaldırma:

```bash
php bin/console extension:install package.zip
php bin/console extension:update welcome_banner package.zip
php bin/console extension:uninstall welcome_banner
php bin/console extension:uninstall welcome_banner --purge
```

## CLI referansı

| Komut | Amaç |
|---|---|
| `extension:make` | Plugin, modül veya tema iskeleti oluşturur |
| `extension:validate [id]` | v4 sözleşmesini ve dosya yollarını doğrular |
| `extension:doctor` | Manifest, bağımlılık, güvenlik ve state sağlığını denetler |
| `extension:points` | Kullanılabilir entegrasyon noktalarını listeler |
| `extension:list` | Birleşik kataloğu listeler |
| `extension:info <id>` | Paket ayrıntılarını gösterir |
| `extension:enable <id>` | Mutable paketi etkinleştirir |
| `extension:disable <id>` | Mutable paketi devre dışı bırakır |
| `extension:theme-select <id>` | Aktif temayı seçer |
| `extension:sign` | Paketi imzalar |
| `extension:package` | Dağıtılabilir ZIP üretir |
| `extension:install` | ZIP paketini atomik kurar |
| `extension:update` | Kurulu paketi yedekleyerek günceller |
| `extension:uninstall` | Paketi kaldırır |

## Tamamlama kontrolü

```bash
php bin/console extension:validate
php bin/console extension:doctor
vendor/bin/phpunit tests/Integration/Extension tests/Unit/Plugins/PluginRedesignTest.php
vendor/bin/phpstan analyse -c phpstan.neon --memory-limit=1G
```

Bir paket bu kapılardan geçmeden tamamlanmış sayılmaz.
