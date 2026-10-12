import { HeaderDropdowns } from './HeaderDropdowns.js';
import { HeaderLayout } from './HeaderLayout.js';

let globalListenersBound = false;

const isEditingText = (target) => {
  if (!target) return false;
  const tag = target.tagName ? target.tagName.toLowerCase() : '';
  return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
};

export class HeaderShortcuts {
  static setupSearchInputs(root) {
    const searchInputs = (root || document).querySelectorAll('#global-search-input, [data-debounce-search], input[name="q"]');
    searchInputs.forEach((input) => {
      if (input.__headerBound) return;
      input.__headerBound = true;
      input.dataset.headerBound = 'true';

      let timer = null;
      input.addEventListener('input', (e) => {
        clearTimeout(timer);
        const query = e.target.value;
        timer = setTimeout(() => {
          input.dispatchEvent(new CustomEvent('debounced-search', { detail: { query } }));
        }, 300);
      });
    });
  }

  static setupWidgets(root) {
    const widgets = (root || document).querySelectorAll('.sidebar-widget[data-widget-id]');
    widgets.forEach((widget) => {
      const widgetId = widget.getAttribute('data-widget-id');
      if (widgetId) {
        try {
          if (localStorage.getItem('sidebar_widget_' + widgetId) === 'collapsed') {
            widget.classList.add('is-collapsed');
          }
        } catch (e) {}
      }
    });

    const langButtons = (root || document).querySelectorAll('.language-selection-btn');
    langButtons.forEach((btnEl) => {
      if (btnEl.__headerBound) return;
      btnEl.__headerBound = true;
      btnEl.dataset.headerBound = 'true';

      btnEl.addEventListener('click', () => {
        if (window.location.hash) {
          const href = btnEl.getAttribute('href');
          if (href && href.indexOf('#') === -1) {
            btnEl.setAttribute('href', href + window.location.hash);
          }
        }
      });
    });
  }

  static bindGlobalListeners() {
    if (globalListenersBound || typeof document === 'undefined') return;
    globalListenersBound = true;

    document.addEventListener('click', (e) => {
      const m = document.getElementById('mobile-nav-menu');
      const b = document.getElementById('mobile-menu-toggle');
      if (m && !m.classList.contains('hidden') && !m.contains(e.target) && (!b || !b.contains(e.target))) {
        m.classList.add('hidden');
        if (b) {
          b.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
        }
      }

      const toggle = e.target.closest('.dropdown-toggle, [data-dropdown-toggle]');
      if (toggle && !toggle.__headerBound) {
        const parent = toggle.closest('.dropdown');
        if (parent) {
          const isExpanded = parent.classList.contains('is-active');
          HeaderDropdowns.closeAllDropdowns();
          if (!isExpanded) {
            parent.classList.add('is-active');
            const menuEl = parent.querySelector('.dropdown-menu');
            if (menuEl) menuEl.classList.add('show');
            toggle.setAttribute('aria-expanded', 'true');
          }
          return;
        }
      }

      if (!e.target.closest('.dropdown') || e.target.closest('.dropdown a, .dropdown-item, [data-dropdown-close]')) {
        HeaderDropdowns.closeAllDropdowns();
      }

      const trigger = e.target.closest('.sidebar-widget__header, [data-widget-toggle]');
      if (trigger) {
        const widget = trigger.closest('.sidebar-widget');
        if (widget) {
          const isCollapsed = widget.classList.toggle('is-collapsed');
          const widgetId = widget.getAttribute('data-widget-id');
          if (widgetId) {
            try {
              localStorage.setItem('sidebar_widget_' + widgetId, isCollapsed ? 'collapsed' : 'open');
            } catch (err) {}
          }
        }
      }
    });

    document.addEventListener('keydown', (e) => {
      const m = document.getElementById('mobile-nav-menu');
      const b = document.getElementById('mobile-menu-toggle');
      if (m && !m.classList.contains('hidden') && e.key === 'Escape') {
        m.classList.add('hidden');
        if (b) {
          b.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
          b.focus();
        }
        return;
      }

      const sb = document.getElementById('mobile-search-bar');
      const st = document.getElementById('mobile-search-toggle');
      if (sb && !sb.classList.contains('hidden') && e.key === 'Escape') {
        sb.classList.add('hidden');
        if (st) {
          st.setAttribute('aria-expanded', 'false');
          st.focus();
        }
      }

      if (e.key === 'Escape') {
        HeaderDropdowns.closeAllDropdowns();
      }

      if ((e.key === '/' && !isEditingText(e.target)) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
        const searchInputEl = document.getElementById('global-search-input');
        if (searchInputEl) {
          e.preventDefault();
          searchInputEl.focus();
          searchInputEl.select();
        }
      }
    });

    window.addEventListener('resize', () => {
      HeaderLayout.updateHeaderNavLayout(document);

      const header = document.getElementById('site-header');
      const isCompact = header && header.classList.contains('site-header--compact-nav');

      if (window.innerWidth >= 1200 && !isCompact) {
        const m = document.getElementById('mobile-nav-menu');
        const b = document.getElementById('mobile-menu-toggle');
        if (m && !m.classList.contains('hidden')) {
          m.classList.add('hidden');
          if (b) b.setAttribute('aria-expanded', 'false');
          document.body.classList.remove('menu-open');
        }

        const sb = document.getElementById('mobile-search-bar');
        const st = document.getElementById('mobile-search-toggle');
        if (sb && !sb.classList.contains('hidden')) {
          sb.classList.add('hidden');
          if (st) st.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }
}
