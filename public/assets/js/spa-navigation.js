document.addEventListener('DOMContentLoaded', () => {
    if (window.__spaEngineInitialized) return;
    window.__spaEngineInitialized = true;

    const navigateTo = (url, push = true) => {
        if (push) {
            window.history.pushState({}, '', url);
        }
        fetch(url, {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SPA-Transition': '1' }
        })
            .then((response) => response.text())
            .then((html) => {
                const documentParser = new DOMParser();
                const nextDocument = documentParser.parseFromString(html, 'text/html');
                const nextMain = nextDocument.querySelector('main, #main-content, .main-content');
                const currentMain = document.querySelector('main, #main-content, .main-content');
                if (!nextMain || !currentMain) {
                    window.location.href = url;
                    return;
                }
                currentMain.replaceChildren(...Array.from(nextMain.childNodes).map((node) => node.cloneNode(true)));
                document.title = nextDocument.title;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .catch(() => {
                window.location.href = url;
            });
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]:not([target="_blank"]):not([download]):not([data-no-spa])');
        if (!link) return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;

        const targetUrl = new URL(href, window.location.href);
        if (targetUrl.origin !== window.location.origin) return;

        event.preventDefault();
        navigateTo(targetUrl.href, true);
    });

    window.addEventListener('popstate', () => {
        navigateTo(window.location.href, false);
    });
});
