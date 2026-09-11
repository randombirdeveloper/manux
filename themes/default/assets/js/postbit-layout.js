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
        list.querySelectorAll('[data-postbit-mode]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.postbitMode === mode));
        });
    };

    const init = () => {
        document.querySelectorAll('[data-postbit-list]').forEach(list => {
            const selector = list.querySelector('.postbit-layout-switch');
            if (!selector) return;
            selector.hidden = false;
            let mode = list.dataset.orientation;
            try {
                if (list.dataset.preferenceKey) mode = localStorage.getItem(list.dataset.preferenceKey) || mode;
            } catch (_) {}
            apply(list, mode);
        });
    };

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-postbit-mode]');
        const list = button?.closest('[data-postbit-list]');
        if (!list) return;
        apply(list, button.dataset.postbitMode);
        try {
            if (list.dataset.preferenceKey) localStorage.setItem(list.dataset.preferenceKey, button.dataset.postbitMode);
        } catch (_) {}
    });
    document.addEventListener('htmx:afterSwap', init);
    document.addEventListener('htmx:historyRestore', init);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
})();
