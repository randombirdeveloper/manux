document.addEventListener('DOMContentLoaded', () => {
    const dock = document.querySelector('[data-floating-composer]');
    if (!dock) return;

    const trigger = dock.querySelector('[data-composer-trigger]');
    const card = dock.querySelector('[data-composer-card]');
    const minimizeBtn = dock.querySelector('[data-composer-minimize]');
    const cancelBtn = dock.querySelector('[data-composer-cancel]');
    const form = dock.querySelector('[data-composer-form]');
    const threadId = dock.dataset.threadId || '';
    const draftKey = dock.dataset.draftKey || `forum_floating_reply_thread_${threadId}`;

    function openComposer() {
        if (!card) return;
        card.classList.remove('hidden');
        if (trigger) trigger.classList.add('hidden');
        dock.classList.add('floating-composer-dock--expanded');
        const editor = dock.querySelector('textarea, [contenteditable="true"]');
        if (editor) {
            editor.focus();
        }
    }

    function closeComposer() {
        if (!card) return;
        card.classList.add('hidden');
        if (trigger) trigger.classList.remove('hidden');
        dock.classList.remove('floating-composer-dock--expanded');
    }

    if (trigger) {
        trigger.addEventListener('click', openComposer);
    }

    if (minimizeBtn) {
        minimizeBtn.addEventListener('click', closeComposer);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeComposer);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && card && !card.classList.contains('hidden')) {
            closeComposer();
            return;
        }

        const isInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) || document.activeElement?.isContentEditable;
        if (!isInput && (e.key === 'r' || e.key === 'R') && !e.ctrlKey && !e.metaKey && !e.altKey) {
            e.preventDefault();
            openComposer();
        }
    });

    document.querySelectorAll('[data-quote-post]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const author = btn.dataset.author || '';
            const text = btn.dataset.quoteText || '';
            openComposer();
            const quoteMarkdown = `> @${author}: ${text}\n\n`;
            const textarea = dock.querySelector('textarea');
            if (textarea) {
                textarea.value = quoteMarkdown + textarea.value;
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
                textarea.focus();
            }
        });
    });
});
