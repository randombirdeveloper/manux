(() => {
    const MAX_READY_WAIT_MS = 8000;

    const restoreCategoryViewMode = () => {
        try {
            const categoryViewMode = window.localStorage.getItem('category_view_mode');
            if (categoryViewMode === 'single' || categoryViewMode === 'double') {
                document.documentElement.dataset.categoryViewMode = categoryViewMode;
            }
        } catch {
            document.documentElement.removeAttribute('data-category-view-mode');
        }
    };

    restoreCategoryViewMode();

    const nextPaint = () => new Promise((resolve) => {
        if (typeof window.requestAnimationFrame !== 'function') {
            window.setTimeout(resolve, 0);
            return;
        }
        let resolved = false;
        const finish = () => {
            if (resolved) return;
            resolved = true;
            resolve();
        };
        window.requestAnimationFrame(() => window.requestAnimationFrame(finish));
        window.setTimeout(finish, 100);
    });

    const waitForImage = (image) => {
        if (image.complete) {
            return typeof image.decode === 'function' ? image.decode().catch(() => undefined) : Promise.resolve();
        }
        return new Promise((resolve) => {
            image.addEventListener('load', resolve, { once: true });
            image.addEventListener('error', resolve, { once: true });
        });
    };

    const waitForVisualResources = async () => {
        const root = document.getElementById('main-content') || document.body;
        const images = root ? Array.from(root.querySelectorAll('img')).filter((image) => image.loading !== 'lazy') : [];
        const resources = images.map(waitForImage);
        if (document.fonts?.ready) {
            resources.push(document.fonts.ready.catch(() => undefined));
        }
        await Promise.race([
            Promise.allSettled(resources),
            new Promise((resolve) => window.setTimeout(resolve, MAX_READY_WAIT_MS)),
        ]);
        await nextPaint();
    };

    const reveal = () => {
        document.documentElement.dataset.pageState = 'ready';
        document.documentElement.removeAttribute('hidden');
        if (document.body) {
            document.body.removeAttribute('hidden');
        }
        const loader = document.getElementById('spa-center-loader');
        if (loader) {
            loader.classList.remove('is-visible', 'is-initial');
            loader.setAttribute('aria-hidden', 'true');
        }
    };

    const scheduleReveal = async () => {
        await waitForVisualResources();
        reveal();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleReveal, { once: true });
        return;
    }

    scheduleReveal();
})();
