# Felaket Kurtarma ve Geri Dönüş Prosedürü (Disaster Recovery Runbook)

## 1. Amaç ve Kapsam
Bu belge, üretim ortamında MariaDB veritabanı, yüklenen ortam dosyaları (media) ve servis kesintileri esnasında veri kaybını en fazla 1 saat (RPO ≤ 1 saat) ve sistem geri yükleme süresini en fazla 15 dakika (RTO ≤ 15 dakika) ile sınırlamak üzere izlenecek operasyonel tatbikat ve kurtarma adımlarını tanımlar.

## 2. Geri Dönüş (Rollback) İlkeleri
1. **Önce Özellik Kapatma (Feature Flag Off)**: Bir hata veya regresyon durumunda öncelikle ilgili özellik tenant bazında veya global olarak kapatılır; veri tabanını yıkıcı şekilde silen geri migrationlar (`down()`) otomatik olarak çalıştırılmaz.
2. **Geriye Uyumlu Şema (Expand / Contract)**: Yeni sütun ve tablolar nullable veya default değerlerle eklenir; eski kod yeni şemayla hatasız çalışır.
3. **Uygulama Sürümüne Geri Dönüş**: Sürüm geri çekilirken veritabanı yedeğine ancak veri tabanı bozulması (corruption) veya kurtarılamaz veri hatası durumunda dönülür.

## 3. Yedek Alma ve Doğrulama
- **Otomatik Yedekleme Komutu**: `php bin/console backup`
- **Yedek Doğrulama ve Parity Testi**: `php bin/console backup:verify`
- Otomatik yedekleme işlemi SQL dump alır, geçici izole bellek veritabanında geri yükler, satır ve tablo sayılarını karşılaştırır (parity check) ve yalnızca %100 eşleşme sağlandığında yedeği geçerli kabul eder.

## 4. Geri Yükleme Adımları
1. Uygulama bakım moduna alınır (`php bin/console maintenance:enable`).
2. Hedef MariaDB sunucusunda en son doğrulanmış yedek dosyası tespit edilir.
3. Yedek dosyası geri yüklenir: `mysql -u $DB_USER -p$DB_PASS $DB_NAME < storage/backups/latest.sql`.
4. Migration durumları incelenir: `php bin/console db:schema:inspect`.
5. Önbellek ve rota kayıtları temizlenir: `php bin/console cache:clear && php bin/console route:clear`.
6. Smoke testler koşturulur (sağlık kontrolü `/healthz`, ana sayfa, giriş, akış).
7. Bakım modu kapatılır (`php bin/console maintenance:disable`).
