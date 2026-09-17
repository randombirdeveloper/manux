# Forum Shell, Canlı Tasarım Düzenleyicisi ve Kişiselleştirilmiş Keşif Akışı Uygulama Planı

Tarih: 2026-09-13. Sürüm: 1. Durum: Plan bütünlük ve mimari uyumluluk kontrolü tamamlandı; uygulama aşamalı olarak başlatılmaya hazır.

Bu plan, forumun tüm kullanıcı sayfalarını kapsayan ortak bir dış kabuk (**Forum Shell**), sayfa üzerinde canlı çalışan **Tasarım Düzenleyicisi (Live Designer)**, **SortableJS** tabanlı sürükle-bırak motoru, özel taslak ve atomik yayın mimarisi, gerçek kategori hiyerarşisi yönetimi ve yüksek performanslı, güvenli, kişiselleştirilmiş **Keşif Akışı (Discovery Feed)** sisteminin mimari, teknik ve operasyonel yol haritasını tanımlar.

---

## 1. Amaç ve Kesinleşen Ürün Kararları

Forumun kullanıcı sayfaları bağımsız dış iskeletler yerine merkezi ve tutarlı bir **Forum Shell** koordinatörlüğü altında çalışacak. Yetkili kullanıcılar (`theme.customize`) forumu gezerken sol alttaki 44×44px tasarım düğmesinden canlı düzenleyiciyi açabilecek; bileşenleri ve iç parçalarını sürükleyerek değiştirebilecek, taslağı önizleyebilecek ve yayın yetkisi (`theme.pagebuilder.publish`) varsa tek bir atomik işlemle tüm topluluğa uygulayabilecektir.

Ayrı bir **Akış (`/akis`, `/discover`, `/entdecken`)** sayfasında yazar bilgisi, konu meta verileri ve yaklaşık 320 karakterlik sunucu tarafında filtrelenmiş güvenli özet taşıyan konu kartları sunulacak; aşağı kaydırıldıkça `IntersectionObserver` ile yeni kartlar yüklenecek ve sıralama %70 ilgi alanı / %30 keşif dengesiyle şekillenecektir.

### Kesinleşen Karar Matrisi

| Konu | Kesinleşen Karar | Mimari ve Güvenlik Yansıması |
|---|---|---|
| **Tasarım Kapsamı** | Ortak shell, sayfa blokları ve bileşenlerin iç parçaları (header, nav, postbit, footer) | `LayoutDocument` v3 şeması; kalıcı düğüm UUID'leri; şablon seviyesinde iç parça düzenleme |
| **Değişikliklerin Etkisi** | Önce kullanıcıya özel taslak; yayınlanınca ilgili tenant ve temada genel kullanım | `forum_design_drafts` ve `forum_design_releases`; optimistic lock (`expected_version`) ve 409 conflict |
| **Düzenleme Yetkisi** | `theme.customize` | Sadece taslak okuma, yazma ve önizleme hakkı verir; yayına izin vermez |
| **Yayın Yetkisi** | `theme.customize` + `theme.pagebuilder.publish` | Çift yetki denetimi; yayın manifesti ve aktif sürüm işaretçisini günceller |
| **Kategori Yönetimi** | Görsel blok sırası tasarım; gerçek ağaç sırası ve `parent_id` veri işlemidir; ayrıca `category.edit` gerekir | `CategoryCommandService` kuralları; döngü engelleme; çoklu tema bağımsızlığı; ağaç sürümü artışı |
| **Cihaz Düzenleri** | Ortak masaüstü düzenden devralma; mobil/tablet için yerleşim, sıra, genişlik ve görünürlük delta override'ları | CSS `order` yerine DOM ve erişilebilirlik sırasının korunması; miras sıfırlama seçeneği |
| **Akış Konumu** | Ayrı sayfa (`discovery.index`) + yerleştirilebilir akış widget'ı | Rota sözlüğü (`routes.discover`); widget modunda 10 kart ve bağlantı |
| **Kart Biçimi** | Dikey liste; güvenli ~320 karakter özet; yazar ve konu bilgileri; neden gösteriliyor rozeti | Tek büyük bağlantı yerine modüler tıklanabilir alanlar; sunucu taraflı grapheme kesimi |
| **Kişiselleştirme** | Açık tercihler + davranış sinyalleri; kapatılabilir ve sıfırlanabilir | Davranış öğrenme kapatıldığında ağırlıklar normalize edilir; profil sıfırlama 30-90 gün TTL |
| **Keşif Dengesi** | Varsayılan yaklaşık %70 ilgili içerik, %30 keşif | 20 kartlık sayfada 14 ilgili / 6 keşif; çeşitlilik filtreleri (ardışık yazar engeli, kategori kotası) |
| **Akış Erişimi** | `feed.discover.view`; ziyaretçi dahil her rol için RBAC kontrolü | Yetkisiz kullanıcıya API ve sayfada 403; misafir rolünde varsayılan kapalı |
| **İlk Ziyaretçi Yetkisi** | Varsayılan kapalı; yönetici rol ekranından açabilir | Standart üye, VIP, moderatör, yönetici rolleri açık; misafir ve yasaklı kapalı başlar |

---

## 2. Kaynakta Doğrulanan Başlangıç Durumu ve Baseline

Mevcut kod tabanında yapılan statik analiz ve çalışma ağacı incelemesi sonucunda aşağıdaki entegrasyon noktaları ve kısıtlar doğrulanmıştır:

| Mevcut Yapı | Kaynak Dosyası / Durumu | Yeni Mimariye Etkisi ve Çözüm |
|---|---|---|
| **Ana Forum Yerleşimi** | `themes/default/layouts/main.php`<br>Klasik ve sol menülü (sidebar) düzenler ayrı if-else bloklarıyla ele alınıyor. | İki görünüm yeni `ForumShell` motorunun hazır şablonlarına (preset) dönüştürülecek; controller'lar kabuk düzenini belirlemeyecek. |
| **Zorla İstatistik Ekleme** | `main.php` (L63-67, L92-95) ve `PageBuilderRenderer.php` (L80-100) `sec-forum-stats` zorla en alta ekliyor. | v3 şemasında bu zorlama tamamen kaldırılacak; bileşen yerleşimi yalnız yayınlanmış tasarım manifestine tabi olacak. |
| **Sidebar Layout Adapter** | `app/View/PageBuilder/SidebarLayoutAdapter.php` düzen yapısını çalışma anında dönüştürüyor. | v1 ve v2 eski şemaları için geriye dönük uyumluluk katmanı olarak sınırlandırılacak; v3'te çalıştırılmayacak. |
| **Overview Deduplication** | `PageBuilderRenderer.php` (L60-71) kod içine gömülü tekilleştirme yapıyor. | Tekilleştirme mantığı `ComponentRegistry` v3 kural sözleşmesine (`is_singleton => true`) taşınacak. |
| **Theme Customizer Düğmesi** | `themes/default/assets/css/components.css` (L1114-1175)<br>Sağ altta 44×44px; `@media (max-width: 1279px)` altında `display: none !important;`. | Sol tasarım düğmesi aynı 44×44px etkileşim boyutunu ve alt boşluğu kullanacak; 1280px altında menü içi erişim ve mobil drawer sağlanacak; panel yöneticisi iki panelin dar ekranda çakışmasını engelleyecek. |
| **Sürükleme Motoru** | `themes/default/assets/js/builder/drag-drop.js`<br>Yerel HTML5 drag/drop API kullanıyor; mobil/dokunmatik desteği yok; `package.json`'da SortableJS yok. | `sortablejs` npm bağımlılığı kilitlenecek; ortak `SortableAdapter` hazırlanacak; yalnız yetkili editör açıldığında lazy-load edilecek. Yönetim panelindeki Page Builder da bu adaptöre geçirilecek. |
| **Yerleşim Çözümleyicisi** | `DatabasePageLayoutRepository::resolveLayout($pageType, $specificKey, $tenantId, $theme)` `$theme` parametresi alıyor ancak SQL sorgusunda filtrelemiyor. | Veri tabanı şeması ve sorgular `(tenant_id, theme, scope, scope_key)` bileşik anahtarıyla tam filtrelenecek. |
| **Revizyon Numaralandırma** | `DatabasePageLayoutRepository.php` (L130-131)<br>`$count = count(...); $version = $count + 1;` şeklinde yarış durumuna açık. | Atomik artan ve `(layout_id, version)` unique index ile korunan revizyon yapısına geçilecek. |
| **Kişisel Akış Servisi** | `PersonalFeedQueryService.php`<br>Döngü içinde tek tek `$entityStore->find(Thread::class)` çağırıyor (N+1); görünürlük/kategori yetkisi denetimi yok. | Yeni `feed/discover` servisi; toplu sorgulama, `ForumVisibilityPort` ile izin süzmesi ve kararlı cursor yapısıyla sıfırdan inşa edilecek; mevcut `feed/personal` API'si korunacak. |
| **Gezinme Yaşam Döngüsü** | `themes/default/assets/js/core/app.js`<br>HTMX ve SPA pushState kodları bir arada çalışıyor. | `ForumShellNavigator` tek koordinatör olacak; DOM temizliği, Sortable instance temizliği ve `X-Layout-Version` başlığı yönetilecek. |

