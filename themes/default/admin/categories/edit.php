<?php

declare(strict_types=1);

$updateUrl = route('admin.categories.update', ['id' => $category->id]);
$cancelUrl = route('admin.categories');

$popularIcons = [
    'fa-folder', 'fa-comments', 'fa-layer-group', 'fa-tags', 'fa-laptop-code', 'fa-gamepad',
    'fa-heart', 'fa-shield-halved', 'fa-star', 'fa-lightbulb', 'fa-book', 'fa-newspaper',
    'fa-bullhorn', 'fa-rocket', 'fa-fire', 'fa-wrench', 'fa-gear', 'fa-globe',
    'fa-headset', 'fa-music', 'fa-camera', 'fa-video', 'fa-cart-shopping', 'fa-chart-line',
    'fa-graduation-cap', 'fa-trophy', 'fa-gem', 'fa-bolt', 'fa-code', 'fa-terminal',
    'fa-bug', 'fa-circle-question', 'fa-circle-info', 'fa-thumbs-up', 'fa-compass', 'fa-magnifying-glass',
    'fa-image', 'fa-lock', 'fa-box', 'fa-palette', 'fa-phone', 'fa-paper-plane',
    'fa-gift', 'fa-cloud', 'fa-bell', 'fa-briefcase', 'fa-user-group', 'fa-brain'
];

$currentIcon = $category->icon ?? 'fa-folder';
$currentImage = $category->image ?? '';
?>

