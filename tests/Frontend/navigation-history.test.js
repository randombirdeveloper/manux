import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { setupProgressBar } from '../../themes/default/assets/js/core/progress-bar.js';
import '../../themes/default/assets/js/core/app.js';
import NavigationAssetManager from '../../themes/default/assets/js/core/asset-manager.js';
import { abortError, htmxEvent, makeCtx } from './helpers/htmx-ctx.js';

const dispatch = (name, ctx, extra) => {
  const event = htmxEvent(name, ctx, extra);
  document.dispatchEvent(event);
  return event;
};

describe('Navigation and History Ownership', () => {
  beforeEach(() => {
    document.body.innerHTML = `
      <div id="spa-progress-bar" class="spa-progress-bar"></div>
      <div id="main-content">
        <div class="category-card" data-href="/categories/general" tabindex="0">
          <div class="category-card__inner">
            <a href="/categories/general" class="category-card__title-link">General Discussion</a>
          </div>
        </div>
        <div class="forum-row" data-href="/threads/my-topic" tabindex="0">
          <a href="/threads/my-topic" class="thread-title">My Topic</a>
        </div>
      </div>
    `;

    window.scrollTo = vi.fn();
    window.htmx = { ajax: vi.fn(), config: {} };

    setupProgressBar();
    NavigationAssetManager.init();
  });

  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('delegates card click to the inner link for boosted navigation', () => {
    const card = document.querySelector('.category-card');
    const link = card.querySelector('a');
    link.addEventListener('click', (e) => e.preventDefault());
    const clickSpy = vi.spyOn(link, 'click');

    card.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));

    expect(clickSpy).toHaveBeenCalled();
    expect(window.htmx.ajax).not.toHaveBeenCalled();
  });

  it('delegates Enter keydown on focused card to the inner link', () => {
    const card = document.querySelector('.category-card');
    const link = card.querySelector('a');
    link.addEventListener('click', (e) => e.preventDefault());
    const clickSpy = vi.spyOn(link, 'click');

    card.focus();
    card.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));

    expect(clickSpy).toHaveBeenCalled();
    expect(window.htmx.ajax).not.toHaveBeenCalled();
  });

  it('does not push history on aborted requests or network errors', () => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const abortedCtx = makeCtx();
    abortedCtx.superseded = true;

    dispatch('htmx:before:request', abortedCtx);
    dispatch('htmx:error', abortedCtx, { error: abortError() });

    const failedCtx = makeCtx({ method: 'POST' });
    dispatch('htmx:before:request', failedCtx);
    dispatch('htmx:error', failedCtx, { error: new Error('network') });

    expect(pushStateSpy).not.toHaveBeenCalled();
  });

  it.each([403, 404])('leaves the %i boosted error swap and history update to htmx', (status) => {
    const pushStateSpy = vi.spyOn(window.history, 'pushState');
    const ctx = makeCtx({ status, url: '/not-found-page', text: '<main id="main-content">Missing</main>' });

    const event = dispatch('htmx:before:swap', ctx);

    expect(event.defaultPrevented).toBe(false);
    expect(pushStateSpy).not.toHaveBeenCalled();
  });

  it('rejects swap and falls back to full navigation if main-content response lacks main element', () => {
    const ctx = makeCtx({
      status: 200,
      url: '/categories/general',
      text: '<div class="only-a-fragment">No main content here</div>',
    });

    dispatch('htmx:before:request', ctx);
    const event = dispatch('htmx:before:swap', ctx);

    expect(event.defaultPrevented).toBe(true);
  });

  it('treats a history restore request as a page navigation that raises the before-change event', () => {
    const beforeChange = vi.fn();
    document.addEventListener('app:beforePageChange', beforeChange);

    dispatch('htmx:before:request', makeCtx({ boosted: false, restore: true, target: document.body, url: '/previous' }));

    expect(beforeChange).toHaveBeenCalledTimes(1);
    document.removeEventListener('app:beforePageChange', beforeChange);
  });
});
