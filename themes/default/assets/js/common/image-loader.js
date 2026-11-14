export function setupImageLoader(wrap) {
  if (!wrap || wrap.dataset.imageLoaderBound === '1') return;
  wrap.dataset.imageLoaderBound = '1';

  var img = wrap.querySelector('img');
  if (!img) return;

  var retryBox = wrap.querySelector('.image-loader-retry');
  var retryBtn = retryBox ? retryBox.querySelector('button') : null;

  if (img.dataset.lqip && !img.dataset.lqipApplied) {
    img.dataset.lqipApplied = '1';
    img.style.backgroundImage = 'url(' + img.dataset.lqip + ')';
    img.style.backgroundSize = 'cover';
    img.classList.add('lqip-blur');
  }

  function markLoaded() {
    wrap.classList.remove('is-loading', 'is-error');
    wrap.classList.add('is-loaded');
    img.classList.remove('lqip-blur');
    img.classList.add('lqip-loaded');
    if (retryBox) retryBox.classList.add('hidden');
  }

  function markError() {
    wrap.classList.remove('is-loading', 'is-loaded');
    wrap.classList.add('is-error');
    if (retryBox) retryBox.classList.remove('hidden');
  }

  function retryLoad() {
    wrap.classList.remove('is-error', 'is-loaded');
    wrap.classList.add('is-loading');
    if (retryBox) retryBox.classList.add('hidden');

    var rawSrc = img.dataset.originalSrc || img.getAttribute('src') || '';
    if (!img.dataset.originalSrc && rawSrc) {
      img.dataset.originalSrc = rawSrc;
    }
    var baseSrc = img.dataset.originalSrc;
    var separator = baseSrc.indexOf('?') === -1 ? '?' : '&';
    var cleanSrc = baseSrc.replace(/([?&])retry=\d+/, '');
    separator = cleanSrc.indexOf('?') === -1 ? '?' : '&';
    img.src = cleanSrc + separator + 'retry=' + Date.now();
  }

  if (retryBtn) {
    retryBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      retryLoad();
    });
  }

  if (img.complete && img.naturalWidth > 0) {
    markLoaded();
    return;
  }

  wrap.classList.add('is-loading');
  img.addEventListener('load', markLoaded);
  img.addEventListener('error', markError);
}

export function initImageLoader(scope = document) {
  if (typeof document === 'undefined') return;
  var root = scope || document;
  var wraps = root.querySelectorAll('.image-loader-wrap');
  wraps.forEach(function(wrap) {
    setupImageLoader(wrap);
  });
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      initImageLoader();
    });
  } else {
    initImageLoader();
  }

  document.addEventListener('htmx:after:swap', function(e) {
    initImageLoader(e.target instanceof Element ? e.target : document);
  });
}
