(() => {
    if (window.__postbitLayoutLoaded) return;
    window.__postbitLayoutLoaded = true;

    const apply = (list, mode) => {
        if (!['horizontal', 'vertical'].includes(mode)) return;
        list.dataset.orientation = mode;
        list.querySelectorAll('.postbit').forEach(post => {
            post.classList.toggle('postbit--horizontal', mode === 'horizontal');
            post.classList.toggle('postbit--vertical', mode === 'vertical');
        });
        document.querySelectorAll('[data-postbit-mode]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.postbitMode === mode));
        });
    };

    const init = () => {
        document.querySelectorAll('[data-postbit-list]').forEach(list => {
            const overrideAllowed = list.dataset.userOverrideAllowed !== 'false';
            document.querySelectorAll('.postbit-layout-switch').forEach(selector => {
                selector.hidden = !overrideAllowed;
            });
            let mode = list.dataset.orientation || 'vertical';
            if (overrideAllowed) {
                try {
                    if (list.dataset.preferenceKey) {
                        mode = localStorage.getItem(list.dataset.preferenceKey) || mode;
                    }
                } catch (_) {}
            }
            apply(list, mode);
        });
    };

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-postbit-mode]');
        if (!button) return;
        const targetId = button.getAttribute('aria-controls');
        const list = (targetId ? document.getElementById(targetId) : null)
            || button.closest('[data-postbit-list]')
            || document.querySelector('[data-postbit-list]');
        if (!list) return;
        if (list.dataset.userOverrideAllowed === 'false') return;
        const mode = button.dataset.postbitMode;
        apply(list, mode);
        try {
            if (list.dataset.preferenceKey) {
                localStorage.setItem(list.dataset.preferenceKey, mode);
            }
        } catch (_) {}
    });
    document.addEventListener('htmx:afterSwap', init);
    document.addEventListener('htmx:historyRestore', init);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
})();

