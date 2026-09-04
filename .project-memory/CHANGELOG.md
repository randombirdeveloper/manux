> Son güncelleme: 2026-09-01

# Hafıza Güncelleme Geçmişi

## [2026-09-01 19:44 +03] İLK TAM TARAMA

- Taranan dosya sayısı: 1.316 kaynak, yapılandırma, tema, dil, test ve dokümantasyon dosyası (`vendor`, `.git`, `node_modules`, derleme/çalışma çıktıları hariç).
- Oluşturulan hafıza dosyaları: `00-overview.md`, `01-folder-structure.md`, `02-modules-and-classes.md`, `03-functions.md`, `04-features.md`, `05-plugins-integrations.md`, `06-testcases.md`, `07-dependencies.md`, `CHANGELOG.md`.
- Envanter: 716 PHP kaynak dosyası, 713 tip bildirimi ve 231 test dosyası.

## [2026-09-01 20:22 +03] DERİN TAM ENVANTER

- Tam yeniden tarama: 1.319 kapsama dahil dosya, 717 PHP kaynak dosyası, 713 tip bildirimi, 295 isimli rota ve 233 test dosyası.
- Eklenen hafıza dosyaları: `08-runtime-and-routing.md`, `09-domain-data-cqrs.md`, `10-infrastructure-and-operations.md`, `11-extensions-and-presentation.md`, `13-code-index.md`, `14-test-index.md`.
- Güncellenen hafıza dosyaları: `00-overview.md`, `06-testcases.md`, `13-code-index.md`, `CHANGELOG.md`.
- Özet: Başlatma/DI, rota sözleşmesi, entity alanları, CQRS/migration geçmişi, eklenti-tema yüzeyi, altyapı/CLI ve test metodları ayrıntılı indekslere ayrıldı.

## [2026-09-01 20:45 +03] İLERİ SEVİYE HAFIZA GENİŞLETMESİ

- Kapsam: 1.319 dosya; 717 PHP dosyası; 713 uygulama tipi + 1 harici plugin; 295 rota; 233 test dosyası.
- Eklenen hafıza: `README.md`, `12-class-relationships.md`, `15-database-schema.md`, `16-workflows-and-impact-map.md`, `17-known-risks-and-invariants.md`, `18-source-manifest.md`, `19-contracts-settings-and-glossary.md`.
- Şema doğrulaması: geçici SQLite üzerinde 64 migration başarıyla uygulandı; 52 tablo ve 14 bağımsız indeks kaydedildi.
- Test doğrulaması: 905 test/7.286 assertion; failure/error yok; 31 risky, 3 warning, 5 deprecation, 4 skipped; exit code 1.
- Manifest: Kapsamdaki 1.319 dosyanın boyut ve SHA-256 değeri snapshot olarak kaydedildi.

## [2026-09-03 19:10 +03] FAZ 0 SABİTLEME VE MODÜLER MONOLİT BAŞLANGICI

- Çalışma ağacı envanterlendi; tüm yerel değişiklikler, yeni özellikler ve testler korundu.
- `073-079` ve `080-085` arasındaki migrasyonlar fresh/upgrade/rollback testlerinden geçirilerek `database/migration-checksums.php` manifestosuna kilitlendi.
- `StreakService` ve `DeterministicClock` saat soyutlaması (`ClockInterface`) ile deterministic ve seviye 8 uyumlu hale getirildi.
- Test paketi doğrulandı: 299 dosya, 1.201 test, 12.888 assertion, %100 yeşil (Exit Code 0), 5 kasıtlı atlama.

## [2026-09-04 18:00 +03] HAM SQL VE REPOSITORY SINIRLARININ MERKEZİLEŞTİRİLMESİ

- `EntityStoreInterface`, `Connection` ve doğrudan `PDO` erişimleri `Application`, `CQRS`, `Http`, `View` ve `Plugins` katmanlarından tamamen arındırıldı.
- `SettingsSchemaManager`, `DefaultInstantSearchProvider`, `DefaultSpotlightSearchProvider`, `ThemeCustomizer`, `LayoutManager`, `CategoryDataProvider`, `ThreadDataProvider` doğrudan persistence/SQL bağımlılıklarından kurtarılarak kanonik domain repository'lerine bağlandı.
- `DatabaseServiceProvider` altında tüm modül domain repository'leri tek merkezde singleton olarak bağlandı ve `RepositoryBindingCoverageTest` ile garantiye alındı.
- Katman izolasyonları `ArchitectureBoundaryPolicyTest` ve ham SQL kısıtlamaları `RawSqlAllowlistTest` mimari testleriyle koruma altına alındı.
- Test paketi güncellendi ve doğrulandı: **1.250 test, 13.093 assertion, 0 failure, 0 error, %100 yeşil (Exit Code 0)**.

