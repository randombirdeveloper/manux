# Plugin v4 Geçiş Devri

## Tamamlanan kritik eşik

Bu değişik seti, sonraki toplu manifest ve API geçişinin dayanacağı iki temel kuralı uygular:

1. Eklenti aktifliğinin otoritesi framework runtime snapshot ve `ExtensionStateRepositoryInterface` oldu. `plugin_active`, feature availability adaptörü ve yönetim servisi artık legacy `PluginManager` durumunu okumuyor veya yazmıyor.
2. Harici paket güveni tek bir `ExtensionSecurityPolicy` tarafından hem ZIP kurulumunda hem runtime discovery sırasında uygulanıyor. İmzasız paketler varsayılan olarak kapalı; yalnızca `EXTENSIONS_ALLOW_UNSIGNED=true` ile açılıyor. Bu ayar bozuk, sahte, bilinmeyen veya iptal edilmiş imzaları kabul etmez.

Yerleşik `extensions/platform`, `app/Modules`, `app/Plugins` ve `extensions/official` kaynakları release-trusted kabul edilir. `plugins` ve `extensions/installed` harici kaynaktır ve runtime güvenlik kontrolünden geçer.

## Keskin geçiş sınırı

Yeni kodda imza kontrolünü kapatan metot parametresi yoktur. `installFromZip($path, false)` kullanımı kaldırıldı. Test ve yerel geliştirme de aynı policy nesnesini açıkça kullanır.

`PluginAdminService` sadece v3 `extension.json` kataloğunu gösterir. Legacy yönetici tarafından bulunan ama standart manifesti olmayan paketler artık admin kataloğuna girmez. Bu kasıtlı bir keskin geçiştir.

## Tamamlanan ikinci aşama

- `plugin:list`, `plugin:info`, `plugin:enable`, `plugin:disable`, `plugin:toggle` ve `plugin:manage` komutları standart manifest kataloğunu ve extension state repository'yi kullanıyor.
- Uygulama çalışma kodunda `PluginManager` tüketimi kalmadı; sınıf yalnızca legacy test/geçiş katmanı olarak duruyor.
- `ContentBlockRegistry`, `ScheduledTaskRegistry` ve blog feed uygunluk kontrolü runtime snapshot otoritesine bağlandı.
- Schedule provider contribution'ları `ScheduleInstaller` tarafından merkezi registry'ye kuruluyor ve owner kimliğiyle kaldırılıyor.
- Episode Discussion zamanlanmış görevi legacy plugin nesnesinden standart provider contribution'ına taşındı.
- Manifest sözleşmesine `author` ve `description` metadata alanları eklendi; CLI/admin aynı metadata'yı okuyor.

## Sonraki yapay zekânın yapacağı işler

1. Bütün paketleri v4 manifest şemasına toplu olarak taşı. `app/Plugins`, `app/Modules`, `extensions/platform`, `extensions/official`, `plugins` ve `themes` envanterinde manifestsiz paket bırakma.
2. Tema sistemini aynı `ExtensionSourceInterface`, state repository, trust policy ve contribution hattına al. Ayrı `ThemeManager` ve `ThemePackageInstaller` otoritesini kaldır.
3. Uygulama çalışma kodundaki `PluginManager` tüketicileri kaldırıldı. Kalan legacy testleri runtime snapshot ve standart provider davranışını doğrulayacak şekilde yeniden yaz.
4. `PluginManager`, `PluginStateRegistry`, eski manifest modeli ve `disabled_plugins` ayarını legacy test referansları bittikten sonra sil. Veri taşıma migration'ı ile eski kapalı/açık durumları extension state tablosuna bir defa aktar.
5. Manifest v4 için JSON Schema, SDK contract'ları, contribution tipleri, CLI scaffold, geliştirici kılavuzu ve en az bir uçtan uca örnek eklenti tamamla.
6. Dependency/conflict kontrollerini admin ve CLI enable/disable akışlarında zorunlu kıl; state değişikliğinden sonra atomik runtime snapshot rebuild uygula.
7. Tam test paketini, manifest envanter denetimini ve production config-cache yenilemesini CI zorunluluğu yap.

## Değişmemesi gereken güvenlik kuralları

- `EXTENSIONS_ALLOW_UNSIGNED` varsayılanı `false` kalmalıdır.
- Ayar yalnızca gerçekten imzasız paketi kabul eder; geçersiz imzayı asla bypass etmez.
- Kullanıcı tarafından yazılabilir kaynak `trusted: true` yapılmamalıdır.
- Kurulum ve runtime discovery farklı güven kararları vermemelidir.
- Aktiflik kontrolü tekrar `PluginManager` fallback'i kazanmamalıdır.

## Doğrulama komutu

```bash
vendor/bin/phpunit \
  tests/Integration/Extension/ExtensionSecurityPolicyTest.php \
  tests/Integration/Extension/ExtensionSourceSecurityTest.php \
  tests/Integration/Extension/ExtensionManifestMetadataTest.php \
  tests/Integration/Extension/ScheduleContributionIntegrationTest.php \
  tests/Integration/Extension/ExtensionPackageInstallerTest.php \
  tests/Integration/Security/PackageASecurityHardeningTest.php \
  tests/Unit/Adapters/AppBootCoordinatorTest.php \
  tests/Unit/Admin/PluginAdminServiceStatusTest.php
```
