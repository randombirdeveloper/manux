document.addEventListener('DOMContentLoaded', () => {
    if (window.__spaEngineInitialized) return;
    window.__spaEngineInitialized = true;

    function navigate(urlStr, push = true) {
        const targetUrl = new URL(urlStr, window.location.href);
        if (targetUrl.origin !== window.location.origin) {
            window.location.href = targetUrl.href;
            return;
        }

        window.dispatchEvent(new CustomEvent('spa:before-swap', { detail: { url: targetUrl.href } }));

        if (push) {
            window.history.pushState({ spa: true }, '', targetUrl.href);
        }

        fetch(targetUrl.href, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SPA-Transition': '1' }
        })
            .then((response) => {
                if (!response.ok) {
                    throw new Error('Network response error');
                }
                return response.text();
            })
            .then((html) => {
                const documentParser = new DOMParser();
                const nextDocument = documentParser.parseFromString(html, 'text/html');
                const nextMain = nextDocument.querySelector('main, #main-content, .main-content');
                const currentMain = document.querySelector('main, #main-content, .main-content');
                if (!nextMain || !currentMain) {
                    window.location.href = targetUrl.href;
                    return;
                }

                currentMain.replaceChildren(...Array.from(nextMain.childNodes).map((node) => node.cloneNode(true)));
                document.title = nextDocument.title;
                window.scrollTo({ top: 0, behavior: 'smooth' });

                window.dispatchEvent(new CustomEvent('spa:after-swap', { detail: { url: targetUrl.href, title: nextDocument.title } }));
            })
            .catch(() => {
                window.location.href = targetUrl.href;
            });
    }

    document.addEventListener('click', (event) => {
        if (typeof window !== 'undefined' && (window.htmx || document.querySelector('[hx-boost]'))) return;
        const link = event.target.closest('a[href]:not([target="_blank"]):not([download]):not([data-no-spa]):not([data-full-navigation="true"])');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;

        const targetUrl = new URL(href, window.location.href);
        if (targetUrl.origin !== window.location.origin) return;

        event.preventDefault();
        navigate(targetUrl.href, true);
    });

    window.addEventListener('popstate', () => {
        if (typeof window !== 'undefined' && (window.htmx || document.querySelector('[hx-boost]'))) return;
        navigate(window.location.href, false);
    });
});
