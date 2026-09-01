<?php

declare(strict_types=1);

$updateUrl = route('admin.topics.update', ['id' => $thread->id]);
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Admin Header -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-dark-surface border border-dark-border p-5 rounded-2xl shadow-lg">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-brand-600 flex items-center justify-center text-white shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-pen-to-square text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-white tracking-wide m-0">
                    <?= htmlspecialchars(__('admin.modules.topics.edit_topic'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->title) ?>
                </h1>
                <p class="text-xs text-dark-muted mt-0.5 m-0">Konu detaylarını, durumlarını ve görünümünü düzenleyin.</p>
            </div>
        </div>
        <a href="<?= route('admin.topics') ?>" class="bg-dark-bg hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2.5 rounded-xl border border-dark-border transition-all flex items-center gap-2 no-underline">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.cancel'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <!-- Split Screen Layout (Sol: Form & WYSIWYG, Sağ: Canlı Önizleme & Cevaplar) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- SOL TARAF: FORM VE EDITÖR (lg:col-span-7) -->
        <div class="lg:col-span-7 space-y-6">
            <form id="adminTopicEditForm" action="<?= $updateUrl ?>" method="POST" class="space-y-6">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>

                <!-- Başlık ve Kategori Kartı -->
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-lg space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-heading text-brand-500"></i>
                            <span><?= htmlspecialchars(__('admin.modules.topics.topic_title'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <input type="text" id="adminInputTitle" name="title" required value="<?= htmlspecialchars($thread->title) ?>"
                               class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
                    </div>

                    <!-- Kategori ve Ön Ek Seçimi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                                <i class="fa-solid fa-folder text-amber-400"></i>
                                <span><?= htmlspecialchars(__('admin.modules.categories.title'), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                            <select id="adminSelectCategory" name="category_id" data-searchable="true" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= $c->id ?>" <?= $thread->category_id == $c->id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                                <i class="fa-solid fa-tags text-indigo-400"></i>
                                <span>Konu Ön-Eki</span>
                            </label>
                            <select id="adminSelectPrefix" name="prefix_id" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                                <option value="">(Ön Ek Yok)</option>
                                <?php if (!empty($prefixes)): ?>
                                    <?php foreach ($prefixes as $p): ?>
                                        <option value="<?= $p->id ?>" <?= ($thread->prefix_id ?? null) == $p->id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p->title ?? $p->name ?? '') ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Konu Sahibi (Kullanıcı Adına Aç / Sahiplik Değiştir) Kartı -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                            <i class="fa-solid fa-user-gear text-purple-400"></i>
                            <span>Konu Sahibi (Sahipliği Değiştir)</span>
                        </label>
                        <select id="adminSelectUser" name="user_id" data-searchable="true" class="w-full bg-dark-bg border border-dark-border/80 rounded-xl px-3.5 py-2.5 text-xs text-white focus:outline-none focus:border-brand-500 transition-colors">
                            <?php 
                            $threadUserId = (int)($thread->user_id ?? 1);
                            foreach ($users ?? [] as $u): 
                                $isOwner = ($u->id === $threadUserId);
                            ?>
                                <option value="<?= $u->id ?>" <?= $isOwner ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($u->username) ?> (ID: #<?= $u->id ?>) <?= $isOwner ? '- (Mevcut Sahibi)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[11px] text-dark-muted mt-1.5 m-0">Konunun sahibini değiştirmek için listeden farklı bir kullanıcı seçebilirsiniz.</p>
                    </div>
                </div>

                <!-- Sabitleme & Kilitleme Kartları -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Başa Sabitle Kartı -->
                    <label class="flex items-center justify-between p-4 rounded-2xl bg-dark-surface border border-dark-border hover:border-emerald-500/50 cursor-pointer transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-thumbtack text-base"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white group-hover:text-emerald-400 transition-colors"><?= htmlspecialchars(__('admin.modules.topics.pin'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="block text-[11px] text-dark-muted">Konu sabit tutulsun</span>
                            </div>
                        </div>
                        <div class="relative shrink-0 w-11 h-6">
                            <input type="checkbox" id="adminTogglePinned" name="is_pinned" value="1" <?= !empty($thread->is_pinned) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-dark-bg rounded-full peer-checked:bg-emerald-500 transition-colors pointer-events-none"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-5 shadow-md pointer-events-none"></div>
                        </div>
                    </label>

                    <!-- Kilitle Kartı -->
                    <label class="flex items-center justify-between p-4 rounded-2xl bg-dark-surface border border-dark-border hover:border-amber-500/50 cursor-pointer transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400 group-hover:scale-105 transition-transform">
                                <i class="fa-solid fa-lock text-base"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white group-hover:text-amber-400 transition-colors"><?= htmlspecialchars(__('admin.modules.topics.lock'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="block text-[11px] text-dark-muted">Yorum yazılması kilitlensin</span>
                            </div>
                        </div>
                        <div class="relative shrink-0 w-11 h-6">
                            <input type="checkbox" id="adminToggleLocked" name="is_locked" value="1" <?= !empty($thread->is_locked) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-dark-bg rounded-full peer-checked:bg-amber-500 transition-colors pointer-events-none"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full transition-transform duration-200 peer-checked:translate-x-5 shadow-md pointer-events-none"></div>
                        </div>
                    </label>
                </div>

                <!-- WYSIWYG Editör Kartı -->
                <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-lg space-y-3">
                    <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                        <label class="text-xs font-semibold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                            <i class="fa-solid fa-align-left text-brand-400"></i>
                            <span><?= htmlspecialchars(__('admin.modules.topics.content'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <button type="button" id="adminBtnToggleCode" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-dark-bg hover:bg-dark-elevated text-dark-muted hover:text-white transition-all flex items-center gap-1.5 border border-dark-border">
                            <i class="fa-solid fa-code"></i>
                            <span>Kod / Zengin Metin</span>
                        </button>
                    </div>

                    <!-- WYSIWYG Toolbar -->
                    <div class="flex flex-wrap items-center gap-1 p-2 rounded-xl bg-dark-bg border border-dark-border/70 text-xs">
                        <button type="button" data-cmd="bold" title="Kalın" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-bold"></i>
                        </button>
                        <button type="button" data-cmd="italic" title="İtalik" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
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
                        <button type="button" id="adminBtnInsertLink" title="Bağlantı Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-link"></i>
                        </button>
                        <button type="button" id="adminBtnInsertImage" title="Görsel Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-image"></i>
                        </button>
                        <button type="button" id="adminBtnInsertEmoji" title="Emoji Ekle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
                            <i class="fa-solid fa-face-smile"></i>
                        </button>
                        <button type="button" data-cmd="removeFormat" title="Biçimi Temizle" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-rose-400 hover:text-rose-300 transition-all ml-auto">
                            <i class="fa-solid fa-eraser"></i>
                        </button>
                    </div>

                    <!-- Rich Editable Area -->
                    <div id="adminEditorVisual" contenteditable="true" 
                         class="min-h-[220px] max-h-[400px] overflow-y-auto bg-dark-bg border border-dark-border/80 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-brand-500 leading-relaxed shadow-inner">
                        <?= (string)($thread->content ?? '') ?>
                    </div>

                    <!-- Hidden Real Textarea -->
                    <textarea id="adminInputContent" name="content" rows="8" class="hidden"><?= htmlspecialchars((string)($thread->content ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-6 py-3 rounded-xl transition-all shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span><?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- SAĞ TARAF: CANLI ÖNİZLEME & CANLANDIRILMIŞ CEVAPLAR (lg:col-span-5) -->
        <div class="lg:col-span-5 space-y-6 sticky top-6">
            <div class="bg-dark-surface border border-dark-border rounded-2xl p-5 shadow-2xl space-y-5">
                
                <!-- Card Header -->
                <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-400">
                        <i class="fa-solid fa-eye text-sm"></i>
                        <span>Yönetici Önizlemesi & Yanıt Simülasyonu</span>
                    </div>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-400 font-mono border border-emerald-500/20">Düzenleme</span>
                </div>

                <!-- Preview Thread Header -->
                <div class="space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="adminPreviewCategoryBadge" class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-dark-bg text-dark-muted border border-dark-border">
                            <i class="fa-solid fa-folder mr-1 text-amber-400"></i><span id="adminPreviewCategoryText">Kategori</span>
                        </span>
                        <span id="adminPreviewPinnedBadge" class="<?= !empty($thread->is_pinned) ? '' : 'hidden' ?> px-2.5 py-1 rounded-md text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            <i class="fa-solid fa-thumbtack mr-1"></i>Sabit Konu
                        </span>
                        <span id="adminPreviewLockedBadge" class="<?= !empty($thread->is_locked) ? '' : 'hidden' ?> px-2.5 py-1 rounded-md text-[11px] font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30">
                            <i class="fa-solid fa-lock mr-1"></i>Kilitli Konu
                        </span>
                    </div>

                    <h2 id="adminPreviewTitle" class="text-lg font-bold text-white leading-snug m-0 break-words">
                        <?= htmlspecialchars($thread->title) ?>
                    </h2>

                    <div class="flex items-center gap-3 text-xs text-dark-muted border-b border-dark-border/40 pb-3 pt-1">
                        <div class="w-7 h-7 rounded-full bg-brand-600 text-white font-bold flex items-center justify-center text-xs shadow-sm shadow-brand-600/50">
                            A
                        </div>
                        <div>
                            <span class="font-bold text-white">Yönetici (Admin)</span>
                            <span class="text-[10px] text-dark-muted block">Görüntülenme: <?= $thread->views ?? 0 ?></span>
                        </div>
                    </div>
                </div>

                <!-- Preview Content -->
                <div id="adminPreviewContent" class="text-xs text-dark-muted leading-relaxed space-y-2 min-h-[80px] p-3 rounded-xl bg-dark-bg/60 border border-dark-border/40 break-words">
                    <?= (string)($thread->content ?? '') ?>
                </div>

                <!-- Simulated Replies -->
                <div class="pt-3 border-t border-dark-border/60 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-comments text-brand-400"></i>
                            <span>Canlandırılmış Cevaplar (<span id="adminSimRepliesCount">2</span>)</span>
                        </h4>
                        <button type="button" id="adminBtnAddSimReply" class="text-[11px] font-semibold px-2.5 py-1 rounded-lg bg-brand-600/20 hover:bg-brand-600 text-brand-300 hover:text-white transition-all border border-brand-500/30 flex items-center gap-1">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span>Örnek Cevap Ekle</span>
                        </button>
                    </div>

                    <div id="adminSimRepliesContainer" class="space-y-3">
                        <div class="p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-indigo-600/40 text-indigo-300 font-bold flex items-center justify-center text-[10px]">M</div>
                                    <span class="font-bold text-white">Moderatör</span>
                                </div>
                                <span class="text-[10px] text-dark-muted font-mono">10dk önce</span>
                            </div>
                            <p class="text-xs text-dark-muted leading-relaxed m-0">
                                Yönetici düzenlemeleri kaydedildiğinde konu akışında görünüm bu şekilde olacaktır.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const inputTitle = document.getElementById('adminInputTitle');
    const selectCategory = document.getElementById('adminSelectCategory');
    const togglePinned = document.getElementById('adminTogglePinned');
    const toggleLocked = document.getElementById('adminToggleLocked');
    const editorVisual = document.getElementById('adminEditorVisual');
    const inputContent = document.getElementById('adminInputContent');

    const previewTitle = document.getElementById('adminPreviewTitle');
    const previewCategoryText = document.getElementById('adminPreviewCategoryText');
    const previewPinnedBadge = document.getElementById('adminPreviewPinnedBadge');
    const previewLockedBadge = document.getElementById('adminPreviewLockedBadge');
    const previewContent = document.getElementById('adminPreviewContent');

    const btnAddSimReply = document.getElementById('adminBtnAddSimReply');
    const simRepliesContainer = document.getElementById('adminSimRepliesContainer');
    const simRepliesCount = document.getElementById('adminSimRepliesCount');

    let isCodeMode = false;

    function updateTitle() {
        const val = inputTitle.value.trim();
        previewTitle.textContent = val !== '' ? val : 'Konu Başlığı...';
    }
    inputTitle.addEventListener('input', updateTitle);

    function updateCategory() {
        if (selectCategory.options.length > 0) {
            previewCategoryText.textContent = selectCategory.options[selectCategory.selectedIndex].text;
        }
    }
    selectCategory.addEventListener('change', updateCategory);
    updateCategory();

    togglePinned.addEventListener('change', function() {
        if (this.checked) previewPinnedBadge.classList.remove('hidden');
        else previewPinnedBadge.classList.add('hidden');
    });

    toggleLocked.addEventListener('change', function() {
        if (this.checked) previewLockedBadge.classList.remove('hidden');
        else previewLockedBadge.classList.add('hidden');
    });

    function updateContent() {
        if (!isCodeMode) {
            inputContent.value = editorVisual.innerHTML;
            previewContent.innerHTML = editorVisual.innerHTML.trim() !== '' ? editorVisual.innerHTML : 'İçerik...';
        } else {
            inputContent.value = editorVisual.textContent;
            previewContent.innerHTML = editorVisual.textContent.trim() !== '' ? editorVisual.textContent : 'İçerik...';
        }
    }
    editorVisual.addEventListener('input', updateContent);

    document.querySelectorAll('.wysiwyg-btn[data-cmd]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const cmd = this.getAttribute('data-cmd');
            const val = this.getAttribute('data-val') || null;
            document.execCommand(cmd, false, val);
            updateContent();
        });
    });

    document.getElementById('adminBtnInsertLink')?.addEventListener('click', function() {
        const url = prompt('URL adresini girin:', 'https://');
        if (url) { document.execCommand('createLink', false, url); updateContent(); }
    });

    document.getElementById('adminBtnInsertImage')?.addEventListener('click', function() {
        const url = prompt('Görsel URL adresini girin:', 'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=600');
        if (url) { document.execCommand('insertImage', false, url); updateContent(); }
    });

    document.getElementById('adminBtnInsertEmoji')?.addEventListener('click', function() {
        const emojis = ['😊', '🚀', '💡', '🔥', '👍', '🎉'];
        document.execCommand('insertText', false, emojis[Math.floor(Math.random() * emojis.length)]);
        updateContent();
    });

    document.getElementById('adminBtnToggleCode')?.addEventListener('click', function() {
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

    document.getElementById('adminTopicEditForm').addEventListener('submit', function() {
        updateContent();
    });

    btnAddSimReply?.addEventListener('click', function() {
        const reply = document.createElement('div');
        reply.className = 'p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative transition-all';
        reply.innerHTML = `
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <div class="w-6 h-6 rounded-full bg-emerald-600/40 text-emerald-300 font-bold flex items-center justify-center text-[10px]">Ü</div>
                    <span class="font-bold text-white">Test Üye</span>
                </div>
                <span class="text-[10px] text-dark-muted font-mono">Şimdi</span>
            </div>
            <p class="text-xs text-dark-muted leading-relaxed m-0">Yeni eklenen test yanıtı önizlemesi.</p>
        `;
        simRepliesContainer.appendChild(reply);
        simRepliesCount.textContent = simRepliesContainer.children.length;
    });

    updateTitle();
    updateContent();
});
</script>
