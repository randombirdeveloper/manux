export function initAvatarFallbacks(scope) {
  const root = (scope && typeof scope.querySelectorAll === 'function') ? scope : document;
  const imgs = root.querySelectorAll('img[data-avatar-img], img[data-cover-img]');

  const isDeferred = (el) => el.hasAttribute('data-saver-deferred') || el.hasAttribute('data-src') || !!el.dataset.saverDeferred;

  imgs.forEach((img) => {
    if (img.__avatarBound) {
      if (img.complete) {
        if (img.naturalWidth > 0) {
          img.classList.remove('opacity-0', 'hidden');
          img.classList.add('opacity-100', 'is-loaded');
        } else if (img.src && !isDeferred(img)) {
          img.classList.remove('opacity-100', 'is-loaded');
          img.classList.add('opacity-0', 'hidden', 'is-error');
        }
      }
      return;
    }
    img.__avatarBound = true;

    const handleSuccess = () => {
      img.classList.remove('opacity-0', 'hidden');
      img.classList.add('opacity-100', 'is-loaded');
    };

    const handleError = () => {
      if (isDeferred(img)) {
        return;
      }
      img.classList.remove('opacity-100', 'is-loaded');
      img.classList.add('opacity-0', 'hidden', 'is-error');
    };

    img.addEventListener('load', handleSuccess);
    img.addEventListener('error', handleError);

    if (img.complete) {
      if (img.naturalWidth > 0) {
        handleSuccess();
      } else if (img.src && !isDeferred(img)) {
        handleError();
      }
    }
  });
}

if (typeof window !== 'undefined') {
  window.initAvatarFallbacks = initAvatarFallbacks;
  document.addEventListener('htmx:afterSwap', (e) => {
    initAvatarFallbacks(e.detail?.target || document);
  });
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initAvatarFallbacks(document));
  } else {
    initAvatarFallbacks(document);
  }
}
