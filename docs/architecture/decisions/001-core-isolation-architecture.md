# ADR 001: Çekirdek İzolasyonu, Dinamik Uzantı Yaşam Döngüsü ve SOLID İlkeleri

## Durum
Kabul Edildi

## Bağlam
Mevcut kod tabanında iki paralel çekirdek mekanizması bulunmaktadır:
1. `framework/src`: Ürün bağımsız, PSR uyumlu headless çekirdek motoru.
2. `app/Core`: Eski monolitik framework yapıları, doğrudan `App\Core\App` ve merkezi `DatabaseServiceProvider` üzerinde bağımlılıklar.

58 adet `extension.json` bulunmasına rağmen hiçbiri doğrudan `ExtensionProviderInterface` sözleşmesini uygulamamaktadır ve `BootCoordinator` gerçek modülleri açamamaktadır.

## Kararlar

1. **Bağımsız Çekirdek Sınırı**:
`framework/` dizini harici hiçbir ürün namespace'ini (`App\`, `Plugins\`, `Database\`) bilmeyecek. Tüm ürün bağımlılıkları katkı (contribution) arayüzleri ve tüketici portları üzerinden yönetilecektir.

2. **Konteyner ve Sağlayıcı Birleşimi**:
PSR-11 uyumlu tek bir çalışma zamanı konteyneri kullanılacaktır. `App\Core\Container` ve eski sağlayıcılar, `LegacyProviderAdapter` ve `ContainerAdapter` aracılığıyla yeni mimariye uyarlanacak ve kademeli olarak native sözleşmelere geçirilecektir.

3. **Tek Yaşam Döngüsü ve Katkı Kurulumu**:
Modüller ve eklentiler tek bir `extension.json` şeması ile tanımlanacak, `BootCoordinator` ve `ContributionAggregator` üzerinden toplanan rota, çeviri, görünüm, komut, olay ve migrasyon katkıları ilgili adaptörlere otomatik kurulacaktır.

4. **Tüketici Portları ile Ayrıştırma**:
Modüller arası ve modül-eklenti arası doğrudan sınıf ve SQL bağımlılıkları kaldırılacak, tüketici portları (consumer-driven ports) ve null implementation'lar ile gevşek bağlama sağlanacaktır.

5. **Sıfır Yorum ve Çoklu Dil Standartı**:
Tüm kod tabanında yorum satırı yasağı (`//`, `#`, `/* */`) ve hardcoded metin yasağı (`agents.md`) sıkı şekilde uygulanacaktır.

## Sonuçlar
- Çekirdek tamamen bağımsız olarak test edilebilir hale gelir.
- Yeni bir modül veya eklenti eklemek çekirdekte veya merkezi provider listesinde değişiklik gerektirmez.
- Modüller arası çapraz bağımlılıklar ve döngüsel bağımlılıklar ortadan kalkar.
