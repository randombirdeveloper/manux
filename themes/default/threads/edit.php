<?php

declare(strict_types=1);

$updateAction = function_exists('route') ? route('threads.update', ['id' => $thread->id]) : "/threads/{$thread->id}/edit";
?>
<div class="space-y-6 max-w-7xl mx-auto px-2 sm:px-4 py-4">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-dark-surface/90 border border-dark-border p-5 rounded-2xl shadow-xl backdrop-blur-md">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-brand-600 flex items-center justify-center text-white shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-pen-to-square text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-white tracking-wide m-0">
                    <?= htmlspecialchars(__('admin.modules.topics.edit_topic'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->title) ?>
                </h1>
                <p class="text-xs text-dark-muted mt-0.5 m-0">Konu detaylarını, içerik ve ayarlarını güncelleyin.</p>
            </div>
        </div>
        <a href="<?= function_exists('route') ? route('threads.show', ['id' => $thread->id]) : "/threads/{$thread->id}" ?>" class="bg-dark-bg hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2.5 rounded-xl border border-dark-border/80 transition-all flex items-center gap-2 no-underline">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <!-- Split Screen (Sol: Form & WYSIWYG, Sağ: Canlı Önizleme & Cevaplar) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- SOL TARAF: FORM VE EDITÖR (lg:col-span-7) -->
        <div class="lg:col-span-7 space-y-6">
            <form id="threadEditForm" action="<?= $updateAction ?>" method="POST" class="space-y-6">
                
                <!-- Başlık Kartı -->
                <div class="bg-dark-surface border border-dark-border/80 rounded-2xl p-5 shadow-lg space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-heading text-brand-500"></i>
                            <span><?= htmlspecialchars(__('messages.title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <div class="relative">
                            <input type="text" id="inputTitle" name="title" required value="<?= htmlspecialchars($thread->title) ?>"
                                   class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
                        </div>
                    </div>

                    <!-- Kategori ve Ön Ek Seçimi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                                <i class="fa-solid fa-folder text-amber-400"></i>
                                <span><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                            <select id="selectCategory" name="category_id" data-searchable="true" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                                <?php foreach ($categories ?? [] as $category): ?>
                                    <option value="<?= $category->id ?>" <?= $thread->category_id == $category->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category->name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                                <i class="fa-solid fa-tags text-indigo-400"></i>
                                <span>Konu Ön-Eki</span>
                            </label>
                            <select id="selectPrefix" name="prefix_id" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                                <option value="">(Ön Ek Yok)</option>
                                <?php foreach ($prefixes ?? [] as $prefix): ?>
                                    <option value="<?= $prefix->id ?>" <?= ($thread->prefix_id ?? null) == $prefix->id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($prefix->title ?? $prefix->name ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sabitleme & Kilitleme Seçenek Kartları -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Başa Sabitle Kartı -->
                    <label class="flex items-center justify-between p-4 rounded-2xl bg-dark-surface border border-dark-border/80 hover:border-emerald-500/50 cursor-pointer transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-thumbtack text-base"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white group-hover:text-emerald-400 transition-colors">Başa Sabitle</span>
                                <span class="block text-[11px] text-dark-muted">Konu en üst sırada yer alsın</span>
                            </div>
                        </div>
                        <div class="relative shrink-0 w-11 h-6">
                            <input type="checkbox" id="togglePinned" name="is_pinned" value="1" <?= !empty($thread->is_pinned) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-dark-bg rounded-full peer-checked:bg-emerald-500 transition-colors pointer-events-none"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-5 shadow-md pointer-events-none"></div>
                        </div>
                    </label>

                    <!-- Kilitle Kartı -->
                    <label class="flex items-center justify-between p-4 rounded-2xl bg-dark-surface border border-dark-border/80 hover:border-amber-500/50 cursor-pointer transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-lock text-base"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white group-hover:text-amber-400 transition-colors">Konuyu Kilitle</span>
                                <span class="block text-[11px] text-dark-muted">Yeni cevap yazılmasını kısıtla</span>
                            </div>
                        </div>
                        <div class="relative shrink-0 w-11 h-6">
                            <input type="checkbox" id="toggleLocked" name="is_locked" value="1" <?= !empty($thread->is_locked) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-dark-bg rounded-full peer-checked:bg-amber-500 transition-colors pointer-events-none"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-5 shadow-md pointer-events-none"></div>
                        </div>
                    </label>
                </div>

                <!-- WYSIWYG Editör Kartı -->
                <div class="bg-dark-surface border border-dark-border/80 rounded-2xl p-5 shadow-lg space-y-3">
                    <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                        <label class="text-xs font-semibold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-align-left text-brand-400"></i>
                            <span><?= htmlspecialchars(__('messages.content'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <button type="button" id="btnToggleCode" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-dark-bg hover:bg-dark-elevated text-dark-muted hover:text-white transition-all flex items-center gap-1.5 border border-dark-border">
                            <i class="fa-solid fa-code"></i>
                            <span>Kod / Zengin Metin</span>
                        </button>
                    </div>

                    <!-- WYSIWYG Toolbar -->
                    <div class="flex flex-wrap items-center gap-1 p-2 rounded-xl bg-dark-bg border border-dark-border/70 text-xs">
                        <button type="button" data-cmd="bold" title="Kalın (Bold)" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-bold"></i>
                        </button>
                        <button type="button" data-cmd="italic" title="İtalik (Italic)" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-italic"></i>
                        </button>
                        <button type="button" data-cmd="underline" title="Altı Çizili" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-underline"></i>
                        </button>
                        <button type="button" data-cmd="strikeThrough" title="Üstü Çizili" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-strikethrough"></i>
                        </button>
                        <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
                        <button type="button" data-cmd="formatBlock" data-val="h2" title="Başlık 2" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all font-bold">
                            H2
                        </button>
                        <button type="button" data-cmd="formatBlock" data-val="blockquote" title="Alıntı" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-quote-left"></i>
                        </button>
                        <button type="button" data-cmd="formatBlock" data-val="pre" title="Kod Bloğu" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-terminal"></i>
                        </button>
                        <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
                        <button type="button" data-cmd="insertUnorderedList" title="Maddeli Liste" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-list-ul"></i>
                        </button>
                        <button type="button" data-cmd="insertOrderedList" title="Numaralı Liste" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-list-ol"></i>
                        </button>
                        <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
                        <button type="button" id="btnInsertLink" title="Bağlantı Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-link"></i>
                        </button>
                        <button type="button" id="btnInsertImage" title="Görsel Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-image"></i>
                        </button>
                        <button type="button" id="btnInsertEmoji" title="Emoji Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-face-smile"></i>
                        </button>
                        <button type="button" data-cmd="removeFormat" title="Biçimi Temizle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-rose-400 hover:text-rose-300 transition-all ml-auto">
                            <i class="fa-solid fa-eraser"></i>
                        </button>
                    </div>

                    <!-- Rich Editable Area -->
                    <div id="editorVisual" contenteditable="true" 
                         class="min-h-[220px] max-h-[400px] overflow-y-auto bg-dark-bg border border-dark-border/80 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-brand-500 leading-relaxed shadow-inner">
                        <?= (string)($thread->content ?? '') ?>
                    </div>

                    <!-- Hidden Real Textarea -->
                    <textarea id="inputContent" name="content" rows="8" required class="hidden"><?= htmlspecialchars((string)($thread->content ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <?= \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('thread_form_seo') ?>

                <!-- Action Button -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="w-full sm:w-auto bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-bold text-xs px-6 py-3 rounded-xl transition-all shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Değişiklikleri Kaydet</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- SAĞ TARAF: CANLI ÖNİZLEME & CANLANDIRILMIŞ CEVAPLAR (lg:col-span-5) -->
        <div class="lg:col-span-5 space-y-6 sticky top-6">
            <div class="bg-dark-surface border border-dark-border/80 rounded-2xl p-5 shadow-2xl space-y-5">
                
                <!-- Card Header -->
                <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-400">
                        <i class="fa-solid fa-eye text-sm"></i>
                        <span>Canlı Konu & Cevaplar Önizlemesi</span>
                    </div>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-mono border border-emerald-500/20">Anlık Görünüm</span>
                </div>

                <!-- Preview Thread Header -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="previewPrefixBadge" class="hidden px-2.5 py-1 rounded-md text-[11px] font-bold bg-brand-600/20 text-brand-400 border border-brand-500/30">
                            <i class="fa-solid fa-tag mr-1"></i><span id="previewPrefixText">Ön-Ek</span>
                        </span>
                        <span id="previewCategoryBadge" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-dark-bg text-dark-muted border border-dark-border">
                            <i class="fa-solid fa-folder mr-1 text-amber-400"></i><span id="previewCategoryText">Genel</span>
                        </span>
                        <span id="previewPinnedBadge" class="<?= !empty($thread->is_pinned) ? '' : 'hidden' ?> px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            <i class="fa-solid fa-thumbtack mr-1"></i>Sabit Konu
                        </span>
                        <span id="previewLockedBadge" class="<?= !empty($thread->is_locked) ? '' : 'hidden' ?> px-2.5 py-1 rounded-md text-[11px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                            <i class="fa-solid fa-lock mr-1"></i>Kilitli Konu
                        </span>
                    </div>

                    <h2 id="previewTitle" class="text-lg font-bold text-white leading-snug m-0 break-words">
                        <?= htmlspecialchars($thread->title) ?>
                    </h2>

                    <!-- Author Info bar -->
                    <div class="flex items-center gap-3 text-xs text-dark-muted border-b border-dark-border/40 pb-3 pt-1">
                        <div class="w-7 h-7 rounded-full bg-brand-600/30 text-brand-300 font-bold flex items-center justify-center text-xs">
                            S
                        </div>
                        <div>
                            <span class="font-bold text-white">Siz (Düzenleyen)</span>
                            <span class="text-[10px] text-dark-muted block">Oluşturuldu: <?= htmlspecialchars($thread->created_at) ?> • <?= $thread->views ?? 0 ?> Görüntülenme</span>
                        </div>
                    </div>
                </div>

                <!-- Preview Formatted Body -->
                <div id="previewContent" class="text-xs text-dark-muted leading-relaxed space-y-2 min-h-[80px] p-3 rounded-xl bg-dark-bg/60 border border-dark-border/40 break-words">
                    <?= (string)($thread->content ?? '') ?>
                </div>

                <!-- Canlandırılmış Cevaplar Bölümü (Simulated Replies) -->
                <div class="pt-3 border-t border-dark-border/60 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-comments text-brand-400"></i>
                            <span>Canlandırılmış Cevaplar (<span id="simRepliesCount">2</span>)</span>
                        </h4>
                        <button type="button" id="btnAddSimReply" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-brand-600/20 hover:bg-brand-600 text-brand-300 hover:text-white transition-all border border-brand-500/30 flex items-center gap-1">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Örnek Cevap Ekle</span>
                        </button>
                    </div>

                    <!-- Simulated Replies List -->
                    <div id="simRepliesContainer" class="space-y-3">
                        
                        <!-- Sample Reply 1 -->
                        <div class="p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-indigo-600/40 text-indigo-300 font-bold flex items-center justify-center text-[10px]">
                                        A
                                    </div>
                                    <span class="font-bold text-white">Sistem Yöneticisi</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">Moderatör</span>
                                </div>
                                <span class="text-[10px] text-dark-muted font-mono">15dk önce</span>
                            </div>
                            <p class="text-xs text-dark-muted leading-relaxed m-0">
                                Güncellenen detaylar gayet açıklayıcı olmuş. Eline sağlık!
                            </p>
                        </div>

                        <!-- Sample Reply 2 -->
                        <div class="p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-emerald-600/40 text-emerald-300 font-bold flex items-center justify-center text-[10px]">
                                        M
                                    </div>
                                    <span class="font-bold text-white">MehmetYilmaz</span>
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Usta Üye</span>
                                </div>
                                <span class="text-[10px] text-dark-muted font-mono">8dk önce</span>
                            </div>
                            <p class="text-xs text-dark-muted leading-relaxed m-0">
                                Bilgilendirme için teşekkürler, faydalı bir güncelleme.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<!-- Interactive JS Script for WYSIWYG & Live Preview -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputTitle = document.getElementById('inputTitle');
    const selectCategory = document.getElementById('selectCategory');
    const selectPrefix = document.getElementById('selectPrefix');
    const togglePinned = document.getElementById('togglePinned');
    const toggleLocked = document.getElementById('toggleLocked');
    const editorVisual = document.getElementById('editorVisual');
    const inputContent = document.getElementById('inputContent');

    const previewTitle = document.getElementById('previewTitle');
    const previewCategoryText = document.getElementById('previewCategoryText');
    const previewPrefixBadge = document.getElementById('previewPrefixBadge');
    const previewPrefixText = document.getElementById('previewPrefixText');
    const previewPinnedBadge = document.getElementById('previewPinnedBadge');
    const previewLockedBadge = document.getElementById('previewLockedBadge');
    const previewContent = document.getElementById('previewContent');

    const btnAddSimReply = document.getElementById('btnAddSimReply');
    const simRepliesContainer = document.getElementById('simRepliesContainer');
    const simRepliesCount = document.getElementById('simRepliesCount');

    let isCodeMode = false;

    // Sync title
    function updateTitle() {
        const val = inputTitle.value.trim();
        previewTitle.textContent = val !== '' ? val : 'Konu Başlığı...';
    }
    inputTitle.addEventListener('input', updateTitle);

    // Sync Category
    function updateCategory() {
        if (selectCategory.options.length > 0) {
            const selectedText = selectCategory.options[selectCategory.selectedIndex].text;
            previewCategoryText.textContent = selectedText;
        }
    }
    selectCategory.addEventListener('change', updateCategory);
    updateCategory();

    // Sync Prefix
    function updatePrefix() {
        if (selectPrefix.value !== '') {
            const selectedText = selectPrefix.options[selectPrefix.selectedIndex].text;
            previewPrefixText.textContent = selectedText;
            previewPrefixBadge.classList.remove('hidden');
        } else {
            previewPrefixBadge.classList.add('hidden');
        }
    }
    selectPrefix.addEventListener('change', updatePrefix);
    updatePrefix();

    // Sync Pinned & Locked toggles
    togglePinned.addEventListener('change', function() {
        if (this.checked) {
            previewPinnedBadge.classList.remove('hidden');
        } else {
            previewPinnedBadge.classList.add('hidden');
        }
    });

    toggleLocked.addEventListener('change', function() {
        if (this.checked) {
            previewLockedBadge.classList.remove('hidden');
        } else {
            previewLockedBadge.classList.add('hidden');
        }
    });

    // WYSIWYG syncing
    function updateContent() {
        if (!isCodeMode) {
            inputContent.value = editorVisual.innerHTML;
            previewContent.innerHTML = editorVisual.innerHTML.trim() !== '' ? editorVisual.innerHTML : 'İçerik önizlemesi...';
        } else {
            inputContent.value = editorVisual.textContent;
            previewContent.innerHTML = editorVisual.textContent.trim() !== '' ? editorVisual.textContent : 'İçerik önizlemesi...';
        }
    }
    editorVisual.addEventListener('input', updateContent);

    // Toolbar Command handlers
    document.querySelectorAll('.wysiwyg-btn[data-cmd]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const cmd = this.getAttribute('data-cmd');
            const val = this.getAttribute('data-val') || null;
            document.execCommand(cmd, false, val);
            updateContent();
        });
    });

    // Link insertion
    document.getElementById('btnInsertLink')?.addEventListener('click', function() {
        const url = prompt('Bağlantı Adresini Girin (URL):', 'https://');
        if (url) {
            document.execCommand('createLink', false, url);
            updateContent();
        }
    });

    // Image insertion
    document.getElementById('btnInsertImage')?.addEventListener('click', function() {
        const url = prompt('Görsel URL adresini girin:', 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600');
        if (url) {
            document.execCommand('insertImage', false, url);
            updateContent();
        }
    });

    // Emoji insertion
    document.getElementById('btnInsertEmoji')?.addEventListener('click', function() {
        const emojis = ['😊', '🚀', '💡', '🔥', '👍', '🎉', '💻', '⚡'];
        const chosen = emojis[Math.floor(Math.random() * emojis.length)];
        document.execCommand('insertText', false, chosen);
        updateContent();
    });

    // Code vs Visual Mode Toggle
    document.getElementById('btnToggleCode')?.addEventListener('click', function() {
        if (!isCodeMode) {
            editorVisual.textContent = editorVisual.innerHTML;
            isCodeMode = true;
            this.classList.add('bg-brand-600', 'text-white');
        } else {
            editorVisual.innerHTML = editorVisual.textContent;
            isCodeMode = false;
            this.classList.remove('bg-brand-600', 'text-white');
        }
        updateContent();
    });

    // Form submit listener sync
    document.getElementById('threadEditForm').addEventListener('submit', function() {
        updateContent();
    });

    // Simulated Replies functionality
    const sampleAvatars = [
        { name: 'CanerKaya', role: 'Topluluk Üyesi', color: 'bg-purple-600/40 text-purple-300', text: 'Paylaşım için teşekkürler.' },
        { name: 'ZeynepDev', role: 'Yazılım Geliştirici', color: 'bg-rose-600/40 text-rose-300', text: 'Konunun düzenlenmiş hali harika olmuş.' },
        { name: 'Kullanici42', role: 'Yeni Üye', color: 'bg-cyan-600/40 text-cyan-300', text: 'Takipteyim 👍' }
    ];

    let simReplyIndex = 0;
    btnAddSimReply.addEventListener('click', function() {
        const sample = sampleAvatars[simReplyIndex % sampleAvatars.length];
        simReplyIndex++;

        const newReply = document.createElement('div');
        newReply.className = 'p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative transition-all animate-fadeIn';
        newReply.innerHTML = `
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full ${sample.color} font-bold flex items-center justify-center text-[10px]">
                        ${sample.name.charAt(0)}
                    </div>
                    <span class="font-bold text-white">${sample.name}</span>
                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-dark-surface text-dark-muted border border-dark-border">${sample.role}</span>
                </div>
                <span class="text-[10px] text-dark-muted font-mono">Şimdi</span>
            </div>
            <p class="text-xs text-dark-muted leading-relaxed m-0">${sample.text}</p>
        `;
        simRepliesContainer.appendChild(newReply);
        simRepliesCount.textContent = simRepliesContainer.children.length;
    });

    // Initial sync
    updateTitle();
    updateContent();
});
</script>
