<div class="flex flex-col gap-6">
    <div class="flex justify-between items-center">
        <div>
            <h3 class="text-2xl font-bold m-0"><?= __('admin.modules.categories.title') ?></h3>
            <p class="text-sm text-muted m-0">Kategori hiyerarşisi, ikonlar, düzen türleri ve alt kategorileri yönetin.</p>
        </div>
        <button type="button" onclick="document.getElementById('createCategoryModal').classList.toggle('hidden')" class="btn btn--primary btn--sm">+ <?= __('admin.common.create') ?></button>
    </div>

    <!-- Create Category Form Modal / Card -->
    <div id="createCategoryModal" class="card card--glass p-6 hidden border-primary">
        <h4 class="text-lg font-bold mb-4">Yeni Kategori / Alt Kategori Ekle</h4>
        <form action="<?= url('/admin/categories') ?>" method="POST" class="grid grid--cols-2 gap--md">
            <div>
                <label class="form-label text-sm text-muted">Kategori Adı</label>
                <input type="text" name="name" required class="form-control" placeholder="Örn: PHP Mimarisi">
            </div>
            <div>
                <label class="form-label text-sm text-muted">Slug (Opsiyonel)</label>
                <input type="text" name="slug" class="form-control" placeholder="php-mimarisi">
            </div>
            <div class="grid--col-span-2">
                <label class="form-label text-sm text-muted">Kısa Açıklama (Description)</label>
                <textarea name="description" rows="2" class="form-control" placeholder="Kategori hakkında kısa özet bilgi..."></textarea>
            </div>
            <div>
                <label class="form-label text-sm text-muted">Üst Kategori (Parent Category)</label>
                <select name="parent_id" class="form-control">
                    <option value="">-- Ana Kategori (Kök) --</option>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c->id ?>"><?= htmlspecialchars($c->name) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="form-label text-sm text-muted">Sol İkon / Emoji (Icon)</label>
                <input type="text" name="icon" class="form-control" value="📁" placeholder="📁 veya 🚀">
            </div>
            <div>
                <label class="form-label text-sm text-muted">Düzen Türü (Layout Size)</label>
                <select name="layout_type" class="form-control">
                    <option value="large">Büyük Kategori (Large)</option>
                    <option value="compact">Küçük / Kompakt Kategori (Compact)</option>
                </select>
            </div>
            <div>
                <label class="form-label text-sm text-muted">Sıralama Pozisyonu</label>
                <input type="number" name="order_position" value="0" class="form-control">
            </div>
            <div class="grid--col-span-2 flex justify--end gap--sm mt-2">
                <button type="button" onclick="document.getElementById('createCategoryModal').classList.add('hidden')" class="btn btn--ghost btn--sm">İptal</button>
                <button type="submit" class="btn btn--primary btn--sm">Kaydet</button>
            </div>
        </form>
    </div>

    <!-- Category Tree View Table -->
    <div class="card p-0 overflow-hidden">
        <table class="table w-full">
            <thead>
                <tr class="bg-surface border-bottom">
                    <th class="p-3 text-left">İkon</th>
                    <th class="p-3 text-left">Kategori Adı</th>
                    <th class="p-3 text-left">Açıklama</th>
                    <th class="p-3 text-left">Düzen</th>
                    <th class="p-3 text-right">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categoryTree)): ?>
                    <?php foreach ($categoryTree as $treeNode): ?>
                        <?php $cat = $treeNode['category']; ?>
                        <tr class="border-bottom hover:bg-surface-soft font-bold">
                            <td class="p-3 text-2xl"><?= htmlspecialchars($cat->icon ?? '📁') ?></td>
                            <td class="p-3 text-primary">
                                <?= htmlspecialchars($cat->name) ?>
                                <span class="badge badge--ghost text-xs ml-2">ID: <?= $cat->id ?></span>
                            </td>
                            <td class="p-3 text-sm text-muted"><?= htmlspecialchars($cat->description ?? '-') ?></td>
                            <td class="p-3 text-xs"><span class="badge badge--primary"><?= htmlspecialchars($cat->layout_type ?? 'large') ?></span></td>
                            <td class="p-3 text-right">
                                <form action="<?= url('/admin/categories/delete/' . $cat->id) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Bu kategoriyi silmek istediğinizden emin misiniz?');">
                                    <button type="submit" class="btn btn--danger btn--xs">Sil</button>
                                </form>
                            </td>
                        </tr>
                        <?php if (!empty($treeNode['children'])): ?>
                            <?php foreach ($treeNode['children'] as $child): ?>
                                <tr class="border-bottom bg-surface-soft text-sm">
                                    <td class="p-3 text-xl pl-8">└── <?= htmlspecialchars($child->icon ?? '🏷️') ?></td>
                                    <td class="p-3 pl-8 text-main">
                                        <?= htmlspecialchars($child->name) ?>
                                        <span class="badge badge--ghost text-xs ml-2">Alt Kategori</span>
                                    </td>
                                    <td class="p-3 text-xs text-muted"><?= htmlspecialchars($child->description ?? '-') ?></td>
                                    <td class="p-3 text-xs"><span class="badge badge--secondary"><?= htmlspecialchars($child->layout_type ?? 'compact') ?></span></td>
                                    <td class="p-3 text-right">
                                        <form action="<?= url('/admin/categories/delete/' . $child->id) ?>" method="POST" style="display:inline;" onsubmit="return confirm('Alt kategoriyi silmek istiyor musunuz?');">
                                            <button type="submit" class="btn btn--danger btn--xs">Sil</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="p-6 text-center text-muted">Henüz kayıtlı kategori bulunmamaktadır.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
