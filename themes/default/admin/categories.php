<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-folder-tree text-brand-600"></i>
                <span><?= __('admin.modules.categories.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Manage parent-child category tree, left side icons, descriptions, and layout modes.</p>
        </div>
        <button type="button" onclick="document.getElementById('createCategoryModal').classList.toggle('hidden')" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span><?= __('admin.common.create') ?> Category</span>
        </button>
    </div>

    <!-- Create Category Form Card -->
    <div id="createCategoryModal" class="bg-dark-surface border border-dark-border rounded-xl p-6 hidden shadow-xl">
        <h4 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-folder-plus text-brand-600"></i>
            <span>Add New Category / Subcategory</span>
        </h4>
        <form action="<?= route('admin.categories.store') ?>" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Category Name</label>
                <input type="text" name="name" required class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none" placeholder="e.g. PHP Architecture">
            </div>
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Slug (Optional)</label>
                <input type="text" name="slug" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none" placeholder="php-architecture">
            </div>
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-dark-muted mb-1">Short Description</label>
                <textarea name="description" rows="2" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none" placeholder="Category summary..."></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Parent Category</label>
                <select name="parent_id" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none">
                    <option value="">-- Main Root Category --</option>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c->id ?>"><?= htmlspecialchars($c->name) ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Left Icon / Emoji</label>
                <input type="text" name="icon" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none" value="📁">
            </div>
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Layout Mode</label>
                <select name="layout_type" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none">
                    <option value="large">Large Category Card</option>
                    <option value="compact">Compact / Small Category</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-dark-muted mb-1">Order Position</label>
                <input type="number" name="order_position" value="0" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-2 text-sm text-white focus:border-brand-600 outline-none">
            </div>
            <div class="md:col-span-2 flex justify-end gap-3 mt-3">
                <button type="button" onclick="document.getElementById('createCategoryModal').classList.add('hidden')" class="px-4 py-2 rounded-lg text-xs font-semibold text-dark-muted hover:text-white bg-dark-bg hover:bg-dark-hover transition-all">Cancel</button>
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2 rounded-lg shadow-md shadow-brand-600/30 transition-all">Save Category</button>
            </div>
        </form>
    </div>

    <!-- Category Tree View Table Card -->
    <div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border">
                <tr>
                    <th class="px-6 py-3">Icon</th>
                    <th class="px-6 py-3">Category Name</th>
                    <th class="px-6 py-3">Description</th>
                    <th class="px-6 py-3">Layout</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-border">
                <?php if (!empty($categoryTree)): ?>
                    <?php foreach ($categoryTree as $treeNode): ?>
                        <?php $cat = $treeNode['category']; ?>
                        <tr class="hover:bg-dark-hover/50 transition-colors font-semibold">
                            <td class="px-6 py-4 text-2xl"><?= htmlspecialchars($cat->icon ?? '📁') ?></td>
                            <td class="px-6 py-4 text-white font-bold text-sm">
                                <?= htmlspecialchars($cat->name) ?>
                                <span class="px-2 py-0.5 rounded text-[10px] bg-dark-bg text-dark-muted border border-dark-border ml-2 font-mono">ID: <?= $cat->id ?></span>
                            </td>
                            <td class="px-6 py-4 text-dark-muted"><?= htmlspecialchars($cat->description ?? '-') ?></td>
                            <td class="px-6 py-4"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-500 uppercase"><?= htmlspecialchars($cat->layout_type ?? 'large') ?></span></td>
                            <td class="px-6 py-4 text-right">
                                <form action="<?= route('admin.categories.delete', ['id' => $cat->id]) ?>" method="POST" class="inline" onsubmit="return confirm('Delete this category?');">
                                    <button type="submit" class="bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-600/30 transition-all">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php if (!empty($treeNode['children'])): ?>
                            <?php foreach ($treeNode['children'] as $child): ?>
                                <tr class="hover:bg-dark-hover/50 transition-colors bg-dark-bg/40 text-xs">
                                    <td class="px-6 py-3 pl-12 text-lg text-brand-500">└── <?= htmlspecialchars($child->icon ?? '🏷️') ?></td>
                                    <td class="px-6 py-3 pl-12 text-slate-300">
                                        <?= htmlspecialchars($child->name) ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] bg-dark-elevated text-dark-muted ml-2">Subcategory</span>
                                    </td>
                                    <td class="px-6 py-3 text-dark-muted"><?= htmlspecialchars($child->description ?? '-') ?></td>
                                    <td class="px-6 py-3"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-cyan-500/15 text-cyan-400 uppercase"><?= htmlspecialchars($child->layout_type ?? 'compact') ?></span></td>
                                    <td class="px-6 py-3 text-right">
                                        <form action="<?= route('admin.categories.delete', ['id' => $child->id]) ?>" method="POST" class="inline" onsubmit="return confirm('Delete subcategory?');">
                                            <button type="submit" class="bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-600/30 transition-all">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-dark-muted">No categories created yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
