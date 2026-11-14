let tooltipEl = null;
let arrowEl = null;
let activeTarget = null;
let showTimer = null;

function ensureTooltipElement() {
  if (tooltipEl && tooltipEl.isConnected) return tooltipEl;
  tooltipEl = document.createElement('div');
  tooltipEl.id = 'app-floating-tooltip';
  tooltipEl.className = 'app-floating-tooltip';
  tooltipEl.setAttribute('role', 'tooltip');
  tooltipEl.setAttribute('aria-hidden', 'true');

  arrowEl = document.createElement('div');
  arrowEl.className = 'app-floating-tooltip__arrow';
  tooltipEl.appendChild(arrowEl);

  document.body.appendChild(tooltipEl);
  return tooltipEl;
}

function resolveTooltipText(target) {
  if (!target || target.nodeType !== 1) return '';

  const explicitTooltip = target.getAttribute('data-tooltip') || target.dataset?.tooltip;
  if (explicitTooltip && explicitTooltip.trim() !== '') {
    return explicitTooltip.trim();
  }

  const isAvatar = target.classList.contains('avatar') ||
    target.classList.contains('user-avatar-img') ||
    target.classList.contains('user-avatar-wrap') ||
    target.classList.contains('online-member-avatar') ||
    target.classList.contains('overview-avatar') ||
    target.classList.contains('latest-members-strip__avatar') ||
    target.classList.contains('latest-thread-item__avatar') ||
    target.hasAttribute('data-user-avatar') ||
    target.hasAttribute('data-avatar-img') ||
    Boolean(target.closest('[data-user-avatar], .user-avatar-wrap, .overview-avatar-wrap, .latest-members-strip__avatar-link'));

  if (isAvatar) {
    const username = target.getAttribute('data-username') ||
      target.dataset?.username ||
      target.getAttribute('data-author') ||
      target.dataset?.author ||
      target.getAttribute('alt') ||
      target.getAttribute('title') ||
      target.getAttribute('data-tooltip-original-title') ||
      target.closest('[data-username]')?.dataset?.username ||
      target.closest('[data-author]')?.dataset?.author ||
      target.closest('[title]')?.getAttribute('title') ||
      target.closest('[title]')?.getAttribute('data-tooltip-original-title') ||
      target.closest('a')?.getAttribute('title') ||
      target.closest('a')?.getAttribute('data-tooltip-original-title');

    if (username && username.trim() !== '') {
      return username.trim();
    }
  }

  const title = target.getAttribute('title') || target.getAttribute('data-tooltip-original-title');
  if (title && title.trim() !== '') {
    return title.trim();
  }

  return '';
}

function findTooltipTarget(node) {
  if (!node || node.nodeType !== 1) return null;

  const target = node.closest(
    '[data-tooltip], ' +
    '[data-user-avatar], ' +
    '.user-avatar-wrap, ' +
    '.user-avatar-img, ' +
    '.avatar, ' +
    '.online-member-avatar, ' +
    '.overview-avatar, ' +
    '.overview-avatar-link, ' +
    '.latest-members-strip__avatar-link, ' +
    '.sidebar-member-item__avatar-link, ' +
    '.sidebar-profile-post-item__avatar-link, ' +
    '.site-footer__rss-link, ' +
    '.back-to-top, ' +
    'button[title], ' +
    'a[title]:not(.site-header__nav-link)'
  );

  if (!target) return null;

  if (
    (target.classList.contains('sidebar-nav__link') || target.classList.contains('sidebar-nav__cta')) &&
    !target.closest('[data-sidebar-state="icons"]')
  ) {
    return null;
  }

  return target;
}

function suppressNativeTitles(target) {
  if (!target || target.nodeType !== 1) return;
  let el = target;
  while (el && el.nodeType === 1 && el !== document.body) {
    if (el.hasAttribute('title') && el.getAttribute('title')) {
      el.setAttribute('data-tooltip-original-title', el.getAttribute('title'));
      el.removeAttribute('title');
    }
    el = el.parentElement;
  }
  target.querySelectorAll('[title]').forEach((child) => {
    if (child.getAttribute('title')) {
      child.setAttribute('data-tooltip-original-title', child.getAttribute('title'));
      child.removeAttribute('title');
    }
  });
}

