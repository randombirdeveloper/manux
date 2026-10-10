import { initAvatarFallbacks } from '../common/avatar-fallback.js';

export const initAppUiEvents = () => {
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-collapse-target]:not([data-overview-collapse])');
    if (!btn) return;
    const targetSelector = btn.getAttribute('data-collapse-target');
    const storageKey = btn.getAttribute('data-collapse-storage');
    const target = document.querySelector(targetSelector);
    if (!target) return;

    const isHidden = target.classList.toggle('hidden');
    target.hidden = isHidden;
    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    const expandLabel = btn.getAttribute('data-collapse-expand-label');
    const collapseLabel = btn.getAttribute('data-collapse-collapse-label');
    if (expandLabel && collapseLabel) {
      btn.setAttribute('aria-label', isHidden ? expandLabel : collapseLabel);
    }
    const icon = btn.querySelector('.fa-chevron-up, .fa-chevron-down, .panel__collapse-icon');
    if (icon) {
      icon.classList.toggle('rotate-180', isHidden);
    }
    const card = btn.closest('.forum-card, .panel');
    if (card) {
      card.classList.toggle('panel--collapsed', isHidden);
    }
    if (storageKey) {
      try {
        localStorage.setItem(storageKey, isHidden ? 'collapsed' : 'expanded');
      } catch (err) {}
    }
  });

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-category-view]');
    if (!btn) return;
    const mode = btn.dataset.categoryView;
    const targetSelector = btn.dataset.target;
    const target = targetSelector ? document.querySelector(targetSelector) : btn.closest('.category-section')?.querySelector('.category-grid');
    if (!target) return;

    const switcher = btn.closest('.view-mode-switcher');
    if (switcher) {
      switcher.querySelectorAll('[data-category-view]').forEach((b) => {
        const isActive = b === btn;
        b.classList.toggle('view-mode-btn--active', isActive);
        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
    }

    if (mode === 'list') {
      target.classList.remove('category-grid--cols-2', 'category-grid--cols-3');
      target.classList.add('category-grid--cols-1', 'category-grid--list');
    } else {
      target.classList.remove('category-grid--cols-1', 'category-grid--list', 'category-grid--cols-3');
      target.classList.add('category-grid--cols-2');
    }

    try {
      localStorage.setItem('category_view_mode', mode);
    } catch (err) {
      console.warn(err);
    }
  });

  document.addEventListener('click', (e) => {
    const card = e.target.closest('.category-card[data-href], .forum-row[data-href]');
    if (!card) return;
    if (document.body.classList.contains('live-designer-open')) return;

    const interactive = e.target.closest('a, button, input, select, textarea, [role="button"]');
    if (interactive && interactive !== card) {
      return;
    }

    const href = card.dataset.href;
    if (!href) return;

    if (e.ctrlKey || e.metaKey || e.button === 1) {
      window.open(href, '_blank');
      return;
    }

    const innerLink = card.querySelector('a');
    if (innerLink && innerLink !== e.target) {
      innerLink.click();
      return;
    }

    if (window.htmx && typeof window.htmx.ajax === 'function') {
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true });
    } else {
      window.location.href = href;
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    const active = document.activeElement;
    if (!active || !active.matches('.category-card[data-href], .forum-row[data-href]')) return;
    if (active.querySelector('a:focus, button:focus')) return;

    const href = active.dataset.href;
    if (!href) return;

    e.preventDefault();
    if (e.ctrlKey || e.metaKey) {
      window.open(href, '_blank');
      return;
    }

    const innerLink = active.querySelector('a');
    if (innerLink) {
      innerLink.click();
      return;
    }

    if (window.htmx && typeof window.htmx.ajax === 'function') {
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true });
    } else {
      window.location.href = href;
    }
  });

  document.addEventListener('click', (e) => {
    const backBtn = e.target.closest('#back-to-top');
    if (backBtn) {
      window.scrollTo({ top: 0, behavior: 'smooth' });
      return;
    }

    const annBtn = e.target.closest('[data-announcement-toggle]');
    if (annBtn) {
      const panel = annBtn.closest('.community-widget') || annBtn.parentElement;
      const text = panel ? panel.querySelector('.community-widget__text') : null;
      if (text) {
        const isExpanded = annBtn.getAttribute('aria-expanded') === 'true';
        annBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        text.classList.toggle('community-widget__text--expanded', !isExpanded);
        const labelSpan = annBtn.querySelector('span');
        if (labelSpan) {
          labelSpan.textContent = isExpanded
            ? (annBtn.getAttribute('data-text-more') || labelSpan.textContent)
            : (annBtn.getAttribute('data-text-less') || labelSpan.textContent);
        }
      }
      return;
    }

    const memBtn = e.target.closest('[data-members-toggle]');
    if (memBtn) {
      const panel = memBtn.closest('.community-widget') || memBtn.parentElement;
      const list = panel ? panel.querySelector('[data-community-members]') : null;
      if (list) {
        const isExpanded = memBtn.getAttribute('aria-expanded') === 'true';
        memBtn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
        list.classList.toggle('community-members--expanded', !isExpanded);
        const labelSpan = memBtn.querySelector('span');
        if (labelSpan) {
          labelSpan.textContent = isExpanded
            ? (memBtn.getAttribute('data-text-more') || labelSpan.textContent)
            : (memBtn.getAttribute('data-text-less') || labelSpan.textContent);
        }
      }
      return;
    }

    const threadsViewBtn = e.target.closest('[data-threads-view]');
    if (threadsViewBtn) {
      const mode = threadsViewBtn.getAttribute('data-threads-view') || 'single';
      const switcher = threadsViewBtn.closest('.threads-view-mode-switcher');
      if (switcher) {
        switcher.querySelectorAll('[data-threads-view]').forEach((b) => {
          const isActive = b === threadsViewBtn;
          b.classList.toggle('view-mode-btn--active', isActive);
          b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
      }
      const section = threadsViewBtn.closest('.discussion-index-section') || document;
      section.querySelectorAll('[data-threads-list]').forEach((list) => {
        list.classList.toggle('threads-panel--double', mode === 'double');
        list.classList.toggle('threads-panel--single', mode !== 'double');
      });
      try {
        localStorage.setItem('threads_view_mode', mode);
      } catch (err) {
        console.warn(err);
      }
      return;
    }

    const filterToggleBtn = e.target.closest('[data-threads-filter-toggle]');
    if (filterToggleBtn) {
      const wrapper = filterToggleBtn.closest('.threads-toolbar-wrapper') || document;
      const targetId = filterToggleBtn.getAttribute('aria-controls') || 'threads-advanced-filters';
      const panel = wrapper.querySelector('#' + targetId) || document.getElementById(targetId);
      if (panel) {
        const isHidden = !panel.hidden && panel.classList.contains('threads-advanced-panel--open');
        panel.hidden = isHidden;
        panel.classList.toggle('threads-advanced-panel--open', !isHidden);
        filterToggleBtn.setAttribute('aria-expanded', !isHidden ? 'true' : 'false');
        filterToggleBtn.classList.toggle('threads-toolbar__filter-toggle--active', !isHidden);
      }
      return;
    }

    const applyFiltersBtn = e.target.closest('[data-threads-apply-filters]');
    if (applyFiltersBtn) {
      const wrapper = applyFiltersBtn.closest('.threads-toolbar-wrapper') || document;
      const form = wrapper.querySelector('form[data-threads-filters]');
      const panel = applyFiltersBtn.closest('#threads-advanced-filters, .threads-advanced-panel') || wrapper.querySelector('#threads-advanced-filters');
      if (form && panel) {
        panel.querySelectorAll('input[name]').forEach((input) => {
          let formInput = form.querySelector(`input[name="${input.name}"]`);
          if (input.type === 'checkbox') {
            if (input.checked) {
              if (!formInput) {
                formInput = document.createElement('input');
                formInput.type = 'hidden';
                formInput.name = input.name;
                form.appendChild(formInput);
              }
              formInput.value = input.value;
            } else if (formInput) {
              formInput.remove();
            }
          } else {
            if (input.value && input.value.trim() !== '') {
              if (!formInput) {
                formInput = document.createElement('input');
                formInput.type = 'hidden';
                formInput.name = input.name;
                form.appendChild(formInput);
              }
              formInput.value = input.value;
            } else if (formInput) {
              formInput.remove();
            }
          }
        });
        const pageInput = form.querySelector('input[name="page"]');
        if (pageInput) {
          pageInput.value = '1';
        }
        if (window.htmx && typeof window.htmx.trigger === 'function') {
          window.htmx.trigger(form, 'submit');
        } else if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.submit();
        }
      }
      return;
    }
  });

  document.addEventListener('change', (e) => {
    const form = e.target.closest('form[data-threads-filters]');
    if (!form) return;
    const pageInput = form.querySelector('input[name="page"]');
    if (pageInput) {
      pageInput.value = '1';
    }
    if (window.htmx && typeof window.htmx.trigger === 'function') {
      window.htmx.trigger(form, 'submit');
    } else if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('[data-dropdown].open, .dropdown.open, .modal:not(.hidden)').forEach((el) => {
        el.classList.remove('open');
        if (el.classList.contains('modal')) {
          el.classList.add('hidden');
        }
      });
      const mobileNav = document.querySelector('#mobile-menu, [data-mobile-menu]');
      if (mobileNav && !mobileNav.classList.contains('hidden')) {
        mobileNav.classList.add('hidden');
        const toggler = document.querySelector('[data-mobile-toggle]');
        if (toggler) {
          toggler.setAttribute('aria-expanded', 'false');
          toggler.focus();
        }
      }
    }
  });

  document.addEventListener('click', (e) => {
    const tabLink = e.target.closest('.tab-link');
    if (!tabLink) return;
    const targetId = tabLink.dataset.target || tabLink.getAttribute('href');
    if (!targetId || !targetId.startsWith('#')) return;
    const targetPane = document.querySelector(targetId);
    if (!targetPane) return;
    e.preventDefault();

    const tabsContainer = tabLink.closest('.tabs');
    if (tabsContainer) {
      tabsContainer.querySelectorAll('.tab-link').forEach((tl) => {
        tl.classList.remove('tab-link--active');
        tl.setAttribute('aria-selected', 'false');
      });
      tabsContainer.querySelectorAll('.tab-pane').forEach((tp) => {
        tp.classList.remove('active');
      });
    }

    tabLink.classList.add('tab-link--active');
    tabLink.setAttribute('aria-selected', 'true');
    targetPane.classList.add('active');
    initAvatarFallbacks(targetPane);
  });

  document.addEventListener('click', (e) => {
    const errorBtn = e.target.closest('[data-error-action]');
    if (!errorBtn) return;
    const action = errorBtn.dataset.errorAction;
    if (action === 'back') {
      e.preventDefault();
      if (window.history.length > 1) {
        window.history.back();
      } else {
        window.location.assign('/');
      }
    } else if (action === 'reload') {
      e.preventDefault();
      window.location.reload();
    }
  });
};
