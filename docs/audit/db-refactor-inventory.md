# Veritabanı Mimarisi ve Refactor Envanteri

Bu belge, tek merkezli SQLite ve MariaDB veritabanı soyutlamasının sınıf yapısını, dialect yeteneklerini ve transfer motorunu belgeler.

## 1. Mimari Prensipler
- **Kanonik Yapılandırma**: `DB_DRIVER=sqlite|mariadb`. `DB_CONNECTION` geriye dönük uyumluluk alias'ı olarak çalışır; iki değişken tanımlıysa ve çelişirse `errors.database_driver_mismatch` hatası fırlatılır.
- **Port & Adapter Ayrımı**: Tüm iş mantığı ve eklentiler `DatabaseManagerInterface` veya repository portları üzerinden veritabanına erişir; hiçbir controller veya servis doğrudan `new PDO` oluşturmaz.
- **Tarihsel Bütünlük**: Mevcut 129 migration dosyasının checksum değerleri korunmuştur. Yeni gereksinimler additive migration olarak uygulanır.

## 2. Veritabanı Çekirdek Bileşenleri

| Bileşen | Dosya Yolu | Sorumluluk |
|---|---|---|
| `DatabaseDriver` | `app/Database/DatabaseDriver.php` | Desteklenen sürücüler (`MARIADB`, `SQLITE`) için tip güvenli enum. |
| `DatabaseConfigResolver` | `app/Database/Config/DatabaseConfigResolver.php` | Ortam değişkenlerini çözümleyen, sürücü uzlaşmasını doğrulayan ve MariaDB/SQLite konfigürasyon dizilerini üreten tekil merkez. |
| `PdoConnectionFactory` | `app/Database/PdoConnectionFactory.php` | DSN ve PDO bağlantılarını güvenli parametrelerle (WAL, foreign keys, busy timeout, connection timeouts) üreten fabrika. |
| `Connection` | `app/Database/Connection.php` | Oturum kilitlerini (`GET_LOCK`, `flock`) takip eden, `__destruct` anında sızıntısız serbest bırakan, okuma/yazma PDO nesnelerini yöneten bağlantı sınıfı. |
| `DatabaseManager` | `app/Database/DatabaseManager.php` | `DatabaseManagerInterface` uygulayarak tekil veya çoklu bağlantı örneklerini container üzerinden servis eden yönetici. |
| `DialectInterface` | `app/Database/Dialects/DialectInterface.php` | Identifier quoting, upsert, pagination, search, locks ve auto-increment sözleşmelerini tanımlayan arayüz. |
| `MariaDbDialect` | `app/Database/Dialects/MariaDbDialect.php` | MariaDB 11.4+ ve MySQL için `GET_LOCK`, `ON DUPLICATE KEY UPDATE`, backtick kaçış kuralları. |
| `SqliteDialect` | `app/Database/Dialects/SqliteDialect.php` | SQLite 3.40+ için WAL modu, double quote kaçış kuralları, `ON CONFLICT DO UPDATE`. |
| `SnapshotReplicator` | `app/Database/LiveMigration/SnapshotReplicator.php` | Tabloları foreign key kontrollerini askıya alarak batch'ler halinde aktaran kopya motoru. |
| `DataIntegrityVerifier` | `app/Database/LiveMigration/DataIntegrityVerifier.php` | İki veritabanı arasında satır sayısı ve SHA-256 sağlama toplamı ile %100 parite doğrulayan bileşen. |
| `DatabaseTransferCommand` | `app/Console/Commands/DatabaseTransferCommand.php` | `bin/console db:transfer` CLI komutu ile SQLite <-> MariaDB aktarımı, dry-run, resume ve rollback manifesti. |

## 3. Dialect Farklılıkları ve Çözüm Matrisi

| Yetenek | SQLite Çözümü | MariaDB Çözümü |
|---|---|---|
| Tanımlayıcı Kaçış (Escaping) | `"table"` (`"`) | `` `table` `` (`` ` ``) |
| Boolean Değerler | `1` veya `0` (INTEGER) | `TINYINT(1)` (`1` / `0`) |
| Upsert / Çakışma Yönetimi | `ON CONFLICT (...) DO UPDATE SET ...` | `ON DUPLICATE KEY UPDATE ...` |
| Sayfalama (Pagination) | `LIMIT :limit OFFSET :offset` | `LIMIT :limit OFFSET :offset` |
| Adlandırılmış Kilitler (Named Locks) | File mutex (`flock`, LOCK_EX) | `GET_LOCK(:name, :timeout)`, `RELEASE_LOCK(:name)` |
| Yabancı Anahtar Kontrolü | `PRAGMA foreign_keys = ON/OFF` | `SET FOREIGN_KEY_CHECKS = 1/0` |
| Otomatik Artış (Auto Increment) | `INTEGER PRIMARY KEY AUTOINCREMENT` | `INT AUTO_INCREMENT` |

## 4. Doğrulama Kanıtı
- `tests/Integration/MigrationLockTest.php`: 3 test, 6 assertion (Başarılı)
- `tests/Integration/Database/DatabaseTransferTest.php`: 3 test, 15 assertion (Başarılı)
- `tests/Integration/Database/BackupVerifyTest.php`: 2 test, 14 assertion (Başarılı)
- Tüm 129 migration SQLite bellek ve dosya sürücüsünde baştan sona (0'dan 129'a) başarıyla oynatılmıştır.
