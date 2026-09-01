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
            const selectedText = selectCategory.options[selectCategory.selectedIndex].text;
            previewCategoryText.textContent = selectedText;
        }
    }
    if (selectCategory) {
        selectCategory.addEventListener('change', updateCategory);
        updateCategory();
    }

    function updatePrefix() {
        if (!selectPrefix || !previewPrefixText || !previewPrefixBadge) return;
        if (selectPrefix.value !== '') {
            const selectedText = selectPrefix.options[selectPrefix.selectedIndex].text;
            previewPrefixText.textContent = selectedText;
            previewPrefixBadge.classList.remove('hidden');
        } else {
            previewPrefixBadge.classList.add('hidden');
        }
    }
    if (selectPrefix) {
        selectPrefix.addEventListener('change', updatePrefix);
    }

    if (togglePinned && previewPinnedBadge) {
        togglePinned.addEventListener('change', function() {
            if (this.checked) {
                previewPinnedBadge.classList.remove('hidden');
            } else {
                previewPinnedBadge.classList.add('hidden');
            }
        });
    }

    if (toggleLocked && previewLockedBadge) {
        toggleLocked.addEventListener('change', function() {
            if (this.checked) {
                previewLockedBadge.classList.remove('hidden');
            } else {
                previewLockedBadge.classList.add('hidden');
            }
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

    const btnInsertLink = document.getElementById('btnInsertLink');
    if (btnInsertLink) {
        btnInsertLink.addEventListener('click', function() {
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

    const btnInsertImage = document.getElementById('btnInsertImage');
    if (btnInsertImage) {
        btnInsertImage.addEventListener('click', function() {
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

    const btnInsertEmoji = document.getElementById('btnInsertEmoji');
    if (btnInsertEmoji) {
        btnInsertEmoji.addEventListener('click', function() {
            const emojis = ['😊', '🚀', '💡', '🔥', '👍', '🎉', '💻', '⚡'];
            const chosen = emojis[Math.floor(Math.random() * emojis.length)];
            document.execCommand('insertText', false, chosen);
            updateContent();
        });
    }

    const btnToggleCode = document.getElementById('btnToggleCode');
    if (btnToggleCode && editorVisual) {
        btnToggleCode.addEventListener('click', function() {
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

    const threadForm = document.getElementById('threadForm') || document.getElementById('threadEditForm');
    if (threadForm) {
        threadForm.addEventListener('submit', function() {
            updateContent();
        });
    }

    if (btnAddSimReply && simRepliesContainer && simRepliesCount) {
        const sampleAvatars = [
            { name: 'UserA', role: 'Member', color: 'bg-purple-600/40 text-purple-300', text: '...' },
            { name: 'UserB', role: 'Developer', color: 'bg-rose-600/40 text-rose-300', text: '...' },
            { name: 'UserC', role: 'Member', color: 'bg-cyan-600/40 text-cyan-300', text: '...' }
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
                </div>
                <p class="text-xs text-dark-muted leading-relaxed m-0">${sample.text}</p>
            `;
            simRepliesContainer.appendChild(newReply);
            simRepliesCount.textContent = simRepliesContainer.children.length;
        });
    }

    updateTitle();
    updateContent();
});
