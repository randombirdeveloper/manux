> Son güncelleme: 2026-09-01

# Manux Proje Hafızası — Başlangıç İndeksi

Bu klasör, yeni bir oturumda repository'yi baştan taramadan bağlam kazanmak için kanonik başlangıç noktasıdır. Snapshot commit'i ve dosya hashleri `18-source-manifest.md` içindedir. Kaynak kod yalnız hash'i değişmiş dosya için veya hafızada cevabı olmayan dar bir ayrıntı için açılmalıdır.

## Yeni oturum okuma sırası

1. `00-overview.md`: ürün, teknoloji, entrypoint, komut ve ortam özeti.
2. `CHANGELOG.md`: hafızanın hangi snapshot'a kadar güncel olduğu.
3. Yapılacak işe göre aşağıdaki konu dosyası.
4. Değişiklik yapılacaksa `18-source-manifest.md` ve `git diff --name-only` ile gerçek delta.
5. İlgili sınıf için `12-class-relationships.md`; public API için `13-code-index.md`; doğrulama için `14-test-index.md`.

## Dosya kataloğu

| Dosya | Ne zaman okunur | İçerik |
|---|---|---|
| `00-overview.md` | Her oturum başında | Amaç, stack, giriş noktaları, komutlar, env |
| `01-folder-structure.md` | Dosya ararken | 3-4 seviye klasör ağacı ve konvansiyonlar |
| `02-modules-and-classes.md` | Mimari yön bulmada | Kritik modül ve sınıfların sorumluluk özeti |
| `03-functions.md` | Global helper değişikliğinde | `app/helpers.php` fonksiyon sözleşmeleri |
| `04-features.md` | Ürün özelliği çalışmasında | İşlev → modül/dosya eşlemesi |
| `05-plugins-integrations.md` | Harici servis/eklenti işinde | MariaDB, Redis, Meilisearch, Mercure, S3, mail, OAuth vb. |
| `06-testcases.md` | Test stratejisinde | Suite özeti, komut ve son baseline |
| `07-dependencies.md` | Upgrade/build işinde | Composer/NPM/Docker bağımlılıkları ve riskler |
| `08-runtime-and-routing.md` | HTTP/API/admin rota işinde | Bootstrap, middleware sırası, provider'lar ve 295 rota |
| `09-domain-data-cqrs.md` | Domain/CQRS/migration işinde | Entity alanları, command/query ve migration geçmişi |
| `10-infrastructure-and-operations.md` | Deploy/queue/cache/CLI işinde | Adapter bağları, config, job, komut ve konteyner topolojisi |
| `11-extensions-and-presentation.md` | Plugin/tema/frontend işinde | Plugin sınıfları, tüm tema/template/asset yolları |
| `12-class-relationships.md` | Kod etkisi analizinde | 713 tip için miras, import, constructor ve tüm görünürlükte metotlar |
| `13-code-index.md` | Hızlı sembol aramada | Tüm named type → kesin dosya → public metot indeksi |
| `14-test-index.md` | Test seçerken | 233 test dosyası ve 905 test case yüzeyinin metotları |
| `15-database-schema.md` | DB/repository işinde | 64 migration sonrası 52 tablo, 14 indeks ve ORM metadata |
| `16-workflows-and-impact-map.md` | Özelliği uçtan uca anlamada | Request→controller→service→DB/queue→view/test akışları |
| `17-known-risks-and-invariants.md` | Her değişiklik öncesi | Mimari ayrışmalar, güvenlik/DB/i18n invariantları, test sorunları |
| `18-source-manifest.md` | Güncelleme tespitinde | 1.319 dosyanın boyut ve SHA-256 snapshot'ı |
| `19-contracts-settings-and-glossary.md` | Sabit contract ararken | Ayar, permission, hook, enum, exception, i18n ve alan terimleri |
| `CHANGELOG.md` | Güncellik kontrolünde | Hafıza oluşturma/güncelleme geçmişi |

## Göreve göre en kısa okuma yolu

| Görev | Önce okunacaklar |
|---|---|
| Yeni forum özelliği | `04` → `16` → `12` → `14` |
| Controller/API değişikliği | `08` → `12` → `17` → `14` |
| Entity/migration değişikliği | `09` → `15` → `12` → `17` |
| Plugin geliştirme | `05` → `11` → `08` → `12` |
| Tema/UI değişikliği | `11` → `16` → `14` |
| Güvenlik/RBAC | `08` → `16` → `17` → ilgili security testleri |
| Ayar/permission/enum/hook | `19` → `12` → ilgili rota/test indeksi |
| Queue/outbox/webhook | `10` → `16` → `12` → `14` |
| Deploy/konfigürasyon | `00` → `07` → `10` → `17` |
| Hata teşhisi | `16` akışı → `12` bağımlılıkları → `14` testleri → dar kaynak dosyası |

## Güncellik protokolü

- Önce `git status --short` ve `git diff --name-only` alın.
- Commit dışı uzun yaşayan değişikliklerde manifest SHA-256 karşılaştırması kullanın.
- Değişmeyen kaynakları yeniden okumayın; ilişkili dosyaları `12` ve `16` üzerinden bulun.
- Yeni/silinen route, class, migration, template ve test indekslerini ilgili dosyada güncelleyin.
- Her değişiklikten sonra `CHANGELOG.md` ve `18-source-manifest.md` güncellenmelidir.
- Hafızadaki sayı ile canlı envanter farklıysa canlı envanter doğrudur; farkı yeni changelog kaydıyla açıklayın.
