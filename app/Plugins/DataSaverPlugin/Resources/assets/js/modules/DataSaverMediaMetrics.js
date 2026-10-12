export function getBlockedCount() {
    if (typeof document === 'undefined') return 0;
    return document.querySelectorAll('.data-saver-image-card, [data-saver-avatar-deferred], [data-saver-category-deferred], [data-saver-nonvisual-deferred]').length;
}

export function updateBlockedCounter(count) {
    if (typeof document === 'undefined') return;
    document.querySelectorAll('[data-saver-blocked-counter]').forEach(counter => {
        if (count > 0) {
            const template = counter.dataset.template || ':count';
            counter.textContent = template.replace(':count', String(count));
            counter.classList.remove('hidden');
        } else {
            counter.classList.add('hidden');
        }
    });
}

export function updateBlockedMediaCounter(count) {
    updateBlockedCounter(count);
}