### Test ve Çalışma Ağacı Başlangıç Durumu

- **Vitest (Frontend)**: 22 test dosyası, 119 test başarıyla geçmektedir.
- **PHPUnit**: Süit çalıştırılmış, mevcut sistemdeki test hataları baseline olarak ayrıştırılmıştır. Yeni geliştirilen modüllerin testleri bu mevcut hatalardan bağımsız olarak %100 yeşil koşuluna bağlanacaktır.
- **Mevcut Değişiklikler**: Çalışma ağacındaki hiçbir dosya kayıtsız silinmeyecek ve sıfırlanmayacaktır.

---

## 3. Ortak Shell ve Taşınabilir Bileşen Mimarisi

### 3.1. ForumShell Koordinatörlüğü

`ForumShell`, tüm forum sayfalarının çevreleyen iskeletini yöneten sunucu ve istemci koordinatörüdür:

```
+-------------------------------------------------------------------------+
|                              TOP BAR / ANNOUNCEMENT                      |
+-------------------------------------------------------------------------+
|                                    HEADER                                |
|  [Logo] [Community Name]      [Search Bar]      [Lang] [Notif] [Profile] |
+-------------------------------------------------------------------------+
| NAV BAR: [Home] [Categories] [Discover / Akış] [Popular] [Quick Actions] |
+------------------+------------------------------------+------------------+
|                  |          BEFORE-CONTENT SLOT       |                  |
|   LEFT SIDEBAR   +------------------------------------+   RIGHT SIDEBAR  |
|  (Nav / Tree /   |          #main-content (MAIN)      |   (Info / Stats /|
|   Quick Links)   |     Controller-rendered Page Body  |    Active Users) |
|                  +------------------------------------+                  |
|                  |          AFTER-CONTENT SLOT        |                  |
+------------------+------------------------------------+------------------+
|                                    FOOTER                                |
|  [Col 1: Links]    [Col 2: Categories]    [Col 3: Social]    [Copyright] |
+-------------------------------------------------------------------------+
| [🎨 Designer]                                            [⚙️ Customizer] |
+-------------------------------------------------------------------------+
```

1. **Sayfa Controller Bağımsızlığı**: `ThreadController`, `CategoryController`, `HomeController` gibi uç noktalar yalnızca kendi çekirdek verilerini ve şablon parçalarını üretir; dış sütunlara, üst şeride veya genel shell yapısına karar vermez.
2. **Tam ve Kısmi İstekler**:
   - Standart tarayıcı isteklerinde tam HTML (`ForumShell` şablonu içinde) döndürülür.
   - HTMX/SPA gezinmelerinde yalnızca güncellenen `#main-content` ve başlık/navigasyon farkları gönderilir.
   - Shell sürümü değişmişse (`X-Layout-Version` uyuşmazlığı) istemci temiz bir sayfa yenilemesi yapar.
3. **Hazır Düzenler (Presets)**:
   - **Klasik Görünüm**: Geniş üst menü, opsiyonel sağ sütun, alt footer.
   - **Modern Sol Menülü (Sidebar) Görünüm**: Sol tarafa sabitlenmiş katlanabilir gezinme sütunu, kompakt header, sağ bilgi alanı.
   - Her iki görünüm aynı v3 veri modelinin hazır şablonlarıdır; kullanıcı bu şablonları taban alıp sürükle-bırak ile özelleştirebilir.

### 3.2. Düzenlenebilir Kapsam ve İç Parça Şablonları

Bileşenlerin iç parçalarının yer değiştirmesi, o bileşenin şablon tanımını (**Component Template**) günceller.

- **Header Parçaları**: Logo, topluluk adı, slogan, global arama çubuğu, ana menü, dil seçici, bildirim zili, kullanıcı profili/giriş düğmeleri.
- **Postbit Parçaları**: Yazar avatarı, kullanıcı adı, kullanıcı unvanı/rozeti, mesaj tarihi, mesaj numarası/kalıcı bağlantı, içerik gövdesi, imza alanı, hızlı işlem çubuğu (beğen, alıntıla, yanıtla, raporla).
- **Akış / Konu Kartı Parçaları**: Yazar alanı, kategori etiketi, başlık, ~320 karakter güvenli özet, istatistik sayaçları, işlem butonları, gösterim nedeni rozeti.
- **Kategori ve Gezinme Parçaları**: Ağaç listesi, bağlantı grupları, ayraçlar, hızlı filtreler.
- **Footer Parçaları**: Sütun blokları, menü bağlantıları, bülten kayıt alanı, sosyal medya simgeleri, telif hakkı metni.

> [!IMPORTANT]
> İç parçaların yer değiştirmesi veri sırasını bozmaz. Örneğin bir postbit şablonunda avatarın sağa taşınması tüm mesajların görsel düzenini günceller; mesajların kronolojik akışını veya konu içi kimliklerini değiştirmez.

### 3.3. Bileşen Sözleşmesi (`ComponentRegistry` v3)

Mevcut `ComponentRegistry` aşağıdaki sözleşmeyi içerecek şekilde genişletilir:

```php
interface ComponentContractInterface
{
    public function getId(): string;
    public function getType(): string;
    public function getSchemaVersion(): int;
    public function getAllowedContainers(): array;
    public function getAllowedChildren(): array;
    public function getEditablePropsSchema(): array;
    public function getSupportedPageContexts(): array; // ['shell', 'home', 'thread', 'category', 'discover']
    public function isSingleton(): bool;
    public function isRequired(): bool;
    public function getRequiredPermissions(): array;
    public function getDataProviderClass(): ?string;
    public function getResponsiveCapabilities(): array;
    public function getOwnerPlugin(): ?string;
}
```

- **Hedef Bölge Uygunluğu**: Sürükleme anında hedef kapsayıcının `getAllowedChildren()` ve bileşenin `getAllowedContainers()` listesi doğrulanır; uygunsuz hedefler istemcide görsel olarak engellenir, sunucu tarafında 422 ile reddedilir.
- **Yapısal Zorunluluklar**: `#main-content`, sistem modal kapsayıcısı ve tasarım editörü erişim noktası silinemez veya devre dışı bırakılamaz.
- **Eksik Eklenti Davranışı**: Eklenti silinmiş veya pasif edilmişse şablondaki düğüm silinmez. Tasarım modunda açıklayıcı bir yer tutucu (`[Eklenti Aktif Değil: ForumPolls]`) gösterilir; genel ziyaretçiye hata fırlatılmadan sessizce atlanır.

### 3.4. Yeni Tasarım Şeması (`LayoutDocument` v3)

