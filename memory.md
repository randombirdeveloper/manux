# memory.md — Kapsamlı Proje Hafızası ve Kanonik İndeks

Bu dosya, **Manux** projesindeki **tüm dosyaların tam yollarını, mimari sorumluluklarını, sınıflarını, arayüzlerini, `BackedEnum` sabitlerini, bağımlılıklarını, metot imzalarını, veritabanı tablolarını, HTTP rotalarını, CLI komutlarını, Twig V5 şablonlarını, frontend varlıklarını, çeviri sözlüklerini ve testlerini** modüler bölümler halinde organize eden **Kanonik Proje Hafızası Giriş Kapısı**dır.

> **ZORUNLU KURAL ([`AGENTS.md`](AGENTS.md) & [`docs/agents/`](docs/agents/))**: Her yapay zeka ajanı herhangi bir işleme, dosya aramasına veya kod değişikliğine başlamadan önce bu fihriste ve ilgili modüler hafıza dokümanlarına bakmak zorundadır. Projeyi her seferinde baştan sona taramak yasaktır; hangi dosyanın ne işe yaradığı, hangi modülde/katmanda bulunduğu ve hangi metotlara/sabitlere sahip olduğu doğrudan bu hafızadan tespit edilmelidir.

---

## 📑 Modüler Hafıza Bölümleri (`docs/memory/`)

Aşağıda projenin 13 ana modüler hafıza dosyası ve içerdikleri sorumluluk alanları yer almaktadır:

1. **[01. Sistem Mimarisi, Runtime Akışı ve Kalite Kapıları](docs/memory/01_architecture.md)**
   - Teknoloji yığını (PHP 8.3+, MariaDB 11.4+, SQLite, Redis, Meilisearch, Mercure), mimari desenler (Hexagonal Ports & Adapters, Modüler DDD, CQRS, Outbox), PSR-15 yaşam döngüsü, CI kalite kapıları.

2. **[02. Kök Dizin, Yapılandırma (`config/`), Bootstrap ve CLI](docs/memory/02_config_cli.md)**
   - Kök dizin dosyaları (`composer.json`, `Makefile`, `phpstan.neon`, `phpunit.xml` vb.), `config/*.php` yapılandırma haritası, `bootstrap/app.php` ve `bin/console` / `scripts/*` araçları.

3. **[03. Global Yardımcı Fonksiyonlar (`app/helpers.php` ve `app/Support/Helpers/`)](docs/memory/03_helpers.md)**
   - `route_path()`, `__trans()`, `csrf_token()`, `app()`, `event()`, `sanitize()`, `e()`, `slugify()` gibi tüm global fonksiyonların imzaları ve kullanım kuralları.

4. **[04. `BackedEnum` Kataloğu](docs/memory/04_backed_enums.md)**
   - String ve int sabitler yerine kullanılması zorunlu olan tüm PHP 8.3+ BackedEnum tanımları (UserRole, UserStatus, ThreadStatus, ModerationAction, CacheDriver, ThemeEngine vb.).

5. **[05. `framework/` Çekirdek Motoru (`Framework\*`)](docs/memory/05_framework_core.md)**
   - Sıfır bağımlılıklı framework mikro-çekirdeği: Container, EventDispatcher, Router, Pipeline, BootCoordinator, Manifest V3/V4 Parser ve Extension Engine.

6. **[06. Modüler DDD Katmanı (`app/Modules/*`)](docs/memory/06_modules_ddd.md)**
   - 9 Bounded Context modülü: Discovery, Engagement, Gamification, Moderation, IdentityAccess, Personalization, Monetization, Communication, Analytics. Domain entity, value object, repository ve port tanımları.

7. **[07. `app/` Çekirdek ve Altyapı Katmanları](docs/memory/07_app_core_infrastructure.md)**
   - Modül dışı altyapı servisleri: Auth, CQRS (Command/Query/Event Bus), Database (ORM, QueryBuilder, MemoryPdo), Http (Controllers, Middleware), Logging, Mail, Privacy, Realtime, Resilience, Security, Seo, Storage.

8. **[08. Eklenti Ekosistemi (`app/Plugins/*`, `extensions/*`, `services/marketplace/*`)](docs/memory/08_plugins_ecosystem.md)**
   - 66+ yerleşik ve platform eklentisi (Blog, Mention, Attachment, ContentShield, Analytics, Kitsu vb.), plugin servis sağlayıcıları, extension manifestleri ve marketplace mikroservisi.

9. **[09. Veritabanı Şeması, ORM Metadata ve Migrasyonlar (`database/migrations/`)](docs/memory/09_database_schema_migrations.md)**
   - Tüm tablolar, sütunlar, indeksler, foreign key ilişkileri, migrasyon dosyaları (`database/migrations/`) ve seeder yapıları.

10. **[10. HTTP Rota Kataloğu ve CLI Komut Haritası](docs/memory/10_routes_commands.md)**
    - 652 Web ve API rotası (`routes.manifest.json`), yetki matrisi, `CoreCommandMap` konsol komutları ve imza detayları.

11. **[11. Tema, Twig V5 Şablonları ve Frontend Varlıkları (`themes/`, `resources/`, `public/`)](docs/memory/11_themes_twig_frontend.md)**
    - Default tema hiyerarşisi (`themes/default`), Twig V5 bileşenleri, Vite varlıkları, CSS/JS mimarisi (HTMX 4.0, View Transitions, TipTap).

12. **[12. Çoklu Dil (i18n) Sözlük Envanteri (`lang/`)](docs/memory/12_i18n_dictionaries.md)**
    - `en`, `tr`, `de` dil sözlükleri (`auth`, `admin`, `errors`, `forum`, `validation`, `messages`), modül ve eklenti yerelleştirme envanteri.

13. **[13. Test Paketi Envanteri (`tests/`)](docs/memory/13_test_suite_inventory.md)**
    - Architecture, Unit, Feature, Integration, Performance ve Regression testlerinin tam listesi ve doğrulama hedefleri.
