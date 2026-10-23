function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
}

export function isAvatarImage(img) {
    return img.classList.contains('avatar')
        || img.hasAttribute('data-avatar-img')
        || img.classList.contains('user-avatar-img')
        || img.classList.contains('blog-card__author-avatar')
        || img.classList.contains('blog-hero-slide__author-avatar')
        || img.classList.contains('blog-article__author-avatar')
        || img.classList.contains('blog-comment__avatar')
        || img.classList.contains('media-card-author-avatar')
        || img.classList.contains('media-detail-author-avatar')
        || img.dataset.mediaType === 'avatar'
        || (typeof img.className === 'string' && img.className.includes('avatar'))
        || Boolean(img.closest('.discussion-row__avatar-col, .thread-card__avatar, .thread-row__avatar, .feed-card__avatar-link, .postbit__avatar-wrap, .hero-card__avatar-wrap, .hero-card__lead, .profile-thread-item__avatar, .profile-user-card__avatar, .user-avatar-wrap, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, .media-card-author, .media-detail-author, [data-user-avatar], [class*="avatar"]'));
}

export function findAvatarWrap(img) {
    const matched = img.closest('.thread-card__avatar-col, .thread-row__avatar-col, .discussion-row__avatar-col, .user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, .media-card-author, .media-detail-author, .postbit__avatar-wrap, .postbit__avatar-frame, .postbit__avatar-link, .feed-card__avatar-link, .hero-card__avatar-wrap, .hero-card__lead, [class*="avatar-wrap"], [data-user-avatar]');
    if (matched) return matched;
    const parent = img.parentElement;
    if (parent && !parent.classList.contains('thread-card__body') && !parent.classList.contains('thread-row') && !parent.classList.contains('thread-card')) {
        return parent;
    }
    return null;
}

export function findAvatarFallback(wrap) {
    return wrap?.querySelector('[data-avatar-fallback], .avatar-fallback, .user-avatar-fallback, .blog-card__author-avatar--initial, .blog-hero-slide__author-avatar--initial, .blog-article__author-avatar--initial, .blog-comment__avatar--initial, .media-card-author-avatar--initial, .media-detail-author-avatar--initial') || null;
}

export function isCategoryIconImage(img) {
    return img.classList.contains('category-card__image')
        || img.classList.contains('category-header__thumbnail')
        || Boolean(img.closest('.category-card__icon, .category-header__icon-box'));
}

export function findCategoryWrap(img) {
    return img.closest('.category-card__icon, .category-header__icon-box');
}

export function findCategoryFallback(wrap) {
    return wrap?.querySelector('.category-card__fallback-icon, .category-header__fallback-icon') || null;
}

function bindActivation(target, handler) {
    target.addEventListener('click', handler);
    target.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') handler(event);
    });
}

export function prepareLazyMedia(el) {
    const card = el.previousElementSibling?.classList?.contains('data-saver-image-card') ? el.previousElementSibling : null;
    if (card) card.remove();
    const wrap = el.closest?.('[data-saver-avatar-deferred], [data-saver-category-deferred]');
    if (wrap) {
        wrap.removeAttribute('data-saver-avatar-deferred');
        wrap.removeAttribute('data-saver-category-deferred');
        wrap.removeAttribute('role');
        wrap.removeAttribute('tabindex');
        wrap.removeAttribute('aria-label');
    }
    el.removeAttribute('data-data-saver-adapted');
    el.removeAttribute('data-saver-deferred');
    el.removeAttribute('data-saver-region-id');
    delete el.dataset.saverDeferred;
    delete el.dataset.saverNonvisualDeferred;
    delete el.dataset.dataSaverAdapted;
    el.classList.remove('hidden');
}

export function renderMediaPlaceholder(config) {
    const {
        img,
        isAvatar,
        avatarWrap,
        avatarFallback,
        isCategoryIcon,
        categoryWrap,
        categoryFallback,
        tooltipText,
        altText,
        defaultLoadText,
        defaultMediaLabel,
        onLoad
    } = config;

    const activate = event => {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        onLoad();
    };

    if (isAvatar && avatarWrap && avatarFallback) {
        img.setAttribute('data-saver-deferred', '1');
        img.classList.remove('opacity-100', 'is-loaded');
        img.classList.add('opacity-0', 'hidden');
        avatarWrap.setAttribute('data-saver-avatar-deferred', '1');
        avatarWrap.setAttribute('role', 'button');
        avatarWrap.setAttribute('tabindex', '0');
        if (tooltipText) avatarWrap.setAttribute('aria-label', tooltipText);
        avatarFallback.classList.remove('hidden');
        avatarFallback.removeAttribute('aria-hidden');
        if (!avatarWrap.__saverAvatarBound) {
            avatarWrap.__saverAvatarBound = true;
            bindActivation(avatarWrap, event => {
                if (avatarWrap.hasAttribute('data-saver-avatar-deferred')) activate(event);
            });
        }
        return;
    }

    if (isCategoryIcon && categoryWrap && categoryFallback) {
        img.setAttribute('data-saver-deferred', '1');
        categoryWrap.setAttribute('data-saver-category-deferred', '1');
        categoryWrap.setAttribute('role', 'button');
        categoryWrap.setAttribute('tabindex', '0');
        if (tooltipText) categoryWrap.setAttribute('aria-label', tooltipText);
        categoryFallback.classList.remove('hidden');
        categoryFallback.removeAttribute('aria-hidden');
        if (!categoryWrap.__saverCategoryBound) {
            categoryWrap.__saverCategoryBound = true;
            bindActivation(categoryWrap, event => {
                if (categoryWrap.hasAttribute('data-saver-category-deferred')) activate(event);
            });
        }
        return;
    }

    const isFlag = Boolean(
        img.classList.contains('lang-btn__flag') ||
        img.classList.contains('language-selection-btn__flag') ||
        img.closest('.lang-btn, .language-selection-btn, .language-selection-area')
    );
    const card = document.createElement('div');
    card.className = `data-saver-image-card data-saver-image-card--${isAvatar ? 'avatar' : (isFlag ? 'media data-saver-image-card--flag' : 'media')}`;
    card.setAttribute('role', 'button');
    card.setAttribute('tabindex', '0');
    if (tooltipText) card.setAttribute('aria-label', tooltipText);
    const tooltip = escapeHtml(tooltipText || defaultLoadText);
    const label = escapeHtml(altText || defaultMediaLabel);
    card.innerHTML = isAvatar
        ? `<i class="fa-solid fa-user" aria-hidden="true"></i><span class="data-saver-tooltip" role="tooltip">${tooltip}</span><span class="sr-only">${label}</span><button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>`
        : (isFlag
            ? `<i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i><span class="data-saver-tooltip" role="tooltip">${tooltip}</span><span class="sr-only">${escapeHtml(altText || 'Flag')}</span><button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>`
            : `<i class="fa-solid fa-image text-xs text-primary/80" aria-hidden="true"></i><span class="text-xs text-muted font-medium truncate max-w-[200px]">${label}</span><span class="data-saver-tooltip" role="tooltip">${tooltip}</span><span class="sr-only">${escapeHtml(altText)}</span><button type="button" class="sr-only btn-load-single-image" tabindex="-1" aria-hidden="true"></button>`);
    img.parentNode.insertBefore(card, img);
    bindActivation(card, activate);
    card.querySelector('.btn-load-single-image')?.addEventListener('click', activate);
}