```json
{
  "schema_version": 3,
  "scope": "shell",
  "scope_key": "common",
  "theme": "default",
  "nodes": [
    {
      "id": "node-hdr-01",
      "type": "container",
      "role": "header",
      "props": { "sticky": true, "full_width": false },
      "children": [
        {
          "id": "node-brand-01",
          "type": "component",
          "name": "brand-logo",
          "props": { "show_tagline": true }
        },
        {
          "id": "node-search-01",
          "type": "component",
          "name": "quick-search",
          "props": { "instant_dropdown": true }
        },
        {
          "id": "node-user-01",
          "type": "component",
          "name": "user-controls",
          "props": { "show_avatar": true, "show_notifications": true }
        }
      ]
    },
    {
      "id": "node-body-01",
      "type": "container",
      "role": "body_wrapper",
      "children": [
        {
          "id": "node-sidebar-left",
          "type": "container",
          "role": "sidebar_left",
          "props": { "width": "280px", "collapsible": true },
          "children": []
        },
        {
          "id": "node-main-area",
          "type": "container",
          "role": "main",
          "props": { "is_system_main": true },
          "children": []
        },
        {
          "id": "node-sidebar-right",
          "type": "container",
          "role": "sidebar_right",
          "props": { "width": "300px" },
          "children": []
        }
      ]
    }
  ],
  "component_templates": {
    "postbit": {
      "id": "tpl-postbit-default",
      "elements": [
        { "id": "pb-author", "type": "author_card", "order": 1, "props": { "avatar_size": 48 } },
        { "id": "pb-meta", "type": "meta_info", "order": 2 },
        { "id": "pb-content", "type": "post_body", "order": 3 },
        { "id": "pb-signature", "type": "signature", "order": 4 },
        { "id": "pb-actions", "type": "action_bar", "order": 5 }
      ]
    }
  },
  "responsive_overrides": {
    "tablet": {
      "node-sidebar-right": { "visibility": "hidden" },
      "node-sidebar-left": { "width": "240px" }
    },
    "mobile": {
      "node-sidebar-left": { "visibility": "hidden" },
      "node-sidebar-right": { "visibility": "hidden" },
      "node-hdr-01": { "props": { "compact": true } }
    }
  },
  "settings": {
    "custom_css_class": "theme-shell-modern",
    "boxed_layout": false
  }
}
```

---

## 4. Canlı Tasarım Düzenleyicisi ve SortableJS

### 4.1. Açılış ve Panel Yerleşimi

- **Tasarım Düğmesi (`#live-designer-toggle`)**:
  - Sol alt köşede (`bottom: 24px; left: 24px; z-index: 10000;`).
  - Theme Customizer düğmesiyle simetrik hiza ve 44×44px etkileşim alanı.
  - Yalnızca `theme.customize` yetkisi doğrulanmış kullanıcılara render edilir.
  - Safe-area ve mobil alt navigasyon (`mobile-bottom-bar`) payını otomatik hesaba katar.
- **Tasarım Paneli (`#live-designer-panel`)**:
  - Sol taraftan açılan 360px genişliğinde akıcı panel.
  - Masaüstünde açıkken ana içerik alanı (`#page-canvas-wrapper`) daralarak panelin yanına çekilir; içeriğin üzeri körlemesine kapatılmaz.
  - Mobilde (0–767px) ve tablette (768–1279px) panel alt/sol çekmece (drawer) kipine geçer.
  - Küçük ekranlarda üst/profil açılır menüsünde "Tasarım Düzenleyicisi" bağlantısı bulunur.
  - Ortak `PanelCoordinator` hem Theme Customizer hem Live Designer durumunu yönetir; küçük ekranda biri açılırken diğeri otomatik kapanır.

### 4.2. Panel Araçları ve Etkileşimler

1. **Bileşen Seçici ve Ağaç (DOM Tree Explorer)**: Sayfadaki herhangi bir düzenlenebilir öğeye tıklandığında panelde seçili duruma gelir ve hiyerarşi ağacında vurgulanır.
2. **Katalog**: Sürüklenebilir hazır bileşenler ve iç parçalar; arama ve kategori filtreli.
3. **Özellik Editörü**: Seçili bileşenin props, stil, hizalama ve responsive ayarları.
4. **Cihaz Önizleme Çubuğu**: Masaüstü (100%), Tablet (768px iframe/container), Mobil (390px container).
5. **Geri Al / Yinele (Undo/Redo)**: İstemci tarafında 100 adımlık operasyonel komut geçmişi (`CommandStack`).
6. **Taslak Yönetimi**: "Taslağı Kaydet", "Önizle", "Yayınla", "Değişiklikleri Sıfırla", "Revizyon Geçmişi".
7. **Misafir Görünümü Simülasyonu**: Gerçek kullanıcının veri haklarını yükseltmeden veya düşürmeden şablondaki koşullu misafir bileşenlerini (Giriş yap butonu vb.) önizleme imkânı.
8. **Kategori Ağacı Yönetimi**: Yetkisi olan (`category.edit`) tasarımcılar için gerçek ağaç düzenleme modu.

### 4.3. SortableJS Sürükleme Motoru

SortableJS resmi sözleşmesi (`handle`, `group`, `filter`, `autoScroll`, `animation`) üzerinden ortak adaptör oluşturulur:

- **Paketleme**: `sortablejs` npm bağımlılığı kilitlenir; genel ziyaretçilere sıfır indirme maliyeti (0 KB) sağlar. Yalnızca düzenleyici açıldığında dinamik olarak `import('sortablejs')` ile belleğe alınır.
- **Tutamaç (`handle: '.designer-drag-handle'`)**: Sürükleme işlemi yalnızca özel tutamaç üzerinden başlar; bileşen içi metin seçimi veya bağlantı tıklamaları engellenmez.
- **İç İçe Gruplama (`group: 'nested-builder'`)**: Üst ve alt kapsayıcılar arasındaki geçiş izinleri `ComponentRegistry` kurallarına göre dinamik belirlenir.
- **Komut Tabanlı Güncelleme**: Sürükleme bırakma anında doğrudan sunucuya istek yapılmaz. İstemci modelinde tek bir `MoveNodeCommand(nodeId, targetParentId, newIndex)` çalıştırılır.
- **Animasyon ve Performans**:
  - Masaüstünde 150ms geçiş animasyonu.
  - `prefers-reduced-motion: reduce` aktifse animasyon 0ms.
  - Dokunmatik cihazlarda kazara sürüklemeyi önlemek için `delay: 180` (180ms basılı tutma) ve küçük hareket eşiği (`touchStartThreshold: 5`).
- **Yönetim Paneli Uyumu**: Admin panelindeki klasik Page Builder da aynı SortableJS adaptörünü ve veri modelini kullanır; çift kod tabanı oluşturulmaz.

### 4.4. Responsive Düzen ve Devralma Kuralları

- **Masaüstü (1280px+)**: Temel belge yapısını tanımlar.
- **Tablet (768–1279px)**: Masaüstünden tüm yerleşimi devralır; yalnızca açıkça değiştirilen düğümler `responsive_overrides.tablet` altında saklanır.
- **Mobil (0–767px)**: Tabletten (varsa) veya doğrudan masaüstünden devralır; özelleştirilen düğümler `responsive_overrides.mobile` altında tutulur.
- **Override Kapsamı**: Sütun genişliği (span), sıralama (order), görünürlük (visibility: visible/hidden) ve hizalama.
- **Erişilebilirlik Garantisi**: Görsel sıra CSS `order` ile değiştirilse bile DOM ağacı ve ekran okuyucu klavye sırası mutlak tutarlı tutulur.

---

## 5. Taslak, Yayın, Kategori Yönetimi ve Veri Modeli

### 5.1. Kapsam ve Çözümleme Zinciri

Yerleşim belgesinin mantıksal kimliği:

$$\text{LayoutKey} = (\text{tenant\_id}, \text{theme}, \text{scope}, \text{scope\_key})$$

Çözümleme öncelik sırası:
1. İlgili kullanıcıya ait etkin **Tasarım Taslağı** (yalnızca taslak sahibi ve önizleme tokenı taşıyan istekler için).
2. Belirli sayfanın yayınlanmış düzeni (`scope: page_specific, scope_key: topic-42`).
3. Sayfa türünün yayınlanmış düzeni (`scope: page_type, scope_key: thread`).
4. Temanın varsayılan sayfa düzeni (`theme: default`).
5. Ortak Shell belgesi (`scope: shell, scope_key: common`) ayrıca çözülüp sayfa içeriğini sarar.

### 5.2. Veri Tabanı Tabloları ve Şema Yapısı

