import { initAvatarFallbacks } from '../common/avatar-fallback.js';

export const initAppUiEvents = () => {
  if (typeof window !== 'undefined' && window.__appUiEventsAttached) {
    return;
  }
  if (typeof window !== 'undefined') {
    window.__appUiEventsAttached = true;
  }

  document.addEventListener('click', (e) => {
    const dismissButton = e.target.closest('[data-dismiss="alert"]');
    if (dismissButton) {
      const alert = dismissButton.closest('.status-card, .alert');
      if (alert) {
        alert.remove();
      }
      return;
    }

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
    const card = btn.closest('.forum-card, .panel, .category-group');
    if (card) {
      card.classList.toggle('panel--collapsed', isHidden);
      card.classList.toggle('category-group--collapsed', isHidden);
    }
    if (storageKey) {
      try {
        localStorage.setItem(storageKey, isHidden ? 'collapsed' : 'expanded');
      } catch (err) {}
    }
  });

  document.addEventListener('click', (e) => {
    const header = e.target.closest('.category-group__header');
    if (!header) return;
    if (e.target.closest('a, button, input, select, textarea, .category-group__count, .badge, [data-prevent-collapse]')) {
      return;
    }
    const collapseBtn = header.querySelector('.category-group__collapse-btn, [data-collapse-target]');
    if (collapseBtn) {
      collapseBtn.click();
    }
  });

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('.sidebar-widget__toggle, .sidebar-widget__header, [data-widget-toggle]');
    if (!trigger) return;
    if (e.target.closest('a, input, select, textarea')) return;
    const widget = trigger.closest('.sidebar-widget');
    if (!widget) return;
    if (e.__sidebarToggleHandled) return;
    e.__sidebarToggleHandled = true;
    const isCollapsed = widget.classList.toggle('is-collapsed');
    widget.classList.toggle('sidebar-widget--collapsed', isCollapsed);
    const toggleBtn = widget.querySelector('.sidebar-widget__toggle');
    if (toggleBtn) {
      toggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
    }
    const widgetId = widget.getAttribute('data-widget-id');
    if (widgetId) {
      try {
        localStorage.setItem('sidebar_widget_' + widgetId, isCollapsed ? 'collapsed' : 'open');
      } catch (err) {}
    }
  });

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-category-view]');
    if (!btn) return;
    const rawMode = btn.dataset.categoryView;
    const isSingle = rawMode === 'single' || rawMode === 'list';
    const mode = isSingle ? 'single' : 'double';
    const targetSelector = btn.dataset.target;
    const targetContainer = targetSelector ? document.querySelector(targetSelector) : btn.closest('.category-section');
    if (!targetContainer) return;

    targetContainer.dataset.categoryLayout = mode;
    const parentSection = targetContainer.closest('.category-section, .category-showcase');
    if (parentSection) {
      parentSection.dataset.categoryLayout = mode;
    }
    document.querySelectorAll('.category-showcase, .category-section, .category-groups').forEach((el) => {
      el.dataset.categoryLayout = mode;
    });
    document.documentElement.dataset.categoryViewMode = mode;

    const grids = Array.from(document.querySelectorAll('.category-showcase .category-grid, .category-section .category-grid, .category-groups .category-grid'));
    if (grids.length === 0) {
      grids.push(targetContainer);
    }

    grids.forEach((grid) => {
      grid.dataset.categoryLayout = mode;
      if (isSingle) {
        grid.classList.remove('category-grid--cols-2', 'category-grid--cols-3');
        grid.classList.add('category-grid--cols-1', 'category-grid--list');
      } else {
        grid.classList.remove('category-grid--cols-1', 'category-grid--list', 'category-grid--cols-3');
        grid.classList.add('category-grid--cols-2');
      }
    });

    document.querySelectorAll('.view-mode-switcher').forEach((switcher) => {
      switcher.querySelectorAll('[data-category-view]').forEach((b) => {
        const bMode = b.dataset.categoryView;
        const bIsSingle = bMode === 'single' || bMode === 'list';
        const isActive = (isSingle && bIsSingle) || (!isSingle && !bIsSingle);
        b.classList.toggle('view-mode-btn--active', isActive);
        b.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
    });

    try {
      localStorage.setItem('category_view_mode', mode);
      document.cookie = `category_view_mode=${mode}; path=/; max-age=31536000; SameSite=Lax`;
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
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true, headers: { 'HX-Boosted': 'true' } });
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
      window.htmx.ajax('GET', href, { target: 'body', swap: 'innerHTML', pushUrl: true, headers: { 'HX-Boosted': 'true' } });
    } else {
      window.location.href = href;
    }
  });

  document.addEventListener('click', (e) => {
    const backBtn = e.target.closest('#back-to-top');
    if (backBtn) {
      e.preventDefault();
      window.scrollTo({ top: 0, behavior: 'smooth' });
      document.documentElement.scrollTop = 0;
      document.body.scrollTop = 0;
      return;
    }

    const previewTrigger = e.target.closest('[data-instant-preview]');
    const streamRow = e.target.closest('.aurora-stream-row[data-thread-id], .studio-discussion-row[data-thread-id]');
    if (previewTrigger || (streamRow && !e.target.closest('a:not([data-instant-preview])'))) {
      const row = streamRow || previewTrigger.closest('[data-thread-id]');
      const workspace = row ? (row.closest('[data-workspace]') || row.closest('.aurora-workspace-grid, .studio-portal-grid')) : null;
      if (row && workspace) {
        if (previewTrigger) {
          e.preventDefault();
        }
        workspace.querySelectorAll('.aurora-stream-row, .studio-discussion-row').forEach((r) => {
          r.classList.toggle('is-selected', r === row);
        });
        const card = workspace.querySelector('[data-inspector-thread-id]');
        if (card) {
          card.setAttribute('data-inspector-thread-id', row.dataset.threadId || '');
        }
        const idBadgeEl = workspace.querySelector('[data-inspector-id-badge]');
        if (idBadgeEl && row.dataset.threadId) {
          const prefix = idBadgeEl.getAttribute('data-prefix') || '';
          idBadgeEl.textContent = prefix ? `${prefix} #${row.dataset.threadId}` : `#${row.dataset.threadId}`;
        }
        const authorEl = workspace.querySelector('[data-inspector-author]');
        if (authorEl && row.dataset.threadAuthor) {
          authorEl.textContent = row.dataset.threadAuthor;
        }
        const repliesEl = workspace.querySelector('[data-inspector-replies]');
        if (repliesEl && row.dataset.threadReplies) {
          repliesEl.textContent = row.dataset.threadReplies;
        }
        const viewsEl = workspace.querySelector('[data-inspector-views]');
        if (viewsEl && row.dataset.threadViews) {
          viewsEl.textContent = row.dataset.threadViews;
        }
        const solvedEl = workspace.querySelector('[data-inspector-solved]');
        if (solvedEl) {
          solvedEl.classList.toggle('hidden', row.dataset.threadSolved !== '1');
        }
        const titleEl = workspace.querySelector('[data-inspector-title]');
        if (titleEl && row.dataset.threadTitle) {
          titleEl.textContent = row.dataset.threadTitle;
        }
        const excerptEl = workspace.querySelector('[data-inspector-excerpt]');
        if (excerptEl && row.dataset.threadExcerpt) {
          excerptEl.textContent = row.dataset.threadExcerpt;
        }
        workspace.querySelectorAll('[data-inspector-url]').forEach((link) => {
          if (row.dataset.threadUrl) {
            link.setAttribute('href', row.dataset.threadUrl);
          }
        });
        return;
      }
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
      const mode = threadsViewBtn.getAttribute('data-threads-view') === 'double' ? 'double' : 'single';
      document.documentElement.dataset.threadsViewMode = mode;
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
        document.cookie = `threads_view_mode=${mode}; path=/; max-age=31536000; SameSite=Lax`;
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

  let lastFilterSubmitTime = 0;
  let lastFilterSubmittedForm = null;

  document.addEventListener('change', (e) => {
    if (e.target && e.target.matches && e.target.matches('[data-select-hidden-input]')) {
      const customSelect = e.target.closest('[data-custom-select]');
      if (customSelect && customSelect._nativeSelect) {
        return;
      }
    }
    const form = e.target.closest('form[data-threads-filters]');
    if (!form) return;
    const pageInput = form.querySelector('input[name="page"]');
    if (pageInput) {
      pageInput.value = '1';
    }
    const now = Date.now();
    if (lastFilterSubmittedForm === form && now - lastFilterSubmitTime < 60) {
      return;
    }
    lastFilterSubmittedForm = form;
    lastFilterSubmitTime = now;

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
  document.addEventListener('click', (e) => {
    const pill = e.target.closest('[data-cat-filter]');
    if (!pill) return;
    const root = pill.closest('[data-category-filter-root]');
    if (!root) return;

    const pills = root.querySelectorAll('[data-cat-filter]');
    pills.forEach((p) => {
      const isActive = p === pill;
      p.classList.toggle('category-filter-pill--active', isActive);
      p.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });

    applyCategoryFilter(root);
  });

  document.addEventListener('click', (e) => {
    const clearBtn = e.target.closest('[data-category-filter-clear], .category-archive-search__clear');
    if (!clearBtn) return;
    const root = clearBtn.closest('[data-category-filter-root]');
    if (!root) return;

    const input = root.querySelector('[data-category-filter-search], .category-archive-search__input');
    if (input) {
      input.value = '';
      input.focus();
    }
    applyCategoryFilter(root);
  });

  document.addEventListener('input', (e) => {
    const input = e.target.closest('[data-category-filter-search], .category-archive-search__input');
    if (!input) return;
    const root = input.closest('[data-category-filter-root]');
    if (!root) return;

    applyCategoryFilter(root);
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      const input = e.target.closest('[data-category-filter-search], .category-archive-search__input');
      if (input && input.value) {
        input.value = '';
        const root = input.closest('[data-category-filter-root]');
        if (root) {
          applyCategoryFilter(root);
        }
      }
    }
  });
};

export const applyCategoryFilter = (root) => {
  if (!root) return;
  const activePill = root.querySelector('[data-cat-filter].category-filter-pill--active')
    || root.querySelector('[data-cat-filter="all"]');
  const activeFilter = activePill?.getAttribute('data-cat-filter') || 'all';

  const input = root.querySelector('[data-category-filter-search], .category-archive-search__input');
  const query = input?.value ? input.value.trim().toLowerCase() : '';

  const clearBtn = root.querySelector('[data-category-filter-clear], .category-archive-search__clear');
  if (clearBtn) {
    clearBtn.hidden = query === '';
  }

  const groups = root.querySelectorAll('.category-group[data-category-group]');
  let totalVisibleCards = 0;

  groups.forEach((g) => {
    const gKey = g.getAttribute('data-category-group') || '';
    const gMatch = (activeFilter === 'all')
      || (activeFilter === 'community' && (gKey === 'community' || gKey === 'daily' || gKey === 'culture'))
      || (activeFilter === 'technology' && (gKey === 'technology' || gKey === 'gaming'))
      || (activeFilter === 'anime' && (gKey === 'anime_general' || gKey === 'anime_titles' || gKey === 'anime'));

    const cards = g.querySelectorAll('.category-card');
    let visibleCount = 0;

    cards.forEach((c) => {
      const tEl = c.querySelector('.category-card__title');
      const dEl = c.querySelector('.category-card__desc');
      const text = `${tEl ? tEl.textContent : ''} ${dEl ? dEl.textContent : ''}`.toLowerCase();
      const qMatch = !query || text.includes(query);
      const show = gMatch && qMatch;

      c.hidden = !show;
      if (show) {
        visibleCount++;
      }
    });

    g.hidden = visibleCount === 0;
    totalVisibleCards += visibleCount;
  });

  const emptyEl = root.querySelector('[data-category-filter-empty]');
  if (emptyEl) {
    emptyEl.hidden = totalVisibleCards > 0 || groups.length === 0;
  }
};
