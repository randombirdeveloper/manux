> Son güncelleme: 2026-09-01

# Bağımsız Fonksiyonlar

Sınıf dışındaki anlamlı fonksiyonların tamamı `app/helpers.php` içindedir; diğer PHP kaynaklarında top-level fonksiyon bulunmadı. Eklenti/tema şablonlarındaki kısa render blokları bu indeksin dışındadır.

| Fonksiyon | Amaç |
|---|---|
| `app(?string $abstract = null) -> mixed` | Global Container veya ondan çözülmüş servisi döndürür. |
| `__(string $key, array $replace = [], ?string $locale = null) -> string` | Çeviri anahtarını `Translator` ile çözer; container yoksa fallback kullanır. |
| `trans(...) -> string`, `trans_choice(...) -> string` | `__` için eşdeğer ve çoğul çeviri yardımcısıdır. |
| `site_url(string $path = '') -> string`, `url(...) -> string` | Ayarlardaki site URL'sinden mutlak URL üretir. |
| `asset(string $path) -> string`, `asset_integrity(string $path) -> string` | `AssetManifest` üzerinden üretilmiş asset URL/SRI değeri verir. |
| `theme_asset(string $path, string $theme = 'default') -> string` | Tema asset URL'si üretir. |
| `admin_prefix() -> string`, `admin_url(string $path = '') -> string` | Ayarlanabilir admin rota önekini ve URL'sini üretir. |
| `route(string $name, array $params = [], ?string $locale = null) -> string` | Registry'den API veya lokalize web route URL'sini üretir; bilinmeyen ad için hata verir. |
| `render_stat_card(...) -> string`, `renderStatCard(...) -> string` | Yönetim paneli istatistik kartı HTML'sini render eder; ikinci fonksiyon uyumluluk takma adıdır. |
| `config(?string $key = null, mixed $default = null) -> mixed` | `App\\Core\\Config` değerini döndürür. |
| `social_links() -> array`, `render_social_links(string $variant = 'footer') -> string` | Aktif SocialMediaPlugin ayarlarını biçimlendirir/render eder. |
| `confirmation_dataset(string $endpoint, string $method = 'POST') -> string` | İstemci onay aksiyonları için CSRF içeren HTML data attribute'ları üretir. |
| `plugin_active(string $nameOrSlug) -> bool`, `plugin_url(...) -> ?string`, `plugin_link(...) -> string` | Eklenti durumunu ve eklentiye bağlı linkleri üretir. |
| `render_plugin_hook(string $hookName, mixed ...$args) -> string` | Tema hook çıktısını render eder. |
| `render_slot(string $slotName, array $context = []) -> string`, `register_slot(...) -> void` | Slot tabanlı komponentleri render/kaydeder. |
| `csrf_field() -> string` | CSRF token içeren hidden form alanını üretir. |

Not: `route()` ve URL yardımcıları rota/çeviri değişikliğinden en çok etkilenen ortak noktadır; rota registry güncellendiğinde bu dosya ve ilgili testler gözden geçirilmelidir.