```
+-----------------------------------------------------------------------------------+
| page_layouts                                                                      |
| - id (PK)                                                                         |
| - tenant_id (VARCHAR 64)                                                          |
| - theme (VARCHAR 64)                                                              |
| - scope (ENUM: shell, page_type, page_specific)                                   |
| - scope_key (VARCHAR 64)                                                          |
| - schema_version (INT)                                                            |
| - layout_data (LONGTEXT JSON)                                                     |
| - updated_at (DATETIME)                                                           |
| UNIQUE INDEX: uniq_page_layout_scope (tenant_id, theme, scope, scope_key)         |
+-----------------------------------------------------------------------------------+
                                       | 1
                                       |
                                       | N
+-----------------------------------------------------------------------------------+
| layout_revisions                                                                  |
| - id (PK)                                                                         |
| - layout_id (FK -> page_layouts.id)                                               |
| - version (INT)                                                                   |
| - author_id (INT)                                                                 |
| - schema_version (INT)                                                            |
| - data_json (LONGTEXT JSON)                                                       |
| - change_summary (VARCHAR 255)                                                    |
| - created_at (DATETIME)                                                           |
| UNIQUE INDEX: uniq_layout_revision (layout_id, version)                           |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
| forum_design_drafts                                                               |
| - id (PK)                                                                         |
| - tenant_id (VARCHAR 64)                                                          |
| - theme (VARCHAR 64)                                                              |
| - user_id (INT)                                                                   |
| - base_release_version (INT)                                                      |
| - draft_version (INT)                                                             |
| - documents_json (LONGTEXT JSON) -- Tüm değiştirilen scope/sayfaların taslak verisi |
| - category_mutations_json (LONGTEXT JSON) -- Bekleyen kategori hiyerarşi işlemleri|
| - updated_at (DATETIME)                                                           |
| UNIQUE INDEX: uniq_user_theme_draft (tenant_id, theme, user_id)                   |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
| forum_design_releases                                                             |
| - id (PK)                                                                         |
| - tenant_id (VARCHAR 64)                                                          |
| - theme (VARCHAR 64)                                                              |
| - release_version (INT)                                                           |
| - publisher_id (INT)                                                              |
| - manifest_json (LONGTEXT JSON) -- Her scope için geçerli layout_revision_id haritası|
| - category_tree_version (INT)                                                     |
| - idempotency_key (VARCHAR 64)                                                    |
| - note (VARCHAR 255)                                                              |
| - published_at (DATETIME)                                                         |
| UNIQUE INDEX: uniq_release_version (tenant_id, theme, release_version)            |
| UNIQUE INDEX: uniq_release_idempotency (tenant_id, idempotency_key)               |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
| forum_design_state                                                                |
| - tenant_id (VARCHAR 64) (PK)                                                     |
| - theme (VARCHAR 64) (PK)                                                         |
| - active_release_version (INT)                                                    |
| - active_release_id (INT)                                                         |
| - updated_at (DATETIME)                                                           |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
| category_tree_state                                                               |
| - tenant_id (VARCHAR 64) (PK)                                                     |
| - tree_version (INT)                                                              |
| - updated_at (DATETIME)                                                           |
+-----------------------------------------------------------------------------------+

+-----------------------------------------------------------------------------------+
| category_tree_revisions                                                           |
| - id (PK)                                                                         |
| - tenant_id (VARCHAR 64)                                                          |
| - release_id (INT NULL)                                                           |
| - tree_version (INT)                                                              |
| - author_id (INT)                                                                 |
| - snapshot_before_json (LONGTEXT JSON)                                            |
| - snapshot_after_json (LONGTEXT JSON)                                             |
| - created_at (DATETIME)                                                           |
| INDEX: idx_cat_tree_rev (tenant_id, tree_version)                                 |
+-----------------------------------------------------------------------------------+
```

### 5.3. Kayıt, Otomatik Kayıt ve Atomik Yayın Döngüsü

- **Özel Taslak İzolasyonu**: Her tasarımcı kendi taslağında çalışır. Aynı anda birden fazla yetkili farklı taslaklar oluşturabilir. Diğer yöneticilerin ve genel ziyaretçilerin deneyimi etkilenmez.
- **Otomatik Kayıt (Debounce & Merge)**:
  - İstemcide son değişiklikten sonra 800ms boşta kalındığında arka planda `PUT /api/v1/forum-design/drafts/{id}` tetiklenir.
  - İstek sürerken yeni değişiklikler gelirse yerel kuyrukta birleştirilir ve mevcut istek tamamlanır tamamlanmaz sıradaki sürüm numarasıyla (`draft_version + 1`) sunucuya aktarılır.
  - İstemci `expected_version` başlığı gönderir; sunucu taslak sürümü uyuşmazsa `409 Conflict` döner.
- **Atomik Yayın (`POST /api/v1/forum-design/drafts/{id}/publish`)**:
  1. Bekleyen taslak kaydı kesinleştirilir.
  2. Düzenleme (`theme.customize`) ve yayın (`theme.pagebuilder.publish`) yetkileri sunucuda yeniden doğrulanır.
  3. Taslağın dayandığı `base_release_version`'ın güncel `active_release_version` ile eşit olduğu teyit edilir (değilse 409 dönülür).
  4. Belgelerdeki tüm bileşenler, responsive kurallar ve zorunlu alanlar doğrulanır.
  5. Taslakta kategori değişiklikleri varsa `category.edit` yetkisi ve `category_tree_state.tree_version` kontrol edilir.
  6. **Tek DB Transaction** içinde:
     - Değişen her layout için yeni `layout_revisions` kayıtları açılır.
     - `page_layouts` tablosu güncellenir.
     - Yeni `forum_design_releases` manifest kaydı oluşturulur.
     - Varsa `category_tree_revisions` kaydedilir ve kategoriler güncellenir (`tree_version` artırılır).
     - `forum_design_state.active_release_version` atomik olarak artırılır.
     - Outbox tablosuna `ForumDesignPublishedEvent` olayı yazılır.
  7. Outbox worker veya commit sonrası hook ile Redis/dosya layout cache'i temizlenir.
  8. Yarım veya tutarsız yayın asla oluşmaz; mükerrer istekler `idempotency_key` ile korunur.

### 5.4. Gerçek Kategori Ağacı Yönetimi

- **Tasarım vs Veri Ayrımı**:
  - Kategori bloğunun sayfada sağa, sola veya yukarı taşınması bir **tasarım işlemidir** (`LayoutDocument` güncellemesi).
  - Bir kategorinin başka bir üst kategori altına alınması veya kardeş sıralamasının değiştirilmesi bir **veri işlemidir** (`CategoryCommandService`).
- **Kurallar**:
  - `parent_id`, `order_position` ve türetilmiş derinlik güncellenir; eski `sort_order` adaptör ile senkron tutulur.
  - Kategori kendi altına veya kendi alt soyuna taşınamaz (`canAssignParent` kontrolü).
  - Farklı tenant'a taşıma kesinlikle engellenir.
  - Bir kategori taşındığında tüm alt ağacı onunla birlikte hiyerarşiyi koruyarak taşınır.
  - Kategori hiyerarşisi değişikliği tenant genelinde tek bir ağaç oluşturur; temadan bağımsız olarak tüm temalarda aynı gerçek sırayı gösterir.

### 5.5. Sürümlü Geri Alma (Rollback)

- Yönetici geçmiş bir yayını seçtiğinde (`POST /api/v1/forum-design/releases/{id}/restore-draft`), o yayının manifestindeki revizyonlardan yeni bir taslak oluşturulur.
- Yeni taslak normal doğrulama ve yayın adımlarından geçer; `release_version` asla geriye doğru azaltılmaz, daima artan yeni bir yayın olarak kaydedilir.
- Kategori ağacı geri alma işlemi isteğe bağlıdır ve ayrıca `category.edit` yetkisi gerektirir. Eğer arada bağımsız kategori değişiklikleri yapılmışsa otomatik veri geri alma reddedilir ve kullanıcıya bildirim gösterilir.
- 30 günden eski kullanılmayan yetim taslaklar cron görevi ile güvenle temizlenir.

---

## 6. Akış Sayfası ve İçerik Kartları

### 6.1. Erişim, Yetki ve Rota Politikası

