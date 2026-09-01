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
        if (!inputTitle || !previewTitle) return;
        const val = inputTitle.value.trim();
        previewTitle.textContent = val !== '' ? val : '...';
    }
    if (inputTitle) {
        inputTitle.addEventListener('input', updateTitle);
    }

    function updateCategory() {
        if (!selectCategory || !previewCategoryText) return;
        if (selectCategory.options.length > 0) {
            previewCategoryText.textContent = selectCategory.options[selectCategory.selectedIndex].text;
        }
    }
    if (selectCategory) {
        selectCategory.addEventListener('change', updateCategory);
        updateCategory();
    }

    if (togglePinned && previewPinnedBadge) {
        togglePinned.addEventListener('change', function() {
            if (this.checked) previewPinnedBadge.classList.remove('hidden');
            else previewPinnedBadge.classList.add('hidden');
        });
    }

    if (toggleLocked && previewLockedBadge) {
        toggleLocked.addEventListener('change', function() {
            if (this.checked) previewLockedBadge.classList.remove('hidden');
            else previewLockedBadge.classList.add('hidden');
        });
    }

    function updateContent() {
        if (!editorVisual || !inputContent || !previewContent) return;
        if (!isCodeMode) {
            inputContent.value = editorVisual.innerHTML;
            previewContent.innerHTML = editorVisual.innerHTML.trim() !== '' ? editorVisual.innerHTML : '...';
        } else {
            inputContent.value = editorVisual.textContent;
            previewContent.innerHTML = editorVisual.textContent.trim() !== '' ? editorVisual.textContent : '...';
        }
    }
    if (editorVisual) {
        editorVisual.addEventListener('input', updateContent);
    }

    document.querySelectorAll('.wysiwyg-btn[data-cmd]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const cmd = this.getAttribute('data-cmd');
            const val = this.getAttribute('data-val') || null;
            document.execCommand(cmd, false, val);
            updateContent();
        });
    });

    const adminBtnInsertLink = document.getElementById('adminBtnInsertLink');
    if (adminBtnInsertLink) {
        adminBtnInsertLink.addEventListener('click', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'URL',
                    input: 'url',
                    inputPlaceholder: 'https://',
                    showCancelButton: true
                }).then(result => {
                    if (result.isConfirmed && result.value) {
                        document.execCommand('createLink', false, result.value);
                        updateContent();
                    }
                });
            } else {
                document.execCommand('createLink', false, 'https://');
                updateContent();
            }
        });
    }

    const adminBtnInsertImage = document.getElementById('adminBtnInsertImage');
    if (adminBtnInsertImage) {
        adminBtnInsertImage.addEventListener('click', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Image URL',
                    input: 'url',
                    inputPlaceholder: 'https://',
                    showCancelButton: true
                }).then(result => {
                    if (result.isConfirmed && result.value) {
                        document.execCommand('insertImage', false, result.value);
                        updateContent();
                    }
                });
            } else {
                document.execCommand('insertImage', false, 'https://');
                updateContent();
            }
        });
    }

    const adminBtnInsertEmoji = document.getElementById('adminBtnInsertEmoji');
    if (adminBtnInsertEmoji) {
        adminBtnInsertEmoji.addEventListener('click', function() {
            const emojis = ['😊', '🚀', '💡', '🔥', '👍', '🎉'];
            document.execCommand('insertText', false, emojis[Math.floor(Math.random() * emojis.length)]);
            updateContent();
        });
    }

    const adminBtnToggleCode = document.getElementById('adminBtnToggleCode');
    if (adminBtnToggleCode && editorVisual) {
        adminBtnToggleCode.addEventListener('click', function() {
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
    }

    const adminTopicForm = document.getElementById('adminTopicForm');
    if (adminTopicForm) {
        adminTopicForm.addEventListener('submit', function() {
            updateContent();
        });
    }

    if (btnAddSimReply && simRepliesContainer && simRepliesCount) {
        btnAddSimReply.addEventListener('click', function() {
            const reply = document.createElement('div');
            reply.className = 'p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative transition-all';
            reply.innerHTML = `
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-full bg-emerald-600/40 text-emerald-300 font-bold flex items-center justify-center text-[10px]">U</div>
                        <span class="font-bold text-white">Member</span>
                    </div>
                </div>
                <p class="text-xs text-dark-muted leading-relaxed m-0">...</p>
            `;
            simRepliesContainer.appendChild(reply);
            simRepliesCount.textContent = simRepliesContainer.children.length;
        });
    }

    updateTitle();
    updateContent();
});
