# Arama Niyeti Envanteri ve İçerik Haritası

Bu belge, forum içeriklerinin arama motorlarındaki kullanıcı arama niyetlerine (search intent) göre sınıflandırılması ve hedeflenmesi için oluşturulmuştur.

---

## 1. Arama Niyeti Tipleri ve Forum Karşılıkları

| Arama Niyeti | Kullanıcı Beklentisi | Forum İçerik Tipi | Hedef Sayfa Yapısı |
|---|---|---|---|
| **Bilgi Edinme (Informational)** | "Nasıl yapılır?", "Nedir?", "Hata çözümü" | Kapsamlı rehberler, çözüm işaretlenmiş konular, SSS başlıkları | Konu detayı + Breadcrumb + DiscussionForumPosting şeması |
| **Gezinme (Navigational)** | Belirli bir kategori veya topluluk sayfasını bulma | Kategori ana sayfaları, alt forumlar | Kategori görünümü + CollectionPage şeması |
| **Karşılaştırma (Commercial Investigation)** | "X mi Y mi?", "En iyi araçlar", incelemeler | Karşılaştırma konuları, anketler | Etiketli tartışmalar + zengin postbit |
| **İşlem Odaklı (Transactional)** | Kayıt olma, şablon/kod indirme, çözüm bulma | Eklenti paylaşımları, kod depoları, kaynaklar | İndirilebilir ekler + önizlemeler |

---

## 2. Niyet Çıkarım Kuralları

1. **Çözüldü İşaretli Başlıklar**:
   - `[Çözüldü]` veya solved durumundaki konular doğrudan problem çözme niyetini karşılar.
   - Başlık ve ilk gönderi yapılandırılmış veride korunur.
2. **Kategori ve Etiket Hiyerarşisi**:
   - Her ana kategori en az 3 temel niyet kümesini barındırmalıdır.
3. **Kanonik Bağlantılama**:
   - Benzer niyet taşıyan yinelenen başlıklar birleştirilmeli veya ana rehber konuya iç bağlantı verilmelidir.