<div class="space-y-6 max-w-5xl mx-auto">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-dark-surface border border-dark-border/80 rounded-2xl p-5 shadow-xl">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30 shrink-0">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-white tracking-tight m-0 flex items-center gap-2">
                    <span><?= htmlspecialchars(__('admin.modules.categories.edit_category'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-brand-400 font-bold text-base">(<?= htmlspecialchars($category->name) ?>)</span>
                </h1>
                <p class="text-xs text-dark-muted m-0 mt-0.5">Kategori bilgilerini, ikonunu ve ayarlarını güncelleyin</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= $cancelUrl ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-white border border-dark-border transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <button type="submit" form="categoryEditForm" class="px-5 py-2 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-lg shadow-brand-600/30 flex items-center gap-2 cursor-pointer border-0">
                <i class="fa-solid fa-check"></i>
                <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <!-- FORM -->
    <form id="categoryEditForm" action="<?= $updateUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>

        <!-- KATEGORİ ADI VE OTOMATİK SLUG KARTI -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-lg space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Kategori Adı -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-heading text-brand-500"></i>
                        <span><?= htmlspecialchars(__('admin.modules.categories.name'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <input type="text" id="inputCatName" name="name" required value="<?= htmlspecialchars($category->name) ?>"
                           class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
                </div>

                <!-- Slug ve Otomatik Slug Switch -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-dark-muted flex items-center gap-2 m-0">
                            <i class="fa-solid fa-link text-indigo-400"></i>
                            <span><?= htmlspecialchars(__('admin.modules.categories.slug'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        
                        <!-- Otomatik Slug Toggle -->
                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <span class="text-[11px] font-semibold text-dark-muted">Otomatik Slug</span>
                            <div class="relative shrink-0 w-8 h-4">
                                <input type="checkbox" id="toggleAutoSlug" class="sr-only peer">
                                <div class="w-8 h-4 bg-dark-bg rounded-full peer-checked:bg-brand-600 transition-colors pointer-events-none"></div>
                                <div class="absolute top-0.5 left-0.5 w-3 h-3 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-4 shadow-sm pointer-events-none"></div>
                            </div>
                        </label>
                    </div>
                    <div class="relative">
                        <input type="text" id="inputCatSlug" name="slug" value="<?= htmlspecialchars($category->slug) ?>"
                               class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors shadow-inner font-mono text-brand-300">
                        <span id="slugLockIcon" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none">
                            <i class="fa-solid fa-lock-open text-amber-400"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- İKON EMOJİ VE GÖRSEL SEÇİM KARTI -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-lg space-y-4">
            <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                <label class="text-xs font-semibold uppercase tracking-wider text-white flex items-center gap-2">
                    <i class="fa-solid fa-icons text-amber-400"></i>
                    <span>Kategori İkonu ve Görseli</span>
                </label>

                <!-- Canlı Önizleme Kutusu -->
                <div class="flex items-center gap-3 bg-dark-bg px-3 py-1.5 rounded-xl border border-dark-border">
                    <span class="text-[11px] font-bold text-dark-muted">Önizleme:</span>
                    <div id="iconPreviewContainer" class="w-7 h-7 rounded-lg bg-brand-600/20 border border-brand-600/40 text-brand-400 flex items-center justify-center text-sm font-bold overflow-hidden">
                        <?php if (!empty($currentImage)): ?>
                            <img src="<?= htmlspecialchars($currentImage) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i id="iconPreviewEl" class="fa-solid <?= htmlspecialchars($currentIcon) ?>"></i>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB BUTONLARI -->
            <div class="flex items-center gap-2 border-b border-dark-border/60 pb-2">
                <button type="button" id="tabBtnIcon" class="px-4 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-1.5">
                    <i class="fa-solid fa-icons"></i>
                    <span>FontAwesome İkon Seçici (45+)</span>
                </button>
                <button type="button" id="tabBtnImage" class="px-4 py-1.5 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-white transition-all cursor-pointer border-0 flex items-center gap-1.5">
                    <i class="fa-solid fa-image"></i>
                    <span>Özel Görsel / Resim Yükle</span>
                </button>
            </div>

            <!-- TAB 1: FONTAWESOME ICON IZGARASI -->
            <div id="tabContentIcon" class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="relative flex-1">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="inputIconSearch" placeholder="İkon ara (örn: code, heart, star)..."
                               class="w-full bg-dark-bg border border-dark-border/80 rounded-lg pl-8 pr-3 py-1.5 text-xs text-white placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors">
                    </div>
                    <div class="w-48">
                        <input type="text" id="inputCatIcon" name="icon" value="<?= htmlspecialchars($currentIcon) ?>" placeholder="fa-folder"
                               class="w-full bg-dark-bg border border-dark-border/80 rounded-lg px-3 py-1.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors font-mono">
                    </div>
                </div>

                <!-- 48+ İkon Izgarası -->
                <div id="iconGrid" class="grid grid-cols-6 sm:grid-cols-8 md:grid-cols-12 gap-2 max-h-48 overflow-y-auto p-2 bg-dark-bg/60 rounded-xl border border-dark-border/60">
                    <?php foreach ($popularIcons as $ico): ?>
                        <button type="button" data-icon-code="<?= $ico ?>" 
                                class="icon-picker-item w-9 h-9 rounded-xl border border-dark-border bg-dark-surface hover:bg-brand-600/20 hover:border-brand-500 text-dark-muted hover:text-white flex items-center justify-center text-sm transition-all cursor-pointer <?= $ico === $currentIcon ? 'border-brand-500 bg-brand-600/20 text-brand-400 font-bold' : '' ?>"
                                title="<?= $ico ?>">
                            <i class="fa-solid <?= $ico ?>"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB 2: RESİM URL / YÜKLEME -->
            <div id="tabContentImage" class="hidden space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-cloud-arrow-up text-brand-400"></i>
                        <span>Cihazdan Görsel Dosyası Yükle</span>
                    </label>
                    <div class="fb-upload-zone" id="zone_inputCatImageFile">
                        <input type="file" id="inputCatImageFile" name="image_file" accept="image/*" class="fb-upload-input" tabindex="-1">
                        <div class="fb-upload-idle">
                            <div class="fb-upload-icon-ring">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <p class="fb-upload-title">Görsel yüklemek için <span>göz atın</span> veya sürükleyin</p>
                            <p class="fb-upload-hint">JPG, PNG, GIF, WebP, SVG &middot; maks. 5 MB</p>
                        </div>
                        <div class="fb-upload-filled" style="display:none">
                            <div class="fb-upload-thumb-wrap">
                                <img class="fb-upload-thumb" src="" alt="">
                                <div class="fb-upload-file-icon" style="display:none"><i class="fa-solid fa-file-image"></i></div>
                            </div>
                            <div class="fb-upload-meta">
                                <span class="fb-upload-fname"></span>
                                <span class="fb-upload-fsize"></span>
                            </div>
                            <button type="button" class="fb-upload-remove" title="Kaldır"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>
                </div>

                <div class="relative flex items-center justify-center my-1">
                    <div class="border-t border-dark-border/60 w-full"></div>
                    <span class="absolute bg-dark-surface px-3 text-[10px] font-bold text-dark-muted uppercase">VEYA HARİCİ RESİM URL</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-link text-indigo-400"></i>
                        <span>Resim Adresi (URL)</span>
                    </label>
                    <input type="text" id="inputCatImage" name="image" value="<?= htmlspecialchars($currentImage) ?>" placeholder="https://example.com/category-banner.png"
                           class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors font-mono">
                </div>
            </div>
        </div>

        <!-- ÜST KATEGORİ VE DÜZEN TİPİ KARTI -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-lg space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Üst Kategori -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-sitemap text-emerald-400"></i>
                        <span><?= htmlspecialchars(__('admin.modules.categories.parent'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <select id="selectParentId" name="parent_id" data-searchable="true" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                        <option value="">-- <?= htmlspecialchars(__('admin.modules.categories.parent'), ENT_QUOTES, 'UTF-8') ?> Seçiniz (Yok) --</option>
                        <?php foreach ($categories ?? [] as $c): ?>
                            <?php if ($c->id !== $category->id): ?>
                                <option value="<?= $c->id ?>" <?= $category->parent_id == $c->id ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c->name) ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Düzen Tipi -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-table-cells-large text-purple-400"></i>
                        <span><?= htmlspecialchars(__('admin.modules.categories.layout_mode'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <select name="layout_type" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                        <option value="large" <?= ($category->layout_type ?? '') === 'large' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.categories.large_card'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="compact" <?= ($category->layout_type ?? '') === 'compact' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.categories.compact_card'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </div>
            </div>
        </div>

        <!-- AÇIKLAMA VE SIRALAMA KARTI -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-lg space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <!-- Açıklama (2 sütun) -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-align-left text-brand-400"></i>
                        <span><?= htmlspecialchars(__('admin.modules.categories.description'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <textarea name="description" rows="3" placeholder="Kategori açıklaması..."
                              class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors shadow-inner"><?= htmlspecialchars($category->description ?? '') ?></textarea>
                </div>

                <!-- Sıralama -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-arrow-down-1-9 text-rose-400"></i>
                        <span><?= htmlspecialchars(__('admin.modules.categories.order'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <input type="number" name="order_position" value="<?= (int)($category->order_position ?? 0) ?>" min="0"
                           class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                </div>
        <!-- KATEGORİ ERİŞİM İZİNLERİ KARTI -->
        <?php $roles = $selectedRoles ?? []; $accType = $category->access_type ?? 'whitelist'; ?>
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-lg space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-dark-border/60">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-0.5 flex items-center gap-2">
                        <i class="fa-solid fa-user-shield text-amber-400"></i>
                        <span>Kategori Erişim İzinleri (Roller)</span>
                    </label>
                    <p class="text-[11px] text-dark-muted m-0">Rollerin kategoriye erişimini Whitelist (İzin Ver) veya Blacklist (Engelle) mantığıyla yönetin.</p>
                </div>
                <!-- ACCESS MODE TOGGLE -->
                <div class="flex items-center gap-2 bg-dark-bg p-1 rounded-xl border border-dark-border shrink-0">
                    <label class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg cursor-pointer text-xs font-bold transition-all <?= $accType === 'whitelist' ? 'text-emerald-400 bg-emerald-500/15 border border-emerald-500/30' : 'text-dark-muted hover:text-emerald-400' ?>">
                        <input type="radio" name="access_type" value="whitelist" <?= $accType === 'whitelist' ? 'checked' : '' ?> class="accent-emerald-500">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Whitelist (İzin Ver)</span>
                    </label>
                    <label class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg cursor-pointer text-xs font-bold transition-all <?= $accType === 'blacklist' ? 'text-rose-400 bg-rose-500/15 border border-rose-500/30' : 'text-dark-muted hover:text-rose-400' ?>">
                        <input type="radio" name="access_type" value="blacklist" <?= $accType === 'blacklist' ? 'checked' : '' ?> class="accent-rose-500">
                        <i class="fa-solid fa-ban"></i>
                        <span>Blacklist (Engelle)</span>
                    </label>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                <label class="flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-500/40 cursor-pointer transition-all">
                    <input type="checkbox" name="allowed_roles[]" value="admin" <?= in_array('admin', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-brand-600 rounded border-dark-border focus:ring-brand-600 bg-dark-surface">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span class="text-xs font-bold text-white">Yöneticiler (Admin)</span>
                    </div>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-500/40 cursor-pointer transition-all">
                    <input type="checkbox" name="allowed_roles[]" value="moderator" <?= in_array('moderator', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-brand-600 rounded border-dark-border focus:ring-brand-600 bg-dark-surface">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                        <span class="text-xs font-bold text-white">Moderatörler</span>
                    </div>
                </label>
                <label class="flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-500/40 cursor-pointer transition-all">
                    <input type="checkbox" name="allowed_roles[]" value="member" <?= in_array('member', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-brand-600 rounded border-dark-border focus:ring-brand-600 bg-dark-surface">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="text-xs font-bold text-white">Kayıtlı Üyeler</span>
                    </div>
                </label>
            </div>
        </div>

        <!-- YENİDEN TASARLANMIŞ AKTİFLİK DURUM KARTI -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-lg">
            <label class="flex items-center justify-between p-2 cursor-pointer group">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-eye text-base"></i>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-white group-hover:text-emerald-400 transition-colors">Kategori Durumu (Aktiflik)</span>
                        <span class="block text-[11px] text-dark-muted mt-0.5">Kategori sitede ve konu ekleme listelerinde görünür olur</span>
                    </div>
                </div>
                <div class="relative shrink-0 w-11 h-6">
                    <input type="checkbox" name="is_active" value="1" <?= !empty($category->is_active) ? 'checked' : '' ?> class="sr-only peer">
                    <div class="w-11 h-6 bg-dark-bg rounded-full peer-checked:bg-emerald-500 transition-colors pointer-events-none"></div>
                    <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-5 shadow-md pointer-events-none"></div>
                </div>
            </label>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputName = document.getElementById('inputCatName');
    const inputSlug = document.getElementById('inputCatSlug');
    const toggleAutoSlug = document.getElementById('toggleAutoSlug');
    const slugLockIcon = document.getElementById('slugLockIcon');

    // Turkish Slugifier Helper
    function slugify(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/i̇/g, 'i')
            .replace(/ı/g, 'i')
            .replace(/ğ/g, 'g')
            .replace(/ü/g, 'u')
            .replace(/ş/g, 's')
            .replace(/ö/g, 'o')
            .replace(/ç/g, 'c')
            .replace(/[^a-z0-9 -]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-+|-+$/g, '');
    }

    function updateSlug() {
        if (toggleAutoSlug.checked) {
            inputSlug.value = slugify(inputName.value);
        }
    }

    inputName.addEventListener('input', updateSlug);

    toggleAutoSlug.addEventListener('change', function() {
        if (this.checked) {
            inputSlug.readOnly = true;
            inputSlug.classList.add('readonly:cursor-not-allowed', 'bg-dark-bg/60');
            inputSlug.classList.remove('bg-dark-bg');
            slugLockIcon.innerHTML = '<i class="fa-solid fa-lock text-emerald-400"></i>';
            updateSlug();
        } else {
            inputSlug.readOnly = false;
            inputSlug.classList.remove('readonly:cursor-not-allowed', 'bg-dark-bg/60');
            inputSlug.classList.add('bg-dark-bg');
            slugLockIcon.innerHTML = '<i class="fa-solid fa-lock-open text-amber-400"></i>';
        }
    });

    // Icon Picker Logic
    const inputCatIcon = document.getElementById('inputCatIcon');
    const inputCatImage = document.getElementById('inputCatImage');
    const inputCatImageFile = document.getElementById('inputCatImageFile');
    const iconPreviewContainer = document.getElementById('iconPreviewContainer');
    const inputIconSearch = document.getElementById('inputIconSearch');
    const iconItems = document.querySelectorAll('.icon-picker-item');

    function updatePreview() {
        if (inputCatImageFile && inputCatImageFile.files && inputCatImageFile.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                iconPreviewContainer.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
            };
            reader.readAsDataURL(inputCatImageFile.files[0]);
            return;
        }

        const imgVal = inputCatImage ? inputCatImage.value.trim() : '';
        if (imgVal !== '') {
            iconPreviewContainer.innerHTML = `<img src="${imgVal}" class="w-full h-full object-cover">`;
            return;
        }

        const iconVal = inputCatIcon.value.trim() || 'fa-folder';
        iconPreviewContainer.innerHTML = `<i id="iconPreviewEl" class="fa-solid ${iconVal}"></i>`;
    }

    iconItems.forEach(item => {
        item.addEventListener('click', function() {
            const code = this.getAttribute('data-icon-code');
            inputCatIcon.value = code;
            iconItems.forEach(i => i.classList.remove('border-brand-500', 'bg-brand-600/20', 'text-brand-400', 'font-bold'));
            this.classList.add('border-brand-500', 'bg-brand-600/20', 'text-brand-400', 'font-bold');
            updatePreview();
        });
    });

    if (inputCatIcon) {
        inputCatIcon.addEventListener('input', updatePreview);
    }
    if (inputCatImage) {
        inputCatImage.addEventListener('input', updatePreview);
    }
    if (inputCatImageFile) {
        inputCatImageFile.addEventListener('change', updatePreview);
    }

    if (inputIconSearch) {
        inputIconSearch.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            iconItems.forEach(item => {
                const code = item.getAttribute('data-icon-code') || '';
                if (q === '' || code.includes(q)) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }

    // Tabs logic
    const tabBtnIcon = document.getElementById('tabBtnIcon');
    const tabBtnImage = document.getElementById('tabBtnImage');
    const tabContentIcon = document.getElementById('tabContentIcon');
    const tabContentImage = document.getElementById('tabContentImage');

    tabBtnIcon.addEventListener('click', function() {
        tabBtnIcon.className = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-1.5';
        tabBtnImage.className = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-white transition-all cursor-pointer border-0 flex items-center gap-1.5';
        tabContentIcon.classList.remove('hidden');
        tabContentImage.classList.add('hidden');
    });

    tabBtnImage.addEventListener('click', function() {
        tabBtnImage.className = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-1.5';
        tabBtnIcon.className = 'px-4 py-1.5 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-white transition-all cursor-pointer border-0 flex items-center gap-1.5';
        tabContentImage.classList.remove('hidden');
        tabContentIcon.classList.add('hidden');
    });
});
</script>
