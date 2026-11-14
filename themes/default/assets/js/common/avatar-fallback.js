function isDeferred(el) {
  if (!el) return false;
  if (el.hasAttribute('data-saver-deferred') || Boolean(el.dataset?.saverDeferred) || el.hasAttribute('data-data-saver-adapted') || Boolean(el.dataset?.dataSaverAdapted)) {
    return true;
  }
  if (el.closest?.('[data-saver-avatar-deferred]')) {
    return true;
  }
  if (el.hasAttribute('data-src') && (!el.getAttribute('src') || el.getAttribute('src') === '')) {
    return true;
  }
  if (typeof window !== 'undefined' && window.DataSaver && typeof window.DataSaver.getEffectiveLevel === 'function' && window.DataSaver.getEffectiveLevel() === 'high' && !el.dataset?.manuallyLoaded && !el.hasAttribute('data-no-data-saver') && !el.closest?.('[data-no-data-saver]')) {
    return true;
  }
  return false;
}

function processAvatarImage(img) {
  if (!img || typeof img.closest !== 'function') return;

  const parent = img.closest('.user-avatar-wrap, .profile-avatar-wrap, .profile-thread-item__avatar, .profile-user-card__avatar, .blog-card__author, .blog-article__author, .blog-comment__avatar-wrap, .blog-hero-slide__author, .media-card-author, .media-detail-author, [data-user-avatar]') || img.parentElement;
  const fallback = parent ? parent.querySelector('[data-avatar-fallback], .avatar-fallback, .user-avatar-fallback, .blog-card__author-avatar--initial, .blog-hero-slide__author-avatar--initial, .blog-article__author-avatar--initial, .blog-comment__avatar--initial, .media-card-author-avatar--initial, .media-detail-author-avatar--initial') : null;

  const handleSuccess = () => {
    if (isDeferred(img)) return;

    img.classList.remove('opacity-0', 'hidden');
    img.classList.add('opacity-100', 'is-loaded');
    if (fallback) {
      fallback.classList.add('hidden');
      fallback.setAttribute('aria-hidden', 'true');
    }
  };

  const handleError = () => {
    if (isDeferred(img)) return;

    img.classList.remove('opacity-100', 'is-loaded');
    img.classList.add('opacity-0', 'hidden', 'is-error');
    if (fallback) {
      fallback.classList.remove('hidden');
      fallback.removeAttribute('aria-hidden');
    }
  };

  if (!img.__avatarBound) {
    img.__avatarBound = true;
    img.addEventListener('load', handleSuccess);
    img.addEventListener('error', handleError);
  }

  if (isDeferred(img)) {
    img.classList.remove('opacity-100', 'is-loaded');
    img.classList.add('opacity-0', 'hidden');
    if (fallback) {
      fallback.classList.remove('hidden');
      fallback.removeAttribute('aria-hidden');
    }
    return;
  }

  if (!img.classList.contains('is-error')) {
    img.classList.remove('hidden');
  }

  if (img.complete) {
    if (img.naturalWidth > 0 && !isDeferred(img)) {
      handleSuccess();
    } else if (img.src && !isDeferred(img)) {
      handleError();
    }
  } else if (typeof img.decode === 'function' && img.src && !isDeferred(img)) {
    img.decode().then(() => {
      if (!isDeferred(img)) handleSuccess();
    }).catch(() => {});
  }
}

