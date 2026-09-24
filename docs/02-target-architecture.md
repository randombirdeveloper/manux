# Faz 2: Hedef Mimari ve Katman Sınırları (Target Architecture)

Bu doküman; ürün bağımsız framework çekirdeğini izole eden, modül ve eklenti sınırlarını güçlendiren, tek açılış yaşam döngüsünü (Unified Composition Root) kuran ve PSR standartlarını eksiksiz karşılayan hedef mimariyi tanımlar.

---

## 1. Katmanlı Hedef Mimari Şeması

```text
framework/src/                 Ürün bağımsız sözleşmeler, IoC container, pipeline ve extension engine
app/Adapters/                  Framework sözleşmelerini forum ürün mantığına bağlayan adaptörler
app/Modules/<Module>/
  Domain/                      Saf iş kuralları, entity'ler, value object'ler ve port arayüzleri
  Application/                 Kullanım senaryoları (CQRS Command/Query Handlers, DTO'lar)
  Infrastructure/              Persistence (PDO/ORM), dış servis entegrasyonları, HTTP Controller'lar
  Resources/                   Modül şablonları, dil dosyaları ve konfigürasyonlar
app/Plugins/<Plugin>/          İsteğe bağlı yetenekler, kendi domain/view/migration kaynakları
themes/default/                Sunum katmanı, ortak bileşenler, CSS/JS varlıkları ve tema override'ları
```

---

## 2. Modül ve Framework İzolasyon Kuralları

```mermaid
graph TD
    subgraph "Ürün Bağımsız Framework (framework/src)"
        FC[Framework Container]
        FP[PSR-15 Pipeline]
        FE[Extension Engine / BootCoordinator]
        FCT[Framework Contracts]
    end

    subgraph "Adaptör Katmanı (app/Adapters)"
        ABC[AppBootCoordinator]
        AES[AppExtensionStateStore (Atomic CAS)]
        LRA[LocalizedRouteAdapter]
    end

    subgraph "Ürün Modülleri (app/Modules)"
        MOD_ID[IdentityAccess]
        MOD_FORUM[Forum]
        MOD_ENG[Engagement]
        MOD_EXP[Experience]
    end

    subgraph "Eklentiler (app/Plugins)"
        PLUGINS[53 Bağımsız Eklenti]
    end

    subgraph "Sunum (themes/default)"
        THEME[182 PHP Şablonu & Varlıklar]
    end

    ABC --> FE
    AES --> FCT
    LRA --> FCT
    MOD_ID --> FCT
    MOD_FORUM --> FCT
    PLUGINS --> FCT
    THEME --> MOD_EXP
```

1. **Framework Çekirdeği Kuralı:** `framework/src/` dizini altındaki hiçbir dosya `App\` namespace'ini, forum veritabanı tablolarını, `__()` veya `config()` gibi ürün global fonksiyonlarını bilmeyecektir.
2. **Modüller Arası İletişim Kuralı:** Modüller birbirlerinin veritabanı tablolarına doğrudan sorgu atamaz. İletişim yalnızca:
   - Domain Event'ler ve Event Dispatcher,
   - Yayımlanmış Port Arayüzleri (Interfaces in `Domain/Ports`),
   - Outbox Pattern tabanlı asenkron mesajlaşma ile yapılır.
3. **Eklenti Sınırları Kuralı:** Eklentiler sisteme `extension.json` manifesti ve `ContributionAggregator` üzerinden bağlanır. Eklentilerin kapanması durumunda çekirdek sistem hiçbir hata vermeden çalışmaya devam eder.

---

## 3. Tek Composition Root ve Yaşam Döngüsü (Unified Lifecycle)

Tüm giriş noktaları (HTTP, CLI, Worker) aynı 2 fazlı başlatma sırasını takip eder:

```mermaid
sequenceDiagram
    autonumber
    participant Entry as Entrypoint (HTTP/CLI/Worker)
    participant Coord as BootCoordinator
    participant Store as AppExtensionStateStore
    participant Resolver as DependencyResolver
    participant Aggregator as ContributionAggregator
    participant Providers as Modül & Eklenti Provider'ları

    Entry->>Coord: boot(Container)
    Coord->>Coord: discover() -> Tüm extension.json'ları tara
    Coord->>Store: getActiveExtensionIds(scope)
    Coord->>Resolver: resolve(manifests, activeIds) -> Topolojik Sıralama
    
    rect rgb(240, 248, 255)
        Note over Coord,Providers: FAZ 1: REGISTRATION & CONTRIBUTION
        loop Her Aktif Uzantı İçin
            Coord->>Providers: register(ExtensionRegistrationContext)
            Coord->>Aggregator: collect(extensionId, provider)
        end
    end

    rect rgb(255, 245, 238)
        Note over Coord,Providers: FAZ 2: INSTALLATION & BOOT
        Coord->>Entry: Katkıları Kur (Routes, Middlewares, Commands)
        loop Her Aktif Uzantı İçin
            Coord->>Providers: boot(ExtensionRuntimeContext)
        end
    end

    Coord-->>Entry: ExtensionSnapshot (Çalışır Durum)
```

---

## 4. Eklenti Durum Yönetiminde Atomik CAS (Compare-And-Swap)

`AppExtensionStateStore`, dosya bazlı kilit ve revizyon denetimi ile yarış durumlarını (race condition) önler:

```php
declare(strict_types=1);

namespace App\Adapters;

use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use Framework\Contracts\Extension\StateConflictException;

final class AppExtensionStateStore implements ExtensionStateStoreInterface
{
    private string $stateFilePath;
    private int $revision = 1;
    private array $activeIds = [];

    public function commit(string $scope, int $expectedRevision, array $activeExtensionIds): bool
    {
        $fp = fopen($this->stateFilePath, 'c+');
        if (!flock($fp, LOCK_EX)) {
            throw new \RuntimeException('Failed to acquire state lock.');
        }

        try {
            $currentState = $this->readStateFromStream($fp);
            if ($currentState['revision'] !== $expectedRevision) {
                throw new StateConflictException("Revision mismatch: expected {$expectedRevision}, found {$currentState['revision']}");
            }

            $newRevision = $expectedRevision + 1;
            $payload = [
                'scope' => $scope,
                'revision' => $newRevision,
                'active' => array_values(array_unique($activeExtensionIds)),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string)json_encode($payload, JSON_PRETTY_PRINT));
            fflush($fp);

            $this->revision = $newRevision;
            $this->activeIds = $payload['active'];
            return true;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
}
```

---

## 5. Standart Uyumluluk Matrisi (PSR Compliance)

| PSR Standardı | Başlık | Hedef Durum | Uygulama Yeri |
|---|---|---|---|
| **PSR-11** | Container Interface | Tam Uyum | `framework/src/Container/Container.php` ve `app/Core/Container.php` (Geriye uyumlu adaptör) |
| **PSR-15** | HTTP Server Request Handlers & Middleware | Tam Uyum | `framework/src/Contracts/PipelineInterface.php` ve `app/Http/Middlewares/*` |
| **PSR-7** | HTTP Message Interface | Tam Uyum | `app/Http/Psr7Request.php` ve `app/Http/Psr7Response.php` |
| **PSR-3** | Logger Interface | Tam Uyum | `app/Logging/StructuredLogger.php` |
| **PSR-14** | Event Dispatcher | Tam Uyum | `app/Events/EventDispatcher.php` |
| **PSR-6 / PSR-16** | Cache & Simple Cache | Tam Uyum | `app/Infrastructure/Cache/RedisCacheAdapter.php` |