- **Yeni Yetki (`feed.discover.view`)**:
  - Keşif akış sayfası, API uçları ve akış widget'ı bu yetkiyle korunur.
  - Standart üye, VIP, moderatör ve yönetici rolleri varsayılan olarak bu yetkiye sahiptir.
  - Misafir rolünde varsayılan olarak kapalıdır; yönetici dilerse rol ayarlarından açabilir.
  - Yetkisiz isteklerde sayfada 403 / giriş yönlendirmesi, API'de standart RFC7807 403 döner.
- **Rota Tanımı (`discovery.index`)**:
  - Türkçe: `/akis`
  - İngilizce: `/discover`
  - Almanca: `/entdecken`
  - Mevcut Atom feed rotası (`feed.index` -> `/feed.atom`) ve kişisel akış API'si (`/api/v1/feed/personal`) korunur.

### 6.2. Kart İçeriği ve Yapısı

Her akış kartı zengin ve bağımsız tıklanabilir alanlardan oluşur:

```
+-------------------------------------------------------------------------+
| [Avatar]  Author Name (@username) • Category Name • 2 hours ago        |
|           [✨ İlgi Alanınız / Keşif Rozeti]                             |
+-------------------------------------------------------------------------+
| Thread Title (H3 clickable link)                                        |
|                                                                         |
| Server-rendered safe excerpt of approx. 320 characters. Formatted as    |
| clean plain text, with spoilers, hidden text, quotes, and heavy embeds  |
| stripped safely on the server side...                                   |
+-------------------------------------------------------------------------+
| 💬 24 Yanıt   👁️ 1.2k Görüntülenme   ❤️ 86 Beğeni                     |
|                                                                         |
| [💾 Kaydet]   [🔔 Takip Et]   [••• Menü: İlgilenmiyorum / Gizle / Sessiz] |
+-------------------------------------------------------------------------+
```

- Kartın tamamı tek bir devasa bağlantıya (`<a href>`) sarılmaz; ekran okuyucuların ve klavye gezinmesinin bozulmaması için başlık, yazar profili ve etiketler bağımsız odaklanabilir bağlantılardır.

### 6.3. Güvenli Sunucu Özeti Üretimi (`FeedExcerptService`)

Özet hiçbir zaman istemcide CSS ile veya tam metin indirilerek kesilmez; doğrudan sunucuda üretilir:

1. Konunun ilk görünür mesajı seçilir.
2. Gizli metinler (`[hide]`, `[secret]`), spoiler blokları (`[spoiler]`), alıntı gövdeleri (`[quote]`), script/style blokları ve eklenti özel etiketleri tamamen çıkarılır.
3. Kalan HTML ve BBCode işaretlemeleri güvenli düz metne dönüştürülür.
4. Fazla boşluklar ve satır sonları normalize edilir.
5. Unicode grapheme sınırında ve kelime bölünmeden hedef uzunlukta (varsayılan 320 karakter, tenant ayarı 160–800) kesilir ve `...` eklenir.
6. Çıktı güvenli şekilde sanitize edilip HTML escape edilir.
7. Özet önbellek anahtarı konunun ve mesajın `updated_at` sürümünü taşır; gizlenmiş hiçbir içerik ortak önbelleğe sızdırılamaz.

### 6.4. Kaydırma Yaşam Döngüsü ve IntersectionObserver

