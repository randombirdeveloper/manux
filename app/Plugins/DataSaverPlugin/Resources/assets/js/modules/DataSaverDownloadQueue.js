const MAX_CONCURRENT_DOWNLOADS = 3;

export function loadMediaConcurrently(mediaElements, onComplete, callbacks, loadMedia) {
    if (mediaElements.length === 0) {
        if (typeof onComplete === 'function') onComplete();
        return;
    }

    let activeCount = 0;
    let index = 0;
    let completed = false;

    function next() {
        while (activeCount < MAX_CONCURRENT_DOWNLOADS && index < mediaElements.length) {
            const media = mediaElements[index++];
            if (media.tagName !== 'IMG') {
                loadMedia(media, null, null, callbacks);
                continue;
            }
            const card = media.previousElementSibling?.classList.contains('data-saver-image-card')
                ? media.previousElementSibling
                : null;
            const wrap = media.closest('.user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .media-card-author, .media-detail-author, [data-user-avatar], .category-card__icon, .category-header__icon-box');
            activeCount++;
            const request = new Image();
            request.dataset.manuallyLoaded = '1';
            request.onload = () => {
                loadMedia(media, card, wrap, callbacks);
                activeCount--;
                next();
            };
            request.onerror = () => {
                activeCount--;
                next();
            };
            request.src = media.dataset.originalSrc || media.dataset.src;
        }
        if (!completed && activeCount === 0 && index >= mediaElements.length) {
            completed = true;
            if (typeof onComplete === 'function') onComplete();
        }
    }

    next();
}