function processCoverImage(img) {
  if (!img || typeof img.closest !== 'function') return;

  const categoryIconWrap = img.closest('.category-card__icon');
  if (categoryIconWrap) {
    const fallbackEl = categoryIconWrap.querySelector('.category-card__fallback-icon');
    const onCategoryLoad = () => {
      if (isDeferred(img)) return;
      img.classList.remove('hidden', 'is-error');
      img.classList.add('is-loaded');
      if (fallbackEl) {
        fallbackEl.classList.remove('category-card__fallback-icon--visible');
      }
    };
    const onCategoryError = () => {
      if (isDeferred(img)) return;
      img.classList.remove('is-loaded');
      img.classList.add('hidden', 'is-error');
      if (fallbackEl) {
        fallbackEl.classList.remove('hidden');
        fallbackEl.classList.add('category-card__fallback-icon--visible');
      }
    };
    if (!img.__categoryCoverBound) {
      img.__categoryCoverBound = true;
      img.addEventListener('load', onCategoryLoad);
      img.addEventListener('error', onCategoryError);
    }
    if (!isDeferred(img) && img.complete) {
      if (img.naturalWidth > 0) {
        onCategoryLoad();
      } else if (img.src) {
        onCategoryError();
      }
    }
    return;
  }

  const heroCoverWrap = img.closest('.blog-hero-slide__cover-wrap');
  if (heroCoverWrap) {
    const onHeroLoad = () => {
      if (isDeferred(img)) return;
      img.classList.remove('hidden', 'is-error');
      img.classList.add('is-loaded');
    };
    const onHeroError = () => {
      if (isDeferred(img)) return;
      img.classList.remove('is-loaded');
      img.classList.add('hidden', 'is-error');
      heroCoverWrap.classList.add('blog-hero-slide__cover-wrap--placeholder');
    };
    if (!img.__heroCoverBound) {
      img.__heroCoverBound = true;
      img.addEventListener('load', onHeroLoad);
      img.addEventListener('error', onHeroError);
    }
    if (!isDeferred(img) && img.complete) {
      if (img.naturalWidth > 0) {
        onHeroLoad();
      } else if (img.src) {
        onHeroError();
      }
    }
    return;
  }

  const mediaCoverWrap = img.closest('.media-card-cover-wrap');
  if (mediaCoverWrap) {
    const fallbackEl = mediaCoverWrap.querySelector('[data-cover-fallback], .media-card-cover-placeholder');
    const onMediaCoverLoad = () => {
      if (isDeferred(img)) return;
      img.classList.remove('opacity-0', 'hidden', 'is-error');
      img.classList.add('opacity-100', 'is-loaded');
      if (fallbackEl) {
        fallbackEl.classList.add('hidden');
      }
    };
    const onMediaCoverError = () => {
      if (isDeferred(img)) return;
      img.classList.remove('opacity-100', 'is-loaded');
      img.classList.add('hidden', 'is-error');
      if (fallbackEl) {
        fallbackEl.classList.remove('hidden');
      }
    };
    if (!img.__mediaCoverBound) {
      img.__mediaCoverBound = true;
      img.addEventListener('load', onMediaCoverLoad);
      img.addEventListener('error', onMediaCoverError);
    }
    if (!isDeferred(img)) {
      if (!img.classList.contains('is-error')) {
        img.classList.remove('hidden');
      }
      if (img.complete) {
        if (img.naturalWidth > 0) {
          onMediaCoverLoad();
        } else if (img.src) {
          onMediaCoverError();
        }
      }
    }
    return;
  }

  const card = img.closest('.blog-card');
  const coverLink = img.closest('.blog-card__cover-link');
  const container = coverLink || img.closest('.blog-article__cover-wrap');
  if (!container) return;

  const getOrCreatePlaceholder = () => {
    let placeholder = container.querySelector('.blog-cover-placeholder');
    if (!placeholder) {
      placeholder = document.createElement('div');
      placeholder.className = 'blog-cover-placeholder' + (container.classList.contains('blog-article__cover-wrap') ? ' blog-cover-placeholder--large' : '');
      const uid = 'bcp-' + Math.random().toString(36).substring(2, 9);
      placeholder.innerHTML = `<svg class="blog-cover-placeholder__svg" viewBox="0 0 800 450" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="${uid}-grad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#1C2330"/><stop offset="50%" stop-color="#151A23"/><stop offset="100%" stop-color="#0D1016"/></linearGradient><pattern id="${uid}-pat" width="32" height="32" patternUnits="userSpaceOnUse"><path d="M 32 0 L 0 32 M 0 0 L 32 32" fill="none" stroke="rgba(255,255,255,0.03)" stroke-width="1"/><circle cx="16" cy="16" r="1" fill="rgba(255,255,255,0.05)"/></pattern><radialGradient id="${uid}-glow" cx="80%" cy="20%" r="60%"><stop offset="0%" class="blog-cover-placeholder__glow-stop" stop-color="var(--color-primary-glow, color-mix(in srgb, var(--color-primary, #eb1536) 28%, transparent))"/><stop offset="100%" stop-color="transparent"/></radialGradient></defs><rect width="100%" height="100%" fill="url(#${uid}-grad)"/><rect width="100%" height="100%" fill="url(#${uid}-glow)"/><rect width="100%" height="100%" fill="url(#${uid}-pat)"/></svg><div class="blog-cover-placeholder__badge"><i class="fa-regular fa-image blog-cover-placeholder__icon" aria-hidden="true"></i></div>`;
      container.appendChild(placeholder);
    }
    return placeholder;
  };

  const handleCoverSuccess = () => {
    if (isDeferred(img)) return;
    img.classList.remove('opacity-0', 'hidden', 'is-error');
    img.classList.add('opacity-100', 'is-loaded');
    container.classList.remove('is-retryable');
    const placeholder = container.querySelector('.blog-cover-placeholder');
    if (placeholder) {
      placeholder.style.display = 'none';
      placeholder.classList.remove('has-load-btn', 'is-clickable');
    }
  };

  const triggerRetry = () => {
    const srcToRetry = img.dataset.src || img.dataset.originalSrc || img.getAttribute('src') || img.src;
    if (!srcToRetry) return;

    const loadBtn = container.querySelector('.blog-cover-placeholder__load-btn');
    if (loadBtn && loadBtn.disabled) return;

    if (loadBtn) {
      loadBtn.disabled = true;
      const loadingText = container.dataset.loadingText || img.dataset.loadingText || '';
      loadBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> <span>${loadingText}</span>`;
    }

    img.classList.remove('hidden', 'is-error');
    img.src = srcToRetry;
  };

  const triggerDeferredLoad = () => {
    const loadBtn = container.querySelector('.blog-cover-placeholder__load-btn');
    if (loadBtn && loadBtn.disabled) return;

    if (loadBtn) {
      loadBtn.disabled = true;
      const loadingText = container.dataset.loadingText || img.dataset.loadingText || '';
      loadBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> <span>${loadingText}</span>`;
    }

    const srcToLoad = img.dataset.src || img.dataset.originalSrc || img.src;
    img.removeAttribute('data-saver-deferred');
    img.removeAttribute('data-data-saver-adapted');
    img.removeAttribute('data-src');
    delete img.dataset.saverDeferred;
    delete img.dataset.dataSaverAdapted;
    delete img.dataset.src;
    img.src = srcToLoad;
  };

  const handleCoverError = () => {
    if (isDeferred(img)) return;
    img.classList.remove('opacity-100', 'is-loaded');
    img.classList.add('hidden', 'is-error');

    container.style.display = '';
    const placeholder = getOrCreatePlaceholder();
    placeholder.style.display = 'flex';
    if (card) {
      card.classList.remove('blog-card--no-cover');
    }

    const retryText = container.dataset.retryText || img.dataset.retryText || '';
    const srcToRetry = img.dataset.src || img.dataset.originalSrc || img.getAttribute('src') || img.src;
    if (retryText && srcToRetry) {
      container.classList.add('is-retryable');
      placeholder.classList.add('has-load-btn', 'is-clickable');

      let loadBtn = placeholder.querySelector('.blog-cover-placeholder__load-btn');
      if (!loadBtn) {
        loadBtn = document.createElement('button');
        loadBtn.type = 'button';
        loadBtn.className = 'blog-cover-placeholder__load-btn';
        placeholder.appendChild(loadBtn);
      }
      loadBtn.innerHTML = `<i class="fa-solid fa-rotate-right" aria-hidden="true"></i> <span>${retryText}</span>`;
      loadBtn.disabled = false;
      if (!loadBtn.__bound) {
        loadBtn.__bound = true;
        loadBtn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          triggerRetry();
        });
      }
    }
  };

  if (!container.__coverClickBound) {
    container.__coverClickBound = true;
    container.addEventListener('click', (e) => {
      if (e.target && typeof e.target.closest === 'function' && e.target.closest('.blog-cover-placeholder__load-btn')) {
        return;
      }
      if (img.classList.contains('is-error')) {
        e.preventDefault();
        e.stopPropagation();
        triggerRetry();
        return;
      }
      if (isDeferred(img)) {
        e.preventDefault();
        e.stopPropagation();
        triggerDeferredLoad();
        return;
      }
    }, true);
  }

  if (!img.__coverBound) {
    img.__coverBound = true;
    img.addEventListener('load', handleCoverSuccess);
    img.addEventListener('error', handleCoverError);
  }

  if (isDeferred(img)) {
    img.classList.remove('opacity-100', 'is-loaded');
    img.classList.add('opacity-0', 'hidden');
    const placeholder = getOrCreatePlaceholder();
    placeholder.style.display = 'flex';
    const loadText = container.dataset.loadText || img.dataset.loadText || '';
    if (loadText) {
      container.classList.add('is-retryable');
      placeholder.classList.add('has-load-btn', 'is-clickable');
      let loadBtn = placeholder.querySelector('.blog-cover-placeholder__load-btn');
      if (!loadBtn) {
        loadBtn = document.createElement('button');
        loadBtn.type = 'button';
        loadBtn.className = 'blog-cover-placeholder__load-btn';
        placeholder.appendChild(loadBtn);
      }
      loadBtn.innerHTML = `<i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i> <span>${loadText}</span>`;
      if (!loadBtn.__bound) {
        loadBtn.__bound = true;
        loadBtn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          triggerDeferredLoad();
        });
      }
    }
    return;
  }

  if (img.complete) {
    if (img.naturalWidth > 0 && !isDeferred(img)) {
      handleCoverSuccess();
    } else if (img.src && !isDeferred(img)) {
      handleCoverError();
    }
  } else if (typeof img.decode === 'function' && img.src && !isDeferred(img)) {
    img.decode().then(() => {
      if (!isDeferred(img)) handleCoverSuccess();
    }).catch(() => {});
  }
}