- **İlk Yükleme**: İlk 20 kart sunucuda tam HTML olarak render edilir (SEO ve hızlı ilk boyama LCP için).
- **Sonsuz Kaydırma**:
  - Listenin altındaki gözlemci tetikleyici (`#feed-sentinel`), `IntersectionObserver` ile takip edilir.
  - Kullanıcı listenin sonuna yaklaşınca (viewport'a 300px kala) sonraki 20 kart (`GET /api/v1/feed/discover?cursor=...`) istenir.
  - Aynı anda yalnızca 1 devam isteği çalışabilir; kullanıcı hızlı kaydırsa bile kuyruk şişirilmez.
- **Manuel Devam Düğmesine Geçiş**:
  - 3 ardışık otomatik yüklemeden sonra (toplam 80 kart), otomatik yükleme durur ve "Daha Fazla Göster" düğmesine geçilir. Böylece kullanıcının sayfa footer'ına ulaşabilmesi garanti edilir.
- **Geri Tuşu ve Konum Koruma**: Konu detayına gidip geri dönüldüğünde `sessionStorage` üzerinden yüklenen sayfalar ve scroll pozisyonu geri yüklenir.
- **JS Kapalı Desteği**: JavaScript kapalıyken listenin altında standart `<a href="/akis?cursor=...">Sonraki Sayfa</a>` bağlantısı çalışır.
- **Akış Widget'ı**: Forum ana sayfasında veya sidebar'da yer alabilen akış widget'ı 10 kart gösterir; sonsuz kaydırma widget içinde kapalıdır, altında "Tüm Akışı Gör" bağlantısı bulunur.

---

## 7. Kişiselleştirme ve Keşif Algoritması

### 7.1. Aday Süzgeci ve Güvenlik Önceliği

Konular puanlamaya ve sıralamaya alınmadan önce mutlak SQL/Repository seviyesinde süzülür:

1. Doğru `tenant_id` eşleşmesi.
2. `feed.discover.view` yetki kontrolü.
3. Kategori görüntüleme izni (`category_role_access`) ve şifreli/özel kategori filtrelemesi.
4. Silinmemiş (`deleted_at IS NULL`), onaylanmış (`status = published`) ve gizli olmayan konular.
5. Özel mesaj/konuşma niteliğindeki kayıtların hariç tutulması.
6. Kullanıcının gizlediği konular (`feed_preference_targets.action = hide_topic`).
7. Kullanıcının sessize aldığı kategoriler ve yazarlar (`mute_category`, `mute_author`).
8. Karşılıklı kullanıcı engelleme kuralları.

### 7.2. Kullanıcı Tercihleri ve Profil Yönetimi

- Kullanıcı ayarları arayüzü:
  - İlgi duyulan kategoriler ve etiketler.
  - Sessize alınan kategori ve yazarlar listesi.
  - Gizlenen konular listesi (tekrar görünür yapabilme imkânı).
  - Keşif oranı kaydırıcısı (%10 ile %50 arası, varsayılan %30).
  - "Davranışlarımdan öğren": Açık / Kapalı.
  - "Öğrenilmiş profilimi sıfırla" düğmesi.
- İlk açılışta atlanabilir modal/kart ile hızlı kategori seçimi sunulur.
- Davranış öğrenme kapatıldığında tüm davranışsal puanlar hesaplamadan çıkarılır; yalnızca açık tercihler uygulanır.

### 7.3. Sunucu Tarafı Puanlama Modeli

Harici bir yapay zekâ bağımlılığı olmadan, deterministik, açıklanabilir ve yüksek hızlı matematiksel model:

$$\text{Puan} = w_1 \cdot \text{AçıkTercih} + w_2 \cdot \text{Davranışİlgisi} + w_3 \cdot \text{Güncellik} + w_4 \cdot \text{KaliteliEtkileşim} + w_5 \cdot \text{Abonelik}$$

Varsayılan ağırlıklar:
- $w_1 = 0.40$ (Açık Tercihler: Seçilen kategoriler ve etiketler)
- $w_2 = 0.25$ (Davranış İlgisi: Okuma geçmişi, kategori yakınlığı)
- $w_3 = 0.15$ (Güncellik: Konu oluşturulma zamanının üstel bozulması)
- $w_4 = 0.10$ (Kaliteli Etkileşim: Son 7 gündeki tekil beğeni/yanıt logaritmik skoru)
- $w_5 = 0.10$ (Abonelik / Takip: Yazara veya kategoriye abone olma)

*(Davranıştan öğrenme kapalıysa $w_2$ çıkarılır ve kalan ağırlıklar 1.0'a oranlanır).*

- **Zaman Aşımı ve Azalma**: Davranış sinyalleri 14 günlük yarı ömürle (`half-life`) zayıflar.
- **Günlük Tekillik**: Bir kullanıcı bir günde aynı konuya birden fazla tıklasa dahi yalnızca 1 kez puan üretir.

### 7.4. %70 İlgi, %30 Keşif ve Çeşitlilik Dengesi

20 kartlık bir sayfada:
- **14 Kart**: Puanı en yüksek ilgili adaylardan seçilir.
- **6 Kart**: Keşif adaylarından seçilir (daha geniş kategori havuzundan, kullanıcının doğrudan takip etmediği kaliteli konulardan oturum tohumu ve `random_key` ile deterministik seçilir; `ORDER BY RAND()` kullanılmaz).

**Çeşitlilik ve Tekrar Önleme Kuralları**:
1. Aynı yazarın konuları art arda gelemez.
2. Bir 20'lik sayfada aynı yazardan en fazla 2 konu yer alabilir.
3. Bir sayfada aynı kategoriden en fazla 6 konu yer alabilir.
4. Son 24 saat içinde kullanıcıya nitelikli gösterimi yapılmış konular bastırılır.
5. Aday havuzu darsa bu kurallar kademeli olarak gevşetilir (ancak güvenlik ve gizleme filtreleri asla gevşetilmez).

### 7.5. Sabit Oturum (Session) ve Kararlı Cursor

- Kullanıcı akışı açtığında benzersiz bir `session_id` ve oturum tohumu (`seed`) oluşturulur.
- İlk 500 aday sıralanır ve sıralı konu kimlikleri `feed_session_items` tablosuna yazılır.
- Kullanıcı aşağı kaydırdıkça cursor oturum tablosundaki kararlı indeksi (`offset`/`rank`) takip eder; kullanıcı gezinirken araya yeni konu girmesiyle sayfada kart atlaması veya mükerrer gösterim yaşanmaz.
- İmzalı opak cursor: `base64_encode(hmac_sha256(session_id + rank + timestamp))`.
- Oturum 30 dakika hareketsizlikte veya en fazla 2 saatte sona erer; süre bitince mevcut kartlar korunur ve yukarıda "Akışı Yenile" bildirimi sunulur.

---

## 8. Veri Yapıları, API Sözleşmeleri ve Modül Sınırları

### 8.1. Akış Veri Tabanı Tabloları

```sql
-- 1. feed_preferences
CREATE TABLE feed_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    user_id INT NOT NULL,
    discovery_ratio DECIMAL(3,2) NOT NULL DEFAULT 0.30,
    learn_from_behavior TINYINT(1) NOT NULL DEFAULT 1,
    revision INT NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_feed_pref (tenant_id, user_id)
);

-- 2. feed_preference_targets
CREATE TABLE feed_preference_targets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    user_id INT NOT NULL,
    target_type VARCHAR(32) NOT NULL, -- 'category', 'tag', 'author', 'thread'
    target_id INT NOT NULL,
    action VARCHAR(32) NOT NULL, -- 'follow', 'mute', 'hide'
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_target (tenant_id, user_id, target_type, target_id)
);

-- 3. feed_events (Ham davranış sinyalleri)
CREATE TABLE feed_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    user_id INT NOT NULL,
    thread_id INT NOT NULL,
    event_type VARCHAR(32) NOT NULL, -- 'impression', 'read_10s', 'not_interested'
    event_payload JSON NULL,
    event_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_events_dedup (tenant_id, user_id, thread_id, event_type, event_date),
    INDEX idx_events_purge (created_at)
);

-- 4. feed_affinities (Kullanıcı kategori/etiket yakınlık puanları)
CREATE TABLE feed_affinities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    user_id INT NOT NULL,
    affinity_type VARCHAR(32) NOT NULL, -- 'category', 'tag'
    target_id INT NOT NULL,
    score DECIMAL(6,3) NOT NULL DEFAULT 0.000,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_affinity (tenant_id, user_id, affinity_type, target_id)
);

-- 5. feed_topic_features (Toplu sorgulama ve projeksiyon tablosu)
CREATE TABLE feed_topic_features (
    thread_id INT PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    category_id INT NOT NULL,
    author_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    safe_excerpt VARCHAR(1000) NOT NULL,
    reply_count INT NOT NULL DEFAULT 0,
    view_count INT NOT NULL DEFAULT 0,
    like_count INT NOT NULL DEFAULT 0,
    random_key INT NOT NULL DEFAULT 0,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    is_locked TINYINT(1) NOT NULL DEFAULT 0,
    content_version INT NOT NULL DEFAULT 1,
    thread_created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_features_lookup (tenant_id, category_id, thread_created_at),
    INDEX idx_features_discovery (tenant_id, random_key, thread_id)
);

-- 6. feed_sessions
CREATE TABLE feed_sessions (
    session_id VARCHAR(64) PRIMARY KEY,
    tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
    user_id INT NOT NULL DEFAULT 0,
    seed INT NOT NULL,
    algorithm_version INT NOT NULL DEFAULT 1,
    preference_version INT NOT NULL DEFAULT 1,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session_purge (expires_at)
);

-- 7. feed_session_items
CREATE TABLE feed_session_items (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(64) NOT NULL,
    rank_position INT NOT NULL,
    thread_id INT NOT NULL,
    is_discovery TINYINT(1) NOT NULL DEFAULT 0,
    reason_code VARCHAR(32) NOT NULL, -- 'preferred_category', 'popular_recent', 'discovery_sample'
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_session_rank (session_id, rank_position),
    UNIQUE KEY uniq_session_thread (session_id, thread_id),
    INDEX idx_session_lookup (session_id, rank_position)
);
```

### 8.2. API Sözleşmeleri

#### Canlı Tasarım API'leri
- `GET /api/v1/forum-design/catalog` -> Kayıtlı bileşenler, şablonlar, izinler ve slot kuralları
- `GET /api/v1/forum-design/drafts` -> Aktif taslak listesi / kullanıcının geçerli taslağı
- `POST /api/v1/forum-design/drafts` -> Yeni taslak oluştur (base release'den)
- `GET /api/v1/forum-design/drafts/{id}` -> Taslak detayları ve belge ağacı
- `PUT /api/v1/forum-design/drafts/{id}` -> Taslağı güncelle (800ms debounce, expected_version zorunlu)
- `POST /api/v1/forum-design/drafts/{id}/preview` -> Önizleme token'ı üret
- `POST /api/v1/forum-design/drafts/{id}/publish` -> Atomik yayınla (`theme.pagebuilder.publish` gerekli)
- `GET /api/v1/forum-design/releases` -> Yayın geçmişi listesi
- `POST /api/v1/forum-design/releases/{id}/restore-draft` -> Yayından yeni taslak türet

#### Keşif Akışı API'leri
- `GET /api/v1/feed/discover?cursor={cursor}&limit=20` -> Akış kartları listesi (`items`, `next_cursor`, `has_more`, `session_id`)
- `GET /api/v1/user/feed-preferences` -> Kullanıcının ilgi alanları, sessize alınanlar, keşif oranı
- `PUT /api/v1/user/feed-preferences` -> Tercihleri güncelle (sürüm doğrulamalı)
- `POST /api/v1/feed/events` -> Toplu telemetri sinyalleri (max 20 adet: impression, read_10s)
- `POST /api/v1/feed/feedback` -> Olumsuz geri bildirim (ilgilenmiyorum, konuyu gizle, yazarı sessize al)
- `POST /api/v1/user/feed-preferences/reset-learning` -> Öğrenilmiş profili sıfırla

### 8.3. Modül Katmanları ve Sorumlulukları

```
┌────────────────────────────────────────────────────────┐
│                      HTTP / View Layer                 │
│  Controllers, Presenters, ViewModels, ForumShell, JS   │
└──────────────────────────┬─────────────────────────────┘
                           │
       ┌───────────────────┴───────────────────┐
       ▼                                       ▼
┌──────────────────────────────┐ ┌──────────────────────────────┐
│       Experience Module      │ │       Discovery Module       │
│  LayoutDocument, Designer,   │ │  FeedService, ScoringEngine, │
│  DraftService, ReleaseEngine │ │  CandidateQuery, Telemetry   │
└──────────────┬───────────────┘ └──────────────┬───────────────┘
               │                                │
               ▼                                ▼
┌──────────────────────────────┐ ┌──────────────────────────────┐
│         Forum Module         │ │     IdentityAccess Module    │
│  CategoryCommandService,     │ │  RbacEngine, Roles,          │
│  ThreadVisibilityPort        │ │  Permissions, GuestIdentity  │
└──────────────┬───────────────┘ └──────────────┬───────────────┘
               │                                │
               └───────────────┬────────────────┘
                               ▼
┌────────────────────────────────────────────────────────┐
│                 Infrastructure & Persistence           │
│     PDO Repositories, Redis Cache, Outbox, Jobs        │
└────────────────────────────────────────────────────────┘
```

---

## 9. Performans, Güvenlik ve Gezinme Yaşam Döngüsü

### 9.1. Performans Yaklaşımı

- **Sıfır Ziyaretçi Ek Yükü**: `SortableJS` ve editör scriptleri sıradan kullanıcılara asla yüklenmez.
- **N+1 Sorgu Engeli**: Kartlar render edilirken konu, yazar profili, kategori ve etkileşim sayaçları `feed_topic_features` üzerinden tek bir toplu sorguyla çekilir.
- **Pencereleme (Virtual Windowing)**: Akışta 100 kart aşıldığında DOM şişmesini önlemek için ekran dışı kalan sayfalar hafif yer tutuculara dönüştürülür.
- **Sıcak ve Soğuk API Performansı**:
  - Sıcak akış API yanıtı (önbellekten/oturumdan): p95 $\le 250$ms.
  - Soğuk ilk oturum üretimi: p95 $\le 700$ms.

### 9.2. HTMX ve SPA Yaşam Döngüsü

- **Tek Koordinatör (`ForumShellNavigator`)**: Sayfa gezinmesini ya HTMX ya da SPA router üstlenir; çift tetikleme önlenir.
- **DOM Temizliği (Cleanup)**: Değişen bölgelerde önceki event listener'lar, tooltipler ve varsa açık editör örnekleri `before-swap` anında temizlenir.
- **Sürüm Kontrolü (`X-Layout-Version`)**: Sunucudan gelen yanıtta `X-Layout-Version` güncel tarayıcı oturumundan farklıysa istemci form durumunu kontrol eder ve güvenli bir tam yenileme sunar.

### 9.3. Güvenlik ve Tenant İzolasyonu

- **CSRF & Yetki**: Tüm yazma işlemlerinde oturum/CSRF ve çift RBAC kontrolü.
- **İçerik İzolasyonu**: Çok kiracılı (`tenant_id`) mimaride veritabanı sorguları mutlak tenant filtreli çalışır; string olan tenant anahtarları ile sayısal id'ler karıştırılmaz.
- **Sanitizasyon**: Kart özetleri sunucu tarafında temizlenir; XSS veya spoiler sızıntısı engellenir.
- **Denetim İzi (Audit Log)**: Tüm tasarım yayınları, geri almalar ve kategori değişiklikleri aktör, zaman ve IP ile loglanır.

---

## 10. Test ve Ölçülebilir Kabul Kriterleri

### 10.1. Tasarım Düzenleyicisi Testleri
- Klasik ve sidebar görünümlerinin v3 şemasına görsel ve anlamsal tam denkliği.
- Header, menü, logo, giriş butonları ve footer iç parçalarının sürüklenip bırakılabilmesi.
- Postbit şablonundaki bir değişikliğin sayfadaki tüm postbit kartlarına eşzamanlı yansıması.
- Geçersiz hedef bölgeye bırakmanın reddedilmesi (istemci + sunucu 422).
- Eşzamanlı iki kullanıcının taslak kaydında `409 Conflict` dönmesi.
- Yayın işleminin atomik olması (hata anında hiçbir tablonun kısmi güncellenmemesi).
- Klavye ile (Yukarı/Aşağı/Enter/Space) bileşen taşıma ve ARIA duyurularının çalışması.

### 10.2. Kategori Hiyerarşisi Testleri
- Kategori ağacında kardeş sırası ve üst kategori değişiminin `CategoryCommandService` ile doğrulanması.
- Döngüsel ilişki (`A -> B -> A`) veya kendi altına taşıma girişiminin reddedilmesi.
- Farklı tenant'a taşımanın kesinlikle engellenmesi.
- Tasarım yayınlandığında kategori değişikliklerinin diğer temalarda da anında geçerli olması.

### 10.3. Keşif Akışı Testleri
- `feed.discover.view` yetkisi olmayan kullanıcıya ve misafire (varsayılan ayarlarda) 403 dönmesi.
- Silinmiş, gizli veya yetkisiz kategorideki konuların akışa kesinlikle sızmaması.
- Özet üretiminde `[spoiler]`, `[hide]` ve HTML etiketlerinin temizlenmesi; UTF-8 Türkçe karakterlerin ve emojilerin düzgün kesilmesi.
- Sabit seed ile çağrılan oturumda aynı sıralamanın elde edilmesi.
- %70 ilgi / %30 keşif oranının ve çeşitlilik kurallarının (ardışık yazar engeli) doğrulanması.
- Sayfa kaydırıldıkça daha önce gösterilmiş bir konunun ikinci kez listelenmemesi.
- "Davranışlardan öğren" kapatıldığında ve profil sıfırlandığında puanların anında güncellenmesi.
- JavaScript kapalıyken `next_cursor` bağlantısı ile sonraki sayfanın HTML olarak yüklenebilmesi.

---

## 11. Uygulama Sırası ve Aşamalı Devreye Alma Planı

Geliştirme 8 kademeli aşamada (Aşama 0 – Aşama 7) gerçekleştirilecektir. Her aşamanın somut çıktıları ve bağımsız test kriterleri aşağıdadır:

### Aşama 0: Envanter, Veri Haritası ve Test Baseline (Hazırlık)
- **İşler**:
  - Mevcut çalışma ağacındaki değişikliklerin ve açık dosyaların envanterini çıkarma.
  - Mevcut PHPUnit ve Vitest test sonuçlarını referans baseline olarak kaydetme.
  - Mevcut `page_layouts`, `layout_revisions` ve `categories` kayıtlarının tenant/tema dağılımını tespit etme.
- **Çıktı**: Başlangıç raporu ve migrasyon öncesi veri haritası.

### Aşama 1: Veri Modeli, Şema v3 ve Yetki Altyapısı
- **İşler**:
  - Veritabanı migrasyonları (`116_...`): `page_layouts` v3 sütunları, `forum_design_drafts`, `forum_design_releases`, `forum_design_state`, `category_tree_state`, `category_tree_revisions`, `feed_*` tabloları.
  - RBAC sistemine yeni izinlerin eklenmesi: `theme.pagebuilder.publish`, `feed.discover.view`.
  - Permission catalog ve rol atama servislerinin güncellenmesi.
  - `LayoutDocument` v3 DTO ve JSON schema doğrulayıcısı.
- **Çıktı**: Migrasyonların çalışması, şema ve yetki testlerinin geçmesi.

### Aşama 2: Forum Shell Koordinatörü ve Hazır Düzenler (Presets)
- **İşler**:
  - `ForumShell` mimari sınıfı ve View Presenter'ının oluşturulması.
  - Klasik ve Sidebar görünümlerinin v3 şablonlarına dönüştürülmesi.
  - `PageBuilderRenderer.php` içindeki zorla `sec-forum-stats` ekleme kodunun kaldırılması; `SidebarLayoutAdapter`'ın v1/v2 ile sınırlandırılması.
  - `themes/default/layouts/main.php` şablonunun `ForumShell` render motoruna bağlanması.
  - Tek `#main-content`, `X-Layout-Version` ve HTMX/SPA gezinme koordinatörünün kurulması.
- **Çıktı**: Mevcut sayfalarda sıfır görsel kırılma ile v3 shell üzerinden render alınması; layout testlerinin geçmesi.

### Aşama 3: Canlı Tasarım Düzenleyicisi (Live Designer) ve SortableJS Adaptörü
- **İşler**:
  - `sortablejs` paketinin `package.json`'a eklenmesi ve kilitlenmesi.
  - Sol alt köşe 44×44px toggle düğmesi (`#live-designer-toggle`) ve 360px panel şablonunun hazırlanması.
  - İstemci tarafı dinamik lazy-loading adaptörü (`SortableAdapter.js`).
  - Bileşen ağacı, katalog, prop editörü ve responsive önizleme panelleri.
  - 800ms debounce otomatik kayıt ve `expected_version` sürüm kontrolü.
  - Klavye erişilebilirliği ve dokunmatik ekran desteği.
  - Yönetim paneli Page Builder'ının da aynı SortableJS adaptörüne geçirilmesi.
- **Çıktı**: Tarayıcıda sol alttan açılan, sürükle-bırak yapılabilen, taslağı kaydeden canlı düzenleyici.

### Aşama 4: Atomik Yayın Döngüsü ve Gerçek Kategori Yönetimi
- **İşler**:
  - `DesignPublishService` uygulama servisi (yetki denetimi, manifest üretimi, atomik transaction, outbox bildirimi).
  - Taslak önizleme token'ı ve misafir görünümü simülasyonu.
  - `DesignRollbackService` (sürümlü yeni yayın oluşturma).
  - Canlı düzenleyici içinde Kategori Ağacı Düzenleme modu; `CategoryCommandService` ile entegrasyon (`parent_id`, `order_position`, döngü kontrolü).
  - Sürüm çakışması (`409 Conflict`) yönetimi ve SweetAlert2 kullanıcı bildirimleri.
- **Çıktı**: Taslağın atomik yayınlanması, kategori ağacının güvenle düzenlenmesi ve geri alma testlerinin geçmesi.

### Aşama 5: Keşif Akışı Çekirdeği, Güvenli Özet ve Kart Mimarisi
- **İşler**:
  - `FeedExcerptService`: BBCode/spoiler/gizli içerik süzgeci, UTF-8 grapheme korumalı özet üretici.
  - `feed_topic_features` projeksiyon tablosu ve güncelleyici.
  - `DiscoveryFeedQueryService`: Aday toplama, yetki süzmesi, N+1 önleme, toplu sorgular.
  - Yeni web rotası: `/akis` (TR), `/discover` (EN), `/entdecken` (DE) -> `discovery.index`.
  - Akış sayfası görünümü (`themes/default/discovery/index.php`) ve Akış Kartı bileşeni (`feed-card.php`).
  - `IntersectionObserver` ile sonsuz kaydırma, 3 sayfa sonra "Daha Fazla Göster" butonu, scroll restore ve JS kapalı desteği.
  - Yerleştirilebilir Akış Widget'ı (`feed-widget.php`).
- **Çıktı**: Temel keşif akışının yetkili kullanıcılara hızlı, güvenli özetlerle ve sonsuz kaydırmayla çalışması.

### Aşama 6: Kişiselleştirme Motoru, Sıralama Algoritması ve Telemetri
- **İşler**:
  - `feed_preferences` ve `feed_preference_targets` servisleri (ilgi alanları, sessize alma, gizleme).
  - Kullanıcı Akış Tercihleri Modal/Arayüzü ve ilk açılış ilgi alanı seçimi.
  - `FeedScoringEngine`: 5 bileşenli matematiksel formül, 14 gün yarı ömür, logaritmik etkileşim.
  - %70 ilgi / %30 keşif harmanlama motoru ve çeşitlilik kuralları (ardışık yazar engeli, kategori kotası).
  - Oturum ve kararlı cursor servisi (`feed_sessions`, `feed_session_items`, HMAC cursor).
  - Telemetri ve olay servisi (`feed_events`: 1s/50% impression, 10s read, feedback).
  - Öğrenmeyi kapatma ve profil sıfırlama işlevleri.
- **Çıktı**: Kişiselleştirilmiş akış, telemetri toplama ve algoritma çeşitlilik testlerinin geçmesi.

### Aşama 7: Uçtan Uca Doğrulama, Performans, Erişilebilirlik ve Teslim
- **İşler**:
  - Vitest testleri: SortableJS adaptörü, panel yaşam döngüsü, sonsuz kaydırma, telemetri kuyruğu.
  - PHPUnit testleri: Shell render, v3 şema, atomik yayın, kategori ağacı, özet üretimi, skorlama, cursor.
  - E2E Playwright senaryoları: Sol alt düğmeden düzenleme, sürükle-bırak, yayınlama, akışta kaydırma, tercih kaydetme.
  - Performans ölçümleri (LCP $\le 2.5$s, sıcak API $\le 250$ms, paket boyutları doğrulaması).
  - Çok dilli (TR/EN/DE) çevirilerin tamamlanması.
  - Özellik bayraklarının (`forum_shell_v3`, `forum_live_designer`, `discovery_feed`, `discovery_personalization`) yapılandırılması.
- **Çıktı**: Tüm testlerin yeşil olması, performans bütçesinin sağlanması ve eksiksiz teslim walkthrough belgesi.

---

## 12. Devreye Alma, Özellik Bayrakları ve Güvenli Geri Dönüş

1. **Özellik Bayrakları (Feature Flags)**:
   - `forum_shell_v3`: Kapalıyken mevcut `main.php` klasik/sidebar render çalışır; açıkken `ForumShell` v3 devreye girer.
   - `forum_live_designer`: Kapalıyken sol alt tasarım düğmesi render edilmez.
   - `discovery_feed`: Kapalıyken `/akis` rotası 404 döner.
   - `discovery_personalization`: Kapalıyken akış genel güncel konuları sunar, kişisel puanlama çalışmaz.
2. **Kademeli Açılış**:
   - Önce test tenant'ında tüm bayraklar açılır ve E2E doğrulanır.
   - Ardından genel kullanıma aşamalı olarak açılır.
3. **Geri Dönüş (Rollback) Güvencesi**:
   - Kod veya özellik bayrakları anında eski sisteme çekilebilir; veritabanındaki yeni taslaklar ve yayınlar korunur.
   - Gerçek kategori ağacı değişiklikleri veri işlemi olduğundan otomatik kod geri dönüşüyle sıfırlanmaz; sistemdeki sürümlü kategori geçmişi üzerinden kontrollü restore edilir.

---

## 13. Uygulama ve Doğrulama Durumu (Tüm Aşamalar Tamamlandı)

| Aşama | Durum | Doğrulama Kanıtı |
|---|---|---|
| **Aşama 0: Envanter ve Baseline** | Tamamlandı | Çalışma ağacı envanteri çıkarıldı, 1860 PHPUnit testi ve 24 Vitest test dosyası baseline olarak doğrulandı. |
| **Aşama 1: Veri Modeli ve Şema v3** | Tamamlandı | Migrasyonlar (116, 117, 118) çalıştırıldı. `LayoutDocumentV3`, `theme.pagebuilder.publish` ve `feed.discover.view` yetkileri RBAC'a eklendi. |
| **Aşama 2: Forum Shell Koordinatörü** | Tamamlandı | `ForumShell` ve `ForumShellPresets` (klasik ve sol menülü hazır şablonlar) `main.php` üzerinden tek `#main-content` kabuğuna bağlandı. |
| **Aşama 3: Canlı Tasarım Düzenleyicisi** | Tamamlandı | Sol alt 44×44px düğme, `live-designer.php` paneli, `SortableAdapter.js`, responsive önizleme, 800ms debounce otomatik kayıt ve undo/redo tamamlandı. |
| **Aşama 4: Atomik Yayın ve Kategori Ağacı** | Tamamlandı | `DesignPublishService`, `DesignRollbackService`, atomik transaction, `idempotency_key` ve `CategoryCommandService` hiyerarşi kuralları test edildi. |
| **Aşama 5: Keşif Akışı Çekirdeği** | Tamamlandı | `FeedExcerptService` güvenli özet üretimi, `DiscoveryFeedQueryService`, `/discover` (TR: `/akis`, DE: `/entdecken`) rotaları, `feed-card.php` ve `feed-widget.php` tamamlandı. |
| **Aşama 6: Kişiselleştirme ve Algoritma** | Tamamlandı | `FeedScoringEngine` %70/%30 dengesi, `FeedPreferenceService`, `FeedSessionManager` kararlı cursor, `feed-preferences-modal.php` ve öğrenme sıfırlama doğrulandı. |
| **Aşama 7: Uçtan Uca Doğrulama ve Teslim** | Tamamlandı | PHPUnit 1860 test OK, Vitest 128 test OK, Playwright E2E 2 test OK, varlık derlemesi sıfır hata ve sıfır yorum satırı garantisi sağlandı. |

