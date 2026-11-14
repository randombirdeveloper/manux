import { initSidebarNav } from './sidebar-nav.js';
import { resolveActiveLink } from './navigation/active-link-resolver.js';
import { initThemeModeToggle } from './theme/theme-mode-toggle.js';
import { HeaderDropdowns } from './header/HeaderDropdowns.js';
import { HeaderMobileMenu } from './header/HeaderMobileMenu.js';
import { HeaderLayout } from './header/HeaderLayout.js';
import { HeaderShortcuts } from './header/HeaderShortcuts.js';

export function updateHeaderNavLayout(root = document) {
  HeaderLayout.updateHeaderNavLayout(root);
}

export function initHeader(root = document) {
  if (typeof document === 'undefined') return;

  initSidebarNav(root);
  initThemeModeToggle(root);

  const navLinks = (root || document).querySelectorAll('.site-header__nav-link, .mobile-nav-link');
  if (navLinks.length > 0) {
    resolveActiveLink(navLinks);
  }

  HeaderMobileMenu.setup(root);
  HeaderDropdowns.setup(root);
  HeaderShortcuts.setupSearchInputs(root);
  HeaderShortcuts.setupWidgets(root);
  HeaderLayout.updateHeaderNavLayout(root);
  HeaderShortcuts.bindGlobalListeners();
}

if (typeof window !== 'undefined') {
  window.initHeader = initHeader;
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initHeader());
  } else {
    initHeader();
  }

  document.addEventListener('htmx:after:init', (e) => {
    initHeader(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('htmx:after:settle', (e) => {
    initHeader(e.target instanceof Element ? e.target : document);
  });

  document.addEventListener('app:historyRestored', () => {
    initHeader();
  });

  window.addEventListener('popstate', () => {
    initHeader();
  });

  window.addEventListener('pageshow', () => {
    initHeader();
  });
}
