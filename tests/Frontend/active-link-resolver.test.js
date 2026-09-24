import { describe, it, expect, beforeEach } from 'vitest';
import { resolveActiveLink, normalizePath, isRouteOrPathMatch } from '../../themes/default/assets/js/navigation/active-link-resolver.js';

describe('Active Link Resolver', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.body.innerHTML = `
      <nav id="test-nav">
        <a href="/" data-nav-route="forum.index" data-nav-path="/" class="site-header__nav-link">
          <i class="fa-solid fa-house text-dim"></i>
          <span>Home</span>
        </a>
        <a href="/categories" data-nav-route="categories.index" data-nav-path="/categories" class="site-header__nav-link">
          <i class="fa-solid fa-comments text-dim"></i>
          <span>Categories</span>
        </a>
        <a href="/threads" data-nav-route="threads.index" data-nav-path="/threads" class="site-header__nav-link">
          <i class="fa-solid fa-bolt text-dim"></i>
          <span>Threads</span>
        </a>
      </nav>
    `;
  });

  it('normalizes paths by stripping locale prefixes, queries, and trailing slashes', () => {
    expect(normalizePath('/')).toBe('/');
    expect(normalizePath('/tr')).toBe('/');
    expect(normalizePath('/en/')).toBe('/');
    expect(normalizePath('/tr/categories')).toBe('/categories');
    expect(normalizePath('/categories/')).toBe('/categories');
    expect(normalizePath('/en/categories/general?page=2#top')).toBe('/categories/general');
  });

  it('matches home route accurately and does not activate on sub-paths', () => {
    expect(isRouteOrPathMatch('forum.index', '/', 'forum.index', '/')).toBe(true);
    expect(isRouteOrPathMatch('forum.index', '/', 'categories.index', '/categories')).toBe(false);
    expect(isRouteOrPathMatch('forum.index', '/', '', '/categories')).toBe(false);
    expect(isRouteOrPathMatch('forum.index', '/', '', '/categories/tech')).toBe(false);
  });

  it('matches sub-category path with boundary checking', () => {
    expect(isRouteOrPathMatch('categories.index', '/categories', '', '/categories')).toBe(true);
    expect(isRouteOrPathMatch('categories.index', '/categories', '', '/categories/technology')).toBe(true);
    expect(isRouteOrPathMatch('categories.index', '/categories', '', '/categories-other')).toBe(false);
  });

  it('activates only home link when on homepage and sets aria-current', () => {
    const links = document.querySelectorAll('.site-header__nav-link');
    const active = resolveActiveLink(links, '/', 'forum.index');

    expect(active).not.toBeNull();
    expect(active.getAttribute('data-nav-route')).toBe('forum.index');
    expect(active.classList.contains('site-header__nav-link--active')).toBe(true);
    expect(active.getAttribute('aria-current')).toBe('page');

    const catLink = document.querySelector('[data-nav-route="categories.index"]');
    expect(catLink.classList.contains('site-header__nav-link--active')).toBe(false);
    expect(catLink.hasAttribute('aria-current')).toBe(false);
  });

  it('activates categories link when path is /tr/categories/general with query params', () => {
    const links = document.querySelectorAll('.site-header__nav-link');
    const active = resolveActiveLink(links, '/tr/categories/general?sort=top', 'categories.show');

    expect(active).not.toBeNull();
    expect(active.getAttribute('data-nav-route')).toBe('categories.index');
    expect(active.classList.contains('site-header__nav-link--active')).toBe(true);
    expect(active.getAttribute('aria-current')).toBe('page');

    const homeLink = document.querySelector('[data-nav-route="forum.index"]');
    expect(homeLink.classList.contains('site-header__nav-link--active')).toBe(false);
    expect(homeLink.hasAttribute('aria-current')).toBe(false);
  });

  it('reads current-route from meta tag when not explicitly passed', () => {
    const meta = document.createElement('meta');
    meta.name = 'current-route';
    meta.content = 'threads.index';
    document.head.appendChild(meta);

    const links = document.querySelectorAll('.site-header__nav-link');
    const active = resolveActiveLink(links, '/threads');

    expect(active).not.toBeNull();
    expect(active.getAttribute('data-nav-route')).toBe('threads.index');
    expect(active.classList.contains('site-header__nav-link--active')).toBe(true);
    expect(active.getAttribute('aria-current')).toBe('page');
  });

  it('toggles icon classes between text-primary and text-dim', () => {
    const links = document.querySelectorAll('.site-header__nav-link');
    resolveActiveLink(links, '/threads', 'threads.index');

    const activeIcon = document.querySelector('[data-nav-route="threads.index"] i');
    expect(activeIcon.classList.contains('text-primary')).toBe(true);
    expect(activeIcon.classList.contains('text-dim')).toBe(false);

    const inactiveIcon = document.querySelector('[data-nav-route="forum.index"] i');
    expect(inactiveIcon.classList.contains('text-dim')).toBe(true);
    expect(inactiveIcon.classList.contains('text-primary')).toBe(false);
  });
});