function restoreNativeTitles() {
  document.querySelectorAll('[data-tooltip-original-title]').forEach((el) => {
    const orig = el.getAttribute('data-tooltip-original-title');
    if (orig !== null) {
      el.setAttribute('title', orig);
    }
    el.removeAttribute('data-tooltip-original-title');
  });
}

function showTooltip(target) {
  if (!target || !target.isConnected) return;
  const text = resolveTooltipText(target);
  if (!text) return;

  const tip = ensureTooltipElement();
  suppressNativeTitles(target);

  if (activeTarget === target && tip.classList.contains('app-floating-tooltip--visible')) {
    return;
  }

  activeTarget = target;
  clearTimeout(showTimer);

  showTimer = setTimeout(() => {
    if (activeTarget !== target || !target.isConnected) return;

    tip.childNodes.forEach(child => {
      if (child !== arrowEl) child.remove();
    });
    tip.insertBefore(document.createTextNode(text), arrowEl);

    tip.classList.remove('app-floating-tooltip--visible', 'app-floating-tooltip--top', 'app-floating-tooltip--bottom');

    const rect = target.getBoundingClientRect();
    const tipRect = tip.getBoundingClientRect();
    const margin = 8;

    let top = rect.top - tipRect.height - margin;
    let isBottom = false;

    if (top < 10) {
      top = rect.bottom + margin;
      isBottom = true;
    }

    let left = rect.left + (rect.width / 2) - (tipRect.width / 2);
    const minLeft = 8;
    const maxLeft = window.innerWidth - tipRect.width - 8;

    if (left < minLeft) left = minLeft;
    if (left > maxLeft) left = maxLeft;

    if (typeof window !== 'undefined' && window.CspStyleRegistry) {
      window.CspStyleRegistry.apply(tip, {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`
      });
    } else {
      tip.style.top = `${Math.round(top)}px`;
      tip.style.left = `${Math.round(left)}px`;
    }

    tip.classList.add(isBottom ? 'app-floating-tooltip--bottom' : 'app-floating-tooltip--top');
    tip.classList.add('app-floating-tooltip--visible');
    tip.setAttribute('aria-hidden', 'false');
  }, 100);
}

function hideTooltip() {
  clearTimeout(showTimer);
  restoreNativeTitles();
  activeTarget = null;
  if (tooltipEl) {
    if (typeof window !== 'undefined' && window.CspStyleRegistry) {
      window.CspStyleRegistry.clear(tooltipEl);
    }
    tooltipEl.classList.remove('app-floating-tooltip--visible');
    tooltipEl.setAttribute('aria-hidden', 'true');
  }
}

export function initTooltips() {
  if (typeof window === 'undefined' || typeof document === 'undefined') return;
  if (window.__tooltipsInitialized) return;
  window.__tooltipsInitialized = true;

  document.addEventListener('mouseover', (e) => {
    const target = findTooltipTarget(e.target);
    if (target) {
      showTooltip(target);
    } else if (activeTarget) {
      hideTooltip();
    }
  }, true);

  document.addEventListener('mouseout', (e) => {
    if (!activeTarget) return;
    const nextTarget = findTooltipTarget(e.relatedTarget);
    if (nextTarget !== activeTarget) {
      hideTooltip();
    }
  }, true);

  document.addEventListener('focusin', (e) => {
    const target = findTooltipTarget(e.target);
    if (target) {
      showTooltip(target);
    }
  }, true);

  document.addEventListener('focusout', () => {
    hideTooltip();
  }, true);

  document.addEventListener('click', () => {
    hideTooltip();
  }, true);

  window.addEventListener('scroll', () => {
    if (activeTarget) {
      hideTooltip();
    }
  }, { passive: true });
}