export function initAvatarFallbacks(scope) {
  const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
  const avatarImgs = root.querySelectorAll('img[data-avatar-img], img.user-avatar-img, img.profile-avatar, img.media-card-author-avatar, img.media-detail-author-avatar');
  const coverImgs = root.querySelectorAll('img[data-cover-img], img.category-card__image, img.blog-hero-slide__cover');

  avatarImgs.forEach(processAvatarImage);
  coverImgs.forEach(processCoverImage);

  if (typeof setTimeout === 'function') {
    setTimeout(() => {
      avatarImgs.forEach((img) => {
        if (!img.classList.contains('is-loaded') && !img.classList.contains('is-error')) {
          processAvatarImage(img);
        }
      });
      coverImgs.forEach((img) => {
        if (!img.classList.contains('is-loaded') && !img.classList.contains('is-error')) {
          processCoverImage(img);
        }
      });
    }, 120);
  }
}

if (typeof window !== 'undefined') {
  window.initAvatarFallbacks = initAvatarFallbacks;

  document.addEventListener('htmx:after:swap', (e) => {
    initAvatarFallbacks((e.detail?.ctx?.target ?? e.target) || document);
  });

  document.addEventListener('htmx:after:settle', (e) => {
    initAvatarFallbacks((e.detail?.ctx?.target ?? e.target) || document);
  });

  document.addEventListener('profile:tabLoaded', (e) => {
    initAvatarFallbacks(e.detail?.container || document);
  });

  document.addEventListener('data-saver-level-changed', () => {
    initAvatarFallbacks(document);
  });

  document.addEventListener('data-saver:change', () => {
    initAvatarFallbacks(document);
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initAvatarFallbacks(document));
  } else {
    initAvatarFallbacks(document);
  }
}
