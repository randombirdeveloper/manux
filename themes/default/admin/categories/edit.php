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

<div class="space-y-7 max-w-5xl mx-auto pb-10">
    <!-- HEADER CARD -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-dark-surface border border-dark-border/60 rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30 shrink-0">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-dark-text tracking-tight m-0 flex items-center gap-2">
                    <span><?= htmlspecialchars(__('admin.modules.categories.edit_category'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="text-brand-500 font-bold text-base">(<?= htmlspecialchars($category->name) ?>)</span>
                </h1>
                <p class="text-xs text-dark-muted m-0 mt-1">Kategori bilgilerini, ikonunu ve hiyerarşi izinlerini güncelleyin</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="<?= $cancelUrl ?>" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-dark-bg hover:bg-dark-hover text-dark-muted hover:text-dark-text border border-dark-border/60 transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <button type="submit" form="categoryEditForm" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-lg shadow-brand-600/30 flex items-center gap-2 cursor-pointer border-0">
                <i class="fa-solid fa-check"></i>
                <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <!-- FORM -->
    <form id="categoryEditForm" action="<?= $updateUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= function_exists('csrf_field') ? csrf_field() : '' ?>

        <!-- KATEGORİ ADI VE OTOMATİK SLUG KARTI -->
        <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
                <div class="w-8 h-8 rounded-xl bg-brand-500/10 text-brand-500 flex items-center justify-center text-sm shrink-0">
                    <i class="fa-solid fa-heading"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-dark-text m-0">Kategori Tanımlaması</h2>
                    <p class="text-[11px] text-dark-muted m-0 mt-0.5">Kategorinizin görünen adını ve URL bağlantısını güncelleyin</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Kategori Adı -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <span><?= htmlspecialchars(__('admin.modules.categories.name'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="inputCatName" name="name" required value="<?= htmlspecialchars($category->name) ?>"
                           class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
                </div>

                <!-- Slug ve Otomatik Slug Switch -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-semibold uppercase tracking-wider text-dark-muted flex items-center gap-2 m-0">
                            <span><?= htmlspecialchars(__('admin.modules.categories.slug'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        
                        <!-- Minimalist Kaymalı Otomatik Slug Switch -->
                        <label class="flex items-center gap-2 cursor-pointer select-none group">
                            <span class="text-xs font-semibold text-dark-muted group-hover:text-dark-text transition-colors">Otomatik Slug</span>
                            <div class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" id="toggleAutoSlug" class="sr-only peer">
                                <div class="custom-switch-track switch-brand"></div>
                            </div>
                        </label>
                    </div>
                    <div class="relative">
                        <input type="text" id="inputCatSlug" name="slug" value="<?= htmlspecialchars($category->slug) ?>"
                               class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors shadow-inner font-mono text-brand-500">
                        <span id="slugLockIcon" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none">
                            <i class="fa-solid fa-lock-open text-amber-500"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- İKON EMOJİ VE GÖRSEL SEÇİM KARTI -->
        <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-dark-border/60">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center text-sm shrink-0">
                        <i class="fa-solid fa-icons"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-dark-text m-0">Kategori İkonu ve Görseli</h2>
                        <p class="text-[11px] text-dark-muted m-0 mt-0.5">Forum listelerinde görünecek ikonu veya özel görseli belirleyin</p>
                    </div>
                </div>

                <!-- Canlı Önizleme Kutusu -->
                <div class="flex items-center gap-3 bg-dark-bg px-3.5 py-1.5 rounded-xl border border-dark-border/60">
                    <span class="text-[11px] font-bold text-dark-muted">Önizleme:</span>
                    <div id="iconPreviewContainer" class="w-8 h-8 rounded-lg bg-brand-600/20 border border-brand-600/40 text-brand-500 flex items-center justify-center text-base font-bold overflow-hidden">
                        <?php if (!empty($currentImage)): ?>
                            <img src="<?= htmlspecialchars($currentImage) ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <i id="iconPreviewEl" class="fa-solid <?= htmlspecialchars($currentIcon) ?>"></i>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB BUTONLARI -->
            <div class="flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <button type="button" id="tabBtnIcon" class="px-4 py-2 rounded-xl text-xs font-bold bg-brand-600 text-white transition-all cursor-pointer border-0 flex items-center gap-2">
                    <i class="fa-solid fa-icons"></i>
                    <span>FontAwesome İkon Seçici (48+)</span>
                </button>
                <button type="button" id="tabBtnImage" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-bg text-dark-muted hover:text-brand-600 border border-dark-border/60 transition-all cursor-pointer flex items-center gap-2">
                    <i class="fa-solid fa-image"></i>
                    <span>Özel Görsel / Resim Yükle</span>
                </button>
            </div>

            <!-- TAB 1: FONTAWESOME ICON IZGARASI -->
            <div id="tabContentIcon" class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="relative flex-1">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" id="inputIconSearch" placeholder="İkon ara (örn: code, heart, star)..."
                               class="w-full bg-dark-bg border border-dark-border/60 rounded-xl pl-9 pr-3 py-2 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors">
                    </div>
                    <div class="w-48">
                        <input type="text" id="inputCatIcon" name="icon" value="<?= htmlspecialchars($currentIcon) ?>" placeholder="fa-folder"
                               class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors font-mono">
                    </div>
                </div>

                <!-- 48+ İkon Izgarası -->
                <div id="iconGrid" class="flex flex-wrap gap-2.5 max-h-52 overflow-y-auto p-3.5 bg-dark-bg/60 rounded-xl border border-dark-border/60">
                    <?php foreach ($popularIcons as $ico): ?>
                        <button type="button" data-icon-code="<?= $ico ?>" 
                                class="icon-picker-item w-10 h-10 shrink-0 rounded-xl border border-dark-border/60 bg-dark-surface hover:bg-brand-600/20 hover:border-brand-500 text-dark-muted hover:text-brand-500 flex items-center justify-center text-base transition-all cursor-pointer <?= $ico === $currentIcon ? 'border-brand-500 bg-brand-600/20 text-brand-500 font-bold' : '' ?>"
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
                        <i class="fa-solid fa-cloud-arrow-up text-brand-500"></i>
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
                        <div class="fb-upload-filled hidden">
                            <div class="fb-upload-file-preview">
                                <div class="fb-upload-file-icon hidden"><i class="fa-solid fa-file-image"></i></div>
                            </div>
                            <div class="fb-upload-meta">
                                <span class="fb-upload-fname"></span>
                                <span class="fb-upload-fsize"></span>
                            </div>
                            <button type="button" class="fb-upload-remove" title="Kaldır"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>
                </div>

                <div class="relative flex items-center justify-center my-2">
                    <div class="border-t border-dark-border/60 w-full"></div>
                    <span class="absolute bg-dark-surface px-3 text-[10px] font-bold text-dark-muted uppercase tracking-wider">VEYA HARİCİ RESİM URL</span>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-link text-indigo-500"></i>
                        <span>Resim Adresi (URL)</span>
                    </label>
                    <input type="text" id="inputCatImage" name="image" value="<?= htmlspecialchars($currentImage) ?>" placeholder="https://example.com/category-banner.png"
                           class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors font-mono">
                </div>
            </div>
        </div>

        <!-- ÜST KATEGORİ VE DÜZEN TİPİ KARTI -->
        <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-500 flex items-center justify-center text-sm shrink-0">
                    <i class="fa-solid fa-sitemap"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-dark-text m-0">Hiyerarşi ve Düzen Ayarları</h2>
                    <p class="text-[11px] text-dark-muted m-0 mt-0.5">Kategorinizin üst kategorisini ve liste görünüm tipini seçin</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Üst Kategori -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <span><?= htmlspecialchars(__('admin.modules.categories.parent'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <select id="selectParentId" name="parent_id" data-searchable="true" class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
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
                        <span><?= htmlspecialchars(__('admin.modules.categories.layout_mode'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <select name="layout_type" class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
                        <option value="large" <?= ($category->layout_type ?? '') === 'large' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.categories.large_card'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="compact" <?= ($category->layout_type ?? '') === 'compact' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.categories.compact_card'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                </div>
            </div>
        </div>

        <!-- AÇIKLAMA VE SIRALAMA KARTI -->
        <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5">
            <div class="flex items-center gap-3 pb-3 border-b border-dark-border/60">
                <div class="w-8 h-8 rounded-xl bg-purple-500/10 text-purple-500 flex items-center justify-center text-sm shrink-0">
                    <i class="fa-solid fa-align-left"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-dark-text m-0">Açıklama ve Sıralama</h2>
                    <p class="text-[11px] text-dark-muted m-0 mt-0.5">Kategori detay bilgisi ve liste içi sıra numarasını tanımlayın</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Açıklama (2 sütun) -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <span><?= htmlspecialchars(__('admin.modules.categories.description'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <textarea name="description" rows="3" placeholder="Kategori açıklaması..."
                              class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner"><?= htmlspecialchars($category->description ?? '') ?></textarea>
                </div>

                <!-- Sıralama -->
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                        <span><?= htmlspecialchars(__('admin.modules.categories.order'), ENT_QUOTES, 'UTF-8') ?></span>
                    </label>
                    <input type="number" name="order_position" value="<?= (int)($category->order_position ?? 0) ?>" min="0"
                           class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors">
                </div>
            </div>
        </div>

        <!-- KATEGORİ ERİŞİM İZİNLERİ KARTI (FULL WIDTH) -->
        <?php $roles = $selectedRoles ?? []; $accType = $category->access_type ?? 'whitelist'; ?>
        <div class="bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-5 w-full">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-dark-border/60">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-sm shrink-0">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-dark-text m-0">Kategori Erişim İzinleri</h2>
                        <p class="text-[11px] text-dark-muted m-0 mt-0.5">Kategoriye erişebilecek kullanıcı rollerini belirleyin</p>
                    </div>
                </div>

                <!-- ACCESS MODE TOGGLE -->
                <div class="flex items-center gap-2 bg-dark-bg p-1 rounded-xl border border-dark-border/60 shrink-0">
                    <label class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg cursor-pointer text-xs font-bold transition-all <?= $accType === 'whitelist' ? 'text-emerald-500 bg-emerald-500/15 border border-emerald-500/30' : 'text-dark-muted hover:text-emerald-500' ?>">
                        <input type="radio" name="access_type" value="whitelist" <?= $accType === 'whitelist' ? 'checked' : '' ?> class="accent-emerald-500">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Whitelist (İzin Ver)</span>
                    </label>
                    <label class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg cursor-pointer text-xs font-bold transition-all <?= $accType === 'blacklist' ? 'text-rose-500 bg-rose-500/15 border border-rose-500/30' : 'text-dark-muted hover:text-rose-500' ?>">
                        <input type="radio" name="access_type" value="blacklist" <?= $accType === 'blacklist' ? 'checked' : '' ?> class="accent-rose-500">
                        <i class="fa-solid fa-ban"></i>
                        <span>Blacklist (Engelle)</span>
                    </label>
                </div>
            </div>

            <!-- ROL SEÇİM İZGARASI -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-1">
                <!-- ADMIN -->
                <label class="relative flex flex-col justify-center p-4 rounded-xl bg-dark-bg border border-dark-border/60 hover:border-rose-500/50 cursor-pointer transition-all has-[:checked]:bg-rose-500/[0.06] has-[:checked]:border-rose-500/40 group">
                    <div class="flex items-center gap-2.5">
                        <input type="checkbox" name="allowed_roles[]" value="admin" <?= in_array('admin', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-rose-600 rounded border-dark-border/60 focus:ring-rose-500 bg-dark-surface accent-rose-600 cursor-pointer shrink-0">
                        <span class="text-xs font-bold text-dark-text group-hover:text-rose-400 transition-colors">Yöneticiler</span>
                    </div>
                    <div class="pl-6.5 mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-400 text-[10px] font-bold border border-rose-500/30">Admin Yetkisi</span>
                    </div>
                </label>

                <!-- MODERATOR -->
                <label class="relative flex flex-col justify-center p-4 rounded-xl bg-dark-bg border border-dark-border/60 hover:border-indigo-500/50 cursor-pointer transition-all has-[:checked]:bg-indigo-500/[0.06] has-[:checked]:border-indigo-500/40 group">
                    <div class="flex items-center gap-2.5">
                        <input type="checkbox" name="allowed_roles[]" value="moderator" <?= in_array('moderator', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 rounded border-dark-border/60 focus:ring-indigo-500 bg-dark-surface accent-indigo-600 cursor-pointer shrink-0">
                        <span class="text-xs font-bold text-dark-text group-hover:text-indigo-400 transition-colors">Moderatörler</span>
                    </div>
                    <div class="pl-6.5 mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-indigo-500/15 text-indigo-400 text-[10px] font-bold border border-indigo-500/30">Mod Yetkisi</span>
                    </div>
                </label>

                <!-- MEMBER -->
                <label class="relative flex flex-col justify-center p-4 rounded-xl bg-dark-bg border border-dark-border/60 hover:border-amber-500/50 cursor-pointer transition-all has-[:checked]:bg-amber-500/[0.06] has-[:checked]:border-amber-500/40 group">
                    <div class="flex items-center gap-2.5">
                        <input type="checkbox" name="allowed_roles[]" value="member" <?= in_array('member', $roles, true) ? 'checked' : '' ?> class="w-4 h-4 text-amber-600 rounded border-dark-border/60 focus:ring-amber-500 bg-dark-surface accent-amber-600 cursor-pointer shrink-0">
                        <span class="text-xs font-bold text-dark-text group-hover:text-amber-400 transition-colors">Kayıtlı Üyeler</span>
                    </div>
                    <div class="pl-6.5 mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-400 text-[10px] font-bold border border-amber-500/30">Standart Üye</span>
                    </div>
                </label>
            </div>
        </div>

        <!-- DİNAMİK EKLENTİ SEO FORMU (CATEGORY SEO HOOK) -->
        <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('category_form_seo', isset($category->id) ? (int)$category->id : null) ?>

        <!-- AKTİFLİK DURUM KARTI (FULL WIDTH) -->
        <div class="w-full">
            <label class="active-card-toggle flex items-center justify-between cursor-pointer group p-6 sm:p-7 rounded-2xl bg-dark-surface border border-dark-border/60 hover:border-emerald-500/50 transition-all has-[:checked]:bg-emerald-500/[0.08] has-[:checked]:border-emerald-500/40">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-500 group-hover:scale-105 transition-transform shrink-0">
                        <i class="fa-solid fa-eye text-base"></i>
                    </div>
                    <div>
                        <span class="block text-xs font-bold text-dark-text group-hover:text-emerald-500 transition-colors">Kategori Durumu (Aktiflik)</span>
                        <span class="block text-[11px] text-dark-muted mt-0.5">Kategori sitede ve konu ekleme listelerinde görünür olur</span>
                    </div>
                </div>
                <div class="relative inline-flex items-center shrink-0">
                    <input type="checkbox" name="is_active" value="1" <?= !empty($category->is_active) ? 'checked' : '' ?> class="sr-only peer">
                    <div class="custom-switch-track switch-emerald"></div>
                </div>
            </label>
        </div>
    </form>
</div>

<script src="<?= asset('js/admin-categories.js') ?>"></script>
