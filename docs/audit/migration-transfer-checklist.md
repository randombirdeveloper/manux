# Veritabanı Geçiş ve Bakım Penceresi Kontrol Listesi (Checklist)

Bu kontrol listesi; üretim ortamında SQLite ve MariaDB sürücüleri arasında planlı ve sıfır veri kaybı garantili geçiş (cutover) adımlarını tanımlar.

## 1. Bakım Penceresi Öncesi Hazırlık
- [ ] Bakım saati ve süresi (maksimum 15 dakika) duyuruldu.
- [ ] Hedef veritabanı erişimi, kullanıcı yetkileri ve kota limitleri test edildi.
- [ ] CLI ortamında PHP 8.3+ ve gerekli PDO uzantılarının (`pdo_mysql`, `pdo_sqlite`) aktif olduğu doğrulandı.
- [ ] `php bin/console db:transfer --dry-run` çalıştırılarak kaynak tablo ve satır sayıları kontrol edildi.

## 2. Bakım Penceresi İcra Adımları

### Adım 1: Yazmaları Durdur (Maintenance Mode)
Kullanıcı isteklerinin veri tabanına yazmasını engelle:
```bash
php bin/console maintenance:enable
```
- [ ] HTTP isteklerinin 503 Service Unavailable / Bakım Ekranı döndüğü doğrulandı.
- [ ] Kuyruk işleyicileri durduruldu (`systemctl stop forumm-worker` veya `pkill -f queue:work`).

### Adım 2: Kaynak Yedekleme ve Doğrulama
Mevcut çalışan veritabanının yedeğini al ve gölge örnek üzerinde test et:
```bash
php bin/console backup:run
php bin/console backup:verify
```
- [ ] Sıkıştırılmış `.sql.gz` yedeği `storage/backups/` altında oluşturuldu.
- [ ] Parite doğrulaması %100 başarılı oldu (`backup:verify` exit code: 0).

### Adım 3: Hedef Veritabanında Migrasyonları Hazırla
Hedef veritabanının şemasını oluştur:
```bash
php bin/console db:migrate
```
- [ ] 129 adet migrasyon hedef veritabanında hatasız tamamlandı.

### Adım 4: Veri Aktarımını Başlat (Transfer)
Verileri batch'ler halinde ve yabancı anahtar izolasyonu ile hedef veritabanına aktar:
```bash
php bin/console db:transfer --from=sqlite --to=mariadb
```
- [ ] Tüm tablolar başarıyla kopyalandı.
- [ ] Veri bütünlüğü ve SHA-256 sağlama toplamı eşleşti (`DataIntegrityVerifier: 100% parity`).
- [ ] Geri dönüş manifesti `storage/database_transfer_rollback.json` oluşturuldu.

### Adım 5: Kanonik Sürücü Değişimi (`.env`)
Uygulamanın aktif veritabanı sürücüsünü güncelle:
```env
DB_DRIVER=mariadb
# DB_CONNECTION geriye dönük uyumluluk aliası olarak kalabilir veya kaldırılabilir
```
- [ ] Yapılandırma ve konteyner önbelleğini temizle:
```bash
php bin/console config:clear
php bin/console container:clear
```

### Adım 6: Sağlık ve Duman Testi (Health & Smoke Checks)
Uygulamanın yeni sürücü üzerinden sorunsuz çalıştığını doğrula:
```bash
php bin/console doctor
php bin/console routes:verify
curl -s -f http://127.0.0.1/api/v1/health | jq .
```
- [ ] Sistem tanılama raporu yeşil (`doctor: PASS`).
- [ ] Route drift kontrolü temiz (`routes:verify: PASS`).
- [ ] HTTP /health endpoint 200 OK yanıtı döndü.

### Adım 7: Bakım Modunu Kapat
Sistemi genel erişime yeniden aç:
```bash
php bin/console maintenance:disable
systemctl start forumm-worker
```
- [ ] Web arayüzü ve API normal çalışmaya başladı.
- [ ] Kuyruk işleyicileri çalışıyor.

---

## 3. Acil Durum Geri Dönüş Prosedürü (Rollback Plan)
Aktarım veya doğrulama aşamasında herhangi bir uyuşmazlık tespit edilirse:
1. `DB_DRIVER` ortam değişkenini eski sürücüye geri çevir (`DB_DRIVER=sqlite`).
2. Gerekirse son yedeği geri yükle:
```bash
php bin/restore.php storage/backups/latest-backup.sql.gz
```
3. Önbelleği temizle: `php bin/console config:clear`.
4. Bakım modunu kapat: `php bin/console maintenance:disable`.
5. Olay kaydını ve hata çıktısını incele.
