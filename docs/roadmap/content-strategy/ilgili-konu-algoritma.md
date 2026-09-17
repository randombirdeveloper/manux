# İlgili Konu ve İç Bağlantılama Algoritması

Bu belge, `RelatedTopicsSuggester` bileşeni ve forum içi bağlantı öneri motorunun kurallarını tanımlar.

---

## 1. Algoritma Kuralları

1. **Kiracı (Tenant) İzolasyonu**:
   - Önerilen konular yalnızca istek yapılan kiracıya ait olmalıdır (`tenant_id = :tenant_id`).
2. **Görünürlük ve Yetkilendirme**:
   - Gizli (`is_private = 1`), taslak (`draft`) veya silinmiş kategorilerdeki konular genel kullanıcılara önerilemez.
3. **Kategori Uyumu**:
   - Öncelik aynı kategorideki (`category_id`) son güncellenen ve etkileşimli konulara verilir.
4. **Kendine Bağlantı Engeli**:
   - İncelenmekte olan konu öneri listesinden kesinlikle hariç tutulur (`id != :current_id`).
5. **Kapasite ve Sıralama**:
   - Maksimum öneri sayısı: 5.
   - Sıralama: `updated_at DESC, reply_count DESC`.
6. **Önbellekleme**:
   - Sonuçlar 300 saniye (5 dakika) TTL ile önbelleğe alınarak veritabanı yükü önlenir.
